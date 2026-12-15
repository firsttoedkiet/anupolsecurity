<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pay_rolls', function (Blueprint $table) {
            if (!Schema::hasColumn('pay_rolls', 'payroll_kind')) {
                $table->string('payroll_kind', 20)->default('guard')->after('guard_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('pay_rolls', function (Blueprint $table) {
            if (Schema::hasColumn('pay_rolls', 'payroll_kind')) {
                $table->dropColumn('payroll_kind');
            }
        });
    }
};
