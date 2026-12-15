<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_question_id')->constrained('training_questions')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('label');
            $table->boolean('is_correct')->default(false);
            $table->timestamps();

            $table->index(['training_question_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_question_options');
    }
};
