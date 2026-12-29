<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ผู้ส่งใบสั่งซื้อให้ผู้ขายและเวลาที่ส่ง หลังผู้บริหารอนุมัติแล้ว */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'sent_to_vendor_by')) {
                $table->unsignedBigInteger('sent_to_vendor_by')->nullable();
            }
            if (!Schema::hasColumn('purchase_orders', 'sent_to_vendor_at')) {
                $table->timestamp('sent_to_vendor_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            foreach (['sent_to_vendor_by', 'sent_to_vendor_at'] as $column) {
                if (Schema::hasColumn('purchase_orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
