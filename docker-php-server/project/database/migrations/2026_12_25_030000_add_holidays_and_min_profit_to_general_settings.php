<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-05: ตัวแปรที่ตั้งผ่านหน้าจอเพิ่ม — รายการวันหยุด (JSON) + กำไรขั้นต่ำ %
     */
    public function up(): void
    {
        if (! Schema::hasTable('general_settings')) {
            return;
        }
        if (! Schema::hasColumn('general_settings', 'holidays')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN holidays TEXT NULL COMMENT 'JSON [{date,name}] วันหยุดรายปี (ว่าง=ไม่มี)'");
        }
        if (! Schema::hasColumn('general_settings', 'min_profit_percent')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN min_profit_percent DECIMAL(5,2) UNSIGNED NULL COMMENT 'กำไรขั้นต่ำ % สำหรับใบเสนอราคา (ว่าง=ไม่บังคับ)'");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('general_settings')) {
            return;
        }
        foreach (['holidays', 'min_profit_percent'] as $col) {
            if (Schema::hasColumn('general_settings', $col)) {
                DB::statement("ALTER TABLE general_settings DROP COLUMN {$col}");
            }
        }
    }
};
