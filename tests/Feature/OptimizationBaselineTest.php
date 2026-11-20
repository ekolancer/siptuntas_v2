<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OptimizationBaselineTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_report_list_baseline_preserves_totals(): void
    {
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'BENCH-U', 'name' => 'Benchmark unit', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'BENCH-I', 'name' => 'Benchmark inspectorate', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $actor = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'benchmark', 'name' => 'Benchmark role', 'is_active' => true]);
        foreach (['reports.view', 'findings.view', 'dashboards.view'] as $code) {
            $permission = DB::table('permissions')->insertGetId(['code' => $code, 'module' => 'reports', 'description' => $code, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now()->subMinute(), 'reason' => 'Synthetic baseline']);
        $this->actingAs($actor);
        $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? ''];
        $report = AuditReport::create(['source' => 'APIP', 'report_date' => '2026-11-01', 'audit_year' => 2026, 'title' => 'Baseline audit', 'normalized_title' => 'baseline audit']);
        foreach ([100, 1000] as $size) {
            for ($i = Finding::count(); $i < $size; $i++) {
                $finding = Finding::create(['audit_report_id' => $report->id, 'audited_unit_id' => $unit, 'handling_unit_id' => $inspectorate, 'title' => 'Baseline finding', 'effective_baseline_amount' => '1234.56']);
                $finding->recommendations()->create(['sequence' => 1, 'kind' => 'financial', 'content' => 'Follow up', 'effective_baseline_amount' => '1234.56']);
            }
            foreach (['/dasbor?year=2026', '/laporan?year=2026'] as $url) {
                $this->get($url, $headers)->assertOk();
                $samples = [];
                for ($iteration = 0; $iteration < 5; $iteration++) {
                    DB::flushQueryLog();
                    DB::enableQueryLog();
                    memory_reset_peak_usage();
                    $start = hrtime(true);
                    try {
                        $response = $this->get($url, $headers);
                        $queries = DB::getQueryLog();
                        $samples[] = ['ms' => (hrtime(true) - $start) / 1_000_000, 'selects' => count(array_filter($queries, fn ($query) => str_starts_with(strtolower(ltrim($query['query'])), 'select'))), 'peak_bytes' => memory_get_peak_usage(false)];
                        if (getenv('OPTIMIZATION_EXPLAIN') && $iteration === 0 && DB::connection()->getDriverName() === 'sqlite') {
                            foreach ($queries as $query) {
                                $sql = strtolower(ltrim($query['query']));
                                if (! str_starts_with($sql, 'select') || ! str_contains($sql, 'finding_returns')) {
                                    continue;
                                }
                                $plan = DB::select('EXPLAIN QUERY PLAN '.$query['query'], $query['bindings']);
                                fwrite(STDERR, json_encode(['explain' => $query['query'], 'plan' => $plan], JSON_THROW_ON_ERROR).PHP_EOL);
                            }
                        }
                    } finally {
                        DB::disableQueryLog();
                        DB::flushQueryLog();
                    }
                    $response->assertOk();
                    if (str_starts_with($url, '/dasbor')) {
                        $response->assertJsonPath('props.analytics.totals.findings', $size)
                            ->assertJsonPath('props.analytics.totals.recommendations', $size)
                            ->assertJsonPath('props.analytics.totals.amount', bcmul((string) $size, '1234.56', 2));
                    } else {
                        $response->assertJsonPath('props.summary.findings', $size)
                            ->assertJsonPath('props.summary.recommendations', $size);
                    }
                }
                if (getenv('OPTIMIZATION_BENCHMARK')) {
                    $times = array_column($samples, 'ms');
                    sort($times);
                    fwrite(STDERR, json_encode(['baseline' => $url, 'findings' => $size, 'samples' => 5, 'p50_ms' => round($times[2], 3), 'p95_ms' => round($times[4], 3), 'selects' => array_column($samples, 'selects'), 'peak_bytes_max' => max(array_column($samples, 'peak_bytes'))], JSON_THROW_ON_ERROR).PHP_EOL);
                }
            }
        }
    }
}
