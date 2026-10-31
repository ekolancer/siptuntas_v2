<?php

namespace App\Http\Controllers;

use App\Jobs\BuildReportExport;
use App\Services\AccessService;
use App\Services\AuditService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContentController extends Controller
{
    public function __construct(private AccessService $access, private AuditService $audit) {}

    /**
     * @return array{string, string, string, list<string>}
     */
    private function definition(string $resource): array
    {
        return match ($resource) {
            'news' => ['news_articles', 'Berita', 'news', ['title', 'slug', 'excerpt', 'body', 'publication_status', 'published_at']],
            'documents' => ['documents', 'Dokumen', 'documents', ['title', 'description', 'external_url', 'visibility', 'publication_status']],
            'correspondence' => ['correspondence_items', 'Persuratan', 'correspondence', ['direction', 'letter_number', 'letter_date', 'sender', 'recipient', 'subject', 'organizational_unit_id']],
            'dispositions' => ['correspondence_dispositions', 'Disposisi', 'correspondence', ['correspondence_item_id', 'target_unit_id', 'instructions']],
            default => abort(404),
        };
    }

    private function query(Request $request, string $resource): Builder
    {
        [$table] = $this->definition($resource);
        $q = DB::table($table);
        if ($resource !== 'dispositions') {
            $q->whereNull('archived_at');
        }
        $a = DB::table('user_access_assignments')->where('user_id', $request->user()->id)->whereNull('revoked_at')->where('valid_from', '<=', now())->first();
        abort_unless($a !== null, 403);
        if ($a->scope_type === 'global') {
            return $q;
        }
        if (in_array($resource, ['news', 'documents'], true)) {
            abort(403, 'Pengelolaan konten memerlukan cakupan global.');
        }
        $ids = [(int) $a->scope_unit_id];
        if ($a->scope_type === 'audited_eselon1') {
            $ids = array_merge($ids, DB::table('organizational_units')->where('parent_id', $a->scope_unit_id)->pluck('id')->all());
        }
        if ($resource === 'dispositions') {
            $q->whereIn('correspondence_item_id', DB::table('correspondence_items')->whereIn('organizational_unit_id', $ids)->select('id'));
        } else {
            $q->whereIn('organizational_unit_id', $ids);
        }

        return $q;
    }

    /**
     * @return Collection<int, \stdClass>
     */
    private function units(Request $request): Collection
    {
        $a = DB::table('user_access_assignments')->where('user_id', $request->user()->id)->whereNull('revoked_at')->where('valid_from', '<=', now())->first();
        abort_unless($a !== null, 403);
        $q = DB::table('organizational_units')->where('is_active', true);
        if ($a->scope_type !== 'global') {
            $q->where(function ($s) use ($a) {
                $s->where('id', $a->scope_unit_id);
                if ($a->scope_type === 'audited_eselon1') {
                    $s->orWhere('parent_id', $a->scope_unit_id);
                }
            });
        }

        return $q->orderBy('name')->get(['id', 'name']);
    }

    public function index(Request $request, string $resource): Response
    {
        [$table,$title,$prefix,$columns] = $this->definition($resource);
        $this->access->authorize($request->user(), $prefix.'.view');
        $q = $this->query($request, $resource);
        if ($request->filled('search')) {
            $q->where(function ($sub) use ($columns, $request) {
                foreach (array_intersect($columns, ['title', 'body', 'letter_number', 'sender', 'recipient', 'subject', 'instructions']) as $c) {
                    $sub->orWhere($c, 'ilike', '%'.mb_substr($request->string('search'), 0, 100).'%');
                }
            });
        }
        $records = $q->orderByDesc('id')->paginate(20)->withQueryString();
        $units = $this->units($request);
        $unitOptions = $units->map(fn ($r) => ['value' => $r->id, 'label' => $r->name])->all();
        $field = fn ($name, $label, $type = 'text', $required = false, $options = []) => compact('name', 'label', 'type', 'required', 'options');
        $pub = $field('publication_status', 'Status publikasi', 'select', true, [['value' => 'draft', 'label' => 'Draf'], ['value' => 'published', 'label' => 'Terbit']]);
        $fields = match ($resource) {
            'news' => [$field('title', 'Judul', 'text', true), $field('slug', 'Slug', 'text', true), $field('excerpt', 'Ringkasan', 'textarea'), $field('body', 'Isi berita (teks)', 'textarea', true), $pub, $field('published_at', 'Tanggal terbit', 'datetime-local')],
            'documents' => [$field('title', 'Judul', 'text', true), $field('description', 'Deskripsi', 'textarea'), $field('external_url', 'Tautan HTTP/HTTPS', 'url'), $field('file', 'Berkas PDF/dokumen', 'file'), $field('visibility', 'Visibilitas', 'select', true, [['value' => 'private', 'label' => 'Privat'], ['value' => 'public', 'label' => 'Publik']]), $pub],
            'correspondence' => [$field('direction', 'Jenis surat', 'select', true, [['value' => 'incoming', 'label' => 'Surat masuk'], ['value' => 'outgoing', 'label' => 'Surat keluar']]), $field('letter_number', 'Nomor surat', 'text', true), $field('letter_date', 'Tanggal surat', 'date', true), $field('sender', 'Pengirim', 'text', true), $field('recipient', 'Penerima', 'text', true), $field('subject', 'Perihal', 'textarea', true), $field('organizational_unit_id', 'Unit pemilik', 'select', true, $unitOptions), $field('file', 'Lampiran PDF/dokumen', 'file')],
            'dispositions' => [$field('correspondence_item_id', 'Surat', 'select', true, $this->query($request, 'correspondence')->orderByDesc('id')->limit(300)->get(['id', 'letter_number'])->map(fn ($r) => ['value' => $r->id, 'label' => $r->letter_number])->all()), $field('target_unit_id', 'Unit tujuan', 'select', true, $unitOptions), $field('instructions', 'Instruksi', 'textarea', true)],
            default => abort(404),
        };

        return Inertia::render('Admin/Index', compact('resource', 'title', 'fields', 'records') + ['baseUrl' => '/content/'.$resource, 'options' => ['units' => $units], 'filters' => ['search' => $request->input('search', '')], 'permissions' => ['export' => $resource === 'correspondence' && $this->access->permissionAllowed($request->user(), 'correspondence.export'), 'create' => $this->access->permissionAllowed($request->user(), $prefix.'.manage'), 'update' => $this->access->permissionAllowed($request->user(), $prefix.'.manage'), 'archive' => $this->access->permissionAllowed($request->user(), $prefix.'.manage')]]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        return $this->save($request, $resource, null);
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        return $this->save($request, $resource, $id);
    }

    private function save(Request $request, string $resource, ?int $id): RedirectResponse
    {
        [$table,,$prefix,$columns] = $this->definition($resource);
        $this->access->authorize($request->user(), $prefix.'.manage');
        $rules = match ($resource) {
            'news' => ['title' => 'required|string|max:255', 'slug' => ['required', 'alpha_dash', 'max:255', Rule::unique($table, 'slug')->ignore($id)], 'excerpt' => 'nullable|string|max:2000', 'body' => 'required|string|max:100000', 'publication_status' => 'required|in:draft,published', 'published_at' => 'nullable|date'],
            'documents' => ['title' => 'required|string|max:255', 'description' => 'nullable|string|max:10000', 'external_url' => 'nullable|url:http,https|max:2000', 'visibility' => 'required|in:public,private', 'publication_status' => 'required|in:draft,published', 'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg|max:10240'],
            'correspondence' => ['direction' => 'required|in:incoming,outgoing', 'letter_number' => 'required|string|max:255', 'letter_date' => 'required|date', 'sender' => 'required|string|max:255', 'recipient' => 'required|string|max:255', 'subject' => 'required|string|max:10000', 'organizational_unit_id' => 'required|integer|exists:organizational_units,id', 'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg|max:10240'],
            'dispositions' => ['correspondence_item_id' => 'required|integer|exists:correspondence_items,id', 'target_unit_id' => 'required|integer|exists:organizational_units,id', 'instructions' => 'required|string|max:10000'],
            default => abort(404),
        };
        $v = $request->validate($rules + ['reason' => [$id ? 'required' : 'nullable', 'string', 'max:2000']]);
        $storedPath = null;
        try {
            DB::transaction(function () use ($request, $resource, $id, $table, $columns, $v, &$storedPath) {
                $old = $id ? $this->query($request, $resource)->where('id', $id)->lockForUpdate()->first() : null;
                if ($id) {
                    abort_unless($old !== null, 404);
                }
                if ($resource === 'correspondence') {
                    abort_unless($this->units($request)->contains('id', $v['organizational_unit_id']), 403);
                }
                if ($resource === 'dispositions') {
                    abort_unless($this->query($request, 'correspondence')->where('id', $v['correspondence_item_id'])->exists(), 403);
                    abort_unless($this->units($request)->contains('id', $v['target_unit_id']), 403);
                }
                if (! $id) {
                    $this->query($request, $resource)->limit(1)->get();
                }
                $write = array_intersect_key($v, array_flip($columns));
                if (isset($v['publication_status']) && ($v['publication_status'] === 'published' || $old?->publication_status === 'published')) {
                    $this->access->authorize($request->user(), $resource.'.publish');
                }
                if ($resource === 'news' && ($write['publication_status'] ?? null) === 'published' && empty($write['published_at'])) {
                    $write['published_at'] = now();
                }
                if ($request->hasFile('file')) {
                    $file = $request->file('file');
                    $storedPath = $file->store('content', 'local');
                    $asset = DB::table('file_assets')->insertGetId(['storage_disk' => 'local', 'storage_key' => $storedPath, 'original_name' => basename($file->getClientOriginalName()), 'mime_type' => $file->getMimeType(), 'size_bytes' => $file->getSize(), 'checksum' => hash_file('sha256', $file->getRealPath()), 'uploaded_by' => auth()->id(), 'scan_status' => 'validated', 'access_class' => 'private', 'created_at' => now(), 'updated_at' => now()]);
                    $write['file_asset_id'] = $asset;
                }
                if ($resource === 'documents') {
                    $hasFile = isset($write['file_asset_id']) || ($old !== null && ! empty($old->file_asset_id));
                    abort_if($hasFile && ! empty($write['external_url']), 422, 'Pilih berkas atau tautan, bukan keduanya.');
                    abort_unless($hasFile || ! empty($write['external_url']), 422, 'Dokumen membutuhkan berkas atau tautan.');
                }
                $write['updated_at'] = now();
                if ($id) {
                    DB::table($table)->where('id', $id)->update($write);
                } else {
                    $write['created_at'] = now();
                    $write[$resource === 'news' ? 'author_id' : 'created_by'] = auth()->id();
                    $id = DB::table($table)->insertGetId($write);
                }
                $this->audit->record($resource.($old ? '.updated' : '.created'), $table, $id, array_diff_key($write, ['body' => 1]), $v['reason'] ?? null);
            });
        } catch (\Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }throw $e;
        }

        return back()->with('success', 'Data berhasil disimpan.');
    }

    public function archive(Request $request, string $resource, int $id): RedirectResponse
    {
        [$table,,$prefix] = $this->definition($resource);
        $this->access->authorize($request->user(), $prefix.'.manage');
        $request->validate(['reason' => 'required|string|min:5|max:2000']);
        DB::transaction(function () use ($request, $resource, $table, $id) {
            abort_unless($this->query($request, $resource)->where('id', $id)->lockForUpdate()->first() !== null, 404);
            if ($resource === 'dispositions') {
                abort(422, 'Disposisi adalah catatan riwayat dan tidak dapat dihapus.');
            }DB::table($table)->where('id', $id)->update(['archived_at' => now(), 'updated_at' => now()]);
            $this->audit->record($resource.'.archived', $table, $id, [], $request->string('reason')->toString());
        });

        return back()->with('success', 'Data diarsipkan.');
    }

    public function download(Request $request, int $asset): StreamedResponse
    {
        $file = DB::table('file_assets')->where('id', $asset)->first();
        abort_unless($file !== null, 404);
        $document = DB::table('documents')->where('file_asset_id', $asset)->whereNull('archived_at')->first();
        $public = $document && $document->publication_status === 'published' && $document->visibility === 'public';
        if (! $public) {
            abort_unless($request->user() !== null, 403);
            $allowed = false;
            if ($document && $this->access->permissionAllowed($request->user(), 'documents.view')) {
                $allowed = $this->query($request, 'documents')->where('id', $document->id)->exists();
            }
            if (! $allowed && $this->access->permissionAllowed($request->user(), 'correspondence.view')) {
                $allowed = $this->query($request, 'correspondence')->where('file_asset_id', $asset)->exists();
            }
            if (! $allowed && ($this->access->permissionAllowed($request->user(), 'employees.view') || $this->access->permissionAllowed($request->user(), 'trainings.view'))) {
                $q = DB::table('employees')->where('is_active', true);
                $units = $this->units($request)->pluck('id');
                $q->whereIn('organizational_unit_id', $units);
                if ($this->access->permissionAllowed($request->user(), 'employees.view')) {
                    $allowed = (clone $q)->where('photo_asset_id', $asset)->exists();
                }
                if (! $allowed && $this->access->permissionAllowed($request->user(), 'trainings.view')) {
                    $allowed = DB::table('employee_trainings')->where('certificate_asset_id', $asset)->whereIn('employee_id', $q->select('id'))->exists();
                }
            }
            abort_unless($allowed, 404);
        }
        $this->audit->record('content.downloaded', 'file_assets', $asset);
        abort_unless($file->storage_disk === 'local' && Storage::disk('local')->exists($file->storage_key), 404);

        return Storage::disk('local')->download($file->storage_key, $file->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function exportCorrespondence(Request $request): StreamedResponse
    {
        $this->access->authorize($request->user(), 'correspondence.view');
        $this->access->authorize($request->user(), 'correspondence.export');
        $query = $this->query($request, 'correspondence')->select('id', 'direction', 'letter_number', 'letter_date', 'sender', 'recipient', 'subject', 'organizational_unit_id');
        if ($request->filled('search')) {
            $term = '%'.mb_strtolower(mb_substr((string) $request->input('search'), 0, 100)).'%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(letter_number) LIKE ?', [$term])->orWhereRaw('LOWER(subject) LIKE ?', [$term])->orWhereRaw('LOWER(sender) LIKE ?', [$term])->orWhereRaw('LOWER(recipient) LIKE ?', [$term]);
            });
        }
        $this->audit->record('correspondence.exported', 'correspondence_items', null);

        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                throw new \RuntimeException('Cannot open export stream.');
            }
            fputcsv($stream, ['ID', 'Jenis', 'Nomor', 'Tanggal', 'Pengirim', 'Penerima', 'Perihal', 'Unit'], ',', '"', '');
            foreach ($query->orderBy('id')->cursor() as $row) {
                fputcsv($stream, array_map(BuildReportExport::csvCell(...), array_values((array) $row)), ',', '"', '');
            }
            fclose($stream);
        }, 'sip-tuntas-persuratan.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public function publicIndex(Request $request, string $resource = 'news'): Response
    {
        abort_unless(in_array($resource, ['news', 'documents'], true), 404);
        [$table,$title] = $this->definition($resource);
        $q = DB::table($table)->where('publication_status', 'published')->whereNull('archived_at');
        if ($resource === 'documents') {
            $q->where('visibility', 'public');
        } else {
            $q->where('published_at', '<=', now());
        }
        $columns = $resource === 'news' ? ['id', 'title', 'slug', 'excerpt', 'published_at'] : ['id', 'title', 'description', 'file_asset_id', 'external_url'];

        return Inertia::render('Public/Index', ['resource' => $resource, 'title' => $title, 'records' => $q->select($columns)->orderByDesc('id')->paginate(12)]);
    }

    public function publicShow(Request $request, string $resource, int $id): Response
    {
        abort_unless(in_array($resource, ['news', 'documents'], true), 404);
        [$table] = $this->definition($resource);
        $q = DB::table($table)->where('id', $id)->where('publication_status', 'published')->whereNull('archived_at');
        if ($resource === 'documents') {
            $q->where('visibility', 'public');
        } else {
            $q->where('published_at', '<=', now());
        }
        $record = $q->first();
        abort_unless($record !== null, 404);

        return Inertia::render('Public/Show', compact('resource', 'record'));
    }
}
