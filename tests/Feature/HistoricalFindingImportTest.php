<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\HistoricalFindingWorkbook;
use App\Services\RecommendationPicSla;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class HistoricalFindingImportTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private int $unit;

    private int $inspectorate;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->unit = DB::table('organizational_units')->insertGetId(['code' => 'UNIT-X', 'name' => 'Unit Uji', 'organization_level' => 'eselon2', 'classification' => 'general', 'is_active' => true]);
        $this->inspectorate = DB::table('organizational_units')->insertGetId(['code' => 'INS-X', 'name' => 'Inspektorat Uji', 'organization_level' => 'eselon2', 'classification' => 'inspectorate', 'is_active' => true]);
        $this->actor = User::factory()->create(['is_active' => true])->fresh();
        $role = DB::table('roles')->insertGetId(['code' => 'historical', 'name' => 'Petugas impor', 'is_active' => true, 'lock_version' => 0]);
        foreach (['reports.view', 'findings.view', 'reports.historical_import', 'finalizations.view', 'dashboards.view'] as $code) {
            DB::table('permissions')->insertOrIgnore(['code' => $code, 'module' => 'reports', 'description' => $code, 'resource_kind' => 'reports']);
            DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => DB::table('permissions')->where('code', $code)->value('id')]);
        }
        DB::table('user_access_assignments')->insert(['user_id' => $this->actor->id, 'role_id' => $role, 'scope_type' => 'global', 'valid_from' => now(), 'reason' => 'Test']);
        $this->actingAs($this->actor);
    }

    private function workbook(array $statuses = ['SS', 'BSS', 'BTL'], bool $grouped = false, string $statusHeader = 'Status per cutoff *', string $reportTitle = 'Laporan Uji', ?string $findingTitle = null): string
    {
        $path = storage_path('framework/testing/historic-'.Str::uuid().'.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Laporan');
        $writer->addRow(Row::fromValues(['SIP-TUNTAS | Laporan']));
        $writer->addRow(Row::fromValues(['ID laporan sumber *', 'Sumber audit *', 'Nomor laporan', 'Tanggal laporan *', 'Tahun audit *', 'Judul laporan *', 'Penerbit', 'Tautan LHP', 'Tautan penugasan', 'Status laporan asal *', 'Catatan']));
        $statusLaporan = count(array_diff($statuses, ['SS'])) ? 'Terbuka' : 'Ditutup';
        $writer->addRow(Row::fromValues(['R-001', 'BPK', 'LHP-001', '2021-06-10', 2020, $reportTitle, 'BPK', '', '', $statusLaporan, '']));
        $writer->addNewSheetAndMakeItCurrent()->setName('Temuan dan Saran');
        $writer->addRow(Row::fromValues(['ID laporan sumber *', 'ID temuan asal *', 'ID saran sumber *', 'Kode unit diperiksa *', 'Kode inspektorat *', 'Judul temuan *', 'Uraian temuan', 'Isi saran *', 'Jenis saran *', 'Nilai acuan (Rp)', $statusHeader, 'Nilai tindak lanjut (Rp)', 'Tautan bukti', 'Catatan']));
        foreach ($statuses as $index => $status) {
            $writer->addRow(Row::fromValues(['R-001', 'F-00'.($grouped ? 1 : $index + 1), 'S-00'.($index + 1), 'UNIT-X', 'INS-X', $findingTitle ?? 'Temuan '.($grouped ? 1 : $index + 1), 'Uraian', 'Saran '.($index + 1), 'Keuangan', '1000000', $status, $status === 'SS' ? '1000000' : ($status === 'BSS' ? '250000' : '0'), '', '']));
        }
        $writer->close();

        return $path;
    }

    public function test_import_preserves_512_character_report_and_finding_titles_without_evidence(): void
    {
        $title = str_repeat('é', 512);
        $path = $this->workbook(['SS'], reportTitle: $title, findingTitle: $title);
        try {
            $preview = app(HistoricalFindingWorkbook::class)->preview($path, '2026-11-16');
            $this->assertSame([], $preview['issues']);
            $this->postJson('/laporan/impor-historis', [
                'file' => new UploadedFile($path, 'history.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
                'cutoff_date' => '2026-11-16', 'digest' => $preview['digest'], 'confirm' => true,
            ])->assertOk();
            $this->assertDatabaseHas('audit_reports', ['title' => $title]);
            $this->assertDatabaseHas('findings', ['title' => $title]);
            $this->assertDatabaseHas('historical_import_recommendations', ['source_status' => 'SS', 'evidence_link' => null]);
        } finally {
            unlink($path);
        }
    }

    public function test_preview_rejects_report_and_finding_titles_over_512_characters(): void
    {
        $path = $this->workbook(['SS'], reportTitle: str_repeat('é', 513), findingTitle: str_repeat('é', 513));
        try {
            $preview = app(HistoricalFindingWorkbook::class)->preview($path, '2026-11-16');
            $this->assertSame([
                ['sheet' => 'Temuan dan Saran', 'row' => 2, 'column' => 'Judul temuan', 'message' => 'Maksimal 512 karakter.'],
                ['sheet' => 'Laporan', 'row' => 3, 'column' => 'Judul laporan', 'message' => 'Maksimal 512 karakter.'],
            ], $preview['issues']);
        } finally {
            unlink($path);
        }
    }

    public function test_date_reference_header_preserves_legacy_import_status_mapping(): void
    {
        $path = $this->workbook(statusHeader: 'Status per tanggal acuan data *');
        try {
            $preview = app(HistoricalFindingWorkbook::class)->preview($path, '2026-11-16');
            $this->assertSame([], $preview['issues']);
            $this->assertSame(['SS', 'BSS', 'BTL'], array_values(array_column($preview['recommendations'], 'Status per cutoff')));
        } finally {
            unlink($path);
        }
    }

    public function test_multiple_source_recommendations_share_one_finding_without_merging_status_or_evidence(): void
    {
        $path = $this->workbook(['SS', 'BSS', 'BTL'], true);
        try {
            $preview = app(HistoricalFindingWorkbook::class)->preview($path, '2026-11-16');
            $this->assertSame([], $preview['issues']);
            $this->assertSame(1, $preview['summary']['findings']);
            $this->postJson('/laporan/impor-historis', [
                'file' => new UploadedFile($path, 'history.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
                'cutoff_date' => '2026-11-16', 'digest' => $preview['digest'], 'confirm' => true,
            ])->assertOk()->assertJsonPath('findings', 1)->assertJsonPath('recommendations', 3);
            $this->assertDatabaseCount('findings', 1);
            $this->assertDatabaseCount('finding_versions', 1);
            $this->assertSame(['SS', 'BSS', 'BTL'], DB::table('recommendations')->orderBy('sequence')->pluck('business_status')->all());
            $this->assertSame(0, bccomp('3000000.00', (string) DB::table('findings')->value('effective_baseline_amount'), 2));
            $this->assertSame(1, DB::table('historical_import_recommendations')->distinct()->count('finding_id'));
        } finally {
            unlink($path);
        }
    }

    public function test_preview_rejects_more_than_200_recommendations_in_one_finding(): void
    {
        $path = $this->workbook(array_fill(0, 201, 'BTL'), true);
        try {
            $preview = app(HistoricalFindingWorkbook::class)->preview($path, '2026-11-16');
            $this->assertContains('Maksimal 200 saran aktif per temuan.', array_column($preview['issues'], 'message'));
        } finally {
            unlink($path);
        }
    }

    public function test_preview_accepts_template_header_markers_and_reports_row_level_status_errors(): void
    {
        $path = $this->workbook();
        $result = app(HistoricalFindingWorkbook::class)->preview($path, '2026-11-16');
        $this->assertSame(3, $result['summary']['recommendations']);
        $this->assertSame([], $result['issues']);
        $this->assertSame(0, DB::table('audit_reports')->count());
        unlink($path);
    }

    public function test_import_creates_historical_statuses_and_repeat_is_blocked(): void
    {
        $path = $this->workbook();
        $file = new UploadedFile($path, 'history.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $preview = $this->postJson('/laporan/impor-historis/pratinjau', ['file' => $file, 'cutoff_date' => '2026-11-16'])->assertOk()->json();
        $this->postJson('/laporan/impor-historis', ['file' => new UploadedFile($path, 'history.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true), 'cutoff_date' => '2026-11-16', 'digest' => $preview['digest'], 'confirm' => 1])->assertOk()->assertJsonPath('findings', 3);
        $this->assertSame(['SS', 'BSS', 'BTL'], DB::table('findings')->orderBy('id')->pluck('business_status')->all());
        $this->assertSame('open', DB::table('audit_reports')->value('lifecycle_status'));
        $report = DB::table('audit_reports')->value('public_id');
        $this->get('/laporan/'.$report)->assertInertia(fn ($page) => $page
            ->where('financialSummary.recognized', '1000000.00')
            ->where('financialSummary.remaining', '0.00')
            ->where('financialSummary.unfinalized', 2)
            ->where('all_complete', false));
        $this->get('/dasbor')->assertInertia(fn ($page) => $page
            ->where('analytics.totals.statuses.SS.count', 1)
            ->where('analytics.totals.statuses.BSS.count', 1)
            ->where('analytics.totals.statuses.BTL.count', 1)
            ->where('analytics.totals.statuses.BSS.amount', '1000000.00')
            ->where('globalAnalytics.queues.awaiting_evidence', 2)
            ->where('globalAnalytics.ageBuckets.0.value', 0)
            ->where('globalAnalytics.ageBuckets.3.value', 2));
        $recommendations = DB::table('historical_import_recommendations')->get();
        $sla = app(RecommendationPicSla::class)->evaluateMany($recommendations->map(fn ($row) => (object) ['recommendation_id' => $row->recommendation_id])->all(), now()->parse('2026-11-18')->toImmutable());
        $ss = $recommendations->firstWhere('source_status', 'SS');
        $bss = $recommendations->firstWhere('source_status', 'BSS');
        $this->assertTrue($sla[$ss->recommendation_id]['finished']);
        $this->assertSame(0, $sla[$ss->recommendation_id]['days']);
        $this->assertSame(2, $sla[$bss->recommendation_id]['days']);
        $atCutoff = app(RecommendationPicSla::class)->evaluateMany([(object) ['recommendation_id' => $bss->recommendation_id]], now()->parse('2026-11-16')->toImmutable());
        $this->assertSame(1, $atCutoff[$bss->recommendation_id]['days']);
        $this->postJson('/laporan/impor-historis/pratinjau', ['file' => new UploadedFile($path, 'history.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true), 'cutoff_date' => '2026-11-16'])->assertOk()->assertJsonPath('importable', false)->assertJsonPath('issues.0.column', 'Berkas');
        unlink($path);
    }

    public function test_report_closes_when_all_source_recommendations_are_ss(): void
    {
        $path = $this->workbook(['SS']);
        $file = new UploadedFile($path, 'closed.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $preview = $this->postJson('/laporan/impor-historis/pratinjau', ['file' => $file, 'cutoff_date' => '2026-11-16'])->assertOk()->json();
        $this->postJson('/laporan/impor-historis', ['file' => new UploadedFile($path, 'closed.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true), 'cutoff_date' => '2026-11-16', 'digest' => $preview['digest'], 'confirm' => 1])->assertOk();
        $this->assertSame('closed', DB::table('audit_reports')->value('lifecycle_status'));
        $this->assertDatabaseHas('report_lifecycle_events', ['to_status' => 'closed']);
        unlink($path);
    }

    public function test_cutoff_status_and_sla_are_independent_of_reference_timezone(): void
    {
        $path = $this->workbook();
        try {
            $preview = app(HistoricalFindingWorkbook::class)->preview($path, '2026-11-16');
            $this->postJson('/laporan/impor-historis', [
                'file' => new UploadedFile($path, 'history.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
                'cutoff_date' => '2026-11-16', 'digest' => $preview['digest'], 'confirm' => true,
            ])->assertOk();
        } finally {
            unlink($path);
        }
        $recommendations = DB::table('recommendations')->orderBy('id')->get();
        $sla = app(RecommendationPicSla::class);
        $at = CarbonImmutable::parse('2026-11-16T17:00:00Z');
        foreach ($recommendations as $recommendation) {
            $result = $sla->evaluate($recommendation->id, $at);
            $this->assertSame($result, $sla->evaluate($recommendation->id, $at->setTimezone('America/Los_Angeles')));
            $this->assertSame(0, $result['days_remaining']);
            if ($recommendation->business_status === 'SS') {
                $this->assertTrue($result['finished']);
                $this->assertSame('2026-11-16', $result['finished_at']);
                $this->assertSame(0, $result['days_overdue']);
            } else {
                $this->assertFalse($result['finished']);
                $this->assertSame('overdue', $result['category']['key']);
                $this->assertSame(1, $result['days_overdue']);
            }
        }
    }

    public function test_historical_details_apply_evidence_and_finalization_permissions(): void
    {
        $path = $this->workbook(['SS']);
        try {
            $preview = app(HistoricalFindingWorkbook::class)->preview($path, '2026-11-16');
            $this->postJson('/laporan/impor-historis', ['file' => new UploadedFile($path, 'history.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true), 'cutoff_date' => '2026-11-16', 'digest' => $preview['digest'], 'confirm' => 1])->assertOk();
        } finally {
            unlink($path);
        }
        $record = DB::table('historical_import_recommendations')->first();
        DB::table('historical_import_recommendations')->where('id', $record->id)->update(['evidence_link' => 'https://example.test/private-evidence']);
        $role = DB::table('user_access_assignments')->where('user_id', $this->actor->id)->value('role_id');
        $url = '/temuan/'.DB::table('findings')->value('public_id');
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page
            ->where('historicalImport.followup_amount', fn ($amount) => bccomp((string) $amount, '1000000.00', 2) === 0)
            ->where('historicalImport.evidence_link', null));
        DB::table('permissions')->insert(['code' => 'evidence.view', 'module' => 'evidence', 'description' => 'Read evidence', 'resource_kind' => 'finding']);
        $permission = DB::table('permissions')->where('code', 'evidence.view')->value('id');
        DB::table('role_permissions')->insert(['role_id' => $role, 'permission_id' => $permission]);
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page
            ->where('historicalImport.evidence_link', 'https://example.test/private-evidence'));
        DB::table('role_permissions')->where('role_id', $role)->whereIn('permission_id', DB::table('permissions')->whereIn('code', ['evidence.view', 'finalizations.view'])->select('id'))->delete();
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page
            ->where('financialSummary', null)
            ->where('historicalImport.followup_amount', null)
            ->where('historicalImport.evidence_link', null)
            ->where('historicalImport.recommendations.'.$record->recommendation_id.'.followup_amount', null)
            ->where('historicalImport.recommendations.'.$record->recommendation_id.'.evidence_link', null)
            ->where('finding.recommendations.0.historical_followup_amount', null));
    }

    public function test_historical_import_requires_its_own_permission(): void
    {
        DB::table('role_permissions')->where('role_id', DB::table('user_access_assignments')->where('user_id', $this->actor->id)->value('role_id'))->where('permission_id', DB::table('permissions')->where('code', 'reports.historical_import')->value('id'))->delete();
        $path = $this->workbook();
        $this->postJson('/laporan/impor-historis/pratinjau', ['file' => new UploadedFile($path, 'history.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true), 'cutoff_date' => '2026-11-16'])->assertForbidden();
        unlink($path);
    }
}
