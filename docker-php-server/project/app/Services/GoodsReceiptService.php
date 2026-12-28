<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class GoodsReceiptService
{
    public function __construct(
        protected StockMovementService $stockMovementService
    ) {
    }

    /**
     * Single entry point to confirm a GoodsReceipt and receive stock atomically.
     *
     * @throws InvalidArgumentException
     */
    public function confirmReceipt(GoodsReceipt $gr, int $userId): GoodsReceipt
    {
        return DB::transaction(function () use ($gr, $userId) {
            $lockedGr = GoodsReceipt::with('items')
                ->lockForUpdate()
                ->findOrFail($gr->id);

            if ($lockedGr->status !== 'draft') {
                throw new InvalidArgumentException(__('ใบรับของนี้ถูกยืนยันแล้วหรือสถานะไม่ถูกต้อง'));
            }

            $sortedItems = $lockedGr->items->sortBy('stock_item_id')->values();
            foreach ($sortedItems as $gri) {
                if ($gri->stock_item_id && $gri->received_quantity > 0) {
                    try {
                        $this->stockMovementService->receive(
                            (int) $gri->stock_item_id,
                            (int) round($gri->received_quantity),
                            null,
                            (int) $lockedGr->parent_id,
                            $userId,
                            (int) $lockedGr->id,
                            'GR ' . $lockedGr->reference_no
                        );
                    } catch (\Exception $e) {
                        throw new InvalidArgumentException(
                            __('รายการ :item: :msg', ['item' => $gri->item_name, 'msg' => $e->getMessage()]),
                            0,
                            $e
                        );
                    }
                }
            }

            $lockedGr->status = 'received';
            if (Schema::hasColumn('goods_receipts', 'payment_term_type') && empty($lockedGr->payment_term_type)) {
                $lockedGr->loadMissing('purchaseOrder');
                $lockedGr->setAttribute('payment_term_type', $lockedGr->purchaseOrder?->payment_term_type ?? 'credit');
            }
            $lockedGr->save();

            // Flow 02 (B5): When a replacement GR (linked via parent_gr_id) is confirmed,
            // mark the parent GR's vendor_replacement_status as resolved.
            if (Schema::hasColumn('goods_receipts', 'parent_gr_id') && !empty($lockedGr->parent_gr_id)) {
                $parentGr = GoodsReceipt::where('parent_id', $lockedGr->parent_id)
                    ->lockForUpdate()
                    ->find((int) $lockedGr->parent_gr_id);
                if ($parentGr && Schema::hasColumn('goods_receipts', 'vendor_replacement_status')) {
                    $parentGr->setAttribute('vendor_replacement_status', 'resolved');
                    if (Schema::hasColumn('goods_receipts', 'vendor_replacement_resolved_at')) {
                        $parentGr->setAttribute('vendor_replacement_resolved_at', now());
                    }
                    $parentGr->save();
                }
            }

            // Flow 02: Auto-close linked PO when all PO items have been fully received,
            // and notify StockRequisition requester if PR came from a backordered requisition.
            if ($lockedGr->purchase_order_id) {
                $po = PurchaseOrder::with(['items', 'purchaseRequest'])
                    ->lockForUpdate()
                    ->find($lockedGr->purchase_order_id);

                if ($po && $po->isFullyReceived()) {
                    if (!in_array($po->status, ['closed', 'cancelled', 'rejected'], true)) {
                        $po->status = 'closed';
                        if (Schema::hasColumn('purchase_orders', 'closed_at') && empty($po->closed_at)) {
                            $po->setAttribute('closed_at', now());
                        }
                        if (Schema::hasColumn('purchase_orders', 'closed_reason') && empty($po->closed_reason)) {
                            $po->setAttribute('closed_reason', 'รับสินค้าครบตามใบสั่งซื้อแล้ว');
                        }
                        if (Schema::hasColumn('purchase_orders', 'closed_by') && empty($po->closed_by)) {
                            $po->setAttribute('closed_by', $userId);
                        }
                        $po->save();
                    }

                    if (
                        Schema::hasColumn('purchase_requests', 'stock_requisition_id')
                        && $po->purchaseRequest
                        && $po->purchaseRequest->stock_requisition_id
                    ) {
                        $req = \App\Models\StockRequisition::find($po->purchaseRequest->stock_requisition_id);
                        if ($req && $req->requester_id && Schema::hasTable('notifications')) {
                            try {
                                \Illuminate\Support\Facades\DB::table('notifications')->insert([
                                    'id' => (string) \Illuminate\Support\Str::uuid(),
                                    'type' => 'App\\Notifications\\WarehouseStockArrivedNotification',
                                    'notifiable_type' => \App\Models\User::class,
                                    'notifiable_id' => (int) $req->requester_id,
                                    'data' => json_encode([
                                        'title' => 'สินค้าตามใบสั่งซื้อรับเข้าคลังครบแล้ว',
                                        'message' => 'PO ' . $po->reference_no . ' รับเข้าครบแล้ว พร้อมตรวจสต็อกสำหรับใบเบิก ' . $req->requisition_no,
                                        'stock_requisition_id' => $req->id,
                                        'purchase_order_id' => $po->id,
                                    ], JSON_UNESCAPED_UNICODE),
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            } catch (\Throwable $e) {
                                // Non-blocking notification
                            }
                        }
                    }
                }
            }

            return $lockedGr;
        }, 3);
    }

    /**
     * Confirm receipt directly from a PurchaseOrder, reusing an existing draft GR
     * or creating one from remaining quantities, then delegating to confirmReceipt().
     *
     * @throws InvalidArgumentException
     */
    public function confirmFromPurchaseOrder(PurchaseOrder $po, int $userId): GoodsReceipt
    {
        return DB::transaction(function () use ($po, $userId) {
            $lockedPo = PurchaseOrder::with('items')
                ->lockForUpdate()
                ->findOrFail($po->id);

            if (!in_array($lockedPo->status, ['submitted', 'emergency_pending_approval'], true)) {
                throw new InvalidArgumentException(__('สถานะใบสั่งซื้อไม่พร้อมสำหรับยืนยันรับของ'));
            }

            $draftGr = GoodsReceipt::with('items')
                ->where('purchase_order_id', $lockedPo->id)
                ->where('status', 'draft')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (!$draftGr) {
                $receivedByPoItem = GoodsReceiptItem::getReceivedByPoItem($lockedPo->id);
                $remainingLines = [];
                foreach ($lockedPo->items as $poItem) {
                    $already = (float) ($receivedByPoItem[$poItem->id] ?? 0);
                    $remaining = max(0, (float) $poItem->quantity - $already);
                    if ($remaining > 0) {
                        $remainingLines[] = [
                            'po_item' => $poItem,
                            'remaining' => $remaining,
                        ];
                    }
                }

                if ($remainingLines === []) {
                    throw new InvalidArgumentException(__('ใบสั่งซื้อนี้รับของครบแล้ว ไม่มีรายการคงเหลือให้ยืนยัน'));
                }

                $draftGr = new GoodsReceipt();
                $draftGr->reference_no = GoodsReceipt::generateReferenceNo((int) $lockedPo->parent_id);
                $draftGr->purchase_order_id = $lockedPo->id;
                $draftGr->receipt_date = now()->toDateString();
                $draftGr->received_by = $userId;
                $draftGr->status = 'draft';
                $draftGr->parent_id = $lockedPo->parent_id;
                $draftGr->created_by = $userId;
                if (Schema::hasColumn('goods_receipts', 'payment_term_type')) {
                    $draftGr->setAttribute('payment_term_type', $lockedPo->payment_term_type ?? 'credit');
                }
                $draftGr->save();

                $hasOrderedQtyCol = Schema::hasColumn('goods_receipt_items', 'ordered_qty');
                $hasBackorderQtyCol = Schema::hasColumn('goods_receipt_items', 'backorder_qty');
                $hasClaimQtyCol = Schema::hasColumn('goods_receipt_items', 'claim_qty');

                foreach ($remainingLines as $line) {
                    $poItem = $line['po_item'];
                    $remaining = $line['remaining'];

                    $item = new GoodsReceiptItem();
                    $item->goods_receipt_id = $draftGr->id;
                    $item->purchase_order_item_id = $poItem->id;
                    $item->stock_item_id = $poItem->stock_item_id;
                    $item->item_name = $poItem->item_name;
                    $item->unit = $poItem->unit;
                    $item->order_quantity = $poItem->quantity;
                    $item->received_quantity = $remaining;
                    $item->unit_price = $poItem->unit_price;
                    if ($hasOrderedQtyCol) {
                        $item->setAttribute('ordered_qty', (int) round((float) $poItem->quantity));
                    }
                    if ($hasBackorderQtyCol) {
                        $item->setAttribute('backorder_qty', 0);
                    }
                    if ($hasClaimQtyCol) {
                        $item->setAttribute('claim_qty', 0);
                    }
                    $item->save();
                }
            }

            return $this->confirmReceipt($draftGr, $userId);
        }, 3);
    }
}
