<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('register_of_purposes', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->nullable()->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->text('policy_objective_risk');
            $table->text('kpi_indicator');
            $table->string('target', 64)->nullable();
            $table->string('measurement_period', 255)->nullable();
            $table->string('responsible_department', 255)->nullable();
            $table->text('action_plan')->nullable();
            $table->text('performance')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('register_of_purposes');
    }
};
