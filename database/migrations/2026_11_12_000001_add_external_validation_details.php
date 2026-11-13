<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finalization_batches', function (Blueprint $table) {
            $table->string('decision_source', 20)->default('verifier')->after('review_batch_id');
            $table->date('external_result_date')->nullable()->after('decision_source');
            $table->string('external_result_reference', 255)->nullable()->after('external_result_date');
        });
    }

    public function down(): void
    {
        Schema::table('finalization_batches', function (Blueprint $table) {
            $table->dropColumn(['decision_source', 'external_result_date', 'external_result_reference']);
        });
    }
};
