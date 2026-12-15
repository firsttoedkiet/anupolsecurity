<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permanent_employee_registers', function (Blueprint $table) {
            $table->id();
            $table->integer('parent_id')->nullable()->index();
            $table->date('date_joined');
            $table->string('employee_code', 64);
            $table->string('full_name');
            $table->text('domicile')->nullable();
            $table->string('national_id', 13)->nullable();
            $table->string('position_department')->nullable();
            $table->string('work_unit')->nullable();
            $table->string('phone', 64)->nullable();
            $table->date('date_left')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permanent_employee_registers');
    }
};
