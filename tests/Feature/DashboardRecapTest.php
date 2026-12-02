<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DashboardRecapTest extends TestCase
{
    use RefreshDatabase;

    public function test_recap_requires_login(): void
    {
        $this->get(route('dashboard.recap'))->assertRedirect(route('login'));
    }

    public function test_recap_is_global_and_marks_missing_data_for_authenticated_accounts(): void
    {
        config(['dashboard_recap.as_of' => null, 'dashboard_recap.available' => false, 'dashboard_recap.analytics' => null, 'dashboard_recap.global_analytics' => null]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard.recap', ['year' => 2020]))
            ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->where('scope', 'global')
            ->where('recap.available', false)
            ->where('recap.asOf', null)
            ->has('analytics.rows', 0)
            ->has('globalAnalytics.units', 0)
            ->missing('accessPending')
            ->missing('slaReminder'));
    }

    public function test_recap_uses_only_its_configured_static_dataset(): void
    {
        $totals = [
            'findings' => 12, 'recommendations' => 30, 'amount' => '500000.00',
            'statuses' => [
                'SS' => ['count' => 10, 'amount' => '200000.00'],
                'BSS' => ['count' => 8, 'amount' => '100000.00'],
                'BTL' => ['count' => 12, 'amount' => '200000.00'],
            ],
        ];
        config(['dashboard_recap.available' => true, 'dashboard_recap.as_of' => '19 November 2026',
            'dashboard_recap.analytics' => ['totals' => $totals, 'rows' => [['year' => 2025] + $totals]]]);

        $this->actingAs(User::factory()->create())->get(route('dashboard.recap'))
            ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('recap.available', true)
            ->where('recap.asOf', '19 November 2026')
            ->where('analytics.totals.findings', 12)
            ->where('analytics.totals.recommendations', 30)
            ->where('analytics.rows.0.year', 2025));
    }

    public function test_manual_recap_preserves_ittama_and_unit_totals_without_inventing_sla(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard.recap'))
            ->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('recap.available', true)
            ->where('recap.queuesAvailable', false)
            ->where('recap.agesAvailable', false)
            ->where('analytics.totals.findings', 303)
            ->where('analytics.totals.recommendations', 369)
            ->where('analytics.totals.amount', '82708806967.25')
            ->where('analytics.totals.statuses.SS.count', 249)
            ->where('analytics.totals.statuses.BSS.count', 42)
            ->where('analytics.totals.statuses.BTL.count', 78)
            ->has('analytics.rows', 6)
            ->has('globalAnalytics.units', 10)
            ->has('globalAnalytics.queues', 0)
            ->has('globalAnalytics.ageBuckets', 0)
            ->where('globalAnalytics.units', fn ($units) => collect($units)->sum('findings') === 302
                && collect($units)->sum('recommendations') === 368));
    }
}
