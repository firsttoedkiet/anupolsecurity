<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * เก็บสถานะเมื่อรปภ สแกนจุด: ระบบเช็คเวลาว่า ปกติ (ภายในเวลาที่กำหนด) หรือ ผิดปกติ (เกินเวลา)
     */
    public function up(): void
    {
        Schema::table('spot_checks', function (Blueprint $table) {
            $table->string('status', 20)->default('normal')->after('checked_at')
                ->comment('normal=ปกติ (ภายในเวลาที่กำหนด), abnormal=ผิดปกติ (เกินเวลาจุดต่อจุด)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spot_checks', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
