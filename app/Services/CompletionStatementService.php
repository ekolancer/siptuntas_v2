<?php

namespace App\Services;

use App\Models\AuditReport;
use App\Models\Finding;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CompletionStatementService
{
    public function __construct(private AccessService $access, private AuditService $audit) {}

    public function fingerprint(AuditReport $report): string
    {
        $findings = $report->findings()->whereNull('archived_at')->orderBy('id')
            ->with(['recommendations' => fn ($query) => $query->whereNull('archived_at')->orderBy('id')->select(['id', 'finding_id', 'content_version', 'current_submission_id', 'current_review_id', 'current_finalization_id', 'business_status', 'workflow_stage'])])
            ->get(['id', 'content_version']);

        return hash('sha256', json_encode([
            $report->only(['id', 'source', 'title', 'report_date', 'report_number', 'issuer']),
            $findings->toArray(),
        ], JSON_THROW_ON_ERROR));
    }

    public function current(AuditReport $report): ?\stdClass
    {
        $statement = DB::table('completion_statements')->where('audit_report_id', $report->id)->whereNull('invalidated_at')->orderByDesc('id')->first();
        if (! $statement || ! hash_equals($statement->completion_fingerprint, $this->fingerprint($report))) {
            return null;
        }
        $asset = DB::table('file_assets')->where('id', $statement->file_asset_id)->first();
        if (! $asset || $asset->scan_status !== 'validated' || ! Storage::disk($asset->storage_disk)->exists($asset->storage_key)) {
            return null;
        }

        return $statement;
    }

    public function assertCurrent(AuditReport $report): void
    {
        if (! $this->current($report)) {
            throw ValidationException::withMessages(['statement' => 'Surat Pernyataan Tuntas yang berlaku wajib diunggah IRTAMA sebelum penutupan.']);
        }
    }

    public function invalidate(AuditReport $report): void
    {
        DB::table('completion_statements')->where('audit_report_id', $report->id)->whereNull('invalidated_at')->update(['invalidated_at' => now()]);
    }

    public function upload(User $user, AuditReport $report, int $version, UploadedFile $file): void
    {
        $path = null;
        try {
            DB::transaction(function () use ($user, $report, $version, $file, &$path) {
                $report = AuditReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
                $this->access->authorize($user, 'reports.statement_upload');
                abort_unless($this->access->coversReport($user, $report->id), 403);
                if ($report->lifecycle_status !== 'open' || $report->lock_version !== $version) {
                    throw ValidationException::withMessages(['lock_version' => 'Laporan berubah atau sudah ditutup. Muat ulang halaman.']);
                }
                $findings = $report->findings()->whereNull('archived_at')->orderBy('id')->lockForUpdate()->get();
                if ($findings->isEmpty() || ! $findings->every(fn (Finding $finding) => app(FindingWorkflow::class)->isComplete($finding))) {
                    throw ValidationException::withMessages(['statement' => 'Seluruh temuan harus selesai dengan status SS yang berlaku.']);
                }
                $path = $file->store('completion-statements', 'local');
                if (! $path) {
                    throw new \RuntimeException('Penyimpanan surat gagal.');
                }
                $asset = DB::table('file_assets')->insertGetId(['public_id' => (string) Str::uuid(),
                    'storage_disk' => 'local', 'storage_key' => $path, 'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(), 'size_bytes' => $file->getSize(), 'checksum' => hash_file('sha256', $file->getRealPath()),
                    'uploaded_by' => $user->id, 'scan_status' => 'validated', 'access_class' => 'private', 'created_at' => now(), 'updated_at' => now(),
                ]);
                $this->invalidate($report);
                $id = DB::table('completion_statements')->insertGetId(['public_id' => (string) Str::uuid(),
                    'audit_report_id' => $report->id, 'file_asset_id' => $asset, 'completion_fingerprint' => $this->fingerprint($report),
                    'uploaded_by' => $user->id, 'uploaded_at' => now(),
                ]);
                $report->increment('lock_version');
                $this->audit->record('reports.statement_uploaded', 'audit_report', $report->id, ['statement_id' => $id]);
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }
}
