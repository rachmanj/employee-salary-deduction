<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_report_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_report_id')->constrained()->cascadeOnDelete();
            $table->string('project_code', 20);
            $table->string('classification', 50);
            $table->decimal('salary', 18, 2)->default(0);
            $table->decimal('compensation', 18, 2)->nullable();
            $table->decimal('tax', 18, 2)->nullable();
            $table->decimal('total', 18, 2)->default(0);
            $table->boolean('is_subtotal')->default(false);
            $table->timestamps();

            $table->index(['payroll_report_id', 'project_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_report_lines');
    }
};
