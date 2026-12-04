<?php

namespace App\Http\Controllers;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Services\CompletionStatementService;
use App\Services\FindingWorkflow;
use App\Services\PermanentDeletionService;
use App\Services\ReportSla;
use App\Support\DateTime;
use App\Support\PublicId;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private AccessService $access, private FindingWorkflow $workflow, private CompletionStatementService $statements) {}

    /** @return array<string, array<mixed>> */
    public static function findingRules(string $prefix = ''): array
    {
        return [
            $prefix.'title' => ['required', 'string', 'max:512'], $prefix.'description' => ['nullable', 'string', 'max:20000'],
            $prefix.'audited_unit_id' => ['required', 'integer', 'exists:organizational_units,id'],
            $prefix.'handling_unit_id' => ['required', 'integer', 'exists:organizational_units,id'],
            $prefix.'recommendations' => ['required', 'array', 'min:1', 'max:200'],
            $prefix.'recommendations.*.id' => ['nullable', 'integer', 'distinct'],
            $prefix.'recommendations.*.content' => ['required', 'string', 'max:20000'],
            $prefix.'recommendations.*.kind' => ['required', Rule::in(['financial', 'nonfinancial'])],
            $prefix.'recommendations.*.amount' => ['nullable', 'string', 'max:32'],
        ];
    }

    public function create(Request $request): Response
    {
        $this->access->authorize($request->user(), 'reports.create');
        $this->access->authorize($request->user(), 'findings.create');

        return Inertia::render('Reports/Form', DateTime::payload(['report' => null, 'units' => DB::table('organizational_units')->where('is_active', true)->orderBy('name')->get()]));
    }

    public function edit(Request $request, AuditReport $report): Response
    {
        $this->access->authorize($request->user(), 'reports.correct');
        abort_unless($this->access->coversReport($request->user(), $report->id) && $report->lifecycle_status === 'open', 403);

        return Inertia::render('Reports/Form', DateTime::payload(['report' => $report, 'units' => []]));
    }

    public function index(Request $request): Response
    {
        $this->access->authorize($request->user(), 'reports.view');
        $filter = $request->validate([
            'source' => ['nullable', Rule::in(['APIP', 'BPK', 'BPKP'])],
            'q' => ['nullable', 'string', 'max:200'],
            'unit' => ['nullable', 'integer', 'exists:organizational_units,id'],
            'status' => ['nullable', Rule::in(['open', 'closed'])],
            'year' => ['nullable', 'integer', 'between:1900,2200'],
            'date_order' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
        $year = $filter['year'] ?? null;
        $dateOrder = $filter['date_order'] ?? 'desc';
        $visible = $this->access->findings($request->user());
        $reports = $this->access->reports($request->user())->whereNull('archived_at')
            ->when($filter['source'] ?? null, fn ($q, $source) => $q->where('source', $source))
            ->when($filter['unit'] ?? null, fn ($q, $unit) => $q->where('audited_unit_id', $unit))
            ->when($filter['status'] ?? null, fn ($q, $status) => $q->where('lifecycle_status', $status))
            ->when($filter['q'] ?? null, fn ($q, $term) => $q->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(title) LIKE ?', ['%'.mb_strtolower($term).'%'])->orWhereRaw('LOWER(report_number) LIKE ?', ['%'.mb_strtolower($term).'%']);
            }));
        $years = (clone $reports)->reorder()->whereNotNull('audit_year')->distinct()->pluck('audit_year')
            ->push(now()->year)->when($year, fn ($years) => $years->push((int) $year))
            ->unique()->sortDesc()->values();
        $reports->when($year, fn ($q, $year) => $q->where('audit_year', $year));
        $summaryFindings = (clone $visible)->whereIn('audit_report_id', (clone $reports)->select('audit_reports.id'));
        $summary = [
            'reports' => (clone $reports)->count(),
            'findings' => (clone $summaryFindings)->count(),
            'recommendations' => DB::table('recommendations')->whereNull('archived_at')->whereIn('finding_id', (clone $summaryFindings)->select('findings.id'))->count(),
            'open_reports' => (clone $reports)->where('lifecycle_status', 'open')->count(),
        ];
        $reports = $reports->withCount(['findings' => fn ($q) => $q->whereIn('id', (clone $visible)->select('id'))])
            ->addSelect(['recommendations_count' => DB::table('recommendations as list_recommendations')
                ->join('findings as list_findings', 'list_findings.id', '=', 'list_recommendations.finding_id')
                ->selectRaw('COUNT(*)')->whereColumn('list_findings.audit_report_id', 'audit_reports.id')
                ->whereNull('list_recommendations.archived_at')
                ->whereIn('list_findings.id', (clone $visible)->select('id'))])
            ->orderBy('audit_year', $dateOrder)->orderBy('report_date', $dateOrder)->orderBy('id', $dateOrder)->paginate(20)->withQueryString();

        return Inertia::render('Reports/Index', DateTime::payload([
            'reports' => $reports, 'summary' => $summary, 'years' => $years,
            'filters' => ['source' => $filter['source'] ?? '', 'q' => $filter['q'] ?? '', 'unit' => (string) ($filter['unit'] ?? ''), 'status' => $filter['status'] ?? '', 'year' => (string) ($year ?? ''), 'date_order' => $dateOrder],
            'units' => DB::table('organizational_units')->where('is_active', true)->orderBy('name')->get(),
        ]));
    }

    public function destroy(Request $request, AuditReport $report): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|min:5|max:2000', 'confirmation' => 'required|in:HAPUS', 'lock_version' => 'required|integer|min:0']);
        try {
            app(PermanentDeletionService::class)->report($request->user(), $report->id, (int) $data['lock_version'], $data['reason']);
        } catch (QueryException $error) {
            if (! in_array((string) $error->getCode(), ['23503', '23000', '40001', '40P01'], true)) {
                throw $error;
            }
            throw ValidationException::withMessages(['reason' => 'Penghapusan dibatalkan karena relasi data berubah. Muat ulang halaman dan coba kembali.']);
        }

        return to_route('reports.index')->with('success', 'Laporan dan seluruh transaksi turunannya dihapus permanen.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source' => ['required', Rule::in(['APIP', 'BPK', 'BPKP'])], 'report_date' => ['required', 'date_format:Y-m-d'],
            'title' => ['required', 'string', 'max:512'], 'report_number' => ['nullable', 'string', 'max:255'], 'issuer' => ['nullable', 'string', 'max:255'],
            'audit_year' => ['nullable', 'integer', 'between:1900,2200'], 'report_link' => ['nullable', 'url:http,https', 'max:2048'],
            'assignment_link' => ['nullable', 'url:http,https', 'max:2048'], 'findings' => ['required', 'array', 'min:1', 'max:200'],
            ...self::findingRules('findings.*.'),
        ]);
        try {
            $report = $this->workflow->createReport($request->user(), $data);
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') {
                throw ValidationException::withMessages(['title' => 'Laporan dengan sumber, tanggal, dan judul yang sama sudah tercatat.']);
            }
            throw $e;
        }

        return to_route('reports.show', $report)->with('success', 'Laporan dan temuan berhasil dicatat.');
    }

    public function show(Request $request, AuditReport $report): Response
    {
        $this->access->authorize($request->user(), 'reports.view');
        $visible = $this->access->findings($request->user())->where('audit_report_id', $report->id)->with('recommendations')->get();
        $covers = $this->access->coversReport($request->user(), $report->id);
        abort_unless($covers, 404);
        $report->setRelation('findings', $visible);
        $payload = $report->toArray();
        $historicalBatch = DB::table('historical_import_recommendations as hir')
            ->join('historical_import_batches as hib', 'hib.id', '=', 'hir.batch_id')
            ->where('hir.audit_report_id', $report->id)
            ->first(['hib.cutoff_date', 'hib.imported_at', 'hib.source_metadata', 'hir.source_report_id']);
        $payload['historical_import'] = $historicalBatch ? [
            'cutoff_date' => $historicalBatch->cutoff_date,
            'imported_at' => $historicalBatch->imported_at,
            'source_report_id' => $historicalBatch->source_report_id,
            'source_metadata' => json_decode($historicalBatch->source_metadata, true),
        ] : null;
        $payload['findings'] = $visible->map(function (Finding $finding) {
            return $finding->toArray() + ['historically_complete' => $this->workflow->isHistoricallyComplete($finding)];
        })->all();
        $payload['lifecycle_events'] = $covers ? DB::table('report_lifecycle_events as events')
            ->leftJoin('users as actors', 'actors.id', '=', 'events.actor_id')
            ->where('events.audit_report_id', $report->id)
            ->orderByDesc('events.id')
            ->get(['events.*', 'actors.name as actor_name']) : [];
        $payload['sla_days'] = $covers ? app(ReportSla::class)->days($report) : null;

        $financialSummary = ['recognized' => '0.00', 'remaining' => '0.00', 'unfinalized' => 0,
            'needs_followup' => $visible->where('business_status', '!=', 'SS')->count(), 'total_findings' => $visible->count()];
        $visibleIds = $visible->pluck('id');
        $historicalByFinding = DB::table('historical_import_recommendations')
            ->whereIn('finding_id', $visibleIds)
            ->get()
            ->groupBy('finding_id');
        if ($this->access->permissionAllowed($request->user(), 'finalizations.view')) {
            foreach ($visible as $finding) {
                $historical = ($historicalByFinding->get($finding->id) ?? collect())->keyBy('recommendation_id');
                $items = DB::table('recommendations as r')->leftJoin('finalization_items as fi', function ($join) {
                    $join->on('fi.finalization_batch_id', '=', 'r.current_finalization_id')
                        ->on('fi.recommendation_id', '=', 'r.id')->on('fi.recommendation_version', '=', 'r.content_version');
                })->where('r.finding_id', $finding->id)->whereNull('r.archived_at')->where('r.kind', 'financial')
                    ->get(['r.id', 'r.business_status', 'r.effective_baseline_amount', 'fi.recognized_amount']);
                foreach ($items as $item) {
                    $snapshot = $historical->get($item->id);
                    $recognized = $item->recognized_amount;
                    if ($recognized === null && $snapshot?->source_status === 'SS' && $item->business_status === 'SS') {
                        $recognized = $snapshot->followup_amount ?? '0';
                    }
                    if ($recognized === null) {
                        $financialSummary['unfinalized']++;

                        continue;
                    }
                    $recognized = FindingWorkflow::amount($recognized);
                    $financialSummary['recognized'] = bcadd($financialSummary['recognized'], $recognized, 2);
                    $financialSummary['remaining'] = bcadd($financialSummary['remaining'], bcsub(FindingWorkflow::amount($item->effective_baseline_amount), $recognized, 2), 2);
                }
            }
        } else {
            $financialSummary = null;
        }

        $allComplete = $covers && $visible->isNotEmpty() && $visible->every(fn (Finding $f) => $this->workflow->isComplete($f));
        $historicalClosure = $allComplete && $visible->every(fn (Finding $f) => $this->workflow->isHistoricallyComplete($f));
        $statement = $covers ? $this->statements->current($report) : null;
        $statementHistory = $covers && $this->access->permissionAllowed($request->user(), 'reports.statement_view')
            ? DB::table('completion_statements as s')->join('file_assets as a', 'a.id', '=', 's.file_asset_id')->where('s.audit_report_id', $report->id)->orderByDesc('s.id')->get(['s.id', 's.public_id', 's.uploaded_at', 's.uploaded_by', 's.invalidated_at', 'a.original_name'])->map(function ($item) use ($statement) {
                $item->is_current = $statement && $statement->id === $item->id;

                return $item;
            }) : [];

        return Inertia::render('Reports/Show', DateTime::payload([
            'report' => $payload, 'financialSummary' => $financialSummary, 'covers_report' => $covers,
            'eligible' => $covers ? ($report->lifecycle_status === 'open' && $allComplete && ($historicalClosure || $statement !== null)) : null,
            'all_complete' => $allComplete, 'historical_closure' => $historicalClosure, 'statement_current' => $statement !== null, 'statements' => $statementHistory,
            'units' => DB::table('organizational_units')->where('is_active', true)->orderBy('name')->get(),
        ]));
    }

    public function uploadStatement(Request $request, AuditReport $report): RedirectResponse
    {
        $this->access->authorize($request->user(), 'reports.statement_upload');
        abort_unless($this->access->coversReport($request->user(), $report->id), 403);
        $data = $request->validate([
            'lock_version' => ['required', 'integer', 'min:0'],
            'statement' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);
        $this->statements->upload($request->user(), $report, (int) $data['lock_version'], $request->file('statement'));

        return back()->with('success', 'Surat Pernyataan Tuntas tersimpan untuk kondisi penyelesaian laporan saat ini.');
    }

    public function downloadStatement(Request $request, AuditReport $report, string $statement): StreamedResponse
    {
        $this->access->authorize($request->user(), 'reports.statement_view');
        abort_unless($this->access->coversReport($request->user(), $report->id), 403);
        $record = PublicId::where(DB::table('completion_statements'), $statement)->where('audit_report_id', $report->id)->first();
        abort_unless($record !== null, 404);
        $asset = DB::table('file_assets')->where('id', $record->file_asset_id)->first();
        abort_unless($asset && $asset->scan_status === 'validated' && Storage::disk($asset->storage_disk)->exists($asset->storage_key), 404);
        app(AuditService::class)->record('reports.statement_downloaded', 'audit_report', $report->id, ['statement_id' => $record->id]);

        return Storage::disk($asset->storage_disk)->download($asset->storage_key, $asset->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function close(Request $request, AuditReport $report): RedirectResponse
    {
        $data = $request->validate(['lock_version' => ['required', 'integer', 'min:0'], 'reason' => ['required', 'string', 'max:2000']]);
        $this->workflow->changeReport($request->user(), $report, $data, false);

        return back()->with('success', 'Laporan ditutup. Perubahan bisnis sekarang dikunci.');
    }

    public function reopen(Request $request, AuditReport $report): RedirectResponse
    {
        $data = $request->validate(['lock_version' => ['required', 'integer', 'min:0'], 'reason' => ['required', 'string', 'max:2000'], 'affected_finding_ids' => ['required', 'array', 'min:1'], 'affected_finding_ids.*' => ['required', 'integer', 'distinct']]);
        $this->workflow->changeReport($request->user(), $report, $data, true);

        return back()->with('success', 'Laporan dibuka kembali. Penilaian temuan terdampak harus diulang.');
    }

    public function correct(Request $request, AuditReport $report): RedirectResponse
    {
        $data = $request->validate(['lock_version' => ['required', 'integer', 'min:0'], 'reason' => ['required', 'string', 'max:2000'], 'title' => ['required', 'string', 'max:512'], 'report_date' => ['required', 'date_format:Y-m-d'], 'report_number' => ['nullable', 'string', 'max:255'], 'issuer' => ['nullable', 'string', 'max:255']]);
        try {
            $this->workflow->correctReport($request->user(), $report, $data);
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') {
                throw ValidationException::withMessages(['title' => 'Identitas laporan sudah digunakan.']);
            }
            throw $e;
        }

        return to_route('reports.show', $report)->with('success', 'Koreksi identitas laporan dicatat. Penilaian saran tetap dipertahankan.');
    }
}
