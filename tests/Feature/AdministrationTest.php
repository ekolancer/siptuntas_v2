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
}
