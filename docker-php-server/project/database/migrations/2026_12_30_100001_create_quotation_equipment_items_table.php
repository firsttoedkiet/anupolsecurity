<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ข้อ #16: รายการอุปกรณ์ในใบเสนอราคา แยกราคาขายกับต้นทุนภายใน */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('quotation_equipment_items')) {
            Schema::create('quotation_equipment_items', function (Blueprint $table) {
                $table->id();
                // quotations.id เป็น bigint unsigned ในทุกฐาน
                $table->unsignedBigInteger('quotation_id')->index();
                $table->unsignedBigInteger('stock_item_id')->nullable()->index();
                $table->string('equipment_type', 20)->default('site');
                $table->string('item_name', 255);
                $table->unsignedInteger('quantity')->default(1);
                $table->string('unit', 50)->default('ชิ้น');
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->decimal('total_price', 14, 2)->default(0);
                $table->decimal('cost_unit_price', 12, 2)->default(0);
                $table->decimal('cost_total_price', 14, 2)->default(0);
                $table->string('remarks', 500)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->foreign('quotation_id')->references('id')->on('quotations')->onDelete('cascade');
            });
        }

        if (!Schema::hasColumn('quotations', 'show_equipment_price_on_pdf')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->boolean('show_equipment_price_on_pdf')->default(true)->after('equipment_list');
            });
        }
    }

    public function down(): void
    {
        // ไม่ถอยโครงสร้าง เพื่อไม่ให้รายการอุปกรณ์ที่บันทึกแล้วหาย
    }
};
