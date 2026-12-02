<?php

namespace Tests\Postgres;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\User;
use App\Services\CompletionStatementService;
use App\Services\FindingWorkflow;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WorkflowPostgresTest extends TestCase
{
    private static bool $migrated = false;

    private bool $transactionOpen = false;

    private User $actor;

    private FindingWorkflow $workflow;

    private int $audited;

    private int $inspectorate;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Pengujian ini memerlukan PostgreSQL asli.');
        }
        if (! str_contains((string) config('database.connections.pgsql.database'), '_test')) {
            $this->markTestSkipped('Gunakan database khusus dengan nama mengandung _test; migrasi fresh akan menghapus isinya.');
        }
        if (! self::$migrated) {
            $this->artisan('migrate:fresh', ['--force' => true])->assertSuccessful();
            self::$migrated = true;
        }
        DB::beginTransaction();
        $this->transactionOpen = true;
        $this->actor = User::factory()->create(['is_active' => true])->fresh();
        $role = DB::table('roles')->insertGetId(['code' => 'arbitrary-label', 'name' => 'Nama yang dapat berubah', 'is_active' => true, 'lock_version' => 0]);
        foreach (['reports.view', 'reports.create', 'reports.correct', 'reports.close', 'reports.reopen', 'reports.statement_upload', 'reports.statement_view', 'findings.view', 'findings.create', 'findings.correct', 'findings.reassign', 'evidence.view', 'reviews.view', 'finalizations.view', 'evidence.submit', 'evidence.review', 'findings.finalize'] as $code) {
            DB::table('permissions')->insertOrIgnore(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'finding']);
            $p = DB::table('permissions')->where('code', $code)->value('id');
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $p]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Fixture sintetis']);
        $this->audited = DB::table('organizational_units')->insertGetId(['code' => 'AUDITED', 'name' => 'Unit diperiksa', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $this->inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'HANDLER', 'name' => 'Inspektorat penguji', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $this->actingAs($this->actor);
        $this->workflow = app(FindingWorkflow::class);
    }

    protected function tearDown(): void
    {
        if ($this->transactionOpen) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function report(int $count = 1, bool $financial = true): AuditReport
    {
        return $this->workflow->createReport($this->actor, ['source' => 'BPK', 'report_date' => '2026-10-27', 'title' => 'Fixture '.uniqid(), 'findings' => array_fill(0, $count, [
            'title' => 'Temuan fixture', 'audited_unit_id' => $this->audited, 'handling_unit_id' => $this->inspectorate,
            'initial_amount' => $financial ? '100000000' : null,
            'recommendations' => [['content' => 'Tindak lanjut yang diuji', 'kind' => $financial ? 'financial' : 'nonfinancial', 'amount' => $financial ? '100000000' : null]],
        ])]);
    }

    private function submit(Finding $f): Finding
    {
        $r = $f->recommendations()->firstOrFail();

        return $this->workflow->submitEvidence($this->actor, $f, ['lock_version' => $f->lock_version, 'content_version' => $f->content_version, 'items' => [['recommendation_id' => $r->id, 'claimed_amount' => $r->kind === 'financial' ? '100000000' : null, 'followup_description' => 'Tindak lanjut lengkap']]], [['kind' => 'link', 'external_url' => 'https://example.org/evidence', 'description' => 'Bukti sintetis', 'recommendation_ids' => [$r->id]]]);
    }

    private function review(Finding $f, string $amount = '100000000', string $status = 'SS'): Finding
    {
        $r = $f->recommendations()->firstOrFail();

        return $this->workflow->review($this->actor, $f, ['lock_version' => $f->lock_version, 'content_version' => $f->content_version, 'submission_id' => $f->current_submission_id, 'items' => [['recommendation_id' => $r->id, 'recommended_status' => $status, 'reviewed_amount' => $r->kind === 'financial' ? $amount : null, 'review_description' => 'Hasil pemeriksaan substantif', 'improvement_guidance' => $status === 'BSS' ? 'Lengkapi bukti kekurangan' : null]]]);
    }

    private function finalize(Finding $f, string $status = 'SS', ?string $amount = null): Finding
    {
        return $this->workflow->finalize($this->actor, $f, ['lock_version' => $f->lock_version, 'content_version' => $f->content_version, 'submission_id' => $f->current_submission_id, 'review_id' => $f->current_review_id, 'action' => $status === 'BSS' ? 'return_pic' : 'approve', 'reason' => 'Perbaiki bukti tindak lanjut', 'recommendation_ids' => $f->recommendations()->pluck('id')->all()]);
    }

    public function test_bpk_supports_independent_findings_and_btl_initial_amount(): void
    {
        $report = $this->report(2);
        $findings = $report->findings()->orderBy('id')->get();
        $this->assertCount(2, $findings);
        $this->assertSame('BTL', $findings[0]->business_status);
        $this->assertSame('100000000.00', $findings[0]->initial_btl_amount);
        $first = $this->finalize($this->review($this->submit($findings[0])));
        $this->assertTrue($this->workflow->isComplete($first));
        $this->assertSame('BTL', $findings[1]->fresh()->business_status);
        $this->assertFalse($this->workflow->isComplete($findings[1]->fresh()));
    }

    public function test_approval_uses_verifier_amount(): void
    {
        $finding = $this->report()->findings()->firstOrFail();
        $finding = $this->finalize($this->review($this->submit($finding)), 'SS', '1');
        $item = DB::table('finalization_items')->where('finalization_batch_id', $finding->current_finalization_id)->first();
        $this->assertSame('100000000.00', $item->recognized_amount);
        $this->assertSame('review', $item->amount_source);
    }

    public function test_bss_replaces_previous_recognition_without_accumulation(): void
    {
        $finding = $this->report()->findings()->firstOrFail();
        $finding = $this->finalize($this->review($this->submit($finding), '80000000', 'BSS'), 'BSS', '75000000');
        $finding = $this->finalize($this->review($this->submit($finding), '90000000', 'BSS'), 'BSS');
        $this->assertSame('BSS', $finding->business_status);
        $this->assertSame('90000000.00', DB::table('finalization_items')->where('finalization_batch_id', $finding->current_finalization_id)->value('recognized_amount'));
        $this->assertSame(2, DB::table('finalization_batches')->where('finding_id', $finding->id)->count());
        $this->assertSame('10000000.00', bcsub($finding->effective_baseline_amount, '90000000', 2));
    }

    public function test_ss_with_insufficient_review_value_is_rejected(): void
    {
        $finding = $this->submit($this->report()->findings()->firstOrFail());
        $this->expectException(ValidationException::class);
        $this->review($finding, '80000000');
    }

    public function test_nonfinancial_ss_needs_no_nominal(): void
    {
        $finding = $this->finalize($this->review($this->submit($this->report(1, false)->findings()->firstOrFail())));
        $this->assertTrue($this->workflow->isComplete($finding));
        $this->assertNull(DB::table('finalization_items')->where('finalization_batch_id', $finding->current_finalization_id)->value('recognized_amount'));
    }

    public function test_new_evidence_invalidates_only_its_own_finding(): void
    {
        $report = $this->report(2);
        $f = $report->findings()->orderBy('id')->get();
        $a = $this->finalize($this->review($this->submit($f[0])));
        $b = $this->finalize($this->review($this->submit($f[1])));
        $a = $this->submit($a);
        $this->assertNull($a->current_finalization_id);
        $this->assertNull($a->current_review_id);
        $this->assertTrue($this->workflow->isComplete($b->fresh()));
        $this->assertSame(1, DB::table('finalization_batches')->where('finding_id', $a->id)->count());
    }

    public function test_report_close_and_selective_reopen_preserve_other_decisions(): void
    {
        $report = $this->report(2);
        $f = $report->findings()->orderBy('id')->get();
        $a = $this->finalize($this->review($this->submit($f[0])));
        $b = $this->finalize($this->review($this->submit($f[1])));
        app(CompletionStatementService::class)->upload($this->actor, $report->fresh(), $report->fresh()->lock_version, UploadedFile::fake()->createWithContent('tuntas.pdf', '%PDF-1.4 synthetic statement'));
        $this->workflow->changeReport($this->actor, $report->fresh(), ['lock_version' => $report->fresh()->lock_version, 'reason' => 'Seluruhnya selesai'], false);
        $this->assertSame('closed', $report->fresh()->lifecycle_status);
        $this->workflow->changeReport($this->actor, $report->fresh(), ['lock_version' => $report->fresh()->lock_version, 'reason' => 'Bukti finding A perlu ditinjau ulang', 'affected_finding_ids' => [$a->id]], true);
        $this->assertSame('open', $report->fresh()->lifecycle_status);
        $this->assertSame($a->current_finalization_id, $a->fresh()->current_finalization_id, 'Reopen keeps the selected finding’s prior decision as history until a new submission supersedes it.');
        $this->assertTrue($this->workflow->isComplete($b->fresh()));
        $this->assertSame(2, DB::table('report_lifecycle_events')->where('audit_report_id', $report->id)->count());
    }

    public function test_stale_tokens_cannot_overwrite_a_new_submission(): void
    {
        $finding = $this->report()->findings()->firstOrFail();
        $this->submit($finding);
        $this->expectException(ValidationException::class);
        $this->submit($finding);
    }

    public function test_postgresql_enforces_single_active_assignment(): void
    {
        $a = DB::table('user_access_assignments')->where('user_id', $this->actor->id)->first();
        $this->expectException(QueryException::class);
        DB::table('user_access_assignments')->insert(['user_id' => $this->actor->id, 'role_id' => $a->role_id, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Duplikasi yang harus ditolak']);
    }
}
