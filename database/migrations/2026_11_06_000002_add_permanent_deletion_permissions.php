<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['employees', 'trainings', 'users', 'roles', 'organizational_units', 'reports', 'findings'] as $module) {
            DB::table('permissions')->insertOrIgnore(['code' => $module.'.delete', 'module' => $module, 'resource_kind' => $module, 'description' => 'Hapus permanen '.$module, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Existing grants remain until an access manager explicitly revokes them.
    }
};
