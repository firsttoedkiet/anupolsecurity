<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('objective_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->text('quality_objective');
            $table->string('department', 500);
            $table->string('indicator_1', 500)->nullable();
            $table->string('target_1', 500)->nullable();
            $table->string('indicator_2', 500)->nullable();
            $table->string('target_2', 500)->nullable();
            $table->unsignedTinyInteger('chart_source_sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('objective_report_performance_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('objective_report_id')->constrained('objective_reports')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('item_label', 500);
            for ($m = 1; $m <= 12; $m++) {
                $col = sprintf('month_%02d', $m);
                $table->decimal($col, 12, 2)->nullable();
            }
            $table->timestamps();
        });

        Schema::create('objective_report_analysis_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('objective_report_id')->constrained('objective_reports')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('root_cause_analysis')->nullable();
            $table->text('corrective_action')->nullable();
            $table->string('responsible_person', 255)->nullable();
            $table->date('target_completion_date')->nullable();
            $table->date('actual_completion_date')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('objective_report_analysis_rows');
        Schema::dropIfExists('objective_report_performance_rows');
        Schema::dropIfExists('objective_reports');
    }
};
