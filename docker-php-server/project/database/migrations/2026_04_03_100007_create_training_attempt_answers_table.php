<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_attempt_id')->constrained('training_attempts')->cascadeOnDelete();
            $table->foreignId('training_question_id')->constrained('training_questions')->cascadeOnDelete();
            $table->json('answer_payload')->nullable();
            $table->decimal('points_awarded', 10, 2)->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->unsignedBigInteger('graded_by')->nullable();
            $table->timestamps();

            $table->unique(['training_attempt_id', 'training_question_id'], 'ta_answer_q_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_attempt_answers');
    }
};
