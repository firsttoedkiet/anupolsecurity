<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('security_employment_contracts', function (Blueprint $table) {
            $table->string('employer_witness_name', 255)->nullable()->after('employer_rep_title');
            $table->string('contractor_witness_name', 255)->nullable()->after('contractor_rep_title');
        });
    }

    public function down(): void
    {
        Schema::table('security_employment_contracts', function (Blueprint $table) {
            $table->dropColumn(['employer_witness_name', 'contractor_witness_name']);
        });
    }
};
