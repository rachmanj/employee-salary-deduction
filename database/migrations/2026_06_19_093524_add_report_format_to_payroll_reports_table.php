<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_reports', function (Blueprint $table) {
            $table->string('report_format', 30)->default('project_by_klasifikasi')->after('uploaded_at');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_reports', function (Blueprint $table) {
            $table->dropColumn('report_format');
        });
    }
};
