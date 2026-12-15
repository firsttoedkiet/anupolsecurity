<?php

namespace App\Services;

use App\Models\GeneralSetting;
use App\Models\PayRoll;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * สร้างข้อมูลสลิปเงินเดือนพนักงาน (user payroll) สำหรับ view/พิมพ์
 */
final class UserPayrollSlipViewDataService
{
    public function __construct(
        private GuardPayrollSlipManualLinesService $slipManualLines,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function buildFromPayroll(PayRoll $payroll): array
    {
        $salaryData = $payroll->SalaryData();
        $withdrawData = $payroll->getWithdrawDeductions();
        $acceptTheDebtData = $payroll->getAcceptTheDebtDeductions();
        $stockRequisitionData = $payroll->getStockRequisitionDeductions();

        $grossSalary = (float) preg_replace('/[^0-9.]/', '', $salaryData['total_salary'] ?? '0');
        $otPay = (float) ($salaryData['ot_pay'] ?? 0);
        $totalLateFine = (float) preg_replace('/[^0-9.]/', '', $salaryData['total_late_fine'] ?? '0');
        $ud = $payroll->UserData;
        $guardDetail = optional($ud)->guards;
        $deductWithholdingTax = (bool) (optional($ud)->deduct_withholding_tax ?? optional($guardDetail)->deduct_withholding_tax);
        $deductSocialSecurity = (bool) (optional($ud)->deduct_social_security ?? optional($guardDetail)->deduct_social_security);
        $taxableBase = max(0, $grossSalary + $otPay - $totalLateFine);
        $withheldTax = $deductWithholdingTax ? round($taxableBase * (Pnd3Service::WITHHOLDING_RATE / 100), 2) : 0;
        $socialSecurity = 0.0;
        if ($deductSocialSecurity) {
            $socialSecurityBase = max(0, $grossSalary - $totalLateFine);
            if ($socialSecurityBase <= 1650) {
                $socialSecurity = 83;
            } elseif ($socialSecurityBase >= 17500) {
                $socialSecurity = 875;
            } else {
                $socialSecurity = round($socialSecurityBase * 0.05, 2);
            }
        }

        $slipCompensation = (float) ($payroll->slip_bonus ?? 0);
        $slipPosition = (float) ($payroll->slip_position_allowance ?? 0);
        $slipService = (float) ($payroll->slip_welfare ?? 0);
        $slipExperience = (float) ($payroll->slip_holiday_pay ?? 0);
        $slipFuel = (float) ($payroll->slip_travel_allowance ?? 0);
        $slipPhone = (float) ($payroll->slip_night_shift_allowance ?? 0);
        $slipDiligence = (float) ($payroll->slip_diligence_allowance ?? 0);
        $slipAbsence = (float) ($payroll->slip_absence_deduction ?? 0);
        $slipHousing = (float) ($payroll->slip_housing_deduction ?? 0);
        $slipLoan = (float) ($payroll->slip_loan_deduction ?? 0);

        $extraEarnTotal = 0.0;
        foreach ($this->slipManualLines->extraEarningsFromModel($payroll) as $earnLine) {
            $extraEarnTotal += (float) ($earnLine['amount'] ?? 0);
        }
        $manualDedTotal = $this->slipManualLines->totalManualDeductions($payroll);
        $wageMonthTotal = round($grossSalary + $otPay, 2);
        $sumIncome = round(
            $wageMonthTotal
            + $slipCompensation
            + $slipPosition
            + $slipService
            + $slipExperience
            + $slipFuel
            + $slipPhone
            + $slipDiligence
            + $extraEarnTotal,
            2
        );
        $whtShow = $deductWithholdingTax ? $withheldTax : 0.0;
        $ssShow = $deductSocialSecurity ? $socialSecurity : 0.0;
        $sumDed = round(
            $totalLateFine
            + (float) $withdrawData['total']
            + (float) $acceptTheDebtData['total']
            + (float) $stockRequisitionData['total']
            + $ssShow
            + $whtShow
            + $manualDedTotal,
            2
        );

        $monthYearLabel = $payroll->salary_month
            ? (string) $payroll->salary_month
            : Carbon::parse((string) $payroll->start_date)->format('Y-m');

        $workUnitDisplay = ($payroll->slip_work_unit !== null && $payroll->slip_work_unit !== '')
            ? (string) $payroll->slip_work_unit
            : '—';

        $payPerHourDisplay = preg_replace('/[^0-9.]/', '', $salaryData['PayPerHour'] ?? '0');
        $tenantSettings = GeneralSetting::getForParent((int) $payroll->parent_id);
        $otRateDisplay = number_format((float) ($tenantSettings['rate_ot'] ?? 0), 2, '.', '');

        $employeeCode = $guardDetail && $guardDetail->guard_id !== null && $guardDetail->guard_id !== ''
            ? guardPrefix().$guardDetail->guard_id
            : (optional($ud)->id ? (string) optional($ud)->id : '—');

        $bankName = optional($guardDetail)->bank_name ?? '—';
        $bankAccount = optional($guardDetail)->bank_account_number
            ?? optional($ud)->bank_account_number
            ?? '—';

        $incomes = $this->buildIncomeRows(
            $grossSalary,
            $otPay,
            $wageMonthTotal,
            $slipCompensation,
            $slipPosition,
            $slipService,
            $slipExperience,
            $slipFuel,
            $slipPhone,
            $slipDiligence,
            $sumIncome,
            $this->slipManualLines->extraEarningsFromModel($payroll)
        );

        $deductions = $this->buildDeductionRows(
            $whtShow,
            $ssShow,
            $totalLateFine,
            $slipAbsence,
            $withdrawData,
            $slipHousing,
            $slipLoan,
            $acceptTheDebtData,
            $stockRequisitionData,
            $this->slipManualLines->extraDeductionsFromModel($payroll)
        );

        return [
            'slip_variant' => 'user',
            'period_start' => $payroll->start_date,
            'period_end' => $payroll->end_date,
            'month_year_label' => $monthYearLabel,
            'payment_date' => $payroll->payment_date,
            'status' => $payroll->status,
            'user_name' => optional($ud)->name,
            'position_display' => optional($ud)->type ?? '—',
            'guard_detail' => $guardDetail,
            'work_unit_display' => $workUnitDisplay,
            'pay_rate_display' => $payPerHourDisplay,
            'ot_rate_display' => $otRateDisplay,
            'rate_unit' => userPayrollRateUnit(optional($ud)->type),
            'employee_code_display' => $employeeCode,
            'bank_name' => $bankName,
            'bank_account' => $bankAccount,
            'incomes' => $incomes,
            'deductions' => $deductions,
            'sum_income' => $sumIncome,
            'sum_ded' => $sumDed,
            'net_salary' => round((float) $payroll->salary, 2),
            'ytd_income' => $payroll->slip_ytd_income,
            'ytd_tax' => $payroll->slip_ytd_tax,
            'ytd_social_security' => $payroll->slip_ytd_social_security,
            'ytd_provident_fund' => $payroll->slip_ytd_provident_fund,
            'payroll_end_date' => $payroll->end_date,
        ];
    }

    /**
     * @param  array<int, array{label: string, amount: float}>  $extraEarnings
     * @return array<int, array{label: string, amount: string}>
     */
    private function buildIncomeRows(
        float $grossSalary,
        float $otPay,
        float $wageMonthTotal,
        float $slipCompensation,
        float $slipPosition,
        float $slipService,
        float $slipExperience,
        float $slipFuel,
        float $slipPhone,
        float $slipDiligence,
        float $sumIncome,
        array $extraEarnings
    ): array {
        $empty = '-';
        $fmtEarn = static fn (float $v): string => abs($v) < 0.00001 ? $empty : number_format($v, 2);

        $incomes = [
            ['label' => 'เงินเดือนค่าจ้าง', 'amount' => $grossSalary <= 0 ? $empty : number_format($grossSalary, 2)],
            ['label' => 'ค่าล่วงเวลา OT', 'amount' => $otPay <= 0 ? $empty : number_format($otPay, 2)],
            ['label' => 'รวมค่าจ้าง/เดือน', 'amount' => $wageMonthTotal <= 0 ? $empty : number_format($wageMonthTotal, 2)],
            ['label' => 'ค่าตอบแทน', 'amount' => $fmtEarn($slipCompensation)],
            ['label' => 'ค่าตำแหน่ง', 'amount' => $fmtEarn($slipPosition)],
            ['label' => 'ค่าบริการ', 'amount' => $fmtEarn($slipService)],
            ['label' => 'ค่าประสบการณ์', 'amount' => $fmtEarn($slipExperience)],
            ['label' => 'ค่าน้ำมัน', 'amount' => $fmtEarn($slipFuel)],
            ['label' => 'ค่าโทรศัพท์', 'amount' => $fmtEarn($slipPhone)],
            ['label' => 'เบี้ยขยัน', 'amount' => $fmtEarn($slipDiligence)],
        ];

        foreach ($extraEarnings as $earnLine) {
            $earnLabel = trim((string) ($earnLine['label'] ?? ''));
            $earnAmt = (float) ($earnLine['amount'] ?? 0);
            if ($earnLabel !== '' || $earnAmt > 0) {
                $incomes[] = [
                    'label' => $earnLabel !== '' ? $earnLine['label'] : 'รายได้อื่น',
                    'amount' => $earnAmt <= 0 ? $empty : number_format($earnAmt, 2),
                ];
            }
        }

        $incomes[] = [
            'label' => 'รวมรับทั้งสิ้น',
            'amount' => abs($sumIncome) < 0.00001 ? $empty : number_format($sumIncome, 2),
        ];

        return $incomes;
    }

    /**
     * @param  array{items: Collection, total: float}  $withdrawData
     * @param  array{items: Collection, total: float}  $acceptTheDebtData
     * @param  array{items: Collection, total: float}  $stockRequisitionData
     * @param  array<int, array{label: string, amount: float}>  $extraDeductions
     * @return array<int, array{label: string, amount: string}>
     */
    private function buildDeductionRows(
        float $whtShow,
        float $ssShow,
        float $totalLateFine,
        float $slipAbsence,
        array $withdrawData,
        float $slipHousing,
        float $slipLoan,
        array $acceptTheDebtData,
        array $stockRequisitionData,
        array $extraDeductions
    ): array {
        $empty = '-';
        $fmtDed = static fn (float $v): string => abs($v) < 0.00001 ? $empty : number_format($v, 2);

        $deductions = [];
        $deductions[] = ['label' => 'ภาษี ณ ที่จ่าย', 'amount' => $fmtDed($whtShow)];
        $deductions[] = ['label' => 'ประกันสังคม 5%', 'amount' => $fmtDed($ssShow)];
        $deductions[] = ['label' => 'หักมาทำงานสาย', 'amount' => $totalLateFine <= 0 ? $empty : number_format($totalLateFine, 2)];
        $deductions[] = ['label' => 'หักขาดงาน', 'amount' => $fmtDed($slipAbsence)];

        $withdrawLabel = 'หักเงินเบิกล่วงหน้า';
        if ($withdrawData['items']->isNotEmpty()) {
            $withdrawLabel .= '<div class="text-muted mt-1 ps-2" style="font-size: 11px; line-height: 1.2;">';
            foreach ($withdrawData['items'] as $wd) {
                $withdrawLabel .= '<div style="clear: both; overflow: hidden; display: block; width: 100%;"><span style="float: left;" class="text-nowrap">'
                    .dateFormat($wd->withdraw_date).'</span><span style="float: right;" class="text-nowrap">'
                    .number_format($wd->amount, 2).'</span></div>';
            }
            $withdrawLabel .= '</div>';
        }
        $deductions[] = [
            'label' => $withdrawLabel,
            'amount' => (float) $withdrawData['total'] <= 0 ? $empty : number_format((float) $withdrawData['total'], 2),
        ];

        $deductions[] = ['label' => 'หักเงินเบิกค่าบ้านพัก', 'amount' => $fmtDed($slipHousing)];
        $deductions[] = ['label' => 'หักเงินกู้', 'amount' => $fmtDed($slipLoan)];

        $acceptDebtLabel = 'รับสภาพหนี้ (หักจากเงินเดือน)';
        if ($acceptTheDebtData['items']->isNotEmpty()) {
            $acceptDebtLabel .= '<div class="text-muted mt-1 ps-2" style="font-size: 11px; line-height: 1.2;">';
            foreach ($acceptTheDebtData['items'] as $item) {
                $acceptDebtLabel .= '<div style="clear: both; overflow: hidden; display: block; width: 100%;"><span style="float: left;" class="text-nowrap">'
                    .($item->acceptTheDebt->document_no ? e($item->acceptTheDebt->document_no).' - ' : '')
                    .dateFormat($item->installment_date).'</span><span style="float: right;" class="text-nowrap">'
                    .number_format($item->amount, 2).'</span></div>';
            }
            $acceptDebtLabel .= '</div>';
        }
        $deductions[] = [
            'label' => $acceptDebtLabel,
            'amount' => (float) $acceptTheDebtData['total'] <= 0 ? $empty : number_format((float) $acceptTheDebtData['total'], 2),
        ];

        $stockReqLabel = 'ใบเบิก (หักจากเงินเดือน)';
        if ($stockRequisitionData['items']->isNotEmpty()) {
            $stockReqLabel .= '<div class="text-muted mt-1 ps-2" style="font-size: 11px; line-height: 1.2;">';
            foreach ($stockRequisitionData['items'] as $sr) {
                $stockReqLabel .= '<div style="clear: both; overflow: hidden; display: block; width: 100%;"><span style="float: left;" class="text-nowrap">'
                    .($sr->requisition_no ? e($sr->requisition_no).' - ' : '')
                    .dateFormat($sr->disbursed_at).'</span><span style="float: right;" class="text-nowrap">'
                    .number_format($sr->payroll_period_deduction ?? $sr->total_amount, 2).'</span></div>';
            }
            $stockReqLabel .= '</div>';
        }
        $deductions[] = [
            'label' => $stockReqLabel,
            'amount' => (float) $stockRequisitionData['total'] <= 0 ? $empty : number_format((float) $stockRequisitionData['total'], 2),
        ];

        foreach ($extraDeductions as $dedLine) {
            $dedLabel = trim((string) ($dedLine['label'] ?? ''));
            $dedAmt = (float) ($dedLine['amount'] ?? 0);
            if ($dedLabel !== '' || $dedAmt > 0) {
                $deductions[] = [
                    'label' => $dedLabel !== '' ? $dedLine['label'] : 'รายการหักอื่น',
                    'amount' => $dedAmt <= 0 ? $empty : number_format($dedAmt, 2),
                ];
            }
        }

        return $deductions;
    }
}
