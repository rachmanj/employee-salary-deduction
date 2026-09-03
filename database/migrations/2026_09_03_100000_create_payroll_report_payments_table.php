<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_report_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_report_id')->constrained()->cascadeOnDelete();
            $table->string('group', 10);
            $table->string('label', 100)->nullable();
            $table->string('account_number', 30)->nullable();
            $table->decimal('amount', 18, 2)->nullable();
            $table->boolean('is_total')->default(false);
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();

            $table->index('payroll_report_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_report_payments');
    }
};
