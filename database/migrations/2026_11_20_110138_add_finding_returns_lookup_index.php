<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finding_returns', function (Blueprint $table) {
            $table->index(['finding_id', 'destination', 'id'], 'finding_returns_latest_lookup');
        });
    }

    public function down(): void
    {
        Schema::table('finding_returns', function (Blueprint $table) {
            $table->dropIndex('finding_returns_latest_lookup');
        });
    }
};
