<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class UnusedAssetCleanup
{
    /** @param list<int> $ids */
    public function schedule(array $ids): void
    {
        DB::afterCommit(function () use ($ids) {
            foreach (array_unique($ids) as $id) {
                try {
                    DB::transaction(function () use ($id) {
                        $asset = DB::table('file_assets')->where('id', $id)->lockForUpdate()->first();
                        if ($asset === null) {
                            return;
                        }
                        foreach (Schema::getTables() as $table) {
                            foreach (Schema::getForeignKeys($table['name']) as $foreign) {
                                if ($foreign['foreign_table'] === 'file_assets' && DB::table($table['name'])->where($foreign['columns'][0], $id)->exists()) {
                                    return;
                                }
                            }
                        }
                        $shared = DB::table('file_assets')->where('id', '!=', $id)->where('storage_disk', $asset->storage_disk)->where('storage_key', $asset->storage_key)->exists();
                        if (! $shared && ! Storage::disk($asset->storage_disk)->delete($asset->storage_key)) {
                            throw new \RuntimeException('Penghapusan berkas dari penyimpanan gagal.');
                        }
                        DB::table('file_assets')->where('id', $id)->delete();
                    });
                } catch (\Throwable $error) {
                    if (app()->bound('request') && request()->hasSession()) {
                        request()->session()->flash('warning', 'Data berhasil dihapus, tetapi sebagian berkas belum dapat dibersihkan. Hubungi pengelola aplikasi untuk pembersihan berkas.');
                    }
                    Log::warning('Pembersihan aset setelah penghapusan perlu diulang.', ['asset_id' => $id, 'error' => $error->getMessage()]);
                }
            }
        });
    }
}
