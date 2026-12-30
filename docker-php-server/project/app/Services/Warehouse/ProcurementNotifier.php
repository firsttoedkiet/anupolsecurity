<?php

namespace App\Services\Warehouse;

use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\ExecutiveLineAlertService;
use Illuminate\Support\Facades\Auth;

/**
 * แจ้งเตือนขั้นตอนใบขอซื้อและใบสั่งซื้อตาม Flow 02
 */
class ProcurementNotifier
{
    public function __construct(private readonly WarehouseNotifier $notifier, private readonly ExecutiveLineAlertService $lineAlert)
    {
    }

    /** คลังเปิดใบขอซื้อจากของขาดหรือรายการเตือนสต็อก ให้จัดซื้อทำต่อ */
    public function requestDrafted(PurchaseRequest $pr): void
    {
        $this->toPermission($pr, 'create purchase order', 'ใบขอซื้อของที่ต้องเติม รอจัดซื้อ', 'เหตุผล: ' . $pr->purchase_reason . ' กรุณาตรวจรายการและส่งขออนุมัติ');
    }

    public function requestSubmitted(PurchaseRequest $pr): void
    {
        $this->toPermission($pr, 'approve purchase request', 'ใบขอซื้อรออนุมัติ', 'รอหัวหน้าคลังพิจารณา');
    }

    public function requestApproved(PurchaseRequest $pr): void
    {
        $this->toPermission($pr, 'create purchase order', 'ใบขอซื้ออนุมัติแล้ว', 'อนุมัติแล้ว กรุณาจัดทำใบสั่งซื้อ');
    }

    public function requestRejected(PurchaseRequest $pr): void
    {
        $this->toUsers($pr, [$pr->created_by, $pr->requester_id], 'ใบขอซื้อถูกส่งกลับแก้ไข', 'ถูกส่งกลับแก้ไข เหตุผล: ' . $pr->reject_reason . ' แก้ไขแล้วส่งใหม่หรือยกเลิกได้');
    }

    public function requestCancelled(PurchaseRequest $pr, string $previousStatus): void
    {
        $text = 'ถูกยกเลิก เหตุผล: ' . $pr->cancel_reason;
        $this->toUsers($pr, [$pr->created_by, $pr->requester_id, $pr->stockRequisition?->requester_id], 'ยกเลิกใบขอซื้อ', $text);
        // ร่างที่ยังไม่เคยส่ง ผู้อนุมัติยังไม่เกี่ยวข้อง
        if ($previousStatus !== 'draft' || $pr->reject_reason) {
            $this->toPermission($pr, 'approve purchase request', 'ยกเลิกใบขอซื้อ', $text);
        }
    }

    public function orderSubmitted(PurchaseOrder $po): void
    {
        $this->toPermission($po, 'approve purchase order', 'ใบสั่งซื้อรอหัวหน้าคลังอนุมัติ', 'รอหัวหน้าคลังพิจารณา');
    }

    public function orderHeadApproved(PurchaseOrder $po): void
    {
        $this->toPermission($po, 'executive approve purchase order', 'ใบสั่งซื้อรอผู้บริหารอนุมัติ', 'หัวหน้าคลังอนุมัติแล้ว รอผู้บริหารพิจารณา', null, 'critical');
        $this->lineAlert->notifyPurchaseOrder($po);
    }

    public function orderApproved(PurchaseOrder $po): void
    {
        if ($po->is_emergency) {
            $this->toUsers($po, [$po->created_by], 'ใบสั่งซื้ออนุมัติแล้ว', 'ผู้บริหารอนุมัติย้อนหลังแล้ว');

            return;
        }
        $title = 'ใบสั่งซื้ออนุมัติแล้ว';
        $text = 'ผู้บริหารอนุมัติแล้ว กรุณาส่งใบสั่งซื้อให้ผู้ขาย';
        $this->toUsers($po, [$po->created_by], $title, $text);
        // แจ้งคนอื่นที่ส่งแทนได้ด้วย เผื่อผู้จัดทำลาหยุด
        $this->toPermission($po, 'edit purchase order', $title, $text, fn (User $user) => (int) $user->id !== (int) $po->created_by);
    }

    public function orderRejected(PurchaseOrder $po): void
    {
        $this->toUsers($po, [$po->created_by], 'ใบสั่งซื้อไม่ได้รับอนุมัติ', 'ไม่ได้รับอนุมัติ เหตุผล: ' . $po->reject_reason . ' แก้ไขแล้วส่งใหม่หรือยกเลิกได้');
    }

    public function orderCancelled(PurchaseOrder $po, string $previousStatus): void
    {
        $text = 'ถูกยกเลิก เหตุผล: ' . $po->cancel_reason;
        $this->toUsers($po, [$po->created_by, $po->purchaseRequest?->created_by, $po->head_approved_by, $po->executive_approved_by], 'ยกเลิกใบสั่งซื้อ', $text);
        if ($previousStatus === 'pending_executive_approval') {
            $this->toPermission($po, 'executive approve purchase order', 'ยกเลิกใบสั่งซื้อ', $text);
        } elseif (!$po->head_approved_by && ($previousStatus !== 'draft' || $po->reject_reason)) {
            $this->toPermission($po, 'approve purchase order', 'ยกเลิกใบสั่งซื้อ', $text);
        }
    }

    /** ข้อ 3: แจ้งการเงินเมื่อใบสั่งซื้อปิดแล้ว (รับครบหรือปิดไม่ครบ) เพื่อให้ตั้งหนี้หรือจ่ายเงินได้ */
    public function orderClosedForPayment(PurchaseOrder $po): void
    {
        $this->toPermission($po, 'verify 3way match', 'ใบสั่งซื้อปิดแล้ว จ่ายเงินได้', 'ปิดใบสั่งซื้อแล้ว สามารถตั้งหนี้หรือยืนยันการจ่ายเงินให้ผู้ขายได้');
    }

    /** ข้อ 8: แจ้งผู้บริหารเมื่อออกหรือส่งใหม่ใบสั่งซื้อฉุกเฉิน (ครบ 5 ข้อมูล: เลข PO, เหตุผล, ผู้จัดทำ, ยอดเงิน, สถานะ) */
    public function emergencyOrderSubmitted(PurchaseOrder $po): void
    {
        $po->loadMissing(['creator', 'items']);
        $creatorName = $po->creator?->name ?? '-';
        $amount = number_format((float) $po->net_amount, 2);
        $statusLabel = PurchaseOrder::$statuses[$po->status] ?? $po->status;
        $reason = (string) ($po->emergency_reason ?: '-');

        $text = sprintf(
            'ใบสั่งซื้อฉุกเฉินรอตรวจอนุมัติย้อนหลัง | เหตุผล: %s | ผู้จัดทำ: %s | ยอดเงิน: %s บาท | สถานะ: %s',
            $reason,
            $creatorName,
            $amount,
            $statusLabel
        );
        $this->toPermission($po, 'approve emergency purchase order', 'ใบสั่งซื้อฉุกเฉินรอผู้บริหารอนุมัติ', $text, null, 'critical');
        $this->lineAlert->notifyPurchaseOrder($po);
    }

    /** ข้อ 8: แจ้งเตือนผู้บริหารเมื่อใบสั่งซื้อฉุกเฉินเกินกำหนดอนุมัติ */
    public function emergencyOrderOverdue(PurchaseOrder $po, int $overdueDays): void
    {
        $po->loadMissing(['creator', 'items']);
        $creatorName = $po->creator?->name ?? '-';
        $amount = number_format((float) $po->net_amount, 2);
        $statusLabel = PurchaseOrder::$statuses[$po->status] ?? $po->status;
        $reason = (string) ($po->emergency_reason ?: '-');

        $text = sprintf(
            'เกินกำหนดอนุมัติ %d วัน | เหตุผล: %s | ผู้จัดทำ: %s | ยอดเงิน: %s บาท | สถานะ: %s',
            $overdueDays,
            $reason,
            $creatorName,
            $amount,
            $statusLabel
        );
        $this->toPermission($po, 'approve emergency purchase order', 'ใบสั่งซื้อฉุกเฉินเกินกำหนดอนุมัติ', $text);
    }

    private function toPermission(PurchaseRequest|PurchaseOrder $doc, string $permission, string $title, string $text, ?callable $only = null, string $severity = 'info'): void
    {
        [$number, $url, $type] = $this->describe($doc);
        $this->notifier->sendToPermissions((int) $doc->parent_id, [$permission], $title . ': ' . $number, $number . ' ' . $text, $url, $type, (int) $doc->id, $only, [], $severity);
    }

    /** @param array<int, int|string|null> $userIds */
    private function toUsers(PurchaseRequest|PurchaseOrder $doc, array $userIds, string $title, string $text): void
    {
        [$number, $url, $type] = $this->describe($doc);
        foreach (array_unique(array_filter(array_map('intval', $userIds))) as $userId) {
            if ($userId !== (int) Auth::id()) {
                $this->notifier->send($userId, $title . ': ' . $number, $number . ' ' . $text, $url, $type, (int) $doc->id);
            }
        }
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function describe(PurchaseRequest|PurchaseOrder $doc): array
    {
        $isOrder = $doc instanceof PurchaseOrder;

        return [
            (string) ($doc->reference_no ?: $doc->document_no),
            route($isOrder ? 'purchase-order.show' : 'purchase-request.show', encrypt($doc->id)),
            $isOrder ? 'purchase_order' : 'purchase_request',
        ];
    }
}
