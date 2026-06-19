<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('payroll_report_lines')->where('is_subtotal', true)->delete();

        Schema::table('payroll_report_lines', function (Blueprint $table) {
            $table->dropColumn('is_subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_report_lines', function (Blueprint $table) {
            $table->boolean('is_subtotal')->default(false)->after('total');
        });
    }
};
