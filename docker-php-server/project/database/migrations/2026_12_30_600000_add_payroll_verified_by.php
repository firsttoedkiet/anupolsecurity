<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * WPF-07: เก็บชื่อผู้ตรวจยอดหักเงินเดือนของฝ่ายการเงิน (วันที่ตรวจอยู่ใน payroll_notified_at)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('stock_requisitions', 'payroll_verified_by')) {
            Schema::table('stock_requisitions', fn (Blueprint $table) => $table->unsignedBigInteger('payroll_verified_by')->nullable());
        }
    }

    public function down(): void
    {
        // เก็บหลักฐานผู้ตรวจไว้เสมอ จึงไม่ลบคอลัมน์
    }
};
