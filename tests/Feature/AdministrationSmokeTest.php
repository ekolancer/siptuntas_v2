<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccessService;
use App\Services\FindingWorkflow;
use App\Services\GlobalPalette;
use App\Services\SettingsService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdministrationSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private int $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->unit = DB::table('organizational_units')->insertGetId(['code' => 'FIXTURE', 'name' => 'Unit fixture', 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        $this->manager = User::factory()->create();
        $role = DB::table('roles')->insertGetId(['code' => 'fixture-all', 'name' => 'Custom manager', 'is_active' => true]);
        foreach (DB::table('permissions')->pluck('id') as $permission) {
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->manager->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Synthetic fixture']);
        $this->actingAs($this->manager)->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_employee_module_routes_are_removed(): void
    {
        $this->get('/administrasi/employees')->assertNotFound();
        $this->post('/administrasi/employees/import', [])->assertNotFound();
    }

    public function test_account_administration_does_not_need_employee_records(): void
    {
        $this->get('/administrasi/users')->assertOk();
        $this->assertDatabaseMissing('permissions', ['module' => 'employees']);
    }

    public function test_administrative_crud_and_role_mapping_use_matching_routes(): void
    {
        $this->post('/administrasi/organizations', ['code' => 'CHILD', 'name' => 'Unit anak', 'parent_id' => $this->unit, 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true])->assertRedirect();
        $child = DB::table('organizational_units')->where('code', 'CHILD')->value('id');
        $this->put('/administrasi/organizations/'.$child, ['code' => 'CHILD', 'name' => 'Unit anak diperbarui', 'parent_id' => $this->unit, 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true, 'reason' => 'Perbaikan nama unit fixture'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('organizational_units', ['id' => $child, 'name' => 'Unit anak diperbarui']);
        $this->get('/operasional/log')->assertOk();
        $this->get('/operasional/log/ekspor')->assertOk();
        $this->post('/administrasi/roles', ['code' => 'reviewer', 'name' => 'Reviewer khusus', 'is_active' => true])->assertRedirect();
        $role = DB::table('roles')->where('code', 'reviewer')->value('id');
        $permission = DB::table('permissions')->where('code', 'reports.view')->value('id');
        $this->put('/administrasi/peran/'.$role.'/izin', ['permissions' => [$permission], 'reason' => 'Penetapan kewenangan fixture'])->assertRedirect();
        $this->assertDatabaseHas('role_permissions', ['role_id' => $role, 'permission_id' => $permission]);
        $this->post('/administrasi/organizations/'.$child.'/arsipkan', ['reason' => 'Unit fixture dinonaktifkan'])->assertRedirect();
        $this->assertDatabaseHas('organizational_units', ['id' => $child, 'is_active' => false]);
    }

    public function test_role_permission_changes_are_saved_and_returned_only_after_password_confirmation(): void
    {
        $role = DB::table('roles')->where('code', 'sysadmin')->value('id');
        $initial = DB::table('role_permissions')->where('role_id', $role)->pluck('permission_id')->all();
        $auditView = DB::table('permissions')->where('code', 'audit_logs.view')->value('id');
        $permissions = array_values(array_unique([...$initial, $auditView]));
        $payload = ['permissions' => $permissions, 'reason' => 'Tambahkan akses baca audit pada role pengelola'];
        $version = DB::table('roles')->where('id', $role)->value('lock_version');
        $this->withSession(['auth.password_confirmed_at' => 0]);

        $this->from('/administrasi/roles')->put('/administrasi/peran/'.$role.'/izin', $payload)
            ->assertRedirect('/administrasi/roles')->assertSessionHasErrors('current_password');
        $this->assertDatabaseMissing('role_permissions', ['role_id' => $role, 'permission_id' => $auditView]);
        $this->assertSame($version, DB::table('roles')->where('id', $role)->value('lock_version'));
        $this->assertDatabaseMissing('audit_logs', ['action' => 'roles.permissions_changed', 'resource_id' => $role]);

        $this->postJson('/user/confirm-password', ['password' => 'incorrect'])->assertUnprocessable();
        $this->assertDatabaseMissing('role_permissions', ['role_id' => $role, 'permission_id' => $auditView]);
        $this->postJson('/user/confirm-password', ['password' => 'password'])->assertCreated();
        $this->from('/administrasi/roles')->put('/administrasi/peran/'.$role.'/izin', $payload)
            ->assertRedirect('/administrasi/roles')->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Permission diperbarui.');
        $this->assertDatabaseHas('role_permissions', ['role_id' => $role, 'permission_id' => $auditView]);
        $this->assertEqualsCanonicalizing($permissions, DB::table('role_permissions')->where('role_id', $role)->pluck('permission_id')->all());
        $this->assertDatabaseHas('roles', ['id' => $role, 'lock_version' => $version + 1]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'roles.permissions_changed', 'resource_id' => $role, 'reason' => $payload['reason']]);
        $this->get('/administrasi/roles')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Index')
            ->where('records.data', fn ($records) => collect($records)->contains(fn ($record) => (int) $record['id'] === (int) $role && in_array($auditView, $record['permission_ids'], true))));
    }

    public function test_expired_password_confirmation_saves_role_in_one_request_and_shows_invalid_password_inline(): void
    {
        $role = DB::table('roles')->where('code', 'sysadmin')->value('id');
        $permissions = DB::table('role_permissions')->where('role_id', $role)->pluck('permission_id')->all();
        $auditView = DB::table('permissions')->where('code', 'audit_logs.view')->value('id');
        $payload = ['permissions' => array_values(array_unique([...$permissions, $auditView]))];
        $this->withSession(['auth.password_confirmed_at' => 0]);
        $this->from('/administrasi/roles')->put('/administrasi/peran/'.$role.'/izin', $payload + ['current_password' => 'incorrect'])
            ->assertRedirect('/administrasi/roles')->assertSessionHasErrors('current_password');
        $this->assertDatabaseMissing('role_permissions', ['role_id' => $role, 'permission_id' => $auditView]);
        $this->from('/administrasi/roles')->put('/administrasi/peran/'.$role.'/izin', $payload + ['current_password' => 'password'])
            ->assertRedirect('/administrasi/roles')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('role_permissions', ['role_id' => $role, 'permission_id' => $auditView]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'roles.permissions_changed', 'resource_id' => $role]);
        $this->assertStringNotContainsString('incorrect', json_encode(DB::table('audit_logs')->get()));
    }

    public function test_master_data_update_archive_delete_and_access_changes_do_not_require_a_reason(): void
    {
        $this->post('/administrasi/roles', ['code' => 'no-reason', 'name' => 'Initial role', 'is_active' => true])->assertSessionHasNoErrors();
        $id = DB::table('roles')->where('code', 'no-reason')->value('id');
        $this->put('/administrasi/roles/'.$id, ['code' => 'no-reason', 'name' => 'Updated role', 'is_active' => true])->assertSessionHasNoErrors();
        $this->post('/administrasi/roles/'.$id.'/arsipkan')->assertSessionHasNoErrors();
        $this->delete('/administrasi/roles/'.$id, ['confirmation' => 'HAPUS'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('roles', ['id' => $id]);
        $target = User::factory()->create();
        $this->post('/administrasi/pengguna/'.$target->id.'/akses', ['role_id' => DB::table('roles')->where('code', 'admin')->value('id'), 'scope_type' => 'global'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('user_access_assignments', ['user_id' => $target->id, 'scope_type' => 'global']);
        $this->put('/pengaturan/aplikasi', ['settings' => ['site.name' => 'No reason required']])->assertSessionHasNoErrors();
    }

    public function test_account_creation_and_assignment_do_not_require_employee_records(): void
    {
        $this->post('/administrasi/users', ['name' => 'Akun fixture', 'username' => 'fixture-user', 'email' => 'fixture@example.test', 'is_active' => true, 'password' => 'Synthetic-password-42', 'password_confirmation' => 'Synthetic-password-42'])->assertRedirect()->assertSessionHasNoErrors();
        $user = DB::table('users')->where('username', 'fixture-user')->value('id');
        $role = DB::table('roles')->where('code', 'pic')->value('id');
        $this->post('/administrasi/pengguna/'.$user.'/akses', ['role_id' => $role, 'scope_type' => 'global', 'reason' => 'Penugasan fixture pertama'])->assertRedirect();
        $this->post('/administrasi/pengguna/'.$user.'/akses', ['role_id' => $role, 'scope_type' => 'audited_eselon1', 'scope_unit_id' => $this->unit, 'reason' => 'Penggantian scope fixture'])->assertRedirect();
        $this->assertSame(1, DB::table('user_access_assignments')->where('user_id', $user)->whereNull('revoked_at')->count());
        $this->get('/administrasi/users')->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Index')->missing('records.data.0.password'));
        $this->assertStringNotContainsString('Synthetic-password-42', json_encode(DB::table('audit_logs')->get()));
    }

    public function test_new_verifier_can_receive_role_before_team_without_early_report_access(): void
    {
        $this->post('/administrasi/users', ['name' => 'Verifikator baru', 'username' => 'new-verifier', 'email' => 'new-verifier@example.test', 'is_active' => true, 'password' => 'Synthetic-password-42', 'password_confirmation' => 'Synthetic-password-42'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $user = User::where('username', 'new-verifier')->firstOrFail();
        $role = DB::table('roles')->where('code', 'auditor')->value('id');
        $this->assertNotNull($role);
        $this->post('/administrasi/pengguna/'.$user->id.'/akses', ['role_id' => $role, 'scope_type' => 'verifier_team', 'scope_unit_id' => ''])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull(app(AccessService::class)->assignment($user->fresh()));
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'Synthetic-password-42'])->assertRedirect('/dasbor');
        $this->assertAuthenticatedAs($user);
        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Dashboard')->where('accessPending', true));
        $this->get('/laporan')->assertForbidden();
        $this->actingAs($this->manager)->withSession(['auth_version' => $this->manager->auth_version])->get('/administrasi/users')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('records.data', fn ($rows) => collect($rows)->contains(fn ($row) => (int) $row['id'] === $user->id && $row['assignment']['role_name'] === 'Verifikator' && $row['assignment']['has_active_scope'] === false)));
        $reportId = DB::table('audit_reports')->insertGetId(['public_id' => (string) Str::uuid(), 'source' => 'APIP', 'report_date' => '2026-12-01', 'audit_year' => 2026, 'title' => 'Laporan onboarding verifier', 'normalized_title' => 'laporan onboarding verifier', 'audited_unit_id' => $this->unit, 'lifecycle_status' => 'open']);
        $this->actingAs($user->fresh())->withSession(['auth_version' => $user->fresh()->auth_version])->get('/laporan')->assertForbidden();

        $this->actingAs($this->manager)->withSession(['auth_version' => $this->manager->auth_version, 'auth.password_confirmed_at' => time()])
            ->post('/administrasi/tim-verif', ['code' => 'ONBOARDING', 'name' => 'Tim Onboarding', 'is_active' => true, 'members' => [$user->id], 'units' => [$this->unit]])
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success', 'Tim verifikator disimpan.');
        $this->assertDatabaseHas('verifier_team_members', ['verifier_team_id' => DB::table('verifier_teams')->where('code', 'ONBOARDING')->value('id'), 'user_id' => $user->id]);
        $assignment = DB::table('user_access_assignments')->where('user_id', $user->id)->whereNull('revoked_at')->first();
        $this->assertNotNull(app(AccessService::class)->assignment($user->fresh()), json_encode($assignment));
        $this->actingAs($this->manager)->withSession(['auth_version' => $this->manager->auth_version])->get('/administrasi/users')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('records.data', fn ($rows) => collect($rows)->contains(fn ($row) => (int) $row['id'] === $user->id && $row['assignment']['has_active_scope'] === true)));
        $this->actingAs($user->fresh())->withSession(['auth_version' => $user->fresh()->auth_version])->get('/laporan')
            ->assertOk()->assertSee('Laporan onboarding verifier');
        $this->assertDatabaseHas('audit_reports', ['id' => $reportId, 'title' => 'Laporan onboarding verifier']);
    }

    public function test_admin_global_assignment_requires_confirmation_and_is_visible_after_saving(): void
    {
        $target = User::factory()->create();
        $payload = ['role_id' => DB::table('roles')->where('code', 'admin')->value('id'), 'scope_type' => 'global', 'scope_unit_id' => '', 'reason' => 'Penugasan Admin global untuk akun baru'];
        $this->withSession(['auth.password_confirmed_at' => 0]);
        $this->postJson('/administrasi/pengguna/'.$target->id.'/akses', $payload)->assertStatus(423);
        $this->assertDatabaseMissing('user_access_assignments', ['user_id' => $target->id]);
        $this->postJson('/user/confirm-password', ['password' => 'incorrect'])->assertUnprocessable();
        $this->assertDatabaseMissing('user_access_assignments', ['user_id' => $target->id]);
        $this->postJson('/user/confirm-password', ['password' => 'password'])->assertCreated();
        $this->post('/administrasi/pengguna/'.$target->id.'/akses', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $assignment = app(AccessService::class)->assignment($target);
        $this->assertNotNull($assignment);
        $this->assertSame('global', $assignment->scope_type);
        $this->assertNull($assignment->scope_unit_id);
        $this->assertTrue(app(AccessService::class)->permissionAllowed($target, 'dashboards.view'));
        $this->get('/administrasi/users')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('records.data', fn ($records) => collect($records)->contains(fn ($row) => (int) $row['id'] === $target->id && $row['assignment'] !== null)));
        $this->actingAs($target->fresh())->withSession(['auth_version' => $target->fresh()->auth_version]);
        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Dashboard'));
    }

    public function test_removed_content_endpoints_are_unavailable_and_settings_remain_operational(): void
    {
        $this->get('/konten/news')->assertNotFound();
        $this->post('/konten/news', [])->assertNotFound();
        $this->get('/konten-publik/news')->assertNotFound();
        $this->get('/persuratan/ekspor')->assertNotFound();
        $this->put('/pengaturan/aplikasi', ['settings' => ['site.name' => 'SipTuntas Fixture'], 'reason' => 'Konfigurasi identitas fixture'])->assertRedirect();
        $this->get('/')->assertRedirect('/login');
        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Dashboard'));
    }

    public function test_global_palette_can_be_saved_and_applied_without_dark_mode(): void
    {
        $palette = app(GlobalPalette::class);
        $this->get('/pengaturan/aplikasi')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('paletteFields', count($palette->definitions()))
            ->where('settings', fn ($settings) => collect($settings)->has('theme.palette_primary')));
        $this->put('/pengaturan/aplikasi', [
            'settings' => ['theme.palette_primary' => '#164e63', 'theme.palette_accent' => '#ed7621'],
        ])->assertRedirect();
        $this->assertSame('#164e63', $palette->overrides()['--palette-primary']);
        $this->assertSame('#164e63', $palette->values()['--palette-data-1']);
        $this->withCookie('appearance', 'dark')->get('/dasbor')->assertOk()
            ->assertSee('--palette-primary: #164e63;', false)
            ->assertSee('--palette-accent: #ed7621;', false)
            ->assertDontSee('class="dark"', false)
            ->assertDontSee('prefers-color-scheme', false);
    }

    public function test_palette_persists_when_submitted_with_all_visible_settings(): void
    {
        $settings = $this->get('/pengaturan/aplikasi')->viewData('page')['props']['settings'];
        $settings += ['smtp.host' => '', 'smtp.username' => '', 'smtp.password' => '', 'smtp.from_address' => '', 'smtp.from_name' => ''];
        $settings['theme.palette_primary'] = '#164e63';
        $settings = array_filter($settings, fn ($value, $key) => ! str_starts_with($key, 'theme.') || $key === 'theme.palette_primary', ARRAY_FILTER_USE_BOTH);
        $this->from('/pengaturan/aplikasi')->put('/pengaturan/aplikasi', ['settings' => $settings])->assertSessionHasNoErrors()->assertRedirect('/pengaturan/aplikasi');
        $saved = $this->get('/pengaturan/aplikasi')->viewData('page')['props']['settings'];
        $this->assertSame('#164e63', $saved['theme.palette_primary']);
    }

    public function test_expired_password_confirmation_can_be_completed_before_saving_palette(): void
    {
        $this->withSession(['auth.password_confirmed_at' => 0]);
        $this->getJson('/user/confirmed-password-status')->assertOk()->assertJsonPath('confirmed', false);
        $this->from('/pengaturan/aplikasi')->put('/pengaturan/aplikasi', ['settings' => ['theme.palette_primary' => '#164e63']])->assertRedirect('/user/confirm-password');
        $this->assertArrayNotHasKey('--palette-primary', app(GlobalPalette::class)->overrides());
        $this->postJson('/user/confirm-password', ['password' => 'incorrect'])->assertUnprocessable();
        $this->postJson('/user/confirm-password', ['password' => 'password'])->assertSuccessful();
        $this->getJson('/user/confirmed-password-status')->assertOk()->assertJsonPath('confirmed', true);
        $this->from('/pengaturan/aplikasi')->put('/pengaturan/aplikasi', ['settings' => ['theme.palette_primary' => '#164e63']])->assertSessionHasNoErrors()->assertRedirect('/pengaturan/aplikasi');
        $this->assertSame('#164e63', app(GlobalPalette::class)->overrides()['--palette-primary']);
    }

    public function test_saving_palette_does_not_change_other_settings(): void
    {
        $settings = app(SettingsService::class);
        $settings->put('site.name', 'Identitas tetap', $this->manager->id);
        $settings->put('smtp.port', 2525, $this->manager->id);
        $this->put('/pengaturan/aplikasi', ['settings' => ['theme.palette_accent' => '#ed7621']])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Identitas tetap', $settings->get('site.name'));
        $this->assertSame(2525, $settings->get('smtp.port'));
    }

    public function test_palette_rejects_invalid_colors_and_unknown_tokens(): void
    {
        foreach (['red', '#fff', '#123456; background:red'] as $color) {
            $this->putJson('/pengaturan/aplikasi', ['settings' => ['theme.palette_primary' => $color]])->assertUnprocessable();
        }
        $this->putJson('/pengaturan/aplikasi', ['settings' => ['theme.palette_unknown' => '#123456']])->assertUnprocessable();
        $this->putJson('/pengaturan/aplikasi', ['settings' => ['theme.primary_color' => '#123456']])->assertUnprocessable();
        app(SettingsService::class)->put('theme.palette_primary', '</style><script>alert(1)</script>', $this->manager->id);
        $this->assertSame([], app(GlobalPalette::class)->overrides());
    }

    public function test_palette_requires_theme_management_permission(): void
    {
        $permission = DB::table('permissions')->where('code', 'settings.theme.manage')->value('id');
        DB::table('role_permissions')->where('permission_id', $permission)->delete();
        $this->putJson('/pengaturan/aplikasi', ['settings' => ['theme.palette_primary' => '#123456']])->assertForbidden();
        $this->get('/pengaturan/aplikasi')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('paletteFields', 0)
            ->where('settings', fn ($settings) => ! collect($settings)->has('theme.palette_primary')));
    }

    public function test_export_job_produces_a_private_csv_and_rechecks_permission(): void
    {
        Storage::fake('local');
        $inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'INS-FIXTURE', 'name' => 'Inspektorat fixture', 'parent_id' => $this->unit, 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $report = app(FindingWorkflow::class)->createReport($this->manager, ['source' => 'BPK', 'report_date' => '2026-10-28', 'title' => 'Export fixture', 'findings' => [['title' => 'Temuan ekspor', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $inspectorate, 'initial_amount' => null, 'recommendations' => [['kind' => 'nonfinancial', 'content' => 'Saran fixture', 'amount' => null]]]]]);
        $this->post('/ekspor', ['source' => 'BPK', 'q' => 'Export fixture'])->assertRedirect();
        $job = DB::table('export_jobs')->latest('id')->first();
        $this->assertSame('completed', $job->status);
        $response = $this->get('/ekspor/'.$job->public_id.'/unduh')->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Temuan ekspor', $csv);
        $this->assertStringNotContainsString('fillable', $csv);
        $this->assertStringNotContainsString('current_finalization_id', $csv);
        $permission = DB::table('permissions')->where('code', 'reports.export')->value('id');
        DB::table('role_permissions')->where('permission_id', $permission)->delete();
        $this->get('/ekspor/'.$job->id.'/unduh')->assertForbidden();
    }

    public function test_public_registration_remains_disabled(): void
    {
        auth()->logout();
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'unauthorized@example.test'])->assertNotFound();
    }
}
