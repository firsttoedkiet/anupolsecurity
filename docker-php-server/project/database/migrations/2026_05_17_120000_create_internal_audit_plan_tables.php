<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_audit_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('fiscal_year_be', 80)->nullable();
            $table->string('prepared_date_display', 160)->nullable();
            $table->string('approved_date_display', 160)->nullable();
            $table->timestamps();
        });

        Schema::create('internal_audit_plan_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internal_audit_plan_id')->constrained('internal_audit_plans')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('internal_audit_plan_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('internal_audit_plan_group_id')->constrained('internal_audit_plan_groups')->cascadeOnDelete();
            $table->string('row_kind', 16);
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('department_area')->nullable();
            $table->json('months')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_audit_plan_rows');
        Schema::dropIfExists('internal_audit_plan_groups');
        Schema::dropIfExists('internal_audit_plans');
    }
};
