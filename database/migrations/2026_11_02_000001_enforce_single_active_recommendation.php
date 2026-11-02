<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('recommendations')->whereNull('archived_at')
            ->select('finding_id')->groupBy('finding_id')->havingRaw('COUNT(*) > 1')->pluck('finding_id');
        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException('Migrasi satu saran per temuan dihentikan. Tata temuan berikut tanpa menghapus riwayat terlebih dahulu: '.$duplicates->implode(', '));
        }
        $missing = DB::table('findings')->whereNull('archived_at')->whereNotIn('id', DB::table('recommendations')->whereNull('archived_at')->select('finding_id'))->pluck('id');
        if ($missing->isNotEmpty()) {
            throw new RuntimeException('Migrasi satu saran per temuan dihentikan. Lengkapi saran pada temuan berikut terlebih dahulu: '.$missing->implode(', '));
        }
        DB::statement('CREATE UNIQUE INDEX recommendations_one_active_per_finding ON recommendations (finding_id) WHERE archived_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS recommendations_one_active_per_finding');
    }
};
