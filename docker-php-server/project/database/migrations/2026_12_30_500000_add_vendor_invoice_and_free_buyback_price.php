<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * WPF-03: ไฟล์ใบแจ้งหนี้ผู้ขายที่แนบกับใบรับของ
 * WPF-04: คลังกรอกราคารับซื้อเป็นบาทเอง refund_rate จึงว่างได้ (คงคอลัมน์และค่าเดิมไว้)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('goods_receipts', 'vendor_invoice_attachment')) {
            Schema::table('goods_receipts', fn (Blueprint $table) => $table->string('vendor_invoice_attachment')->nullable());
        }
        if (Schema::hasColumn('uniform_returns', 'refund_rate') && DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE uniform_returns MODIFY refund_rate DECIMAL(5,4) NULL DEFAULT NULL');
        }
    }

    public function down(): void
    {
        // เก็บไฟล์แนบและราคาที่บันทึกไว้เสมอ จึงไม่ย้อนโครงสร้าง
    }
};
