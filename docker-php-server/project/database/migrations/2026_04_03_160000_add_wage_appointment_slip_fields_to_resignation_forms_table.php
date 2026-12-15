<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resignation_forms', function (Blueprint $table) {
            $table->date('final_wage_appointment_date')->nullable()->after('resign_effective_date');
            $table->string('final_wage_appointment_time', 50)->nullable()->after('final_wage_appointment_date');
            $table->string('wage_slip_compliance', 20)->nullable()->after('final_wage_appointment_time');
            $table->string('appointment_officer_name', 255)->nullable()->after('wage_slip_compliance');
        });
    }

    public function down(): void
    {
        Schema::table('resignation_forms', function (Blueprint $table) {
            $table->dropColumn([
                'final_wage_appointment_date',
                'final_wage_appointment_time',
                'wage_slip_compliance',
                'appointment_officer_name',
            ]);
        });
    }
};
