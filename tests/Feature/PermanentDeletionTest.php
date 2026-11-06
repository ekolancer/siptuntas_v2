<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\User;
use App\Services\FindingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PermanentDeletionTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private int $unit;

    private int $inspectorate;

    private int $role;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->actor = User::factory()->create();
        $this->unit = DB::table('organizational_units')->insertGetId(['code' => 'DEL-U', 'name' => 'Unit', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $this->inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'DEL-I', 'name' => 'Inspektorat', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $this->role = DB::table('roles')->insertGetId(['code' => 'deletion-fixture', 'name' => 'Deletion fixture', 'is_active' => true]);
        foreach (DB::table('permissions')->pluck('id') as $permission) {
            DB::table('role_permissions')->insert(['role_id' => $this->role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->actor->id, 'role_id' => $this->role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'fixture']);
        $this->actingAs($this->actor);
    }

    private function report(): AuditReport
    {
        $report = app(FindingWorkflow::class)->createReport($this->actor, ['source' => 'APIP', 'report_date' => '2026-11-06', 'title' => 'Deletion fixture', 'findings' => array_fill(0, 2, ['title' => 'Finding fixture', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate, 'initial_amount' => null, 'recommendations' => [['kind' => 'nonfinancial', 'content' => 'Recommendation', 'amount' => null]]])]);

        return $report->fresh();
    }

    public function test_delete_requires_permission_confirmation_reason_and_fresh_version(): void
    {
        $report = $this->report();
        $url = '/laporan/'.$report->id;
        $this->delete($url, ['lock_version' => $report->lock_version])->assertSessionHasErrors(['reason', 'confirmation']);
        $this->delete($url, ['lock_version' => 999, 'reason' => 'Remove fixture', 'confirmation' => 'HAPUS'])->assertSessionHasErrors('reason');
        $permission = DB::table('permissions')->where('code', 'reports.delete')->value('id');
        DB::table('role_permissions')->where('role_id', $this->role)->where('permission_id', $permission)->delete();
        $this->delete($url, ['lock_version' => $report->lock_version, 'reason' => 'Remove fixture', 'confirmation' => 'HAPUS'])->assertForbidden();
        $this->assertDatabaseHas('audit_reports', ['id' => $report->id]);
    }

    public function test_report_deletion_removes_children_and_retains_audit(): void
    {
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        $rec = $finding->recommendations()->firstOrFail();
        $this->post('/temuan/'.$finding->id.'/bukti', ['lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'items' => [['recommendation_id' => $rec->id, 'followup_description' => 'Evidence fixture']], 'links' => [['url' => 'https://example.org', 'description' => 'Supporting fixture', 'recommendation_ids' => [$rec->id]]]])->assertSessionHasNoErrors();
        $finding->refresh();
        $this->post('/temuan/'.$finding->id.'/review', ['lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'submission_id' => $finding->current_submission_id, 'items' => [['recommendation_id' => $rec->id, 'recommended_status' => 'BSS', 'review_description' => 'Evidence incomplete', 'improvement_guidance' => 'Complete evidence']]])->assertSessionHasNoErrors();
        $finding->refresh();
        $this->post('/temuan/'.$finding->id.'/finalize', ['lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'submission_id' => $finding->current_submission_id, 'review_id' => $finding->current_review_id, 'action' => 'return_pic', 'reason' => 'Complete supporting evidence', 'recommendation_ids' => [$rec->id]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('finding_returns', 1);
        $report->refresh();
        $this->delete('/laporan/'.$report->id, ['lock_version' => $report->lock_version, 'reason' => 'Delete entire fixture', 'confirmation' => 'HAPUS'])->assertRedirect('/laporan')->assertSessionHasNoErrors();
        foreach (['audit_reports', 'findings', 'recommendations', 'evidence_submissions', 'submission_items', 'submission_attachments', 'finding_versions', 'recommendation_versions', 'review_batches', 'review_items', 'finalization_batches', 'finalization_items', 'finding_returns', 'assessment_invalidations'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseHas('audit_logs', ['action' => 'reports.deleted', 'resource_id' => $report->id, 'reason' => 'Delete entire fixture']);
    }

    public function test_finding_deletion_preserves_sibling_and_report(): void
    {
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        $this->delete('/temuan/'.$finding->id, ['lock_version' => $finding->lock_version, 'reason' => 'Remove one fixture', 'confirmation' => 'HAPUS'])->assertRedirect('/laporan/'.$report->id)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('findings', 1);
        $this->assertDatabaseCount('recommendations', 1);
        $this->assertDatabaseHas('audit_reports', ['id' => $report->id]);
    }

    public function test_used_unit_and_own_account_cannot_be_deleted_and_unused_training_can(): void
    {
        $this->report();
        $payload = ['reason' => 'Delete fixture data', 'confirmation' => 'HAPUS'];
        $this->delete('/administrasi/organizations/'.$this->unit, $payload)->assertSessionHasErrors('reason');
        $this->delete('/administrasi/users/'.$this->actor->id, $payload)->assertSessionHasErrors('reason');
        $employee = DB::table('employees')->insertGetId(['name' => 'Training employee', 'organizational_unit_id' => $this->unit, 'is_active' => true]);
        $training = DB::table('employee_trainings')->insertGetId(['name' => 'Training fixture', 'employee_id' => $employee]);
        $this->delete('/administrasi/trainings/'.$training, $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('employee_trainings', ['id' => $training]);
    }

    public function test_partial_scope_and_closed_report_block_unsafe_finding_or_report_deletion(): void
    {
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        $other = DB::table('organizational_units')->insertGetId(['code' => 'OUTSIDE', 'name' => 'Outside', 'organization_level' => 'eselon2', 'classification' => 'general']);
        DB::table('findings')->where('audit_report_id', $report->id)->where('id', '!=', $finding->id)->update(['audited_unit_id' => $other]);
        DB::table('user_access_assignments')->where('user_id', $this->actor->id)->update(['scope_type' => 'audited_eselon2', 'scope_unit_id' => $this->unit]);
        $payload = ['reason' => 'Delete fixture data', 'confirmation' => 'HAPUS', 'lock_version' => $report->lock_version];
        $this->delete('/laporan/'.$report->id, $payload)->assertNotFound();
        DB::table('audit_reports')->where('id', $report->id)->update(['lifecycle_status' => 'closed']);
        $this->delete('/temuan/'.$finding->id, $payload + [])->assertSessionHasErrors('reason');
        $this->assertDatabaseCount('findings', 2);
    }

    public function test_unused_accounts_roles_and_employee_training_children_can_be_deleted(): void
    {
        $payload = ['reason' => 'Delete unused fixture', 'confirmation' => 'HAPUS'];
        $user = User::factory()->create();
        $role = DB::table('roles')->insertGetId(['code' => 'unused-delete', 'name' => 'Unused role', 'is_active' => true]);
        $employee = DB::table('employees')->insertGetId(['name' => 'Unused employee', 'organizational_unit_id' => $this->unit]);
        DB::table('employee_trainings')->insert(['name' => 'Owned training', 'employee_id' => $employee]);
        $this->delete('/administrasi/users/'.$user->id, $payload)->assertSessionHasNoErrors();
        $this->delete('/administrasi/roles/'.$role, $payload)->assertSessionHasNoErrors();
        $this->delete('/administrasi/employees/'.$employee, $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('roles', ['id' => $role]);
        $this->assertDatabaseMissing('employees', ['id' => $employee]);
        $this->assertDatabaseMissing('employee_trainings', ['employee_id' => $employee]);
        $this->post('/administrasi/trainings/123/arsipkan', ['reason' => 'Try legacy delete'])->assertSessionHasErrors('reason');
    }
}
