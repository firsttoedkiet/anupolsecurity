<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resignation_forms', function (Blueprint $table) {
            $table->id();
            $table->string('form_no', 50);
            $table->unsignedBigInteger('employee_user_id')->nullable();
            $table->string('title_prefix', 10);
            $table->string('full_name');
            $table->string('employee_code', 100)->nullable();
            $table->string('position')->nullable();
            $table->string('department')->nullable();
            $table->string('phone', 100)->nullable();
            $table->date('form_date');
            $table->date('resign_effective_date');
            $table->text('resignation_reason')->nullable();
            $table->integer('parent_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('employee_user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resignation_forms');
    }
};
