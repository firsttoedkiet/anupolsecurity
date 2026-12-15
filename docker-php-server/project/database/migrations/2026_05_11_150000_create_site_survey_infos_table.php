<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_survey_infos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('establishment_name', 255)->nullable();
            $table->date('survey_date')->nullable();
            $table->text('location')->nullable();
            $table->string('employer_representative', 255)->nullable();
            $table->string('representative_phone', 64)->nullable();
            $table->string('contact_person', 255)->nullable();
            $table->string('contact_phone', 64)->nullable();
            $table->string('establishment_type', 500)->nullable();
            $table->string('area_size', 500)->nullable();
            $table->text('building_percentage_info')->nullable();
            $table->text('entrance_exit_info')->nullable();
            $table->text('restricted_areas')->nullable();
            $table->string('fence_wall_details', 500)->nullable();
            $table->string('building_count', 500)->nullable();
            $table->string('energy_source', 500)->nullable();
            $table->string('resident_employee_count', 500)->nullable();
            $table->string('security_guard_count', 500)->nullable();
            $table->string('property_loss_history', 500)->nullable();
            $table->string('internal_construction_status', 500)->nullable();
            $table->text('external_connection_details')->nullable();
            $table->text('local_influence_impact')->nullable();
            $table->text('establishment_policy')->nullable();
            $table->text('barrier_use')->nullable();
            $table->text('lighting')->nullable();
            $table->text('communication')->nullable();
            $table->text('alarm_system')->nullable();
            $table->text('training_focus')->nullable();
            $table->text('person_vehicle_control')->nullable();
            $table->text('inspection_measures')->nullable();
            $table->text('record_keeping')->nullable();
            $table->text('vulnerable_points')->nullable();
            $table->string('location_map_path', 512)->nullable();
            $table->string('surveyor_name', 255)->nullable();
            $table->string('surveyor_signature_image', 512)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_survey_infos');
    }
};
