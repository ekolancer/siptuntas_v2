<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP INDEX IF EXISTS recommendations_one_active_per_finding');
    }

    public function down(): void
    {
        $duplicates = DB::table('recommendations')->whereNull('archived_at')
            ->select('finding_id')->groupBy('finding_id')->havingRaw('COUNT(*) > 1')->exists();

        if ($duplicates) {
            throw new RuntimeException('Cannot restore single-active-recommendation index while findings have multiple active recommendations.');
        }

        DB::statement('CREATE UNIQUE INDEX recommendations_one_active_per_finding ON recommendations (finding_id) WHERE archived_at IS NULL');
    }
};
