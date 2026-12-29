<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-17: "วันทำงาน / เวลาทำงาน" เป็นรายการกลางบนหน้าจอ general settings (JSON list of strings)
     */
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && ! Schema::hasColumn('general_settings', 'work_days')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN work_days TEXT NULL COMMENT 'JSON [string] วันทำงานตั้งเอง (ว่าง=default)'");
        }
        if (Schema::hasTable('general_settings') && ! Schema::hasColumn('general_settings', 'work_hours')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN work_hours TEXT NULL COMMENT 'JSON [string] เวลาทำงานตั้งเอง (ว่าง=default)'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings')) {
            if (Schema::hasColumn('general_settings', 'work_days')) {
                DB::statement('ALTER TABLE general_settings DROP COLUMN work_days');
            }
            if (Schema::hasColumn('general_settings', 'work_hours')) {
                DB::statement('ALTER TABLE general_settings DROP COLUMN work_hours');
            }
        }
    }
};
