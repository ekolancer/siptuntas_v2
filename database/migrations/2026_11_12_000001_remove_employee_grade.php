<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function ($table) {
            $table->dropColumn('grade');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function ($table) {
            $table->string('grade')->nullable();
        });
    }
};
