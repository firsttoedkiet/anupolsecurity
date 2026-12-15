<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guard_inspection_reports', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->nullable()->index();
            $table->string('operations_officer')->nullable();
            $table->string('area')->nullable();
            $table->date('inspection_date')->nullable();
            $table->timestamps();
        });

        Schema::create('guard_inspection_report_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guard_inspection_report_id')->constrained('guard_inspection_reports')->onDelete('cascade');
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('unit_name')->nullable();
            $table->string('time_in', 64)->nullable();
            $table->string('time_out', 64)->nullable();
            $table->text('guard_names')->nullable();
            $table->string('check_hair', 255)->nullable();
            $table->string('check_uniform', 255)->nullable();
            $table->string('check_unit_equipment', 255)->nullable();
            $table->string('check_duties', 255)->nullable();
            $table->text('guard_signature')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guard_inspection_report_rows');
        Schema::dropIfExists('guard_inspection_reports');
    }
};
