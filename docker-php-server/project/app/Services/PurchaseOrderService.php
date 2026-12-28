<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\VendorItemPrice;
use App\Repositories\ExpenseRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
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
        if ($po->status === 'emergency_pending_approval') {
            return;
        }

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
     * Auto-record VendorItemPrice history when a PO with vendor_id is approved.
     */
    public function recordVendorItemPrices(PurchaseOrder $po): void
    {
        if (!Schema::hasTable('vendor_item_prices') || !Schema::hasColumn('purchase_orders', 'vendor_id')) {
            return;
        }

        $vendorId = $po->getAttribute('vendor_id');
        if (!$vendorId) {
            return;
        }

        $po->loadMissing('items');
        $effectiveDate = $po->order_date ? Carbon::parse($po->order_date)->format('Y-m-d') : now()->toDateString();

        foreach ($po->items as $item) {
            if (!$item->stock_item_id) {
                continue;
            }

            VendorItemPrice::firstOrCreate(
                [
                    'parent_id' => (int) $po->parent_id,
                    'vendor_id' => (int) $vendorId,
                    'stock_item_id' => (int) $item->stock_item_id,
                    'purchase_order_id' => (int) $po->id,
                ],
                [
                    'unit_price' => (float) $item->unit_price,
                    'effective_date' => $effectiveDate,
                    'note' => 'Auto-recorded from PO ' . ($po->reference_no ?? $po->document_no),
                ]
            );
        }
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
