<?php

namespace App\Services\Marketing;

use App\Models\SecurityEmploymentContract;
use App\Services\ExecutiveLineAlertService;

/** แจ้งผู้บริหารว่าสัญญาจ้างรออนุมัติ ใช้ร่วมกันทั้งหน้าการตลาดและกล่องรออนุมัติ */
class ContractApprovalNotifier
{
    public function __construct(
        private readonly MarketingWorkflowLogService $workflowLog,
        private readonly ExecutiveLineAlertService $lineAlert
    ) {
    }

    public function notifyExecutives(SecurityEmploymentContract $contract): void
    {
        $this->workflowLog->notifyRoles(
            (int) $contract->parent_id,
            ['CEO', 'owner'],
            'contract_pending_executive',
            __('สัญญาจ้างรอผู้บริหารอนุมัติ') . ': ' . $contract->contract_no,
            ($contract->employer_company_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $contract->total_amount, 2)]),
            route('marketing.v24.contract.show', $contract->id),
            'security_employment_contracts',
            (int) $contract->id,
            'critical'
        );
        $this->lineAlert->notifyContractPendingSignature($contract);
    }
}
