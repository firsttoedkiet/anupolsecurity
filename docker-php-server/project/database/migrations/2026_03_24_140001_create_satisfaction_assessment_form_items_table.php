<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('satisfaction_assessment_form_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('satisfaction_assessment_form_id');
            $table->foreign('satisfaction_assessment_form_id', 'sa_form_items_form_id_fk')
                ->references('id')->on('satisfaction_assessment_forms')->onDelete('cascade');
            $table->integer('sort_order')->default(0);
            $table->string('title');
            $table->string('title_en')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('satisfaction_assessment_form_items');
    }
};
