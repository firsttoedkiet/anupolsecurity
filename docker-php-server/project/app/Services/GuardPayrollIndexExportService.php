<?php

namespace App\Services;

use App\Models\PayRoll;
use App\Models\WithdrawMoney;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * สร้างแถวส่งออก Excel รายการเงินเดือนยาม (ตามตัวกรองหน้า payroll index)
 */
final class GuardPayrollIndexExportService
{
    public const HEADINGS = [
        'ลำดับ',
        'รหัสพนักงาน',
        'ชื่อ - นามสกุล',
        '8 ชม.',
        '4 ชม.',
        'ค่าแรงใหม่',
        'จำนวนแรง',
        'ล่วงเวลา',
        'รวมแรงทำงาน',
        'รวม (8 ชม.) ค่าแรง',
        'รวมล่วงเวลา',
        'ค่าตำแหน่ง',
        'ค่าบริหาร',
        'ชั่วโมง OT',
        'รวม OT',
        'วันหยุด',
        'รวมรับเป็นเงิน',
        'ประกันสังคม',
        'ภาษี',
        'ตรวจประวัติ',
        'ค่าบัตร',
        'กยศ./กรอ.',
        'เงินเบิกล่วงหน้า',
        'ค่าชุด',
        'ค่าห้อง',
        'ผิดกฎบริษัท',
        'เงินเบิกฉุกเฉิน',
        'ค่าธรรมเนียมธนาคาร',
        'วิทย์มือถือสาร',
        'ขภ.7',
        'ขภ.12',
        'อื่นๆ',
        'รวมหัก',
        'รับสุทธิ',
    ];

    public function __construct(
        private GuardPayrollSlipManualLinesService $slipManualLinesService,
    ) {
    }

    /**
     * @return array{rows: array<int, array<int, float|int|string>>, totals: array<string, float>}
     */
    public function buildExportPayload(Collection $payRolls): array
    {
        $rows = [];
        $totals = $this->emptyTotals();
        $index = 0;

        foreach ($payRolls as $payroll) {
            if (! $payroll instanceof PayRoll) {
                continue;
            }
            $row = $this->buildRowForPayroll($payroll, ++$index);
            $rows[] = $row['cells'];
            $this->accumulateTotals($totals, $row['numeric']);
        }

        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * สร้างแถวส่งออกจากสรุปรายเดือน (รวมหลายงวดต่อคน หรืองวดทั้งเดือน)
     *
     * @param  Collection<int, array<string, mixed>>  $summaryRows
     * @return array{rows: array<int, array<int, float|int|string>>, totals: array<string, float>}
     */
    public function buildExportPayloadFromMonthlySummaries(
        Collection $summaryRows,
        PayrollMonthlySummaryService $monthlySummaryService,
        int $parentId,
        string $salaryMonth,
    ): array {
        $rows = [];
        $totals = $this->emptyTotals();
        $index = 0;

        foreach ($summaryRows as $summary) {
            $employeeUserId = (int) ($summary['employee_user_id'] ?? 0);
            if ($employeeUserId <= 0) {
                continue;
            }

            $resolved = $monthlySummaryService->resolvePeriodsForMonthlySummary(
                $parentId,
                $employeeUserId,
                $salaryMonth,
                PayrollMonthlySummaryService::KIND_GUARD
            );

            $payrolls = $resolved['payrolls'];
            if ($payrolls === []) {
                continue;
            }

            foreach ($payrolls as $payroll) {
                $payroll->loadMissing(['UserData.guards']);
            }

            $row = count($payrolls) === 1
                ? $this->buildRowForPayroll($payrolls[0], ++$index)
                : $this->buildAggregatedRowForPayrolls($payrolls, ++$index);

            $rows[] = $row['cells'];
            $this->accumulateTotals($totals, $row['numeric']);
        }

        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * @param  array<int, PayRoll>  $payrolls
     * @return array{cells: array<int, float|int|string>, numeric: array<string, float>}
     */
    public function buildAggregatedRowForPayrolls(array $payrolls, int $sequence): array
    {
        usort($payrolls, fn (PayRoll $a, PayRoll $b) => strcmp((string) $a->end_date, (string) $b->end_date));

        $skipSumKeys = ['pay_per_day_col', 'ot_pay_per_day_col'];
        $combinedNumeric = $this->emptyTotals();
        $basePayroll = $payrolls[array_key_last($payrolls)];

        foreach ($payrolls as $payroll) {
            $part = $this->buildRowForPayroll($payroll, $sequence);
            foreach ($part['numeric'] as $key => $value) {
                if (in_array($key, $skipSumKeys, true)) {
                    $combinedNumeric[$key] = (float) $value;

                    continue;
                }
                $combinedNumeric[$key] = round(($combinedNumeric[$key] ?? 0) + (float) $value, 2);
            }
        }

        return [
            'cells' => $this->buildCellsFromNumeric($basePayroll, $sequence, $combinedNumeric),
            'numeric' => $combinedNumeric,
        ];
    }

    /**
     * @return array{cells: array<int, float|int|string>, numeric: array<string, float>}
     */
    public function buildRowForPayroll(PayRoll $payroll, int $sequence): array
    {
        $salaryData = $payroll->SalaryData();
        $grossSalary = (float) preg_replace('/[^0-9.]/', '', (string) ($salaryData['total_salary'] ?? '0'));
        $otPay = (float) ($salaryData['ot_pay'] ?? 0);
        $totalLateFine = (float) ($salaryData['total_late_fine'] ?? 0);
        $totalEarlyCheckoutFine = (float) ($salaryData['total_early_checkout_fine'] ?? 0);
        $regularMinutes = (float) ($salaryData['total_minutes'] ?? 0);
        $otMinutes = (float) ($salaryData['total_ot_minutes'] ?? 0);
        $workDays = (float) ($salaryData['work_days_count'] ?? 0);

        $guard = optional($payroll->UserData)->guards;
        $deductWithholdingTax = (bool) optional($guard)->deduct_withholding_tax;
        $deductSocialSecurity = (bool) optional($guard)->deduct_social_security;
        $socialSecurity = $deductSocialSecurity ? (float) ($salaryData['social_security'] ?? 0) : 0.0;
        $withholdingTax = $deductWithholdingTax ? (float) ($salaryData['withholding_tax'] ?? 0) : 0.0;

        $slipPosition = (float) ($payroll->slip_position_allowance ?? 0);
        $slipAdmin = (float) ($payroll->slip_welfare ?? 0);
        $slipHoliday = (float) ($payroll->slip_holiday_pay ?? 0);
        $slipHousing = (float) ($payroll->slip_housing_deduction ?? 0);
        $slipLoan = (float) ($payroll->slip_loan_deduction ?? 0);
        $slipAbsence = (float) ($payroll->slip_absence_deduction ?? 0);

        $manualEarnTotal = $this->slipManualLinesService->totalManualEarnings($payroll);
        $sumIncome = round($grossSalary + $otPay + $manualEarnTotal, 2);

        $withdrawData = $payroll->getWithdrawDeductions();
        $advanceWithdraw = 0.0;
        $emergencyWithdraw = 0.0;
        foreach ($withdrawData['items'] as $wd) {
            $amt = (float) ($wd->amount ?? 0);
            if (($wd->withdrawal_type ?? WithdrawMoney::TYPE_NORMAL) === WithdrawMoney::TYPE_CASH) {
                $emergencyWithdraw += $amt;
            } else {
                $advanceWithdraw += $amt;
            }
        }

        $stockTotal = (float) $payroll->getStockRequisitionDeductions()['total'];
        $debtTotal = (float) $payroll->getAcceptTheDebtDeductions()['total'];

        $mappedExtra = $this->mapExtraDeductionColumns($payroll);
        $loanDed = $slipLoan > 0 ? $slipLoan : $mappedExtra['student_loan'];

        /** ผิดกฎบริษัท รวมหักมาสาย + หักออกก่อนเวลาจาก attendance */
        $companyRuleDed = round($totalLateFine + $totalEarlyCheckoutFine + $mappedExtra['company_rule'], 2);

        $othersDed = round(
            $slipAbsence
            + $debtTotal
            + $mappedExtra['others'],
            2
        );

        $sumDed = round(
            $socialSecurity
            + $withholdingTax
            + $mappedExtra['background_check']
            + $mappedExtra['card_fee']
            + $loanDed
            + $advanceWithdraw
            + $stockTotal
            + $slipHousing
            + $companyRuleDed
            + $emergencyWithdraw
            + $mappedExtra['bank_fee']
            + $mappedExtra['mobile_fee']
            + $mappedExtra['deduction_7']
            + $mappedExtra['deduction_12']
            + $othersDed,
            2
        );

        $netPay = round((float) ($payroll->salary ?? 0), 2);
        $otHours = round($otMinutes / 60, 2);
        $overtimeLabor = round($otMinutes / 240, 2);
        $totalLabor = round($workDays + $overtimeLabor, 2);

        $payPerDay = (float) preg_replace(
            '/[^0-9.]/',
            '',
            (string) ($salaryData['PayPerDay'] ?? $salaryData['PayPerHour'] ?? '0')
        );
        if ($payPerDay <= 0 && $guard && $guard->pay_per_hour !== null && $guard->pay_per_hour !== '') {
            $payPerDay = (float) $guard->pay_per_hour;
        }

        $otPayPerDay = (float) preg_replace(
            '/[^0-9.]/',
            '',
            (string) ($salaryData['OtPayPerDay'] ?? '0')
        );
        if ($otPayPerDay <= 0 && $guard && $guard->ot_pay_per_day !== null && $guard->ot_pay_per_day !== '') {
            $otPayPerDay = (float) $guard->ot_pay_per_day;
        }

        $numeric = [
            'pay_per_day_col' => $payPerDay,
            'ot_pay_per_day_col' => $otPayPerDay,
            'work_days' => $workDays,
            'overtime_labor' => $overtimeLabor,
            'total_labor' => $totalLabor,
            'gross_8h' => $grossSalary,
            'ot_pay' => $otPay,
            'position' => $slipPosition,
            'admin' => $slipAdmin,
            'ot_hours' => $otHours,
            'holiday' => $slipHoliday,
            'sum_income' => $sumIncome,
            'social_security' => $socialSecurity,
            'tax' => $withholdingTax,
            'background_check' => $mappedExtra['background_check'],
            'card_fee' => $mappedExtra['card_fee'],
            'student_loan' => $loanDed,
            'advance_withdraw' => $advanceWithdraw,
            'uniform' => $stockTotal,
            'housing' => $slipHousing,
            'company_rule' => $companyRuleDed,
            'emergency_withdraw' => $emergencyWithdraw,
            'bank_fee' => $mappedExtra['bank_fee'],
            'mobile_fee' => $mappedExtra['mobile_fee'],
            'deduction_7' => $mappedExtra['deduction_7'],
            'deduction_12' => $mappedExtra['deduction_12'],
            'others' => $othersDed,
            'sum_deduction' => $sumDed,
            'net_pay' => $netPay,
        ];

        return [
            'cells' => $this->buildCellsFromNumeric($payroll, $sequence, $numeric),
            'numeric' => $numeric,
        ];
    }

    /**
     * @param  array<string, float>  $numeric
     * @return array<int, float|int|string>
     */
    private function buildCellsFromNumeric(PayRoll $payroll, int $sequence, array $numeric): array
    {
        $guard = optional($payroll->UserData)->guards;
        $employeeCode = ($guard && $guard->guard_id !== null && $guard->guard_id !== '')
            ? guardPrefix().$guard->guard_id
            : '';

        return [
            $sequence,
            $employeeCode,
            (string) (optional($payroll->UserData)->name ?? ''),
            $this->fmt($numeric['pay_per_day_col'] ?? 0),
            $this->fmt($numeric['ot_pay_per_day_col'] ?? 0),
            '',
            $this->fmt($numeric['work_days'] ?? 0),
            $this->fmt($numeric['overtime_labor'] ?? 0),
            $this->fmt($numeric['total_labor'] ?? 0),
            $this->fmt($numeric['gross_8h'] ?? 0),
            $this->fmt($numeric['ot_pay'] ?? 0),
            $this->fmt($numeric['position'] ?? 0),
            $this->fmt($numeric['admin'] ?? 0),
            $this->fmt($numeric['ot_hours'] ?? 0),
            $this->fmt($numeric['ot_pay'] ?? 0),
            $this->fmt($numeric['holiday'] ?? 0),
            $this->fmt($numeric['sum_income'] ?? 0),
            $this->fmt($numeric['social_security'] ?? 0),
            $this->fmt($numeric['tax'] ?? 0),
            $this->fmt($numeric['background_check'] ?? 0),
            $this->fmt($numeric['card_fee'] ?? 0),
            $this->fmt($numeric['student_loan'] ?? 0),
            $this->fmt($numeric['advance_withdraw'] ?? 0),
            $this->fmt($numeric['uniform'] ?? 0),
            $this->fmt($numeric['housing'] ?? 0),
            $this->fmt($numeric['company_rule'] ?? 0),
            $this->fmt($numeric['emergency_withdraw'] ?? 0),
            $this->fmt($numeric['bank_fee'] ?? 0),
            $this->fmt($numeric['mobile_fee'] ?? 0),
            $this->fmt($numeric['deduction_7'] ?? 0),
            $this->fmt($numeric['deduction_12'] ?? 0),
            $this->fmt($numeric['others'] ?? 0),
            $this->fmt($numeric['sum_deduction'] ?? 0),
            $this->fmt($numeric['net_pay'] ?? 0),
        ];
    }

    /**
     * @return array{
     *     background_check: float,
     *     card_fee: float,
     *     student_loan: float,
     *     company_rule: float,
     *     bank_fee: float,
     *     mobile_fee: float,
     *     deduction_7: float,
     *     deduction_12: float,
     *     others: float
     * }
     */
    private function mapExtraDeductionColumns(PayRoll $payroll): array
    {
        $out = [
            'background_check' => 0.0,
            'card_fee' => 0.0,
            'student_loan' => 0.0,
            'company_rule' => 0.0,
            'bank_fee' => 0.0,
            'mobile_fee' => 0.0,
            'deduction_7' => 0.0,
            'deduction_12' => 0.0,
            'others' => 0.0,
        ];

        foreach ($this->slipManualLinesService->extraDeductionsFromModel($payroll) as $line) {
            $label = Str::lower(trim((string) ($line['label'] ?? '')));
            $amount = (float) ($line['amount'] ?? 0);
            if ($amount <= 0) {
                continue;
            }

            $key = $this->resolveExtraDeductionKey($label);
            $out[$key] = round($out[$key] + $amount, 2);
        }

        return $out;
    }

    private function resolveExtraDeductionKey(string $label): string
    {
        if ($label === '') {
            return 'others';
        }
        if (Str::contains($label, ['ตรวจประวัติ', 'background'])) {
            return 'background_check';
        }
        if (Str::contains($label, ['ค่าบัตร', 'บัตรประจำตัว'])) {
            return 'card_fee';
        }
        if (Str::contains($label, ['กยศ', 'กรอ', 'กองทุนเงินให้กู้', 'student loan'])) {
            return 'student_loan';
        }
        if (Str::contains($label, ['ผิดกฎ', 'ระเบียบบริษัท', 'violation'])) {
            return 'company_rule';
        }
        if (Str::contains($label, ['ธรรมเนียมธนาคาร', 'ค่าธรรมเนียม', 'bank fee'])) {
            return 'bank_fee';
        }
        if (Str::contains($label, ['มือถือ', 'วิทย์', 'สารสเคมี', 'mobile', 'โทรศัพท์'])) {
            return 'mobile_fee';
        }
        if (Str::contains($label, ['ขภ.7', 'ภ.7', 'ภงด.7', 'ภาษี 7', 'vat 7'])) {
            return 'deduction_7';
        }
        if (Str::contains($label, ['ขภ.12', 'ภ.12', 'ภงด.12', 'ภาษี 12'])) {
            return 'deduction_12';
        }

        return 'others';
    }

    /**
     * @param  array<string, float>  $totals
     * @param  array<string, float>  $numeric
     */
    private function accumulateTotals(array &$totals, array $numeric): void
    {
        $skipSumKeys = ['pay_per_day_col', 'ot_pay_per_day_col'];

        foreach ($numeric as $key => $value) {
            if (! array_key_exists($key, $totals) || in_array($key, $skipSumKeys, true)) {
                continue;
            }
            $totals[$key] = round($totals[$key] + (float) $value, 2);
        }
    }

    /**
     * @return array<string, float>
     */
    private function emptyTotals(): array
    {
        return [
            'pay_per_day_col' => 0.0,
            'ot_pay_per_day_col' => 0.0,
            'work_days' => 0.0,
            'overtime_labor' => 0.0,
            'total_labor' => 0.0,
            'gross_8h' => 0.0,
            'ot_pay' => 0.0,
            'position' => 0.0,
            'admin' => 0.0,
            'ot_hours' => 0.0,
            'holiday' => 0.0,
            'sum_income' => 0.0,
            'social_security' => 0.0,
            'tax' => 0.0,
            'background_check' => 0.0,
            'card_fee' => 0.0,
            'student_loan' => 0.0,
            'advance_withdraw' => 0.0,
            'uniform' => 0.0,
            'housing' => 0.0,
            'company_rule' => 0.0,
            'emergency_withdraw' => 0.0,
            'bank_fee' => 0.0,
            'mobile_fee' => 0.0,
            'deduction_7' => 0.0,
            'deduction_12' => 0.0,
            'others' => 0.0,
            'sum_deduction' => 0.0,
            'net_pay' => 0.0,
        ];
    }

    private function fmt(float $value): float
    {
        return round($value, 2);
    }

    public static function filterSummaryLine(array $filters): string
    {
        $parts = [];
        if (! empty($filters['salary_month'])) {
            $parts[] = __('Month').': '.$filters['salary_month'];
        }
        if (! empty($filters['period_scope'])) {
            $labels = PayRollService::indexPeriodScopeLabels();
            $parts[] = __('Period').': '.($labels[$filters['period_scope']] ?? $filters['period_scope']);
        }
        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $parts[] = dateFormat($filters['date_from']).' - '.dateFormat($filters['date_to']);
        }
        if (! empty($filters['status'])) {
            $parts[] = __('Status').': '.$filters['status'];
        }
        if (! empty($filters['client_id'])) {
            $parts[] = __('หน่วยงาน').': '.$filters['client_id'];
        }

        return $parts !== [] ? implode(' | ', $parts) : __('All records');
    }
}
