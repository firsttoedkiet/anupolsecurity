<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-17.5: "แหล่งที่มาลูกค้า" (lead channels) เป็นรายการกลาง (JSON rows) บน general_settings
     */
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && ! Schema::hasColumn('general_settings', 'lead_channels')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN lead_channels TEXT NULL COMMENT 'JSON [{value,label}] แหล่งที่มาลูกค้าตั้งเอง (ว่าง=default)'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'lead_channels')) {
            DB::statement('ALTER TABLE general_settings DROP COLUMN lead_channels');
        }
    }
};
