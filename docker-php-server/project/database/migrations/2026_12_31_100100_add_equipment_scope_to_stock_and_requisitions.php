<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback #24: แยกอุปกรณ์ประจำตัวกับอุปกรณ์หน้างาน ทั้งหมวดหมู่ สินค้า และใบเบิก
 */
return new class extends Migration
{
    private const PERSONAL_NAMES = '/ชุด|ยูนิฟอร์ม|เสื้อ|กางเกง|รองเท้า|หมวก|เข็มขัด|uniform/iu';
    private const SITE_NAMES = '/หน้างาน|ป้อม|วิทยุ|จราจร|แผงกั้น|site|equipment|เครื่องมือ/iu';

    public function up(): void
    {
        if (!Schema::hasColumn('stock_categories', 'equipment_scope')) {
            Schema::table('stock_categories', fn (Blueprint $t) => $t->string('equipment_scope', 20)->default('personal')->after('show_size')->index());
            foreach (DB::table('stock_categories')->get(['id', 'name', 'show_size']) as $category) {
                if (preg_match(self::PERSONAL_NAMES, (string) $category->name) || !preg_match(self::SITE_NAMES, (string) $category->name)) {
                    continue;
                }
                // ชื่อเป็นอุปกรณ์แต่เปิดช่องไซซ์ไว้ ตัดสินแทนคลังไม่ได้ ให้เบิกได้ทั้งสองแบบจนกว่าคลังจะตั้งเอง
                DB::table('stock_categories')->where('id', $category->id)
                    ->update(['equipment_scope' => $category->show_size ? 'both' : 'site']);
            }
        }

        // null = ใช้ค่าของหมวดหมู่
        if (!Schema::hasColumn('stock_items', 'equipment_scope')) {
            Schema::table('stock_items', fn (Blueprint $t) => $t->string('equipment_scope', 20)->nullable()->after('type')->index());
        }

        if (!Schema::hasColumn('stock_requisitions', 'quotation_id')) {
            Schema::table('stock_requisitions', fn (Blueprint $t) => $t->unsignedBigInteger('quotation_id')->nullable()->after('security_employment_contract_id')->index());
            DB::table('stock_requisitions as r')
                ->join('security_employment_contracts as c', 'c.id', '=', 'r.security_employment_contract_id')
                ->whereNotNull('c.quotation_id')
                ->update(['r.quotation_id' => DB::raw('c.quotation_id')]);
        }
        if (!Schema::hasColumn('stock_requisitions', 'requisition_scope')) {
            Schema::table('stock_requisitions', fn (Blueprint $t) => $t->string('requisition_scope', 20)->default('personal')->after('purpose_other')->index());
            DB::table('stock_requisitions')
                ->where(fn ($q) => $q->where('purpose', 'new_unit')->orWhereNotNull('security_employment_contract_id'))
                ->update(['requisition_scope' => 'site']);
        }
    }

    public function down(): void
    {
        // เก็บประเภทอุปกรณ์ที่ตั้งไว้และการอ้างอิงใบเสนอราคา จึงไม่ลบคอลัมน์
    }
};
