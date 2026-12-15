<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('security_employment_contracts', function (Blueprint $table) {
            $table->string('employer_signature', 500)->nullable()->after('invoice_new_id');
            $table->string('contractor_signature', 500)->nullable()->after('employer_signature');
            $table->string('employer_witness_signature', 500)->nullable()->after('contractor_signature');
            $table->string('contractor_witness_signature', 500)->nullable()->after('employer_witness_signature');
            $table->string('signed_attachment', 500)->nullable()->after('contractor_witness_signature');
        });
    }

    public function down(): void
    {
        Schema::table('security_employment_contracts', function (Blueprint $table) {
            $table->dropColumn([
                'employer_signature',
                'contractor_signature',
                'employer_witness_signature',
                'contractor_witness_signature',
                'signed_attachment',
            ]);
        });
    }
};
