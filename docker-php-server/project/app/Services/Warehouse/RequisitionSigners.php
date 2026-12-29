<?php

namespace App\Services\Warehouse;

use App\Models\StockRequisition;
use App\Services\Warehouse\Concerns\BuildsSignerSlots;

/**
 * ช่องลงนามของใบเบิก ใช้ร่วมกันทั้งหน้าใบเบิก หน้าพิมพ์ และใบส่งมอบ
 *
 * แสดงลายเซ็นของคนที่ทำรายการจริง ถ้าไม่ได้ตั้งลายเซ็นไว้จะใช้ชื่อแทน
 * ผู้เบิกได้ลายเซ็นเมื่อเป็นคนส่งใบเอง ถ้าคนอื่นบันทึกแทนจะแสดงแค่ชื่อ
 */
class RequisitionSigners
{
    use BuildsSignerSlots;

    /** @return array<string, array{label: string, src: ?string, text: ?string, name: ?string, at: mixed}> */
    public function for(StockRequisition $req): array
    {
        $requesterName = $req->requester_name ?: $req->requester?->name;
        // ใบเก่าไม่มีผู้ส่งบันทึกไว้ ใช้ผู้สร้างใบ
        $recorder = $req->recorderSigner ?? $req->creator;

        $recorderSlot = $this->person(__('ผู้บันทึก'), $req->recorder_signature, $recorder, $req->recorder_signed_at ?? $req->created_at);
        $ownSignature = $recorder && (int) $recorder->id === (int) $req->requester_id ? $recorderSlot['src'] : null;

        $signers = [
            'requester' => ['label' => __('ผู้เบิก'), 'src' => $ownSignature, 'text' => $ownSignature ? null : $requesterName, 'name' => $requesterName, 'at' => $req->requisition_date ?? $req->created_at],
            'recorder' => $recorderSlot,
        ];
        if ($req->warehouse_checked_by) {
            $signers['staff'] = $this->person(__('เจ้าหน้าที่คลัง'), $req->warehouse_check_signature, $req->warehouseChecker, $req->warehouse_checked_at);
        }
        if ($req->head_approved_by || $req->head_signature) {
            $signers['head'] = $this->person(__('หัวหน้าคลัง'), $req->head_signature, $req->headApprover, $req->head_approved_at);
        }
        if ($req->executive_approved_by || $req->executive_signature || $req->requires_executive_approval) {
            $signers['executive'] = $this->person(__('ผู้บริหาร'), $req->executive_signature, $req->executiveApprover, $req->executive_approved_at);
        }
        $signers['disburser'] = $this->person(__('ผู้อนุมัติจ่าย'), $req->approver_disburse_signature, $req->disburser, $req->disbursed_at);

        return $signers;
    }

    /**
     * ช่องผู้รับของในใบส่งมอบ มีข้อมูลเมื่อยืนยันรับในระบบแล้วเท่านั้น
     *
     * @return array{label: string, src: ?string, text: ?string, name: ?string, at: mixed}|null
     */
    public function receiver(StockRequisition $req): ?array
    {
        return $req->received_at && $req->receiver
            ? $this->person(__('ผู้รับของ'), null, $req->receiver, $req->received_at)
            : null;
    }
}
