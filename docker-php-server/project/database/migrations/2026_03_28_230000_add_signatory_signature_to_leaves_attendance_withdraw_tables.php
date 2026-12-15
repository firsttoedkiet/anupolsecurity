<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->string('signatory_signature', 500)->nullable()->after('signed_attachment');
        });

        Schema::table('attendance_report_signatures', function (Blueprint $table) {
            $table->string('signatory_signature', 500)->nullable()->after('signed_attachment');
        });

        Schema::table('withdraw_money_report_signatures', function (Blueprint $table) {
            $table->string('signatory_signature', 500)->nullable()->after('signed_attachment');
        });
    }

    public function down(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->dropColumn('signatory_signature');
        });

        Schema::table('attendance_report_signatures', function (Blueprint $table) {
            $table->dropColumn('signatory_signature');
        });

        Schema::table('withdraw_money_report_signatures', function (Blueprint $table) {
            $table->dropColumn('signatory_signature');
        });
    }
};
