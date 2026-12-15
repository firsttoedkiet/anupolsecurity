<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resignation_forms', function (Blueprint $table) {
            $table->string('appointment_officer_signature', 500)->nullable()->after('appointment_officer_name');
        });
    }

    public function down(): void
    {
        Schema::table('resignation_forms', function (Blueprint $table) {
            $table->dropColumn('appointment_officer_signature');
        });
    }
};
