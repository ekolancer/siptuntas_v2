<?php

namespace Tests\Feature;

use App\Jobs\BuildReportExport;
use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\User;
use App\Services\AccessService;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class VerificationApprovalTest extends TestCase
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
        foreach (['dashboards.view', 'reports.export', 'reports.view', 'reports.create', 'reports.correct', 'reports.close', 'reports.reopen', 'findings.view', 'findings.create', 'findings.correct', 'findings.reassign', 'evidence.view', 'evidence.download', 'evidence.submit', 'evidence.review', 'reviews.view', 'finalizations.view', 'findings.finalize'] as $code) {
            $permission = DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Synthetic test fixture']);
        $this->actingAs($this->actor);
    }

    private function createReport(int $count = 1, bool $financial = true): AuditReport
    {
        $title = 'Report '.uniqid();
        $this->post('/reports', [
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
        $this->post('/findings/'.$finding->id.'/evidence', [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version,
            'items' => [['recommendation_id' => $rec->id, 'claimed_amount' => $rec->kind === 'financial' ? '100000000' : null, 'followup_description' => 'Implementation evidence description']],
            'links' => [['url' => 'https://example.org/evidence', 'description' => 'Synthetic supporting evidence', 'recommendation_ids' => [$rec->id]]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        return $finding->fresh();
    }

    private function review(Finding $finding, string $amount = '100000000'): Finding
    {
        $rec = $finding->recommendations()->firstOrFail();
        $this->post('/findings/'.$finding->id.'/review', [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'submission_id' => $finding->current_submission_id,
            'items' => [['recommendation_id' => $rec->id, 'recommended_status' => 'SS', 'reviewed_amount' => $rec->kind === 'financial' ? $amount : null, 'review_description' => 'Substance and evidence examined']],
        ])->assertRedirect()->assertSessionHasNoErrors();

        return $finding->fresh();
    }

    private function finalize(Finding $finding): Finding
    {
        $this->post('/findings/'.$finding->id.'/finalize', $this->decision($finding) + ['action' => 'approve', 'reason' => '', 'recommendation_ids' => []])->assertRedirect()->assertSessionHasNoErrors();

        return $finding->fresh();
    }

    private function decision(Finding $f): array
    {
        return ['lock_version' => $f->lock_version, 'content_version' => $f->content_version, 'submission_id' => $f->current_submission_id, 'review_id' => $f->current_review_id];
    }

    public function test_admin_cannot_supply_a_second_status_or_amount(): void
    {
        $f = $this->review($this->submit($this->createReport()->findings()->firstOrFail()));
        $this->postJson('/findings/'.$f->id.'/finalize', $this->decision($f) + ['action' => 'approve', 'items' => [['final_status' => 'BSS', 'recognized_amount' => '1']]])->assertUnprocessable();
        $this->assertNull($f->fresh()->current_finalization_id);
        $f = $this->finalize($f);
        $this->assertSame('SS', $f->business_status);
        $this->assertSame('completed', $f->workflow_stage);
        $this->assertEquals('100000000', DB::table('finalization_items')->where('finalization_batch_id', $f->current_finalization_id)->value('recognized_amount'));
    }

    public function test_incorrect_assessment_returns_to_verifier_without_replacing_evidence(): void
    {
        $f = $this->review($this->submit($this->createReport()->findings()->firstOrFail()));
        $rec = $f->recommendations()->firstOrFail();
        $submission = $f->current_submission_id;
        $payload = $this->decision($f) + ['reason' => 'Periksa kembali dasar penilaian', 'recommendation_ids' => [$rec->id]];
        $this->post('/findings/'.$f->id.'/return-to-verifier', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('verifier_revision', $f->fresh()->workflow_stage);
        $this->assertSame($submission, $f->fresh()->current_submission_id);
        $this->assertDatabaseHas('finding_returns', ['finding_id' => $f->id, 'destination' => 'verifier']);
        $this->postJson('/findings/'.$f->id.'/finalize', $payload + ['action' => 'approve'])->assertUnprocessable();
        $f = $this->finalize($this->review($f->fresh()));
        $this->assertSame('SS', $f->business_status);
    }

    public function test_bss_requires_guidance_and_admin_returns_to_pic_atomically(): void
    {
        $f = $this->submit($this->createReport()->findings()->firstOrFail());
        $rec = $f->recommendations()->firstOrFail();
        $payload = ['lock_version' => $f->lock_version, 'content_version' => $f->content_version, 'submission_id' => $f->current_submission_id,
            'items' => [['recommendation_id' => $rec->id, 'recommended_status' => 'BSS', 'reviewed_amount' => '75000000', 'review_description' => 'Sebagian bukti belum sesuai']]];
        $this->postJson('/findings/'.$f->id.'/review', $payload)->assertUnprocessable();
        $payload['items'][0]['improvement_guidance'] = 'Lengkapi bukti pelunasan';
        $this->post('/findings/'.$f->id.'/review', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $f = $f->fresh();
        $this->postJson('/findings/'.$f->id.'/finalize', $this->decision($f) + ['action' => 'return_pic', 'reason' => 'Lengkapi bukti'])->assertUnprocessable();
        $this->assertNull($f->fresh()->current_finalization_id);
        $this->post('/findings/'.$f->id.'/finalize', $this->decision($f) + ['action' => 'return_pic', 'reason' => 'Lengkapi bukti', 'recommendation_ids' => [$rec->id]])->assertRedirect()->assertSessionHasNoErrors();
        $f = $f->fresh();
        $this->assertSame('BSS', $f->business_status);
        $this->assertSame('pic_revision', $f->workflow_stage);
        $this->assertEquals('75000000', DB::table('finalization_items')->where('finalization_batch_id', $f->current_finalization_id)->value('recognized_amount'));
        $this->postJson('/findings/'.$f->id.'/review', array_replace($payload, ['lock_version' => $f->lock_version]))->assertUnprocessable();
        $f = $this->submit($f);
        $this->assertSame('BTL', $f->business_status);
        $this->assertNull($f->current_review_id);
        $this->assertNull($f->current_finalization_id);
        $this->assertSame('awaiting_verification', $f->workflow_stage);
    }

    public function test_ss_financial_value_must_equal_baseline_at_verification(): void
    {
        $f = $this->submit($this->createReport()->findings()->firstOrFail());
        $rec = $f->recommendations()->firstOrFail();
        $this->postJson('/findings/'.$f->id.'/review', ['lock_version' => $f->lock_version, 'content_version' => $f->content_version, 'submission_id' => $f->current_submission_id,
            'items' => [['recommendation_id' => $rec->id, 'recommended_status' => 'SS', 'reviewed_amount' => '1', 'review_description' => 'Belum memenuhi acuan']]])->assertUnprocessable();
        $this->assertNull($f->fresh()->current_review_id);
    }

    public function test_admin_actions_require_permission_and_finding_scope(): void
    {
        $f = $this->review($this->submit($this->createReport()->findings()->firstOrFail()));
        $payload = $this->decision($f) + ['action' => 'approve'];
        $role = DB::table('user_access_assignments')->where('user_id', $this->actor->id)->value('role_id');
        $permission = DB::table('permissions')->where('code', 'findings.finalize')->value('id');
        DB::table('role_permissions')->where('role_id', $role)->where('permission_id', $permission)->delete();
        $this->postJson('/findings/'.$f->id.'/finalize', $payload)->assertForbidden();
        $this->postJson('/findings/'.$f->id.'/return-to-verifier', $this->decision($f) + ['reason' => 'Tidak berwenang', 'recommendation_ids' => [$f->recommendations()->firstOrFail()->id]])->assertForbidden();
        DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        DB::table('user_access_assignments')->where('user_id', $this->actor->id)->update(['scope_type' => 'audited_eselon2', 'scope_unit_id' => $this->otherUnit]);
        $this->postJson('/findings/'.$f->id.'/finalize', $payload)->assertNotFound();
        $this->assertNull($f->fresh()->current_finalization_id);
        $this->assertDatabaseCount('finding_returns', 0);
    }

    public function test_superseded_review_and_repeated_approval_are_rejected(): void
    {
        $f = $this->review($this->submit($this->createReport()->findings()->firstOrFail()));
        $old = $this->decision($f);
        $f = $this->review($f);
        $this->postJson('/findings/'.$f->id.'/finalize', array_replace($old, ['lock_version' => $f->lock_version, 'action' => 'approve']))->assertUnprocessable();
        $f = $this->finalize($f);
        $this->postJson('/findings/'.$f->id.'/finalize', $this->decision($f) + ['action' => 'approve'])->assertUnprocessable();
        $this->assertDatabaseCount('finalization_batches', 1);
    }

    public function test_mixed_recommendations_keep_one_aggregate_status_across_apip_and_bpkp(): void
    {
        foreach (['APIP', 'BPKP'] as $source) {
            $title = $source.' mixed '.uniqid();
            $this->post('/reports', [
                'source' => $source, 'report_date' => '2026-11-01', 'title' => $title,
                'findings' => [['title' => 'Mixed', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate, 'initial_amount' => '100',
                    'recommendations' => [['content' => 'Keuangan', 'kind' => 'financial', 'amount' => '100'], ['content' => 'Administrasi', 'kind' => 'nonfinancial', 'amount' => null]]]],
            ])->assertRedirect()->assertSessionHasNoErrors();
            $f = AuditReport::where('title', $title)->firstOrFail()->findings()->firstOrFail();
            [$financial, $nonfinancial] = $f->recommendations()->get()->all();
            $this->post('/findings/'.$f->id.'/evidence', [
                'lock_version' => $f->lock_version, 'content_version' => $f->content_version,
                'items' => [['recommendation_id' => $financial->id, 'claimed_amount' => '100', 'followup_description' => 'Bukti bayar'], ['recommendation_id' => $nonfinancial->id, 'claimed_amount' => null, 'followup_description' => 'Bukti administrasi']],
                'links' => [['url' => 'https://example.org/mixed', 'description' => 'Bukti bersama', 'recommendation_ids' => [$financial->id, $nonfinancial->id]]],
            ])->assertRedirect()->assertSessionHasNoErrors();
            $f = $f->fresh();
            $this->post('/findings/'.$f->id.'/review', [
                'lock_version' => $f->lock_version, 'content_version' => $f->content_version, 'submission_id' => $f->current_submission_id,
                'items' => [['recommendation_id' => $financial->id, 'recommended_status' => 'SS', 'reviewed_amount' => '100', 'review_description' => 'Pembayaran sesuai'], ['recommendation_id' => $nonfinancial->id, 'recommended_status' => 'BSS', 'reviewed_amount' => null, 'review_description' => 'Administrasi belum sesuai', 'improvement_guidance' => 'Lengkapi dokumen administrasi']],
            ])->assertRedirect()->assertSessionHasNoErrors();
            $f = $f->fresh();
            $payload = $this->decision($f) + ['action' => 'return_pic', 'reason' => 'Perbaiki administrasi', 'recommendation_ids' => [$nonfinancial->id]];
            $this->postJson('/findings/'.$f->id.'/finalize', array_replace($payload, ['recommendation_ids' => [$financial->id]]))->assertUnprocessable();
            $this->post('/findings/'.$f->id.'/finalize', $payload)->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame('BSS', $f->fresh()->business_status);
            $this->assertSame('pic_revision', $f->fresh()->workflow_stage);
            $this->assertDatabaseHas('finalization_items', ['finalization_batch_id' => $f->fresh()->current_finalization_id, 'recommendation_id' => $financial->id, 'final_status' => 'SS']);
            $this->assertDatabaseHas('finalization_items', ['finalization_batch_id' => $f->fresh()->current_finalization_id, 'recommendation_id' => $nonfinancial->id, 'final_status' => 'BSS', 'recognized_amount' => null]);
        }
    }

    public function test_bss_values_and_invalidated_recognition_agree_across_views_and_csv(): void
    {
        Storage::fake('local');
        $f = $this->submit($this->createReport()->findings()->firstOrFail());
        $rec = $f->recommendations()->firstOrFail();
        $this->post('/findings/'.$f->id.'/review', [
            'lock_version' => $f->lock_version, 'content_version' => $f->content_version, 'submission_id' => $f->current_submission_id,
            'items' => [['recommendation_id' => $rec->id, 'recommended_status' => 'BSS', 'reviewed_amount' => '75000000', 'review_description' => 'Sebagian sudah sesuai', 'improvement_guidance' => 'Lengkapi sisa bukti']],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $f = $f->fresh();
        $this->post('/findings/'.$f->id.'/finalize', $this->decision($f) + ['action' => 'return_pic', 'reason' => 'Lengkapi sisa bukti', 'recommendation_ids' => [$rec->id]])->assertRedirect()->assertSessionHasNoErrors();
        $f = $f->fresh();
        $this->get('/findings/'.$f->id)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('finding.business_status', 'BSS')->where('finalization.items.0.final_status', 'BSS')
            ->where('financialSummary.recognized', '75000000.00')->where('financialSummary.remaining', '25000000.00'));
        $this->get('/reports/'.$f->audit_report_id)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('report.findings.0.business_status', 'BSS')->where('financialSummary.recognized', '75000000.00')->where('financialSummary.remaining', '25000000.00'));
        $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('recentFindings.0.business_status', 'BSS')->where('summary.recognized', '75000000.00')->where('summary.remaining', '25000000.00')->where('summary.completed', 0));
        $csv = $this->exportRow();
        $this->assertSame('BSS', $csv['Status Rekomendasi']);
        $this->assertSame('75000000.00', $csv['Nilai diakui final']);
        $this->assertSame('25000000.00', $csv['Sisa final']);

        $f = $this->submit($f);
        $this->get('/findings/'.$f->id)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('finding.business_status', 'BTL')->where('finalization', null)
            ->where('financialSummary.recognized', '0.00')->where('financialSummary.unfinalized', 1));
        $this->get('/reports/'.$f->audit_report_id)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('report.findings.0.business_status', 'BTL')->where('financialSummary.recognized', '0.00')->where('financialSummary.unfinalized', 1));
        $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('recentFindings.0.business_status', 'BTL')->where('summary.recognized', '0.00')->where('summary.unfinalized', 1));
        $csv = $this->exportRow();
        $this->assertSame('BTL', $csv['Status Rekomendasi']);
        $this->assertSame('Belum final', $csv['Nilai diakui final']);
        $this->assertSame('Belum final', $csv['Sisa final']);
    }

    /** @return array<string, string> */
    private function exportRow(): array
    {
        $this->post('/exports', [])->assertRedirect()->assertSessionHasNoErrors();
        $id = DB::table('export_jobs')->orderByDesc('id')->value('id');
        (new BuildReportExport($id))->handle(app(AccessService::class), app(AuditService::class));
        $asset = DB::table('file_assets')->where('id', DB::table('export_jobs')->where('id', $id)->value('result_asset_id'))->first();
        $content = Storage::disk('local')->get($asset->storage_key);
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, substr($content, 3));
        rewind($stream);
        $headers = fgetcsv($stream, escape: '');
        $row = fgetcsv($stream, escape: '');
        fclose($stream);

        return array_combine($headers, $row);
    }
}
