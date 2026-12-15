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
        Schema::create('guards', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->default(0);
            $table->integer('guard_id')->default(0);
            $table->integer('guard_type')->default(0);
            $table->string('gender')->nullable();
            $table->string('language')->nullable();
            $table->date('join_date')->nullable();
            $table->date('dob')->nullable();
            $table->float('height')->default(0);
            $table->float('weight')->default(0);
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('zip_code')->nullable();
            $table->string('address')->nullable();
            $table->string('document')->nullable();
            $table->string('notes')->nullable();
            $table->text('availability')->nullable();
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
        Schema::dropIfExists('guards');
    }
};
