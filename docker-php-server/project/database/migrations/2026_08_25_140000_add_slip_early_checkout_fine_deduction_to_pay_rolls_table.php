<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pay_rolls', function (Blueprint $table) {
            if (! Schema::hasColumn('pay_rolls', 'slip_early_checkout_fine_deduction')) {
                $table->decimal('slip_early_checkout_fine_deduction', 10, 2)
                    ->nullable()
                    ->after('slip_late_fine_deduction');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pay_rolls', function (Blueprint $table) {
            if (Schema::hasColumn('pay_rolls', 'slip_early_checkout_fine_deduction')) {
                $table->dropColumn('slip_early_checkout_fine_deduction');
            }
        });
    }
};
