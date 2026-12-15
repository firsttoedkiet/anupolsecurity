<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('satisfaction_assessments', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->default(0);
            $table->unsignedBigInteger('satisfaction_assessment_form_id');
            $table->string('customer_name');
            $table->date('assessment_date');
            $table->integer('total_score')->default(0);
            $table->decimal('satisfaction_rate', 5, 2)->nullable();
            $table->string('grade', 5)->nullable();
            $table->text('suggestions')->nullable();
            $table->text('improvement_details')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('satisfaction_assessment_form_id', 'sa_form_id_fk')
                ->references('id')->on('satisfaction_assessment_forms')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('satisfaction_assessments');
    }
};
