<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_enrollment_id')->constrained('training_enrollments')->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt_no')->default(1);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('time_spent_seconds')->nullable();
            $table->decimal('score_percent', 5, 2)->nullable()->comment('0-100');
            $table->decimal('score_awarded', 10, 2)->nullable();
            $table->decimal('score_max', 10, 2)->nullable();
            $table->boolean('passed')->nullable();
            $table->string('state', 30)->default('in_progress')
                ->comment('in_progress|submitted|pending_manual_grading|graded');
            $table->json('snapshot')->nullable()->comment('question_order, option_shuffle_map');
            $table->timestamps();

            $table->index(['training_enrollment_id', 'attempt_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_attempts');
    }
};
