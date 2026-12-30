<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback #25: รายการอุปกรณ์ตามสัญญา และธงใบเบิกเกินสัญญา
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('contract_equipment_items')) {
            Schema::create('contract_equipment_items', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('parent_id')->index();
                $t->unsignedBigInteger('security_employment_contract_id')->index();
                // site = จำนวนรวมทั้งหน่วยงาน, personal = จำนวนต่อ รปภ. 1 คน
                $t->string('equipment_scope', 20)->default('site')->index();
                $t->unsignedBigInteger('stock_item_id')->nullable()->index();
                $t->string('item_group_code', 100)->nullable()->index();
                $t->string('item_name', 255);
                $t->unsignedInteger('quantity')->default(1);
                $t->string('unit', 50)->default('ชิ้น');
                $t->decimal('unit_price', 12, 2)->default(0);
                $t->boolean('is_chargeable_to_guard')->default(true);
                $t->string('source_type', 30)->default('manual');
                $t->string('remark', 500)->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasColumn('stock_requisition_items', 'contract_equipment_item_id')) {
            Schema::table('stock_requisition_items', fn (Blueprint $t) => $t->unsignedBigInteger('contract_equipment_item_id')->nullable()->after('stock_item_id')->index());
        }
        if (!Schema::hasColumn('stock_requisitions', 'is_out_of_contract')) {
            Schema::table('stock_requisitions', function (Blueprint $t) {
                $t->boolean('is_out_of_contract')->default(false)->after('quotation_id')->index();
                $t->text('over_contract_reason')->nullable()->after('is_out_of_contract');
            });
        }
    }

    public function down(): void
    {
        // เก็บรายการตามสัญญาและเหตุผลเบิกเกินสัญญาไว้ตรวจสอบย้อนหลัง
    }
};
