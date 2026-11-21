<?php

namespace App\Http\Controllers;

use App\Models\Finding;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Services\FindingWorkflow;
use App\Support\PublicId;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class EvidenceController extends Controller
{
    public function __construct(private AccessService $access, private AuditService $audit, private FindingWorkflow $workflow) {}

    public function store(Request $request, Finding $finding): RedirectResponse
    {
        $this->access->authorize($request->user(), 'evidence.submit', $finding);
        $data = $request->validate([
            'lock_version' => ['required', 'integer', 'min:0'], 'content_version' => ['required', 'integer', 'min:1'],
            'general_description' => ['nullable', 'string', 'max:20000'], 'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.recommendation_id' => ['required', 'integer', 'distinct'], 'items.*.claimed_amount' => ['nullable', 'string', 'max:32'],
            'items.*.followup_description' => ['required', 'string', 'max:20000'],
            'links' => ['nullable', 'array', 'max:20'], 'links.*.url' => ['required', 'url:http,https', 'max:2048'],
            'links.*.description' => ['required', 'string', 'max:2000'], 'links.*.recommendation_ids' => ['required', 'array', 'size:1'], 'links.*.recommendation_ids.*' => ['required', 'integer', 'distinct'],
            'files' => ['nullable', 'array', 'max:10'], 'files.*' => ['required', 'file', 'max:10240', 'mimes:pdf,png,jpg,jpeg,docx,xlsx,csv,txt'],
            'file_descriptions' => ['nullable', 'array'], 'file_descriptions.*' => ['required', 'string', 'max:2000'],
            'file_recommendation_ids' => ['nullable', 'array'], 'file_recommendation_ids.*' => ['required', 'array', 'size:1'], 'file_recommendation_ids.*.*' => ['required', 'integer', 'distinct'],
        ]);
        $paths = [];
        try {
            DB::transaction(function () use ($request, $finding, $data, &$paths) {
                $attachments = [];
                foreach ($data['links'] ?? [] as $link) {
                    $attachments[] = ['kind' => 'link', 'external_url' => $link['url'], 'description' => $link['description'], 'recommendation_ids' => $link['recommendation_ids']];
                }
                foreach ($request->file('files', []) as $i => $file) {
                    $description = trim((string) ($data['file_descriptions'][$i] ?? ''));
                    $recIds = $data['file_recommendation_ids'][$i] ?? [];
                    if ($description === '' || ! $recIds) {
                        throw ValidationException::withMessages(['files' => 'Deskripsi dan hubungan saran wajib untuk setiap berkas.']);
                    }
                    $path = $file->store('evidence', 'local');
                    if (! $path) {
                        throw new \RuntimeException('Penyimpanan berkas gagal.');
                    }
                    $paths[] = $path;
                    $assetId = DB::table('file_assets')->insertGetId(['public_id' => (string) Str::uuid(),
                        'storage_disk' => 'local', 'storage_key' => $path, 'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(), 'size_bytes' => $file->getSize(), 'checksum' => hash_file('sha256', $file->getRealPath()),
                        'uploaded_by' => $request->user()->id, 'scan_status' => 'validated', 'access_class' => 'private', 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $attachments[] = ['kind' => 'file', 'file_asset_id' => $assetId, 'description' => $description, 'recommendation_ids' => $recIds];
                }
                $this->workflow->submitEvidence($request->user(), $finding, $data, $attachments);
            });
        } catch (Throwable $e) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return back()->with('success', 'Pengajuan bukti tersimpan. Review dan finalisasi saran yang diajukan harus diulang.');
    }

    public function download(Request $request, string $attachment): StreamedResponse|RedirectResponse
    {
        $record = PublicId::where(DB::table('submission_attachments'), $attachment)->first();
        abort_unless($record !== null, 404);
        $submission = DB::table('evidence_submissions')->where('id', $record->submission_id)->first();
        abort_unless($submission !== null, 404);
        $finding = Finding::whereKey((int) $submission->finding_id)->firstOrFail();
        $this->access->authorize($request->user(), 'evidence.view', $finding);
        $this->access->authorize($request->user(), 'evidence.download', $finding);
        $this->audit->record($record->kind === 'link' ? 'evidence.link_opened' : 'evidence.downloaded', 'finding', $finding->id, ['attachment_id' => $record->id]);
        if ($record->kind === 'link') {
            abort_unless(in_array(strtolower((string) parse_url($record->external_url, PHP_URL_SCHEME)), ['https', 'http'], true), 422);

            return redirect()->away($record->external_url);
        }
        $asset = DB::table('file_assets')->where('id', $record->file_asset_id)->first();
        abort_unless($asset && $asset->scan_status === 'validated' && Storage::disk($asset->storage_disk)->exists($asset->storage_key), 404);

        return Storage::disk($asset->storage_disk)->download($asset->storage_key, $asset->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }
}
