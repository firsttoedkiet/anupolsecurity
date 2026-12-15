<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_assessment_registers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('organization_unit', 500)->nullable();
            $table->date('prepared_reviewed_date')->nullable();
            $table->string('revision_no', 100)->nullable();
            $table->string('year_be', 50)->nullable();
            $table->string('approver_name', 255)->nullable();
            $table->json('rows')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_assessment_registers');
    }
};
