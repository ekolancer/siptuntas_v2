<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Services\FindingWorkflow;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
        $stream = null;
        $key = null;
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
            $rows = $query->join('recommendations as r', 'r.finding_id', '=', 'findings.id')->whereNull('r.archived_at')
                ->select('r.id', 'ar.source', 'ar.report_date', 'ar.title as report_title', 'findings.title', 'ou.name as unit', 'r.business_status', 'r.effective_baseline_amount', 'r.current_finalization_id', 'findings.id as finding_id', 'r.content_version');
            $stream = fopen('php://temp', 'w+');
            if ($stream === false) {
                throw new \RuntimeException('Cannot open export stream.');
            }
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['ID', 'Sumber', 'Tanggal', 'Laporan', 'Temuan', 'Unit', 'Status Rekomendasi', 'Acuan', 'Nilai diakui final', 'Sisa final'], ',', '"', '');
            $findingIds = [];
            $includesFinalizations = false;
            $rows->chunkById(250, function ($chunk) use ($access, $user, $stream, &$findingIds, &$includesFinalizations) {
                $canViewFinalizations = $access->permissionAllowed($user, 'finalizations.view');
                $finalizationIds = $chunk->pluck('current_finalization_id')->filter()->unique()->values()->all();
                $includesFinalizations = $includesFinalizations || ($canViewFinalizations && $finalizationIds !== []);
                $items = $canViewFinalizations && $finalizationIds !== []
                    ? DB::table('finalization_items as fi')
                        ->join('recommendations as r', 'r.id', '=', 'fi.recommendation_id')
                        ->whereIn('fi.finalization_batch_id', $finalizationIds)
                        ->whereColumn('fi.finalization_batch_id', 'r.current_finalization_id')
                        ->whereColumn('fi.recommendation_version', 'r.content_version')
                        ->get(['fi.recommendation_id', 'fi.recognized_amount', 'r.effective_baseline_amount', 'r.kind'])
                        ->keyBy('recommendation_id')
                    : collect();
                foreach ($chunk as $row) {
                    $findingIds[] = (int) $row->getAttribute('finding_id');
                    $recognized = 'Belum final';
                    $remaining = 'Belum final';
                    if (! $canViewFinalizations) {
                        $recognized = 'Tidak ada izin';
                        $remaining = 'Tidak ada izin';
                    } elseif ($item = $items->get($row->id)) {
                        $recognized = $item->kind === 'financial' ? FindingWorkflow::amount($item->recognized_amount) : '0.00';
                        $remaining = $item->kind === 'financial' ? bcsub(FindingWorkflow::amount($item->effective_baseline_amount), $recognized, 2) : '0.00';
                    }
                    $values = $row->getAttributes();
                    unset($values['current_finalization_id'], $values['finding_id'], $values['content_version']);
                    fputcsv($stream, array_map(self::csvCell(...), [...array_values($values), $recognized, $remaining]), ',', '"', '');
                }
            }, 'r.id', 'id');
            rewind($stream);
            $hash = hash_init('sha256');
            hash_update_stream($hash, $stream);
            $checksum = hash_final($hash);
            $size = ftell($stream);
            if ($size === false) {
                throw new \RuntimeException('Cannot determine export size.');
            }
            rewind($stream);
            $key = 'exports/'.$job->id.'-'.bin2hex(random_bytes(12)).'.csv';
            if (! Storage::disk('local')->put($key, $stream)) {
                throw new \RuntimeException('Failed to persist export file.');
            }
            DB::transaction(function () use ($job, $user, $key, $size, $checksum, $audit, $filters, $findingIds, $includesFinalizations) {
                $asset = DB::table('file_assets')->insertGetId(['public_id' => (string) Str::uuid(), 'storage_disk' => 'local', 'storage_key' => $key, 'original_name' => 'sip-tuntas-laporan.csv',
                    'mime_type' => 'text/csv', 'size_bytes' => $size, 'checksum' => $checksum,
                    'uploaded_by' => $user->id, 'scan_status' => 'validated', 'access_class' => 'private', 'created_at' => now(), 'updated_at' => now()]);
                DB::table('export_jobs')->where('id', $job->id)->update(['status' => 'completed', 'result_asset_id' => $asset,
                    'filters' => json_encode([...$filters, '_finding_ids' => array_values(array_unique($findingIds)), '_includes_finalizations' => $includesFinalizations]), 'expires_at' => now()->addDay(), 'updated_at' => now()]);
                $audit->record('reports.export_completed', 'export', $job->id);
            });
            $key = null;
        } catch (Throwable $e) {
            if ($key !== null) {
                Storage::disk('local')->delete($key);
            }
            DB::table('export_jobs')->where('id', $this->exportId)->update(['status' => 'failed', 'updated_at' => now()]);
            throw $e;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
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
