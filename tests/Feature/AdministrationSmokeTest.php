<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccessService;
use App\Services\FindingWorkflow;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
        $employee = DB::table('employees')->insertGetId(['organizational_unit_id' => $this->unit, 'name' => 'Fixture manager', 'is_active' => true]);
        $this->manager = User::factory()->create(['employee_id' => $employee]);
        $role = DB::table('roles')->insertGetId(['code' => 'fixture-all', 'name' => 'Custom manager', 'is_active' => true]);
        foreach (DB::table('permissions')->pluck('id') as $permission) {
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->manager->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Synthetic fixture']);
        $this->actingAs($this->manager)->withSession(['auth.password_confirmed_at' => time()]);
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
            ->assertRedirect(route('password.confirm'));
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

    public function test_employee_backed_account_assignment_and_private_fields(): void
    {
        $this->post('/administrasi/employees', ['name' => 'Pegawai fixture', 'organizational_unit_id' => $this->unit, 'is_active' => true])->assertRedirect();
        $employee = DB::table('employees')->where('name', 'Pegawai fixture')->value('id');
        $this->post('/administrasi/users', ['employee_id' => $employee, 'name' => 'Akun fixture', 'username' => 'fixture-user', 'email' => 'fixture@example.test', 'is_active' => true, 'password' => 'Synthetic-password-42', 'password_confirmation' => 'Synthetic-password-42'])->assertRedirect();
        $user = DB::table('users')->where('username', 'fixture-user')->value('id');
        $role = DB::table('roles')->where('code', 'pic')->value('id');
        $this->post('/administrasi/pengguna/'.$user.'/akses', ['role_id' => $role, 'scope_type' => 'global', 'reason' => 'Penugasan fixture pertama'])->assertRedirect();
        $this->post('/administrasi/pengguna/'.$user.'/akses', ['role_id' => $role, 'scope_type' => 'audited_eselon1', 'scope_unit_id' => $this->unit, 'reason' => 'Penggantian scope fixture'])->assertRedirect();
        $this->assertSame(1, DB::table('user_access_assignments')->where('user_id', $user)->whereNull('revoked_at')->count());
        $this->get('/administrasi/users')->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/Index')->missing('records.data.0.password'));
        $this->assertStringNotContainsString('Synthetic-password-42', json_encode(DB::table('audit_logs')->get()));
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

    public function test_published_content_and_settings_are_operational(): void
    {
        $this->post('/konten/news', ['title' => 'Berita fixture', 'slug' => 'berita-fixture', 'body' => 'Isi berita fixture', 'publication_status' => 'published'])->assertRedirect();
        $article = DB::table('news_articles')->where('slug', 'berita-fixture')->value('id');
        $this->get('/konten-publik/news/'.$article)->assertOk();
        $this->put('/pengaturan/aplikasi', ['settings' => ['site.name' => 'SipTuntas Fixture', 'theme.primary_color' => '#164e63'], 'reason' => 'Konfigurasi identitas fixture'])->assertRedirect();
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('name', 'SipTuntas Fixture'));
        $this->post('/konten/news/'.$article.'/arsipkan', ['reason' => 'Arsipkan berita fixture'])->assertRedirect();
        $this->get('/konten-publik/news/'.$article)->assertNotFound();
    }

    public function test_export_job_produces_a_private_csv_and_rechecks_permission(): void
    {
        Storage::fake('local');
        $inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'INS-FIXTURE', 'name' => 'Inspektorat fixture', 'parent_id' => $this->unit, 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $report = app(FindingWorkflow::class)->createReport($this->manager, ['source' => 'BPK', 'report_date' => '2026-10-28', 'title' => 'Export fixture', 'findings' => [['title' => 'Temuan ekspor', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $inspectorate, 'initial_amount' => null, 'recommendations' => [['kind' => 'nonfinancial', 'content' => 'Saran fixture', 'amount' => null]]]]]);
        $this->post('/ekspor', ['source' => 'BPK', 'q' => 'Export fixture'])->assertRedirect();
        $job = DB::table('export_jobs')->latest('id')->first();
        $this->assertSame('completed', $job->status);
        $response = $this->get('/ekspor/'.$job->id.'/unduh')->assertOk();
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
