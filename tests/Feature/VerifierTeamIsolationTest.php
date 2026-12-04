<?php

namespace Tests\Feature;

use App\Jobs\BuildReportExport;
use App\Models\User;
use App\Services\AccessService;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerifierTeamIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_delete_requires_permission_and_returns_to_list(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'team-deleter', 'name' => 'Team deleter', 'is_active' => true, 'lock_version' => 0]);
        DB::table('user_access_assignments')->insert(['user_id' => $manager->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Delete permission test']);
        $team = DB::table('verifier_teams')->insertGetId(['code' => 'DELETE-TEAM', 'name' => 'Delete team', 'is_active' => true]);
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'DELETE-UNIT', 'name' => 'Delete unit', 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        DB::table('verifier_team_members')->insert(['verifier_team_id' => $team, 'user_id' => $manager->id]);
        DB::table('verifier_team_units')->insert(['verifier_team_id' => $team, 'organizational_unit_id' => $unit]);

        $this->actingAs($manager)->delete('/administrasi/tim-verif/'.$team, ['confirmation' => 'HAPUS'])->assertForbidden();
        $this->assertDatabaseHas('verifier_teams', ['id' => $team]);

        $permission = DB::table('permissions')->where('code', 'verifier_teams.delete')->value('id');
        DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        $this->from('/administrasi/tim-verif/'.$team)->delete('/administrasi/tim-verif/'.$team, ['confirmation' => 'HAPUS'])->assertRedirect('/administrasi/tim-verif');
        $this->assertDatabaseMissing('verifier_teams', ['id' => $team]);
        $this->assertDatabaseMissing('verifier_team_members', ['verifier_team_id' => $team]);
        $this->assertDatabaseMissing('verifier_team_units', ['verifier_team_id' => $team]);
        $this->assertDatabaseHas('organizational_units', ['id' => $unit]);
    }

    public function test_team_management_page_requires_view_permission(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'team-reader', 'name' => 'Team reader', 'is_active' => true, 'lock_version' => 0]);
        DB::table('user_access_assignments')->insert(['user_id' => $manager->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Permission test']);

        $this->actingAs($manager)->get('/administrasi/tim-verif')->assertForbidden();

        $permission = DB::table('permissions')->where('code', 'verifier_teams.view')->value('id');
        DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);

        $this->get('/administrasi/tim-verif')->assertOk();
    }

    public function test_eselon_one_scope_covers_all_children_and_inactive_team_revokes_access(): void
    {
        $parent = DB::table('organizational_units')->insertGetId(['code' => 'TEAM-E1-PARENT', 'name' => 'Eselon I', 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        $childA = DB::table('organizational_units')->insertGetId(['parent_id' => $parent, 'code' => 'TEAM-E1-A', 'name' => 'Eselon II A', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $childB = DB::table('organizational_units')->insertGetId(['parent_id' => $parent, 'code' => 'TEAM-E1-B', 'name' => 'Eselon II B', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $verifier = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'auditor', 'name' => 'Verifikator', 'is_active' => true, 'lock_version' => 0]);
        foreach (['reports.view', 'findings.view'] as $code) {
            $permission = DB::table('permissions')->where('code', $code)->value('id') ?: DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'reports']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $verifier->id, 'role_id' => $role, 'scope_type' => 'verifier_team', 'valid_from' => now(), 'reason' => 'Eselon I scope test']);
        $team = DB::table('verifier_teams')->insertGetId(['code' => 'TEAM-E1', 'name' => 'Tim Eselon I', 'is_active' => true]);
        DB::table('verifier_team_members')->insert(['verifier_team_id' => $team, 'user_id' => $verifier->id]);
        DB::table('verifier_team_units')->insert(['verifier_team_id' => $team, 'organizational_unit_id' => $parent]);
        [$reportA, $findingA] = $this->report($childA, 'E1 CHILD A');
        [$reportB] = $this->report($childB, 'E1 CHILD B');
        $this->assertEqualsCanonicalizing([$reportA, $reportB], app(AccessService::class)->reports($verifier)->pluck('public_id')->all());

        DB::table('organizational_units')->where('id', $childA)->update(['is_active' => false]);
        $access = app(AccessService::class);
        $this->assertSame([$reportB], $access->reports($verifier)->pluck('public_id')->all());
        $this->assertSame([$childB], $access->findings($verifier)->pluck('audited_unit_id')->all());
        $findingIds = DB::table('findings')->orderBy('id')->pluck('id')->all();
        $this->assertSame([$verifier->id => [$findingIds[1]]], $access->visibleFindingIdsForUsers(collect([$verifier]), $findingIds, 'findings.view'));
        $this->actingAs($verifier)->get('/laporan/'.$reportA)->assertNotFound();
        $this->get('/temuan/'.$findingA)->assertNotFound();
        $this->get('/laporan/'.$reportB)->assertOk();

        DB::table('verifier_teams')->where('id', $team)->update(['is_active' => false]);
        $this->assertNull(app(AccessService::class)->assignment($verifier));
        $this->assertSame([], app(AccessService::class)->reports($verifier)->pluck('public_id')->all());
    }

    public function test_admin_cannot_assign_child_unit_to_another_team_when_parent_is_reserved(): void
    {
        $parent = DB::table('organizational_units')->insertGetId(['code' => 'OVERLAP-E1', 'name' => 'Eselon I', 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        $child = DB::table('organizational_units')->insertGetId(['parent_id' => $parent, 'code' => 'OVERLAP-E2', 'name' => 'Eselon II', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $manager = User::factory()->create(['is_active' => true]);
        $managerRole = DB::table('roles')->insertGetId(['code' => 'team-manager', 'name' => 'Team manager', 'is_active' => true, 'lock_version' => 0]);
        foreach (['verifier_teams.view', 'verifier_teams.manage'] as $code) {
            $permission = DB::table('permissions')->where('code', $code)->value('id');
            DB::table('role_permissions')->insert(['role_id' => $managerRole, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $manager->id, 'role_id' => $managerRole, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Team management test']);
        $reservedTeam = DB::table('verifier_teams')->insertGetId(['code' => 'OVERLAP-A', 'name' => 'Parent owner', 'is_active' => false]);
        DB::table('verifier_team_units')->insert(['verifier_team_id' => $reservedTeam, 'organizational_unit_id' => $parent]);

        $this->actingAs($manager)->get('/administrasi/tim-verif')->assertOk()->assertInertia(fn ($page) => $page
            ->has('unitReservations')->where('unitReservations', fn ($reservations) => collect($reservations)->contains(fn ($reservation) => (int) $reservation['team_id'] === $reservedTeam && (int) $reservation['id'] === $parent && ! (bool) $reservation['team_is_active'])));

        $this->actingAs($manager)->postJson('/administrasi/tim-verif', [
            'code' => 'OVERLAP-B', 'name' => 'Child owner', 'is_active' => true, 'members' => [], 'units' => [$child],
        ])->assertUnprocessable();
        $this->assertDatabaseMissing('verifier_teams', ['code' => 'OVERLAP-B']);
    }

    public function test_team_member_validation_rejects_inactive_role_and_legacy_scope(): void
    {
        $manager = User::factory()->create(['is_active' => true]);
        $managerRole = DB::table('roles')->insertGetId(['code' => 'team-manager', 'name' => 'Manager', 'is_active' => true]);
        foreach (['verifier_teams.view', 'verifier_teams.manage'] as $code) {
            DB::table('role_permissions')->insert(['role_id' => $managerRole, 'permission_id' => DB::table('permissions')->where('code', $code)->value('id')]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $manager->id, 'role_id' => $managerRole, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Test']);
        $member = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'auditor', 'name' => 'Verifikator', 'is_active' => false]);
        $assignment = DB::table('user_access_assignments')->insertGetId(['user_id' => $member->id, 'role_id' => $role, 'scope_type' => 'verifier_team', 'valid_from' => now(), 'reason' => 'Test']);
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'VALIDATION-E1', 'name' => 'Unit', 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        $payload = ['code' => 'VALIDATION-TEAM', 'name' => 'Team', 'is_active' => true, 'members' => [$member->id], 'units' => [$unit]];
        $this->actingAs($manager)->postJson('/administrasi/tim-verif', $payload)->assertUnprocessable()->assertJsonValidationErrors('members');
        DB::table('roles')->where('id', $role)->update(['is_active' => true]);
        DB::table('user_access_assignments')->where('id', $assignment)->update(['scope_type' => 'global']);
        $this->postJson('/administrasi/tim-verif', $payload)->assertUnprocessable()->assertJsonValidationErrors('members');
        $this->assertDatabaseMissing('verifier_teams', ['code' => 'VALIDATION-TEAM']);
        DB::table('user_access_assignments')->where('id', $assignment)->update(['scope_type' => 'verifier_team']);
        $this->post('/administrasi/tim-verif', $payload)->assertRedirect();
        $this->assertDatabaseHas('verifier_team_members', ['user_id' => $member->id]);
    }

    public function test_verifier_sees_only_reports_assigned_to_its_team(): void
    {
        $parent = DB::table('organizational_units')->insertGetId(['code' => 'TEAM-E1', 'name' => 'Unit Eselon I', 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        $unitA = DB::table('organizational_units')->insertGetId(['parent_id' => $parent, 'code' => 'TEAM-A', 'name' => 'Unit A', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $unitB = DB::table('organizational_units')->insertGetId(['parent_id' => $parent, 'code' => 'TEAM-B', 'name' => 'Unit B', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $verifier = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'auditor', 'name' => 'Verifikator', 'is_active' => true, 'lock_version' => 0]);
        foreach (['reports.view', 'reports.statement_view', 'reports.export', 'findings.view', 'dashboards.view', 'evidence.view', 'evidence.download', 'evidence.review', 'finalizations.view'] as $code) {
            $permission = DB::table('permissions')->where('code', $code)->value('id') ?: DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'reports']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $verifier->id, 'role_id' => $role, 'scope_type' => 'verifier_team', 'valid_from' => now(), 'reason' => 'Isolation test']);
        $teamA = DB::table('verifier_teams')->insertGetId(['code' => 'TEAM-A', 'name' => 'Tim A', 'is_active' => true]);
        $teamB = DB::table('verifier_teams')->insertGetId(['code' => 'TEAM-B', 'name' => 'Tim B', 'is_active' => true]);
        DB::table('verifier_team_members')->insert(['verifier_team_id' => $teamA, 'user_id' => $verifier->id]);
        DB::table('verifier_team_units')->insert(['verifier_team_id' => $teamA, 'organizational_unit_id' => $unitA]);
        DB::table('verifier_team_units')->insert(['verifier_team_id' => $teamB, 'organizational_unit_id' => $unitB]);
        $this->assertNotNull(app(AccessService::class)->assignment($verifier));
        [$reportA, $findingA] = $this->report($unitA, 'TEAM REPORT A');
        [$reportB, $findingB] = $this->report($unitB, 'TEAM REPORT B');
        $this->assertSame([$unitA], app(AccessService::class)->findings($verifier)->pluck('audited_unit_id')->all());
        $this->assertSame([$reportA], app(AccessService::class)->reports($verifier)->pluck('public_id')->all());

        $this->actingAs($verifier)->get('/laporan?year=2026')->assertOk()->assertSee('TEAM REPORT A')->assertDontSee('TEAM REPORT B');
        $this->get('/laporan/'.$reportA)->assertOk();
        $this->get('/laporan/'.$reportB)->assertNotFound();
        $this->get('/temuan/'.$findingA)->assertOk();
        $this->get('/temuan/'.$findingB)->assertNotFound();
        $reportBId = (int) DB::table('audit_reports')->where('public_id', $reportB)->value('id');
        $findingBId = (int) DB::table('findings')->where('public_id', $findingB)->value('id');
        $submission = DB::table('evidence_submissions')->insertGetId(['finding_id' => $findingBId, 'revision_no' => 1, 'finding_content_version' => 1, 'status' => 'submitted', 'submitted_by' => $verifier->id, 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $attachment = (string) Str::uuid();
        DB::table('submission_attachments')->insert(['public_id' => $attachment, 'submission_id' => $submission, 'kind' => 'link', 'external_url' => 'https://example.test/private-evidence', 'description' => 'Other team evidence', 'created_by' => $verifier->id, 'created_at' => now()]);
        $statement = (string) Str::uuid();
        $asset = DB::table('file_assets')->insertGetId(['public_id' => (string) Str::uuid(), 'storage_disk' => 'local', 'storage_key' => 'private/other-team.pdf', 'original_name' => 'private.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 10, 'checksum' => str_repeat('a', 64), 'uploaded_by' => $verifier->id, 'scan_status' => 'validated', 'access_class' => 'private', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('completion_statements')->insert(['public_id' => $statement, 'audit_report_id' => $reportBId, 'file_asset_id' => $asset, 'completion_fingerprint' => str_repeat('b', 64), 'uploaded_by' => $verifier->id, 'uploaded_at' => now()]);
        $this->get('/bukti/'.$attachment.'/unduh')->assertNotFound();
        $this->get('/laporan/'.$reportB.'/surat-pernyataan/'.$statement.'/unduh')->assertForbidden();
        $findingIds = DB::table('findings')->whereIn('public_id', [$findingA, $findingB])->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
        foreach ($findingIds as $index => $findingId) {
            DB::table('recommendations')->insert(['finding_id' => $findingId, 'sequence' => 1, 'content' => 'Recommendation '.($index + 1), 'kind' => 'nonfinancial']);
        }
        $this->assertSame([$verifier->id => [$findingIds[0]]], app(AccessService::class)->visibleFindingIdsForUsers(collect([$verifier]), $findingIds, 'evidence.review'));
        $this->get('/dasbor')->assertOk()->assertInertia(fn ($page) => $page->where('scope', 'verifier_team'));

        Storage::fake('local');
        $assignmentId = (int) DB::table('user_access_assignments')->where('user_id', $verifier->id)->whereNull('revoked_at')->value('id');
        $exportId = DB::table('export_jobs')->insertGetId(['public_id' => (string) Str::uuid(), 'requested_by' => $verifier->id, 'assignment_id' => $assignmentId, 'resource_kind' => 'reports', 'filters' => '{}', 'status' => 'pending', 'request_id' => (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now()]);
        app(BuildReportExport::class, ['exportId' => $exportId])->handle(app(AccessService::class), app(AuditService::class));
        $export = DB::table('export_jobs')->where('id', $exportId)->first();
        $filters = json_decode($export->filters, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([$findingIds[0]], $filters['_finding_ids']);
        $asset = DB::table('file_assets')->where('id', $export->result_asset_id)->first();
        $csv = Storage::disk('local')->get($asset->storage_key);
        $this->assertStringContainsString('TEAM REPORT A', $csv);
        $this->assertStringNotContainsString('TEAM REPORT B', $csv);
    }

    public function test_legacy_auditor_global_scope_is_rejected_by_interactive_and_batch_access(): void
    {
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'LEGACY-AUDIT', 'name' => 'Unit Legacy', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'auditor', 'name' => 'Verifikator', 'is_active' => true, 'lock_version' => 0]);
        foreach (['findings.view', 'evidence.review'] as $code) {
            $permission = DB::table('permissions')->where('code', $code)->value('id') ?: DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $user->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Legacy invalid fixture']);
        [, $finding] = $this->report($unit, 'LEGACY GLOBAL');
        $findingId = (int) DB::table('findings')->where('public_id', $finding)->value('id');

        $this->assertNull(app(AccessService::class)->assignment($user));
        $this->assertSame([], app(AccessService::class)->visibleFindingIdsForUsers(collect([$user]), [$findingId], 'evidence.review'));
    }

    public function test_batch_team_scope_query_count_does_not_grow_per_user_finding_pair(): void
    {
        $parent = DB::table('organizational_units')->insertGetId(['code' => 'BATCH-E1', 'name' => 'Batch Eselon I', 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        $child = DB::table('organizational_units')->insertGetId(['parent_id' => $parent, 'code' => 'BATCH-E2', 'name' => 'Batch Eselon II', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'auditor', 'name' => 'Verifikator', 'is_active' => true, 'lock_version' => 0]);
        foreach (['findings.view', 'evidence.review'] as $code) {
            $permission = DB::table('permissions')->where('code', $code)->value('id') ?: DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        $team = DB::table('verifier_teams')->insertGetId(['code' => 'BATCH-TEAM', 'name' => 'Batch Team', 'is_active' => true]);
        DB::table('verifier_team_units')->insert(['verifier_team_id' => $team, 'organizational_unit_id' => $parent]);
        $users = collect(range(1, 100))->map(fn ($number) => User::factory()->create(['is_active' => true]));
        foreach ($users as $user) {
            DB::table('user_access_assignments')->insert(['user_id' => $user->id, 'role_id' => $role, 'scope_type' => 'verifier_team', 'valid_from' => now(), 'reason' => 'Batch benchmark fixture']);
            DB::table('verifier_team_members')->insert(['verifier_team_id' => $team, 'user_id' => $user->id]);
        }
        $findingIds = [];
        foreach (range(1, 4) as $number) {
            [, $publicFindingId] = $this->report($child, 'BATCH '.$number);
            $findingIds[] = (int) DB::table('findings')->where('public_id', $publicFindingId)->value('id');
        }

        $queryCount = 0;
        DB::listen(function () use (&$queryCount): void {
            $queryCount++;
        });
        $access = app(AccessService::class);
        $firstTen = $access->visibleFindingIdsForUsers($users->take(10), $findingIds, 'evidence.review');
        $tenUserQueries = $queryCount;
        $queryCount = 0;
        $hundred = $access->visibleFindingIdsForUsers($users, $findingIds, 'evidence.review');
        $hundredUserQueries = $queryCount;

        $this->assertCount(10, $firstTen);
        $this->assertCount(100, $hundred);
        $this->assertLessThanOrEqual($tenUserQueries + 1, $hundredUserQueries, 'Batch query count should not multiply across user/finding pairs.');
        $this->assertCount(4, $hundred[$users->first()->id]);
    }

    /** @return array{string, string} */
    private function report(int $unit, string $title): array
    {
        $id = DB::table('audit_reports')->insertGetId(['public_id' => (string) Str::uuid(), 'source' => 'APIP', 'report_date' => '2026-12-01', 'audit_year' => 2026, 'title' => $title, 'normalized_title' => strtolower($title), 'audited_unit_id' => $unit, 'lifecycle_status' => 'open']);
        DB::table('findings')->insert(['public_id' => (string) Str::uuid(), 'audit_report_id' => $id, 'audited_unit_id' => $unit, 'handling_unit_id' => $unit, 'title' => 'Finding '.$title, 'business_status' => 'BTL']);

        return [(string) DB::table('audit_reports')->where('id', $id)->value('public_id'), (string) DB::table('findings')->where('audit_report_id', $id)->value('public_id')];
    }
}
