<?php

namespace App\Http\Controllers;

use App\Services\AccessService;
use App\Services\FindingWorkflow;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AccessService $access): Response
    {
        if (! $access->permissionAllowed($request->user(), 'dashboards.view')) {
            return Inertia::render('Dashboard', [
                'accessPending' => $access->assignment($request->user()) === null,
            ]);
        }
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:1900,9999'],
            'source' => ['nullable', 'in:APIP,BPK,BPKP'],
            'unit' => ['nullable', 'integer', 'min:1'],
        ]);
        $base = $access->findings($request->user())->whereNull('findings.archived_at')
            ->join('audit_reports as ar', 'ar.id', '=', 'findings.audit_report_id')->whereNull('ar.archived_at');
        $options = (clone $base)->join('organizational_units as ou', 'ou.id', '=', 'findings.audited_unit_id')
            ->select('ar.audit_year', 'ar.source', 'ou.id as unit_id', 'ou.name as unit_name')->distinct()->get();
        $base->when($filters['year'] ?? null, fn ($q, $year) => $q->where('ar.audit_year', $year))
            ->when($filters['source'] ?? null, fn ($q, $source) => $q->where('ar.source', $source))
            ->when($filters['unit'] ?? null, fn ($q, $unit) => $q->where('findings.audited_unit_id', $unit));
        $empty = fn () => ['findings' => 0, 'recommendations' => 0, 'amount' => '0.00',
            'statuses' => array_fill_keys(['SS', 'BSS', 'BTL'], ['count' => 0, 'amount' => '0.00'])];
        $rows = [];
        foreach ((clone $base)->select('findings.id', 'ar.audit_year')->cursor() as $finding) {
            $key = $finding->audit_year ?? 'unknown';
            $rows[$key] ??= ['year' => $finding->audit_year] + $empty();
            $rows[$key]['findings']++;
        }
        $items = (clone $base)->join('recommendations as r', 'r.finding_id', '=', 'findings.id')
            ->whereNull('r.archived_at')
            ->leftJoin('finalization_items as fi', function ($join) {
                $join->on('fi.finalization_batch_id', '=', 'findings.current_finalization_id')
                    ->on('fi.recommendation_id', '=', 'r.id')->on('fi.recommendation_version', '=', 'r.content_version');
            })->select('ar.audit_year', 'r.kind', 'r.effective_baseline_amount', 'fi.final_status')->cursor();
        foreach ($items as $item) {
            $key = $item->audit_year ?? 'unknown';
            $status = in_array($item->final_status, ['SS', 'BSS'], true) ? $item->final_status : 'BTL';
            $amount = $item->kind === 'financial' ? FindingWorkflow::amount($item->effective_baseline_amount) : '0.00';
            $rows[$key]['recommendations']++;
            $rows[$key]['amount'] = bcadd($rows[$key]['amount'], $amount, 2);
            $rows[$key]['statuses'][$status]['count']++;
            $rows[$key]['statuses'][$status]['amount'] = bcadd($rows[$key]['statuses'][$status]['amount'], $amount, 2);
        }
        ksort($rows);
        $totals = $empty();
        foreach ($rows as $row) {
            $totals['findings'] += $row['findings'];
            $totals['recommendations'] += $row['recommendations'];
            $totals['amount'] = bcadd($totals['amount'], $row['amount'], 2);
            foreach (['SS', 'BSS', 'BTL'] as $status) {
                $totals['statuses'][$status]['count'] += $row['statuses'][$status]['count'];
                $totals['statuses'][$status]['amount'] = bcadd($totals['statuses'][$status]['amount'], $row['statuses'][$status]['amount'], 2);
            }
        }

        return Inertia::render('Dashboard', [
            'analytics' => ['rows' => array_values($rows), 'totals' => $totals],
            'filters' => ['year' => (string) ($filters['year'] ?? ''), 'source' => $filters['source'] ?? '', 'unit' => (string) ($filters['unit'] ?? '')],
            'filterOptions' => [
                'years' => $options->pluck('audit_year')->filter()->unique()->sortDesc()->values(),
                'sources' => $options->pluck('source')->unique()->sort()->values(),
                'units' => $options->unique('unit_id')->sortBy('unit_name')->map(fn ($item) => ['id' => $item->unit_id, 'name' => $item->unit_name])->values(),
            ],
        ]);
    }
}
