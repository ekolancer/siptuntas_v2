<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportController;
use App\Models\AuditReport;
use App\Models\User;
use App\Services\FindingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class RecommendationCapacityTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_accepts_multiple_recommendations_and_preserves_each_original_baseline(): void
    {
        $actor = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'capacity-test', 'name' => 'Capacity test', 'is_active' => true, 'lock_version' => 0]);
        foreach (['reports.create', 'reports.view', 'findings.create', 'findings.view'] as $code) {
            DB::table('permissions')->insertOrIgnore(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('code', $code)->value('id')]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Synthetic capacity fixture']);
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'CAP-U', 'name' => 'Capacity unit', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'CAP-I', 'name' => 'Capacity inspectorate', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $items = array_fill(0, 200, ['content' => 'Independent recommendation', 'kind' => 'financial', 'amount' => '1.25']);
        $items[199] = ['content' => 'Nonfinancial recommendation', 'kind' => 'nonfinancial', 'amount' => null];
        $report = app(FindingWorkflow::class)->createReport($actor, [
            'source' => 'BPK', 'report_date' => '2026-11-21', 'title' => 'Capacity report',
            'findings' => [['title' => 'Capacity finding', 'audited_unit_id' => $unit, 'handling_unit_id' => $inspectorate, 'recommendations' => $items]],
        ]);
        $finding = $report->findings()->firstOrFail();
        $this->assertSame(200, $finding->recommendations()->count());
        $this->assertSame('248.75', $finding->effective_baseline_amount);
        $this->assertSame('1.25', $finding->recommendations()->firstOrFail()->original_baseline_amount);
        $this->assertNull($finding->recommendations()->where('kind', 'nonfinancial')->firstOrFail()->original_baseline_amount);
        $this->assertDatabaseCount('recommendation_versions', 200);
        $this->assertDatabaseCount('finding_versions', 1);
        $this->assertSame(1, AuditReport::count());
    }

    public function test_recommendation_input_rejects_empty_over_capacity_and_duplicate_identifiers(): void
    {
        $rules = collect(ReportController::findingRules())->filter(fn ($rules, $key) => str_starts_with($key, 'recommendations'))->all();
        $item = ['content' => 'Recommendation', 'kind' => 'nonfinancial', 'amount' => null];
        $this->assertTrue(Validator::make(['recommendations' => array_fill(0, 200, $item)], $rules)->passes());
        $this->assertTrue(Validator::make(['recommendations' => []], $rules)->fails());
        $this->assertTrue(Validator::make(['recommendations' => array_fill(0, 201, $item)], $rules)->fails());
        $duplicate = Validator::make(['recommendations' => [$item + ['id' => 1], $item + ['id' => 1]]], $rules);
        $this->assertTrue($duplicate->fails());
        $this->assertArrayHasKey('recommendations.1.id', $duplicate->errors()->toArray());
    }
}
