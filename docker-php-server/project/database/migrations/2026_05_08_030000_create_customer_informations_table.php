<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_informations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('agency_name', 500)->nullable();
            $table->boolean('site_type_village')->default(false);
            $table->boolean('site_type_highrise')->default(false);
            $table->boolean('site_type_factory')->default(false);
            $table->boolean('site_type_condo')->default(false);
            $table->boolean('site_type_other')->default(false);
            $table->string('site_type_other_text', 255)->nullable();
            $table->text('address')->nullable();
            $table->string('employer_representative_name', 255)->nullable();
            $table->string('contact_number', 100)->nullable();
            $table->json('manpower_payload')->nullable();
            $table->json('special_positions_payload')->nullable();
            $table->json('equipment_payload')->nullable();
            $table->string('agency_map_filename', 500)->nullable();
            $table->string('surveyed_by', 500)->nullable();
            $table->date('surveyed_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_informations');
    }
};
