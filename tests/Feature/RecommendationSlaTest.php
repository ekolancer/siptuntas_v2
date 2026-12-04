<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\User;
use App\Services\RecommendationAgeSla;
use App\Services\RecommendationPicSla;
use App\Services\ReportSla;
use App\Services\SettingsService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class RecommendationSlaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_pic_sla_starts_on_creation_pauses_on_submission_and_resumes_without_double_counting_date(): void
    {
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        $recommendation = $finding->recommendations()->firstOrFail();
        $recommendation->update(['created_at' => '2026-11-01 10:00:00']);
        $submission = DB::table('evidence_submissions')->insertGetId(['finding_id' => $finding->id, 'revision_no' => 1,
            'finding_content_version' => 1, 'status' => 'submitted', 'submitted_at' => '2026-11-03 15:00:00',
            'created_at' => '2026-11-03 15:00:00', 'updated_at' => '2026-11-03 15:00:00']);
        DB::table('submission_items')->insert(['submission_id' => $submission, 'recommendation_id' => $recommendation->id,
            'recommendation_version' => 1, 'followup_description' => 'Evidence']);
        DB::table('finding_returns')->insert(['finding_id' => $finding->id, 'submission_id' => $submission,
            'review_id' => DB::table('review_batches')->insertGetId(['finding_id' => $finding->id, 'submission_id' => $submission,
                'revision_no' => 1, 'finding_content_version' => 1, 'reviewed_at' => '2026-11-03 15:30:00', 'created_at' => '2026-11-03 15:30:00', 'updated_at' => '2026-11-03 15:30:00']),
            'destination' => 'pic', 'reason' => 'Revision needed', 'recommendation_ids' => json_encode([$recommendation->id]),
            'created_at' => '2026-11-03 16:00:00']);

        $result = app(RecommendationPicSla::class)->evaluate($recommendation, CarbonImmutable::parse('2026-11-04', 'Asia/Jakarta'));
        $this->assertSame(4, $result['days']);
        $this->assertTrue($result['running']);
    }

    public function test_pic_sla_is_paused_after_submission_and_status_uses_dynamic_ranges(): void
    {
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        $recommendation = $finding->recommendations()->firstOrFail();
        $recommendation->update(['created_at' => '2026-11-01 10:00:00']);
        $submission = DB::table('evidence_submissions')->insertGetId(['finding_id' => $finding->id, 'revision_no' => 1,
            'finding_content_version' => 1, 'status' => 'submitted', 'submitted_at' => '2026-11-03 15:00:00',
            'created_at' => '2026-11-03 15:00:00', 'updated_at' => '2026-11-03 15:00:00']);
        DB::table('submission_items')->insert(['submission_id' => $submission, 'recommendation_id' => $recommendation->id,
            'recommendation_version' => 1, 'followup_description' => 'Evidence']);

        $result = app(RecommendationPicSla::class)->evaluate($recommendation, CarbonImmutable::parse('2026-11-10', 'Asia/Jakarta'));
        $this->assertSame(3, $result['days']);
        $this->assertTrue($result['paused']);
        $this->assertSame('critical', RecommendationAgeSla::classify(51, RecommendationAgeSla::DEFAULTS)['key']);
        $this->assertSame('overdue', RecommendationAgeSla::classify(61, RecommendationAgeSla::DEFAULTS)['key']);
    }

    public function test_batch_sla_matches_single_recommendation_calculation(): void
    {
        $recommendation = $this->report()->findings()->firstOrFail()->recommendations()->firstOrFail();
        $rows = [(object) ['recommendation_id' => $recommendation->id]];
        $today = CarbonImmutable::parse('2026-11-10', 'Asia/Jakarta');

        $this->assertSame(app(RecommendationPicSla::class)->evaluate($recommendation, $today), app(RecommendationPicSla::class)->evaluateMany($rows, $today)[$recommendation->id]);
    }

    public function test_report_sla_counts_open_days_and_excludes_closed_period(): void
    {
        $report = $this->report();
        DB::table('audit_reports')->where('id', $report->id)->update(['created_at' => '2026-11-01 09:00:00', 'lifecycle_status' => 'closed']);
        DB::table('report_lifecycle_events')->insert([
            ['audit_report_id' => $report->id, 'action' => 'closed', 'from_status' => 'open', 'to_status' => 'closed', 'reason' => 'done', 'report_version' => 1, 'request_id' => '11111111-1111-4111-8111-111111111111', 'created_at' => '2026-11-03 10:00:00'],
            ['audit_report_id' => $report->id, 'action' => 'reopened', 'from_status' => 'closed', 'to_status' => 'open', 'reason' => 'reopened', 'report_version' => 2, 'request_id' => '22222222-2222-4222-8222-222222222222', 'created_at' => '2026-11-06 10:00:00'],
            ['audit_report_id' => $report->id, 'action' => 'closed', 'from_status' => 'open', 'to_status' => 'closed', 'reason' => 'done again', 'report_version' => 3, 'request_id' => '33333333-3333-4333-8333-333333333333', 'created_at' => '2026-11-08 10:00:00'],
        ]);

        $this->assertSame(6, app(ReportSla::class)->days($report->fresh(), CarbonImmutable::parse('2026-11-10', 'Asia/Jakarta')));
    }

    public function test_sla_threshold_notifications_are_sent_once_to_scoped_pic(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-15 09:00:00', 'Asia/Jakarta'));
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        $recommendation = $finding->recommendations()->firstOrFail();
        $recommendation->update(['created_at' => '2026-10-16 09:00:00']);
        $user = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'sla_pic', 'name' => 'SLA PIC', 'is_active' => true, 'lock_version' => 0]);
        foreach (['findings.view', 'evidence.view', 'evidence.submit', 'dashboards.view'] as $code) {
            $permission = DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $user->id, 'role_id' => $role, 'scope_type' => 'audited_eselon2', 'scope_unit_id' => $finding->audited_unit_id, 'valid_from' => now(), 'reason' => 'SLA test']);

        Artisan::call('sip-tuntas:sla-notifications');
        Artisan::call('sip-tuntas:sla-notifications');

        $this->assertDatabaseCount('notifications', 1);
        $notification = DB::table('notifications')->where('notifiable_id', $user->id)->first();
        $this->assertStringContainsString('Segera', json_decode($notification->data, true)['title']);
        $this->assertSame(route('findings.show', $finding, false), json_decode($notification->data, true)['url']);
    }

    public function test_finding_detail_exposes_pic_sla_for_each_recommendation(): void
    {
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        $user = User::factory()->create(['is_active' => true]);
        $role = DB::table('roles')->insertGetId(['code' => 'sla_detail', 'name' => 'SLA Detail', 'is_active' => true, 'lock_version' => 0]);
        foreach (['findings.view', 'evidence.view'] as $code) {
            $permission = DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $user->id, 'role_id' => $role, 'scope_type' => 'audited_eselon2', 'scope_unit_id' => $finding->audited_unit_id, 'valid_from' => now(), 'reason' => 'SLA detail']);

        $this->actingAs($user)->get('/temuan/'.$finding->id)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('finding.recommendations.0.sla.days', 1)
            ->where('finding.recommendations.0.sla.category', 'Normal')
            ->where('finding.recommendations.0.sla.paused', false));
    }

    public function test_sla_uses_the_wib_day_when_the_reference_instant_is_utc(): void
    {
        $report = $this->report();
        $recommendation = $report->findings()->firstOrFail()->recommendations()->firstOrFail();
        $recommendation->update(['created_at' => '2026-12-31 23:59:00']);
        $report->update(['created_at' => '2026-12-31 23:59:00']);
        $sla = app(RecommendationPicSla::class);
        $before = CarbonImmutable::parse('2026-12-31T16:59:59Z');
        $after = CarbonImmutable::parse('2026-12-31T17:00:00Z');
        $this->assertSame(1, $sla->evaluate($recommendation, $before)['days']);
        $this->assertSame(2, $sla->evaluate($recommendation, $after)['days']);
        $this->assertSame($sla->evaluate($recommendation, $after), $sla->evaluate($recommendation, $after->setTimezone('America/Los_Angeles')));
        $this->assertSame(1, app(ReportSla::class)->days($report, $before));
        $this->assertSame(2, app(ReportSla::class)->days($report, $after));
    }

    public function test_future_submissions_do_not_pause_an_earlier_sla_day(): void
    {
        $report = $this->report();
        $finding = $report->findings()->firstOrFail();
        $recommendation = $finding->recommendations()->firstOrFail();
        $recommendation->update(['created_at' => '2026-11-01 10:00:00']);
        $submission = DB::table('evidence_submissions')->insertGetId(['finding_id' => $finding->id, 'revision_no' => 1,
            'finding_content_version' => 1, 'status' => 'submitted', 'submitted_at' => '2026-11-03 00:00:00',
            'created_at' => '2026-11-03 00:00:00', 'updated_at' => '2026-11-03 00:00:00']);
        DB::table('submission_items')->insert(['submission_id' => $submission, 'recommendation_id' => $recommendation->id,
            'recommendation_version' => 1, 'followup_description' => 'Future evidence']);
        $result = app(RecommendationPicSla::class)->evaluate($recommendation, CarbonImmutable::parse('2026-11-02', 'Asia/Jakarta'));
        $this->assertSame(2, $result['days']);
        $this->assertTrue($result['running']);
    }

    public function test_remaining_days_follow_configured_sla_instead_of_the_default_sixty_days(): void
    {
        $recommendation = $this->report()->findings()->firstOrFail()->recommendations()->firstOrFail();
        $recommendation->update(['created_at' => '2026-11-01 10:00:00']);
        app(SettingsService::class)->put('sla.recommendation_age', [
            'sla.normal_days' => 40, 'sla.urgent_days' => 70, 'sla.critical_days' => 90,
        ], null);
        $result = app(RecommendationPicSla::class)->evaluate($recommendation, CarbonImmutable::parse('2026-11-10', 'Asia/Jakarta'));
        $this->assertSame(10, $result['days']);
        $this->assertSame(80, $result['days_remaining']);
        $this->assertSame('normal', $result['category']['key']);
        $this->assertSame(0, $result['days_overdue']);
    }

    private function report(): AuditReport
    {
        $unit = DB::table('organizational_units')->insertGetId(['code' => 'SLA-UNIT', 'name' => 'SLA Unit', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $report = AuditReport::create(['source' => 'BPK', 'report_date' => '2026-11-01', 'audit_year' => 2026,
            'title' => 'SLA report', 'normalized_title' => 'sla report', 'lifecycle_status' => 'open']);
        $finding = $report->findings()->create(['title' => 'SLA finding', 'description' => 'Description', 'workflow_stage' => 'awaiting_evidence',
            'audited_unit_id' => $unit, 'handling_unit_id' => $unit]);
        $finding->recommendations()->create(['sequence' => 1, 'content' => 'SLA recommendation', 'kind' => 'nonfinancial', 'content_version' => 1]);

        return $report;
    }
}
