<?php

namespace Tests\Feature;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\User;
use App\Services\RecommendationAgeSla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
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
        foreach (['settings.site.manage', 'dashboards.view', 'reports.export', 'reports.view', 'reports.create', 'reports.correct', 'reports.close', 'reports.reopen', 'findings.view', 'findings.create', 'findings.correct', 'findings.reassign', 'evidence.view', 'evidence.download', 'evidence.submit', 'evidence.review', 'reviews.view', 'finalizations.view', 'findings.finalize'] as $code) {
            $permission = DB::table('permissions')->insertGetId(['code' => $code, 'module' => explode('.', $code)[0], 'description' => $code, 'resource_kind' => 'finding']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Synthetic test fixture']);
        $this->actingAs($this->actor);
    }

    private function createReport(int $count = 1, bool $financial = true): AuditReport
    {
        $title = 'Report '.uniqid();
        $this->post('/laporan', [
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
        $this->post('/temuan/'.$finding->id.'/bukti', [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version,
            'items' => [['recommendation_id' => $rec->id, 'claimed_amount' => $rec->kind === 'financial' ? '100000000' : null, 'followup_description' => 'Implementation evidence description']],
            'links' => [['url' => 'https://example.org/bukti', 'description' => 'Synthetic supporting evidence', 'recommendation_ids' => [$rec->id]]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        return $finding->fresh();
    }

    private function review(Finding $finding, string $amount = '100000000'): Finding
    {
        $rec = $finding->recommendations()->firstOrFail();
        $this->post('/temuan/'.$finding->id.'/review', [
            'lock_version' => $finding->lock_version, 'content_version' => $finding->content_version, 'submission_id' => $finding->current_submission_id,
            'items' => [['recommendation_id' => $rec->id, 'recommended_status' => 'SS', 'reviewed_amount' => $rec->kind === 'financial' ? $amount : null, 'review_description' => 'Substance and evidence examined']],
        ])->assertRedirect()->assertSessionHasNoErrors();

        return $finding->fresh();
    }

    private function finalize(Finding $finding): Finding
    {
        $this->post('/temuan/'.$finding->id.'/finalize', $this->decision($finding) + ['action' => 'approve', 'reason' => '', 'recommendation_ids' => []])->assertRedirect()->assertSessionHasNoErrors();

        return $finding->fresh();
    }

    private function decision(Finding $f): array
    {
        return ['lock_version' => $f->lock_version, 'content_version' => $f->content_version, 'submission_id' => $f->current_submission_id, 'review_id' => $f->current_review_id];
    }

    public function test_recap_counts_current_status_and_baseline_not_recognized_amount(): void
    {
        $ss = $this->finalize($this->review($this->submit($this->createReport()->findings()->firstOrFail())));
        $btl = $this->createReport()->findings()->firstOrFail();
        $nonfinancial = $this->createReport(1, false)->findings()->firstOrFail();
        DB::table('audit_reports')->whereIn('id', [$ss->audit_report_id, $btl->audit_report_id])->update(['audit_year' => 2025]);
        $bss = $this->submit($this->createReport()->findings()->firstOrFail());
        $rec = $bss->recommendations()->firstOrFail();
        $this->post('/temuan/'.$bss->id.'/review', [
            'lock_version' => $bss->lock_version, 'content_version' => $bss->content_version, 'submission_id' => $bss->current_submission_id,
            'items' => [['recommendation_id' => $rec->id, 'recommended_status' => 'BSS', 'reviewed_amount' => '75000000', 'review_description' => 'Sebagian sesuai', 'improvement_guidance' => 'Lengkapi bukti']],
        ])->assertSessionHasNoErrors();
        $bss = $bss->fresh();
        $this->post('/temuan/'.$bss->id.'/finalize', $this->decision($bss) + [
            'action' => 'return_pic', 'reason' => 'Lengkapi bukti', 'recommendation_ids' => [$rec->id],
        ])->assertSessionHasNoErrors();
        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('analytics.totals.findings', 4)->where('analytics.totals.recommendations', 4)
            ->where('analytics.totals.amount', '300000000.00')
            ->where('analytics.totals.statuses.SS', ['count' => 1, 'amount' => '100000000.00'])
            ->where('analytics.totals.statuses.BSS', ['count' => 1, 'amount' => '100000000.00'])
            ->where('analytics.totals.statuses.BTL', ['count' => 2, 'amount' => '100000000.00'])
            ->has('analytics.rows', 2));
        $this->get('/dasbor?year=2025&source=BPK')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('analytics.totals.recommendations', 2)->where('analytics.totals.amount', '200000000.00'));
        DB::table('findings')->where('id', $ss->id)->update(['current_finalization_id' => null]);
        $this->get('/dasbor')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('analytics.totals.statuses.SS.count', 1));
        $ss->recommendations()->update(['current_finalization_id' => null]);
        $this->get('/dasbor')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('analytics.totals.statuses.SS.count', 0)->where('analytics.totals.statuses.BTL.count', 3));
    }

    public function test_filters_and_options_never_expand_the_assignment_scope(): void
    {
        $report = $this->createReport();
        $other = $this->createReport();
        $parent = DB::table('organizational_units')->insertGetId([
            'code' => 'U-P', 'name' => 'Unit Induk', 'organization_level' => 'eselon1',
            'classification' => 'general', 'is_active' => true,
        ]);
        DB::table('organizational_units')->where('id', $this->unit)->update(['parent_id' => $parent]);
        DB::table('findings')->where('audit_report_id', $other->id)->update(['audited_unit_id' => $this->otherUnit]);
        DB::table('audit_reports')->where('id', $other->id)->update(['audit_year' => 2024, 'source' => 'APIP']);
        $this->get('/dasbor?unit='.$parent)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('analytics.totals.findings', 1)
            ->where('filterOptions.units', [['id' => $parent, 'name' => 'Unit Induk']]));
        DB::table('user_access_assignments')->where('user_id', $this->actor->id)
            ->update(['scope_type' => 'audited_eselon2', 'scope_unit_id' => $this->unit]);
        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('analytics.totals.findings', 1)->has('filterOptions.units', 1)
            ->where('filterOptions.units.0.id', $this->unit)->where('filterOptions.sources', ['BPK'])
            ->where('filterOptions.years', []));
        $this->get('/dasbor?unit='.$this->otherUnit)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('analytics.totals.findings', 0)->where('analytics.totals.amount', '0.00'));
        DB::table('findings')->where('audit_report_id', $report->id)->update(['archived_at' => now()]);
        $this->get('/dasbor')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('analytics.totals.recommendations', 0)->has('filterOptions.units', 0));
    }

    public function test_eselon2_queue_groups_pending_validation_and_preserves_stage(): void
    {
        $finding = $this->createReport()->findings()->firstOrFail();
        $recommendation = $finding->recommendations()->firstOrFail();
        DB::table('recommendations')->where('id', $recommendation->id)->update(['workflow_stage' => 'awaiting_validation']);
        DB::table('user_access_assignments')->where('user_id', $this->actor->id)
            ->update(['scope_type' => 'audited_eselon2', 'scope_unit_id' => $this->unit]);

        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('picAnalytics.unit', 'Unit A')
            ->where('picAnalytics.queues.awaiting_verification', 1)
            ->has('picAnalytics.items', 1)
            ->where('picAnalytics.items.0.recommendation_id', $recommendation->id)
            ->where('picAnalytics.items.0.stage', 'awaiting_validation')
            ->where('picAnalytics.items.0.group', 'awaiting_verification'));
    }

    public function test_global_and_eselon1_receive_unit_analytics(): void
    {
        $child = DB::table('organizational_units')->insertGetId(['code' => 'U-C', 'name' => 'Unit Child', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $parent = DB::table('organizational_units')->insertGetId(['code' => 'E1-A', 'name' => 'Eselon Satu', 'organization_level' => 'eselon1', 'classification' => 'general', 'is_active' => true]);
        DB::table('organizational_units')->where('id', $this->unit)->update(['parent_id' => $parent]);
        DB::table('organizational_units')->where('id', $child)->update(['parent_id' => $parent]);
        $this->finalize($this->review($this->submit($this->createReport()->findings()->firstOrFail())));
        $open = $this->createReport()->findings()->firstOrFail();
        DB::table('audit_reports')->where('id', $open->audit_report_id)->update(['report_date' => now()->subDays(120)->toDateString()]);
        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('globalAnalytics.units.0.unit', 'Eselon Satu')
            ->where('globalAnalytics.units.0.recommendations', 2)
            ->missing('globalAnalytics.recognizedAmount')
            ->where('globalAnalytics.ageBuckets.0.name', 'Normal')
            ->where('globalAnalytics.ageBuckets.0.value', 1)
            ->where('globalAnalytics.ageBuckets.3.value', 0));

        DB::table('user_access_assignments')->where('user_id', $this->actor->id)
            ->update(['scope_type' => 'audited_eselon1', 'scope_unit_id' => $parent]);
        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('scope', 'audited_eselon1')
            ->where('eselon1Unit.id', $parent)
            ->where('eselon1Unit.name', 'Eselon Satu')
            ->has('unitAnalytics', 1)
            ->missing('recognizedAmount')
            ->where('unitAnalytics.0.unit', 'Unit A'));
    }

    public function test_saved_sla_reclassifies_open_suggestions_at_inclusive_day_boundaries(): void
    {
        foreach ([1, 30, 31, 50, 51, 60, 61] as $age) {
            $finding = $this->createReport()->findings()->firstOrFail();
            $finding->recommendations()->update(['created_at' => now()->subDays($age - 1)]);
        }

        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('globalAnalytics.ageBuckets.0.value', 2)
            ->where('globalAnalytics.ageBuckets.1.value', 2)
            ->where('globalAnalytics.ageBuckets.2.value', 2)
            ->where('globalAnalytics.ageBuckets.3.value', 1));

        $settings = ['sla.normal_name' => 'Pantau', 'sla.normal_days' => 31] + RecommendationAgeSla::DEFAULTS;
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->putJson('/pengaturan/aplikasi', ['settings' => array_replace($settings, ['sla.urgent_days' => 31])])
            ->assertUnprocessable()->assertJsonValidationErrors('sla');
        $this->put('/pengaturan/aplikasi', ['settings' => $settings])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('globalAnalytics.ageBuckets.0.name', 'Pantau')
            ->where('globalAnalytics.ageBuckets.0.range', '60 – 29 hari')
            ->where('globalAnalytics.ageBuckets.0.value', 3)
            ->where('globalAnalytics.ageBuckets.1.value', 1));
    }

    public function test_verifier_revision_queue_counts_returned_recommendations_until_reviewed_again(): void
    {
        $finding = $this->review($this->submit($this->createReport()->findings()->firstOrFail()));
        $recommendation = $finding->recommendations()->firstOrFail();
        $this->post('/temuan/'.$finding->id.'/kembalikan-verifikator', $this->decision($finding) + [
            'reason' => 'Periksa kembali penilaian', 'recommendation_ids' => [$recommendation->id],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('globalAnalytics.queues.verifier_revision', 1));

        $finding = $this->review($finding->fresh());
        $this->get('/dasbor')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('globalAnalytics.queues.verifier_revision', 0));
    }
}
