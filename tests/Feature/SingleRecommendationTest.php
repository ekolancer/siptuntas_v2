<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\User;
use App\Services\FindingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_report_rejects_zero_or_over_capacity_recommendations_atomically(): void
    {
        foreach ([0, 201] as $count) {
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

    public function test_add_and_correct_reject_zero_or_over_capacity_recommendations_without_mutation(): void
    {
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        foreach ([0, 201] as $count) {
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
}
