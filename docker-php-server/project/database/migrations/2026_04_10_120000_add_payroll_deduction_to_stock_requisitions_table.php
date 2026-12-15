<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->string('payroll_deduction_mode', 32)->default('full')->after('parent_id');
            $table->unsignedTinyInteger('payroll_deduction_installments')->default(1)->after('payroll_deduction_mode');
        });
    }

    public function down(): void
    {
        Schema::table('stock_requisitions', function (Blueprint $table) {
            $table->dropColumn(['payroll_deduction_mode', 'payroll_deduction_installments']);
        });
    }
};
