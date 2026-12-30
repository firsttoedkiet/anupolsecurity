<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback #8: แยกคลังมือหนึ่งและมือสอง และเก็บข้อมูลการขายออก/ตัดจำหน่าย
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('warehouses', 'stock_condition')) {
            Schema::table('warehouses', function (Blueprint $table) {
                $table->string('stock_condition', 20)->default('new')->after('type');
                $table->index(['parent_id', 'stock_condition']);
            });
        }

        $saleColumns = [
            'unit_sale_price' => fn (Blueprint $t) => $t->decimal('unit_sale_price', 15, 2)->nullable(),
            'total_sale_amount' => fn (Blueprint $t) => $t->decimal('total_sale_amount', 15, 2)->nullable(),
            'counterparty_name' => fn (Blueprint $t) => $t->string('counterparty_name')->nullable(),
        ];
        foreach ($saleColumns as $column => $add) {
            if (!Schema::hasColumn('stock_movements', $column)) {
                Schema::table('stock_movements', $add);
            }
        }

        if (!Schema::hasColumn('general_settings', 'warehouse_default_second_hand_id')) {
            Schema::table('general_settings', fn (Blueprint $t) => $t->unsignedBigInteger('warehouse_default_second_hand_id')->nullable());
        }

        // ของเดิมที่รหัสลงท้าย -2ND คือชุดมือสองจากการรับคืน
        DB::table('stock_items')
            ->where('equipment_code', 'like', '%-2ND')
            ->where('item_condition', '!=', 'second_hand')
            ->update(['item_condition' => 'second_hand']);

        // คลังเดิมที่มีของมือสองอยู่แล้วเป็นคลังรวมไปก่อน จนกว่าจะย้ายด้วย warehouse:split-second-hand-stock
        DB::table('warehouses')
            ->where('stock_condition', 'new')
            ->whereIn('id', DB::table('stock_items')
                ->where('item_condition', 'second_hand')
                ->whereNull('deleted_at')
                ->whereNotNull('warehouse_id')
                ->distinct()
                ->pluck('warehouse_id'))
            ->update(['stock_condition' => 'mixed']);
    }

    public function down(): void
    {
        // เก็บข้อมูลการขายและการแยกคลังไว้เสมอ จึงไม่ลบคอลัมน์
    }
};
