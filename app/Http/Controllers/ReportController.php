<?php

namespace App\Http\Controllers;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Services\AccessService;
use App\Services\FindingWorkflow;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __construct(private AccessService $access, private FindingWorkflow $workflow) {}

    /** @return array<string, array<mixed>> */
    public static function findingRules(string $prefix = ''): array
    {
        return [
            $prefix.'title' => ['required', 'string', 'max:255'], $prefix.'description' => ['nullable', 'string', 'max:20000'],
            $prefix.'audited_unit_id' => ['required', 'integer', 'exists:organizational_units,id'],
            $prefix.'handling_unit_id' => ['required', 'integer', 'exists:organizational_units,id'],
            $prefix.'initial_amount' => ['nullable', 'string', 'max:32'],
            $prefix.'recommendations' => ['required', 'array', 'min:1', 'max:200'],
            $prefix.'recommendations.*.id' => ['nullable', 'integer'],
            $prefix.'recommendations.*.content' => ['required', 'string', 'max:20000'],
            $prefix.'recommendations.*.kind' => ['required', Rule::in(['financial', 'nonfinancial'])],
            $prefix.'recommendations.*.amount' => ['nullable', 'string', 'max:32'],
        ];
    }

    public function index(Request $request): Response
    {
        $this->access->authorize($request->user(), 'reports.view');
        $filter = $request->validate(['source' => ['nullable', Rule::in(['APIP', 'BPK', 'BPKP'])], 'q' => ['nullable', 'string', 'max:200']]);
        $visible = $this->access->findings($request->user());
        $reports = AuditReport::query()->whereNull('archived_at')
            ->where(function ($q) use ($visible, $request) {
                $q->whereIn('id', (clone $visible)->select('audit_report_id'));
                if ($this->access->assignment($request->user())?->scope_type === 'global') {
                    $q->orWhereDoesntHave('findings');
                }
            })
            ->when($filter['source'] ?? null, fn ($q, $source) => $q->where('source', $source))
            ->when($filter['q'] ?? null, fn ($q, $term) => $q->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(title) LIKE ?', ['%'.mb_strtolower($term).'%'])->orWhereRaw('LOWER(report_number) LIKE ?', ['%'.mb_strtolower($term).'%']);
            }))
            ->withCount(['findings' => fn ($q) => $q->whereIn('id', (clone $visible)->select('id'))])
            ->orderByDesc('report_date')->orderByDesc('id')->paginate(20)->withQueryString();

        return Inertia::render('Reports/Index', [
            'reports' => $reports, 'filters' => ['source' => $filter['source'] ?? '', 'q' => $filter['q'] ?? ''],
            'units' => DB::table('organizational_units')->where('is_active', true)->orderBy('name')->get(),
            'exportJobs' => DB::table('export_jobs')->where('requested_by', $request->user()->id)->latest()->limit(10)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source' => ['required', Rule::in(['APIP', 'BPK', 'BPKP'])], 'report_date' => ['required', 'date_format:Y-m-d'],
            'title' => ['required', 'string', 'max:255'], 'report_number' => ['nullable', 'string', 'max:255'], 'issuer' => ['nullable', 'string', 'max:255'],
            'audit_year' => ['nullable', 'integer', 'between:1900,2200'], 'report_link' => ['nullable', 'url:http,https', 'max:2048'],
            'assignment_link' => ['nullable', 'url:http,https', 'max:2048'], 'findings' => ['required', 'array', 'min:1', 'max:100'],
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
        abort_unless($visible->isNotEmpty() || ($covers && $this->access->assignment($request->user())?->scope_type === 'global'), 404);
        $report->setRelation('findings', $visible);
        $payload = $report->toArray();
        $payload['lifecycle_events'] = $covers ? DB::table('report_lifecycle_events')->where('audit_report_id', $report->id)->orderByDesc('id')->get() : [];

        $financialSummary = ['recognized' => '0.00', 'remaining' => '0.00', 'unfinalized' => 0];
        if ($this->access->permissionAllowed($request->user(), 'finalizations.view')) {
            foreach ($visible as $finding) {
                if (! $finding->current_finalization_id) {
                    $financialSummary['unfinalized']++;

                    continue;
                }
                $items = DB::table('finalization_items as fi')->join('recommendations as r', 'r.id', '=', 'fi.recommendation_id')->where('fi.finalization_batch_id', $finding->current_finalization_id)->where('r.kind', 'financial')->select('fi.recognized_amount', 'r.effective_baseline_amount')->get();
                foreach ($items as $item) {
                    $financialSummary['recognized'] = bcadd($financialSummary['recognized'], FindingWorkflow::amount($item->recognized_amount), 2);
                    $financialSummary['remaining'] = bcadd($financialSummary['remaining'], bcsub(FindingWorkflow::amount($item->effective_baseline_amount), FindingWorkflow::amount($item->recognized_amount), 2), 2);
                }
            }
        } else {
            $financialSummary = null;
        }

        return Inertia::render('Reports/Show', [
            'report' => $payload, 'financialSummary' => $financialSummary, 'covers_report' => $covers,
            'eligible' => $covers ? ($report->lifecycle_status === 'open' && $visible->isNotEmpty() && $visible->every(fn (Finding $f) => $this->workflow->isComplete($f))) : null,
            'units' => DB::table('organizational_units')->where('is_active', true)->orderBy('name')->get(),
        ]);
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
        $data = $request->validate(['lock_version' => ['required', 'integer', 'min:0'], 'reason' => ['required', 'string', 'max:2000'], 'title' => ['required', 'string', 'max:255'], 'report_date' => ['required', 'date_format:Y-m-d'], 'report_number' => ['nullable', 'string', 'max:255'], 'issuer' => ['nullable', 'string', 'max:255']]);
        try {
            $this->workflow->correctReport($request->user(), $report, $data);
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') {
                throw ValidationException::withMessages(['title' => 'Identitas laporan sudah digunakan.']);
            }
            throw $e;
        }

        return back()->with('success', 'Koreksi laporan dicatat; penilaian temuan perlu diulang.');
    }
}
