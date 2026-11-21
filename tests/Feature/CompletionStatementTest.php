<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\User;
use App\Services\CompletionStatementService;
use App\Services\FindingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompletionStatementTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private AuditReport $report;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed();
        $this->actor = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'statement-test', 'name' => 'Statement test', 'is_active' => true, 'lock_version' => 0]);
        foreach (DB::table('permissions')->pluck('id') as $permission) {
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Synthetic test']);
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'UNIT', 'name' => 'Unit', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'INS', 'name' => 'Inspektorat', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $this->actingAs($this->actor);
        $this->report = app(FindingWorkflow::class)->createReport($this->actor, [
            'source' => 'APIP', 'report_date' => '2026-11-01', 'title' => 'Synthetic report',
            'findings' => [['title' => 'Synthetic finding', 'audited_unit_id' => $unit, 'handling_unit_id' => $inspectorate,
                'recommendations' => [['content' => 'Complete procedure', 'kind' => 'nonfinancial']]]],
        ]);
    }

    public function test_fingerprint_tracks_recommendation_state_not_finding_pointers(): void
    {
        $service = app(CompletionStatementService::class);
        $finding = $this->report->findings()->firstOrFail();
        $rec = $finding->recommendations()->firstOrFail();
        $before = $service->fingerprint($this->report);
        $finding->update(['business_status' => 'SS']);
        $this->assertSame($before, $service->fingerprint($this->report));
        foreach (['content_version' => 2, 'current_submission_id' => 10, 'current_review_id' => 20, 'current_finalization_id' => 30, 'business_status' => 'BSS'] as $field => $value) {
            $before = $service->fingerprint($this->report);
            DB::table('recommendations')->where('id', $rec->id)->update([$field => $value]);
            $this->assertNotSame($before, $service->fingerprint($this->report), $field);
        }
    }

    private function complete(): void
    {
        $workflow = app(FindingWorkflow::class);
        $finding = $this->report->findings()->firstOrFail();
        $recommendation = $finding->recommendations()->firstOrFail();
        $finding = $workflow->submitEvidence($this->actor, $finding, [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version,
            'items' => [['recommendation_id' => $recommendation->id, 'followup_description' => 'Procedure complete']],
        ], [['kind' => 'link', 'external_url' => 'https://example.org/evidence', 'description' => 'Supporting procedure', 'recommendation_ids' => [$recommendation->id]]]);
        $finding = $workflow->review($this->actor, $finding, [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'submission_id' => $finding->current_submission_id,
            'items' => [['recommendation_id' => $recommendation->id, 'recommended_status' => 'SS', 'review_description' => 'Procedure verified']],
        ]);
        $workflow->finalize($this->actor, $finding, [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'submission_id' => $finding->current_submission_id,
            'review_id' => $finding->current_review_id, 'action' => 'approve',
        ]);
        $this->report->refresh();
    }

    private function upload(): void
    {
        $this->post('/laporan/'.$this->report->id.'/surat-pernyataan', [
            'lock_version' => $this->report->fresh()->lock_version,
            'statement' => UploadedFile::fake()->create('pernyataan-tuntas.pdf', 10, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->report->refresh();
    }

    public function test_upload_requires_all_findings_approved_ss(): void
    {
        $this->postJson('/laporan/'.$this->report->id.'/surat-pernyataan', [
            'lock_version' => $this->report->lock_version, 'statement' => UploadedFile::fake()->create('statement.pdf', 10, 'application/pdf'),
        ])->assertUnprocessable();
        $this->assertDatabaseCount('completion_statements', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_close_requires_current_statement_and_reopen_invalidates_it(): void
    {
        $this->complete();
        $this->postJson('/laporan/'.$this->report->id.'/close', ['lock_version' => $this->report->lock_version, 'reason' => 'All complete'])->assertUnprocessable()->assertJsonValidationErrors('statement');
        $this->upload();
        $statement = app(CompletionStatementService::class)->current($this->report);
        $this->assertNotNull($statement);
        $this->get('/laporan/'.$this->report->id.'/surat-pernyataan/'.$statement->id.'/unduh')->assertOk();
        $this->get('/laporan/'.$this->report->public_id.'/surat-pernyataan/'.$statement->public_id.'/unduh')->assertOk();
        $this->post('/laporan/'.$this->report->id.'/close', ['lock_version' => $this->report->lock_version, 'reason' => 'All complete with statement'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/laporan/'.$this->report->id.'/reopen', ['lock_version' => $this->report->fresh()->lock_version, 'reason' => 'Revisit evidence', 'affected_finding_ids' => $this->report->findings()->pluck('id')->all()])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull(app(CompletionStatementService::class)->current($this->report->fresh()));
        $this->assertNotNull(DB::table('completion_statements')->where('id', $statement->id)->value('invalidated_at'));
    }

    public function test_replacement_preserves_history_and_stale_upload_is_rejected(): void
    {
        $this->complete();
        $oldVersion = $this->report->lock_version;
        $this->upload();
        $this->postJson('/laporan/'.$this->report->id.'/surat-pernyataan', ['lock_version' => $oldVersion, 'statement' => UploadedFile::fake()->create('stale.pdf', 10, 'application/pdf')])->assertUnprocessable();
        $this->upload();
        $this->assertDatabaseCount('completion_statements', 2);
        $this->assertSame(1, DB::table('completion_statements')->whereNull('invalidated_at')->count());
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_revised_report_identity_or_missing_file_invalidates_statement(): void
    {
        $this->complete();
        $this->upload();
        $service = app(CompletionStatementService::class);
        $statement = $service->current($this->report);
        $this->report->update(['issuer' => 'Changed issuer']);
        $this->assertNull($service->current($this->report));
        $this->report->update(['issuer' => null]);
        $asset = DB::table('file_assets')->where('id', $statement->file_asset_id)->first();
        Storage::disk('local')->delete($asset->storage_key);
        $this->assertNull($service->current($this->report));
    }

    public function test_upload_rejects_non_pdf_and_partial_report_scope(): void
    {
        $this->complete();
        $this->postJson('/laporan/'.$this->report->id.'/surat-pernyataan', [
            'lock_version' => $this->report->lock_version,
            'statement' => UploadedFile::fake()->create('statement.txt', 10, 'text/plain'),
        ])->assertUnprocessable()->assertJsonValidationErrors('statement');
        $otherUnit = DB::table('organizational_units')->insertGetId(['code' => 'OTHER', 'name' => 'Other unit', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        DB::table('user_access_assignments')->where('user_id', $this->actor->id)->update(['scope_type' => 'audited_eselon2', 'scope_unit_id' => $otherUnit]);
        $this->postJson('/laporan/'.$this->report->id.'/surat-pernyataan', [
            'lock_version' => $this->report->lock_version,
            'statement' => UploadedFile::fake()->create('statement.pdf', 10, 'application/pdf'),
        ])->assertForbidden();
        $this->assertDatabaseCount('completion_statements', 0);
    }

    public function test_assignment_only_change_preserves_statement_validity(): void
    {
        $this->complete();
        $this->upload();
        $finding = $this->report->findings()->firstOrFail();
        $newInspectorate = DB::table('organizational_units')->insertGetId(['code' => 'INS2', 'name' => 'Second inspectorate', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        app(FindingWorkflow::class)->reassign($this->actor, $finding, ['lock_version' => $finding->lock_version, 'handling_unit_id' => $newInspectorate, 'reason' => 'Assignment transfer']);
        $this->assertNotNull(app(CompletionStatementService::class)->current($this->report->fresh()));
    }

    public function test_unauthorized_upload_and_download_are_rejected(): void
    {
        $this->complete();
        $this->upload();
        $statement = app(CompletionStatementService::class)->current($this->report);
        $other = User::factory()->create(['is_active' => true]);
        $this->actingAs($other);
        $this->postJson('/laporan/'.$this->report->id.'/surat-pernyataan', ['lock_version' => $this->report->lock_version, 'statement' => UploadedFile::fake()->create('unauthorized.pdf', 10, 'application/pdf')])->assertForbidden();
        $this->get('/laporan/'.$this->report->id.'/surat-pernyataan/'.$statement->id.'/unduh')->assertForbidden();
    }
}
