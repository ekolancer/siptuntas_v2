<?php

namespace App\Services;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\User;
use App\Notifications\BusinessNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PermanentDeletionService
{
    public function __construct(private AccessService $access, private AuditService $audit) {}

    public function report(User $actor, int $id, int $version, string $reason): void
    {
        DB::transaction(function () use ($actor, $id, $version, $reason) {
            $report = AuditReport::query()->lockForUpdate()->findOrFail($id);
            $this->access->authorize($actor, 'reports.delete');
            abort_unless($this->access->coversReport($actor, $id), 404);
            $this->version($report->lock_version, $version);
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
