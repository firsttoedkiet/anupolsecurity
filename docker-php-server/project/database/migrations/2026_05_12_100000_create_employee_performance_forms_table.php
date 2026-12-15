<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_performance_forms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('full_name', 255)->nullable();
            $table->string('employee_code', 100)->nullable();
            $table->string('education', 255)->nullable();
            $table->string('position', 255)->nullable();
            $table->string('department', 255)->nullable();
            $table->date('job_start_date')->nullable();
            $table->string('supervisor_name', 255)->nullable();
            $table->date('probation_from')->nullable();
            $table->date('probation_to')->nullable();
            $table->date('probation_end_date')->nullable();
            $table->date('permanent_appointment_scheduled_date')->nullable();
            $table->unsignedTinyInteger('criteria_total_score')->nullable();
            $table->char('criteria_grade', 1)->nullable();
            $table->json('evaluation_data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_performance_forms');
    }
};
