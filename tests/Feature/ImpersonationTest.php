<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private User $target;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $unit = DB::table('organizational_units')->insertGetId([
            'code' => 'IMPERSONATION-UNIT', 'name' => 'Unit Uji', 'organization_level' => 'eselon2',
            'classification' => 'general', 'is_active' => true,
        ]);
        $actorRole = DB::table('roles')->insertGetId(['code' => 'support-test', 'name' => 'Support', 'is_active' => true, 'lock_version' => 0]);
        $targetRole = DB::table('roles')->insertGetId(['code' => 'target-test', 'name' => 'Target', 'is_active' => true, 'lock_version' => 0]);
        foreach (['impersonation.start', 'dashboards.view', 'reports.view', 'findings.view'] as $code) {
            DB::table('permissions')->insertOrIgnore([
                'code' => $code, 'module' => explode('.', $code)[0], 'description' => $code,
                'resource_kind' => 'test', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $impersonatePermission = DB::table('permissions')->where('code', 'impersonation.start')->value('id');
        DB::table('role_permissions')->insert(['role_id' => $actorRole, 'permission_id' => $impersonatePermission]);
        foreach (DB::table('permissions')->whereIn('code', ['dashboards.view', 'reports.view', 'findings.view'])->pluck('id') as $permission) {
            DB::table('role_permissions')->insert(['role_id' => $targetRole, 'permission_id' => $permission]);
        }

        $this->actor = User::factory()->create(['is_active' => true])->fresh();
        $this->target = User::factory()->create(['is_active' => true])->fresh();
        DB::table('user_access_assignments')->insert([
            ['user_id' => $this->actor->id, 'role_id' => $actorRole, 'scope_type' => 'global', 'scope_unit_id' => null, 'valid_from' => now(), 'reason' => 'Test support', 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $this->target->id, 'role_id' => $targetRole, 'scope_type' => 'audited_eselon2', 'scope_unit_id' => $unit, 'valid_from' => now(), 'reason' => 'Test target', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->actingAs($this->actor);
    }

    public function test_impersonation_requires_password_and_blocks_mutations_until_ended(): void
    {
        $this->from('/impersonasi')->post('/impersonasi', [
            'target_id' => $this->target->id,
            'password' => 'incorrect-password',
        ])->assertRedirect('/impersonasi')->assertSessionHasErrors('password');

        $this->post('/impersonasi', [
            'target_id' => $this->target->id,
            'password' => 'password',
        ])->assertRedirect('/dasbor')->assertSessionHas('impersonation.target_id', $this->target->id);

        $this->get('/dasbor')->assertOk();
        $this->get('/impersonasi')->assertForbidden();
        $this->patchJson('/notifikasi/baca-semua')->assertForbidden();
        $this->postJson('/ekspor')->assertForbidden();

        $this->delete('/impersonasi')->assertRedirect('/dasbor')->assertSessionMissing('impersonation');
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $this->actor->id,
            'action' => 'impersonation.session',
            'resource_id' => $this->target->id,
        ]);
        $entry = DB::table('audit_logs')->where('action', 'impersonation.session')->first();
        $changes = json_decode($entry->sanitized_changes, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($this->actor->name.' melakukan impersonate sebagai '.$this->target->name.'.', $changes['message']);
        $this->assertNotNull($changes['started_at']);
        $this->assertNotNull($changes['ended_at']);
    }

    public function test_impersonation_expires_automatically_and_closes_its_audit_entry(): void
    {
        $this->post('/impersonasi', [
            'target_id' => $this->target->id,
            'password' => 'password',
        ])->assertRedirect('/dasbor');

        $state = app('session')->get('impersonation');
        $state['expires_at'] = now()->subSecond()->toIso8601String();
        app('session')->put('impersonation', $state);

        $this->get('/dasbor')->assertRedirect('/dasbor')->assertSessionMissing('impersonation');
        $entry = DB::table('audit_logs')->where('action', 'impersonation.session')->first();
        $changes = json_decode($entry->sanitized_changes, true, 512, JSON_THROW_ON_ERROR);
        $this->assertNotNull($changes['ended_at']);
    }
}
