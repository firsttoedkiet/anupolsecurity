<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-05b (batch 7.3): ตำแหน่งที่ยัง "ต้องทำงาน" ในวันนักขัตฤกษ์ของบริษัท
     * ตามคำสั่ง owner — ออฟฟิศหยุดอัตโนมัติ ยกเว้นบางตำแหน่ง (JSON list ของ users.type)
     */
    public function up(): void
    {
        if (! Schema::hasTable('general_settings')) {
            return;
        }
        if (! Schema::hasColumn('general_settings', 'holiday_work_positions')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN holiday_work_positions TEXT NULL COMMENT 'JSON [type,...] ตำแหน่งที่ต้องทำงานวันหยุด (ว่าง=หยุดทุกตำแหน่งออฟฟิศ)'");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('general_settings')) {
            return;
        }
        if (Schema::hasColumn('general_settings', 'holiday_work_positions')) {
            DB::statement('ALTER TABLE general_settings DROP COLUMN holiday_work_positions');
        }
    }
};
