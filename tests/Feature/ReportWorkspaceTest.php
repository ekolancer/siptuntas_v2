<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FindingWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ReportWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private int $unit;

    private int $inspectorate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actor = User::factory()->create(['is_active' => true])->fresh();
        $this->unit = DB::table('organizational_units')->insertGetId(['code' => 'WORK-U', 'name' => 'Unit', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $this->inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'WORK-I', 'name' => 'Inspektorat', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'workspace', 'name' => 'Workspace', 'is_active' => true, 'lock_version' => 0]);
        foreach (['reports.view', 'reports.create', 'reports.export', 'findings.view', 'findings.create'] as $code) {
            $permission = DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Workspace test']);
        $this->actingAs($this->actor);
    }

    public function test_report_payload_preserves_calendar_dates_and_serializes_event_times_as_utc(): void
    {
        $report = app(FindingWorkflow::class)->createReport($this->actor, [
            'source' => 'APIP', 'report_date' => '2020-11-19', 'audit_year' => 2020, 'title' => 'Date contract',
            'findings' => [['title' => 'Temuan', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate,
                'recommendations' => [['content' => 'Saran', 'kind' => 'nonfinancial']]]],
        ]);
        DB::table('report_lifecycle_events')->insert([
            'audit_report_id' => $report->id, 'action' => 'reopened', 'from_status' => 'closed', 'to_status' => 'open',
            'reason' => 'Contract test', 'report_version' => 1, 'request_id' => (string) Str::uuid(), 'created_at' => '2026-11-16 23:59:59',
        ]);
        $this->get('/laporan/'.$report->public_id)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('report.report_date', '2020-11-19')
            ->where('report.audit_year', 2020)
            ->where('report.lifecycle_events.0.created_at', '2026-11-16T16:59:59.000000Z'));
    }

    public function test_report_and_finding_titles_accept_512_characters_and_reject_513(): void
    {
        $data = [
            'source' => 'APIP', 'report_date' => '2026-12-01', 'title' => str_repeat('L', 512),
            'findings' => [['title' => str_repeat('T', 512), 'audited_unit_id' => $this->unit,
                'handling_unit_id' => $this->inspectorate,
                'recommendations' => [['content' => 'Saran', 'kind' => 'nonfinancial']]]],
        ];
        $this->post('/laporan', $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('audit_reports', ['title' => $data['title'], 'normalized_title' => str_repeat('l', 512)]);
        $this->assertDatabaseHas('findings', ['title' => $data['findings'][0]['title']]);

        $data['title'] .= 'L';
        $data['findings'][0]['title'] .= 'T';
        $this->post('/laporan', $data)->assertSessionHasErrors(['title', 'findings.0.title']);
    }

    public function test_financial_summary_counts_all_non_ss_findings_once_including_nonfinancial_findings(): void
    {
        $role = DB::table('roles')->where('code', 'workspace')->value('id');
        $permission = DB::table('permissions')->insertGetId(['code' => 'finalizations.view', 'module' => 'finalizations', 'description' => 'View finalizations', 'resource_kind' => 'finding']);
        DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        $finding = ['title' => 'Temuan', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate,
            'recommendations' => [['content' => 'Saran', 'kind' => 'nonfinancial']]];
        $report = app(FindingWorkflow::class)->createReport($this->actor, [
            'source' => 'APIP', 'report_date' => '2026-11-22', 'title' => 'Follow-up counts', 'findings' => [$finding, $finding, $finding, $finding],
        ]);
        $ids = $report->findings()->pluck('id');
        DB::table('findings')->where('id', $ids[0])->update(['business_status' => 'BSS']);
        DB::table('findings')->where('id', $ids[1])->update(['business_status' => 'SS']);
        DB::table('findings')->where('id', $ids[2])->update(['business_status' => 'TDD']);
        $this->get('/laporan/'.$report->public_id)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('financialSummary.needs_followup', 3)->where('financialSummary.total_findings', 4));
    }

    public function test_finding_history_shows_the_account_name_and_handles_a_missing_actor(): void
    {
        $report = app(FindingWorkflow::class)->createReport($this->actor, [
            'source' => 'APIP', 'report_date' => '2026-11-02', 'title' => 'Timeline account name',
            'findings' => [['title' => 'Temuan', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate,
                'recommendations' => [['content' => 'Saran', 'kind' => 'nonfinancial']]]],
        ]);
        $finding = $report->findings()->firstOrFail();
        $this->get('/temuan/'.$finding->id)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('history.versions.0.actor_name', $this->actor->name));
        DB::table('finding_versions')->where('finding_id', $finding->id)->update(['recorded_by' => null]);
        $this->get('/temuan/'.$finding->id)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('history.versions.0.actor_name', null));
    }

    public function test_summary_counts_all_matching_pages_and_respects_access_scope(): void
    {
        for ($i = 0; $i < 22; $i++) {
            app(FindingWorkflow::class)->createReport($this->actor, [
                'source' => $i === 21 ? 'BPK' : 'APIP', 'report_date' => '2026-11-02', 'audit_year' => now()->year, 'title' => 'Laporan '.$i,
                'findings' => [['title' => 'Temuan', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate,
                    'recommendations' => [['content' => 'Saran pertama', 'kind' => 'nonfinancial']]],
                    ['title' => 'Temuan kedua', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate,
                        'recommendations' => [['content' => 'Saran kedua', 'kind' => 'nonfinancial']]]],
            ]);
        }
        DB::table('audit_reports')->where('title', 'Laporan 0')->update(['lifecycle_status' => 'closed']);
        $this->get('/laporan?source=APIP')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('reports.data', 20)
            ->where('reports.data.0.findings_count', 2)
            ->where('reports.data.0.recommendations_count', 2)
            ->where('summary', ['reports' => 21, 'findings' => 42, 'recommendations' => 42, 'open_reports' => 20]));
        $this->get('/laporan?q=Laporan%2021')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summary', ['reports' => 1, 'findings' => 2, 'recommendations' => 2, 'open_reports' => 1]));
        DB::table('user_access_assignments')->where('user_id', $this->actor->id)->update(['scope_type' => 'audited_eselon2', 'scope_unit_id' => $this->inspectorate]);
        $this->get('/laporan')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summary', ['reports' => 0, 'findings' => 0, 'recommendations' => 0, 'open_reports' => 0]));
    }

    public function test_report_year_filter_and_date_sort_apply_before_pagination(): void
    {
        $year = now()->year;
        foreach (['01-10', '03-20'] as $date) {
            app(FindingWorkflow::class)->createReport($this->actor, [
                'source' => 'APIP', 'audit_year' => $year, 'report_date' => $year.'-'.$date, 'title' => 'Audit '.$date,
                'findings' => [['title' => 'Temuan', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate,
                    'recommendations' => [['content' => 'Saran', 'kind' => 'nonfinancial']]]],
            ]);
        }
        app(FindingWorkflow::class)->createReport($this->actor, [
            'source' => 'APIP', 'audit_year' => $year - 1, 'report_date' => ($year - 1).'-12-01', 'title' => 'Audit tahun lalu',
            'findings' => [['title' => 'Temuan', 'audited_unit_id' => $this->unit, 'handling_unit_id' => $this->inspectorate,
                'recommendations' => [['content' => 'Saran', 'kind' => 'nonfinancial']]]],
        ]);
        $this->get('/laporan')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filters.year', '')->has('reports.data', 3)
            ->where('reports.data.0.title', 'Audit 03-20'));
        $this->get('/laporan?date_order=asc')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reports.data.0.title', 'Audit tahun lalu'));
        $this->get('/laporan?year='.$year)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filters.year', (string) $year)->has('reports.data', 2));
        $this->get('/laporan?year=')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('reports.data', 3)->where('summary.reports', 3));
        $this->get('/laporan?year='.($year - 1))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('reports.data', 1)->where('reports.data.0.title', 'Audit tahun lalu'));
    }

    public function test_background_export_returns_an_id_and_status_is_private_to_its_assignment(): void
    {
        Queue::fake();
        $response = $this->postJson('/ekspor', ['source' => 'APIP']);
        $response->assertAccepted();
        $id = $response->json('id');
        $publicId = $response->json('public_id');
        $this->assertTrue(Str::isUuid($publicId));
        $this->assertDatabaseHas('export_jobs', ['id' => $id, 'requested_by' => $this->actor->id, 'status' => 'pending']);
        $this->getJson('/ekspor/'.$id)->assertOk()->assertExactJson(['id' => $id, 'status' => 'pending']);
        DB::table('export_jobs')->where('id', $id)->update(['status' => 'completed']);
        $this->getJson('/ekspor/'.$publicId)->assertOk()->assertJsonPath('status', 'completed');
        $other = User::factory()->create();
        $assignment = DB::table('user_access_assignments')->insertGetId(['user_id' => $other->id, 'role_id' => DB::table('roles')->value('id'), 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Other assignment']);
        DB::table('export_jobs')->where('id', $id)->update(['assignment_id' => $assignment]);
        $this->getJson('/ekspor/'.$publicId)->assertForbidden();
        DB::table('export_jobs')->where('id', $id)->update(['requested_by' => $other->id]);
        $this->getJson('/ekspor/'.$publicId)->assertNotFound();
    }
}
