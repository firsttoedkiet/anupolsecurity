<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_forms', function (Blueprint $table) {
            $table->id();
            $table->string('document_no', 50);
            $table->unsignedBigInteger('employee_user_id')->nullable();
            $table->string('employee_full_name');
            $table->string('employee_code', 100)->nullable();
            $table->string('position')->nullable();
            $table->string('department')->nullable();
            $table->string('phone', 100)->nullable();
            $table->date('document_date');
            $table->text('from_site')->nullable();
            $table->text('to_site')->nullable();
            $table->date('effective_date')->nullable();
            $table->text('notes')->nullable();
            $table->integer('parent_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('employee_user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_forms');
    }
};
