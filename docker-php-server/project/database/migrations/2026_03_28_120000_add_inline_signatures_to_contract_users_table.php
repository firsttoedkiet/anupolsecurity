<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contract_users', function (Blueprint $table) {
            $table->string('employee_signature')->nullable()->after('hourly_rate');
            $table->string('employer_signature')->nullable()->after('employee_signature');
            $table->string('witness1_signature')->nullable()->after('employer_signature');
            $table->string('witness2_signature')->nullable()->after('witness1_signature');
            $table->string('employer_signer_name')->nullable()->after('witness2_signature');
            $table->string('witness1_name')->nullable()->after('employer_signer_name');
            $table->string('witness2_name')->nullable()->after('witness1_name');
        });
    }

    public function down(): void
    {
        Schema::table('contract_users', function (Blueprint $table) {
            $table->dropColumn([
                'employee_signature',
                'employer_signature',
                'witness1_signature',
                'witness2_signature',
                'employer_signer_name',
                'witness1_name',
                'witness2_name',
            ]);
        });
    }
};
