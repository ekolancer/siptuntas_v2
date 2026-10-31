<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicPortalController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Welcome', [
            'articles' => DB::table('news_articles')->where('publication_status', 'published')->whereNull('archived_at')
                ->where('published_at', '<=', now())->select('id', 'title', 'slug', 'excerpt', 'body', 'published_at')->latest('published_at')->limit(12)->get(),
            'documents' => DB::table('documents')->where('publication_status', 'published')->where('visibility', 'public')->whereNull('archived_at')
                ->select('id', 'title', 'description', 'external_url', 'file_asset_id')->latest()->limit(30)->get(),
        ]);
    }

    public function document(int $document): StreamedResponse
    {
        $item = DB::table('documents')->where('id', $document)->where('publication_status', 'published')->where('visibility', 'public')->whereNull('archived_at')->first();
        abort_unless($item && $item->file_asset_id, 404);
        $asset = DB::table('file_assets')->where('id', $item->file_asset_id)->first();
        abort_unless($asset && Storage::disk('local')->exists($asset->storage_key), 404);

        return Storage::disk('local')->download($asset->storage_key, $asset->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }
}
