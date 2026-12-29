<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-17: "วิธีชำระเงิน" เป็นรายการตัวเลือกกลางบนหน้าจอ general settings (JSON)
     * ฟอร์มบันทึกการชำระเงินของใบแจ้งหนี้จะใช้ค่านี้ — ค่า gateway ของระบบยังรับได้เสมอ
     */
    public function up(): void
    {
        if (Schema::hasTable('general_settings') && ! Schema::hasColumn('general_settings', 'payment_methods')) {
            DB::statement("ALTER TABLE general_settings ADD COLUMN payment_methods TEXT NULL COMMENT 'JSON [{value,label}] วิธีชำระเงินตั้งเอง (ว่าง=default)'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'payment_methods')) {
            DB::statement('ALTER TABLE general_settings DROP COLUMN payment_methods');
        }
    }
};
