<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personnel_development_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('plan_year', 50)->nullable();
            $table->string('revision_no', 100)->nullable();
            $table->date('revision_date')->nullable();
            $table->string('hr_approver_name', 255)->nullable();
            $table->date('hr_approval_date')->nullable();
            $table->string('md_approver_name', 255)->nullable();
            $table->date('md_approval_date')->nullable();
            $table->json('rows')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel_development_plans');
    }
};
