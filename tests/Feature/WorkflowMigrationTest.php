<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkflowMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_upgrade_preserves_old_decisions_assignments_and_custom_grants_and_seed_is_repeatable(): void
    {
        $workflow = require database_path('migrations/2026_11_01_000001_add_verification_workflow.php');
        $statements = require database_path('migrations/2026_11_01_000002_create_completion_statements.php');
        $permissions = require database_path('migrations/2026_11_01_000003_update_verifier_and_statement_permissions.php');
        $statements->down();
        $workflow->down();
        $this->seed();
        $role = DB::table('roles')->where('code', 'auditor')->first();
        DB::table('roles')->where('id', $role->id)->update(['name' => 'Auditor']);
        $revoked = DB::table('permissions')->where('code', 'evidence.review')->value('id');
        DB::table('role_permissions')->where('role_id', $role->id)->where('permission_id', $revoked)->delete();
        $custom = DB::table('permissions')->where('code', 'reports.export')->value('id');
        DB::table('role_permissions')->insertOrIgnore(['role_id' => $role->id, 'permission_id' => $custom]);
        $added = DB::table('permissions')->whereIn('code', ['reports.statement_view', 'reports.statement_upload'])->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $added)->delete();
        DB::table('permissions')->whereIn('id', $added)->delete();
        $user = User::factory()->create(['is_active' => true]);
        $assignment = DB::table('user_access_assignments')->insertGetId(['user_id' => $user->id, 'role_id' => $role->id, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Legacy assignment']);
        $customRole = DB::table('roles')->insertGetId(['code' => 'custom-auditor', 'name' => 'Organization reviewer', 'is_active' => true, 'lock_version' => 0]);
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'OLD-U', 'name' => 'Legacy unit', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'OLD-I', 'name' => 'Legacy inspectorate', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $report = DB::table('audit_reports')->insertGetId(['public_id' => (string) Str::uuid(), 'source' => 'APIP', 'report_date' => '2026-10-31', 'title' => 'Legacy report', 'normalized_title' => 'legacy report', 'lifecycle_status' => 'closed']);
        $finding = DB::table('findings')->insertGetId(['public_id' => (string) Str::uuid(), 'audit_report_id' => $report, 'audited_unit_id' => $unit, 'handling_unit_id' => $inspectorate, 'title' => 'Legacy BSS', 'original_amount' => '100.00', 'initial_btl_amount' => '100.00', 'effective_baseline_amount' => '100.00', 'business_status' => 'BSS']);
        $recommendation = DB::table('recommendations')->insertGetId(['finding_id' => $finding, 'sequence' => 1, 'content' => 'Legacy recommendation', 'kind' => 'financial', 'original_baseline_amount' => '100.00', 'effective_baseline_amount' => '100.00']);
        $submission = DB::table('evidence_submissions')->insertGetId(['finding_id' => $finding, 'revision_no' => 1, 'finding_content_version' => 1, 'status' => 'submitted', 'submitted_at' => now()]);
        $review = DB::table('review_batches')->insertGetId(['finding_id' => $finding, 'submission_id' => $submission, 'finding_content_version' => 1, 'revision_no' => 1, 'status' => 'submitted', 'reviewed_at' => now()]);
        $reviewItem = DB::table('review_items')->insertGetId(['review_batch_id' => $review, 'recommendation_id' => $recommendation, 'recommendation_version' => 1, 'recommended_status' => 'BSS', 'reviewed_amount' => '80.00', 'review_description' => 'Legacy review']);
        $final = DB::table('finalization_batches')->insertGetId(['finding_id' => $finding, 'review_batch_id' => $review, 'finding_content_version' => 1, 'revision_no' => 1, 'finalized_at' => now(), 'assignment_snapshot' => '{}', 'request_id' => (string) Str::uuid()]);
        $finalItem = DB::table('finalization_items')->insertGetId(['finalization_batch_id' => $final, 'review_item_id' => $reviewItem, 'recommendation_id' => $recommendation, 'recommendation_version' => 1, 'final_status' => 'BSS', 'recognized_amount' => '75.00', 'amount_source' => 'manual', 'verification_description' => 'Legacy separate final decision']);
        DB::table('findings')->where('id', $finding)->update(['current_submission_id' => $submission, 'current_review_id' => $review, 'current_finalization_id' => $final]);

        $workflow->up();
        $statements->up();
        $permissions->up();
        $this->seed();
        $this->seed();

        $this->assertDatabaseHas('roles', ['id' => $role->id, 'code' => 'auditor', 'name' => 'Verifikator']);
        $this->assertSame(1, DB::table('roles')->where('code', 'auditor')->count());
        $this->assertDatabaseHas('roles', ['id' => $customRole, 'name' => 'Organization reviewer']);
        $this->assertDatabaseHas('user_access_assignments', ['id' => $assignment, 'role_id' => $role->id, 'revoked_at' => null]);
        $this->assertDatabaseMissing('role_permissions', ['role_id' => $role->id, 'permission_id' => $revoked]);
        $this->assertDatabaseHas('role_permissions', ['role_id' => $role->id, 'permission_id' => $custom]);
        $this->assertSame('75.00', bcadd((string) DB::table('finalization_items')->where('id', $finalItem)->value('recognized_amount'), '0', 2));
        $this->assertDatabaseHas('finalization_items', ['id' => $finalItem, 'amount_source' => 'manual', 'verification_description' => 'Legacy separate final decision']);
        $this->assertDatabaseHas('findings', ['id' => $finding, 'business_status' => 'BSS', 'workflow_stage' => 'pic_revision', 'current_finalization_id' => $final]);
        $this->assertDatabaseHas('review_items', ['id' => $reviewItem, 'improvement_guidance' => null]);
        $this->assertDatabaseHas('audit_reports', ['id' => $report, 'lifecycle_status' => 'closed']);
        $this->assertDatabaseCount('completion_statements', 0);
        $view = DB::table('permissions')->where('code', 'reports.statement_view')->value('id');
        $this->assertDatabaseHas('role_permissions', ['role_id' => $role->id, 'permission_id' => $view]);
        DB::table('role_permissions')->where('role_id', $role->id)->where('permission_id', $view)->delete();
        $this->seed();
        $this->assertDatabaseMissing('role_permissions', ['role_id' => $role->id, 'permission_id' => $view]);
    }
}
