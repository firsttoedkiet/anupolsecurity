<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOR SYS-05: ต้นทุนต่อเดือนต่อรายการ เพื่อให้คำนวณ "กำไรขั้นต่ำ %" ได้ (NULL = ยังไม่บันทึกต้นทุน)
     */
    public function up(): void
    {
        if (Schema::hasTable('quotation_items') && ! Schema::hasColumn('quotation_items', 'cost_per_month')) {
            DB::statement("ALTER TABLE quotation_items ADD COLUMN cost_per_month DECIMAL(15,2) UNSIGNED NULL COMMENT 'ต้นทุนรวมต่อเดือนของรายการนี้ (ภายใน ไม่แสดงบนเอกสาร)'");
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('quotation_items') && Schema::hasColumn('quotation_items', 'cost_per_month')) {
            DB::statement('ALTER TABLE quotation_items DROP COLUMN cost_per_month');
        }
    }
};
