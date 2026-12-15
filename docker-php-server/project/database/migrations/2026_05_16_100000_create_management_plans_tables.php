<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('management_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();

            $table->boolean('cat_quality_policy')->default(false);
            $table->boolean('cat_risk_management')->default(false);
            $table->boolean('cat_change_support')->default(false);

            $table->string('objective', 500)->nullable();
            $table->string('department_unit', 255)->nullable();
            $table->string('indicator_1', 500)->nullable();
            $table->string('indicator_2', 500)->nullable();
            $table->string('goal_1', 255)->nullable();
            $table->string('goal_2', 255)->nullable();

            $table->timestamps();
        });

        Schema::create('management_plan_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('management_plan_id')->constrained('management_plans')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('action_methods')->nullable();
            $table->string('responsible_person', 255)->nullable();
            $table->string('budget', 255)->nullable();
            $table->json('timeline')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('management_plan_tasks');
        Schema::dropIfExists('management_plans');
    }
};
