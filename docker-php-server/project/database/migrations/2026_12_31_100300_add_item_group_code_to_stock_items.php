<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback #26: รหัสกลุ่มสินค้า ใช้รวมสินค้ารุ่นเดียวกันหลายไซซ์เป็นการ์ดเดียว
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('stock_items', 'item_group_code')) {
            Schema::table('stock_items', fn (Blueprint $t) => $t->string('item_group_code', 100)->nullable()->after('equipment_code')->index());
        }
    }

    public function down(): void
    {
        // เก็บรหัสกลุ่มที่ตั้งไว้ จึงไม่ลบคอลัมน์
    }
};
