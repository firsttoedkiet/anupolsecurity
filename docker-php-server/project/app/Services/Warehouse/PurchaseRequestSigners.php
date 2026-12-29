<?php

namespace App\Services\Warehouse;

use App\Models\PurchaseRequest;
use App\Services\Warehouse\Concerns\BuildsSignerSlots;

/**
 * ช่องลงนามของใบขอซื้อ ใช้ร่วมกันทั้งหน้ารายละเอียดและหน้าพิมพ์
 */
class PurchaseRequestSigners
{
    use BuildsSignerSlots;

    /** @return array<string, array{label: string, src: ?string, text: ?string, name: ?string, at: mixed}> */
    public function for(PurchaseRequest $pr): array
    {
        $preparer = $this->person(__('ผู้จัดทำ'), $pr->preparer_signature, $pr->preparerSigner, $pr->preparer_signed_at);
        if (!$preparer['name']) {
            // ใบเก่าไม่มีผู้ส่งบันทึกไว้ ใช้ชื่อผู้ขอซื้อ
            $preparer['name'] = $pr->requester_name ?: $pr->requester?->name;
            $preparer['text'] = $preparer['src'] ? null : $preparer['name'];
        }

        $signers = ['preparer' => $preparer];
        if ($pr->reviewer_signed_by || $pr->reviewer_signature) {
            $signers['reviewer'] = $this->person(__('ผู้ตรวจสอบ'), $pr->reviewer_signature, $pr->reviewerSigner, $pr->reviewer_signed_at);
        }
        $signers['approver'] = $this->person(__('ผู้อนุมัติ'), $pr->approver_signature, $pr->approverSigner, $pr->approver_signed_at);

        return $signers;
    }
}
