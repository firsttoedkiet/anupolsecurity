<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_registers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('review_number', 100)->nullable();
            $table->string('year', 50)->nullable();
            $table->string('prepared_by_name', 255)->nullable();
            $table->string('prepared_by_position', 255)->nullable();
            $table->string('approved_by_name', 255)->nullable();
            $table->string('approved_by_position', 255)->nullable();
            $table->json('rows')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_registers');
    }
};
