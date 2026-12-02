<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $trainingPermissionIds = DB::table('permissions')->where('module', 'trainings')->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $trainingPermissionIds)->delete();
        DB::table('permissions')->whereIn('id', $trainingPermissionIds)->delete();
        $employeePermissionIds = DB::table('permissions')->where('module', 'employees')->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $employeePermissionIds)->delete();
        DB::table('permissions')->whereIn('id', $employeePermissionIds)->delete();
        if (Schema::hasTable('employee_trainings')) {
            Schema::drop('employee_trainings');
        }
        if (DB::getDriverName() === 'pgsql') {
            DB::table('user_access_assignments')->where('scope_type', 'handling_inspectorate')->update(['revoked_at' => now(), 'updated_at' => now()]);
        } else {
            DB::table('user_access_assignments')->where('scope_type', 'handling_inspectorate')->delete();
        }
        if (Schema::hasColumn('users', 'employee_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['employee_id']);
                $table->dropUnique(['employee_id']);
                $table->dropColumn('employee_id');
            });
        }
        Schema::dropIfExists('employees');
        DB::table('permissions')->where('module', 'employees')->delete();
    }

    public function down(): void
    {
        throw new RuntimeException('Pegawai dihapus permanen; pemulihan hanya melalui backup database.');
    }
};
