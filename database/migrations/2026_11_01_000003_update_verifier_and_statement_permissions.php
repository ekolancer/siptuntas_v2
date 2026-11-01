<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->where('code', 'auditor')->where('name', 'Auditor')->update(['name' => 'Verifikator', 'updated_at' => now()]);
        foreach (['statement_upload', 'statement_view'] as $action) {
            DB::table('permissions')->insertOrIgnore([
                'code' => 'reports.'.$action, 'module' => 'reports', 'description' => $action.' reports',
                'resource_kind' => 'reports', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        // Only new permissions are granted; existing organization-specific grants are preserved.
        foreach (['admin', 'pic', 'auditor', 'sekretariat', 'irtama', 'inspektur', 'unit_kerja'] as $code) {
            $role = DB::table('roles')->where('code', $code)->value('id');
            if (! $role) {
                continue;
            }
            $permissions = ['reports.statement_view'];
            if ($code === 'irtama') {
                $permissions[] = 'reports.statement_upload';
            }
            foreach (DB::table('permissions')->whereIn('code', $permissions)->pluck('id') as $permission) {
                DB::table('role_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $permission, 'created_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Preserve access decisions and role labels made after deployment.
    }
};
