<?php

namespace App\Services\Warehouse;

use App\Models\PurchaseOrder;
use App\Services\Warehouse\Concerns\BuildsSignerSlots;

/**
 * ช่องลงนามของใบสั่งซื้อ ใช้ร่วมกันทั้งหน้ารายละเอียดและหน้าพิมพ์
 */
class PurchaseOrderSigners
{
    use BuildsSignerSlots;

    /** @return array<string, array{label: string, src: ?string, text: ?string, name: ?string, at: mixed}> */
    public function for(PurchaseOrder $po): array
    {
        // ระหว่างรอผู้บริหาร ช่อง order_approver ยังเป็นลายเซ็นหัวหน้าคลัง จึงไม่นำมาแสดงแทนผู้บริหาร
        $waitingExecutive = $po->head_approved_by && !$po->executive_approved_by;

        $signers = ['preparer' => $this->person(__('ผู้จัดทำ'), null, $po->creator, $po->created_at)];
        if (!$po->is_emergency || $po->head_approved_by) {
            $signers['head'] = $this->person(
                __('หัวหน้าคลัง'),
                $po->head_approver_signature ?: ($waitingExecutive ? $po->order_approver_signature : null),
                $po->headApprover,
                $po->head_approved_at
            );
        }
        $signers['executive'] = $this->person(
            __('ผู้บริหาร'),
            $po->executive_approver_signature ?: ($waitingExecutive ? null : $po->order_approver_signature),
            $po->executiveApprover ?? ($waitingExecutive ? null : $po->orderApproverSigner),
            $po->executive_approved_at ?? $po->emergency_approved_at
        );

        return $signers;
    }
}
