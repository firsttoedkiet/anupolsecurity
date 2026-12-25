<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-17: catalog ประเภทการลาแบบแก้ไขได้ราย tenant (JSON, NULL = default)
     */
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && ! Schema::hasColumn('general_settings', 'leave_types')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN leave_types TEXT NULL COMMENT 'JSON [{value,label}] ประเภทการลาตั้งเอง (ว่าง=default)'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'leave_types')) {
            DB::statement('ALTER TABLE general_settings DROP COLUMN leave_types');
        }
    }
};
