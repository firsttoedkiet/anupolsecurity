<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->default(0);
            $table->foreignId('assessment_form_id')->constrained()->onDelete('cascade');
            $table->unsignedBigInteger('appraisee_id')->comment('ผู้ถูกประเมิน');
            $table->unsignedBigInteger('appraiser_id')->comment('ผู้ทำการประเมิน');
            $table->string('position')->nullable();
            $table->date('assessment_date');
            $table->text('strengths')->nullable()->comment('จุดเด่น');
            $table->text('weaknesses')->nullable()->comment('จุดบกพร่อง');
            $table->text('areas_for_development')->nullable()->comment('ควรพัฒนา');
            $table->timestamps();

            $table->foreign('appraisee_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('appraiser_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('assessments');
    }
};
