<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-17.5: "ประเภทสถานที่" เป็นรายการกลาง (JSON list of strings) บน general_settings
     */
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && ! Schema::hasColumn('general_settings', 'place_types')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN place_types TEXT NULL COMMENT 'JSON [string] ประเภทสถานที่ตั้งเอง (ว่าง=default)'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'place_types')) {
            DB::statement('ALTER TABLE general_settings DROP COLUMN place_types');
        }
    }
};
