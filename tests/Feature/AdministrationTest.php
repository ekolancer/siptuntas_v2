<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    private int $unit;

    protected function setUp(): void
    {
        parent::setUp();
        if (! getenv('SIP_TUNTAS_DB_TESTS')) {
            $this->markTestSkipped('Set SIP_TUNTAS_DB_TESTS=1 with a dedicated PostgreSQL *_test database to run integration tests.');
        }
        $connection = config('database.default');
        if ($connection !== 'pgsql' || ! str_ends_with((string) config('database.connections.pgsql.database'), '_test')) {
            $this->fail('Administrative integration tests require a dedicated PostgreSQL database ending in _test.');
        }
        $this->artisan('migrate:fresh', ['--force' => true])->assertExitCode(0);
        $this->withoutVite();
        $this->unit = DB::table('organizational_units')->insertGetId(['code' => 'TEST', 'name' => 'Test unit', 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function actor(array $codes, string $roleName = 'Custom access manager'): User
    {
        $employee = DB::table('employees')->insertGetId(['organizational_unit_id' => $this->unit, 'name' => 'Test employee', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $user = User::factory()->create(['employee_id' => $employee, 'is_active' => true, 'auth_version' => 0]);
        $role = DB::table('roles')->insertGetId(['code' => 'custom-'.uniqid(), 'name' => $roleName, 'is_active' => true, 'lock_version' => 0, 'created_at' => now(), 'updated_at' => now()]);
        foreach ($codes as $code) {
            $p = DB::table('permissions')->where('code', $code)->value('id') ?? DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'test', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $p, 'created_by' => $user->id, 'created_at' => now()]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $user->id, 'role_id' => $role, 'scope_type' => 'global', 'scope_unit_id' => null, 'valid_from' => now(), 'reason' => 'Test assignment', 'created_at' => now(), 'updated_at' => now()]);

        return $user;
    }

    public function test_secret_settings_are_encrypted_and_never_returned_in_snapshot(): void
    {
        $settings = app(SettingsService::class);
        $settings->put('smtp.password', 'fixture-secret', null, true);
        $raw = DB::table('site_settings')->where('key', 'smtp.password')->first();
        $this->assertNull($raw->value);
        $this->assertNotSame('fixture-secret', $raw->encrypted_value);
        $this->assertSame('fixture-secret', $settings->get('smtp.password'));
        $this->assertArrayNotHasKey('smtp.password', $settings->snapshot());
    }

    public function test_user_without_permission_cannot_create_role_even_with_global_scope(): void
    {
        $actor = $this->actor(['roles.view'], 'Sysadmin');
        $this->actingAs($actor)->post('/administrasi/roles', ['code' => 'unauthorized', 'name' => 'Unauthorized', 'is_active' => true])->assertForbidden();
        $this->assertDatabaseMissing('roles', ['code' => 'unauthorized']);
    }

    public function test_create_account_requires_employee_and_hashes_password(): void
    {
        $actor = $this->actor(['users.manage', 'users.view']);
        $this->actingAs($actor)->post('/administrasi/users', ['name' => 'Account', 'email' => 'account@example.test', 'username' => 'account', 'is_active' => true, 'password' => 'Synthetic-password-42', 'password_confirmation' => 'Synthetic-password-42'])->assertSessionHasErrors('employee_id');
        $employee = DB::table('employees')->insertGetId(['organizational_unit_id' => $this->unit, 'name' => 'Account employee', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->post('/administrasi/users', ['employee_id' => $employee, 'name' => 'Account', 'email' => 'account@example.test', 'username' => 'account', 'is_active' => true, 'password' => 'Synthetic-password-42', 'password_confirmation' => 'Synthetic-password-42'])->assertRedirect();
        $user = DB::table('users')->where('email', 'account@example.test')->first();
        $this->assertTrue(Hash::check('Synthetic-password-42', $user->password));
        $this->assertStringNotContainsString('Synthetic-password-42', json_encode(DB::table('audit_logs')->get()));
    }

    public function test_last_effective_access_manager_cannot_be_disabled_after_renaming(): void
    {
        $actor = $this->actor(['users.manage', 'users.view', 'roles.manage', 'access_assignments.manage'], 'Renamed role');
        $this->actingAs($actor)->putJson('/administrasi/users/'.$actor->id, ['employee_id' => $actor->employee_id, 'name' => $actor->name, 'email' => $actor->email, 'username' => 'manager', 'is_active' => false, 'reason' => 'Attempt to deactivate manager'])->assertUnprocessable()->assertJsonValidationErrors('is_active');
        $this->assertDatabaseHas('users', ['id' => $actor->id, 'is_active' => true]);
    }

    public function test_smtp_secret_is_not_exposed_by_settings_screen(): void
    {
        $actor = $this->actor(['settings.smtp.manage']);
        app(SettingsService::class)->put('smtp.password', 'fixture-hidden', null, true);
        $this->actingAs($actor)->get('/pengaturan/aplikasi')->assertOk()->assertDontSee('fixture-hidden');
    }
    public function test_organization_validation_accepts_seeded_hierarchy_and_protects_root(): void
    {
        $controller = app(\App\Http\Controllers\AdministrationController::class);
        $validate = new \ReflectionMethod($controller, 'validateOrganization');
        $validate->invoke($controller, null, ['parent_id' => $this->unit, 'organization_level' => 'eselon1', 'is_active' => true]);
        $this->addToAssertionCount(1);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('Akar organisasi tidak dapat dinonaktifkan.');
        $validate->invoke($controller, $this->unit, ['parent_id' => null, 'organization_level' => 'eselon1', 'is_active' => false]);
    }

    public function test_organization_seeder_preserves_existing_changes_on_repeat(): void
    {
        $seeder = new \Database\Seeders\BnpbOrganizationSeeder;
        $seeder->run();
        $count = DB::table('organizational_units')->count();
        DB::table('organizational_units')->where('code', 'IRTAMA')->update(['name' => 'Nama hasil perubahan', 'is_active' => false]);
        $seeder->run();
        $this->assertSame($count, DB::table('organizational_units')->count());
        $this->assertDatabaseHas('organizational_units', ['code' => 'IRTAMA', 'name' => 'Nama hasil perubahan', 'is_active' => false]);
    }

    public function test_organization_filter_includes_ancestor_context_in_tree_order(): void
    {
        $actor = $this->actor(['organizational_units.view']);
        (new \Database\Seeders\BnpbOrganizationSeeder)->run();
        $this->actingAs($actor)->get('/administrasi/organizations?search=INSPEKTORAT%20III')
            ->assertOk()->assertInertia(fn ($page) => $page
                ->component('Admin/Index')->has('records.data', 3)
                ->where('records.data.0.code', 'BNPB')
                ->where('records.data.1.code', 'IRTAMA')
                ->where('records.data.2.code', 'IR-III')
                ->where('records.data.2.tree_depth', 2));
    }
    public function test_organization_lifecycle_preserves_children_and_allows_unused_leaf_deletion(): void
    {
        $actor = $this->actor(['organizational_units.view', 'organizational_units.manage', 'organizational_units.delete']);
        $parent = DB::table('organizational_units')->insertGetId(['code' => 'PARENT', 'name' => 'Parent', 'parent_id' => $this->unit, 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        $leaf = DB::table('organizational_units')->insertGetId(['code' => 'LEAF', 'name' => 'Leaf', 'parent_id' => $parent, 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $this->actingAs($actor);
        $this->deleteJson('/administrasi/organizations/'.$this->unit, ['confirmation' => 'HAPUS'])->assertUnprocessable();
        $this->deleteJson('/administrasi/organizations/'.$parent, ['confirmation' => 'HAPUS'])->assertUnprocessable();
        $this->postJson('/administrasi/organizations/'.$parent.'/arsipkan')->assertUnprocessable();
        $this->putJson('/administrasi/organizations/'.$parent, ['code' => 'PARENT', 'name' => 'Parent', 'parent_id' => $leaf, 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true])->assertUnprocessable();
        $this->assertDatabaseHas('organizational_units', ['id' => $parent, 'parent_id' => $this->unit, 'is_active' => true]);
        $this->deleteJson('/administrasi/organizations/'.$leaf, ['confirmation' => 'HAPUS'])->assertRedirect();
        $this->assertDatabaseMissing('organizational_units', ['id' => $leaf]);
        $this->postJson('/administrasi/organizations/'.$parent.'/arsipkan')->assertRedirect();
        $this->assertDatabaseHas('organizational_units', ['id' => $parent, 'is_active' => false]);
    }
    public function test_active_employee_blocks_unit_deactivation_through_both_paths(): void
    {
        $actor = $this->actor(['organizational_units.view', 'organizational_units.manage']);
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'STAFFED', 'name' => 'Staffed unit', 'parent_id' => $this->unit, 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        DB::table('employees')->insert(['name' => 'Assigned employee', 'organizational_unit_id' => $unit, 'is_active' => true]);
        $this->actingAs($actor);
        $this->postJson('/administrasi/organizations/'.$unit.'/arsipkan')->assertUnprocessable();
        $this->putJson('/administrasi/organizations/'.$unit, ['code' => 'STAFFED', 'name' => 'Staffed unit', 'parent_id' => $this->unit, 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => false])->assertUnprocessable();
        $this->assertDatabaseHas('organizational_units', ['id' => $unit, 'is_active' => true]);
    }
    public function test_tree_pagination_keeps_large_branches_whole(): void
    {
        $actor = $this->actor(['organizational_units.view']);
        for ($branch = 0; $branch < 2; $branch++) {
            $root = DB::table('organizational_units')->insertGetId(['code' => 'BRANCH-'.$branch, 'name' => 'Branch '.$branch, 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
            for ($child = 0; $child < 12; $child++) {
                DB::table('organizational_units')->insert(['code' => 'CHILD-'.$branch.'-'.$child, 'name' => 'Child '.$child, 'parent_id' => $root, 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
            }
        }
        $this->actingAs($actor)->get('/administrasi/organizations')
            ->assertOk()->assertInertia(fn ($page) => $page->component('Admin/Index')
                ->where('records.total', 27)->where('records.last_page', 2)
                ->has('records.data', 13)->where('records.from', 1)->where('records.to', 13));
        $this->get('/administrasi/organizations?page=2')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Index')
                ->has('records.data', 14)->where('records.from', 14)->where('records.to', 27));
    }

    public function test_legacy_root_can_be_edited_when_other_roots_exist(): void
    {
        $actor = $this->actor(['organizational_units.manage']);
        DB::table('organizational_units')->insert(['code' => 'OTHER', 'name' => 'Other root', 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        $this->actingAs($actor)->putJson('/administrasi/organizations/'.$this->unit, ['code' => 'TEST', 'name' => 'Updated legacy root', 'parent_id' => null, 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true])->assertRedirect();
        $this->assertDatabaseHas('organizational_units', ['id' => $this->unit, 'name' => 'Updated legacy root']);
    }
    public function test_active_scope_assignment_blocks_deactivation_and_preserves_history(): void
    {
        $actor = $this->actor(['organizational_units.view', 'organizational_units.manage', 'organizational_units.delete']);
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'SCOPED', 'name' => 'Scoped unit', 'parent_id' => $this->unit, 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        $role = DB::table('roles')->value('id');
        $scopedUser = User::factory()->create(['is_active' => true]);
        $assignment = DB::table('user_access_assignments')->insertGetId(['user_id' => $scopedUser->id, 'role_id' => $role, 'scope_type' => 'audited_eselon1', 'scope_unit_id' => $unit, 'valid_from' => now(), 'reason' => 'Scope fixture']);
        $this->actingAs($actor)->postJson('/administrasi/organizations/'.$unit.'/arsipkan')->assertUnprocessable();
        $this->deleteJson('/administrasi/organizations/'.$unit, ['confirmation' => 'HAPUS'])->assertUnprocessable();
        $this->assertDatabaseHas('user_access_assignments', ['id' => $assignment, 'scope_unit_id' => $unit]);
        $this->assertDatabaseHas('organizational_units', ['id' => $unit, 'is_active' => true]);
    }
}
