<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->insertOrIgnore([
            'code' => 'employees.import',
            'module' => 'employees',
            'resource_kind' => 'employees',
            'description' => 'Impor pegawai dari XLSX',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Keep existing role grants intact on rollback.
    }
};
