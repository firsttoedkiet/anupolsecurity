<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calibration_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('department', 500)->nullable();
            $table->string('page_no', 100)->nullable();
            $table->string('equipment_type', 500)->nullable();
            $table->string('equipment_name', 500)->nullable();
            $table->json('rows');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calibration_histories');
    }
};
