<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback #28: ผลตรวจใบเบิกของ HR และตัวเลือกแจ้ง HR เรื่องใบเบิกหน้างาน
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('stock_requisitions', 'hr_review_status')) {
            Schema::table('stock_requisitions', function (Blueprint $t) {
                $t->unsignedBigInteger('hr_reviewed_by')->nullable()->after('payroll_verified_by');
                $t->timestamp('hr_reviewed_at')->nullable()->after('hr_reviewed_by');
                $t->string('hr_review_status', 20)->nullable()->after('hr_reviewed_at')->index();
                $t->text('hr_review_note')->nullable()->after('hr_review_status');
            });
        }
        if (!Schema::hasColumn('general_settings', 'notify_hr_on_site_requisition')) {
            Schema::table('general_settings', fn (Blueprint $t) => $t->boolean('notify_hr_on_site_requisition')->default(true));
        }
    }

    public function down(): void
    {
        // เก็บประวัติการตรวจของ HR จึงไม่ลบคอลัมน์
    }
};
