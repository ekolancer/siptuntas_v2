<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\User;
use App\Services\FindingWorkflow;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SingleRecommendationTest extends TestCase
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

    private function findingData(bool $financial = true): array
    {
        return ['title' => 'Single recommendation', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate,
            'initial_amount' => $financial ? '100' : null,
            'recommendations' => [['content' => 'Required action', 'kind' => $financial ? 'financial' : 'nonfinancial', 'amount' => $financial ? '100' : null]]];
    }

    private function reportData(array $findings): array
    {
        return ['source' => 'APIP', 'report_date' => '2026-11-02', 'title' => 'Single '.uniqid(), 'findings' => $findings];
    }

    private function report(): AuditReport
    {
        return app(FindingWorkflow::class)->createReport($this->actor, $this->reportData([$this->findingData()]))->fresh();
    }

    public function test_report_rejects_zero_or_multiple_recommendations_atomically(): void
    {
        foreach ([0, 2] as $count) {
            $invalid = $this->findingData(false);
            $invalid['recommendations'] = array_fill(0, $count, $invalid['recommendations'][0]);
            $this->postJson('/laporan', $this->reportData([$this->findingData(), $invalid]))->assertUnprocessable();
            $this->assertDatabaseCount('audit_reports', 0);
            $this->assertDatabaseCount('findings', 0);
            $this->assertDatabaseCount('recommendations', 0);
        }
    }

    public function test_report_allows_many_findings_with_one_financial_or_nonfinancial_recommendation_each(): void
    {
        $data = $this->reportData([$this->findingData(), $this->findingData(false)]);
        $this->post('/laporan', $data)->assertRedirect()->assertSessionHasNoErrors();
        $report = AuditReport::where('title', $data['title'])->firstOrFail();
        $this->assertSame(2, $report->findings()->count());
        foreach ($report->findings as $finding) {
            $this->assertSame(1, $finding->recommendations()->count());
        }
        $this->assertDatabaseHas('recommendations', ['kind' => 'financial', 'effective_baseline_amount' => 100]);
        $this->assertDatabaseHas('recommendations', ['kind' => 'nonfinancial', 'effective_baseline_amount' => null]);
    }

    public function test_add_and_correct_reject_zero_or_multiple_recommendations_without_mutation(): void
    {
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        foreach ([0, 2] as $count) {
            $invalid = $this->findingData(false);
            $invalid['recommendations'] = array_fill(0, $count, $invalid['recommendations'][0]);
            $this->postJson('/laporan/'.$report->id.'/temuan', $invalid + ['lock_version' => $report->lock_version])->assertUnprocessable();
            $this->postJson('/temuan/'.$finding->id.'/correct', $invalid + ['lock_version' => $finding->lock_version, 'reason' => 'Invalid cardinality'])->assertUnprocessable();
            $this->assertDatabaseCount('findings', 1);
            $this->assertDatabaseCount('recommendations', 1);
            $this->assertSame(1, $finding->fresh()->content_version);
            $this->assertSame($report->lock_version, $report->fresh()->lock_version);
        }
    }

    public function test_service_rejects_multiple_recommendations_without_http_validation(): void
    {
        $data = $this->findingData(false);
        $data['recommendations'][] = $data['recommendations'][0];
        try {
            app(FindingWorkflow::class)->createReport($this->actor, $this->reportData([$data]));
            $this->fail('Direct workflow calls must reject multiple recommendations.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('audit_reports', 0);
            $this->assertDatabaseCount('findings', 0);
        }
    }

    public function test_unique_index_allows_archived_history_but_rejects_second_active_recommendation(): void
    {
        $finding = $this->report()->findings()->firstOrFail();
        $row = $finding->recommendations()->firstOrFail()->getAttributes();
        unset($row['id']);
        $row['archived_at'] = now();
        DB::table('recommendations')->insert($row);
        $this->assertSame(1, $finding->recommendations()->count());
        $row['archived_at'] = null;
        $this->expectException(QueryException::class);
        DB::table('recommendations')->insert($row);
    }

    public function test_legacy_multi_recommendation_finding_is_not_complete_and_cannot_submit_evidence(): void
    {
        $workflow = app(FindingWorkflow::class);
        $finding = $this->report()->findings()->firstOrFail();
        $rec = $finding->recommendations()->firstOrFail();
        $finding = $workflow->submitEvidence($this->actor, $finding, ['lock_version' => $finding->lock_version, 'content_version' => $finding->content_version,
            'items' => [['recommendation_id' => $rec->id, 'claimed_amount' => '100', 'followup_description' => 'Complete evidence']]],
            [['kind' => 'link', 'external_url' => 'https://example.org/complete', 'description' => 'Evidence', 'recommendation_ids' => [$rec->id]]]);
        $finding = $workflow->review($this->actor, $finding, ['lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'submission_id' => $finding->current_submission_id,
            'items' => [['recommendation_id' => $rec->id, 'recommended_status' => 'SS', 'reviewed_amount' => '100', 'review_description' => 'Complete']]]);
        $finding = $workflow->finalize($this->actor, $finding, ['lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'submission_id' => $finding->current_submission_id, 'review_id' => $finding->current_review_id, 'action' => 'approve']);
        $this->assertTrue($workflow->isComplete($finding));
        DB::statement('DROP INDEX recommendations_one_active_per_finding');
        $row = $rec->getAttributes();
        unset($row['id']);
        $extra = DB::table('recommendations')->insertGetId($row);
        $review = (array) DB::table('review_items')->where('review_batch_id', $finding->current_review_id)->first();
        unset($review['id']);
        $review['recommendation_id'] = $extra;
        $extraReview = DB::table('review_items')->insertGetId($review);
        $final = (array) DB::table('finalization_items')->where('finalization_batch_id', $finding->current_finalization_id)->first();
        unset($final['id']);
        $final['recommendation_id'] = $extra;
        $final['review_item_id'] = $extraReview;
        DB::table('finalization_items')->insert($final);
        $this->assertFalse($workflow->isComplete($finding));
        $items = $finding->recommendations()->get()->map(fn ($item) => ['recommendation_id' => $item->id, 'claimed_amount' => '100', 'followup_description' => 'Legacy submission'])->all();
        $this->postJson('/temuan/'.$finding->id.'/bukti', ['lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'items' => $items,
            'links' => [['url' => 'https://example.org/legacy', 'description' => 'Legacy evidence', 'recommendation_ids' => array_column($items, 'recommendation_id')]]])->assertUnprocessable();
        $this->assertDatabaseCount('evidence_submissions', 1);
    }

    public function test_correction_preserves_one_active_recommendation_with_or_without_existing_id(): void
    {
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        $originalId = $finding->recommendations()->firstOrFail()->id;
        $data = $this->findingData();
        $data['recommendations'][0]['id'] = $originalId;
        $data['recommendations'][0]['content'] = 'Updated existing recommendation';
        $this->post('/temuan/'.$finding->id.'/correct', $data + ['lock_version' => $finding->lock_version, 'reason' => 'Update same recommendation'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($originalId, $finding->recommendations()->firstOrFail()->id);
        $this->assertDatabaseCount('recommendations', 1);
        $finding = $finding->fresh();
        $this->post('/temuan/'.$finding->id.'/correct', $this->findingData(false) + ['lock_version' => $finding->lock_version, 'reason' => 'Replace recommendation'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, $finding->recommendations()->count());
        $this->assertNotSame($originalId, $finding->recommendations()->firstOrFail()->id);
        $this->assertNotNull(DB::table('recommendations')->where('id', $originalId)->value('archived_at'));
        $this->assertDatabaseCount('recommendations', 2);
    }

    public function test_migration_refuses_legacy_duplicates_without_deleting_history_or_creating_index(): void
    {
        DB::statement('DROP INDEX recommendations_one_active_per_finding');
        $finding = $this->report()->findings()->firstOrFail();
        $row = $finding->recommendations()->firstOrFail()->getAttributes();
        unset($row['id']);
        DB::table('recommendations')->insert($row);
        $migration = require database_path('migrations/2026_11_02_000001_enforce_single_active_recommendation.php');
        try {
            $migration->up();
            $this->fail('Migration must refuse duplicate legacy records.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString((string) $finding->id, $error->getMessage());
            $this->assertSame(2, $finding->recommendations()->count());
            $this->assertDatabaseCount('recommendations', 2);
            $this->assertFalse(Schema::hasIndex('recommendations', 'recommendations_one_active_per_finding'));
        }
        $this->postJson('/temuan/'.$finding->id.'/correct', $this->findingData() + ['lock_version' => $finding->lock_version, 'reason' => 'Legacy correction rejected'])->assertUnprocessable();
        $this->assertSame(1, $finding->fresh()->content_version);
        $this->assertSame(2, $finding->recommendations()->count());
    }

    public function test_migration_refuses_missing_active_recommendation_without_modifying_legacy_data(): void
    {
        DB::statement('DROP INDEX recommendations_one_active_per_finding');
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        $rec = $finding->recommendations()->firstOrFail();
        DB::table('recommendations')->where('id', $rec->id)->update(['archived_at' => now()]);
        $before = DB::table('recommendations')->where('id', $rec->id)->first();
        $migration = require database_path('migrations/2026_11_02_000001_enforce_single_active_recommendation.php');
        try {
            $migration->up();
            $this->fail('Migration must refuse a finding without an active recommendation.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('Lengkapi saran', $error->getMessage());
            $this->assertStringContainsString((string) $finding->id, $error->getMessage());
            $this->assertFalse(Schema::hasIndex('recommendations', 'recommendations_one_active_per_finding'));
            $this->assertDatabaseCount('audit_reports', 1);
            $this->assertDatabaseCount('findings', 1);
            $this->assertDatabaseCount('recommendations', 1);
            $this->assertEquals($before, DB::table('recommendations')->where('id', $rec->id)->first());
            $this->assertSame(0, $finding->recommendations()->count());
            $this->assertSame($report->lock_version, $report->fresh()->lock_version);
        }
    }
}
