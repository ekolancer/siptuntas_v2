<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recommendations', function (Blueprint $table) {
            $table->unsignedBigInteger('current_submission_id')->nullable()->index();
            $table->unsignedBigInteger('current_review_id')->nullable()->index();
            $table->unsignedBigInteger('current_finalization_id')->nullable()->index();
            $table->string('business_status', 10)->default('BTL');
            $table->string('workflow_stage', 40)->default('awaiting_evidence');
        });
        Schema::table('assessment_invalidations', function (Blueprint $table) {
            $table->unsignedBigInteger('recommendation_id')->nullable()->index();
        });
        DB::table('recommendations')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $rec) {
                $finding = DB::table('findings')->where('id', $rec->finding_id)->first();
                if (! $finding) {
                    continue;
                }
                $state = [];
                foreach (['submission' => ['submission_items', 'submission_id'], 'review' => ['review_items', 'review_batch_id'], 'finalization' => ['finalization_items', 'finalization_batch_id']] as $kind => [$table, $foreign]) {
                    $pointer = 'current_'.$kind.'_id';
                    if ($finding->$pointer && DB::table($table)->where($foreign, $finding->$pointer)->where('recommendation_id', $rec->id)->where('recommendation_version', $rec->content_version)->exists()) {
                        $state[$pointer] = $finding->$pointer;
                    }
                }
                $final = isset($state['current_finalization_id']) ? DB::table('finalization_items')->where('finalization_batch_id', $state['current_finalization_id'])->where('recommendation_id', $rec->id)->first() : null;
                $historical = DB::table('historical_import_recommendations')->where('recommendation_id', $rec->id)->first();
                $state['business_status'] = $final->final_status ?? ($historical->source_status ?? 'BTL');
                $state['workflow_stage'] = $state['business_status'] === 'SS' ? 'completed' : (isset($state['current_review_id']) ? $finding->workflow_stage : (isset($state['current_submission_id']) ? 'awaiting_verification' : 'awaiting_evidence'));
                DB::table('recommendations')->where('id', $rec->id)->update($state);
            }
        });
    }

    public function down(): void
    {
        Schema::table('assessment_invalidations', fn (Blueprint $table) => $table->dropColumn('recommendation_id'));
        Schema::table('recommendations', fn (Blueprint $table) => $table->dropColumn(['current_submission_id', 'current_review_id', 'current_finalization_id', 'business_status', 'workflow_stage']));
    }
};
