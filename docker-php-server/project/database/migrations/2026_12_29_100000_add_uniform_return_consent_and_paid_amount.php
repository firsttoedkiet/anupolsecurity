<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('uniform_returns', function (Blueprint $table) {
            if (!Schema::hasColumn('uniform_returns', 'employee_agreed_by')) {
                $table->unsignedBigInteger('employee_agreed_by')->nullable();
            }
            if (!Schema::hasColumn('uniform_returns', 'employee_agreement_proof')) {
                $table->string('employee_agreement_proof')->nullable();
            }
            if (!Schema::hasColumn('uniform_returns', 'finance_paid_amount')) {
                $table->decimal('finance_paid_amount', 12, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('uniform_returns', function (Blueprint $table) {
            $table->dropColumn(['employee_agreed_by', 'employee_agreement_proof', 'finance_paid_amount']);
        });
    }
};
