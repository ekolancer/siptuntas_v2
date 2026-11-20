<?php

namespace App\Http\Controllers;

use App\Services\AccessService;
use App\Services\FindingWorkflow;
use App\Services\RecommendationAgeSla;
use App\Services\RecommendationPicSla;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AccessService $access): Response
    {
        $slaReminder = null;
        if ($request->session()->pull('sla_reminder_pending', false)
            && app(SettingsService::class)->get('sla.reminder_enabled', false)) {
            $slaReminder = $this->slaReminderSummary();
        }
        if (! $access->permissionAllowed($request->user(), 'dashboards.view')) {
            return Inertia::render('Dashboard', ['accessPending' => $access->assignment($request->user()) === null, 'slaReminder' => $slaReminder]);
        }

        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:1900,9999'],
            'source' => ['nullable', 'in:APIP,BPK,BPKP'],
            'unit' => ['nullable', 'integer', 'min:1'],
        ]);
        $assignment = $access->assignment($request->user());
        $scope = $assignment?->scope_type;
        $base = $access->findings($request->user())->whereNull('findings.archived_at')
            ->join('audit_reports as ar', 'ar.id', '=', 'findings.audit_report_id')->whereNull('ar.archived_at')
            ->when($filters['year'] ?? null, fn ($q, $year) => $q->where('ar.audit_year', $year))
            ->when($filters['source'] ?? null, fn ($q, $source) => $q->where('ar.source', $source))
            ->when($filters['unit'] ?? null, function ($q, $unit) use ($scope) {
                if ($scope !== 'audited_eselon2') {
                    $unitIds = DB::table('organizational_units')->select('id')->where('id', $unit)
                        ->orWhere(fn ($children) => $children->where('parent_id', $unit)->where('organization_level', 'eselon2'));
                    $q->whereIn('findings.audited_unit_id', $unitIds);
                } else {
                    $q->where('findings.audited_unit_id', $unit);
                }
            });
        $optionBase = $access->findings($request->user())->whereNull('findings.archived_at')
            ->join('audit_reports as ar', 'ar.id', '=', 'findings.audit_report_id')->whereNull('ar.archived_at');
        $optionBase->when($scope === 'audited_eselon1', fn ($q) => $q->whereIn('findings.audited_unit_id', DB::table('organizational_units')
            ->select('id')->where('id', $assignment->scope_unit_id)->orWhere('parent_id', $assignment->scope_unit_id)));
        $options = (clone $optionBase)->join('organizational_units as ou', 'ou.id', '=', 'findings.audited_unit_id')
            ->select('ar.audit_year', 'ar.source', 'ou.id as unit_id')->distinct()->get();
        $empty = fn () => ['findings' => 0, 'recommendations' => 0, 'amount' => '0.00',
            'statuses' => array_fill_keys(['SS', 'BSS', 'BTL'], ['count' => 0, 'amount' => '0.00'])];
        $rows = [];
        foreach ((clone $base)->select('findings.id', 'ar.audit_year')->toBase()->cursor() as $finding) {
            $key = $finding->audit_year ?? 'unknown';
            $rows[$key] ??= ['year' => $finding->audit_year] + $empty();
            $rows[$key]['findings']++;
        }

        $units = DB::table('organizational_units')->get(['id', 'name', 'parent_id', 'organization_level'])->keyBy('id');
        $filterUnits = $options->pluck('unit_id')->unique()
            ->map(function ($id) use ($units, $scope) {
                $unit = $units->get($id);

                return $scope === 'audited_eselon2' || $unit?->organization_level === 'eselon1'
                    ? $unit
                    : $units->get($unit?->parent_id);
            })
            ->filter(fn ($unit) => $unit && ($scope === 'audited_eselon2' || $unit->organization_level === 'eselon1'))
            ->unique('id')->sortBy('name')->values()
            ->map(fn ($unit) => ['id' => $unit->id, 'name' => $unit->name]);
        $scopedFindingIds = (clone $base)->select('findings.id')->pluck('findings.id');
        $latestReturnIds = DB::table('finding_returns')->whereIn('finding_id', $scopedFindingIds)
            ->selectRaw('MAX(id)')->groupBy('finding_id', 'destination');
        $latestReturns = DB::table('finding_returns')->whereIn('id', $latestReturnIds)
            ->get(['finding_id', 'destination', 'recommendation_ids'])
            ->keyBy(fn ($row) => $row->finding_id.':'.$row->destination);
        $unitRows = [];
        $unitFindingIds = [];
        $directEselon1Rows = [];
        $queues = ['awaiting_evidence' => 0, 'pic_revision' => 0, 'awaiting_verification' => 0, 'awaiting_validation' => 0, 'verifier_revision' => 0];
        $picItems = [];
        $picSla = array_fill_keys(['normal', 'urgent', 'critical', 'overdue', 'paused'], 0);
        $slaCounts = array_fill_keys(['normal', 'urgent', 'critical', 'overdue', 'paused'], 0);
        $slaSettings = app(SettingsService::class)->get('sla.recommendation_age', []) + RecommendationAgeSla::DEFAULTS;
        $picStages = [
            'awaiting_evidence' => 'awaiting_evidence',
            'pic_revision' => 'pic_revision',
            'awaiting_verification' => 'awaiting_verification',
            'awaiting_validation' => 'awaiting_verification',
            'verifier_revision' => 'awaiting_verification',
        ];
        $picQueues = array_fill_keys(array_values($picStages), 0);
        $picShown = $picQueues;
        $tracksAge = in_array($scope, ['global', 'audited_eselon1'], true);
        $slaBuckets = $tracksAge ? RecommendationAgeSla::buckets($slaSettings) : [];
        $today = now('Asia/Jakarta')->startOfDay();
        $itemRows = (clone $base)->join('organizational_units as ou', 'ou.id', '=', 'findings.audited_unit_id')
            ->join('recommendations as r', 'r.finding_id', '=', 'findings.id')->whereNull('r.archived_at')
            ->join('audit_reports as item_report', 'item_report.id', '=', 'findings.audit_report_id')
            ->leftJoin('finalization_items as fi', function ($join) {
                $join->on('fi.finalization_batch_id', '=', 'findings.current_finalization_id')
                    ->on('fi.recommendation_id', '=', 'r.id')->on('fi.recommendation_version', '=', 'r.content_version');
            })->select('ar.audit_year', 'item_report.report_number', 'findings.id as finding_id', 'findings.workflow_stage', 'findings.business_status',
                'ou.id as unit_id', 'r.id as recommendation_id', 'r.kind', 'r.effective_baseline_amount',
                'item_report.source', 'fi.final_status')
            ->selectRaw('EXISTS (SELECT 1 FROM historical_import_recommendations hir WHERE hir.recommendation_id = r.id) as is_historical')
            ->orderBy('r.id')->toBase()->get();
        $findingUnits = [];
        foreach ($itemRows as $item) {
            $findingUnits[$item->finding_id] = $item->unit_id;
            $item->effective_status = $item->final_status ?? ($item->is_historical ? $item->business_status : 'BTL');
        }
        $slaResults = [];
        if ($tracksAge || $scope === 'audited_eselon2') {
            $slaResults = app(RecommendationPicSla::class)->evaluateMany($itemRows->filter(fn ($row) => $row->effective_status !== 'SS')->all());
        }
        foreach ($itemRows as $item) {
            $key = $item->audit_year ?? 'unknown';
            $rows[$key] ??= ['year' => $item->audit_year] + $empty();
            $status = $item->effective_status;
            $amount = $item->kind === 'financial' ? FindingWorkflow::amount($item->effective_baseline_amount) : '0.00';
            $rows[$key]['recommendations']++;
            $rows[$key]['amount'] = bcadd($rows[$key]['amount'], $amount, 2);
            $rows[$key]['statuses'][$status] ??= ['count' => 0, 'amount' => '0.00'];
            $rows[$key]['statuses'][$status]['count']++;
            $rows[$key]['statuses'][$status]['amount'] = bcadd($rows[$key]['statuses'][$status]['amount'], $amount, 2);

            $unit = $units->get($item->unit_id);
            $unitId = $scope === 'global' && $unit?->organization_level !== 'eselon1' ? ($unit?->parent_id ?: $item->unit_id) : $item->unit_id;
            $isDirectEselon1 = $scope === 'audited_eselon1' && $item->unit_id === $assignment->scope_unit_id;
            $targetId = $isDirectEselon1 ? 0 : $unitId;
            $unitFindingIds[$targetId][$item->finding_id] = true;
            if ($isDirectEselon1) {
                $target = &$directEselon1Rows[$targetId];
            } else {
                $target = &$unitRows[$targetId];
            }
            if (! isset($target)) {
                $target = ['unit_id' => $targetId, 'unit' => $isDirectEselon1 ? 'Langsung pada Eselon 1' : ($units->get($unitId)->name ?? 'Unit belum dipetakan')] + $empty();
            }
            $target['recommendations']++;
            $target['statuses'][$status]['count']++;
            $target['statuses'][$status]['amount'] = bcadd($target['statuses'][$status]['amount'], $amount, 2);
            unset($target);

            if ($status !== 'SS') {
                $stage = $item->workflow_stage;
                $queued = false;
                if (isset($queues[$stage]) && ! in_array($stage, ['pic_revision', 'verifier_revision'], true)) {
                    $queued = true;
                } elseif (in_array($stage, ['pic_revision', 'verifier_revision'], true)) {
                    $destination = $stage === 'pic_revision' ? 'pic' : 'verifier';
                    $return = $latestReturns->get($item->finding_id.':'.$destination);
                    $returnedIds = $return ? json_decode($return->recommendation_ids, true) : [];
                    if (in_array($item->recommendation_id, array_map('intval', $returnedIds ?: []), true)) {
                        $queued = true;
                    }
                }
                if ($queued) {
                    $queues[$stage]++;
                    if ($scope === 'audited_eselon2') {
                        $group = $picStages[$stage];
                        $picQueues[$group]++;
                    }
                }
                if ($tracksAge || $scope === 'audited_eselon2') {
                    $sla = $slaResults[$item->recommendation_id] ?? ['days' => 0, 'paused' => false, 'running' => false, 'finished' => false, 'days_remaining' => 60];
                    $ageDays = $sla['days'];
                    $ageCategory = ($sla['historical'] ?? false) ? 'overdue' : RecommendationAgeSla::classify($ageDays, $sla['thresholds'] ?? $slaSettings)['key'];
                    if ($tracksAge) {
                        foreach ($slaBuckets as $index => $bucket) {
                            if ($bucket['key'] === $ageCategory) {
                                $slaBuckets[$index]['value']++;
                                break;
                            }
                        }
                    }
                    if ($tracksAge) {
                        $slaCounts[$sla['paused'] ? 'paused' : $ageCategory]++;
                    }
                    if ($scope === 'audited_eselon2') {
                        $picSla[$sla['paused'] ? 'paused' : RecommendationAgeSla::classify($ageDays, $slaSettings)['key']]++;
                    }
                }
                if ($scope === 'audited_eselon2' && isset($picStages[$item->workflow_stage]) && $queued) {
                    $picSlaDetail = $slaResults[$item->recommendation_id] ?? ['days' => 0, 'paused' => false, 'running' => false, 'finished' => false, 'days_remaining' => 60];
                    $picGroup = $picStages[$item->workflow_stage];
                    if ($picShown[$picGroup] < 10) {
                        $picShown[$picGroup]++;
                        $picItems[] = ['finding_id' => $item->finding_id, 'recommendation_id' => $item->recommendation_id,
                            'report_number' => $item->report_number,
                            'source' => $item->source, 'stage' => $item->workflow_stage, 'group' => $picStages[$item->workflow_stage],
                            'sla_days' => $picSlaDetail['days'], 'days_remaining' => $picSlaDetail['days_remaining'],
                            'days_overdue' => max(0, $picSlaDetail['days'] - (int) ($slaSettings['sla.critical_days'] ?? 60)),
                            'sla_status' => $picSlaDetail['paused'] ? 'Dijeda' : RecommendationAgeSla::classify($picSlaDetail['days'], $slaSettings)['name'],
                            'sla_paused' => $picSlaDetail['paused']];
                    }
                }
            }

        }

        foreach ($findingUnits as $findingId => $auditedUnitId) {
            $unit = $units->get($auditedUnitId);
            $unitId = $scope === 'global' && $unit?->organization_level !== 'eselon1' ? ($unit?->parent_id ?: $auditedUnitId) : $auditedUnitId;
            $isDirectEselon1 = $scope === 'audited_eselon1' && $auditedUnitId === $assignment->scope_unit_id;
            if ($isDirectEselon1) {
                $directEselon1Rows[0] ??= ['unit_id' => 0, 'unit' => 'Langsung pada Eselon 1'] + $empty();
                $directEselon1Rows[0]['findings']++;
                $unitFindingIds[0][$findingId] = true;
            } else {
                $unitRows[$unitId] ??= ['unit_id' => $unitId, 'unit' => $units->get($unitId)->name ?? 'Unit belum dipetakan'] + $empty();
                $unitRows[$unitId]['findings']++;
                $unitFindingIds[$unitId][$findingId] = true;
            }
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
        foreach ($unitRows as $id => &$row) {
            $row['findings'] = count($unitFindingIds[$id] ?? []);
        }
        unset($row);
        foreach ($directEselon1Rows as $id => &$row) {
            $row['findings'] = count($unitFindingIds[$id] ?? []);
        }
        unset($row);
        if ($scope === 'audited_eselon1') {
            $unitRows = array_merge(array_values($unitRows), $directEselon1Rows);
        }
        $unitRows = array_values($unitRows);
        foreach ($unitRows as &$unitRow) {
            $unitRow['completed_percent'] = $this->completedPercent($unitRow['statuses']['SS']['count'], $unitRow['recommendations']);
            $unitRow['unfinished'] = $unitRow['recommendations'] - $unitRow['statuses']['SS']['count'];
        }
        unset($unitRow);
        $analytics = ['rows' => array_values($rows), 'totals' => $totals];

        return Inertia::render('Dashboard', [
            'analytics' => $analytics,
            'slaReminder' => $slaReminder,
            'scope' => $scope,
            'eselon1Unit' => $scope === 'audited_eselon1' ? [
                'id' => $assignment->scope_unit_id,
                'name' => $units->get($assignment->scope_unit_id)?->name,
            ] : null,
            'globalAnalytics' => $scope === 'global' ? ['units' => $unitRows, 'queues' => $queues, 'ageBuckets' => $slaBuckets, 'sla' => $slaCounts] : null,
            'unitAnalytics' => $scope === 'audited_eselon1' ? $unitRows : null,
            'unitAgeBuckets' => $scope === 'audited_eselon1' ? $slaBuckets : null,
            'slaSettings' => $tracksAge || $scope === 'audited_eselon2' ? array_intersect_key($slaSettings, RecommendationAgeSla::DEFAULTS) : null,
            'picAnalytics' => $scope === 'audited_eselon2' ? [
                'unit' => $units->get($assignment->scope_unit_id)?->name,
                'queues' => $picQueues,
                'items' => $picItems,
                'sla' => $picSla,
            ] : null,
            'filters' => ['year' => (string) ($filters['year'] ?? ''), 'source' => $filters['source'] ?? '', 'unit' => (string) ($filters['unit'] ?? '')],
            'filterOptions' => [
                'years' => $options->pluck('audit_year')->filter()->unique()->sortDesc()->values(),
                'sources' => $options->pluck('source')->unique()->sort()->values(),
                'units' => $filterUnits,
            ],
        ]);
    }

    private function completedPercent(int $completed, int $total): float
    {
        return $total > 0 ? round($completed * 100 / $total, 1) : 0.0;
    }

    /** @return array<string, mixed> */
    private function slaReminderSummary(): array
    {
        $settings = app(SettingsService::class)->get('sla.recommendation_age', []) + RecommendationAgeSla::DEFAULTS;
        $units = DB::table('organizational_units')->get(['id', 'name', 'parent_id', 'organization_level'])->keyBy('id');
        $items = DB::table('recommendations as r')
            ->join('findings as f', 'f.id', '=', 'r.finding_id')
            ->join('audit_reports as ar', 'ar.id', '=', 'f.audit_report_id')
            ->join('organizational_units as ou', 'ou.id', '=', 'f.audited_unit_id')
            ->leftJoin('finalization_items as fi', function ($join) {
                $join->on('fi.finalization_batch_id', '=', 'f.current_finalization_id')
                    ->on('fi.recommendation_id', '=', 'r.id')->on('fi.recommendation_version', '=', 'r.content_version');
            })->whereNull('r.archived_at')->whereNull('f.archived_at')->whereNull('ar.archived_at')
            ->where(fn ($query) => $query->whereNull('fi.final_status')->orWhere('fi.final_status', '!=', 'SS'))
            ->get(['r.id as recommendation_id', 'f.id as finding_id', 'f.workflow_stage', 'ou.id as unit_id', 'fi.final_status']);
        $latestReturns = DB::table('finding_returns')->whereIn('finding_id', $items->pluck('finding_id')->unique())
            ->where('destination', 'pic')->orderByDesc('id')->get(['finding_id', 'recommendation_ids'])
            ->unique('finding_id')->keyBy('finding_id');
        $sla = app(RecommendationPicSla::class)->evaluateMany($items->all());
        $summary = [];
        foreach ($items as $item) {
            $stage = $item->workflow_stage;
            $picHasItem = in_array($stage, ['awaiting_evidence', 'awaiting_verification', 'awaiting_validation'], true);
            if (in_array($stage, ['pic_revision', 'verifier_revision'], true)) {
                $return = $latestReturns->get($item->finding_id);
                $returnedIds = $return ? json_decode($return->recommendation_ids, true) : [];
                $picHasItem = $stage === 'pic_revision' && in_array($item->recommendation_id, array_map('intval', $returnedIds ?: []), true);
            }
            $age = $sla[$item->recommendation_id] ?? null;
            if (! $picHasItem || ! $age || $age['paused'] || $age['finished']) {
                continue;
            }
            $category = ($age['historical'] ?? false) ? 'overdue' : RecommendationAgeSla::classify($age['days'], $settings)['key'];
            if (! in_array($category, ['critical', 'overdue'], true)) {
                continue;
            }
            $unit = $units->get($item->unit_id);
            $eselon1 = $unit?->organization_level === 'eselon1' ? $unit : $units->get($unit?->parent_id);
            $eselon2 = $unit?->organization_level === 'eselon2' ? $unit : null;
            $key = ($eselon1->id ?? 0).':'.($eselon2->id ?? 0);
            $summary[$key] ??= ['eselon1' => $eselon1->name ?? 'Unit belum dipetakan', 'eselon2' => $eselon2->name ?? 'Langsung pada Eselon 1', 'critical' => 0, 'overdue' => 0];
            $summary[$key][$category === 'critical' ? 'critical' : 'overdue']++;
        }
        $rows = collect($summary)->sortBy([['overdue', 'desc'], ['critical', 'desc'], ['eselon1', 'asc'], ['eselon2', 'asc']])->values();

        return ['critical_label' => 'Kritis · sisa SLA < '.((int) $settings['sla.critical_days'] - (int) $settings['sla.urgent_days']).' hari',
            'rows' => $rows, 'totals' => ['critical' => $rows->sum('critical'), 'overdue' => $rows->sum('overdue')]];
    }
}
