<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * ระยะเวลาขั้นต่ำระหว่างรอบ (นาที) - รอบถัดไปต้องเริ่มหลังจากรอบก่อนเสร็จอย่างน้อย X นาที
     */
    public function up(): void
    {
        Schema::table('general_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('check_spot_min_interval_minutes')->default(60)->after('check_spot_max_minutes')
                ->comment('ระยะเวลาขั้นต่ำระหว่างรอบ Check Spot (นาที) - รอบถัดไปต้องเริ่มหลังจากรอบก่อนเสร็จอย่างน้อย X นาที');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('general_settings', function (Blueprint $table) {
            $table->dropColumn('check_spot_min_interval_minutes');
        });
    }
};
