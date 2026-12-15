<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->integer('client_id')->default(0);
            $table->string('reporter_institution_name')->nullable();
            $table->string('reporter_address')->nullable();
            $table->string('reporter_phone_number')->nullable();
            $table->string('incident_location')->nullable();
            $table->dateTime('date_time')->nullable();
            $table->integer('guard_id')->default(0);
            $table->integer('age')->default(0);
            $table->string('gender')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('incident_no')->nullable();
            $table->text('incident_occurred_reason')->nullable();
            $table->text('incident_occurred_place')->nullable();
            $table->string('occupation')->nullable();
            $table->text('injury_or_damage_note')->nullable();
            $table->text('conversion_with_person')->nullable();
            $table->text('incident_photos')->nullable();
            $table->integer('parent_id')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('incidents');
    }
};
