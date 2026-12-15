<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pay_rolls', function (Blueprint $table) {
            if (!Schema::hasColumn('pay_rolls', 'payment_date')) {
                $table->date('payment_date')->nullable()->after('end_date');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_work_unit')) {
                $table->string('slip_work_unit', 255)->nullable()->after('payment_date');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_night_shift_allowance')) {
                $table->decimal('slip_night_shift_allowance', 10, 2)->default(0)->after('slip_bonus');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_diligence_allowance')) {
                $table->decimal('slip_diligence_allowance', 10, 2)->default(0)->after('slip_night_shift_allowance');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_travel_allowance')) {
                $table->decimal('slip_travel_allowance', 10, 2)->default(0)->after('slip_diligence_allowance');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_housing_deduction')) {
                $table->decimal('slip_housing_deduction', 10, 2)->default(0)->after('slip_absence_deduction');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_ytd_income')) {
                $table->decimal('slip_ytd_income', 12, 2)->nullable()->after('slip_extra_deductions');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_ytd_tax')) {
                $table->decimal('slip_ytd_tax', 12, 2)->nullable()->after('slip_ytd_income');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_ytd_social_security')) {
                $table->decimal('slip_ytd_social_security', 12, 2)->nullable()->after('slip_ytd_tax');
            }
            if (!Schema::hasColumn('pay_rolls', 'slip_ytd_provident_fund')) {
                $table->decimal('slip_ytd_provident_fund', 12, 2)->nullable()->after('slip_ytd_social_security');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pay_rolls', function (Blueprint $table) {
            foreach ([
                'payment_date',
                'slip_work_unit',
                'slip_night_shift_allowance',
                'slip_diligence_allowance',
                'slip_travel_allowance',
                'slip_housing_deduction',
                'slip_ytd_income',
                'slip_ytd_tax',
                'slip_ytd_social_security',
                'slip_ytd_provident_fund',
            ] as $col) {
                if (Schema::hasColumn('pay_rolls', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
