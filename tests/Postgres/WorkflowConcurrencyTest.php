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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowConcurrencyTest extends TestCase
{
    private ?string $schema = null;

    private array $originalConnection = [];

    private User $actor;

    private AuditReport $report;

    private Finding $finding;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires real PostgreSQL row locks.');
        }
        $this->originalConnection = config('database.connections.pgsql');
        $database = (string) DB::selectOne('select current_database() as name')->name;
        if (! str_ends_with($database, '_test')) {
            $this->markTestSkipped('Requires a dedicated database whose name ends in _test.');
        }
        // A disposable schema keeps fixtures and migrations away from existing test data.
        $this->schema = 'workflow_concurrency_'.bin2hex(random_bytes(8));
        DB::statement('CREATE SCHEMA "'.$this->schema.'"');
        $connection = array_merge($this->originalConnection, ['search_path' => $this->schema]);
        config(['database.connections.pgsql' => $connection, 'database.connections.workflow_blocker' => $connection]);
        DB::purge('pgsql');
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        DB::statement("SET lock_timeout = '150ms'");
        Storage::fake('local');
        $this->seed();
        $this->actor = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'concurrency-test', 'name' => 'Concurrency test', 'is_active' => true, 'lock_version' => 0]);
        foreach (DB::table('permissions')->pluck('id') as $permission) {
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Synthetic lock fixture']);
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'U', 'name' => 'Unit', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'I', 'name' => 'Inspectorate', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $this->actingAs($this->actor);
        $this->report = app(FindingWorkflow::class)->createReport($this->actor, [
            'source' => 'APIP', 'report_date' => '2026-11-01', 'title' => 'Concurrent fixture',
            'findings' => [['title' => 'Nonfinancial finding', 'audited_unit_id' => $unit, 'handling_unit_id' => $inspectorate,
                'recommendations' => [['content' => 'Complete procedure', 'kind' => 'nonfinancial']]]],
        ]);
        $this->finding = $this->report->findings()->firstOrFail();
    }

    protected function tearDown(): void
    {
        if ($this->schema !== null) {
            $blocker = DB::connection('workflow_blocker');
            while ($blocker->transactionLevel() > 0) {
                $blocker->rollBack();
            }
            DB::purge('workflow_blocker');
            DB::purge('pgsql');
            config(['database.connections.pgsql' => $this->originalConnection]);
            DB::statement('DROP SCHEMA "'.$this->schema.'" CASCADE');
        }
        parent::tearDown();
    }

    private function submit(): Finding
    {
        $finding = $this->finding->fresh();
        $rec = $finding->recommendations()->firstOrFail();

        return app(FindingWorkflow::class)->submitEvidence($this->actor, $finding, [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version,
            'items' => [['recommendation_id' => $rec->id, 'followup_description' => 'Evidence revised']],
        ], [['kind' => 'link', 'external_url' => 'https://example.org/evidence', 'description' => 'Synthetic evidence', 'recommendation_ids' => [$rec->id]]]);
    }

    private function review(): Finding
    {
        $finding = $this->finding->fresh();

        return app(FindingWorkflow::class)->review($this->actor, $finding, [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'submission_id' => $finding->current_submission_id,
            'items' => [['recommendation_id' => $finding->recommendations()->firstOrFail()->id, 'recommended_status' => 'SS', 'review_description' => 'Verified complete']],
        ]);
    }

    private function approve(): Finding
    {
        $finding = $this->finding->fresh();

        return app(FindingWorkflow::class)->finalize($this->actor, $finding, [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version,
            'submission_id' => $finding->current_submission_id, 'review_id' => $finding->current_review_id, 'action' => 'approve',
        ]);
    }

    private function assertBlockedUntilReportLockReleased(callable $operation): mixed
    {
        $beforeReport = $this->report->fresh()->toArray();
        $beforeFinding = $this->finding->fresh()->toArray();
        $blocker = DB::connection('workflow_blocker');
        $blocker->beginTransaction();
        $blocker->table('audit_reports')->where('id', $this->report->id)->lockForUpdate()->first();
        try {
            $operation();
            $this->fail('Operation unexpectedly bypassed another connection’s report lock.');
        } catch (QueryException $exception) {
            $this->assertSame('55P03', $exception->errorInfo[0], 'Expected PostgreSQL lock timeout, not an unrelated query failure.');
        } finally {
            $blocker->rollBack();
        }
        $this->assertSame($beforeReport, $this->report->fresh()->toArray());
        $this->assertSame($beforeFinding, $this->finding->fresh()->toArray());
        $this->assertSame(0, DB::transactionLevel());

        return $operation();
    }

    public function test_report_lock_serializes_approval_revision_statement_upload_and_close(): void
    {
        $this->submit();
        $this->review();
        $approved = $this->assertBlockedUntilReportLockReleased(fn () => $this->approve());
        $this->assertTrue(app(FindingWorkflow::class)->isComplete($approved));

        $revised = $this->assertBlockedUntilReportLockReleased(fn () => $this->submit());
        $this->assertNull($revised->current_finalization_id);
        $this->assertNull($revised->current_review_id);
        $this->review();
        $this->approve();

        $this->assertBlockedUntilReportLockReleased(function () {
            $report = $this->report->fresh();
            app(CompletionStatementService::class)->upload($this->actor, $report, $report->lock_version, UploadedFile::fake()->createWithContent('statement.pdf', '%PDF-1.4 synthetic statement'));
        });
        $this->assertDatabaseCount('completion_statements', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->assertNotNull(app(CompletionStatementService::class)->current($this->report->fresh()));

        $this->assertBlockedUntilReportLockReleased(function () {
            $report = $this->report->fresh();
            app(FindingWorkflow::class)->changeReport($this->actor, $report, ['lock_version' => $report->lock_version, 'reason' => 'All complete with current statement'], false);
        });
        $this->assertSame('closed', $this->report->fresh()->lifecycle_status);
        $this->assertDatabaseCount('report_lifecycle_events', 1);
    }
}
