<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['file_assets', 'submission_attachments', 'completion_statements', 'export_jobs'] as $table) {
            Schema::table($table, function (Blueprint $schema) {
                $schema->uuid('public_id')->nullable()->unique();
            });

            DB::table($table)->select('id')->whereNull('public_id')->chunkById(500, function ($rows) use ($table) {
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->id)->update(['public_id' => (string) Str::uuid()]);
                }
            });

            Schema::table($table, function (Blueprint $schema) {
                $schema->uuid('public_id')->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['file_assets', 'submission_attachments', 'completion_statements', 'export_jobs'] as $table) {
            Schema::table($table, function (Blueprint $schema) {
                $schema->dropUnique(['public_id']);
                $schema->dropColumn('public_id');
            });
        }
    }
};
