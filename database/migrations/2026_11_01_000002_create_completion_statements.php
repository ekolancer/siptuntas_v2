<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('completion_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_report_id')->constrained()->restrictOnDelete();
            $table->foreignId('file_asset_id')->constrained()->restrictOnDelete();
            $table->string('completion_fingerprint', 64);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('uploaded_at');
            $table->timestampTz('invalidated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('completion_statements');
    }
};
