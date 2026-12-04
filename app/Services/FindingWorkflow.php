<?php

namespace App\Services;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FindingWorkflow
{
    public function __construct(private AccessService $access, private AuditService $audit) {}

    /** @return numeric-string */
    public static function amount(mixed $value, string $field = 'amount'): string
    {
        if (! is_scalar($value) || ! is_numeric((string) $value) || ! preg_match('/^\d{1,22}(?:\.\d{1,2})?$/D', (string) $value)) {
            throw ValidationException::withMessages([$field => 'Gunakan nominal desimal nonnegatif, maksimal 22 digit dan 2 angka desimal, tanpa pemisah ribuan.']);
        }

        return bcadd((string) $value, '0', 2);
    }

    public static function normalizedTitle(string $value): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)));
    }

    private function problem(string $message, string $field = 'workflow'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function reason(array $data): string
    {
        $value = trim((string) ($data['reason'] ?? ''));
        if ($value === '' || mb_strlen($value) > 2000) {
            $this->problem('Alasan wajib diisi, maksimal 2000 karakter.', 'reason');
        }

        return $value;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function createReport(User $user, array $data): AuditReport
    {
        $this->access->authorize($user, 'reports.create');
        $this->access->authorize($user, 'findings.create');

        return DB::transaction(function () use ($user, $data) {
            $identity = ['source' => $data['source'], 'report_date' => $data['report_date'], 'normalized_title' => self::normalizedTitle($data['title'])];
            if (AuditReport::where($identity)->exists()) {
                $this->problem('Laporan dengan sumber, tanggal, dan judul yang sama sudah ada.', 'title');
            }
            $report = AuditReport::create($identity + [
                'title' => $data['title'], 'report_number' => $data['report_number'] ?? null, 'issuer' => $data['issuer'] ?? null,
                'audited_unit_id' => $data['findings'][0]['audited_unit_id'],
                'audit_year' => $data['audit_year'] ?? null, 'report_link' => $data['report_link'] ?? null,
                'assignment_link' => $data['assignment_link'] ?? null, 'created_by' => $user->id,
            ]);
            foreach ($data['findings'] as $finding) {
                $this->insertFinding($user, $report, $finding);
            }
            $this->audit->record('reports.created', 'audit_report', $report->id, ['source' => $report->source, 'title' => $report->title]);

            return $report;
        });
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function addFinding(User $user, AuditReport $report, array $data): Finding
    {
        return DB::transaction(function () use ($user, $report, $data) {
            $report = $this->lockReport($report->id, $data['lock_version']);
            $this->access->authorize($user, 'reports.view');
            abort_unless($this->access->coversReport($user, $report->id), 403);
            $finding = $this->insertFinding($user, $report, $data);
            app(CompletionStatementService::class)->invalidate($report);
            $report->increment('lock_version');

            return $finding;
        });
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function validateUnits(array $data): void
    {
        if (! DB::table('organizational_units')->where('id', $data['audited_unit_id'])->where('is_active', true)->exists()) {
            $this->problem('Unit yang diperiksa tidak valid.', 'audited_unit_id');
        }
        if (! DB::table('organizational_units')->where('id', $data['handling_unit_id'])->where('is_active', true)->where('organization_level', 'eselon2')->where('classification', 'inspectorate')->exists()) {
            $this->problem('Pilih inspektorat Eselon II aktif sebagai penanggung jawab.', 'handling_unit_id');
        }
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function insertFinding(User $user, AuditReport $report, array $data): Finding
    {
        $this->validateUnits($data);
        if ((int) $report->audited_unit_id !== (int) $data['audited_unit_id']) {
            $this->problem('Seluruh temuan dalam laporan harus menggunakan unit kerja laporan yang sama.', 'audited_unit_id');
        }
        $amount = $this->baseline($data);
        $finding = Finding::create([
            'audit_report_id' => $report->id, 'audited_unit_id' => $data['audited_unit_id'], 'handling_unit_id' => $data['handling_unit_id'],
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'original_amount' => $amount,
            'initial_btl_amount' => $amount, 'effective_baseline_amount' => $amount, 'content_version' => 1,
        ]);
        $this->access->authorize($user, 'findings.create', $finding);
        $this->writeRecommendations($user, $finding, $data['recommendations'], 'Pencatatan awal');
        $this->snapshot($user, $finding, 'Pencatatan awal');
        $this->audit->record('findings.created', 'finding', $finding->id, ['report_id' => $report->id, 'business_status' => 'BTL']);
        app(BusinessNotificationService::class)->finding('created', $finding, $user, 'initial');

        return $finding;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function baseline(array $data): ?string
    {
        if (! isset($data['recommendations']) || ! is_array($data['recommendations']) || $data['recommendations'] === [] || count($data['recommendations']) > 200) {
            $this->problem('Setiap temuan wajib memiliki 1 sampai 200 saran.', 'recommendations');
        }
        $sum = '0.00';
        $financial = false;
        foreach ($data['recommendations'] as $i => $item) {
            if ($item['kind'] === 'financial') {
                $financial = true;
                $sum = bcadd($sum, self::amount($item['amount'] ?? null, "recommendations.$i.amount"), 2);
            } elseif (($item['amount'] ?? null) !== null && $item['amount'] !== '') {
                $this->problem('Saran nonkeuangan tidak memakai nominal.', "recommendations.$i.amount");
            }
        }
        if (! $financial) {
            return null;
        }

        return $sum;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  list<int>  $affected
     */
    private function writeRecommendations(User $user, Finding $finding, array $items, string $reason, array $affected = []): void
    {
        $existing = $finding->recommendations()->get()->keyBy('id');
        if ($items === [] || count($items) > 200) {
            $this->problem('Setiap temuan wajib memiliki 1 sampai 200 saran.', 'recommendations');
        }
        $retainedIds = array_filter(array_column($items, 'id'));
        $finding->recommendations()->whereNotIn('id', $retainedIds)->update(['archived_at' => now()]);
        $kept = [];
        foreach ($items as $i => $item) {
            $amount = $item['kind'] === 'financial' ? self::amount($item['amount'], "recommendations.$i.amount") : null;
            if (! empty($item['id'])) {
                if (! isset($existing[$item['id']]) || in_array((int) $item['id'], $kept, true)) {
                    $this->problem('Identitas saran tidak valid atau berulang.', "recommendations.$i.id");
                }
                $recommendation = $existing[$item['id']];
                $changed = in_array((int) $recommendation->id, $affected, true) || $recommendation->content !== $item['content'] || $recommendation->kind !== $item['kind'] || bccomp($recommendation->effective_baseline_amount ?? '0', $amount ?? '0', 2) !== 0;
                if ($changed) {
                    $this->invalidateRecommendation($user, $recommendation, 'recommendation.corrected', $recommendation->id, $reason, true, true);
                }
                $recommendation->update(['content' => $item['content'], 'kind' => $item['kind'], 'effective_baseline_amount' => $amount, 'sequence' => $i + 1, 'content_version' => $recommendation->content_version + ($changed ? 1 : 0)]);
                if (! $changed) {
                    $kept[] = (int) $recommendation->id;

                    continue;
                }
            } else {
                $recommendation = Recommendation::create(['finding_id' => $finding->id, 'sequence' => $i + 1, 'content' => $item['content'], 'kind' => $item['kind'], 'original_baseline_amount' => $amount, 'effective_baseline_amount' => $amount, 'content_version' => 1]);
            }
            $kept[] = (int) $recommendation->id;
            DB::table('recommendation_versions')->insert([
                'recommendation_id' => $recommendation->id, 'version' => $recommendation->content_version, 'finding_content_version' => $finding->content_version,
                'content' => $recommendation->content, 'kind' => $recommendation->kind, 'baseline_amount' => $amount, 'reason' => $reason,
                'recorded_by' => $user->id, 'created_at' => now(),
            ]);
        }
        $finding->recommendations()->whereNotIn('id', $kept)->update(['archived_at' => now()]);
    }

    private function snapshot(User $user, Finding $finding, string $reason): void
    {
        DB::table('finding_versions')->insert([
            'finding_id' => $finding->id, 'version' => $finding->content_version,
            'snapshot' => json_encode($finding->fresh()->load('recommendations')->toArray(), JSON_THROW_ON_ERROR),
            'reason' => $reason, 'recorded_by' => $user->id, 'created_at' => now(),
        ]);
    }

    private function lockReport(int $id, mixed $version = null, bool $closedAllowed = false): AuditReport
    {
        $report = AuditReport::whereKey($id)->lockForUpdate()->firstOrFail();
        if (! $closedAllowed && $report->lifecycle_status !== 'open') {
            $this->problem('Laporan ditutup. Buka kembali melalui petugas berwenang sebelum mengubah data.');
        }
        if ($version !== null && (string) $version !== (string) $report->lock_version) {
            $this->problem('Laporan berubah. Muat ulang halaman sebelum mengulangi tindakan.', 'lock_version');
        }

        return $report;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function mutate(User $user, Finding $finding, array $data, string $permission, callable $operation): Finding
    {
        return DB::transaction(function () use ($user, $finding, $data, $permission, $operation) {
            $report = $this->lockReport($finding->audit_report_id);
            $finding = Finding::whereKey($finding->id)->lockForUpdate()->firstOrFail();
            $this->access->authorize($user, $permission, $finding);
            if ((string) ($data['lock_version'] ?? '') !== (string) $finding->lock_version) {
                $this->problem('Temuan berubah. Muat ulang halaman sebelum mengulangi tindakan.', 'lock_version');
            }
            if (isset($data['content_version']) && (string) $data['content_version'] !== (string) $finding->content_version) {
                $this->problem('Substansi temuan sudah berubah.', 'content_version');
            }
            $operation($finding);
            $this->syncFinding($finding);
            $finding->increment('lock_version');
            $report->increment('lock_version');

            return $finding->fresh();
        });
    }

    private function invalidateRecommendation(User $user, Recommendation $rec, string $cause, ?int $causeId, string $reason, bool $clearReview = true, bool $clearSubmission = false): void
    {
        $finding = $rec->finding()->firstOrFail();
        app(CompletionStatementService::class)->invalidate($finding->report()->firstOrFail());
        if ($rec->current_review_id || $rec->current_finalization_id) {
            DB::table('assessment_invalidations')->insert([
                'finding_id' => $finding->id, 'recommendation_id' => $rec->id,
                'invalidated_review_id' => $clearReview ? $rec->current_review_id : null,
                'invalidated_finalization_id' => $rec->current_finalization_id,
                'cause_type' => $cause, 'cause_id' => $causeId, 'reason' => $reason,
                'actor_id' => $user->id, 'created_at' => now(),
            ]);
        }
        $rec->current_finalization_id = null;
        if ($clearReview) {
            $rec->current_review_id = null;
        }
        if ($clearSubmission) {
            $rec->current_submission_id = null;
        }
        $rec->business_status = 'BTL';
        $rec->workflow_stage = $rec->current_submission_id ? 'awaiting_verification' : 'awaiting_evidence';
        $rec->save();
    }

    private function syncFinding(Finding $finding): void
    {
        $recs = $finding->recommendations()->get();
        $allSs = $recs->isNotEmpty() && $recs->every(fn ($r) => $r->business_status === 'SS');
        $status = $allSs ? 'SS' : ($recs->contains('business_status', 'BSS') || $recs->contains('business_status', 'SS') ? 'BSS' : 'BTL');
        $stage = 'awaiting_evidence';
        foreach (['awaiting_evidence', 'pic_revision', 'awaiting_verification', 'verifier_revision', 'awaiting_validation'] as $candidate) {
            if ($recs->contains('workflow_stage', $candidate)) {
                $stage = $candidate;
                break;
            }
        }
        $values = ['business_status' => $status, 'workflow_stage' => $allSs ? 'completed' : $stage];
        foreach (['submission', 'review', 'finalization'] as $kind) {
            $field = 'current_'.$kind.'_id';
            $values[$field] = $recs->count() === 1 ? $recs->first()->$field : null;
        }
        $finding->update($values);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function correct(User $user, Finding $finding, array $data): Finding
    {
        return $this->mutate($user, $finding, $data, 'findings.correct', function (Finding $f) use ($user, $data) {
            $reason = $this->reason($data);
            $findingChanged = $f->title !== $data['title'] || $f->description !== ($data['description'] ?? null) || (int) $f->audited_unit_id !== (int) $data['audited_unit_id'];
            $affected = array_values(array_map(fn ($id): int => (int) $id, $data['affected_recommendation_ids'] ?? []));
            $activeIds = $f->recommendations()->pluck('id')->all();
            if ($findingChanged && ! $affected && count($activeIds) === 1) {
                $affected = array_values(array_map(fn ($id): int => (int) $id, $activeIds));
            }
            if (array_diff($affected, $activeIds) || count(array_unique($affected)) !== count($affected) || ($findingChanged && ! $affected)) {
                $this->problem('Pilih saran terdampak koreksi substansi temuan.', 'affected_recommendation_ids');
            }
            $this->validateUnits($data);
            if ((int) $data['audited_unit_id'] !== (int) $f->report()->value('audited_unit_id')) {
                $this->problem('Unit kerja temuan harus sama dengan unit pada laporan.', 'audited_unit_id');
            }
            $amount = $this->baseline($data);
            if ((int) $data['handling_unit_id'] !== (int) $f->handling_unit_id) {
                $this->problem('Gunakan tindakan pengalihan inspektorat untuk mengganti penanggung jawab.', 'handling_unit_id');
            }
            $existing = $f->recommendations()->get()->keyBy('id');
            $substantive = $findingChanged || $affected !== [] || count($data['recommendations']) !== $existing->count();
            foreach ($data['recommendations'] as $item) {
                $old = $existing->get($item['id'] ?? 0);
                $substantive = $substantive || ! $old || $old->content !== $item['content'] || $old->kind !== $item['kind'] || bccomp($old->effective_baseline_amount ?? '0', $item['amount'] ?? '0', 2) !== 0;
            }
            $f->update(['title' => $data['title'], 'description' => $data['description'] ?? null, 'audited_unit_id' => $data['audited_unit_id'], 'effective_baseline_amount' => $amount, 'content_version' => $f->content_version + ($substantive ? 1 : 0)]);
            $this->access->authorize($user, 'findings.correct', $f);
            $this->writeRecommendations($user, $f, $data['recommendations'], $reason, $affected);
            app(CompletionStatementService::class)->invalidate($f->report()->firstOrFail());
            if ($substantive) {
                $this->snapshot($user, $f, $reason);
            }
            $this->audit->record('findings.corrected', 'finding', $f->id, ['content_version' => $f->content_version], $reason);
            app(BusinessNotificationService::class)->finding('corrected', $f, $user, (string) $f->content_version);
        });
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function correctRecommendation(User $user, Finding $finding, ?int $recommendationId, array $data): Finding
    {
        return $this->mutate($user, $finding, $data, 'findings.correct', function (Finding $f) use ($user, $recommendationId, $data) {
            $reason = $this->reason($data);
            $rec = $recommendationId === null ? null : $f->recommendations()->whereKey($recommendationId)->lockForUpdate()->firstOrFail();
            if (! $rec && $f->recommendations()->count() >= 200) {
                $this->problem('Maksimal 200 saran per temuan.', 'content');
            }
            if ($rec && (string) $rec->content_version !== (string) ($data['recommendation_version'] ?? '')) {
                $this->problem('Saran berubah. Muat ulang halaman.', 'recommendation_version');
            }
            $amount = $data['kind'] === 'financial' ? self::amount($data['amount'] ?? null) : null;
            if ($data['kind'] !== 'financial' && ! empty($data['amount'])) {
                $this->problem('Nominal tidak berlaku untuk saran nonkeuangan.', 'amount');
            }
            $f->increment('content_version');
            if ($rec) {
                $this->invalidateRecommendation($user, $rec, 'recommendation.corrected', $rec->id, $reason, true, true);
                $rec->update(['content' => $data['content'], 'kind' => $data['kind'], 'effective_baseline_amount' => $amount, 'content_version' => $rec->content_version + 1]);
            } else {
                $rec = Recommendation::create(['finding_id' => $f->id, 'sequence' => $f->recommendations()->max('sequence') + 1, 'content' => $data['content'], 'kind' => $data['kind'], 'original_baseline_amount' => $amount, 'effective_baseline_amount' => $amount, 'content_version' => 1]);
            }
            DB::table('recommendation_versions')->insert(['recommendation_id' => $rec->id, 'version' => $rec->content_version, 'finding_content_version' => $f->content_version, 'content' => $rec->content, 'kind' => $rec->kind, 'baseline_amount' => $amount, 'reason' => $reason, 'recorded_by' => $user->id, 'created_at' => now()]);
            $f->update(['effective_baseline_amount' => $f->recommendations()->where('kind', 'financial')->sum('effective_baseline_amount')]);
            app(CompletionStatementService::class)->invalidate($f->report()->firstOrFail());
            $this->snapshot($user, $f, $reason);
            $this->audit->record($recommendationId ? 'recommendations.corrected' : 'recommendations.created', 'finding', $f->id, ['recommendation_id' => $rec->id, 'content_version' => $rec->content_version], $reason);
            app(BusinessNotificationService::class)->finding('corrected', $f, $user, (string) $f->content_version);
        });
    }

    /** @param array<string, mixed> $data */
    public function reassign(User $user, Finding $finding, array $data): Finding
    {
        return $this->mutate($user, $finding, $data, 'findings.reassign', function (Finding $f) use ($user, $data) {
            $reason = $this->reason($data);
            $this->validateUnits(['audited_unit_id' => $f->audited_unit_id, 'handling_unit_id' => $data['handling_unit_id']]);
            DB::table('finding_assignment_histories')->insert(['finding_id' => $f->id, 'old_handling_unit_id' => $f->handling_unit_id, 'new_handling_unit_id' => $data['handling_unit_id'], 'changed_by' => $user->id, 'reason' => $reason, 'created_at' => now()]);
            $f->update(['handling_unit_id' => $data['handling_unit_id']]);
            $this->audit->record('findings.reassigned', 'finding', $f->id, ['handling_unit_id' => $f->handling_unit_id], $reason);
            app(BusinessNotificationService::class)->finding('reassigned', $f, $user, (string) $f->lock_version);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<array-key, mixed>
     */
    private function completeItems(Finding $finding, array $items): array
    {
        $recommendations = $finding->recommendations()->get()->keyBy('id');
        $ids = array_map(fn ($i) => (int) ($i['recommendation_id'] ?? 0), $items);
        if (! $ids || count(array_unique($ids)) !== count($ids) || array_diff($ids, $recommendations->keys()->all())) {
            $this->problem('Pilih saran aktif yang sah, masing-masing tepat satu kali.', 'items');
        }
        $recommendations = $recommendations->whereIn('id', $ids)->keyBy('id');

        return [$recommendations, collect($items)->keyBy('recommendation_id')];
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @param  list<array<string, mixed>>  $attachments
     */
    public function submitEvidence(User $user, Finding $finding, array $data, array $attachments): Finding
    {
        return $this->mutate($user, $finding, $data, 'evidence.submit', function (Finding $f) use ($user, $data, $attachments) {
            if ($this->isHistoricallyComplete($f)) {
                $this->problem('Temuan ini sudah selesai berdasarkan data historis.');
            }
            [$recommendations] = $this->completeItems($f, $data['items']);
            if (! $attachments) {
                $this->problem('Sertakan setidaknya satu berkas atau tautan bukti.', 'links');
            }
            $revision = (int) DB::table('evidence_submissions')->where('finding_id', $f->id)->max('revision_no') + 1;
            $id = DB::table('evidence_submissions')->insertGetId([
                'finding_id' => $f->id, 'revision_no' => $revision, 'finding_content_version' => $f->content_version,
                'status' => 'submitted', 'submitted_by' => $user->id, 'submitted_at' => now(),
                'general_description' => $data['general_description'] ?? null, 'supersedes_id' => $f->current_submission_id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $itemIds = [];
            foreach ($data['items'] as $i => $item) {
                $rec = $recommendations[$item['recommendation_id']];
                $amount = $rec->kind === 'financial' ? self::amount($item['claimed_amount'] ?? null, "items.$i.claimed_amount") : null;
                if ($rec->kind !== 'financial' && isset($item['claimed_amount']) && $item['claimed_amount'] !== '') {
                    $this->problem('Nominal tidak berlaku untuk saran nonkeuangan.', "items.$i.claimed_amount");
                }
                $itemIds[$rec->id] = DB::table('submission_items')->insertGetId(['submission_id' => $id, 'recommendation_id' => $rec->id, 'recommendation_version' => $rec->content_version, 'claimed_amount' => $amount, 'followup_description' => $item['followup_description']]);
            }
            $supported = [];
            foreach ($attachments as $a) {
                $targetIds = array_values(array_unique(array_map('intval', $a['recommendation_ids'])));
                if (count($targetIds) !== 1 || array_diff($targetIds, array_keys($itemIds))) {
                    $this->problem('Hubungan lampiran ke saran tidak valid.', 'links');
                }
                $attachmentId = DB::table('submission_attachments')->insertGetId(['public_id' => (string) Str::uuid(), 'submission_id' => $id, 'kind' => $a['kind'], 'file_asset_id' => $a['file_asset_id'] ?? null, 'external_url' => $a['external_url'] ?? null, 'description' => $a['description'], 'created_by' => $user->id, 'created_at' => now()]);
                foreach ($targetIds as $recId) {
                    DB::table('attachment_item_links')->insert(['attachment_id' => $attachmentId, 'submission_item_id' => $itemIds[$recId]]);
                    $supported[$recId] = true;
                }
            }
            if (count($supported) !== count($itemIds)) {
                $this->problem('Semua saran harus mempunyai hubungan bukti dukung.', 'links');
            }
            foreach ($recommendations as $rec) {
                $this->invalidateRecommendation($user, $rec, 'evidence.revised', $id, 'Pengajuan bukti versi baru');
                $rec->update(['current_submission_id' => $id, 'workflow_stage' => 'awaiting_verification']);
            }
            $this->audit->record('evidence.submitted', 'finding', $f->id, ['submission_id' => $id, 'revision_no' => $revision]);
            app(BusinessNotificationService::class)->finding('submitted', $f, $user, (string) $id);
        });
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function currentSubmission(Finding $f, array $data, ?Recommendation $rec = null): \stdClass
    {
        $pointer = $rec ? $rec->current_submission_id : $f->current_submission_id;
        $submission = $pointer ? DB::table('evidence_submissions')->where('id', $pointer)->where('finding_id', $f->id)->first() : null;
        $validItem = ! $rec || DB::table('submission_items')->where('submission_id', $pointer)->where('recommendation_id', $rec->id)->where('recommendation_version', $rec->content_version)->exists();
        if (! $submission || ! $validItem || (string) ($data['submission_id'] ?? '') !== (string) $submission->id) {
            $this->problem('Pengajuan terbaru wajib digunakan. Muat ulang halaman.', 'submission_id');
        }

        return $submission;
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function review(User $user, Finding $finding, array $data): Finding
    {
        return $this->mutate($user, $finding, $data, 'evidence.review', function (Finding $f) use ($user, $data) {
            [$recommendations] = $this->completeItems($f, $data['items']);
            foreach ($recommendations as $rec) {
                if ($rec->workflow_stage === 'pic_revision') {
                    $this->problem('PIC harus mengirim bukti perbaikan sebelum verifikasi ulang.');
                }
                $this->currentSubmission($f, $data, $rec);
            }
            $submission = $this->currentSubmission($f, $data, $recommendations->first());
            $authoritySnapshot = $this->access->reviewAuthoritySnapshot($user, $f);
            $revision = (int) DB::table('review_batches')->where('finding_id', $f->id)->max('revision_no') + 1;
            $id = DB::table('review_batches')->insertGetId(['finding_id' => $f->id, 'submission_id' => $submission->id, 'finding_content_version' => $f->content_version, 'revision_no' => $revision, 'status' => 'submitted', 'reviewed_by' => $user->id, 'reviewed_at' => now(), 'authority_snapshot' => json_encode($authoritySnapshot, JSON_THROW_ON_ERROR), 'supersedes_id' => $f->current_review_id, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($data['items'] as $i => $item) {
                $rec = $recommendations[$item['recommendation_id']];
                $amount = $rec->kind === 'financial' ? self::amount($item['reviewed_amount'] ?? null, "items.$i.reviewed_amount") : null;
                if ($amount !== null && bccomp($amount, $rec->effective_baseline_amount, 2) > 0) {
                    $this->problem('Nilai review tidak boleh melebihi nilai acuan.', "items.$i.reviewed_amount");
                }
                if ($rec->kind !== 'financial' && isset($item['reviewed_amount']) && $item['reviewed_amount'] !== '') {
                    $this->problem('Review nonkeuangan tidak memakai nominal.', "items.$i.reviewed_amount");
                }
                if (! in_array($item['recommended_status'] ?? '', ['SS', 'BSS'], true) || trim((string) ($item['review_description'] ?? '')) === '') {
                    $this->problem('Status dan deskripsi verifikasi wajib diisi.', "items.$i.review_description");
                }
                if ($item['recommended_status'] === 'BSS' && trim((string) ($item['improvement_guidance'] ?? '')) === '') {
                    $this->problem('Arahan perbaikan wajib untuk BSS.', "items.$i.improvement_guidance");
                }
                if ($item['recommended_status'] === 'SS' && $amount !== null && bccomp($amount, $rec->effective_baseline_amount, 2) !== 0) {
                    $this->problem('Nilai SS harus memenuhi seluruh acuan.', "items.$i.reviewed_amount");
                }
                DB::table('review_items')->insert(['review_batch_id' => $id, 'recommendation_id' => $rec->id, 'recommendation_version' => $rec->content_version, 'recommended_status' => $item['recommended_status'], 'reviewed_amount' => $amount, 'review_description' => $item['review_description'], 'improvement_guidance' => $item['improvement_guidance'] ?? null]);
            }
            foreach ($recommendations as $rec) {
                $this->invalidateRecommendation($user, $rec, 'review.revised', $id, 'Review versi baru', false);
                $rec->update(['current_review_id' => $id, 'workflow_stage' => 'awaiting_validation']);
            }
            $this->audit->record('evidence.reviewed', 'finding', $f->id, ['review_id' => $id, 'revision_no' => $revision]);
            app(BusinessNotificationService::class)->finding('reviewed', $f, $user, (string) $id);
        });
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    /**
     * @param  array<array-key, mixed>  $data
     * @return Collection<int, Recommendation>
     */
    private function targets(Finding $f, array $data): Collection
    {
        $ids = isset($data['recommendation_id']) ? [(int) $data['recommendation_id']] : array_map('intval', $data['recommendation_ids'] ?? []);
        $all = $f->recommendations()->get();
        if (! $ids && $all->count() === 1) {
            $ids = $all->modelKeys();
        }
        if (! $ids || count(array_unique($ids)) !== count($ids) || array_diff($ids, $all->modelKeys())) {
            $this->problem('Pilih saran aktif yang sah.', 'recommendation_ids');
        }

        return $all->whereIn('id', $ids);
    }

    /** @param array<array-key, mixed> $data */
    private function pendingReview(Finding $f, array $data, Recommendation $rec): \stdClass
    {
        $submission = $this->currentSubmission($f, $data, $rec);
        $review = $rec->current_review_id ? DB::table('review_batches')->where('id', $rec->current_review_id)->where('finding_id', $f->id)->first() : null;
        if ($rec->workflow_stage !== 'awaiting_validation' || ! $review || (string) ($data['review_id'] ?? '') !== (string) $review->id || (string) $review->submission_id !== (string) $submission->id) {
            $this->problem('Penilaian terbaru yang menunggu validasi wajib digunakan.', 'review_id');
        }

        return $review;
    }

    /** @param array<array-key, mixed> $data */
    private function recordReturn(User $user, Finding $f, array $data, string $destination, ?int $finalizationId = null): void
    {
        $reason = $this->reason($data);
        $targets = $this->targets($f, $data);
        $ids = $targets->modelKeys();
        $allowed = $f->recommendations()->pluck('id')->all();
        if (! $ids || count(array_unique($ids)) !== count($ids) || array_diff($ids, $allowed)) {
            $this->problem('Pilih rekomendasi terdampak yang sah.', 'recommendation_ids');
        }
        if ($destination === 'pic') {
            $bss = DB::table('review_items')->whereIn('recommendation_id', $ids)->where('review_batch_id', $data['review_id'])->where('recommended_status', 'BSS')->pluck('recommendation_id')->map(fn ($id) => (int) $id)->all();
            if (! $bss) {
                $this->problem('Tidak ada saran BSS untuk dikembalikan.', 'recommendation_ids');
            }
            $targets = $targets->whereIn('id', $bss);
            $ids = $targets->modelKeys();
        }
        $id = DB::table('finding_returns')->insertGetId([
            'finding_id' => $f->id, 'submission_id' => $data['submission_id'], 'review_id' => $data['review_id'],
            'finalization_id' => $finalizationId, 'destination' => $destination, 'reason' => $reason,
            'recommendation_ids' => json_encode($ids, JSON_THROW_ON_ERROR), 'actor_id' => $user->id, 'created_at' => now(),
        ]);
        foreach ($targets as $rec) {
            $rec->update(['workflow_stage' => $destination === 'pic' ? 'pic_revision' : 'verifier_revision']);
        }
        $this->audit->record('findings.returned', 'finding', $f->id, ['return_id' => $id, 'destination' => $destination, 'recommendation_ids' => $ids], $reason);
        if ($destination === 'pic') {
            $sla = app(RecommendationPicSla::class);
            foreach ($f->recommendations()->whereIn('id', $ids)->get() as $recommendation) {
                $slaResult = $sla->evaluate($recommendation);
                app(BusinessNotificationService::class)->picReturned($f, $recommendation, $reason, $slaResult['days_remaining']);
            }
        }
        app(BusinessNotificationService::class)->finding('returned', $f, $user, (string) $id, $destination);
    }

    /** @param array<array-key, mixed> $data */
    public function returnToVerifier(User $user, Finding $finding, array $data): Finding
    {
        return $this->mutate($user, $finding, $data, 'findings.finalize', function (Finding $f) use ($user, $data) {
            foreach ($this->targets($f, $data) as $rec) {
                $this->pendingReview($f, $data, $rec);
            }
            $this->recordReturn($user, $f, $data, 'verifier');
        });
    }

    /** @param array<array-key, mixed> $data */
    public function finalize(User $user, Finding $finding, array $data): Finding
    {
        return $this->mutate($user, $finding, $data, 'findings.finalize', function (Finding $f) use ($user, $data) {
            if (array_key_exists('items', $data) || array_key_exists('final_status', $data) || array_key_exists('recognized_amount', $data)) {
                $this->problem('Admin menyetujui penilaian Verifikator tanpa menginput status atau nilai terpisah.', 'items');
            }
            $action = $data['action'] ?? 'approve';
            if (! in_array($action, ['approve', 'return_pic'], true)) {
                $this->problem('Tindakan validasi tidak sah.', 'action');
            }
            $recommendations = $this->targets($f, $data);
            foreach ($recommendations as $rec) {
                $this->pendingReview($f, $data, $rec);
            }
            $review = $this->pendingReview($f, $data, $recommendations->first());
            $reviews = DB::table('review_items')->where('review_batch_id', $review->id)->get()->keyBy('recommendation_id');
            if ($reviews->only($recommendations->modelKeys())->count() !== $recommendations->count()) {
                $this->problem('Verifikasi seluruh rekomendasi belum lengkap.');
            }
            $sum = '0.00';
            $allSs = true;
            foreach ($recommendations as $rec) {
                $item = $reviews->get($rec->id);
                if (! $item || (int) $item->recommendation_version !== (int) $rec->content_version || ! in_array($item->recommended_status, ['SS', 'BSS'], true) || trim($item->review_description) === '') {
                    $this->problem('Versi rekomendasi belum diverifikasi dengan lengkap.');
                }
                $allSs = $allSs && $item->recommended_status === 'SS';
                if ($item->recommended_status === 'BSS' && trim((string) $item->improvement_guidance) === '') {
                    $this->problem('Verifikator harus melengkapi arahan BSS sebelum disetujui.');
                }
                if ($rec->kind === 'financial') {
                    $sum = bcadd($sum, $rec->effective_baseline_amount, 2);
                    $amount = self::amount($item->reviewed_amount);
                    if (bccomp($amount, $rec->effective_baseline_amount, 2) > 0 || ($item->recommended_status === 'SS' && bccomp($amount, $rec->effective_baseline_amount, 2) !== 0)) {
                        $this->problem('Nilai Verifikator tidak memenuhi ketentuan status rekomendasi.');
                    }
                } elseif ($item->reviewed_amount !== null) {
                    $this->problem('Rekomendasi nonkeuangan tidak memakai nominal.');
                }
            }
            if (! $allSs && $action !== 'return_pic') {
                $this->problem('Setujui BSS sekaligus kembalikan ke PIC untuk perbaikan.', 'action');
            }
            if ($allSs && $action === 'return_pic') {
                $this->problem('Tidak ada rekomendasi BSS untuk dikembalikan ke PIC.', 'action');
            }
            $revision = (int) DB::table('finalization_batches')->where('finding_id', $f->id)->max('revision_no') + 1;
            $id = DB::table('finalization_batches')->insertGetId(['finding_id' => $f->id, 'review_batch_id' => $review->id, 'finding_content_version' => $f->content_version, 'revision_no' => $revision, 'finalized_by' => $user->id, 'finalized_at' => now(), 'assignment_snapshot' => json_encode($this->access->assignment($user), JSON_THROW_ON_ERROR), 'request_id' => request()->attributes->get('request_id') ?? (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now()]);
            $slaSettings = app(SettingsService::class)->get('sla.recommendation_age', []) + RecommendationAgeSla::DEFAULTS;
            foreach ($recommendations as $rec) {
                $item = $reviews->get($rec->id);
                $sla = app(RecommendationPicSla::class)->snapshot($rec, $slaSettings);
                $rec->update(['current_finalization_id' => $id, 'business_status' => $item->recommended_status, 'workflow_stage' => $item->recommended_status === 'SS' ? 'completed' : 'pic_revision']);
                DB::table('finalization_items')->insert(['finalization_batch_id' => $id, 'review_item_id' => $item->id, 'recommendation_id' => $rec->id, 'recommendation_version' => $rec->content_version, 'final_status' => $item->recommended_status, 'recognized_amount' => $rec->kind === 'financial' ? self::amount($item->reviewed_amount) : null, 'amount_source' => $rec->kind === 'financial' ? 'review' : 'not_applicable', 'verification_description' => $item->review_description,
                    'sla_pic_days' => $item->recommended_status === 'SS' ? $sla['days'] : null,
                    'sla_thresholds' => $item->recommended_status === 'SS' ? json_encode($slaSettings + ['category' => $sla['category']['name']], JSON_THROW_ON_ERROR) : null]);
            }
            $this->syncFinding($f);
            if ($action === 'return_pic') {
                $this->recordReturn($user, $f, $data, 'pic', $id);
            }
            $this->audit->record('findings.finalized', 'finding', $f->id, ['finalization_id' => $id, 'business_status' => $f->business_status, 'decision_source' => 'verifier']);
            app(BusinessNotificationService::class)->finding('finalized', $f, $user, (string) $id);
        });
    }

    public function isHistoricallyComplete(Finding $finding): bool
    {
        return $finding->business_status === 'SS'
            && ! $finding->recommendations()->whereNotNull('current_finalization_id')->exists()
            && $finding->recommendations()->count() > 0
            && ! $finding->recommendations()->whereNotIn('id', DB::table('historical_import_recommendations')->where('finding_id', $finding->id)->where('source_status', 'SS')->select('recommendation_id'))->exists()
            && DB::table('historical_import_recommendations')
                ->where('finding_id', $finding->id)
                ->where('source_status', 'SS')
                ->whereIn('recommendation_id', $finding->recommendations()->select('id'))
                ->exists();
    }

    public function isComplete(Finding $finding): bool
    {
        if ($this->isHistoricallyComplete($finding)) {
            return $finding->recommendations()->get()->every(fn ($rec) => DB::table('historical_import_recommendations')->where('recommendation_id', $rec->id)->where('source_status', 'SS')->exists());
        }
        $recs = $finding->recommendations()->get();

        return $recs->isNotEmpty() && $recs->every(function (Recommendation $rec) {
            if ($rec->business_status !== 'SS') {
                return false;
            }
            if (! $rec->current_finalization_id) {
                return DB::table('historical_import_recommendations')->where('recommendation_id', $rec->id)->where('source_status', 'SS')->exists();
            }
            $final = DB::table('finalization_items')->where('finalization_batch_id', $rec->current_finalization_id)->where('recommendation_id', $rec->id)->where('recommendation_version', $rec->content_version)->where('final_status', 'SS')->first();
            if (! $final || ! $rec->current_review_id || ! $rec->current_submission_id) {
                return false;
            }
            $review = DB::table('review_items')->where('id', $final->review_item_id)->where('review_batch_id', $rec->current_review_id)->where('recommendation_id', $rec->id)->where('recommendation_version', $rec->content_version)->first();
            $submission = DB::table('submission_items')->where('submission_id', $rec->current_submission_id)->where('recommendation_id', $rec->id)->where('recommendation_version', $rec->content_version)->exists();

            return $review && $submission && ($rec->kind !== 'financial' || ($final->amount_source === 'review' && bccomp($final->recognized_amount ?? '-1', $rec->effective_baseline_amount, 2) === 0 && bccomp($review->reviewed_amount ?? '-1', $rec->effective_baseline_amount, 2) === 0));
        });
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function changeReport(User $user, AuditReport $report, array $data, bool $reopen): void
    {
        DB::transaction(function () use ($user, $report, $data, $reopen) {
            $permission = $reopen ? 'reports.reopen' : 'reports.close';
            $report = $this->lockReport($report->id, $data['lock_version'], true);
            $this->access->authorize($user, $permission);
            abort_unless($this->access->coversReport($user, $report->id), 403);
            $reason = $this->reason($data);
            if ($report->lifecycle_status !== ($reopen ? 'closed' : 'open')) {
                $this->problem('Status laporan sudah berubah.');
            }
            $findings = $report->findings()->whereNull('archived_at')->orderBy('id')->lockForUpdate()->get();
            if ($findings->isEmpty()) {
                $this->problem('Laporan tanpa temuan tidak dapat diproses.');
            }
            $affected = array_values(array_unique(array_map('intval', $data['affected_finding_ids'] ?? [])));
            if ($reopen && (! $affected || array_diff($affected, $findings->modelKeys()))) {
                $this->problem('Pilih temuan terdampak yang sah.', 'affected_finding_ids');
            }
            if (! $reopen && ! $findings->every(fn (Finding $f) => $this->isComplete($f))) {
                $this->problem('Seluruh temuan harus selesai dengan status SS yang berlaku.');
            }
            if ($reopen) {
                app(CompletionStatementService::class)->invalidate($report);
            } elseif (! $findings->every(fn (Finding $f) => $this->isHistoricallyComplete($f))) {
                app(CompletionStatementService::class)->assertCurrent($report);
            }
            $eventId = DB::table('report_lifecycle_events')->insertGetId(['audit_report_id' => $report->id, 'action' => $reopen ? 'reopened' : 'closed', 'from_status' => $report->lifecycle_status, 'to_status' => $reopen ? 'open' : 'closed', 'actor_id' => $user->id, 'reason' => $reason, 'report_version' => $report->lock_version, 'request_id' => request()->attributes->get('request_id') ?? (string) Str::uuid(), 'created_at' => now()]);
            foreach ($findings as $finding) {
                $isAffected = $reopen && in_array((int) $finding->id, $affected, true);
                DB::table('report_event_findings')->insert(['event_id' => $eventId, 'finding_id' => $finding->id, 'finalization_batch_id' => $finding->current_finalization_id, 'content_version' => $finding->content_version, 'is_affected' => $isAffected, 'snapshot' => json_encode($finding->toArray(), JSON_THROW_ON_ERROR)]);
                if ($isAffected) {
                    $finding->increment('lock_version');
                }
            }
            $report->update(['lifecycle_status' => $reopen ? 'open' : 'closed', 'lock_version' => $report->lock_version + 1]);
            $this->audit->record($reopen ? 'reports.reopened' : 'reports.closed', 'audit_report', $report->id, ['event_id' => $eventId, 'affected_finding_ids' => $affected], $reason);
        });
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function correctReport(User $user, AuditReport $report, array $data): void
    {
        DB::transaction(function () use ($user, $report, $data) {
            $report = $this->lockReport($report->id, $data['lock_version']);
            $this->access->authorize($user, 'reports.correct');
            abort_unless($this->access->coversReport($user, $report->id), 403);
            $reason = $this->reason($data);
            $normalized = self::normalizedTitle($data['title']);
            if (AuditReport::where('source', $report->source)->whereDate('report_date', $data['report_date'])->where('normalized_title', $normalized)->whereKeyNot($report->id)->exists()) {
                $this->problem('Identitas laporan sudah digunakan.', 'title');
            }
            app(CompletionStatementService::class)->invalidate($report);
            $before = $report->only(['title', 'report_date', 'report_number', 'issuer']);
            $report->update(['title' => $data['title'], 'normalized_title' => $normalized, 'report_date' => $data['report_date'], 'report_number' => $data['report_number'] ?? null, 'issuer' => $data['issuer'] ?? null, 'lock_version' => $report->lock_version + 1]);
            $this->audit->record('reports.corrected', 'audit_report', $report->id, ['before' => $before, 'after' => $report->only(['title', 'report_date', 'report_number', 'issuer'])], $reason);
        });
    }
}
