<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentModuleRemovalMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $users = require database_path('migrations/0001_01_01_000000_create_users_table.php');
        $users->up();
        $schema = require database_path('migrations/2026_10_27_000001_create_sidilan_schema.php');
        $schema->up();
    }

    protected function tearDown(): void
    {
        foreach (['monitoring_checks', 'export_jobs', 'correspondence_dispositions', 'correspondence_items', 'documents', 'news_articles', 'security_policy_versions', 'site_settings', 'audit_logs', 'report_event_findings', 'report_lifecycle_events', 'assessment_invalidations', 'finalization_items', 'finalization_batches', 'review_items', 'review_batches', 'attachment_item_links', 'submission_attachments', 'submission_items', 'evidence_submissions', 'finding_assignment_histories', 'recommendation_versions', 'finding_versions', 'recommendations', 'findings', 'audit_reports', 'user_access_assignments', 'role_permissions', 'permissions', 'roles', 'employee_trainings', 'employees', 'file_assets', 'organizational_units'] as $table) {
            Schema::dropIfExists($table);
        }
        parent::tearDown();
    }

    public function test_migration_drops_nonempty_content_tables(): void
    {
        DB::table('news_articles')->insert(['title' => 'Legacy fixture', 'slug' => 'legacy-fixture', 'body' => 'Archive gate fixture', 'publication_status' => 'draft']);
        $migration = require database_path('migrations/2026_11_06_000001_remove_publication_and_correspondence_modules.php');
        $migration->up();

        $this->assertFalse(Schema::hasTable('news_articles'));
    }

    public function test_migration_drops_empty_module_tables_and_keeps_shared_core_tables(): void
    {
        $migration = require database_path('migrations/2026_11_06_000001_remove_publication_and_correspondence_modules.php');
        $migration->up();

        foreach (['news_articles', 'documents', 'correspondence_items', 'correspondence_dispositions'] as $table) {
            $this->assertFalse(Schema::hasTable($table));
        }
        foreach (['file_assets', 'submission_attachments', 'export_jobs'] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }
    }

    public function test_training_module_migration_removes_its_table_and_permissions(): void
    {
        $permission = DB::table('permissions')->insertGetId(['code' => 'trainings.view', 'module' => 'trainings', 'description' => 'Diklat', 'resource_kind' => 'trainings']);
        $role = DB::table('roles')->insertGetId(['code' => 'training-fixture', 'name' => 'Training fixture', 'is_active' => true]);
        DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);

        $migration = require database_path('migrations/2026_11_07_000001_remove_training_module.php');
        $migration->up();

        $this->assertFalse(Schema::hasTable('employee_trainings'));
        $this->assertDatabaseMissing('permissions', ['code' => 'trainings.view']);
        $this->assertDatabaseMissing('role_permissions', ['permission_id' => $permission]);
    }

    public function test_migration_preserves_access_manager_grants_on_a_mixed_role(): void
    {
        $permissionIds = [];
        foreach (['news.view', 'roles.manage', 'access_assignments.manage'] as $code) {
            $permissionIds[$code] = DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'test']);
        }
        $this->assertSame(3, DB::table('permissions')->whereIn('code', ['news.view', 'roles.manage', 'access_assignments.manage'])->count());
        DB::table('permissions')->where('code', 'roles.manage')->update(['module' => 'roles']);
        DB::table('permissions')->where('code', 'access_assignments.manage')->update(['module' => 'access_assignments']);
        $role = DB::table('roles')->insertGetId(['code' => 'legacy-content-admin', 'name' => 'Legacy content admin', 'is_active' => true]);
        foreach ($permissionIds as $permissionId) {
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permissionId]);
        }
        $user = DB::table('users')->insertGetId(['name' => 'Access manager', 'email' => 'access-manager@example.test', 'password' => 'irrelevant', 'is_active' => true]);
        DB::table('user_access_assignments')->insert(['user_id' => $user, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'fixture']);
        DB::table('permissions')->where('code', 'roles.manage')->update(['module' => 'roles']);
        DB::table('permissions')->where('code', 'access_assignments.manage')->update(['module' => 'access_assignments']);
        $this->assertDatabaseHas('user_access_assignments', ['user_id' => $user, 'role_id' => $role, 'scope_type' => 'global']);
        $this->assertSame(1, DB::table('users')->where('id', $user)->where('is_active', true)->count());
        $this->assertSame(2, DB::table('permissions')->whereIn('code', ['roles.manage', 'access_assignments.manage'])->count());

        $migration = require database_path('migrations/2026_11_06_000001_remove_publication_and_correspondence_modules.php');
        $migration->up();

        $this->assertFalse(Schema::hasTable('news_articles'));
        $this->assertDatabaseHas('roles', ['id' => $role, 'is_active' => true]);
        $this->assertDatabaseHas('user_access_assignments', ['user_id' => $user, 'role_id' => $role, 'revoked_at' => null]);
        $this->assertDatabaseHas('role_permissions', ['role_id' => $role, 'permission_id' => $permissionIds['roles.manage']]);
        $this->assertDatabaseHas('role_permissions', ['role_id' => $role, 'permission_id' => $permissionIds['access_assignments.manage']]);
        $this->assertDatabaseMissing('role_permissions', ['role_id' => $role, 'permission_id' => $permissionIds['news.view']]);
    }
}
