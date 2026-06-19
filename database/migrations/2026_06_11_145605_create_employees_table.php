<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->uuid('hero_employee_id')->nullable()->unique();
            $table->string('nik')->unique();
            $table->string('fullname');
            $table->string('position_name')->nullable();
            $table->string('department_name')->nullable();
            $table->string('project_code')->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
