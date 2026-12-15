<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_enrollments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->foreignId('training_course_id')->constrained('training_courses')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('recurrence_period', 32)->default('')->comment('empty=once, YYYY-MM or YYYY');
            $table->string('status', 20)->default('not_started')
                ->comment('not_started|in_progress|passed|failed|expired');
            $table->timestamp('expires_at')->nullable();
            $table->json('content_progress')->nullable();
            $table->unsignedBigInteger('last_attempt_id')->nullable();
            $table->timestamps();

            $table->unique(
                ['training_course_id', 'user_id', 'parent_id', 'recurrence_period'],
                'training_enrollment_period_unique'
            );
            $table->index(['parent_id', 'training_course_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_enrollments');
    }
};
