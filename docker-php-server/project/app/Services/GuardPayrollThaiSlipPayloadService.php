<?php

namespace App\Services;

use App\Models\PayRoll;
use App\Models\WithdrawMoney;

/**
 * โครงสร้างสลิปเงินเดือนแบบไทยสำหรับ API/mobile ให้สอดคล้องกับ payroll/show (รปภ.)
 */
final class GuardPayrollThaiSlipPayloadService
{
    public function __construct(
        private GuardPayrollSlipManualLinesService $manualLines
    ) {
    }

    /**
     * @param  array<string, mixed>  $salaryData
     * @param  array{items: Collection, total: float}  $withdrawData
     * @param  array{items: Collection, total: float}  $acceptTheDebtData
     * @param  array{items: Collection, total: float}  $stockRequisitionData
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

        $slipPosition = (float) ($payroll->slip_position_allowance ?? 0);
        $slipHoliday = (float) ($payroll->slip_holiday_pay ?? 0);
        $slipWelfare = (float) ($payroll->slip_welfare ?? 0);
        $slipBonus = (float) ($payroll->slip_bonus ?? 0);
        $slipNight = (float) ($payroll->slip_night_shift_allowance ?? 0);
        $slipDiligence = (float) ($payroll->slip_diligence_allowance ?? 0);
        $slipTravel = (float) ($payroll->slip_travel_allowance ?? 0);
        $slipAbsence = (float) ($payroll->slip_absence_deduction ?? 0);
        $slipHousing = (float) ($payroll->slip_housing_deduction ?? 0);
        $slipLoan = (float) ($payroll->slip_loan_deduction ?? 0);

        $workDaysNum = (float) ($salaryData['work_days_count'] ?? 0);
        $manualEarnTotal = $this->manualLines->totalManualEarnings($payroll);
        $manualDedTotal = $this->manualLines->totalManualDeductions($payroll);

        $sumIncome = round($grossSalary + $otPay + $manualEarnTotal, 2);
        $whtShow = $deductWithholdingTax ? $withheldTax : 0.0;
        $ssShow = $deductSocialSecurity ? $socialSecurity : 0.0;
        $earlyFine = (float) ($salaryData['total_early_checkout_fine'] ?? 0);
        $sumDed = round(
            $totalLateFine
            + $earlyFine
            + (float) $withdrawData['total']
            + (float) $acceptTheDebtData['total']
            + (float) $stockRequisitionData['total']
            + $ssShow
            + $whtShow
            + $manualDedTotal,
            2
        );

        $workUnitFromSchedule = optional(optional(optional($userData)->latestSchedulingAsGuard)->clients)->name;
        $workUnitDisplay = ($workUnitFromSchedule !== null && $workUnitFromSchedule !== '')
            ? $workUnitFromSchedule
            : (string) ($payroll->slip_work_unit ?? '');
        $monthYearLabel = $payroll->salary_month
            ? (string) $payroll->salary_month
            : \Illuminate\Support\Carbon::parse((string) $payroll->start_date)->format('Y-m');

        $payPerDayNum = (float) preg_replace('/[^0-9.]/', '', (string) ($salaryData['PayPerDay'] ?? $salaryData['PayPerHour'] ?? '0'));
        $otPerDayNum = (float) preg_replace('/[^0-9.]/', '', (string) ($salaryData['OtPayPerDay'] ?? '0'));

        $employeeId = ($guard && $guard->guard_id !== null && $guard->guard_id !== '')
            ? guardPrefix().$guard->guard_id
            : null;

        $incomeRows = [];
        $incomeRows[] = [
            'label' => __('Working days unit'),
            'amount' => $this->nullableAmount($workDaysNum),
            'raw' => abs($workDaysNum) < 0.00001 ? null : round($workDaysNum, 2),
            'is_day_count' => true,
        ];
        $incomeRows[] = ['label' => __('Salary wage slip'), 'amount' => $this->nullableAmount($grossSalary), 'raw' => $grossSalary > 0 ? round($grossSalary, 2) : null];
        $incomeRows[] = ['label' => __('Overtime OT slip'), 'amount' => $this->nullableAmount($otPay), 'raw' => $otPay > 0 ? round($otPay, 2) : null];
        $incomeRows[] = ['label' => __('Position / admin allowance'), 'amount' => $this->nullableAmount($slipPosition), 'raw' => $this->rawEarn($slipPosition)];
        $incomeRows[] = ['label' => __('Holiday pay'), 'amount' => $this->nullableAmount($slipHoliday), 'raw' => $this->rawEarn($slipHoliday)];
        $incomeRows[] = ['label' => __('Night shift allowance'), 'amount' => $this->nullableAmount($slipNight), 'raw' => $this->rawEarn($slipNight)];
        $incomeRows[] = ['label' => __('Diligence allowance'), 'amount' => $this->nullableAmount($slipDiligence), 'raw' => $this->rawEarn($slipDiligence)];
        $incomeRows[] = ['label' => __('Travel allowance'), 'amount' => $this->nullableAmount($slipTravel), 'raw' => $this->rawEarn($slipTravel)];
        $incomeRows[] = ['label' => __('Welfare allowance'), 'amount' => $this->nullableAmount($slipWelfare), 'raw' => $this->rawEarn($slipWelfare)];
        $incomeRows[] = ['label' => __('Bonus'), 'amount' => $this->nullableAmount($slipBonus), 'raw' => $this->rawEarn($slipBonus)];

        foreach ($this->manualLines->extraEarningsFromModel($payroll) as $earnLine) {
            $earnLabel = trim((string) ($earnLine['label'] ?? ''));
            $earnAmt = (float) ($earnLine['amount'] ?? 0);
            if ($earnLabel === '' && $earnAmt <= 0) {
                continue;
            }
            $incomeRows[] = [
                'label' => $earnLabel !== '' ? $earnLine['label'] : '-',
                'amount' => $earnAmt <= 0 ? null : round($earnAmt, 2),
                'raw' => $earnAmt > 0 ? round($earnAmt, 2) : null,
            ];
        }

        $deductionRows = [];
        $deductionRows[] = ['label' => __('Withholding tax slip'), 'amount' => $this->nullableAmount($whtShow), 'raw' => $whtShow > 0 ? round($whtShow, 2) : null];
        $deductionRows[] = ['label' => __('Social security 5 slip'), 'amount' => $this->nullableAmount($ssShow), 'raw' => $ssShow > 0 ? round($ssShow, 2) : null];
        $deductionRows[] = ['label' => __('Late deduction slip'), 'amount' => $this->nullableAmount($totalLateFine), 'raw' => $totalLateFine > 0 ? round($totalLateFine, 2) : null];
        if ($earlyFine > 0) {
            $deductionRows[] = ['label'=>'หักออกก่อนเวลา','amount'=>round($earlyFine,2),'raw'=>round($earlyFine,2)];
        }
        $deductionRows[] = ['label' => __('Absence deduction'), 'amount' => $this->nullableAmount($slipAbsence), 'raw' => $this->rawDed($slipAbsence)];

        $withdrawLines = $withdrawData['items']->map(fn ($w) => [
            'date' => $w->withdraw_date?->format('d/m/Y'),
            'amount' => round((float) $w->amount, 2),
            'type_label' => WithdrawMoney::withdrawalTypeLabel($w->withdrawal_type),
        ])->values()->all();
        $deductionRows[] = [
            'label' => __('Advance payment deduction'),
            'amount' => (float) $withdrawData['total'] <= 0 ? null : round((float) $withdrawData['total'], 2),
            'raw' => (float) $withdrawData['total'] <= 0 ? null : round((float) $withdrawData['total'], 2),
            'lines' => $withdrawLines,
        ];

        $deductionRows[] = ['label' => __('Housing deduction'), 'amount' => $this->nullableAmount($slipHousing), 'raw' => $this->rawDed($slipHousing)];
        $deductionRows[] = ['label' => __('Loan deduction'), 'amount' => $this->nullableAmount($slipLoan), 'raw' => $this->rawDed($slipLoan)];

        $acceptLines = $acceptTheDebtData['items']->map(fn ($i) => [
            'document_no' => $i->acceptTheDebt->document_no ?? null,
            'date' => $i->installment_date?->format('d/m/Y'),
            'amount' => round((float) $i->amount, 2),
        ])->values()->all();
        $deductionRows[] = [
            'label' => __('รับสภาพหนี้ (หักจากเงินเดือน)'),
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
            'label' => __('ใบเบิก (หักจากเงินเดือน)'),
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
                'label' => $dedLabel !== '' ? $dedLine['label'] : '-',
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
                'position' => optional($guard?->types)->name,
                'work_unit' => $workUnitDisplay !== '' ? $workUnitDisplay : null,
                'employee_id' => $employeeId,
                'pay_per_day' => $payPerDayNum,
                'ot_pay_per_day' => $otPerDayNum,
                'bank_name' => $guard?->bank_name,
                'bank_account_number' => $guard?->bank_account_number,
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
