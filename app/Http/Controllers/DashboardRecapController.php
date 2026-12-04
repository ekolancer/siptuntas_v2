<?php

namespace App\Http\Controllers;

use App\Support\DateTime;
use Inertia\Inertia;
use Inertia\Response;

class DashboardRecapController extends Controller
{
    public function __invoke(): Response
    {
        $empty = [
            'findings' => 0,
            'recommendations' => 0,
            'amount' => '0.00',
            'statuses' => array_fill_keys(['SS', 'BSS', 'BTL'], ['count' => 0, 'amount' => '0.00']),
        ];

        $global = config('dashboard_recap.global_analytics') ?? [];
        $global['units'] ??= [];
        $global['queues'] ??= [];
        $global['ageBuckets'] ??= [];

        return Inertia::render('Dashboard', DateTime::payload([
            'scope' => 'global',
            'recap' => [
                'asOf' => config('dashboard_recap.as_of'),
                'available' => (bool) config('dashboard_recap.available'),
                'sourceNote' => config('dashboard_recap.source_note'),
                'sources' => config('dashboard_recap.sources'),
                'queuesAvailable' => config('dashboard_recap.global_analytics.queues') !== null,
                'agesAvailable' => config('dashboard_recap.global_analytics.ageBuckets') !== null,
            ],
            'analytics' => config('dashboard_recap.analytics') ?? ['rows' => [], 'totals' => $empty],
            'globalAnalytics' => $global,
            'filterOptions' => ['years' => [], 'sources' => [], 'units' => []],
        ]));
    }
}
