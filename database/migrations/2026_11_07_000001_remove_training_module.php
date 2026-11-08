<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $permissionIds = DB::table('permissions')->where('module', 'trainings')->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        Schema::dropIfExists('employee_trainings');
    }

    public function down(): void
    {
        Schema::create('employee_trainings', function ($table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('organizer')->nullable();
            $table->integer('training_year')->nullable();
            $table->foreignId('certificate_asset_id')->nullable()->constrained('file_assets')->restrictOnDelete();
            $table->date('completed_at')->nullable();
            $table->timestampsTz();
        });
        foreach (['view' => 'Lihat diklat', 'manage' => 'Kelola diklat', 'delete' => 'Hapus permanen diklat'] as $action => $description) {
            DB::table('permissions')->insertOrIgnore([
                'code' => 'trainings.'.$action,
                'module' => 'trainings',
                'resource_kind' => 'trainings',
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
