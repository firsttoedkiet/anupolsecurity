<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-15: ระดับขั้นต่ำของ LINE แจ้งเตือนต่อประเภทงาน (JSON {"category":1..3}, NULL = รับทั้งหมด)
     */
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && ! Schema::hasColumn('general_settings', 'line_alert_levels')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN line_alert_levels TEXT NULL COMMENT 'JSON {category:ระดับต่ำสุด 1-3} ตั้งขั้นต่ำแจ้งเตือน LINE ต่อประเภทงาน (ว่าง=รับหมด)'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'line_alert_levels')) {
            DB::statement('ALTER TABLE general_settings DROP COLUMN line_alert_levels');
        }
    }
};
