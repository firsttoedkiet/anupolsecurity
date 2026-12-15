<?php

namespace App\Services;

use App\Models\GeneralSetting;
use App\Models\PayRoll;
use App\Models\WithdrawMoney;

/**
 * โครงสร้างสลิปเงินเดือนพนักงาน (payroll_kind = user) สำหรับ API/mobile
 */
final class UserPayrollThaiSlipPayloadService
{
    public function __construct(
        private GuardPayrollSlipManualLinesService $manualLines
    ) {
    }

    /**
     * @param  array<string, mixed>  $salaryData
     * @param  array{items: \Illuminate\Support\Collection, total: float}  $withdrawData
     * @param  array{items: \Illuminate\Support\Collection, total: float}  $acceptTheDebtData
     * @param  array{items: \Illuminate\Support\Collection, total: float}  $stockRequisitionData
     * @return array<string, mixed>
     */
    public function build(
        PayRoll $payroll,
        array $salaryData,
        float $grossSalary,
        float $otPay,
        float $totalLateFine,
        float $withheldTax,
        float $socialSecurity,
        bool $deductWithholdingTax,
        bool $deductSocialSecurity,
        array $withdrawData,
        array $acceptTheDebtData,
        array $stockRequisitionData
    ): array {
        $userData = $payroll->UserData;
        $guard = $userData?->guards;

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
        foreach ($this->manualLines->extraEarningsFromModel($payroll) as $earnLine) {
            $extraEarnTotal += (float) ($earnLine['amount'] ?? 0);
        }
        $manualDedTotal = $this->manualLines->totalManualDeductions($payroll);

        $wageMonthTotal = round($grossSalary + $otPay, 2);
        $sumIncome = round(
            $wageMonthTotal + $slipCompensation + $slipPosition + $slipService + $slipExperience
            + $slipFuel + $slipPhone + $slipDiligence + $extraEarnTotal,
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
            : \Illuminate\Support\Carbon::parse((string) $payroll->start_date)->format('Y-m');

        $workUnitDisplay = ($payroll->slip_work_unit !== null && $payroll->slip_work_unit !== '')
            ? (string) $payroll->slip_work_unit
            : null;

        $payPerHourNum = (float) preg_replace('/[^0-9.]/', '', (string) ($salaryData['PayPerHour'] ?? '0'));
        $tenantSettings = GeneralSetting::getForParent((int) $payroll->parent_id);
        $otRateNum = (float) ($tenantSettings['rate_ot'] ?? 0);

        $employeeId = ($guard && $guard->guard_id !== null && $guard->guard_id !== '')
            ? guardPrefix().$guard->guard_id
            : ($userData?->id ? (string) $userData->id : null);

        $incomeRows = [];
        $incomeRows[] = ['label' => 'เงินเดือนค่าจ้าง', 'amount' => $this->nullableAmount($grossSalary), 'raw' => $grossSalary > 0 ? round($grossSalary, 2) : null];
        $incomeRows[] = ['label' => 'ค่าล่วงเวลา OT', 'amount' => $this->nullableAmount($otPay), 'raw' => $otPay > 0 ? round($otPay, 2) : null];
        $incomeRows[] = ['label' => 'รวมค่าจ้าง/เดือน', 'amount' => $this->nullableAmount($wageMonthTotal), 'raw' => $wageMonthTotal > 0 ? round($wageMonthTotal, 2) : null];
        $incomeRows[] = ['label' => 'ค่าตอบแทน', 'amount' => $this->nullableAmount($slipCompensation), 'raw' => $this->rawEarn($slipCompensation)];
        $incomeRows[] = ['label' => 'ค่าตำแหน่ง', 'amount' => $this->nullableAmount($slipPosition), 'raw' => $this->rawEarn($slipPosition)];
        $incomeRows[] = ['label' => 'ค่าบริการ', 'amount' => $this->nullableAmount($slipService), 'raw' => $this->rawEarn($slipService)];
        $incomeRows[] = ['label' => 'ค่าประสบการณ์', 'amount' => $this->nullableAmount($slipExperience), 'raw' => $this->rawEarn($slipExperience)];
        $incomeRows[] = ['label' => 'ค่าน้ำมัน', 'amount' => $this->nullableAmount($slipFuel), 'raw' => $this->rawEarn($slipFuel)];
        $incomeRows[] = ['label' => 'ค่าโทรศัพท์', 'amount' => $this->nullableAmount($slipPhone), 'raw' => $this->rawEarn($slipPhone)];
        $incomeRows[] = ['label' => 'เบี้ยขยัน', 'amount' => $this->nullableAmount($slipDiligence), 'raw' => $this->rawEarn($slipDiligence)];

        foreach ($this->manualLines->extraEarningsFromModel($payroll) as $earnLine) {
            $earnLabel = trim((string) ($earnLine['label'] ?? ''));
            $earnAmt = (float) ($earnLine['amount'] ?? 0);
            if ($earnLabel === '' && $earnAmt <= 0) {
                continue;
            }
            $incomeRows[] = [
                'label' => $earnLabel !== '' ? $earnLine['label'] : 'รายได้อื่น',
                'amount' => $earnAmt <= 0 ? null : round($earnAmt, 2),
                'raw' => $earnAmt > 0 ? round($earnAmt, 2) : null,
            ];
        }
        $incomeRows[] = ['label' => 'รวมรับทั้งสิ้น', 'amount' => $this->nullableAmount($sumIncome), 'raw' => abs($sumIncome) < 0.00001 ? null : round($sumIncome, 2)];

        $deductionRows = [];
        $deductionRows[] = ['label' => 'ภาษี ณ ที่จ่าย', 'amount' => $this->nullableAmount($whtShow), 'raw' => $whtShow > 0 ? round($whtShow, 2) : null];
        $deductionRows[] = ['label' => 'ประกันสังคม 5%', 'amount' => $this->nullableAmount($ssShow), 'raw' => $ssShow > 0 ? round($ssShow, 2) : null];
        $deductionRows[] = ['label' => 'หักมาทำงานสาย', 'amount' => $this->nullableAmount($totalLateFine), 'raw' => $totalLateFine > 0 ? round($totalLateFine, 2) : null];
        $deductionRows[] = ['label' => 'หักขาดงาน', 'amount' => $this->nullableAmount($slipAbsence), 'raw' => $this->rawDed($slipAbsence)];

        $withdrawLines = $withdrawData['items']->map(fn ($w) => [
            'date' => $w->withdraw_date?->format('d/m/Y'),
            'amount' => round((float) $w->amount, 2),
            'type_label' => WithdrawMoney::withdrawalTypeLabel($w->withdrawal_type),
        ])->values()->all();
        $deductionRows[] = [
            'label' => 'หักเงินเบิกล่วงหน้า',
            'amount' => (float) $withdrawData['total'] <= 0 ? null : round((float) $withdrawData['total'], 2),
            'raw' => (float) $withdrawData['total'] <= 0 ? null : round((float) $withdrawData['total'], 2),
            'lines' => $withdrawLines,
        ];
        $deductionRows[] = ['label' => 'หักเงินค่าบ้านพัก', 'amount' => $this->nullableAmount($slipHousing), 'raw' => $this->rawDed($slipHousing)];
        $deductionRows[] = ['label' => 'หักเงินกู้', 'amount' => $this->nullableAmount($slipLoan), 'raw' => $this->rawDed($slipLoan)];

        $acceptLines = $acceptTheDebtData['items']->map(fn ($i) => [
            'document_no' => $i->acceptTheDebt->document_no ?? null,
            'date' => $i->installment_date?->format('d/m/Y'),
            'amount' => round((float) $i->amount, 2),
        ])->values()->all();
        $deductionRows[] = [
            'label' => 'รับสภาพหนี้ (หักจากเงินเดือน)',
            'amount' => (float) $acceptTheDebtData['total'] <= 0 ? null : round((float) $acceptTheDebtData['total'], 2),
            'raw' => (float) $acceptTheDebtData['total'] <= 0 ? null : round((float) $acceptTheDebtData['total'], 2),
            'lines' => $acceptLines,
        ];

        $stockLines = $stockRequisitionData['items']->map(fn ($sr) => [
            'requisition_no' => $sr->requisition_no ?? null,
            'date' => $sr->disbursed_at?->format('d/m/Y'),
            'amount' => round((float) ($sr->payroll_period_deduction ?? $sr->total_amount), 2),
        ])->values()->all();
        $deductionRows[] = [
            'label' => 'ใบเบิก (หักจากเงินเดือน)',
            'amount' => (float) $stockRequisitionData['total'] <= 0 ? null : round((float) $stockRequisitionData['total'], 2),
            'raw' => (float) $stockRequisitionData['total'] <= 0 ? null : round((float) $stockRequisitionData['total'], 2),
            'lines' => $stockLines,
        ];

        foreach ($this->manualLines->extraDeductionsFromModel($payroll) as $dedLine) {
            $dedLabel = trim((string) ($dedLine['label'] ?? ''));
            $dedAmt = (float) ($dedLine['amount'] ?? 0);
            if ($dedLabel === '' && $dedAmt <= 0) {
                continue;
            }
            $deductionRows[] = [
                'label' => $dedLabel !== '' ? $dedLine['label'] : 'รายการหักอื่น',
                'amount' => $dedAmt <= 0 ? null : round($dedAmt, 2),
                'raw' => $dedAmt > 0 ? round($dedAmt, 2) : null,
            ];
        }

        return [
            'period' => [
                'start_date' => $payroll->start_date ? \Carbon\Carbon::parse((string) $payroll->start_date)->format('d/m/Y') : null,
                'end_date' => $payroll->end_date ? \Carbon\Carbon::parse((string) $payroll->end_date)->format('d/m/Y') : null,
                'month_year_label' => $monthYearLabel,
                'payment_date' => $payroll->payment_date ? $payroll->payment_date->format('d/m/Y') : null,
            ],
            'employee' => [
                'name' => $userData?->name,
                'position' => $userData?->type,
                'work_unit' => $workUnitDisplay,
                'employee_id' => $employeeId,
                'pay_per_hour' => $payPerHourNum > 0 ? round($payPerHourNum, 2) : null,
                'ot_rate_per_hour' => $otRateNum > 0 ? round($otRateNum, 2) : null,
                'bank_name' => $guard?->bank_name,
                'bank_account_number' => $guard?->bank_account_number ?? $userData?->bank_account_number,
            ],
            'income_rows' => $incomeRows,
            'deduction_rows' => $deductionRows,
            'summary' => [
                'sum_income' => abs($sumIncome) < 0.00001 ? null : round($sumIncome, 2),
                'sum_deduction' => abs($sumDed) < 0.00001 ? null : round($sumDed, 2),
                'net_salary' => round((float) $payroll->salary, 2),
            ],
            'ytd' => [
                'income' => $this->ytdVal($payroll->slip_ytd_income),
                'tax' => $this->ytdVal($payroll->slip_ytd_tax),
                'social_security' => $this->ytdVal($payroll->slip_ytd_social_security),
                'provident_fund' => $this->ytdVal($payroll->slip_ytd_provident_fund),
            ],
            'footer_note' => __('slip_footer_verify', ['phone' => getSettingsValByName('company_phone') ?? '-']),
            'slip_fields' => $this->editableSlipFields($payroll),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function editableSlipFields(PayRoll $payroll): array
    {
        return [
            'slip_bonus' => (float) ($payroll->slip_bonus ?? 0),
            'slip_position_allowance' => (float) ($payroll->slip_position_allowance ?? 0),
            'slip_welfare' => (float) ($payroll->slip_welfare ?? 0),
            'slip_holiday_pay' => (float) ($payroll->slip_holiday_pay ?? 0),
            'slip_travel_allowance' => (float) ($payroll->slip_travel_allowance ?? 0),
            'slip_night_shift_allowance' => (float) ($payroll->slip_night_shift_allowance ?? 0),
            'slip_diligence_allowance' => (float) ($payroll->slip_diligence_allowance ?? 0),
            'slip_housing_deduction' => (float) ($payroll->slip_housing_deduction ?? 0),
            'slip_loan_deduction' => (float) ($payroll->slip_loan_deduction ?? 0),
            'slip_extra_earnings' => $this->manualLines->extraEarningsFromModel($payroll),
            'slip_extra_deductions' => $this->manualLines->extraDeductionsFromModel($payroll),
        ];
    }

    private function nullableAmount(float $v): ?float
    {
        return abs($v) < 0.00001 ? null : round($v, 2);
    }

    private function rawEarn(float $v): ?float
    {
        return abs($v) < 0.00001 ? null : round($v, 2);
    }

    private function rawDed(float $v): ?float
    {
        return abs($v) < 0.00001 ? null : round($v, 2);
    }

    private function ytdVal(mixed $v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        $f = (float) $v;

        return abs($f) < 0.00001 ? null : round($f, 2);
    }
}
