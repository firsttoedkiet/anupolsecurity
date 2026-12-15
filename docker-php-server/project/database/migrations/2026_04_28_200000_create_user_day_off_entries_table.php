<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_day_off_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('entry_type', 16); // single | range
            $table->date('off_date')->nullable();
            $table->date('range_start')->nullable();
            $table->date('range_end')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index(['parent_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_day_off_entries');
    }
};
