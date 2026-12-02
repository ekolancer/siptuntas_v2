<?php

namespace App\Http\Controllers;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Services\AccessService;
use App\Services\FindingWorkflow;
use App\Services\PermanentDeletionService;
use App\Services\RecommendationAgeSla;
use App\Services\RecommendationPicSla;
use App\Services\SettingsService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FindingController extends Controller
{
    public function __construct(private AccessService $access, private FindingWorkflow $workflow) {}

    public function destroy(Request $request, Finding $finding): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|min:5|max:2000', 'confirmation' => 'required|in:HAPUS', 'lock_version' => 'required|integer|min:0']);
        try {
            $reportId = app(PermanentDeletionService::class)->finding($request->user(), $finding->id, (int) $data['lock_version'], $data['reason']);
        } catch (QueryException $error) {
            if (! in_array((string) $error->getCode(), ['23503', '23000', '40001', '40P01'], true)) {
                throw $error;
            }
            throw ValidationException::withMessages(['reason' => 'Penghapusan dibatalkan karena relasi data berubah. Muat ulang halaman dan coba kembali.']);
        }

        return to_route('reports.show', AuditReport::findOrFail($reportId))->with('success', 'Temuan dan seluruh transaksi turunannya dihapus permanen.');
    }

    public function create(Request $request, AuditReport $report): Response
    {
        $this->access->authorize($request->user(), 'findings.create');
        $this->access->authorize($request->user(), 'reports.view');
        abort_unless($this->access->coversReport($request->user(), $report->id) && $report->lifecycle_status === 'open', 403);

        return Inertia::render('Findings/Form', ['report' => $report, 'finding' => null, 'mode' => 'finding-create', 'recommendation' => null, 'units' => DB::table('organizational_units')->where('is_active', true)->orderBy('name')->get()]);
    }

    private function correctionPage(Request $request, Finding $finding, string $mode, ?int $recommendationId = null): Response
    {
        $this->access->authorize($request->user(), 'findings.correct', $finding);
        $finding->load(['report', 'recommendations']);
        abort_unless($finding->report->lifecycle_status === 'open', 403);
        $rec = $recommendationId === null ? null : $finding->recommendations()->whereKey($recommendationId)->firstOrFail();

        return Inertia::render('Findings/Form', ['report' => $finding->report, 'finding' => $finding, 'mode' => $mode, 'recommendation' => $rec, 'units' => DB::table('organizational_units')->where('is_active', true)->orderBy('name')->get()]);
    }

    public function edit(Request $request, Finding $finding): Response
    {
        return $this->correctionPage($request, $finding, 'finding-correct');
    }

    public function createRecommendation(Request $request, Finding $finding): Response
    {
        return $this->correctionPage($request, $finding, 'recommendation-create');
    }

    public function editRecommendation(Request $request, Finding $finding, int $recommendation): Response
    {
        return $this->correctionPage($request, $finding, 'recommendation-correct', $recommendation);
    }

    private function recommendationData(Request $request, bool $creating = false): array
    {
        if ($creating) {
            $request->merge(['reason' => 'Penambahan saran']);
        }

        return $request->validate(['lock_version' => ['required', 'integer', 'min:0'], 'content_version' => ['required', 'integer', 'min:1'], 'recommendation_version' => ['nullable', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:2000'], 'content' => ['required', 'string', 'max:20000'], 'kind' => ['required', Rule::in(['financial', 'nonfinancial'])], 'amount' => ['nullable', 'string', 'max:32']]);
    }

    public function storeRecommendation(Request $request, Finding $finding): RedirectResponse
    {
        $this->workflow->correctRecommendation($request->user(), $finding, null, $this->recommendationData($request, true));

        return to_route('findings.show', $finding)->with('success', 'Saran berhasil ditambahkan.');
    }

    public function correctRecommendation(Request $request, Finding $finding, int $recommendation): RedirectResponse
    {
        $this->workflow->correctRecommendation($request->user(), $finding, $recommendation, $this->recommendationData($request));

        return to_route('findings.show', $finding)->with('success', 'Koreksi saran disimpan. Hasil saran lain tetap dipertahankan.');
    }

    public function store(Request $request, AuditReport $report): RedirectResponse
    {
        $data = $request->validate(['lock_version' => ['required', 'integer', 'min:0'], ...ReportController::findingRules()]);
        $finding = $this->workflow->addFinding($request->user(), $report, $data);

        return to_route('findings.show', $finding)->with('success', 'Temuan berhasil ditambahkan.');
    }

    private function batch(string $table, ?int $id, string $itemTable, string $foreign): ?\stdClass
    {
        if (! $id) {
            return null;
        }
        $batch = DB::table($table)->where('id', $id)->first();
        if ($batch) {
            if ($table === 'review_batches' && isset($batch->authority_snapshot) && is_string($batch->authority_snapshot)) {
                $batch->authority_snapshot = json_decode($batch->authority_snapshot, true);
            }
            $batch->items = DB::table($itemTable)->where($foreign, $id)->get();
            if ($table === 'evidence_submissions') {
                $batch->attachments = DB::table('submission_attachments')->where('submission_id', $id)->get()->map(function ($attachment) {
                    $attachment->recommendation_ids = DB::table('attachment_item_links')->join('submission_items', 'submission_items.id', '=', 'attachment_item_links.submission_item_id')->where('attachment_id', $attachment->id)->pluck('recommendation_id');
                    if ($attachment->file_asset_id) {
                        $attachment->file_name = DB::table('file_assets')->where('id', $attachment->file_asset_id)->value('original_name');
                    }

                    return $attachment;
                });
            }
        }

        return $batch;
    }

    public function show(Request $request, Finding $finding): Response
    {
        $user = $request->user();
        $this->access->authorize($user, 'findings.view', $finding);
        $finding->load(['report', 'recommendations']);
        $canEvidence = $this->access->permissionAllowed($user, 'evidence.view');
        $canReview = $this->access->permissionAllowed($user, 'reviews.view');
        $canFinal = $this->access->permissionAllowed($user, 'finalizations.view');
        $historicalImport = DB::table('historical_import_recommendations as hir')
            ->join('historical_import_batches as hib', 'hib.id', '=', 'hir.batch_id')
            ->where('hir.finding_id', $finding->id)
            ->orderBy('hir.id')
            ->get(['hir.recommendation_id', 'hir.source_report_id', 'hir.source_finding_id', 'hir.source_recommendation_id', 'hir.source_status', 'hir.cutoff_date', 'hir.followup_amount', 'hir.evidence_link', 'hir.source_note', 'hib.imported_at'])
            ->keyBy('recommendation_id');
        foreach ($historicalImport as $snapshot) {
            if (! $canEvidence) {
                $snapshot->evidence_link = null;
            }
            if (! $canFinal) {
                $snapshot->followup_amount = null;
            }
        }
        $historicalImportPayload = $historicalImport->isEmpty() ? null : [
            'source_report_id' => $historicalImport->first()->source_report_id,
            'source_finding_id' => $historicalImport->first()->source_finding_id,
            'source_recommendation_id' => $historicalImport->first()->source_recommendation_id,
            'source_status' => $historicalImport->first()->source_status,
            'cutoff_date' => $historicalImport->first()->cutoff_date,
            'followup_amount' => $historicalImport->first()->followup_amount,
            'evidence_link' => $historicalImport->first()->evidence_link,
            'source_note' => $historicalImport->first()->source_note,
            'imported_at' => $historicalImport->first()->imported_at,
            'recommendations' => $historicalImport->all(),
        ];
        $submission = $canEvidence ? $this->batch('evidence_submissions', $finding->current_submission_id, 'submission_items', 'submission_id') : null;
        $review = $canReview ? $this->batch('review_batches', $finding->current_review_id, 'review_items', 'review_batch_id') : null;
        $finalization = $canFinal ? $this->batch('finalization_batches', $finding->current_finalization_id, 'finalization_items', 'finalization_batch_id') : null;
        $slaSettings = app(SettingsService::class)->get('sla.recommendation_age', []) + RecommendationAgeSla::DEFAULTS;
        $slaResults = app(RecommendationPicSla::class)->evaluateMany($finding->recommendations
            ->map(fn ($recommendation) => (object) ['recommendation_id' => $recommendation->id])->all());
        $financialSummary = ['recognized' => '0.00', 'remaining' => '0.00', 'unfinalized' => 0];
        foreach ($finding->recommendations as $recommendation) {
            $recSubmission = $canEvidence ? $this->batch('evidence_submissions', $recommendation->current_submission_id, 'submission_items', 'submission_id') : null;
            $recReview = $canReview ? $this->batch('review_batches', $recommendation->current_review_id, 'review_items', 'review_batch_id') : null;
            $recFinal = $canFinal ? $this->batch('finalization_batches', $recommendation->current_finalization_id, 'finalization_items', 'finalization_batch_id') : null;
            foreach ([$recSubmission, $recReview, $recFinal] as $batch) {
                if ($batch) {
                    $batch->items = $batch->items->where('recommendation_id', $recommendation->id)->values();
                    if (isset($batch->attachments)) {
                        $batch->attachments = $batch->attachments->filter(fn ($a) => $a->recommendation_ids->contains($recommendation->id))->values();
                    }
                }
            }
            $recommendation->setAttribute('submission', $recSubmission);
            $recommendation->setAttribute('review', $recReview);
            $recommendation->setAttribute('finalization', $recFinal);
            $item = $recFinal?->items->firstWhere('recommendation_id', $recommendation->id);
            $historical = $historicalImport->get($recommendation->id);
            $recommendation->setAttribute('historical_status', $historical?->source_status);
            $recommendation->setAttribute('historical_followup_amount', $historical?->followup_amount);
            $recommendation->setAttribute('historical_cutoff_date', $historical?->cutoff_date);
            $sla = $slaResults[$recommendation->id] ?? null;
            $thresholds = $sla['thresholds'] ?? $slaSettings;
            $recommendation->setAttribute('sla', $sla ? [
                'days' => $sla['days'],
                'category' => ($sla['historical'] ?? false) && ! $sla['finished'] ? 'Lewat SLA' : (($sla['historical'] ?? false) ? 'Sesuai data pada tanggal acuan' : RecommendationAgeSla::classify($sla['days'], $thresholds)['name']),
                'paused' => $sla['paused'],
                'finished' => $sla['finished'],
                'days_remaining' => max(0, (int) $thresholds['sla.critical_days'] - $sla['days']),
                'days_overdue' => max(0, $sla['days'] - (int) $thresholds['sla.critical_days']),
                'finished_at' => $sla['finished_at'],
                'historical' => $sla['historical'] ?? false,
                'cutoff_date' => $sla['cutoff_date'] ?? null,
                'is_legacy_snapshot' => $sla['finished'] && empty($sla['thresholds']),
            ] : null);
            $remaining = $recommendation->kind === 'financial' && $item ? bcsub(FindingWorkflow::amount($recommendation->effective_baseline_amount), FindingWorkflow::amount($item->recognized_amount), 2) : null;
            $recommendation->setAttribute('remaining_amount', $remaining);
            if ($recommendation->kind === 'financial') {
                if (! $item) {
                    if ($historical?->source_status === 'SS' && $finding->business_status === 'SS') {
                        $financialSummary['recognized'] = bcadd($financialSummary['recognized'], FindingWorkflow::amount($historical->followup_amount ?? '0'), 2);
                    } else {
                        $financialSummary['unfinalized']++;
                    }
                } else {
                    $financialSummary['recognized'] = bcadd($financialSummary['recognized'], FindingWorkflow::amount($item->recognized_amount), 2);
                    $financialSummary['remaining'] = bcadd($financialSummary['remaining'], $remaining, 2);
                }
            }
        }
        $history = [
            'versions' => DB::table('finding_versions')->where('finding_id', $finding->id)->orderByDesc('version')->get(),
            'submissions' => $canEvidence ? DB::table('evidence_submissions')->where('finding_id', $finding->id)->orderByDesc('revision_no')->get()->map(fn ($b) => $this->batch('evidence_submissions', $b->id, 'submission_items', 'submission_id')) : [],
            'reviews' => $canReview ? DB::table('review_batches')->where('finding_id', $finding->id)->orderByDesc('revision_no')->get()->map(fn ($b) => $this->batch('review_batches', $b->id, 'review_items', 'review_batch_id')) : [],
            'finalizations' => $canFinal ? DB::table('finalization_batches')->where('finding_id', $finding->id)->orderByDesc('revision_no')->get()->map(fn ($b) => $this->batch('finalization_batches', $b->id, 'finalization_items', 'finalization_batch_id')) : [],
            'invalidations' => DB::table('assessment_invalidations')->where('finding_id', $finding->id)->orderByDesc('id')->get(),
            'returns' => DB::table('finding_returns')->where('finding_id', $finding->id)->orderByDesc('id')->get()->map(function ($row) {
                $row->recommendation_ids = json_decode($row->recommendation_ids, true);

                return $row;
            }),
            'assignments' => DB::table('finding_assignment_histories')->where('finding_id', $finding->id)->orderByDesc('id')->get(),
        ];
        $actorFields = ['versions' => 'recorded_by', 'submissions' => 'submitted_by', 'reviews' => 'reviewed_by', 'finalizations' => 'finalized_by', 'returns' => 'actor_id', 'invalidations' => 'actor_id', 'assignments' => 'changed_by'];
        $actorIds = collect($history)->flatMap(fn ($events, $kind) => collect($events)->pluck($actorFields[$kind]))->filter()->unique();
        $actorNames = DB::table('users')->whereIn('id', $actorIds)->pluck('name', 'id');
        foreach ($history as $kind => $events) {
            foreach ($events as $event) {
                $event->actor_name = $actorNames[$event->{$actorFields[$kind]}] ?? null;
            }
        }
        foreach ($history['versions'] as $version) {
            $version->snapshot = json_decode($version->snapshot, true);
        }

        return Inertia::render('Findings/Show', ['finding' => $finding, 'submission' => $submission, 'review' => $review, 'finalization' => $finalization, 'history' => $history, 'recommendationProgress' => ['total' => $finding->recommendations->count(), 'BTL' => $finding->recommendations->where('business_status', 'BTL')->count(), 'BSS' => $finding->recommendations->where('business_status', 'BSS')->count(), 'SS' => $finding->recommendations->where('business_status', 'SS')->count()], 'financialSummary' => $canFinal ? $financialSummary : null, 'historicalImport' => $historicalImportPayload, 'historicallyComplete' => $this->workflow->isHistoricallyComplete($finding), 'units' => DB::table('organizational_units')->where('is_active', true)->orderBy('name')->get()]);
    }

    public function correct(Request $request, Finding $finding): RedirectResponse
    {
        $data = $request->validate(['affected_recommendation_ids' => ['sometimes', 'array'], 'affected_recommendation_ids.*' => ['integer', 'distinct'], 'lock_version' => ['required', 'integer', 'min:0'], 'reason' => ['required', 'string', 'max:2000'], ...ReportController::findingRules()]);
        $this->workflow->correct($request->user(), $finding, $data);

        return to_route('findings.show', $finding)->with('success', 'Koreksi temuan dicatat. Penilaian saran terdampak perlu diulang.');
    }

    public function reassign(Request $request, Finding $finding): RedirectResponse
    {
        $data = $request->validate(['lock_version' => ['required', 'integer', 'min:0'], 'handling_unit_id' => ['required', 'integer', 'exists:organizational_units,id'], 'reason' => ['required', 'string', 'max:2000']]);
        $this->workflow->reassign($request->user(), $finding, $data);

        return to_route('reports.index')->with('success', 'Penanggung jawab diperbarui. Penilaian tetap dipertahankan.');
    }

    public function review(Request $request, Finding $finding): RedirectResponse
    {
        $data = $request->validate([
            'lock_version' => ['required', 'integer', 'min:0'], 'content_version' => ['required', 'integer', 'min:1'], 'submission_id' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1', 'max:200'], 'items.*.recommendation_id' => ['required', 'integer', 'distinct'],
            'items.*.recommended_status' => ['required', Rule::in(['SS', 'BSS'])], 'items.*.reviewed_amount' => ['nullable', 'string', 'max:32'],
            'items.*.review_description' => ['required', 'string', 'max:20000'],
            'items.*.improvement_guidance' => ['nullable', 'string', 'max:20000'],
        ]);
        $this->workflow->review($request->user(), $finding, $data);

        return back()->with('success', 'Review tersimpan. Keputusan final sebelumnya tidak lagi berlaku.');
    }

    public function finalize(Request $request, Finding $finding): RedirectResponse
    {
        $data = $request->validate([
            'lock_version' => ['required', 'integer', 'min:0'], 'content_version' => ['required', 'integer', 'min:1'], 'submission_id' => ['required', 'integer'], 'review_id' => ['required', 'integer'],
            'items' => ['prohibited'],
            'action' => ['required', Rule::in(['approve', 'return_pic'])],
            'final_status' => ['sometimes', Rule::in(['SS', 'BSS'])],
            'recognized_amount' => ['nullable', 'string', 'max:32'],
            'decision_source' => ['sometimes', Rule::in(['verifier', 'external'])],
            'external_result_date' => ['required_if:decision_source,external', 'nullable', 'date_format:Y-m-d'],
            'external_result_reference' => ['required_if:decision_source,external', 'nullable', 'string', 'max:255'],
            'reason' => ['required_if:action,return_pic', 'nullable', 'string', 'max:2000'],
            'recommendation_id' => ['sometimes', 'integer'],
            'recommendation_ids' => [Rule::requiredIf(fn () => $request->input('action') === 'return_pic' && ! $request->filled('recommendation_id')), 'array'],
            'recommendation_ids.*' => ['required', 'integer', 'distinct'],
        ]);
        $this->workflow->finalize($request->user(), $finding, $data);

        return back()->with('success', 'Penilaian Verifikator disetujui.');
    }

    public function returnToVerifier(Request $request, Finding $finding): RedirectResponse
    {
        $data = $request->validate([
            'lock_version' => ['required', 'integer', 'min:0'], 'content_version' => ['required', 'integer', 'min:1'],
            'submission_id' => ['required', 'integer'], 'review_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:2000'],
            'recommendation_id' => ['sometimes', 'integer'],
            'recommendation_ids' => ['sometimes', 'array', 'min:1'], 'recommendation_ids.*' => ['required', 'integer', 'distinct'],
        ]);
        $this->workflow->returnToVerifier($request->user(), $finding, $data);

        return back()->with('success', 'Penilaian dikembalikan ke Verifikator.');
    }
}
