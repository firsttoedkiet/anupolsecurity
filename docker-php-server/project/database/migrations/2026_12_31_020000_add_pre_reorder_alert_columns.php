<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback #2 และ #29: จุดเตือนล่วงหน้ารายสินค้า และระดับความรุนแรงของแจ้งเตือนสต็อก
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('stock_items', 'pre_reorder_qty')) {
            Schema::table('stock_items', fn (Blueprint $t) => $t->unsignedInteger('pre_reorder_qty')->default(0)->after('min_stock'));
        }
        if (!Schema::hasColumn('stock_low_alerts', 'pre_reorder_qty')) {
            Schema::table('stock_low_alerts', fn (Blueprint $t) => $t->unsignedInteger('pre_reorder_qty')->default(0)->after('min_stock'));
        }
        if (!Schema::hasColumn('stock_low_alerts', 'alert_level')) {
            Schema::table('stock_low_alerts', function (Blueprint $t) {
                $t->string('alert_level', 20)->default('low_stock')->after('status');
                $t->index(['parent_id', 'status', 'alert_level']);
            });
            DB::table('stock_low_alerts')->where('current_qty', '<=', 0)->update(['alert_level' => 'out_of_stock']);
        }
        if (!Schema::hasColumn('general_settings', 'warehouse_pre_reorder_multiplier')) {
            Schema::table('general_settings', fn (Blueprint $t) => $t->decimal('warehouse_pre_reorder_multiplier', 4, 2)->nullable());
        }
    }

    public function down(): void
    {
        // เก็บจุดเตือนที่ตั้งไว้และประวัติแจ้งเตือน จึงไม่ลบคอลัมน์
    }
};
