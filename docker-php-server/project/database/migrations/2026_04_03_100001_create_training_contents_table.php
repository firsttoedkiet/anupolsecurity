<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_course_id')->constrained('training_courses')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('type', 20)->comment('video|pdf|image|text');
            $table->string('title')->nullable();
            $table->longText('body')->nullable();
            $table->string('media_path')->nullable();
            $table->string('external_url')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['training_course_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_contents');
    }
};
