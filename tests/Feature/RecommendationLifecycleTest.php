<?php

namespace Tests\Feature;

use App\Models\Recommendation;
use App\Models\User;
use App\Services\FindingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RecommendationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_independent_lifecycle_correction_and_approval_preservation(): void
    {
        $actor = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'rec-test', 'name' => 'Test', 'is_active' => true, 'lock_version' => 0]);
        foreach (['reports.correct', 'reports.create', 'reports.view', 'findings.view', 'evidence.view', 'reviews.view', 'finalizations.view', 'findings.create', 'findings.correct', 'evidence.submit', 'evidence.review', 'findings.finalize'] as $code) {
            $permission = DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Test']);
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'REC-U', 'name' => 'Unit', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $handler = DB::table('organizational_units')->insertGetId(['code' => 'REC-I', 'name' => 'Inspectorate', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $workflow = app(FindingWorkflow::class);
        $data = ['title' => 'Finding', 'audited_unit_id' => $unit, 'handling_unit_id' => $handler, 'recommendations' => [['content' => 'First', 'kind' => 'nonfinancial'], ['content' => 'Second', 'kind' => 'financial', 'amount' => '100']]];
        $report = $workflow->createReport($actor, ['title' => 'Report', 'source' => 'APIP', 'report_date' => '2026-11-21', 'findings' => [$data]]);
        $finding = $report->findings()->firstOrFail();
        [$first, $second] = $finding->recommendations()->get()->all();
        $version = fn () => ['lock_version' => $finding->fresh()->lock_version, 'content_version' => $finding->fresh()->content_version];
        $submit = function (Recommendation $rec) use ($workflow, $actor, $finding, $version) {
            return $workflow->submitEvidence($actor, $finding, $version() + ['items' => [['recommendation_id' => $rec->id, 'claimed_amount' => $rec->kind === 'financial' ? '100' : null, 'followup_description' => 'Evidence']]], [['kind' => 'link', 'external_url' => 'https://example.org/evidence', 'description' => 'Evidence', 'recommendation_ids' => [$rec->id]]]);
        };
        foreach ([$first, $second] as $rec) {
            $submit($rec);
            $rec->refresh();
            $workflow->review($actor, $finding, $version() + ['submission_id' => $rec->current_submission_id, 'items' => [['recommendation_id' => $rec->id, 'recommended_status' => 'SS', 'reviewed_amount' => $rec->kind === 'financial' ? '100' : null, 'review_description' => 'Verified']]]);
            $rec->refresh();
            $workflow->finalize($actor, $finding, $version() + ['recommendation_id' => $rec->id, 'submission_id' => $rec->current_submission_id, 'review_id' => $rec->current_review_id, 'action' => 'approve']);
            if ($rec->id === $first->id) {
                $this->assertFalse($workflow->isComplete($finding->fresh()));
                $this->assertSame('BSS', $finding->fresh()->business_status);
                $this->assertSame('BTL', $second->fresh()->business_status);
            }
        }
        $this->assertTrue($workflow->isComplete($finding->fresh()));
        $this->actingAs($actor);
        foreach (['/laporan/tambah', '/laporan/'.$report->public_id.'/correct', '/laporan/'.$report->public_id.'/temuan/tambah', '/temuan/'.$finding->public_id.'/correct', '/temuan/'.$finding->public_id.'/saran/tambah', '/temuan/'.$finding->public_id.'/saran/'.$second->id.'/correct'] as $url) {
            $this->get($url)->assertOk();
        }
        $approved = $first->fresh()->current_finalization_id;
        $data['recommendations'] = [['id' => $second->id, 'content' => 'Second', 'kind' => 'financial', 'amount' => '100'], ['id' => $first->id, 'content' => 'First', 'kind' => 'nonfinancial']];
        $workflow->correct($actor, $finding, $version() + $data + ['reason' => 'Reorder only']);
        $this->assertSame(1, $finding->fresh()->content_version);
        $this->assertSame(1, $first->fresh()->content_version);
        $this->assertSame(1, $second->fresh()->content_version);
        $this->assertTrue($workflow->isComplete($finding->fresh()));
        $data['recommendations'][0]['content'] = 'Changed second';
        $endpoint = '/temuan/'.$finding->public_id.'/saran/'.$second->id.'/correct';
        $payload = $version() + ['recommendation_version' => 1, 'reason' => 'Change second', 'content' => 'Changed second', 'kind' => 'financial', 'amount' => '100'];
        $this->post($endpoint, array_replace($payload, ['reason' => '']))->assertSessionHasErrors('reason');
        $this->post($endpoint, array_replace($payload, ['lock_version' => 999]))->assertSessionHasErrors('lock_version');
        $this->post($endpoint, array_replace($payload, ['recommendation_version' => 999]))->assertSessionHasErrors('recommendation_version');
        $this->post($endpoint, $payload)->assertRedirect(route('findings.show', $finding));
        $this->assertDatabaseHas('recommendation_versions', ['recommendation_id' => $second->id, 'version' => 2, 'reason' => 'Change second']);
        $this->assertDatabaseHas('assessment_invalidations', ['recommendation_id' => $second->id, 'cause_type' => 'recommendation.corrected']);
        $this->assertSame($approved, $first->fresh()->current_finalization_id);
        $this->assertNull($second->fresh()->current_submission_id);
        $this->assertSame(2, $second->fresh()->content_version);
        $this->assertFalse($workflow->isComplete($finding->fresh()));
        $report->update(['lifecycle_status' => 'closed']);
        $this->get('/temuan/'.$finding->public_id.'/saran/'.$second->id.'/correct')->assertForbidden();
        $this->post($endpoint, array_replace($payload, $version(), ['recommendation_version' => 2]))->assertSessionHasErrors('workflow');
        $report->update(['lifecycle_status' => 'open']);
        $other = User::factory()->create(['is_active' => true]);
        $this->actingAs($other)->get('/temuan/'.$finding->public_id.'/saran/'.$second->id.'/correct')->assertForbidden();
        $this->actingAs($other)->post($endpoint, array_replace($payload, $version(), ['recommendation_version' => 2]))->assertForbidden();
        $this->actingAs($actor);
        $this->assertSame($approved, $first->fresh()->current_finalization_id);
        $submit($second->fresh());
        $second->refresh();
        $workflow->review($actor, $finding, $version() + ['submission_id' => $second->current_submission_id, 'items' => [['recommendation_id' => $second->id, 'recommended_status' => 'BSS', 'reviewed_amount' => '50', 'review_description' => 'Partial', 'improvement_guidance' => 'Finish remaining action']]]);
        $second->refresh();
        $decision = ['recommendation_id' => $second->id, 'submission_id' => $second->current_submission_id, 'review_id' => $second->current_review_id, 'reason' => 'Recheck evidence'];
        $workflow->returnToVerifier($actor, $finding, $version() + $decision);
        $this->assertSame('verifier_revision', $second->fresh()->workflow_stage);
        $this->assertSame('completed', $first->fresh()->workflow_stage);
        $workflow->review($actor, $finding, $version() + ['submission_id' => $second->current_submission_id, 'items' => [['recommendation_id' => $second->id, 'recommended_status' => 'BSS', 'reviewed_amount' => '50', 'review_description' => 'Partial', 'improvement_guidance' => 'Finish remaining action']]]);
        $second->refresh();
        $workflow->finalize($actor, $finding, $version() + array_replace($decision, ['review_id' => $second->current_review_id, 'action' => 'return_pic']));
        $this->assertSame('pic_revision', $second->fresh()->workflow_stage);
        $this->assertSame('BSS', $second->fresh()->business_status);
        $this->assertSame($approved, $first->fresh()->current_finalization_id);
        $data['title'] = 'Changed finding';
        try {
            $workflow->correct($actor, $finding, $version() + $data + ['reason' => 'Missing affected IDs']);
            $this->fail('Finding content needs explicit affected IDs.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('affected_recommendation_ids', $error->errors());
        }
        try {
            $workflow->submitEvidence($actor, $finding, $version() + ['items' => [['recommendation_id' => $first->id, 'followup_description' => 'Shared'], ['recommendation_id' => $second->id, 'claimed_amount' => '100', 'followup_description' => 'Shared']]], [['kind' => 'link', 'external_url' => 'https://example.org/shared', 'description' => 'Shared', 'recommendation_ids' => [$first->id, $second->id]]]);
            $this->fail('Evidence cannot be shared.');
        } catch (ValidationException) {
            $this->assertSame($approved, $first->fresh()->current_finalization_id);
            $this->assertDatabaseCount('evidence_submissions', 3);
        }
        $this->actingAs($actor)->post('/temuan/'.$finding->public_id.'/saran', $version() + [
            'content' => 'Additional action', 'kind' => 'nonfinancial', 'amount' => null,
        ])->assertRedirect('/temuan/'.$finding->public_id)->assertSessionHasNoErrors();
        $added = $finding->recommendations()->where('content', 'Additional action')->firstOrFail();
        $this->assertDatabaseHas('recommendation_versions', ['recommendation_id' => $added->id, 'reason' => 'Penambahan saran']);
        Storage::fake('local');
        $this->post('/temuan/'.$finding->public_id.'/bukti', $version() + [
            'items' => [['recommendation_id' => $added->id, 'followup_description' => 'Tindak lanjut dengan berkas']],
            'files' => [UploadedFile::fake()->createWithContent('bukti.txt', 'Bukti tindak lanjut')],
            'file_recommendation_ids' => [[$added->id]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('submission_attachments', ['submission_id' => $added->fresh()->current_submission_id, 'kind' => 'file', 'description' => 'bukti.txt']);
        $this->assertSame($approved, $first->fresh()->current_finalization_id);
    }
}
