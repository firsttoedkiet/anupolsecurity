<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedulings', function (Blueprint $table) {
            $table->datetime('replacement_assigned_at')->nullable()->after('replaced_guard_id')
                ->comment('เวลาที่มีการมอบหมายแทน (ใช้สำหรับ grace period ก่อนแสดงว่ามาสาย/ขาดงาน)');
        });
    }

    public function down(): void
    {
        Schema::table('schedulings', function (Blueprint $table) {
            $table->dropColumn('replacement_assigned_at');
        });
    }
};
