<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback #6: ตีกลับใบวางบิลพร้อมสาเหตุ ติดตามการส่งกลับผู้ขาย และเก็บประวัติทุกรอบ
 */
return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'invoice_discrepancy_type' => fn (Blueprint $t) => $t->string('invoice_discrepancy_type', 40)->nullable(),
            'missing_documents' => fn (Blueprint $t) => $t->json('missing_documents')->nullable(),
            'vendor_return_status' => fn (Blueprint $t) => $t->string('vendor_return_status', 30)->default('none'),
            'sent_to_vendor_at' => fn (Blueprint $t) => $t->timestamp('sent_to_vendor_at')->nullable(),
            'sent_to_vendor_by' => fn (Blueprint $t) => $t->unsignedBigInteger('sent_to_vendor_by')->nullable(),
            'vendor_response_due_at' => fn (Blueprint $t) => $t->date('vendor_response_due_at')->nullable(),
            'invoice_revision_count' => fn (Blueprint $t) => $t->unsignedInteger('invoice_revision_count')->default(0),
        ];
        foreach ($columns as $name => $add) {
            if (!Schema::hasColumn('goods_receipts', $name)) {
                Schema::table('goods_receipts', $add);
            }
        }

        if (!Schema::hasTable('goods_receipt_invoice_revisions')) {
            Schema::create('goods_receipt_invoice_revisions', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('parent_id')->index();
                $t->foreignId('goods_receipt_id')->constrained('goods_receipts')->cascadeOnDelete();
                $t->unsignedInteger('revision_no')->default(1);
                $t->string('action', 40);
                $t->string('discrepancy_type', 40)->nullable();
                $t->json('missing_documents')->nullable();
                $t->string('invoice_no', 100)->nullable();
                $t->decimal('invoice_amount', 15, 2)->nullable();
                $t->string('attachment_path')->nullable();
                $t->text('reason')->nullable();
                $t->date('vendor_response_due_at')->nullable();
                $t->unsignedBigInteger('acted_by')->nullable();
                $t->timestamp('acted_at')->useCurrent();
                $t->timestamps();
            });
        }

        $untouched = fn (string $matchStatus) => DB::table('goods_receipts')->where('vendor_return_status', 'none')->where('three_way_match_status', $matchStatus);
        $untouched('on_hold')->update(['vendor_return_status' => 'pending_purchasing']);
        $untouched('matched')->update(['vendor_return_status' => 'resolved']);

        // ใบที่พักจ่ายอยู่แล้ว เก็บเหตุผลและไฟล์ปัจจุบันไว้ก่อน เพราะจะถูกแทนเมื่อส่งฉบับแก้ไข
        DB::table('goods_receipts')->where('three_way_match_status', 'on_hold')
            ->whereNotExists(fn ($q) => $q->from('goods_receipt_invoice_revisions')->whereColumn('goods_receipt_id', 'goods_receipts.id'))
            ->orderBy('id')
            ->each(fn ($gr) => DB::table('goods_receipt_invoice_revisions')->insert([
                'parent_id' => $gr->parent_id,
                'goods_receipt_id' => $gr->id,
                'revision_no' => 1,
                'action' => 'rejected_by_finance',
                'invoice_no' => $gr->invoice_no,
                'invoice_amount' => $gr->invoice_amount,
                'attachment_path' => $gr->vendor_invoice_attachment,
                'reason' => $gr->hold_reason,
                'acted_by' => $gr->verified_by,
                'acted_at' => $gr->verified_at ?? $gr->updated_at ?? now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]));
    }

    public function down(): void
    {
        // เป็นหลักฐานตรวจสอบย้อนหลัง จึงไม่ลบ
    }
};
