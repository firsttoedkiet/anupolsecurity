<?php

namespace App\Services\Marketing;

use App\Models\Quotation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/** กฎวงเงินอนุมัติใบเสนอราคา ใช้ร่วมกันทั้งหน้าการตลาดและกล่องรออนุมัติ */
class QuotationApprovalService
{
    public function __construct(
        private MarketingWorkflowLogService $workflowLog,
        private ApproverSignatureService $signatures
    ) {
    }

    /**
     * หัวหน้าฝ่ายการตลาดอนุมัติแล้ว: ยอดรวมสุทธิไม่เกินวงเงินให้จบที่ขั้นนี้ เกินวงเงินส่งต่อผู้บริหาร
     * คำนวณวงเงินใหม่ทุกครั้งที่กดอนุมัติ การแก้ราคาภายหลังจึงเลี่ยงวงเงินไม่ได้
     *
     * @return string|null คำเตือนเรื่องลายเซ็น
     */
    public function completeMkManagerApproval(Quotation $quotation, User $approver, string $fromStatus, ?string $note): ?string
    {
        $parentId = (int) $quotation->parent_id;
        $needsExecutive = $quotation->requiresExecutiveApproval();

        $quotation->mk_manager_reviewed_by = (int) $approver->id;
        $quotation->mk_manager_reviewed_at = Carbon::now();
        $quotation->approval_status = $needsExecutive ? 'pending_executive' : 'approved';
        if (!$needsExecutive) {
            // ผลพิจารณาของฉบับก่อนต้องไม่ติดมา ไม่อย่างนั้นเอกสารจะพิมพ์ชื่อผู้บริหารที่ไม่ได้อนุมัติฉบับนี้
            $quotation->executive_reviewed_by = null;
            $quotation->executive_reviewed_at = null;
            $quotation->executive_note = null;
        }
        $quotation->save();
        $signatureWarning = $this->signatures->stamp($quotation, 'proposer', $approver);

        if ($needsExecutive) {
            $this->workflowLog->record(
                $parentId,
                'quotation',
                (int) $quotation->id,
                'mk_manager_approve',
                $fromStatus,
                'pending_executive',
                $note ?: __('หัวหน้าฝ่ายการตลาดตรวจสอบแล้ว ถูกต้อง — ส่งต่อผู้บริหารอนุมัติ')
            );
            $this->notifyExecutives($quotation);

            return $signatureWarning;
        }

        $withinLimit = __('อนุมัติโดยหัวหน้าฝ่ายการตลาด (ยอดรวม ฿:total ไม่เกินวงเงิน ฿:limit)', [
            'total' => number_format((float) $quotation->grand_total, 2),
            'limit' => number_format($quotation->approvalThresholdAmount(), 2),
        ]);
        $this->workflowLog->record(
            $parentId,
            'quotation',
            (int) $quotation->id,
            'mk_manager_approve_within_threshold',
            $fromStatus,
            'approved',
            $withinLimit . ($note ? ' | ' . $note : '')
        );
        $this->workflowLog->notifyRoles(
            $parentId,
            ['Marketing'],
            'quotation_approved_within_threshold',
            __('ใบเสนอราคาอนุมัติแล้ว พร้อมนำเสนอลูกค้า') . ': ' . $quotation->quotation_prefix_id,
            ($quotation->customer_name ?: '-') . ' | ' . $withinLimit,
            route('marketing.v24.quotation.show', $quotation->id),
            'quotations',
            (int) $quotation->id
        );

        return $signatureWarning;
    }

    public function notifyExecutives(Quotation $quotation): void
    {
        $this->workflowLog->notifyRoles(
            (int) $quotation->parent_id,
            ['CEO', 'owner'],
            'quotation_pending_executive',
            __('ใบเสนอราคารอผู้บริหารอนุมัติ') . ': ' . $quotation->quotation_prefix_id,
            ($quotation->customer_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $quotation->grand_total, 2)]),
            route('marketing.v24.quotation.show', $quotation->id),
            'quotations',
            (int) $quotation->id
        );

        // ข้อ #30 จะเพิ่มบริการแจ้ง LINE ภายหลัง ถ้ายังไม่มีหรือส่งไม่สำเร็จต้องไม่ขวางการอนุมัติ
        $lineAlert = 'App\\Services\\ExecutiveLineAlertService';
        if (class_exists($lineAlert)) {
            try {
                app($lineAlert)->notifyQuotationExceedingThreshold($quotation);
            } catch (\Throwable $e) {
                Log::warning('Executive LINE alert failed', ['quotation_id' => $quotation->id, 'message' => $e->getMessage()]);
            }
        }
    }
}
