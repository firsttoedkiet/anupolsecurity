<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Repositories\ExpenseRepository;
use Carbon\Carbon;
use InvalidArgumentException;

class PurchaseOrderService
{
    public function __construct(
        protected ExpenseRepository $expenseRepository,
        protected PurchaseOrderSignatureImageService $purchaseOrderSignatureImageService
    ) {
    }

    /**
     * บันทึกรายการ expense เมื่อใบสั่งซื้อได้รับการอนุมัติ (status = submitted)
     * - วันเดียวกัน: อัปเดตยอดเดิม
     * - คนละวัน: บันทึกใหม่
     */
    public function recordExpenseOnApproval(PurchaseOrder $po): void
    {
        $date = $po->order_date ? Carbon::parse($po->order_date)->format('Y-m-d') : null;
        if (!$date || !$po->parent_id) {
            return;
        }

        $amount = (float) $po->net_amount;
        if ($amount <= 0) {
            return;
        }

        $this->expenseRepository->updateOrCreatePurchaseOrderExpense(
            (int) $po->parent_id,
            $date,
            $amount
        );
    }

    /**
     * ลบใบสั่งซื้อ — ถ้าส่งแล้ว (submitted) จะหักยอด expense หมวด «ใบสั่งซื้อ» ตามวันที่
     */
    public function deletePurchaseOrder(int $id, int $parentId): void
    {
        $po = PurchaseOrder::with('items')->where('parent_id', $parentId)->find($id);
        if ($po === null) {
            throw new InvalidArgumentException(__('ไม่พบข้อมูล'));
        }

        if (GoodsReceipt::where('purchase_order_id', $po->id)->exists()) {
            throw new InvalidArgumentException(__('ไม่สามารถลบได้ เนื่องจากมีใบรับของที่เกี่ยวข้อง'));
        }

        if ($po->status === 'submitted') {
            $date = $po->order_date ? Carbon::parse($po->order_date)->format('Y-m-d') : null;
            if ($date) {
                $amount = (float) $po->net_amount;
                if ($amount > 0) {
                    $this->expenseRepository->subtractPurchaseOrderExpense($parentId, $date, $amount);
                }
            }
        }

        $this->purchaseOrderSignatureImageService->deleteSignatureFiles($po);
        $po->delete();
    }
}
