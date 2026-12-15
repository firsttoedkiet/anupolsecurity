<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * แบบบันทึกรายงานเหตุการณ์ผิดปกติ
     */
    public function up(): void
    {
        Schema::create('abnormal_incident_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();

            $table->date('report_date');
            $table->string('recipient', 500)->nullable();
            $table->string('reporter_title', 20);
            $table->string('reporter_name', 255);
            $table->string('department', 500)->default('หน่วยงานรักษาความปลอดภัย');
            $table->string('building_area', 500);

            $table->date('incident_date');
            $table->string('incident_time', 32);
            $table->string('incident_location', 500);
            $table->text('incident_details');

            $table->text('attachments_description')->nullable();
            $table->text('damage_info')->nullable();
            $table->text('preliminary_action')->nullable();
            $table->text('future_action')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abnormal_incident_reports');
    }
};
