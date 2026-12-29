<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-02.8: ตำแหน่งที่บริษัทบังคับให้เปิดใช้ 2FA (JSON array ของชื่อ role)
     * ว่าง/NULL = ไม่บังคับใคร (คงพฤติกรรมเดิมที่ 2FA เป็นเรื่องสมัครใจ)
     */
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && ! Schema::hasColumn('general_settings', 'twofa_required_roles')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN twofa_required_roles TEXT NULL COMMENT 'JSON [string] ชื่อ role ที่ต้องเปิด 2FA (ว่าง=ไม่บังคับ)'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'twofa_required_roles')) {
            DB::statement('ALTER TABLE general_settings DROP COLUMN twofa_required_roles');
        }
    }
};
