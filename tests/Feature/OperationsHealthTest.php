<?php

namespace Tests\Feature;

use App\Http\Controllers\OperationsController;
use App\Jobs\QueueHealthProbe;
use App\Models\User;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Mockery;
use Tests\TestCase;

class OperationsHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_checks_are_stale_not_healthy(): void
    {
        $this->freezeTime();
        DB::table('monitoring_checks')->insert([
            'check_code' => 'application_errors', 'status' => 'ok',
            'checked_at' => now()->subMinutes(6), 'expires_at' => now()->subMinute(),
            'sanitized_details' => '{}',
        ]);
        $payload = $this->snapshot();
        $check = collect($payload['checks'])->firstWhere('name', 'Ambang error aplikasi');
        $this->assertSame('stale', $check['status']);
    }

    public function test_database_failure_returns_unknown_metrics_without_more_queries(): void
    {
        $database = DB::getFacadeRoot();
        DB::shouldReceive('select')->once()->with('SELECT 1')->andThrow(new \RuntimeException('database unavailable'));
        try {
            $payload = $this->snapshot();
        } finally {
            DB::swap($database);
        }
        $this->assertSame('failed', collect($payload['checks'])->firstWhere('name', 'PostgreSQL')['status']);
        $this->assertNull($payload['metrics']['failed_jobs']);
        $this->assertNull($payload['metrics']['queue_pending']);
        $this->assertSame('unknown', collect($payload['checks'])->firstWhere('name', 'Ambang error aplikasi')['status']);
    }

    public function test_statistics_failure_after_successful_connection_does_not_break_the_snapshot(): void
    {
        $database = DB::getFacadeRoot();
        DB::shouldReceive('select')->once()->with('SELECT 1')->andReturn([]);
        DB::shouldReceive('table')->once()->with('monitoring_checks')->andThrow(new \RuntimeException('table unavailable'));
        try {
            $payload = $this->snapshot();
        } finally {
            DB::swap($database);
        }
        $this->assertSame('failed', collect($payload['checks'])->firstWhere('name', 'PostgreSQL')['status']);
        $this->assertNull($payload['metrics']['audit_events']);
    }

    public function test_fresh_application_errors_remain_healthy_and_sync_is_not_a_worker_probe(): void
    {
        config(['queue.default' => 'sync']);
        DB::table('monitoring_checks')->insert([
            'check_code' => 'application_errors', 'status' => 'ok',
            'checked_at' => now(), 'expires_at' => now()->addMinutes(5),
            'sanitized_details' => '{}',
        ]);
        Cache::put('sip-tuntas.heartbeat.queue_probe', now()->toIso8601String());
        $checks = collect($this->snapshot()['checks']);
        $this->assertSame('ok', $checks->firstWhere('name', 'Ambang error aplikasi')['status']);
        $this->assertSame('unknown', $checks->firstWhere('name', 'Probe antrean')['status']);
    }

    public function test_cache_failure_is_reported_without_breaking_the_snapshot(): void
    {
        Cache::shouldReceive('get')->andThrow(new \RuntimeException('cache unavailable'));
        $payload = $this->snapshot();
        $this->assertSame('unknown', collect($payload['checks'])->firstWhere('name', 'Worker')['status']);
    }

    public function test_queue_probe_records_only_timely_completion(): void
    {
        config(['queue.default' => 'database']);
        $this->freezeTime();
        Cache::forget('sip-tuntas.heartbeat.queue_probe');
        (new QueueHealthProbe(now()->subMinutes(6)->timestamp))->handle();
        $this->assertNull(Cache::get('sip-tuntas.heartbeat.queue_probe'));
        (new QueueHealthProbe(now()->timestamp))->handle();
        $this->assertSame(now()->toIso8601String(), Cache::get('sip-tuntas.heartbeat.queue_probe'));
        $this->assertSame('ok', collect($this->snapshot()['checks'])->firstWhere('name', 'Probe antrean')['status']);
    }

    public function test_snapshot_reports_oldest_database_job_and_latest_failure(): void
    {
        $this->freezeTime();
        config(['queue.default' => 'database']);
        DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->timestamp, 'created_at' => now()->subMinutes(7)->timestamp]);
        DB::table('failed_jobs')->insert(['uuid' => 'test-failed-job', 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'Private exception', 'failed_at' => now()->subMinute()]);
        $metrics = $this->snapshot()['metrics'];
        $this->assertSame(1, $metrics['queue_pending']);
        $this->assertSame(420, $metrics['oldest_job_age_seconds']);
        $this->assertNotNull($metrics['latest_failed_at']);
        $this->assertStringNotContainsString('Private exception', json_encode($metrics));
    }

    public function test_health_dispatches_only_one_pending_probe_and_worker_completes_it(): void
    {
        config(['queue.default' => 'database']);
        Cache::forget('sip-tuntas.heartbeat.queue_probe');
        Cache::forget('laravel_unique_job:'.QueueHealthProbe::class.':');
        $this->artisan('sip-tuntas:health')->assertExitCode(1);
        $this->artisan('sip-tuntas:health')->assertExitCode(1);
        $this->assertDatabaseCount('jobs', 1);
        $this->assertNull(Cache::get('sip-tuntas.heartbeat.queue_probe'));
        $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 1])->assertExitCode(0);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertNotNull(Cache::get('sip-tuntas.heartbeat.queue_probe'));
    }

    private function snapshot(): array
    {
        $request = Request::create('/operasional');
        $user = new User;
        $request->setUserResolver(fn () => $user);
        $access = Mockery::mock(AccessService::class);
        $access->shouldReceive('authorize')->once()->with($user, 'monitoring.view');
        $payload = [];
        Inertia::shouldReceive('render')->once()->with('Operations/Index', Mockery::on(function ($data) use (&$payload) {
            $payload = $data;

            return true;
        }))->andReturn(new Response('Operations/Index', [], []));
        (new OperationsController($access, app(AuditService::class), app(SettingsService::class)))->index($request);

        return $payload;
    }
}
