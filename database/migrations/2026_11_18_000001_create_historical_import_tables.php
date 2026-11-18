<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historical_import_batches', function (Blueprint $table) {
            $table->id();
            $table->char('digest', 64);
            $table->date('cutoff_date');
            $table->foreignId('imported_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('report_count');
            $table->unsignedInteger('finding_count');
            $table->unsignedInteger('recommendation_count');
            $table->json('source_metadata');
            $table->timestampTz('imported_at');
            $table->timestampsTz();
            $table->unique(['digest', 'cutoff_date']);
        });

        DB::table('permissions')->insertOrIgnore([
            'code' => 'reports.historical_import', 'module' => 'reports',
            'description' => 'historical_import reports', 'resource_kind' => 'reports',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Schema::create('historical_import_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('historical_import_batches')->restrictOnDelete();
            $table->foreignId('audit_report_id')->constrained()->restrictOnDelete();
            $table->foreignId('finding_id')->constrained()->restrictOnDelete();
            $table->foreignId('recommendation_id')->constrained()->restrictOnDelete();
            $table->string('source_report_id', 100);
            $table->string('source_namespace', 10);
            $table->string('source_finding_id', 100);
            $table->string('source_recommendation_id', 100);
            $table->string('source_status', 10);
            $table->date('cutoff_date');
            $table->decimal('followup_amount', 24, 2)->nullable();
            $table->text('evidence_link')->nullable();
            $table->text('source_note')->nullable();
            $table->timestampsTz();
            $table->unique(['source_namespace', 'source_report_id', 'source_finding_id', 'source_recommendation_id'], 'historical_source_identity');
            $table->index(['cutoff_date', 'source_status']);
        });
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('code', 'reports.historical_import')->value('id');
        if ($permissionId) {
            DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
        Schema::dropIfExists('historical_import_recommendations');
        Schema::dropIfExists('historical_import_batches');
    }
};
