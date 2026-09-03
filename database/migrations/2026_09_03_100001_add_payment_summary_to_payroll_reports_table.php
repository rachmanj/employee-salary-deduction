<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_reports', function (Blueprint $table) {
            $table->decimal('payment_total', 18, 2)->nullable()->after('report_format');
            $table->decimal('salary_total', 18, 2)->nullable()->after('payment_total');
            $table->decimal('payment_difference', 18, 2)->nullable()->after('salary_total');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_reports', function (Blueprint $table) {
            $table->dropColumn(['payment_total', 'salary_total', 'payment_difference']);
        });
    }
};
