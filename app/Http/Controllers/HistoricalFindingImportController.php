<?php

namespace App\Http\Controllers;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\Recommendation;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Services\FindingWorkflow;
use App\Services\HistoricalFindingWorkbook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HistoricalFindingImportController extends Controller
{
    public function __construct(private AccessService $access, private AuditService $audit) {}

    public function preview(Request $request, HistoricalFindingWorkbook $workbook): JsonResponse
    {
        $this->access->authorize($request->user(), 'reports.historical_import');
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:40960'],
            'cutoff_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ], [
            'file.required' => 'Pilih berkas XLSX yang akan diperiksa.',
            'file.mimes' => 'Format berkas harus XLSX.',
            'file.max' => 'Ukuran berkas tidak boleh melebihi 40 MiB.',
            'cutoff_date.required' => 'Tanggal cutoff wajib diisi.',
            'cutoff_date.before_or_equal' => 'Tanggal cutoff tidak boleh melewati hari ini.',
        ]);
        $result = $workbook->preview($data['file']->getRealPath(), $data['cutoff_date']);
        $result['importable'] = $result['issues'] === [];

        return response()->json($result);
    }

    public function commit(Request $request, HistoricalFindingWorkbook $workbook): JsonResponse
    {
        $user = $request->user();
        $this->access->authorize($user, 'reports.historical_import');
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:40960'],
            'cutoff_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'digest' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'],
            'confirm' => ['required', 'accepted'],
        ]);
        $preview = $workbook->preview($data['file']->getRealPath(), $data['cutoff_date']);
        if (! hash_equals($preview['digest'], $data['digest'])) {
            throw ValidationException::withMessages(['file' => 'Isi berkas berubah sejak pratinjau. Jalankan pratinjau kembali.']);
        }
        if ($preview['issues']) {
            throw ValidationException::withMessages(['file' => 'Perbaiki seluruh masalah pada pratinjau sebelum mengimpor.']);
        }
        $assignment = $this->access->assignment($user);
        if (! $assignment || $assignment->scope_type !== 'global') {
            abort(403, 'Impor temuan historis hanya tersedia untuk petugas dengan cakupan global.');
        }

        $result = DB::transaction(function () use ($preview, $user) {
            if (DB::table('historical_import_batches')->where('digest', $preview['digest'])->where('cutoff_date', $preview['cutoff_date'])->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['file' => 'Berkas dan tanggal cutoff ini sudah diimpor.']);
            }
            $batchId = DB::table('historical_import_batches')->insertGetId([
                'digest' => $preview['digest'], 'cutoff_date' => $preview['cutoff_date'], 'imported_by' => $user->id,
                'report_count' => $preview['summary']['reports'], 'finding_count' => $preview['summary']['findings'],
                'recommendation_count' => $preview['summary']['recommendations'],
                'source_metadata' => json_encode(array_map(fn ($report) => ['source_report_id' => $report['ID laporan sumber'], 'note' => $report['Catatan']], $preview['reports']), JSON_THROW_ON_ERROR),
                'imported_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $reports = [];
            foreach ($preview['reports'] as $source) {
                $identity = ['source' => $source['Sumber audit'], 'report_date' => $source['Tanggal laporan'], 'normalized_title' => FindingWorkflow::normalizedTitle($source['Judul laporan'])];
                if (AuditReport::where($identity)->exists()) {
                    throw ValidationException::withMessages(['file' => "Laporan '{$source['ID laporan sumber']}' sudah ada dengan sumber, tanggal, dan judul yang sama."]);
                }
                $reports[$source['ID laporan sumber']] = AuditReport::create($identity + [
                    'title' => $source['Judul laporan'], 'report_number' => $source['Nomor laporan'] ?: null, 'issuer' => $source['Penerbit'] ?: null,
                    'audit_year' => (int) $source['Tahun audit'], 'report_link' => $source['Tautan LHP'] ?: null,
                    'assignment_link' => $source['Tautan penugasan'] ?: null, 'lifecycle_status' => $source['Status laporan asal'] === 'Ditutup' ? 'closed' : 'open',
                    'created_by' => $user->id,
                ]);
            }
            $findingRows = [];
            foreach ($preview['recommendations'] as $source) {
                $unitId = DB::table('organizational_units')->where('code', $source['Kode unit diperiksa'])->where('is_active', true)->value('id');
                $inspectorateId = DB::table('organizational_units')->where('code', $source['Kode inspektorat'])->where('is_active', true)->value('id');
                if (! $unitId || ! $inspectorateId) {
                    throw ValidationException::withMessages(['file' => 'Kode unit berubah atau tidak aktif. Jalankan pratinjau kembali.']);
                }
                $amount = in_array($source['Jenis saran'], ['Keuangan', 'financial'], true) ? FindingWorkflow::amount($source['Nilai acuan (Rp)']) : null;
                $report = $reports[$source['ID laporan sumber']];
                $finding = Finding::create([
                    'audit_report_id' => $report->id, 'audited_unit_id' => $unitId, 'handling_unit_id' => $inspectorateId,
                    'title' => $source['Judul temuan'], 'description' => $source['Uraian temuan'] ?: null, 'original_amount' => $amount,
                    'initial_btl_amount' => in_array($source['Status per cutoff'], ['BSS', 'BTL'], true) ? $amount : null,
                    'effective_baseline_amount' => $amount, 'content_version' => 1, 'business_status' => $source['Status per cutoff'],
                ]);
                $recommendation = Recommendation::create([
                    'finding_id' => $finding->id, 'sequence' => 1, 'content' => $source['Isi saran'],
                    'kind' => in_array($source['Jenis saran'], ['Keuangan', 'financial'], true) ? 'financial' : 'nonfinancial',
                    'original_baseline_amount' => $amount, 'effective_baseline_amount' => $amount, 'content_version' => 1,
                ]);
                DB::table('recommendation_versions')->insert([
                    'recommendation_id' => $recommendation->id, 'version' => 1, 'finding_content_version' => 1,
                    'content' => $recommendation->content, 'kind' => $recommendation->kind, 'baseline_amount' => $amount,
                    'reason' => 'Impor data historis pada cutoff '.$preview['cutoff_date'], 'recorded_by' => $user->id, 'created_at' => now(),
                ]);
                DB::table('finding_versions')->insert([
                    'finding_id' => $finding->id, 'version' => 1,
                    'snapshot' => json_encode($finding->fresh()->load('recommendations')->toArray(), JSON_THROW_ON_ERROR),
                    'reason' => 'Impor data historis pada cutoff '.$preview['cutoff_date'], 'recorded_by' => $user->id, 'created_at' => now(),
                ]);
                DB::table('historical_import_recommendations')->insert([
                    'batch_id' => $batchId, 'audit_report_id' => $report->id, 'finding_id' => $finding->id,
                    'recommendation_id' => $recommendation->id, 'source_report_id' => $source['ID laporan sumber'],
                    'source_namespace' => $report->source,
                    'source_finding_id' => $source['ID temuan asal'], 'source_recommendation_id' => $source['ID saran sumber'],
                    'source_status' => $source['Status per cutoff'], 'cutoff_date' => $preview['cutoff_date'],
                    'followup_amount' => $source['Nilai tindak lanjut (Rp)'] === '' ? null : FindingWorkflow::amount($source['Nilai tindak lanjut (Rp)']),
                    'evidence_link' => $source['Tautan bukti'] ?: null, 'source_note' => $source['Catatan'] ?: null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $findingRows[] = [$finding, $recommendation, $source];
                $this->audit->record('findings.historical_imported', 'finding', $finding->id, ['batch_id' => $batchId, 'source_finding_id' => $source['ID temuan asal'], 'source_recommendation_id' => $source['ID saran sumber'], 'business_status' => $source['Status per cutoff'], 'cutoff_date' => $preview['cutoff_date']]);
            }
            foreach ($reports as $sourceId => $report) {
                if ($report->lifecycle_status === 'closed') {
                    DB::table('report_lifecycle_events')->insert([
                        'audit_report_id' => $report->id, 'action' => 'closed', 'from_status' => 'open', 'to_status' => 'closed',
                        'actor_id' => $user->id, 'reason' => 'Status Ditutup pada data sumber per cutoff '.$preview['cutoff_date'],
                        'report_version' => 0, 'request_id' => (string) Str::uuid(), 'created_at' => now(),
                    ]);
                }
                $this->audit->record('reports.historical_imported', 'audit_report', $report->id, ['batch_id' => $batchId, 'source_report_id' => $sourceId, 'cutoff_date' => $preview['cutoff_date'], 'lifecycle_status' => $report->lifecycle_status]);
            }

            return ['batch_id' => $batchId, 'reports' => count($reports), 'findings' => count($findingRows), 'recommendations' => count($findingRows), 'cutoff_date' => $preview['cutoff_date']];
        }, 3);

        return response()->json($result);
    }
}
