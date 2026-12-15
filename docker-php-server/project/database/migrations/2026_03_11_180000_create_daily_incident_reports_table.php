<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('daily_incident_reports', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->nullable();
            $table->integer('guard_id')->nullable();
            $table->date('report_date')->nullable();
            $table->string('unit_name')->nullable();
            $table->string('recipient')->nullable();
            $table->string('reporter_name')->nullable();
            $table->string('reporter_position')->nullable();
            $table->string('duty_start_time')->nullable();
            $table->string('duty_end_time')->nullable();
            $table->text('staff_names')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_incident_report_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_incident_report_id')->constrained()->onDelete('cascade');
            $table->integer('sort_order')->default(0);
            $table->date('incident_date')->nullable();
            $table->string('incident_time')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('daily_incident_report_entries');
        Schema::dropIfExists('daily_incident_reports');
    }
};
