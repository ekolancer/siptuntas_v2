<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkflowSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private int $unit;

    private int $otherUnit;

    private int $inspectorate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->unit = DB::table('organizational_units')->insertGetId(['code' => 'U-A', 'name' => 'Unit A', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $this->otherUnit = DB::table('organizational_units')->insertGetId(['code' => 'U-B', 'name' => 'Unit B', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $this->inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'I-A', 'name' => 'Inspektorat A', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $this->actor = User::factory()->create(['is_active' => true])->fresh();
        $role = DB::table('roles')->insertGetId(['code' => 'flexible', 'name' => 'Custom reviewer label', 'is_active' => true, 'lock_version' => 0]);
        foreach (['reports.view', 'reports.create', 'reports.correct', 'reports.close', 'reports.reopen', 'reports.statement_upload', 'reports.statement_view', 'findings.view', 'findings.create', 'findings.correct', 'findings.reassign', 'evidence.view', 'evidence.download', 'evidence.submit', 'evidence.review', 'reviews.view', 'finalizations.view', 'findings.finalize'] as $code) {
            DB::table('permissions')->insertOrIgnore(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'finding']);
            $permission = DB::table('permissions')->where('code', $code)->value('id');
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Synthetic test fixture']);
        $this->actingAs($this->actor);
    }

    private function createReport(int $count = 1, bool $financial = true): AuditReport
    {
        $title = 'Report '.uniqid();
        $this->post('/laporan', [
            'source' => 'BPK', 'report_date' => '2026-10-27', 'title' => $title,
            'findings' => array_fill(0, $count, [
                'title' => 'Test finding', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate,
                'initial_amount' => $financial ? '100000000' : null,
                'recommendations' => [['content' => 'Complete the recommendation', 'kind' => $financial ? 'financial' : 'nonfinancial', 'amount' => $financial ? '100000000' : null]],
            ]),
        ])->assertRedirect()->assertSessionHasNoErrors();

        return AuditReport::where('title', $title)->firstOrFail();
    }

    private function submit(Finding $finding): Finding
    {
        $rec = $finding->recommendations()->firstOrFail();
        $this->post('/temuan/'.$finding->id.'/bukti', [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version,
            'items' => [['recommendation_id' => $rec->id, 'claimed_amount' => $rec->kind === 'financial' ? '100000000' : null, 'followup_description' => 'Implementation evidence description']],
            'links' => [['url' => 'https://example.org/evidence', 'description' => 'Synthetic supporting evidence', 'recommendation_ids' => [$rec->id]]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        return $finding->fresh();
    }

    private function review(Finding $finding, string $amount = '100000000'): Finding
    {
        $rec = $finding->recommendations()->firstOrFail();
        $this->post('/temuan/'.$finding->id.'/review', [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'submission_id' => $finding->current_submission_id,
            'items' => [['recommendation_id' => $rec->id, 'recommended_status' => 'SS', 'reviewed_amount' => $rec->kind === 'financial' ? $amount : null, 'review_description' => 'Substance and evidence examined']],
        ])->assertRedirect()->assertSessionHasNoErrors();

        return $finding->fresh();
    }

    private function finalize(Finding $finding): Finding
    {
        $rec = $finding->recommendations()->firstOrFail();
        $this->post('/temuan/'.$finding->id.'/finalize', [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version,
            'submission_id' => $finding->current_submission_id, 'review_id' => $finding->current_review_id,
            'action' => 'approve',
        ])->assertRedirect()->assertSessionHasNoErrors();

        return $finding->fresh();
    }

    public function test_http_workflow_closes_report_and_reopens_only_selected_finding(): void
    {
        $report = $this->createReport(2);
        $this->get('/laporan')->assertOk();
        $this->get('/laporan/'.$report->id)->assertOk();
        $this->get('/laporan/'.$report->public_id)->assertOk();
        $findings = $report->findings()->orderBy('id')->get();
        $this->assertSame('BTL', $findings[0]->business_status);
        $a = $this->finalize($this->review($this->submit($findings[0])));
        $this->assertSame('BTL', $findings[1]->fresh()->business_status);
        $this->get('/temuan/'.$a->id)->assertOk();
        $this->get('/temuan/'.$a->public_id)->assertOk();
        $this->assertSame('100000000', (string) DB::table('finalization_items')->where('finalization_batch_id', $a->current_finalization_id)->value('recognized_amount'));
        $this->postJson('/laporan/'.$report->id.'/close', ['lock_version' => $report->fresh()->lock_version, 'reason' => 'Attempt while finding B pending'])->assertUnprocessable();
        $b = $this->finalize($this->review($this->submit($findings[1]->fresh())));
        $this->post('/laporan/'.$report->id.'/surat-pernyataan', ['lock_version' => $report->fresh()->lock_version, 'statement' => UploadedFile::fake()->createWithContent('tuntas.pdf', '%PDF-1.4 synthetic statement')])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/laporan/'.$report->public_id.'/close', ['lock_version' => $report->fresh()->lock_version, 'reason' => 'All findings complete'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('closed', $report->fresh()->lifecycle_status);
        $this->postJson('/temuan/'.$a->id.'/review', ['lock_version' => $a->lock_version, 'content_version' => $a->content_version, 'submission_id' => $a->current_submission_id, 'items' => [['recommendation_id' => $a->recommendations()->first()->id, 'recommended_status' => 'SS', 'reviewed_amount' => '100000000', 'review_description' => 'Cannot change closed report']]])->assertUnprocessable();
        $this->post('/laporan/'.$report->id.'/reopen', ['lock_version' => $report->fresh()->lock_version, 'reason' => 'Revisit finding A only', 'affected_finding_ids' => [$a->id]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($a->fresh()->current_finalization_id);
        $this->assertNull($report->fresh()->current_completion_statement_id);
        $this->assertSame('SS', $b->fresh()->business_status);
        $this->assertNotNull($b->fresh()->current_finalization_id);
        $this->assertDatabaseHas('report_lifecycle_events', ['audit_report_id' => $report->id, 'action' => 'closed']);
        $this->assertDatabaseHas('report_lifecycle_events', ['audit_report_id' => $report->id, 'action' => 'reopened']);
    }

    public function test_review_authority_snapshot_survives_team_rename_and_deletion(): void
    {
        $report = $this->createReport();
        $finding = $report->findings()->firstOrFail();
        $roleId = (int) DB::table('user_access_assignments')->where('user_id', $this->actor->id)->value('role_id');
        DB::table('roles')->where('id', $roleId)->update(['code' => 'auditor', 'name' => 'Verifikator']);
        DB::table('user_access_assignments')->where('user_id', $this->actor->id)->update(['scope_type' => 'verifier_team', 'scope_unit_id' => null]);
        $team = DB::table('verifier_teams')->insertGetId(['code' => 'SNAPSHOT-TEAM', 'name' => 'Tim Saat Review', 'is_active' => true]);
        DB::table('verifier_team_members')->insert(['verifier_team_id' => $team, 'user_id' => $this->actor->id]);
        DB::table('verifier_team_units')->insert(['verifier_team_id' => $team, 'organizational_unit_id' => $this->unit]);

        $finding = $this->submit($finding);
        $finding = $this->review($finding);
        $reviewId = (int) $finding->current_review_id;
        $snapshot = json_decode((string) DB::table('review_batches')->where('id', $reviewId)->value('authority_snapshot'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($this->actor->name, $snapshot['reviewer']['name']);
        $this->assertSame('Unit A', $snapshot['report_unit']['name']);
        $this->assertSame('Tim Saat Review', $snapshot['teams'][0]['name']);
        $this->get('/temuan/'.$finding->id)->assertOk()->assertInertia(fn ($page) => $page
            ->where('history.reviews.0.authority_snapshot.teams.0.name', 'Tim Saat Review'));

        DB::table('verifier_teams')->where('id', $team)->update(['code' => 'RENAMED-TEAM', 'name' => 'Nama Tim Baru']);
        $this->get('/temuan/'.$finding->id)->assertOk()->assertInertia(fn ($page) => $page
            ->where('history.reviews.0.authority_snapshot.teams.0.name', 'Tim Saat Review'));
        DB::table('verifier_teams')->where('id', $team)->delete();
        $persisted = json_decode((string) DB::table('review_batches')->where('id', $reviewId)->value('authority_snapshot'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('SNAPSHOT-TEAM', $persisted['teams'][0]['code']);
        $this->assertSame('Tim Saat Review', $persisted['teams'][0]['name']);
        $manager = User::factory()->create(['is_active' => true]);
        $managerRole = DB::table('roles')->insertGetId(['code' => 'snapshot-reader', 'name' => 'Snapshot reader', 'is_active' => true, 'lock_version' => 0]);
        foreach (['findings.view', 'reports.view', 'reviews.view'] as $code) {
            $permission = DB::table('permissions')->where('code', $code)->value('id');
            DB::table('role_permissions')->insert(['role_id' => $managerRole, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $manager->id, 'role_id' => $managerRole, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Snapshot verification reader']);
        $this->actingAs($manager)->withSession(['auth_version' => $manager->auth_version])->get('/temuan/'.$finding->id)->assertOk()->assertInertia(fn ($page) => $page
            ->where('history.reviews.0.authority_snapshot.teams.0.name', 'Tim Saat Review'));
    }

    public function test_nonfinancial_recommendation_completes_without_amount(): void
    {
        $finding = $this->createReport(1, false)->findings()->firstOrFail();
        $finding = $this->finalize($this->review($this->submit($finding)));
        $this->assertSame('SS', $finding->business_status);
        $this->assertNull(DB::table('finalization_items')->where('finalization_batch_id', $finding->current_finalization_id)->value('recognized_amount'));
    }

    public function test_scope_is_enforced_on_details_and_mutations_not_only_menus(): void
    {
        $finding = $this->createReport()->findings()->firstOrFail();
        DB::table('user_access_assignments')->where('user_id', $this->actor->id)->update(['scope_type' => 'audited_eselon2', 'scope_unit_id' => $this->otherUnit]);
        $this->get('/temuan/'.$finding->id)->assertNotFound();
        $this->get('/temuan/'.$finding->public_id)->assertNotFound();
        $this->postJson('/temuan/'.$finding->id.'/reassign', ['lock_version' => 0, 'handling_unit_id' => $this->inspectorate, 'reason' => 'Out of scope action'])->assertNotFound();
        $this->get('/laporan/'.$finding->audit_report_id)->assertNotFound();
    }

    public function test_forced_totp_enrollment_blocks_direct_business_endpoints(): void
    {
        app(SettingsService::class)->put('security.totp_required', true, $this->actor->id);
        $this->withSession(['totp_required_at_login' => true])->get('/laporan')->assertRedirect('/settings/security');
        $this->withSession(['totp_required_at_login' => true])->getJson('/laporan')->assertForbidden();
        $this->withSession(['totp_required_at_login' => true])->delete('/user/two-factor-authentication')->assertForbidden();
    }

    public function test_stale_evidence_request_cannot_replace_current_revision(): void
    {
        $finding = $this->createReport()->findings()->firstOrFail();
        $rec = $finding->recommendations()->firstOrFail();
        $this->submit($finding);
        $this->postJson('/temuan/'.$finding->id.'/bukti', ['lock_version' => 0, 'content_version' => 1, 'items' => [['recommendation_id' => $rec->id, 'claimed_amount' => '100000000', 'followup_description' => 'Stale attempt']], 'links' => [['url' => 'https://example.org/stale', 'description' => 'Stale', 'recommendation_ids' => [$rec->id]]]])->assertUnprocessable();
        $this->assertSame(1, DB::table('evidence_submissions')->where('finding_id', $finding->id)->count());
    }
}
