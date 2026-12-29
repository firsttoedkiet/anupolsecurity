<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MWF-04: ขั้นที่ 1 ของการอนุมัติใบเบิก (เจ้าหน้าที่คลังตรวจ) ก่อนหัวหน้าคลังและผู้บริหาร
 * warehouse_checked_at ว่าง = ยังรอเจ้าหน้าที่คลัง
 */
return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'warehouse_checked_by' => fn (Blueprint $table) => $table->unsignedBigInteger('warehouse_checked_by')->nullable(),
            'warehouse_checked_at' => fn (Blueprint $table) => $table->timestamp('warehouse_checked_at')->nullable(),
            'warehouse_check_signature' => fn (Blueprint $table) => $table->string('warehouse_check_signature')->nullable(),
            'warehouse_check_note' => fn (Blueprint $table) => $table->text('warehouse_check_note')->nullable(),
            'recorder_signed_at' => fn (Blueprint $table) => $table->timestamp('recorder_signed_at')->nullable(),
            'approver_disburse_signed_at' => fn (Blueprint $table) => $table->timestamp('approver_disburse_signed_at')->nullable(),
        ];
        foreach ($columns as $name => $add) {
            if (!Schema::hasColumn('stock_requisitions', $name)) {
                Schema::table('stock_requisitions', $add);
            }
        }
    }

    public function down(): void
    {
        // เก็บข้อมูลการอนุมัติไว้เสมอ จึงไม่ลบคอลัมน์
    }
};
