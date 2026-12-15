<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pay_rolls', function (Blueprint $table) {
            if (!Schema::hasColumn('pay_rolls', 'slip_position_allowance')) {
                $table->decimal('slip_position_allowance', 10, 2)->default(0)->after('salary');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_holiday_pay')) {
                $table->decimal('slip_holiday_pay', 10, 2)->default(0)->after('slip_position_allowance');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_welfare')) {
                $table->decimal('slip_welfare', 10, 2)->default(0)->after('slip_holiday_pay');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_bonus')) {
                $table->decimal('slip_bonus', 10, 2)->default(0)->after('slip_welfare');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_extra_earnings')) {
                $table->json('slip_extra_earnings')->nullable()->after('slip_bonus');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_absence_deduction')) {
                $table->decimal('slip_absence_deduction', 10, 2)->default(0)->after('slip_extra_earnings');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_loan_deduction')) {
                $table->decimal('slip_loan_deduction', 10, 2)->default(0)->after('slip_absence_deduction');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_extra_deductions')) {
                $table->json('slip_extra_deductions')->nullable()->after('slip_loan_deduction');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pay_rolls', function (Blueprint $table) {
            foreach ([
                'slip_position_allowance',
                'slip_holiday_pay',
                'slip_welfare',
                'slip_bonus',
                'slip_extra_earnings',
                'slip_absence_deduction',
                'slip_loan_deduction',
                'slip_extra_deductions',
            ] as $col) {
                if (Schema::hasColumn('pay_rolls', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
