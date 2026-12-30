<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Marketing\ApproverSignatureService;
use App\Services\Warehouse\ProcurementNotifier;
use App\Services\Warehouse\WarehouseNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class GoodsReceiptService
{
    /** WPF-02: หัวหน้าคลังและผู้บริหารที่ต้องรู้เมื่อของเข้าคลัง */
    public const CONFIRMED_NOTICE_PERMISSIONS = [
        'approve purchase order',
        'approve stock requisition',
        'executive approve purchase order',
        'executive approve stock requisition',
    ];

    public function __construct(
        protected StockMovementService $stockMovementService
    ) {
    }

    /**
     * Single entry point to confirm a GoodsReceipt and receive stock atomically.
     *
     * @throws InvalidArgumentException
     */
    /** @var array<int, int> */
    private array $lastConfirmedItemIds = [];

    /** @var array<int, int> */
    private array $lastPreviousQuantities = [];

    public function confirmReceipt(GoodsReceipt $gr, int $userId): GoodsReceipt
    {
        $this->lastConfirmedItemIds = [];
        $this->lastPreviousQuantities = [];

        $confirmedGr = DB::transaction(function () use ($gr, $userId) {
            // ล็อก PO ก่อนใบรับของเสมอ เพื่อให้ใบรับของสองใบของ PO เดียวกันยืนยันทีละใบ
            $lockedPo = $gr->purchase_order_id
                ? PurchaseOrder::with('items')->lockForUpdate()->find($gr->purchase_order_id)
                : null;
            $lockedGr = GoodsReceipt::with('items')
                ->lockForUpdate()
                ->findOrFail($gr->id);

            if ($lockedGr->status !== 'draft') {
                throw new InvalidArgumentException(__('ใบรับของนี้ถูกยืนยันแล้วหรือสถานะไม่ถูกต้อง'));
            }

            if ($lockedGr->purchase_order_id) {
                if (!$lockedPo || !in_array($lockedPo->status, ['submitted', 'emergency_pending_approval'], true)) {
                    throw new InvalidArgumentException(__('สถานะใบสั่งซื้อไม่พร้อมสำหรับยืนยันรับของ'));
                }
                $this->assertWithinPurchaseOrder($lockedPo, $lockedGr->items->map(fn ($i) => $i->getAttributes())->all());
            }

            $this->assertFailureExplained($lockedGr->items->map(fn ($i) => $i->getAttributes())->all(), $lockedGr->discrepancy_reason);

            // ลงลายเซ็นโปรไฟล์ให้เฉพาะเมื่อผู้กดเป็นผู้รับของเอง กรณีอื่นเอกสารแสดงชื่อผู้รับของแทน
            $lockedGr->received_by = $lockedGr->received_by ?: $userId;
            if (!$lockedGr->receiver_signature && (int) $lockedGr->received_by === $userId) {
                $lockedGr->receiver_signature = app(ApproverSignatureService::class)->copyToDocument(User::find($userId), 'warehouse/signatures');
            }

            $this->assertNotSecondHandWarehouse($lockedGr);

            $sortedItems = $lockedGr->items->sortBy('stock_item_id')->values();
            foreach ($sortedItems as $gri) {
                if ($gri->stock_item_id && $gri->received_quantity > 0) {
                    $sid = (int) $gri->stock_item_id;
                    if (!array_key_exists($sid, $this->lastPreviousQuantities)) {
                        $this->lastPreviousQuantities[$sid] = (int) (StockItem::whereKey($sid)->value('quantity') ?? 0);
                    }
                    $this->lastConfirmedItemIds[] = $sid;
                    try {
                        $this->stockMovementService->receive(
                            $sid,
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
                $claimed = $parentGr ? $parentGr->outstandingQty() : 0.0;
                $replaced = (float) GoodsReceiptItem::whereHas('goodsReceipt', fn ($q) => $q
                    ->where('parent_gr_id', (int) $lockedGr->parent_gr_id)
                    ->where('status', 'received'))->sum('received_quantity');
                if ($parentGr && $replaced + 0.0001 >= $claimed && Schema::hasColumn('goods_receipts', 'vendor_replacement_status')) {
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
                    $this->resolveVendorFollowUps($po);
                    $this->closeFullyReceived($po, $userId);
                }
                if ($po) {
                    $this->notifyReceiptResult($po, $lockedGr);
                }
            }

            return $lockedGr;
        }, 3);

        // ข้อ 11: แจ้งหัวหน้าคลังเมื่อของเข้าครบสำหรับใบเบิกที่เคยค้างเพราะของไม่พอ (หลัง transaction สำเร็จ)
        $receivedItemIds = array_values(array_unique($this->lastConfirmedItemIds));
        if ($receivedItemIds !== []) {
            app(StockRequisitionE2eService::class)->notifyReadyToReview(
                (int) $confirmedGr->parent_id,
                $receivedItemIds,
                $this->lastPreviousQuantities
            );
        }
        $this->notifyConfirmed($confirmedGr);

        return $confirmedGr;
    }

    /** ของจากผู้ขายเป็นของใหม่ จึงรับเข้าคลังมือสองไม่ได้ */
    private function assertNotSecondHandWarehouse(GoodsReceipt $gr): void
    {
        $itemIds = $gr->items->where('received_quantity', '>', 0)->pluck('stock_item_id')->filter();
        $warehouse = Warehouse::where('parent_id', $gr->parent_id)
            ->condition('second_hand')
            ->where(fn ($q) => $q
                ->whereKey($gr->warehouse_id)
                ->orWhereIn('id', StockItem::whereIn('id', $itemIds)->select('warehouse_id')))
            ->first();
        if ($warehouse) {
            throw new InvalidArgumentException(__('รับของจากผู้ขายเข้าคลังมือสองไม่ได้ (:warehouse) กรุณาเลือกคลังมือหนึ่ง', ['warehouse' => $warehouse->name]));
        }
    }

    /** WPF-02: แจ้งหัวหน้าคลังและผู้บริหารทุกครั้งที่ยืนยันรับของ ทั้งใบที่มีและไม่มีใบสั่งซื้อ */
    protected function notifyConfirmed(GoodsReceipt $gr): void
    {
        $gr->loadMissing(['items', 'purchaseOrder']);
        $po = $gr->purchaseOrder;
        app(WarehouseNotifier::class)->sendToPermissions(
            (int) $gr->parent_id,
            self::CONFIRMED_NOTICE_PERMISSIONS,
            'ยืนยันรับของเข้าคลังแล้ว: ' . $gr->reference_no,
            ($po ? 'PO ' . ($po->reference_no ?: $po->document_no) . ' ' : '')
                . 'รับเข้า ' . $gr->items->count() . ' รายการ รวม ' . number_format((float) $gr->items->sum('received_quantity'), 0) . ' หน่วย กดเพื่อดูใบรับของ',
            route('goods-receipt.show', encrypt($gr->id)),
            'goods_receipt',
            (int) $gr->id,
            null,
            ['CEO', 'Test - CEO', 'owner'],
        );
    }

    /**
     * ของไม่ผ่านตรวจต้องมีเหตุผล เพื่อให้จัดซื้อใช้ประสานผู้ขาย
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public function assertFailureExplained(array $rows, ?string $reason): void
    {
        $failed = array_sum(array_map(fn ($row) => (float) ($row['claim_qty'] ?? 0) + (float) ($row['quarantine_qty'] ?? 0), $rows));
        if ($failed > 0 && trim((string) $reason) === '') {
            throw new InvalidArgumentException(__('มีของไม่ผ่านตรวจรับ กรุณาระบุเหตุผลรับของไม่ครบ/ผิดรายการ'));
        }
    }

    /** ของครบตามใบสั่งซื้อแล้ว ปิดการติดตามผู้ขายของใบรับทุกใบในใบสั่งซื้อนี้ */
    protected function resolveVendorFollowUps(PurchaseOrder $po): void
    {
        GoodsReceipt::with('items')
            ->where('purchase_order_id', $po->id)
            ->where('status', 'received')
            ->get()
            ->filter(fn ($gr) => $gr->vendor_replacement_status !== 'resolved' && $gr->outstandingQty() > 0)
            ->each(fn ($gr) => $gr->forceFill(['vendor_replacement_status' => 'resolved'])->save());
    }

    /** แจ้งใบเบิกที่รอของและการเงินเมื่อมีของผ่านตรวจ และแจ้งจัดซื้อเมื่อมีของไม่ผ่าน */
    protected function notifyReceiptResult(PurchaseOrder $po, GoodsReceipt $gr): void
    {
        $notifier = app(WarehouseNotifier::class);
        $grUrl = route('goods-receipt.show', encrypt($gr->id));
        $accepted = (float) $gr->items->sum('received_quantity');
        $failed = $gr->items->filter(fn ($i) => (float) $i->claim_qty + (float) $i->quarantine_qty > 0);

        if ($failed->isNotEmpty()) {
            $list = $failed->map(fn ($i) => $i->item_name . ' ' . (float) ($i->claim_qty + $i->quarantine_qty) . ' ' . $i->unit)->implode(', ');
            $notifier->sendToPermissions(
                (int) $gr->parent_id,
                ['create purchase order'],
                'ของไม่ผ่านตรวจรับ: ' . $gr->reference_no,
                'PO ' . $po->reference_no . ' มีของไม่ผ่านตรวจรับ: ' . $list . ' เหตุผล: ' . $gr->discrepancy_reason . ' กรุณาประสานผู้ขายส่งคืนหรือเปลี่ยน',
                $grUrl,
                'goods_receipt',
                (int) $gr->id
            );
        }
        $undelivered = $po->isFullyReceived() ? collect() : $gr->items->filter(fn ($i) => $i->undeliveredQty() > 0);
        if ($undelivered->isNotEmpty()) {
            $list = $undelivered->map(fn ($i) => $i->item_name . ' ' . $i->undeliveredQty() . ' ' . $i->unit)->implode(', ');
            $notifier->sendToPermissions(
                (int) $gr->parent_id,
                ['create purchase order'],
                'ผู้ขายส่งของไม่ครบ: ' . $gr->reference_no,
                'PO ' . $po->reference_no . ' ค้างส่ง: ' . $list . ' กรุณาประสานผู้ขายส่งเพิ่ม',
                $grUrl,
                'goods_receipt',
                (int) $gr->id
            );
        }
        if ($accepted <= 0) {
            return;
        }

        $notifier->sendToPermissions(
            (int) $gr->parent_id,
            ['verify 3way match'],
            'ใบรับของรอตรวจเอกสารจ่ายเงิน: ' . $gr->reference_no,
            'PO ' . $po->reference_no . ' รับของแล้ว' . ($gr->vendor_invoice_attachment ? ' มีไฟล์ใบแจ้งหนี้' . ($gr->invoice_no ? ' ' . $gr->invoice_no : '') . ' แนบมาแล้ว' : '') . ' กรุณาตรวจใบสั่งซื้อ ใบรับของ และใบแจ้งหนี้',
            $grUrl,
            'goods_receipt',
            (int) $gr->id
        );

        $req = $po->purchaseRequest?->stock_requisition_id
            ? StockRequisition::find($po->purchaseRequest->stock_requisition_id)
            : null;
        if (!$req) {
            return;
        }
        $full = $po->isFullyReceived();
        $title = $full ? 'สินค้าตามใบสั่งซื้อรับเข้าคลังครบแล้ว' : 'สินค้าตามใบสั่งซื้อรับเข้าคลังบางส่วน';
        $message = 'PO ' . $po->reference_no . ($full ? ' รับเข้าครบแล้ว' : ' รับเข้าบางส่วนแล้ว') . ' พร้อมตรวจสต็อกสำหรับใบเบิก ' . $req->requisition_no;
        $reqUrl = route('stock-requisition.show', encrypt($req->id));
        $notifier->send($req->requester_id, $title, $message, $reqUrl, 'stock_requisition', (int) $req->id);
        $notifier->sendToPermissions((int) $req->parent_id, ['disburse stock requisition'], $title, $message, $reqUrl, 'stock_requisition', (int) $req->id);
    }

    /**
     * ปิด PO ที่รับครบ ยกเว้น PO ฉุกเฉินที่ยังรออนุมัติย้อนหลัง
     */
    public function closeFullyReceived(PurchaseOrder $po, int $userId): void
    {
        if ($po->status !== 'submitted' || !$po->isFullyReceived()) {
            return;
        }

        $po->status = 'closed';
        if (empty($po->closed_at)) {
            $po->setAttribute('closed_at', now());
        }
        if (empty($po->closed_reason)) {
            $po->setAttribute('closed_reason', 'รับสินค้าครบตามใบสั่งซื้อแล้ว');
        }
        if (empty($po->closed_by)) {
            $po->setAttribute('closed_by', $userId);
        }
        $po->save();
        app(\App\Services\Warehouse\PurchaseOrderCloseService::class)->cancelPendingForPo((int) $po->id);
        app(ProcurementNotifier::class)->orderClosedForPayment($po);
    }

    /**
     * ตรวจว่าทุกบรรทัดที่รับอยู่ใน PO และยอดรวมไม่เกินจำนวนคงเหลือ
     *
     * @param array<int, array<string, mixed>> $rows
     *
     * @throws InvalidArgumentException
     */
    public function assertWithinPurchaseOrder(PurchaseOrder $po, array $rows): void
    {
        $received = GoodsReceiptItem::getReceivedByPoItem((int) $po->id);
        $incoming = [];
        foreach ($rows as $row) {
            // จำนวนรับ = ของที่ผ่านตรวจและเข้าสต็อก ส่วนเคลมและพักตรวจนับแยก รวมกันต้องไม่เกินยอดคงเหลือ
            $qty = (float) ($row['received_quantity'] ?? 0)
                + (float) ($row['claim_qty'] ?? 0)
                + (float) ($row['quarantine_qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $poItem = $po->items->firstWhere('id', (int) ($row['purchase_order_item_id'] ?? 0));
            if (!$poItem) {
                throw new InvalidArgumentException(__('รายการ :item ไม่อยู่ในใบสั่งซื้อนี้ จึงรับเข้าไม่ได้', ['item' => $row['item_name'] ?? '-']));
            }
            if ($poItem->stock_item_id && !empty($row['stock_item_id']) && (int) $row['stock_item_id'] !== (int) $poItem->stock_item_id) {
                throw new InvalidArgumentException(__('รายการ :item ไม่ตรงกับสินค้าในใบสั่งซื้อ', ['item' => $poItem->item_name]));
            }
            $incoming[$poItem->id] = ($incoming[$poItem->id] ?? 0) + $qty;
            $remaining = max(0, (float) $poItem->quantity - (float) ($received[$poItem->id] ?? 0));
            if ($incoming[$poItem->id] > $remaining + 0.0001) {
                throw new InvalidArgumentException(__('รายการ :item รับได้สูงสุด :max :unit', [
                    'item' => $poItem->item_name,
                    'max' => number_format($remaining, 0),
                    'unit' => $poItem->unit,
                ]));
            }
        }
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
