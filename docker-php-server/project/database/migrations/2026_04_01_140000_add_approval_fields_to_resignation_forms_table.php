<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resignation_forms', function (Blueprint $table) {
            $table->date('operations_staff_signed_date')->nullable()->after('managing_director_signature');
            $table->date('operations_manager_signed_date')->nullable()->after('operations_staff_signed_date');
            $table->date('hr_work_start_date')->nullable()->after('operations_manager_signed_date');
            $table->unsignedSmallInteger('hr_tenure_years')->nullable()->after('hr_work_start_date');
            $table->unsignedTinyInteger('hr_tenure_months')->nullable()->after('hr_tenure_years');
            $table->unsignedTinyInteger('hr_tenure_days')->nullable()->after('hr_tenure_months');
            $table->text('hr_resignation_reason_note')->nullable()->after('hr_tenure_days');
            $table->date('hr_signed_date')->nullable()->after('hr_resignation_reason_note');
            $table->decimal('finance_advance_amount', 15, 2)->nullable()->after('hr_signed_date');
            $table->decimal('finance_uniform_cost', 15, 2)->nullable()->after('finance_advance_amount');
            $table->string('finance_violation_deduction', 255)->nullable()->after('finance_uniform_cost');
            $table->string('finance_other_note', 255)->nullable()->after('finance_violation_deduction');
            $table->date('finance_signed_date')->nullable()->after('finance_other_note');
            $table->string('md_approval_status', 20)->nullable()->after('finance_signed_date');
            $table->date('md_signed_date')->nullable()->after('md_approval_status');
        });
    }

    public function down(): void
    {
        Schema::table('resignation_forms', function (Blueprint $table) {
            $table->dropColumn([
                'operations_staff_signed_date',
                'operations_manager_signed_date',
                'hr_work_start_date',
                'hr_tenure_years',
                'hr_tenure_months',
                'hr_tenure_days',
                'hr_resignation_reason_note',
                'hr_signed_date',
                'finance_advance_amount',
                'finance_uniform_cost',
                'finance_violation_deduction',
                'finance_other_note',
                'finance_signed_date',
                'md_approval_status',
                'md_signed_date',
            ]);
        });
    }
};
