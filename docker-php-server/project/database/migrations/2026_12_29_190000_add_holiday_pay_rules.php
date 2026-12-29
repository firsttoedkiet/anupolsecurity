<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-05.7: ตัวคูณค่าจ้างเมื่อทำงานในวันหยุด (owner decision 2026-12-29)
     * เก็บใน general_settings.holiday_pay_rules เป็น JSON object
     * {"daily_multiplier":2,"holiday_ot_multiplier":3,"monthly_multiplier":2}
     * ว่าง/NULL = ใช้ค่า default ตามกฎหมาย (2 / 3 / 2)
     */
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && ! Schema::hasColumn('general_settings', 'holiday_pay_rules')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN holiday_pay_rules TEXT NULL COMMENT 'JSON ตัวคูณค่าจ้างวันหยุด (ว่าง=default 2/3/2)'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'holiday_pay_rules')) {
            DB::statement('ALTER TABLE general_settings DROP COLUMN holiday_pay_rules');
        }
    }
};
