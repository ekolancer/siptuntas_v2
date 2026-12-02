<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = true;

    public function up(): void
    {
        $conflicts = DB::table('findings')->select('audit_report_id')->groupBy('audit_report_id')->havingRaw('COUNT(DISTINCT audited_unit_id) > 1')->exists();
        if ($conflicts) {
            throw new RuntimeException('Migrasi dihentikan: terdapat laporan dengan lebih dari satu unit kerja. Rekonsiliasi unit laporan sebelum migrasi.');
        }
        if (DB::table('findings')->whereNull('audited_unit_id')->exists()) {
            throw new RuntimeException('Migrasi dihentikan: terdapat temuan tanpa unit kerja. Lengkapi unit temuan sebelum migrasi.');
        }
        $emptyReports = DB::table('audit_reports')->whereNotExists(function ($query) {
            $query->selectRaw('1')->from('findings')->whereColumn('findings.audit_report_id', 'audit_reports.id');
        })->exists();
        if ($emptyReports) {
            throw new RuntimeException('Migrasi dihentikan: terdapat laporan tanpa temuan untuk pemetaan unit. Tentukan unit audit sebelum migrasi.');
        }
        Schema::table('audit_reports', function (Blueprint $table) {
            $table->foreignId('audited_unit_id')->nullable()->after('source')->constrained('organizational_units')->restrictOnDelete();
            $table->index('audited_unit_id');
        });
        DB::statement('UPDATE audit_reports SET audited_unit_id = (SELECT MIN(audited_unit_id) FROM findings WHERE findings.audit_report_id = audit_reports.id)');
        if (DB::table('audit_reports')->whereNull('audited_unit_id')->exists()) {
            throw new RuntimeException('Migrasi dihentikan: ada laporan tanpa temuan/unit kerja. Lengkapi unitnya sebelum migrasi.');
        }
        Schema::create('verifier_teams', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });
        Schema::create('verifier_team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('verifier_team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestampsTz();
            $table->unique(['verifier_team_id', 'user_id']);
        });
        Schema::create('verifier_team_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('verifier_team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organizational_unit_id')->unique()->constrained()->restrictOnDelete();
            $table->timestampsTz();
            $table->unique(['verifier_team_id', 'organizational_unit_id']);
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE user_access_assignments DROP CONSTRAINT assignment_scope_valid');
            DB::statement("ALTER TABLE user_access_assignments ADD CONSTRAINT assignment_scope_valid CHECK ((scope_type = 'global' AND scope_unit_id IS NULL) OR (scope_type = 'verifier_team' AND scope_unit_id IS NULL) OR (scope_type IN ('audited_eselon1','audited_eselon2','handling_inspectorate') AND scope_unit_id IS NOT NULL))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            if (DB::table('user_access_assignments')->where('scope_type', 'verifier_team')->exists()) {
                throw new RuntimeException('Scope tim masih digunakan.');
            }
            DB::statement('ALTER TABLE user_access_assignments DROP CONSTRAINT assignment_scope_valid');
            DB::statement("ALTER TABLE user_access_assignments ADD CONSTRAINT assignment_scope_valid CHECK ((scope_type = 'global' AND scope_unit_id IS NULL) OR (scope_type IN ('audited_eselon1','audited_eselon2','handling_inspectorate') AND scope_unit_id IS NOT NULL))");
        }
        Schema::dropIfExists('verifier_team_units');
        Schema::dropIfExists('verifier_team_members');
        Schema::dropIfExists('verifier_teams');
        Schema::table('audit_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('audited_unit_id');
        });
    }
};
