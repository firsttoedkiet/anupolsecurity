<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_time_attendances')) {
            return;
        }
        Schema::table('user_time_attendances', function (Blueprint $table) {
            if (!Schema::hasColumn('user_time_attendances', 'generate_payroll')) {
                $table->unsignedBigInteger('generate_payroll')->default(0)->after('updated_at')->index();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('user_time_attendances')) {
            return;
        }
        Schema::table('user_time_attendances', function (Blueprint $table) {
            if (Schema::hasColumn('user_time_attendances', 'generate_payroll')) {
                $table->dropColumn('generate_payroll');
            }
        });
    }
};
