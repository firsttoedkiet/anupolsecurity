<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-05b (batch 7.3): toggle รายหน้างาน — เจ้าของตอบว่า "หน้างานปิดบางที่"
     * default = เปิด (1) → พฤติกรรมเดิมทุกหน้างาน ไม่กระทบ รปภ. ที่ลงสเวดอยู่
     */
    public function up(): void
    {
        if (! Schema::hasTable('client_locations')) {
            return;
        }
        if (! Schema::hasColumn('client_locations', 'open_on_public_holidays')) {
            DB::statement('ALTER TABLE client_locations ADD COLUMN open_on_public_holidays TINYINT(1) NOT NULL DEFAULT 1');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('client_locations')) {
            return;
        }
        if (Schema::hasColumn('client_locations', 'open_on_public_holidays')) {
            DB::statement('ALTER TABLE client_locations DROP COLUMN open_on_public_holidays');
        }
    }
};
