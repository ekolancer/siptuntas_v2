<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finalization_items', function (Blueprint $table) {
            $table->unsignedInteger('sla_pic_days')->nullable();
            $table->json('sla_thresholds')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('finalization_items', function (Blueprint $table) {
            $table->dropColumn(['sla_pic_days', 'sla_thresholds']);
        });
    }
};
