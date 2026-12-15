<?php

namespace App\Services;

use App\Models\PayRoll;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * สร้างข้อมูลสำหรับแสดงสลิปเงินเดือน (view/พิมพ์) จาก payroll หนึ่งงวด
 */
final class GuardPayrollSlipViewDataService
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
        $otPay = (float) preg_replace('/[^0-9.]/', '', $salaryData['ot_pay'] ?? '0');
        $totalLateFine = (float) preg_replace('/[^0-9.]/', '', $salaryData['total_late_fine'] ?? '0');
        $totalEarlyCheckoutFine = (float) preg_replace('/[^0-9.]/', '', $salaryData['total_early_checkout_fine'] ?? '0');
        $guardDetail = optional($payroll->UserData)->guards;
        $deductWithholdingTax = (bool) optional($guardDetail)->deduct_withholding_tax;
        $deductSocialSecurity = (bool) optional($guardDetail)->deduct_social_security;
        $socialSecurity = (float) ($salaryData['social_security'] ?? 0);
        $withheldTax = (float) ($salaryData['withholding_tax'] ?? 0);

        $slipPosition = (float) ($payroll->slip_position_allowance ?? 0);
        $slipHoliday = (float) ($payroll->slip_holiday_pay ?? 0);
        $slipWelfare = (float) ($payroll->slip_welfare ?? 0);
        $slipBonusAmt = (float) ($payroll->slip_bonus ?? 0);
        $slipNight = (float) ($payroll->slip_night_shift_allowance ?? 0);
        $slipDiligence = (float) ($payroll->slip_diligence_allowance ?? 0);
        $slipTravel = (float) ($payroll->slip_travel_allowance ?? 0);
        $slipAbsence = (float) ($payroll->slip_absence_deduction ?? 0);
        $slipHousing = (float) ($payroll->slip_housing_deduction ?? 0);
        $slipLoan = (float) ($payroll->slip_loan_deduction ?? 0);
        $workDaysNum = (float) ($salaryData['work_days_count'] ?? 0);

        $manualEarnTotal = $this->slipManualLines->totalManualEarnings($payroll);
        $manualDedTotal = $this->slipManualLines->totalManualDeductions($payroll);
        $sumIncome = round($grossSalary + $otPay + $manualEarnTotal, 2);
        $whtShow = $deductWithholdingTax ? $withheldTax : 0.0;
        $ssShow = $deductSocialSecurity ? $socialSecurity : 0.0;
        $sumDed = round(
            $totalLateFine
            + $totalEarlyCheckoutFine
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

        $workUnitFromSchedule = optional(optional(optional($payroll->UserData)->latestSchedulingAsGuard)->clients)->name;
        $workUnitDisplay = ($workUnitFromSchedule !== null && $workUnitFromSchedule !== '')
            ? $workUnitFromSchedule
            : ($payroll->slip_work_unit ?: '—');

        $incomes = $this->buildIncomeRows(
            $workDaysNum,
            $grossSalary,
            $otPay,
            $slipPosition,
            $slipHoliday,
            $slipNight,
            $slipDiligence,
            $slipTravel,
            $slipWelfare,
            $slipBonusAmt,
            $this->slipManualLines->extraEarningsFromModel($payroll)
        );

        $deductions = $this->buildDeductionRows(
            $whtShow,
            $ssShow,
            $totalLateFine,
            $totalEarlyCheckoutFine,
            $slipAbsence,
            $withdrawData,
            $slipHousing,
            $slipLoan,
            $acceptTheDebtData,
            $stockRequisitionData,
            $this->slipManualLines->extraDeductionsFromModel($payroll)
        );

        return [
            'slip_variant' => 'guard',
            'period_start' => $payroll->start_date,
            'period_end' => $payroll->end_date,
            'month_year_label' => $monthYearLabel,
            'payment_date' => $payroll->payment_date,
            'status' => $payroll->status,
            'user_name' => optional($payroll->UserData)->name,
            'guard_detail' => $guardDetail,
            'work_unit_display' => $workUnitDisplay,
            'pay_per_day_display' => preg_replace('/[^0-9.]/', '', $salaryData['PayPerDay'] ?? $salaryData['PayPerHour'] ?? '0'),
            'ot_per_day_display' => preg_replace('/[^0-9.]/', '', $salaryData['OtPayPerDay'] ?? '0'),
            'rate_unit' => 'วัน',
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
        float $workDaysNum,
        float $grossSalary,
        float $otPay,
        float $slipPosition,
        float $slipHoliday,
        float $slipNight,
        float $slipDiligence,
        float $slipTravel,
        float $slipWelfare,
        float $slipBonusAmt,
        array $extraEarnings
    ): array {
        $empty = '-';
        $fmtEarn = static fn (float $v): string => abs($v) < 0.00001 ? $empty : number_format($v, 2);

        $incomes = [];
        $incomes[] = ['label' => 'วันทำงาน (วัน)', 'amount' => abs($workDaysNum) < 0.00001 ? $empty : number_format($workDaysNum, 2, '.', '')];
        $incomes[] = ['label' => 'เงินเดือนค่าจ้าง', 'amount' => $grossSalary <= 0 ? $empty : number_format($grossSalary, 2)];
        $incomes[] = ['label' => 'ค่าล่วงเวลา โอที (OT)', 'amount' => $otPay <= 0 ? $empty : number_format($otPay, 2)];
        $incomes[] = ['label' => 'ค่าตำแหน่ง/ค่าบริหาร', 'amount' => $fmtEarn($slipPosition)];
        $incomes[] = ['label' => 'วันนักขัตฤกษ์', 'amount' => $fmtEarn($slipHoliday)];
        $incomes[] = ['label' => 'ค่ากะดึก/ค่าตรวจตรา', 'amount' => $fmtEarn($slipNight)];
        $incomes[] = ['label' => 'ค่าเบี้ยขยัน', 'amount' => $fmtEarn($slipDiligence)];
        $incomes[] = ['label' => 'ค่าเดินทาง', 'amount' => $fmtEarn($slipTravel)];
        $incomes[] = ['label' => 'เงินสวัสดิการ', 'amount' => $fmtEarn($slipWelfare)];
        $incomes[] = ['label' => 'เงินโบนัส', 'amount' => $fmtEarn($slipBonusAmt)];

        foreach ($extraEarnings as $earnLine) {
            $earnLabel = trim((string) ($earnLine['label'] ?? ''));
            $earnAmt = (float) ($earnLine['amount'] ?? 0);
            if ($earnLabel !== '' || $earnAmt > 0) {
                $incomes[] = [
                    'label' => $earnLabel !== '' ? $earnLine['label'] : '-',
                    'amount' => $earnAmt <= 0 ? $empty : number_format($earnAmt, 2),
                ];
            }
        }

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
        float $totalEarlyCheckoutFine,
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
        $deductions[] = ['label' => 'หักออกก่อนเวลา', 'amount' => $totalEarlyCheckoutFine <= 0 ? $empty : number_format($totalEarlyCheckoutFine, 2)];
        $deductions[] = ['label' => 'หักขาดงาน', 'amount' => $fmtDed($slipAbsence)];

        $withdrawLabel = 'หักเงินเบิกล่วงหน้า';
        if ($withdrawData['items']->isNotEmpty()) {
            $withdrawLabel .= '<div class="text-muted mt-1 ps-2" style="font-size: 11px; line-height: 1.2;">';
            foreach ($withdrawData['items'] as $wd) {
                $withdrawLabel .= '<div style="clear: both; overflow: hidden; display: block; width: 100%;"><span style="float: left;" class="text-nowrap">'.dateFormat($wd->withdraw_date).'</span><span style="float: right;" class="text-nowrap">'.number_format($wd->amount, 2).'</span></div>';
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
                    'label' => $dedLabel !== '' ? $dedLine['label'] : '-',
                    'amount' => $dedAmt <= 0 ? $empty : number_format($dedAmt, 2),
                ];
            }
        }

        return $deductions;
    }
}
