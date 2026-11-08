<?php

namespace App\Jobs;

use Illuminate\Support\Str;
use App\Models\User;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Services\FindingWorkflow;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BuildReportExport implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public int $exportId) {}

    public function handle(AccessService $access, AuditService $audit): void
    {
        $job = DB::table('export_jobs')->where('id', $this->exportId)->first();
        if (! $job || $job->status === 'completed') {
            return;
        }
        $user = User::whereKey((int) $job->requested_by)->first();
        $oldResolver = request()->getUserResolver();
        try {
            abort_unless($user && $user->is_active, 403);
            request()->setUserResolver(fn () => $user);
            request()->attributes->set('request_id', $job->request_id);
            $access->authorize($user, 'reports.export');
            abort_unless((int) $access->assignment($user)?->id === (int) $job->assignment_id, 403);
            DB::table('export_jobs')->where('id', $job->id)->update(['status' => 'processing', 'updated_at' => now()]);
            $filters = json_decode($job->filters, true);
            $query = $access->findings($user)->whereNull('findings.archived_at')
                ->join('audit_reports as ar', 'ar.id', '=', 'findings.audit_report_id')
                ->join('organizational_units as ou', 'ou.id', '=', 'findings.audited_unit_id');
            if (! empty($filters['source'])) {
                $query->where('ar.source', $filters['source']);
            }
            if (! empty($filters['q'])) {
                $term = '%'.mb_strtolower($filters['q']).'%';
                $query->where(function ($q) use ($term) {
                    $q->whereRaw('LOWER(ar.title) LIKE ?', [$term])->orWhereRaw('LOWER(ar.report_number) LIKE ?', [$term]);
                });
            }
            $rows = $query->select('findings.id', 'ar.source', 'ar.report_date', 'ar.title as report_title', 'findings.title', 'ou.name as unit', 'findings.business_status', 'findings.effective_baseline_amount', 'findings.current_finalization_id')->get();
            $stream = fopen('php://temp', 'w+');
            if ($stream === false) {
                throw new \RuntimeException('Cannot open export stream.');
            }
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['ID', 'Sumber', 'Tanggal', 'Laporan', 'Temuan', 'Unit', 'Status Rekomendasi', 'Acuan', 'Nilai diakui final', 'Sisa final'], ',', '"', '');
            foreach ($rows as $row) {
                $recognized = 'Belum final';
                $remaining = 'Belum final';
                if (! $access->permissionAllowed($user, 'finalizations.view')) {
                    $recognized = 'Tidak ada izin';
                    $remaining = 'Tidak ada izin';
                } elseif ($row->current_finalization_id) {
                    $recognized = '0.00';
                    $remaining = '0.00';
                    foreach (DB::table('finalization_items as fi')->join('recommendations as r', 'r.id', '=', 'fi.recommendation_id')->where('fi.finalization_batch_id', $row->current_finalization_id)->where('r.kind', 'financial')->select('fi.recognized_amount', 'r.effective_baseline_amount')->get() as $item) {
                        $recognized = bcadd($recognized, FindingWorkflow::amount($item->recognized_amount), 2);
                        $remaining = bcadd($remaining, bcsub(FindingWorkflow::amount($item->effective_baseline_amount), FindingWorkflow::amount($item->recognized_amount), 2), 2);
                    }
                }
                $values = $row->getAttributes();
                unset($values['current_finalization_id']);
                fputcsv($stream, array_map(self::csvCell(...), [...array_values($values), $recognized, $remaining]), ',', '"', '');
            }
            rewind($stream);
            $content = stream_get_contents($stream);
            fclose($stream);
            $key = 'exports/'.$job->id.'-'.bin2hex(random_bytes(12)).'.csv';
            if (! Storage::disk('local')->put($key, $content)) {
                throw new \RuntimeException('Failed to persist export file.');
            }
            DB::transaction(function () use ($job, $user, $key, $content, $audit, $filters, $rows) {
                $asset = DB::table('file_assets')->insertGetId(['public_id' => (string) Str::uuid(), 'storage_disk' => 'local', 'storage_key' => $key, 'original_name' => 'sip-tuntas-laporan.csv',
                    'mime_type' => 'text/csv', 'size_bytes' => strlen($content), 'checksum' => hash('sha256', $content),
                    'uploaded_by' => $user->id, 'scan_status' => 'validated', 'access_class' => 'private', 'created_at' => now(), 'updated_at' => now()]);
                DB::table('export_jobs')->where('id', $job->id)->update(['status' => 'completed', 'result_asset_id' => $asset,
                    'filters' => json_encode([...$filters, '_finding_ids' => $rows->pluck('id')->all()]), 'expires_at' => now()->addDay(), 'updated_at' => now()]);
                $audit->record('reports.export_completed', 'export', $job->id);
            });
        } catch (Throwable $e) {
            DB::table('export_jobs')->where('id', $this->exportId)->update(['status' => 'failed', 'updated_at' => now()]);
            throw $e;
        } finally {
            request()->setUserResolver($oldResolver);
            request()->attributes->remove('request_id');
        }
    }

    public static function csvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        return preg_match('/^[\s]*[=+@\-\t\r]/u', $text) ? "'".$text : $text;
    }
}
