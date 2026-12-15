<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_course_id')->constrained('training_courses')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('type', 30)->comment('multiple_choice|multiple_select|true_false|text');
            $table->text('question_text');
            $table->unsignedSmallInteger('points')->default(1);
            $table->string('text_grading_mode', 10)->nullable()->comment('auto|manual for text type');
            $table->text('correct_answer')->nullable();
            $table->boolean('case_sensitive')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['training_course_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_questions');
    }
};
