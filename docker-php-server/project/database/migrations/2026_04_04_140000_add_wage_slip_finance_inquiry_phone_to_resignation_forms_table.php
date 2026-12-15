<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resignation_forms', function (Blueprint $table) {
            $table->string('wage_slip_finance_inquiry_phone', 100)->nullable()->after('appointment_officer_signature');
        });
    }

    public function down(): void
    {
        Schema::table('resignation_forms', function (Blueprint $table) {
            $table->dropColumn('wage_slip_finance_inquiry_phone');
        });
    }
};
