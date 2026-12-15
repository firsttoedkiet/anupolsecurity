<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resignation_forms', function (Blueprint $table) {
            $table->string('applicant_signature', 500)->nullable()->after('resignation_reason');
            $table->string('operations_staff_signature', 500)->nullable()->after('applicant_signature');
            $table->string('operations_manager_signature', 500)->nullable()->after('operations_staff_signature');
            $table->string('hr_signature', 500)->nullable()->after('operations_manager_signature');
            $table->string('finance_signature', 500)->nullable()->after('hr_signature');
            $table->string('managing_director_signature', 500)->nullable()->after('finance_signature');
        });
    }

    public function down(): void
    {
        Schema::table('resignation_forms', function (Blueprint $table) {
            $table->dropColumn([
                'applicant_signature',
                'operations_staff_signature',
                'operations_manager_signature',
                'hr_signature',
                'finance_signature',
                'managing_director_signature',
            ]);
        });
    }
};
