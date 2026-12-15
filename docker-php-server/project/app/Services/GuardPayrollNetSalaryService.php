<?php

namespace App\Services;

use App\Models\PayRoll;

/**
 * ยอดเงินสุทธิของ payroll ยามหลังรวมรายได้/หักที่กรอกบนสลิปและหักจากระบบ
 */
final class GuardPayrollNetSalaryService
{
    public function __construct(
        private GuardPayrollSlipManualLinesService $slipManualLinesService
    ) {
    }

    public function recalculateNetSalary(PayRoll $payroll): string
    {
        if (($payroll->payroll_kind ?? 'guard') === 'user') {
            return (string) $payroll->salary;
        }

        $sd = $payroll->SalaryData();
        $gross = (float) preg_replace('/[^0-9.]/', '', $sd['total_salary'] ?? '0');
        $otPay = (float) ($sd['ot_pay'] ?? 0);
        $late = (float) ($sd['total_late_fine'] ?? 0);
        $early = (float) ($sd['total_early_checkout_fine'] ?? 0);
        $ss = (float) ($sd['social_security'] ?? 0);
        $wht = (float) ($sd['withholding_tax'] ?? 0);

        $withdraw = (float) $payroll->getWithdrawDeductions()['total'];
        $debt = (float) $payroll->getAcceptTheDebtDeductions()['total'];
        $stock = (float) $payroll->getStockRequisitionDeductions()['total'];

        $manualEarn = $this->slipManualLinesService->totalManualEarnings($payroll);
        $manualDed = $this->slipManualLinesService->totalManualDeductions($payroll);

        $net = $gross + $otPay - $late - $early + $manualEarn - $withdraw - $debt - $stock - $ss - $wht - $manualDed;

        return (string) round(max(0, $net), 2);
    }
}
