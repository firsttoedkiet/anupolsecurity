<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('satisfaction_assessment_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('satisfaction_assessment_id');
            $table->unsignedBigInteger('satisfaction_assessment_form_item_id');
            $table->unsignedBigInteger('satisfaction_assessment_form_rating_level_id')->nullable();
            $table->integer('score')->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->foreign('satisfaction_assessment_id', 'sa_result_assessment_fk')
                ->references('id')->on('satisfaction_assessments')->onDelete('cascade');
            $table->foreign('satisfaction_assessment_form_item_id', 'sa_result_item_fk')
                ->references('id')->on('satisfaction_assessment_form_items')->onDelete('cascade');
            $table->foreign('satisfaction_assessment_form_rating_level_id', 'sa_result_rating_fk')
                ->references('id')->on('satisfaction_assessment_form_rating_levels')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('satisfaction_assessment_results');
    }
};
