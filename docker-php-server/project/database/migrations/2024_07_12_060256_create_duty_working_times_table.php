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
        Schema::create('duty_working_times', function (Blueprint $table) {
            $table->id();
            $table->string('parent_id');
            $table->unsignedBigInteger('duty_time_id')->nullable();
            $table->unsignedBigInteger('duty_type')->nullable();
            $table->string('day')->nullable();
            $table->string('from_time')->nullable();
            $table->string('to_time')->nullable();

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
        Schema::dropIfExists('duty_working_times');
    }
};
