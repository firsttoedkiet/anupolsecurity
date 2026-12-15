<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('third_party_records', function (Blueprint $table) {
            $table->string('signatory_signature', 500)->nullable()->after('signed_attachment');
        });

        Schema::table('satisfaction_assessments', function (Blueprint $table) {
            $table->string('signatory_signature', 500)->nullable()->after('signed_attachment');
        });

        Schema::table('measure_risk_levels', function (Blueprint $table) {
            $table->string('signatory_signature', 500)->nullable()->after('signed_attachment');
        });

        Schema::table('pnd3_reports', function (Blueprint $table) {
            $table->string('signatory_signature', 500)->nullable()->after('signed_attachment');
        });
    }

    public function down(): void
    {
        Schema::table('third_party_records', function (Blueprint $table) {
            $table->dropColumn('signatory_signature');
        });

        Schema::table('satisfaction_assessments', function (Blueprint $table) {
            $table->dropColumn('signatory_signature');
        });

        Schema::table('measure_risk_levels', function (Blueprint $table) {
            $table->dropColumn('signatory_signature');
        });

        Schema::table('pnd3_reports', function (Blueprint $table) {
            $table->dropColumn('signatory_signature');
        });
    }
};
