<?php

namespace App\Services\Warehouse;

use App\Models\StockRequisition;
use App\Models\User;
use App\Services\Marketing\ApproverSignatureService;
use Illuminate\Support\Facades\Storage;

/**
 * ช่องลงนามของใบเบิก ใช้ร่วมกันทั้งหน้าใบเบิก หน้าพิมพ์ และใบส่งมอบ
 *
 * ผู้เบิกแสดงชื่อแทนลายเซ็น ช่องอื่นแสดงลายเซ็นของคนที่ทำรายการจริง ถ้าไม่ได้ตั้งลายเซ็นไว้จะใช้ชื่อแทน
 */
class RequisitionSigners
{
    public function __construct(private readonly ApproverSignatureService $signatures)
    {
    }

    /** @return array<string, array{label: string, src: ?string, text: ?string, name: ?string, at: mixed}> */
    public function for(StockRequisition $req): array
    {
        $requesterName = $req->requester_name ?: $req->requester?->name;
        // ใบเก่าไม่มีผู้ส่งบันทึกไว้ ใช้ผู้สร้างใบ
        $recorder = $req->recorderSigner ?? $req->creator;

        $signers = [
            'requester' => ['label' => __('ผู้เบิก'), 'src' => null, 'text' => $requesterName, 'name' => $requesterName, 'at' => $req->requisition_date ?? $req->created_at],
            'recorder' => $this->person(__('ผู้บันทึก'), $req->recorder_signature, $recorder, $req->recorder_signed_at ?? $req->created_at),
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

    /** @return array{label: string, src: ?string, text: ?string, name: ?string, at: mixed} */
    private function person(string $label, ?string $storedPath, ?User $user, mixed $at): array
    {
        $src = $storedPath && Storage::disk('public')->exists($storedPath)
            ? asset('storage/' . ltrim($storedPath, '/'))
            : ($user ? $this->signatures->previewDataUrl($user) : null);

        return ['label' => $label, 'src' => $src, 'text' => $src ? null : $user?->name, 'name' => $user?->name, 'at' => $user ? $at : null];
    }
}
