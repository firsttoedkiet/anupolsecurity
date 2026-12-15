<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_working_summaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('title', 255)->nullable();
            $table->unsignedTinyInteger('period_month');
            $table->unsignedSmallInteger('period_year_be');
            $table->string('period_half', 16);
            $table->json('footer_overrides')->nullable();
            $table->timestamps();

            $table->index(['parent_id', 'period_year_be', 'period_month', 'period_half'], 'ews_parent_period_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_working_summaries');
    }
};
