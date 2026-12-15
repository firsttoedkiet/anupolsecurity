<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('assessment_form_rating_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_form_id')->constrained()->onDelete('cascade');
            $table->integer('sort_order')->default(0);
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->integer('score')->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('assessment_form_rating_levels');
    }
};
