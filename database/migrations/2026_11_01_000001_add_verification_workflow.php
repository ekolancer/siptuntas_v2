<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('findings', function (Blueprint $table) {
            $table->string('workflow_stage', 40)->default('awaiting_evidence');
        });
        Schema::table('review_items', function (Blueprint $table) {
            $table->text('improvement_guidance')->nullable();
        });
        Schema::create('finding_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finding_id')->constrained()->restrictOnDelete();
            $table->foreignId('submission_id')->constrained('evidence_submissions')->restrictOnDelete();
            $table->foreignId('review_id')->constrained('review_batches')->restrictOnDelete();
            $table->foreignId('finalization_id')->nullable()->constrained('finalization_batches')->restrictOnDelete();
            $table->string('destination', 20);
            $table->text('reason');
            $table->json('recommendation_ids');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at');
        });
        DB::table('findings')->whereNotNull('current_submission_id')->update(['workflow_stage' => 'awaiting_verification']);
        DB::table('findings')->whereNotNull('current_review_id')->update(['workflow_stage' => 'awaiting_validation']);
        DB::table('findings')->whereNotNull('current_finalization_id')->where('business_status', 'SS')->update(['workflow_stage' => 'completed']);
        DB::table('findings')->whereNotNull('current_finalization_id')->where('business_status', 'BSS')->update(['workflow_stage' => 'pic_revision']);
    }

    public function down(): void
    {
        Schema::dropIfExists('finding_returns');
        Schema::table('review_items', fn (Blueprint $table) => $table->dropColumn('improvement_guidance'));
        Schema::table('findings', fn (Blueprint $table) => $table->dropColumn('workflow_stage'));
    }
};
