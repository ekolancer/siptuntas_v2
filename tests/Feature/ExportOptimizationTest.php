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
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExportOptimizationTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private int $assignment;

    private int $unit;

    private int $role;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->actor = User::factory()->create(['is_active' => true]);
        $this->unit = DB::table('organizational_units')->insertGetId(['code' => 'EXPORT-U', 'name' => 'Unit', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $this->role = DB::table('roles')->insertGetId(['code' => 'export-test', 'name' => 'Export', 'is_active' => true]);
        foreach (['reports.export', 'findings.view', 'finalizations.view'] as $code) {
            $permission = DB::table('permissions')->insertGetId(['code' => $code, 'module' => 'reports', 'description' => $code, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $this->role, 'permission_id' => $permission]);
        }
        $this->assignment = DB::table('user_access_assignments')->insertGetId(['user_id' => $this->actor->id, 'role_id' => $this->role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Export test']);
        $this->actingAs($this->actor);
    }

    public function test_export_queue_returns_validation_errors_for_invalid_filters(): void
    {
        $this->postJson(route('exports.store'), ['source' => 'INVALID', 'q' => str_repeat('x', 201)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['source', 'q']);

        $this->assertDatabaseCount('export_jobs', 0);
    }

    public function test_export_queue_returns_only_the_accepted_job_identifiers(): void
    {
        Queue::fake();
        $response = $this->postJson(route('exports.store'), ['source' => 'APIP', 'q' => 'audit'])
            ->assertAccepted()
            ->assertJsonStructure(['id', 'public_id']);

        $this->assertDatabaseHas('export_jobs', [
            'id' => $response->json('id'),
            'public_id' => $response->json('public_id'),
            'status' => 'pending',
        ]);
    }

    public function test_export_read_queries_grow_by_chunk_instead_of_by_finding(): void
    {
        $report = AuditReport::create(['source' => 'APIP', 'report_date' => '2026-11-01', 'title' => 'Audit', 'normalized_title' => 'audit']);
        $counts = [];
        foreach ([10, 100, 1000] as $size) {
            $existing = Finding::count();
            for ($i = $existing; $i < $size; $i++) {
                $finding = Finding::create(['audit_report_id' => $report->id, 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->unit, 'title' => '=SUM(A1)', 'effective_baseline_amount' => '1234.56']);
                $this->finalizeFixture($finding);
            }
            [$job, $csv, $reads] = $this->export();
            $counts[] = $reads;
            $lines = array_map(fn ($line) => str_getcsv($line, ',', '"', ''), explode("\n", trim($csv)));
            $this->assertCount($size + 1, $lines);
            $this->assertSame("'=SUM(A1)", $lines[$size][4]);
            $this->assertSame(['802.45', '432.11'], array_slice($lines[$size], 8));
            $filters = json_decode(DB::table('export_jobs')->where('id', $job)->value('filters'), true);
            $this->assertCount($size, $filters['_finding_ids']);
        }
        if (getenv('OPTIMIZATION_BENCHMARK')) {
            fwrite(STDERR, 'Export SELECT counts (10/100/1000 finalized findings): '.json_encode($counts).PHP_EOL);
        }
        $this->assertLessThanOrEqual($counts[0] + 2, $counts[1], json_encode($counts));
        $this->assertLessThanOrEqual($counts[0] + 20, $counts[2], json_encode($counts));
    }

    public function test_export_keeps_recommendations_separate_and_ignores_finding_finalization_pointer(): void
    {
        $report = AuditReport::create(['source' => 'APIP', 'report_date' => '2026-11-01', 'title' => 'Audit', 'normalized_title' => 'audit']);
        $finding = Finding::create(['audit_report_id' => $report->id, 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->unit, 'title' => 'Shared finding']);
        $this->finalizeFixture($finding);
        DB::table('recommendations')->insert(['finding_id' => $finding->id, 'sequence' => 2, 'content' => 'Pending second recommendation', 'kind' => 'nonfinancial']);
        [, $csv] = $this->export();
        $lines = array_map(fn ($line) => str_getcsv($line, ',', '"', ''), explode("\n", trim($csv)));
        $this->assertCount(3, $lines);
        $this->assertSame(['802.45', '432.11'], array_slice($lines[1], 8));
        $this->assertSame(['Belum final', 'Belum final'], array_slice($lines[2], 8));
        $this->assertSame('BSS', $lines[1][6]);
        $this->assertSame('BTL', $lines[2][6]);
    }

    public function test_export_rechecks_permission_and_scope_on_each_job(): void
    {
        $report = AuditReport::create(['source' => 'APIP', 'report_date' => '2026-11-01', 'title' => 'Audit', 'normalized_title' => 'audit']);
        $finding = Finding::create(['audit_report_id' => $report->id, 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->unit, 'title' => 'Visible']);
        DB::table('recommendations')->insert(['finding_id' => $finding->id, 'sequence' => 1, 'content' => 'Pending recommendation', 'kind' => 'nonfinancial']);
        [, $csv] = $this->export();
        $this->assertStringContainsString('Belum final', $csv);
        DB::table('role_permissions')->where('role_id', $this->role)->where('permission_id', DB::table('permissions')->where('code', 'finalizations.view')->value('id'))->delete();
        [, $csv] = $this->export();
        $this->assertStringContainsString('Tidak ada izin', $csv);
        $otherUnit = DB::table('organizational_units')->insertGetId(['code' => 'EXPORT-OTHER', 'name' => 'Other', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        DB::table('user_access_assignments')->where('id', $this->assignment)->update(['scope_type' => 'audited_eselon2', 'scope_unit_id' => $otherUnit]);
        [, $csv] = $this->export();
        $this->assertStringNotContainsString('Visible', $csv);
    }

    public function test_finalization_permission_is_rechecked_before_downloading_an_existing_export(): void
    {
        $report = AuditReport::create(['source' => 'APIP', 'report_date' => '2026-11-01', 'title' => 'Audit', 'normalized_title' => 'audit']);
        $finding = Finding::create(['audit_report_id' => $report->id, 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->unit, 'title' => 'Finalized']);
        $this->finalizeFixture($finding);
        [$id] = $this->export();
        $url = route('exports.download', DB::table('export_jobs')->where('id', $id)->value('public_id'));
        $this->get($url)->assertOk();
        DB::table('role_permissions')->where('role_id', $this->role)
            ->where('permission_id', DB::table('permissions')->where('code', 'finalizations.view')->value('id'))->delete();
        $this->get($url)->assertForbidden();

        [$redactedId, $redactedCsv] = $this->export();
        $this->assertStringContainsString('Tidak ada izin', $redactedCsv);
        $this->get(route('exports.download', DB::table('export_jobs')->where('id', $redactedId)->value('public_id')))->assertOk();
    }

    public function test_legacy_export_without_field_permission_metadata_fails_closed_after_revocation(): void
    {
        [$id] = $this->export();
        $job = DB::table('export_jobs')->where('id', $id)->first();
        $filters = json_decode($job->filters, true);
        unset($filters['_includes_finalizations']);
        DB::table('export_jobs')->where('id', $id)->update(['filters' => json_encode($filters)]);
        DB::table('role_permissions')->where('role_id', $this->role)
            ->where('permission_id', DB::table('permissions')->where('code', 'finalizations.view')->value('id'))->delete();
        $this->get(route('exports.download', $job->public_id))->assertForbidden();
    }

    public function test_failed_audit_rolls_back_export_metadata_and_removes_the_file(): void
    {
        $job = DB::table('export_jobs')->insertGetId(['public_id' => (string) Str::uuid(), 'requested_by' => $this->actor->id, 'assignment_id' => $this->assignment, 'resource_kind' => 'reports', 'filters' => '{}', 'status' => 'pending', 'request_id' => (string) Str::uuid()]);
        $audit = new class extends AuditService
        {
            public function record(string $action, string $resourceType, int|string|null $resourceId, array $changes = [], ?string $reason = null, string $result = 'succeeded'): void
            {
                throw new \RuntimeException('Audit unavailable');
            }
        };
        try {
            (new BuildReportExport($job))->handle(app(AccessService::class), $audit);
            $this->fail('Export should fail when its completion audit cannot be written.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Audit unavailable', $exception->getMessage());
        }
        $this->assertDatabaseHas('export_jobs', ['id' => $job, 'status' => 'failed', 'result_asset_id' => null]);
        $this->assertDatabaseCount('file_assets', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('exports'));
    }

    private function finalizeFixture(Finding $finding): void
    {
        $recommendation = DB::table('recommendations')->insertGetId(['finding_id' => $finding->id, 'sequence' => 1, 'content' => 'Recover funds', 'kind' => 'financial', 'effective_baseline_amount' => '1234.56']);
        $submission = DB::table('evidence_submissions')->insertGetId(['finding_id' => $finding->id, 'revision_no' => 1, 'finding_content_version' => 1, 'submitted_at' => now()]);
        $review = DB::table('review_batches')->insertGetId(['finding_id' => $finding->id, 'submission_id' => $submission, 'finding_content_version' => 1, 'revision_no' => 1, 'reviewed_at' => now()]);
        $reviewItem = DB::table('review_items')->insertGetId(['review_batch_id' => $review, 'recommendation_id' => $recommendation, 'recommendation_version' => 1, 'recommended_status' => 'BSS', 'review_description' => 'Reviewed']);
        $finalization = DB::table('finalization_batches')->insertGetId(['finding_id' => $finding->id, 'review_batch_id' => $review, 'finding_content_version' => 1, 'revision_no' => 1, 'finalized_at' => now(), 'assignment_snapshot' => '{}', 'request_id' => (string) Str::uuid()]);
        DB::table('finalization_items')->insert(['finalization_batch_id' => $finalization, 'review_item_id' => $reviewItem, 'recommendation_id' => $recommendation, 'recommendation_version' => 1, 'final_status' => 'BSS', 'recognized_amount' => '802.45', 'amount_source' => 'manual', 'verification_description' => 'Verified']);
        DB::table('recommendations')->where('id', $recommendation)->update(['current_finalization_id' => $finalization, 'business_status' => 'BSS']);
    }

    /** @return array{int, string, int} */
    private function export(): array
    {
        $id = DB::table('export_jobs')->insertGetId(['public_id' => (string) Str::uuid(), 'requested_by' => $this->actor->id, 'assignment_id' => $this->assignment, 'resource_kind' => 'reports', 'filters' => '{}', 'status' => 'pending', 'request_id' => (string) Str::uuid()]);
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            (new BuildReportExport($id))->handle(app(AccessService::class), app(AuditService::class));
            $reads = count(array_filter(DB::getQueryLog(), fn ($query) => str_starts_with(strtolower(ltrim($query['query'])), 'select')));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $job = DB::table('export_jobs')->where('id', $id)->first();
        $asset = DB::table('file_assets')->where('id', $job->result_asset_id)->first();
        $this->assertSame('completed', $job->status);
        $csv = Storage::disk('local')->get($asset->storage_key);
        $this->assertSame(strlen($csv), (int) $asset->size_bytes);
        $this->assertSame(hash('sha256', $csv), $asset->checksum);

        return [$id, $csv, $reads];
    }
}
