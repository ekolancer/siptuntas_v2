<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_reports', function (Blueprint $table) {
            $table->string('title', 512)->change();
            $table->string('normalized_title', 512)->change();
        });
        Schema::table('findings', function (Blueprint $table) {
            $table->string('title', 512)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('audit_reports')->whereRaw('LENGTH(title) > 255 OR LENGTH(normalized_title) > 255')->exists()
            || DB::table('findings')->whereRaw('LENGTH(title) > 255')->exists()) {
            throw new RuntimeException('Cannot shrink title columns: titles longer than 255 characters exist.');
        }

        Schema::table('audit_reports', function (Blueprint $table) {
            $table->string('title', 255)->change();
            $table->string('normalized_title', 255)->change();
        });
        Schema::table('findings', function (Blueprint $table) {
            $table->string('title', 255)->change();
        });
    }
};
