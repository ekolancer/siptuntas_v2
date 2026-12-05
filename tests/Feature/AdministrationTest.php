<?php

namespace Tests\Feature;

use App\Http\Controllers\AdministrationController;
use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\BnpbOrganizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    private int $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->unit = DB::table('organizational_units')->insertGetId(['code' => 'TEST', 'name' => 'Test unit', 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function actor(array $codes, string $roleName = 'Custom access manager'): User
    {
        $user = User::factory()->create(['is_active' => true, 'auth_version' => 0]);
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

    public function test_create_account_without_employee_hashes_password(): void
    {
        $actor = $this->actor(['users.manage', 'users.view']);
        $this->actingAs($actor)->post('/administrasi/users', ['name' => 'Account', 'email' => 'account@example.test', 'username' => 'account', 'is_active' => true, 'password' => 'Synthetic-password-42', 'password_confirmation' => 'Synthetic-password-42'])->assertRedirect()->assertSessionHasNoErrors();
        $user = DB::table('users')->where('email', 'account@example.test')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('Synthetic-password-42', $user->password));
        $this->assertStringNotContainsString('Synthetic-password-42', json_encode(DB::table('audit_logs')->get()));
    }

    public function test_generic_user_update_cannot_change_password(): void
    {
        $actor = $this->actor(['users.manage', 'users.view']);
        $target = User::factory()->create(['is_active' => true]);
        $originalPassword = $target->password;

        $this->actingAs($actor)->putJson('/administrasi/users/'.$target->id, [
            'name' => $target->name,
            'email' => $target->email,
            'username' => $target->username,
            'is_active' => true,
            'password' => 'Synthetic-password-42',
            'password_confirmation' => 'Synthetic-password-42',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertSame($originalPassword, $target->fresh()->password);
    }

    public function test_authentication_settings_require_permission_confirmation_and_valid_ranges(): void
    {
        $actor = $this->actor(['security_policy.manage']);
        $settings = ['security.login_max_attempts' => 3, 'security.login_window_minutes' => 2, 'security.session_idle_minutes' => 30];
        $this->actingAs($actor)->putJson('/pengaturan/aplikasi', ['settings' => $settings])->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->putJson('/pengaturan/aplikasi', ['settings' => $settings])->assertRedirect()->assertSessionHasNoErrors();
        foreach ($settings as $key => $value) {
            $this->assertSame($value, app(SettingsService::class)->get($key));
        }
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated', 'actor_user_id' => $actor->id]);
        foreach (['security.login_max_attempts' => 0, 'security.login_window_minutes' => 61, 'security.session_idle_minutes' => 481] as $key => $value) {
            $this->putJson('/pengaturan/aplikasi', ['settings' => [$key => $value]])->assertUnprocessable()
                ->assertJsonValidationErrors(['settings.'.$key]);
            $this->assertSame($settings[$key], app(SettingsService::class)->get($key));
        }
        $this->get('/pengaturan/aplikasi')->assertOk()->assertInertia(fn ($page) => $page
            ->where('settings', fn ($values) => collect($settings)->every(fn ($value, $key) => $values[$key] === $value)));

        $unprivileged = $this->actor(['settings.site.manage']);
        $this->actingAs($unprivileged)->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->putJson('/pengaturan/aplikasi', ['settings' => $settings])->assertForbidden();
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
        $controller = app(AdministrationController::class);
        $validate = new \ReflectionMethod($controller, 'validateOrganization');
        $validate->invoke($controller, null, ['parent_id' => $this->unit, 'organization_level' => 'eselon1', 'is_active' => true]);
        $this->addToAssertionCount(1);
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Akar organisasi tidak dapat dinonaktifkan.');
        $validate->invoke($controller, $this->unit, ['parent_id' => null, 'organization_level' => 'eselon1', 'is_active' => false]);
    }

    public function test_organization_seeder_preserves_existing_changes_on_repeat(): void
    {
        $seeder = new BnpbOrganizationSeeder;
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
        (new BnpbOrganizationSeeder)->run();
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

    public function test_verifier_team_assignment_blocks_unit_deactivation_through_both_paths(): void
    {
        $actor = $this->actor(['organizational_units.view', 'organizational_units.manage']);
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'STAFFED', 'name' => 'Staffed unit', 'parent_id' => $this->unit, 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        $team = DB::table('verifier_teams')->insertGetId(['code' => 'ASSIGNED', 'name' => 'Assigned team', 'is_active' => true]);
        DB::table('verifier_team_units')->insert(['verifier_team_id' => $team, 'organizational_unit_id' => $unit]);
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
