<?php

namespace App\Services;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\User;
use App\Notifications\BusinessNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class PermanentDeletionService
{
    public function __construct(private AccessService $access, private AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $scope
     * @return Builder<AuditReport>
     */
    public function scopedReports(array $scope): Builder
    {
        return AuditReport::query()
            ->when($scope['source'] ?? null, fn ($q, $source) => $q->where('source', $source))
            ->when($scope['year'] ?? null, fn ($q, $year) => $q->where('audit_year', $year))
            ->when($scope['unit'] ?? null, fn ($q, $unit) => $q->where('audited_unit_id', $unit))
            ->when($scope['ids'] ?? [], fn ($q, $ids) => $q->whereIn('id', $ids))
            ->orderBy('id');
    }

    /** @param list<int> $ids */
    public function reportSnapshot(array $ids, bool $lock = false): string
    {
        $rows = [];
        $findings = DB::table('findings')->whereIn('audit_report_id', $ids)->select('id');
        $submissions = DB::table('evidence_submissions')->whereIn('finding_id', $findings)->select('id');
        foreach ([
            DB::table('audit_reports')->whereIn('id', $ids),
            DB::table('findings')->whereIn('audit_report_id', $ids),
            DB::table('recommendations')->whereIn('finding_id', $findings),
            DB::table('submission_attachments')->whereIn('submission_id', $submissions),
            DB::table('completion_statements')->whereIn('audit_report_id', $ids),
        ] as $query) {
            $query->orderBy('id');
            $rows[] = ($lock ? $query->lockForUpdate() : $query)->get()->all();
        }

        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    }

    /** @param array<string, mixed> $scope
     * @param  array<int, int>  $versions
     */
    public function reports(User $actor, array $scope, array $versions, string $snapshot, string $reason): void
    {
        if (! array_filter($scope) || ! $versions || mb_strlen(trim($reason)) < 5 || mb_strlen($reason) > 2000) {
            throw ValidationException::withMessages(['scope' => 'Explicit nonempty scope, targets, and a reason of 5 to 2000 characters are required.']);
        }
        DB::transaction(function () use ($actor, $scope, $versions, $snapshot, $reason) {
            $this->access->authorize($actor, 'reports.delete');
            $reports = $this->scopedReports($scope)->lockForUpdate()->get();
            if ($reports->modelKeys() !== array_keys($versions)
                || $this->reportSnapshot($reports->modelKeys(), true) !== $snapshot) {
                throw ValidationException::withMessages(['scope' => 'Target scope or data changed since preview. Run again.']);
            }
            foreach ($reports as $report) {
                $this->assertReportUnitConsistency($report->id);
                $this->report($actor, $report->id, $versions[$report->id], $reason);
            }
        });
    }

    public function report(User $actor, int $id, int $version, string $reason): void
    {
        DB::transaction(function () use ($actor, $id, $version, $reason) {
            $report = AuditReport::query()->lockForUpdate()->findOrFail($id);
            $this->access->authorize($actor, 'reports.delete');
            abort_unless($this->access->coversReport($actor, $id), 404);
            $this->assertReportUnitConsistency($id);
            $this->version($report->lock_version, $version);
            if ($report->lifecycle_status === 'closed') {
                throw ValidationException::withMessages(['reason' => 'Laporan masih ditutup. Buka kembali laporan sebelum menghapus laporan.']);
            }
            $findings = Finding::where('audit_report_id', $id)->orderBy('id')->lockForUpdate()->get();
            $this->audit->record('reports.deleted', 'audit_reports', $id, ['title' => $report->title, 'finding_ids' => $findings->modelKeys()], $reason);
            foreach ($findings as $finding) {
                $this->deleteFindingRows($finding);
            }
            $assets = DB::table('completion_statements')->where('audit_report_id', $id)->pluck('file_asset_id')->map(fn ($id) => (int) $id)->values()->all();
            DB::table('completion_statements')->where('audit_report_id', $id)->delete();
            app(UnusedAssetCleanup::class)->schedule(array_values($assets));
            $events = DB::table('report_lifecycle_events')->where('audit_report_id', $id)->pluck('id');
            DB::table('report_event_findings')->whereIn('event_id', $events)->delete();
            DB::table('report_lifecycle_events')->where('audit_report_id', $id)->delete();
            $report->delete();
        });
    }

    public function finding(User $actor, int $id, int $version, string $reason): int
    {
        return DB::transaction(function () use ($actor, $id, $version, $reason) {
            $initial = Finding::findOrFail($id);
            $report = AuditReport::query()->lockForUpdate()->findOrFail($initial->audit_report_id);
            $finding = Finding::query()->lockForUpdate()->findOrFail($id);
            $this->access->authorize($actor, 'findings.delete', $finding);
            $this->version($finding->lock_version, $version);
            if ($report->lifecycle_status === 'closed') {
                throw ValidationException::withMessages(['reason' => 'Laporan masih ditutup. Buka kembali laporan sebelum menghapus temuan.']);
            }
            $this->audit->record('findings.deleted', 'findings', $id, ['title' => $finding->title, 'report_id' => $report->id], $reason);
            $this->deleteFindingRows($finding);
            app(CompletionStatementService::class)->invalidate($report);
            $report->increment('lock_version');

            return $report->id;
        });
    }

    private function version(int $current, int $expected): void
    {
        if ($current !== $expected) {
            throw ValidationException::withMessages(['reason' => 'Data berubah sejak halaman dibuka. Muat ulang dan periksa kembali sebelum menghapus.']);
        }
    }

    public function assertReportUnitConsistency(int $reportId): void
    {
        $report = DB::table('audit_reports')->where('id', $reportId)->first(['audited_unit_id']);
        $findings = DB::table('findings')->where('audit_report_id', $reportId);
        if (! $report || ! $report->audited_unit_id || ! $findings->exists()
            || $findings->where('audited_unit_id', '!=', $report->audited_unit_id)->exists()
            || DB::table('findings')->where('audit_report_id', $reportId)->whereNull('audited_unit_id')->exists()) {
            throw ValidationException::withMessages(['reason' => 'Unit kerja laporan dan temuannya tidak konsisten. Rekonsiliasi data sebelum menghapus laporan.']);
        }
    }

    private function deleteFindingRows(Finding $finding): void
    {
        $id = $finding->id;
        $recommendations = DB::table('recommendations')->where('finding_id', $id)->pluck('id');
        $submissions = DB::table('evidence_submissions')->where('finding_id', $id)->pluck('id');
        $reviews = DB::table('review_batches')->where('finding_id', $id)->pluck('id');
        $finals = DB::table('finalization_batches')->where('finding_id', $id)->pluck('id');
        $attachments = DB::table('submission_attachments')->whereIn('submission_id', $submissions)->pluck('id');
        $assets = DB::table('submission_attachments')->whereIn('id', $attachments)->whereNotNull('file_asset_id')->pluck('file_asset_id')->map(fn ($id) => (int) $id)->values()->all();
        $finding->update(['current_submission_id' => null, 'current_review_id' => null, 'current_finalization_id' => null]);
        $pointers = [];
        foreach (['current_submission_id', 'current_review_id', 'current_finalization_id'] as $column) {
            if (Schema::hasColumn('recommendations', $column)) {
                $pointers[$column] = null;
            }
        }
        if ($pointers) {
            DB::table('recommendations')->whereIn('id', $recommendations)->update($pointers);
        }
        if (Schema::hasTable('historical_import_recommendations')) {
            DB::table('historical_import_recommendations')->where('finding_id', $id)->delete();
        }
        DB::table('report_event_findings')->where('finding_id', $id)->delete();
        DB::table('finding_returns')->where('finding_id', $id)->delete();
        DB::table('assessment_invalidations')->where('finding_id', $id)->delete();
        DB::table('finalization_items')->whereIn('finalization_batch_id', $finals)->delete();
        DB::table('finalization_batches')->where('finding_id', $id)->delete();
        DB::table('review_items')->whereIn('review_batch_id', $reviews)->delete();
        DB::table('review_batches')->where('finding_id', $id)->update(['supersedes_id' => null]);
        DB::table('review_batches')->where('finding_id', $id)->delete();
        DB::table('attachment_item_links')->whereIn('attachment_id', $attachments)->delete();
        DB::table('submission_attachments')->whereIn('submission_id', $submissions)->delete();
        DB::table('submission_items')->whereIn('submission_id', $submissions)->delete();
        DB::table('evidence_submissions')->where('finding_id', $id)->update(['supersedes_id' => null]);
        DB::table('evidence_submissions')->where('finding_id', $id)->delete();
        DB::table('recommendation_versions')->whereIn('recommendation_id', $recommendations)->delete();
        DB::table('recommendations')->where('finding_id', $id)->delete();
        DB::table('finding_versions')->where('finding_id', $id)->delete();
        DB::table('finding_assignment_histories')->where('finding_id', $id)->delete();
        foreach (DB::table('notifications')->where('type', BusinessNotification::class)->cursor() as $notification) {
            $data = json_decode($notification->data, true);
            if (is_array($data) && str_starts_with((string) ($data['event_key'] ?? ''), 'finding:'.$id.':')) {
                DB::table('notifications')->where('id', $notification->id)->delete();
            }
        }
        $finding->delete();
        app(UnusedAssetCleanup::class)->schedule(array_values($assets));
    }
}
