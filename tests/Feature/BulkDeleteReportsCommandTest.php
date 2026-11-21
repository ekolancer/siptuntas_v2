<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\User;
use App\Services\FindingWorkflow;
use App\Services\PermanentDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BulkDeleteReportsCommandTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private int $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actor = User::factory()->create();
        $this->unit = DB::table('organizational_units')->insertGetId(['code' => 'CLI-U', 'name' => 'CLI unit', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'cli-delete', 'name' => 'CLI deletion', 'is_active' => true]);
        foreach (DB::table('permissions')->pluck('id') as $permission) {
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'fixture']);
    }

    private function report(): AuditReport
    {
        return app(FindingWorkflow::class)->createReport($this->actor, ['source' => 'APIP', 'report_date' => '2026-11-06', 'title' => 'CLI fixture '.AuditReport::count(), 'findings' => [['title' => 'CLI finding', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->unit, 'initial_amount' => null, 'recommendations' => [['kind' => 'nonfinancial', 'content' => 'Recommendation', 'amount' => null]]]]])->fresh();
    }

    private function commandOptions(AuditReport $report): array
    {
        return ['--actor' => (string) $this->actor->id, '--id' => [(string) $report->id]];
    }

    public function test_preview_and_validation_never_delete(): void
    {
        $report = $this->report();
        $this->artisan('sip-tuntas:reports-delete', $this->commandOptions($report))->expectsOutputToContain('1 reports, 1 findings, 1 recommendations, 0 attachments')->assertSuccessful();
        foreach ([['--actor' => null], ['--id' => ['1oops']], ['--year' => '0'], ['--unit' => '0'], ['--source' => 'bad']] as $options) {
            $this->artisan('sip-tuntas:reports-delete', array_replace($this->commandOptions($report), $options))->assertFailed();
        }
        $this->artisan('sip-tuntas:reports-delete', ['--actor' => (string) $this->actor->id])->assertFailed();
        $this->assertDatabaseHas('audit_reports', ['id' => $report->id]);
    }

    public function test_execution_requires_reason_exact_confirmation_and_records_explicit_actor(): void
    {
        $report = $this->report();
        $options = $this->commandOptions($report) + ['--execute' => true];
        $this->artisan('sip-tuntas:reports-delete', $options)->assertFailed();
        $options['--reason'] = 'Remove CLI fixture';
        $this->artisan('sip-tuntas:reports-delete', $options)->expectsQuestion('Type HAPUS to permanently delete every report listed above', 'yes')->assertFailed();
        $this->assertDatabaseHas('audit_reports', ['id' => $report->id]);
        $this->artisan('sip-tuntas:reports-delete', $options)->expectsQuestion('Type HAPUS to permanently delete every report listed above', 'HAPUS')->assertSuccessful();
        $this->assertDatabaseMissing('audit_reports', ['id' => $report->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'reports.deleted', 'actor_user_id' => $this->actor->id, 'resource_id' => $report->id, 'reason' => 'Remove CLI fixture']);
    }

    public function test_closed_permission_and_partial_unit_scope_are_rejected(): void
    {
        $report = $this->report();
        DB::table('audit_reports')->where('id', $report->id)->update(['lifecycle_status' => 'closed']);
        $this->artisan('sip-tuntas:reports-delete', $this->commandOptions($report))->assertFailed();
        DB::table('audit_reports')->where('id', $report->id)->update(['lifecycle_status' => 'open']);
        $other = $this->report();
        DB::table('findings')->where('audit_report_id', $other->id)->update(['audit_report_id' => $report->id, 'audited_unit_id' => DB::table('organizational_units')->where('id', '!=', $this->unit)->value('id')]);
        $this->artisan('sip-tuntas:reports-delete', $this->commandOptions($report) + ['--unit' => (string) $this->unit])->assertFailed();
        DB::table('user_access_assignments')->where('user_id', $this->actor->id)->update(['scope_type' => 'audited_eselon2', 'scope_unit_id' => $this->unit]);
        $this->artisan('sip-tuntas:reports-delete', $this->commandOptions($report))->assertFailed();
        DB::table('users')->where('id', $this->actor->id)->update(['is_active' => false]);
        $this->artisan('sip-tuntas:reports-delete', $this->commandOptions($other))->assertFailed();
        $this->assertDatabaseCount('audit_reports', 2);
    }

    public function test_execution_is_blocked_outside_local_and_testing(): void
    {
        $report = $this->report();
        $this->app->detectEnvironment(fn () => 'production');
        try {
            $this->artisan('sip-tuntas:reports-delete', $this->commandOptions($report) + ['--execute' => true, '--reason' => 'Do not execute'])->assertFailed();
            $this->assertDatabaseHas('audit_reports', ['id' => $report->id]);
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }

    public function test_new_matching_report_invalidates_preview_scope(): void
    {
        $first = $this->report();
        $service = app(PermanentDeletionService::class);
        $snapshot = $service->reportSnapshot([$first->id]);
        $this->report();
        try {
            $service->reports($this->actor, ['source' => 'APIP'], [$first->id => $first->lock_version], $snapshot, 'Reject expanded scope');
            $this->fail('Expanded scope accepted');
        } catch (ValidationException) {
            $this->assertDatabaseCount('audit_reports', 2);
            $this->assertDatabaseMissing('audit_logs', ['action' => 'reports.deleted']);
        }
    }

    public function test_batch_rolls_back_on_later_target_failure_and_detects_drift(): void
    {
        $first = $this->report();
        $second = $this->report();
        $service = app(PermanentDeletionService::class);
        $scope = ['ids' => [$first->id, $second->id]];
        $versions = [$first->id => $first->lock_version, $second->id => $second->lock_version + 1];
        try {
            $service->reports($this->actor, $scope, $versions, $service->reportSnapshot(array_keys($versions)), 'Rollback fixture');
            $this->fail('Stale version accepted');
        } catch (ValidationException) {
            $this->assertDatabaseCount('audit_reports', 2);
            $this->assertDatabaseMissing('audit_logs', ['action' => 'reports.deleted']);
        }
        $snapshot = $service->reportSnapshot(array_keys($versions));
        DB::table('findings')->where('audit_report_id', $second->id)->update(['title' => 'Changed after preview']);
        $this->expectException(ValidationException::class);
        $service->reports($this->actor, $scope, $versions, $snapshot, 'Reject drift');
    }
}
