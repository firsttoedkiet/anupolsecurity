<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback #27: วิธีชำระเงินของใบเบิก การรับเงินสด และตารางงวดหักเงินเดือนแบบจำกัดเพดาน
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('stock_requisitions', 'payment_method')) {
            Schema::table('stock_requisitions', function (Blueprint $t) {
                $t->string('payment_method', 32)->default('payroll_deduction')->after('billing_type')->index();
                $t->string('cash_payment_status', 20)->nullable()->after('payment_method')->index();
                $t->decimal('cash_paid_amount', 12, 2)->nullable()->after('cash_payment_status');
                $t->timestamp('cash_paid_at')->nullable()->after('cash_paid_amount');
                $t->unsignedBigInteger('cash_received_by')->nullable()->after('cash_paid_at');
                $t->string('cash_receipt_no', 100)->nullable()->after('cash_received_by');
                $t->string('cash_receipt_attachment', 500)->nullable()->after('cash_receipt_no');
                $t->timestamp('resignation_balance_flagged_at')->nullable()->after('cash_receipt_attachment');
            });
            DB::table('stock_requisitions')
                ->where(fn ($q) => $q->where('billing_type', 'no_charge')->orWhere('is_payroll_deductible', 0))
                ->update(['payment_method' => 'no_charge']);
        }

        // ไม่สร้างแถวย้อนหลัง ใบเดิมยังคิดยอดหักด้วยสูตรเดิม
        if (!Schema::hasTable('stock_requisition_deduction_schedules')) {
            Schema::create('stock_requisition_deduction_schedules', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('parent_id')->index();
                $t->unsignedBigInteger('stock_requisition_id')->index('srds_requisition_idx');
                $t->unsignedBigInteger('receipt_id')->nullable()->index();
                $t->unsignedBigInteger('guard_user_id')->index();
                $t->date('scheduled_date')->index('srds_date_idx');
                $t->string('iso_year_week', 10);
                $t->string('year_month', 7);
                $t->decimal('planned_amount', 12, 2);
                $t->decimal('actual_deducted_amount', 12, 2)->default(0);
                $t->unsignedBigInteger('payroll_id')->nullable()->index('srds_payroll_idx');
                $t->string('status', 20)->default('scheduled')->index('srds_status_idx');
                $t->timestamps();

                $t->index(['parent_id', 'guard_user_id', 'iso_year_week'], 'srds_guard_week_idx');
                $t->index(['parent_id', 'guard_user_id', 'year_month'], 'srds_guard_month_idx');
            });
        }

        foreach (['requisition_deduction_weekly_cap', 'requisition_deduction_monthly_cap'] as $column) {
            if (!Schema::hasColumn('general_settings', $column)) {
                Schema::table('general_settings', fn (Blueprint $t) => $t->decimal($column, 10, 2)->nullable());
            }
        }
    }

    public function down(): void
    {
        // เก็บหลักฐานรับเงินสดและตารางงวดที่ผูกกับสลิปแล้ว จึงไม่ลบ
    }
};
