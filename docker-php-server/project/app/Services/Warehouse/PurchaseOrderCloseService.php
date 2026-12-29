<?php

namespace App\Services\Warehouse;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderCloseRequest;
use App\Models\StockRequisition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * ข้อ 4: ปิดใบสั่งซื้อที่ผู้ขายส่งไม่ครบผ่านสายอนุมัติ 3 ขั้น (คลังขอปิด → หัวหน้าคลัง → ผู้บริหาร)
 */
class PurchaseOrderCloseService
{
    public function requestClose(PurchaseOrder $po, int $userId, string $reason): PurchaseOrderCloseRequest
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException(__('กรุณาระบุเหตุผลการขอปิดใบสั่งซื้อแบบรับไม่ครบ'));
        }

        return DB::transaction(function () use ($po, $userId, $trimmed) {
            $lockedPo = PurchaseOrder::with('items')->lockForUpdate()->findOrFail($po->id);

            if ($lockedPo->status === 'emergency_pending_approval' || ($lockedPo->is_emergency && empty($lockedPo->emergency_approved_by))) {
                throw new InvalidArgumentException(__('ต้องอนุมัติใบสั่งซื้อฉุกเฉินก่อนขอปิด'));
            }
            if ($lockedPo->status !== 'submitted') {
                throw new InvalidArgumentException(__('สามารถขอปิดแบบรับไม่ครบได้เฉพาะใบสั่งซื้อที่อยู่ระหว่างรอรับของเท่านั้น'));
            }
            if ($lockedPo->isFullyReceived()) {
                throw new InvalidArgumentException(__('ใบสั่งซื้อนี้รับของครบแล้ว'));
            }

            $receivedByItem = GoodsReceiptItem::getReceivedByPoItem((int) $lockedPo->id);
            $totalReceived = array_sum(array_map('floatval', $receivedByItem));
            if ($totalReceived <= 0) {
                throw new InvalidArgumentException(__('ยังไม่มีการรับของในใบสั่งซื้อนี้ กรุณาใช้การยกเลิกใบสั่งซื้อแทน'));
            }

            $hasPending = PurchaseOrderCloseRequest::where('purchase_order_id', $lockedPo->id)
                ->whereIn('status', ['pending_head', 'pending_executive'])
                ->lockForUpdate()
                ->exists();
            if ($hasPending) {
                throw new InvalidArgumentException(__('ใบสั่งซื้อนี้มีคำขอปิดแบบรับไม่ครบที่รออนุมัติอยู่แล้ว'));
            }

            $req = PurchaseOrderCloseRequest::create([
                'parent_id' => $lockedPo->parent_id,
                'purchase_order_id' => $lockedPo->id,
                'reason' => $trimmed,
                'status' => 'pending_head',
                'requested_by' => $userId,
                'requested_at' => now(),
            ]);

            app(WarehouseNotifier::class)->sendToPermissions(
                (int) $lockedPo->parent_id,
                ['approve purchase order'],
                'คำขอปิดใบสั่งซื้อแบบรับไม่ครบ: ' . $lockedPo->reference_no,
                'PO ' . $lockedPo->reference_no . ' ขอปิดแบบรับไม่ครบ เหตุผล: ' . $trimmed . ' รอหัวหน้าคลังพิจารณา',
                route('purchase-order.show', encrypt($lockedPo->id)),
                'purchase_order',
                (int) $lockedPo->id
            );

            return $req;
        }, 3);
    }

    public function approveClose(PurchaseOrderCloseRequest $closeRequest, int $userId, string $tier, ?string $note = null): PurchaseOrderCloseRequest
    {
        if (!in_array($tier, ['head', 'executive'], true)) {
            throw new InvalidArgumentException(__('ระดับการอนุมัติไม่ถูกต้อง'));
        }

        return DB::transaction(function () use ($closeRequest, $userId, $tier, $note) {
            $lockedReq = PurchaseOrderCloseRequest::lockForUpdate()->findOrFail($closeRequest->id);
            $lockedPo = PurchaseOrder::with(['items', 'purchaseRequest'])->lockForUpdate()->findOrFail($lockedReq->purchase_order_id);

            if ($lockedPo->status !== 'submitted') {
                throw new InvalidArgumentException(__('สถานะใบสั่งซื้อเปลี่ยนไปแล้ว ไม่สามารถอนุมัติคำขอปิดได้'));
            }

            if ($tier === 'head') {
                if ($lockedReq->status !== 'pending_head') {
                    throw new InvalidArgumentException(__('คำขอปิดนี้ไม่ได้อยู่ในขั้นตอนรอหัวหน้าคลังอนุมัติ'));
                }
                if ((int) $lockedReq->requested_by === $userId) {
                    throw new InvalidArgumentException(__('ผู้ขอปิดใบสั่งซื้อไม่สามารถอนุมัติคำขอของตนเองได้'));
                }

                $lockedReq->head_approved_by = $userId;
                $lockedReq->head_approved_at = now();
                $lockedReq->head_note = $note ? trim($note) : null;
                $lockedReq->status = 'pending_executive';
                $lockedReq->save();

                app(WarehouseNotifier::class)->sendToPermissions(
                    (int) $lockedPo->parent_id,
                    ['executive approve purchase order'],
                    'คำขอปิดใบสั่งซื้อรับไม่ครบรอผู้บริหาร: ' . $lockedPo->reference_no,
                    'หัวหน้าคลังอนุมัติคำขอปิด PO ' . $lockedPo->reference_no . ' แล้ว รอผู้บริหารพิจารณา',
                    route('purchase-order.show', encrypt($lockedPo->id)),
                    'purchase_order',
                    (int) $lockedPo->id
                );

                return $lockedReq->fresh();
            }

            // Executive final approval
            if ($lockedReq->status !== 'pending_executive') {
                throw new InvalidArgumentException(__('คำขอปิดนี้ไม่ได้อยู่ในขั้นตอนรอผู้บริหารอนุมัติ'));
            }
            if ((int) $lockedReq->requested_by === $userId || (int) $lockedReq->head_approved_by === $userId) {
                throw new InvalidArgumentException(__('ผู้ขอปิด หัวหน้าคลัง และผู้บริหารต้องเป็นคนละคนกัน'));
            }

            $lockedReq->executive_approved_by = $userId;
            $lockedReq->executive_approved_at = now();
            $lockedReq->executive_note = $note ? trim($note) : null;
            $lockedReq->status = 'approved';
            $lockedReq->save();

            // ปิด PO
            $lockedPo->status = 'closed';
            if (Schema::hasColumn('purchase_orders', 'closed_reason')) {
                $lockedPo->setAttribute('closed_reason', $lockedReq->reason);
            }
            if (Schema::hasColumn('purchase_orders', 'closed_by')) {
                $lockedPo->setAttribute('closed_by', $userId);
            }
            if (Schema::hasColumn('purchase_orders', 'closed_at')) {
                $lockedPo->setAttribute('closed_at', now());
            }
            $lockedPo->save();

            // ปิดคิวติดตามผู้ขายของใบรับใน PO นี้ไม่ให้ค้าง
            if (Schema::hasColumn('goods_receipts', 'vendor_replacement_status')) {
                GoodsReceipt::where('purchase_order_id', $lockedPo->id)
                    ->where('status', 'received')
                    ->where(fn ($q) => $q->whereNull('vendor_replacement_status')->orWhere('vendor_replacement_status', '!=', 'resolved'))
                    ->update(['vendor_replacement_status' => 'resolved']);
            }

            $notifier = app(WarehouseNotifier::class);
            $poUrl = route('purchase-order.show', encrypt($lockedPo->id));
            $notifier->send(
                (int) $lockedReq->requested_by,
                'อนุมัติปิดใบสั่งซื้อรับไม่ครบแล้ว: ' . $lockedPo->reference_no,
                'ผู้บริหารอนุมัติปิด PO ' . $lockedPo->reference_no . ' เรียบร้อยแล้ว',
                $poUrl,
                'purchase_order',
                (int) $lockedPo->id
            );

            // แจ้งการเงินว่า PO ปิดแล้ว จ่ายเฉพาะของที่รับได้
            app(ProcurementNotifier::class)->orderClosedForPayment($lockedPo);

            // แจ้งใบเบิกที่รอของจาก PO นี้ว่าส่วนที่เหลือไม่มา สามารถเปิดใบขอซื้อใหม่ได้
            $reqId = $lockedPo->purchaseRequest?->stock_requisition_id;
            if ($reqId) {
                $stockReq = StockRequisition::find($reqId);
                if ($stockReq) {
                    $reqUrl = route('stock-requisition.show', encrypt($stockReq->id));
                    $msg = 'PO ' . $lockedPo->reference_no . ' ปิดแบบรับไม่ครบ ส่วนที่เหลือจะไม่มาส่ง สามารถเปิดใบขอซื้อใหม่สำหรับใบเบิก ' . $stockReq->requisition_no . ' ได้';
                    $notifier->send((int) $stockReq->requester_id, 'ใบสั่งซื้อปิดแบบรับไม่ครบ', $msg, $reqUrl, 'stock_requisition', (int) $stockReq->id);
                    $notifier->sendToPermissions((int) $stockReq->parent_id, ['manage stock', 'create purchase request'], 'ใบสั่งซื้อปิดแบบรับไม่ครบ', $msg, $reqUrl, 'stock_requisition', (int) $stockReq->id);
                }
            }

            return $lockedReq->fresh();
        }, 3);
    }

    public function rejectClose(PurchaseOrderCloseRequest $closeRequest, int $userId, string $reason): PurchaseOrderCloseRequest
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException(__('กรุณาระบุเหตุผลการไม่อนุมัติคำขอปิดใบสั่งซื้อ'));
        }

        return DB::transaction(function () use ($closeRequest, $userId, $trimmed) {
            $lockedReq = PurchaseOrderCloseRequest::lockForUpdate()->findOrFail($closeRequest->id);
            $lockedPo = PurchaseOrder::lockForUpdate()->findOrFail($lockedReq->purchase_order_id);

            if (!$lockedReq->isPending()) {
                throw new InvalidArgumentException(__('คำขอปิดนี้ไม่ได้อยู่ในสถานะรออนุมัติ'));
            }
            if ((int) $lockedReq->requested_by === $userId) {
                throw new InvalidArgumentException(__('ผู้ขอปิดใบสั่งซื้อไม่สามารถพิจารณาคำขอของตนเองได้'));
            }
            if ($lockedReq->status === 'pending_executive' && (int) $lockedReq->head_approved_by === $userId) {
                throw new InvalidArgumentException(__('ผู้ขอปิด หัวหน้าคลัง และผู้บริหารต้องเป็นคนละคนกัน'));
            }

            $lockedReq->status = 'rejected';
            $lockedReq->rejected_by = $userId;
            $lockedReq->rejected_at = now();
            $lockedReq->reject_reason = $trimmed;
            $lockedReq->save();

            app(WarehouseNotifier::class)->send(
                (int) $lockedReq->requested_by,
                'ไม่อนุมัติปิดใบสั่งซื้อรับไม่ครบ: ' . $lockedPo->reference_no,
                'คำขอปิด PO ' . $lockedPo->reference_no . ' ไม่ได้รับอนุมัติ เหตุผล: ' . $trimmed . ' ใบสั่งซื้อยังคงรอรับของต่อ',
                route('purchase-order.show', encrypt($lockedPo->id)),
                'purchase_order',
                (int) $lockedPo->id
            );

            return $lockedReq->fresh();
        }, 3);
    }

    public function cancelClose(PurchaseOrderCloseRequest $closeRequest, int $userId): PurchaseOrderCloseRequest
    {
        return DB::transaction(function () use ($closeRequest, $userId) {
            $lockedReq = PurchaseOrderCloseRequest::lockForUpdate()->findOrFail($closeRequest->id);
            if (!$lockedReq->isPending()) {
                throw new InvalidArgumentException(__('สามารถยกเลิกได้เฉพาะคำขอปิดที่ยังรออนุมัติเท่านั้น'));
            }

            $lockedReq->status = 'cancelled';
            $lockedReq->rejected_by = $userId;
            $lockedReq->rejected_at = now();
            $lockedReq->reject_reason = __('ยกเลิกคำขอปิดโดยผู้ขอ');
            $lockedReq->save();

            return $lockedReq->fresh();
        }, 3);
    }

    /** ถ้ารับของครบจน PO ปิดเองระหว่างมีคำขอปิดค้างอยู่ ให้ยกเลิกคำขอปิดอัตโนมัติ */
    public function cancelPendingForPo(int $purchaseOrderId): void
    {
        if (!Schema::hasTable('purchase_order_close_requests')) {
            return;
        }

        PurchaseOrderCloseRequest::where('purchase_order_id', $purchaseOrderId)
            ->whereIn('status', ['pending_head', 'pending_executive'])
            ->update([
                'status' => 'cancelled',
                'reject_reason' => 'รับสินค้าครบตามใบสั่งซื้อแล้ว',
                'rejected_at' => now(),
            ]);
    }
}
