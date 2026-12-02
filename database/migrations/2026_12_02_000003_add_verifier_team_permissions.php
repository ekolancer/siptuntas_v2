<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['view', 'manage', 'delete'] as $action) {
            $code = 'verifier_teams.'.$action;
            DB::table('permissions')->insertOrIgnore([
                'code' => $code,
                'module' => 'verifier_teams',
                'description' => $action.' verifier teams',
                'resource_kind' => 'verifier_teams',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $sysadmin = DB::table('roles')->where('code', 'sysadmin')->value('id');
        if ($sysadmin) {
            $permissionIds = DB::table('permissions')->whereIn('code', [
                'verifier_teams.view', 'verifier_teams.manage', 'verifier_teams.delete',
            ])->pluck('id');
            foreach ($permissionIds as $permissionId) {
                DB::table('role_permissions')->insertOrIgnore([
                    'role_id' => $sysadmin,
                    'permission_id' => $permissionId,
                    'created_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')->where('module', 'verifier_teams')->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
