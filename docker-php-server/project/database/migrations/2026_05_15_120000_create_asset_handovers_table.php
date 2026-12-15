<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_handovers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->index();
            $table->string('customer_name', 500);
            $table->date('cancellation_date');
            $table->time('cancellation_time')->nullable();
            $table->string('employee_name', 255);
            $table->string('employee_position', 255);
            $table->string('company_name', 500);
            $table->string('department_unit', 500);
            $table->string('receiver_officer_name', 255);
            $table->string('receiver_officer_position', 255);
            $table->string('disclaimer_company_name', 500);
            $table->string('employer_rep_name', 255)->nullable();
            $table->string('employer_rep_position', 255)->nullable();
            $table->date('employer_rep_date')->nullable();
            $table->string('contractor_rep_name', 255)->nullable();
            $table->string('contractor_rep_position', 255)->nullable();
            $table->date('contractor_rep_date')->nullable();
            $table->text('additional_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_handovers');
    }
};
