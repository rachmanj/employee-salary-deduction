<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deductions', function (Blueprint $table) {
            $table->foreignId('deduction_import_id')
                ->nullable()
                ->after('created_by')
                ->constrained('deduction_imports')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('deductions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deduction_import_id');
        });
    }
};
