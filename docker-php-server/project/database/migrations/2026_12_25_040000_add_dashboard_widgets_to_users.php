<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-13: ตั้งค่า widget dashboard ต่อผู้ใช้/ต่อโหมด — JSON {"mode": ["header","cards","list"]}
     */
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'dashboard_widgets')) {
            DB::statement("ALTER TABLE users ADD COLUMN dashboard_widgets TEXT NULL COMMENT 'JSON ลำดับ/เปิด-ปิด widget dashboard ต่อโหมด'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'dashboard_widgets')) {
            DB::statement('ALTER TABLE users DROP COLUMN dashboard_widgets');
        }
    }
};
