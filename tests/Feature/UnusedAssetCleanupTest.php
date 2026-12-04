<?php

namespace Tests\Feature;

use App\Services\UnusedAssetCleanup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class UnusedAssetCleanupTest extends TestCase
{
    public function test_cleanup_removes_unreferenced_asset_and_preserves_referenced_asset(): void
    {
        $this->artisan('migrate:fresh', ['--force' => true])->assertExitCode(0);
        Storage::fake('local');
        Storage::disk('local')->put('shared.txt', 'shared');
        Storage::disk('local')->put('unused.txt', 'unused');
        $asset = fn (string $key) => DB::table('file_assets')->insertGetId(['public_id' => (string) Str::uuid(), 'storage_disk' => 'local', 'storage_key' => $key, 'original_name' => $key, 'mime_type' => 'text/plain', 'size_bytes' => 6, 'checksum' => hash('sha256', 'shared'), 'scan_status' => 'validated', 'access_class' => 'private']);
        $referenced = $asset('shared.txt');
        $unused = $asset('unused.txt');
        $report = DB::table('audit_reports')->insertGetId(['public_id' => (string) Str::uuid(), 'source' => 'APIP', 'report_date' => '2026-12-01', 'title' => 'Asset fixture', 'normalized_title' => 'asset fixture']);
        DB::table('completion_statements')->insert(['public_id' => (string) Str::uuid(), 'audit_report_id' => $report, 'file_asset_id' => $referenced, 'completion_fingerprint' => str_repeat('a', 64), 'uploaded_at' => now()]);
        app(UnusedAssetCleanup::class)->schedule([$referenced, $unused]);
        $this->assertDatabaseMissing('file_assets', ['id' => $unused]);
        $this->assertDatabaseHas('file_assets', ['id' => $referenced]);
        Storage::disk('local')->assertExists('shared.txt');
        Storage::disk('local')->assertMissing('unused.txt');
    }
}
