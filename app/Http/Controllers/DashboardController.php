<?php

namespace App\Http\Controllers;

use App\Services\AccessService;
use App\Services\FindingWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AccessService $access): Response|RedirectResponse
    {
        if (! $access->permissionAllowed($request->user(), 'dashboards.view')) {
            return $access->assignment($request->user())
                ? Inertia::render('Dashboard')
                : redirect('/settings/profile');
        }
        $access->authorize($request->user(), 'dashboards.view');
        $base = $access->findings($request->user())->whereNull('findings.archived_at');
        $recognized = '0.00';
        $remaining = '0.00';
        $unfinalized = 0;
        foreach ((clone $base)->select('id', 'current_finalization_id')->cursor() as $finding) {
            if (! $finding->current_finalization_id) {
                $unfinalized++;

                continue;
            }
            $items = DB::table('finalization_items as fi')->join('recommendations as r', 'fi.recommendation_id', '=', 'r.id')
                ->where('fi.finalization_batch_id', $finding->current_finalization_id)->where('r.kind', 'financial')
                ->select('fi.recognized_amount', 'r.effective_baseline_amount')->get();
            foreach ($items as $item) {
                $recognized = bcadd($recognized, FindingWorkflow::amount($item->recognized_amount), 2);
                $remaining = bcadd($remaining, bcsub(FindingWorkflow::amount($item->effective_baseline_amount), FindingWorkflow::amount($item->recognized_amount), 2), 2);
            }
        }
        $total = (clone $base)->count();
        $completed = (clone $base)->where('business_status', 'SS')->whereNotNull('current_finalization_id')->count();

        return Inertia::render('Dashboard', [
            'summary' => ['reports' => (clone $base)->distinct()->count('audit_report_id'), 'findings' => $total,
                'completed' => $completed, 'pending' => $total - $completed, 'recognized' => $access->permissionAllowed($request->user(), 'finalizations.view') ? $recognized : null,
                'remaining' => $access->permissionAllowed($request->user(), 'finalizations.view') ? $remaining : null, 'unfinalized' => $unfinalized],
            'sources' => (clone $base)->join('audit_reports as ar', 'ar.id', '=', 'findings.audit_report_id')
                ->select('ar.source')->selectRaw('COUNT(*) as count')->groupBy('ar.source')->get(),
            'recentFindings' => (clone $base)->join('audit_reports as ar', 'ar.id', '=', 'findings.audit_report_id')
                ->join('organizational_units as ou', 'ou.id', '=', 'findings.audited_unit_id')
                ->select('findings.id', 'findings.title', 'findings.business_status', 'ar.title as report_title', 'ar.source', 'ou.name as unit_name')
                ->orderByDesc('findings.updated_at')->limit(10)->get(),
        ]);
    }
}
