<?php

namespace App\Http\Controllers;

use App\Jobs\BuildReportExport;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\PublicId;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /** @return LengthAwarePaginator<int, \stdClass> */
    public function index(Request $request, AccessService $access): LengthAwarePaginator
    {
        $access->authorize($request->user(), 'reports.export');

        return DB::table('export_jobs')->where('requested_by', $request->user()->id)->latest()->paginate(20);
    }

    public function store(Request $request, AccessService $access, AuditService $audit): RedirectResponse|JsonResponse
    {
        $access->authorize($request->user(), 'reports.export');
        $access->authorize($request->user(), 'findings.view');
        $filters = $request->validate(['source' => 'nullable|in:APIP,BPK,BPKP', 'q' => 'nullable|string|max:200']);
        $publicId = (string) Str::uuid();
        $id = DB::transaction(function () use ($request, $access, $audit, $filters, $publicId) {
            $id = DB::table('export_jobs')->insertGetId(['public_id' => $publicId, 'requested_by' => $request->user()->id,
                'assignment_id' => $access->assignment($request->user())->id, 'resource_kind' => 'reports',
                'filters' => json_encode($filters), 'status' => 'pending',
                'request_id' => $request->attributes->get('request_id') ?? (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now()]);
            $audit->record('reports.export_requested', 'export', $id);
            BuildReportExport::dispatch($id)->afterCommit();

            return $id;
        });

        if ($request->expectsJson()) {
            return response()->json(['id' => $id, 'public_id' => $publicId], 202);
        }

        return back()->with('success', 'Ekspor sedang disiapkan.');
    }

    public function status(Request $request, string $export, AccessService $access): JsonResponse
    {
        $access->authorize($request->user(), 'reports.export');
        $job = PublicId::where(DB::table('export_jobs'), $export)->where('requested_by', $request->user()->id)->first();
        abort_unless($job !== null, 404);
        abort_unless((int) $access->assignment($request->user())?->id === (int) $job->assignment_id, 403);

        return response()->json(['id' => $job->id, 'status' => $job->status]);
    }

    public function download(Request $request, string $export, AccessService $access, AuditService $audit): StreamedResponse
    {
        $access->authorize($request->user(), 'reports.export');
        $job = PublicId::where(DB::table('export_jobs'), $export)->where('requested_by', $request->user()->id)->first();
        abort_unless($job && $job->status === 'completed' && $job->expires_at && now()->lt($job->expires_at), 404);
        abort_unless((int) $access->assignment($request->user())?->id === (int) $job->assignment_id, 403);
        $asset = DB::table('file_assets')->where('id', $job->result_asset_id)->first();
        abort_unless($asset && Storage::disk('local')->exists($asset->storage_key), 404);
        // A reassignment after export may alter which findings are visible.
        $filters = json_decode($job->filters, true);
        // Older exports did not record whether protected finalization columns were included.
        if (($filters['_includes_finalizations'] ?? true) !== false) {
            $access->authorize($request->user(), 'finalizations.view');
        }
        $access->authorize($request->user(), 'findings.view');
        $snapshot = $filters['_finding_ids'] ?? [];
        abort_unless(count($snapshot) === $access->findings($request->user())->whereIn('id', $snapshot)->count(), 403, 'Cakupan ekspor telah berubah. Buat ekspor baru.');
        $audit->record('reports.export_downloaded', 'export', $job->id);

        return Storage::disk('local')->download($asset->storage_key, 'sip-tuntas-laporan.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
