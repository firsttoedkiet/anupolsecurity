<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_descriptions', function (Blueprint $table) {
            $table->id();
            $table->string('position');
            $table->string('superior')->nullable();
            $table->string('subordinates')->nullable();
            $table->json('responsibilities')->nullable();
            $table->json('qualifications')->nullable();
            $table->json('essential_abilities')->nullable();
            $table->string('prepared_by_name')->nullable();
            $table->string('reviewed_by_name')->nullable();
            $table->string('approved_by_name')->nullable();
            $table->string('acknowledged_by_name')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_descriptions');
    }
};
