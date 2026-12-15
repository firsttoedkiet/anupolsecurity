<?php

namespace App\Services;

use App\Models\PayRoll;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class PayrollMonthlySummaryService
{
    public const KIND_GUARD = 'guard';

    public const KIND_USER = 'user';

    public const PERIOD_MODE_FULL_MONTH = 'full_month';

    public const PERIOD_MODE_HALF_MONTH = 'half_month';

    public function __construct(
        private PayRollService $payRollService,
        private GuardPayrollSlipViewDataService $guardSlipViewDataService,
        private UserPayrollSlipViewDataService $userSlipViewDataService,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public static function kindLabels(): array
    {
        return [
            self::KIND_GUARD => __('payroll.monthly_summary.kind_guard'),
            self::KIND_USER => __('payroll.monthly_summary.kind_user'),
        ];
    }

    public static function normalizeKind(?string $kind): string
    {
        return $kind === self::KIND_USER ? self::KIND_USER : self::KIND_GUARD;
    }

    /**
     * @param  array{guard_id?: int, guard_type?: int, user_id?: int}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function listRowsForMonth(int $parentId, string $salaryMonth, string $payrollKind, array $filters = []): Collection
    {
        $payrollKind = self::normalizeKind($payrollKind);
        $employeeIds = $this->employeeIdsWithPayrollInMonth($parentId, $salaryMonth, $payrollKind, $filters);
        if ($employeeIds->isEmpty()) {
            return collect();
        }

        $users = User::query()
            ->with(['guards.types'])
            ->whereIn('id', $employeeIds->all())
            ->get()
            ->keyBy('id');

        return $employeeIds->map(function (int $employeeUserId) use ($parentId, $salaryMonth, $payrollKind, $users) {
            $summary = $this->buildMonthlySummary($parentId, $employeeUserId, $salaryMonth, $payrollKind);
            $user = $users->get($employeeUserId);

            return array_merge($summary, [
                'employee_user_id' => $employeeUserId,
                'employee_name' => $user?->name ?? '—',
                'employee_subtitle' => $payrollKind === self::KIND_USER
                    ? (string) (optional($user)->type ?? '')
                    : (optional(optional($user?->guards)->types)->name ?? ''),
            ]);
        })->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildMonthlySummary(int $parentId, int $employeeUserId, string $salaryMonth, string $payrollKind): array
    {
        $payrollKind = self::normalizeKind($payrollKind);
        $resolved = $this->resolvePeriodsForMonthlySummary($parentId, $employeeUserId, $salaryMonth, $payrollKind);

        if ($resolved['payrolls'] === []) {
            return [
                'payroll_kind' => $payrollKind,
                'salary_month' => $salaryMonth,
                'period_mode' => null,
                'has_first' => false,
                'has_second' => false,
                'has_full_month' => false,
                'warnings' => $resolved['warnings'],
                'net_salary' => 0.0,
                'sum_income' => 0.0,
                'sum_ded' => 0.0,
                'slip' => null,
                'first_payroll_id' => null,
                'second_payroll_id' => null,
                'full_month_payroll_id' => null,
            ];
        }

        $slip = $this->aggregateSlipViewData($resolved['payrolls'], $salaryMonth, $payrollKind, $resolved['warnings']);
        if ($resolved['period_mode'] === self::PERIOD_MODE_FULL_MONTH) {
            $slip['period_mode_label'] = __('payroll.monthly_summary.mode_full_month');
        }

        return [
            'payroll_kind' => $payrollKind,
            'salary_month' => $salaryMonth,
            'period_mode' => $resolved['period_mode'],
            'has_first' => $resolved['has_first'],
            'has_second' => $resolved['has_second'],
            'has_full_month' => $resolved['has_full_month'],
            'warnings' => $resolved['warnings'],
            'net_salary' => $slip['net_salary'],
            'sum_income' => $slip['sum_income'],
            'sum_ded' => $slip['sum_ded'],
            'slip' => $slip,
            'first_payroll_id' => $resolved['first_payroll']?->id,
            'second_payroll_id' => $resolved['second_payroll']?->id,
            'full_month_payroll_id' => $resolved['full_month_payroll']?->id,
        ];
    }

    /**
     * หา payroll สำหรับสรุปรายเดือน: ถ้ามีงวดทั้งเดือน (1–สิ้นเดือน) ใช้รายการเดียว
     * มิฉะนั้นรวมจากงวด 1–15 และ 16–สิ้นเดือน (ไม่บวกซ้ำกับงวดทั้งเดือน)
     *
     * @return array{
     *   period_mode: ?string,
     *   payrolls: array<int, PayRoll>,
     *   has_first: bool,
     *   has_second: bool,
     *   has_full_month: bool,
     *   full_month_payroll: ?PayRoll,
     *   first_payroll: ?PayRoll,
     *   second_payroll: ?PayRoll,
     *   warnings: array<int, string>
     * }
     */
    public function resolvePeriodsForMonthlySummary(
        int $parentId,
        int $employeeUserId,
        string $salaryMonth,
        string $payrollKind
    ): array {
        $payrollKind = self::normalizeKind($payrollKind);

        $monthRange = $this->payRollService->resolveIndexPeriodDateRange($salaryMonth, PayRollService::INDEX_PERIOD_MONTH);
        $firstRange = $this->payRollService->resolveIndexPeriodDateRange($salaryMonth, PayRollService::INDEX_PERIOD_FIRST);
        $secondRange = $this->payRollService->resolveIndexPeriodDateRange($salaryMonth, PayRollService::INDEX_PERIOD_SECOND);

        $fullMonthPayroll = $this->findPayrollForExactPeriod(
            $parentId,
            $employeeUserId,
            $payrollKind,
            $monthRange['date_from'],
            $monthRange['date_to']
        );
        $firstPayroll = $this->findPayrollForExactPeriod(
            $parentId,
            $employeeUserId,
            $payrollKind,
            $firstRange['date_from'],
            $firstRange['date_to']
        );
        $secondPayroll = $this->findPayrollForExactPeriod(
            $parentId,
            $employeeUserId,
            $payrollKind,
            $secondRange['date_from'],
            $secondRange['date_to']
        );

        if ($fullMonthPayroll !== null) {
            $warnings = [];
            if ($firstPayroll !== null || $secondPayroll !== null) {
                $warnings[] = __('payroll.monthly_summary.full_month_with_halves_note');
            }

            return [
                'period_mode' => self::PERIOD_MODE_FULL_MONTH,
                'payrolls' => [$fullMonthPayroll],
                'has_first' => false,
                'has_second' => false,
                'has_full_month' => true,
                'full_month_payroll' => $fullMonthPayroll,
                'first_payroll' => $firstPayroll,
                'second_payroll' => $secondPayroll,
                'warnings' => $warnings,
            ];
        }

        $warnings = [];
        if ($firstPayroll === null) {
            $warnings[] = __('payroll.monthly_summary.missing_first_period');
        }
        if ($secondPayroll === null) {
            $warnings[] = __('payroll.monthly_summary.missing_second_period');
        }

        $payrolls = array_values(array_filter([$firstPayroll, $secondPayroll]));

        return [
            'period_mode' => $payrolls !== [] ? self::PERIOD_MODE_HALF_MONTH : null,
            'payrolls' => $payrolls,
            'has_first' => $firstPayroll !== null,
            'has_second' => $secondPayroll !== null,
            'has_full_month' => false,
            'full_month_payroll' => null,
            'first_payroll' => $firstPayroll,
            'second_payroll' => $secondPayroll,
            'warnings' => $warnings,
        ];
    }

    /**
     * @return array{0: ?PayRoll, 1: ?PayRoll}
     */
    public function resolveHalfMonthPayrolls(int $parentId, int $employeeUserId, string $salaryMonth, string $payrollKind): array
    {
        $resolved = $this->resolvePeriodsForMonthlySummary($parentId, $employeeUserId, $salaryMonth, $payrollKind);

        return [$resolved['first_payroll'], $resolved['second_payroll']];
    }

    /**
     * @param  array{guard_id?: int, guard_type?: int, user_id?: int}  $filters
     * @return Collection<int, int>
     */
    private function employeeIdsWithPayrollInMonth(int $parentId, string $salaryMonth, string $payrollKind, array $filters): Collection
    {
        $monthStart = Carbon::parse($salaryMonth.'-01')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $query = PayRoll::query()
            ->where('parent_id', $parentId)
            ->whereDate('start_date', '>=', $monthStart->format('Y-m-d'))
            ->whereDate('end_date', '<=', $monthEnd->format('Y-m-d'));

        $this->applyPayrollKindScope($query, $payrollKind);

        if ($payrollKind === self::KIND_USER) {
            if (! empty($filters['user_id'])) {
                $query->where('guard_id', (int) $filters['user_id']);
            }
        } else {
            if (! empty($filters['guard_id'])) {
                $query->where('guard_id', (int) $filters['guard_id']);
            }
            if (! empty($filters['guard_type'])) {
                $query->whereHas('UserData', function (Builder $uq) use ($filters): void {
                    $uq->whereHas('guards', function (Builder $gq) use ($filters): void {
                        $gq->where('guard_type', (int) $filters['guard_type']);
                    });
                });
            }
        }

        return $query->pluck('guard_id')->map(fn ($id) => (int) $id)->unique()->values();
    }

    private function findPayrollForExactPeriod(
        int $parentId,
        int $employeeUserId,
        string $payrollKind,
        string $dateFrom,
        string $dateTo
    ): ?PayRoll {
        $query = PayRoll::query()
            ->where('parent_id', $parentId)
            ->where('guard_id', $employeeUserId)
            ->whereDate('start_date', $dateFrom)
            ->whereDate('end_date', $dateTo);

        $this->applyPayrollKindScope($query, $payrollKind);

        return $query->orderByDesc('id')->first();
    }

    private function applyPayrollKindScope(Builder $query, string $payrollKind): void
    {
        if ($payrollKind === self::KIND_USER) {
            $query->where('payroll_kind', 'user');

            return;
        }

        $query->where(function (Builder $q): void {
            $q->where('payroll_kind', 'guard')->orWhereNull('payroll_kind');
        });
    }

    /**
     * @param  array<int, PayRoll>  $payrolls
     * @param  array<int, string>  $warnings
     * @return array<string, mixed>
     */
    private function aggregateSlipViewData(array $payrolls, string $salaryMonth, string $payrollKind, array $warnings): array
    {
        usort($payrolls, fn (PayRoll $a, PayRoll $b) => strcmp((string) $a->end_date, (string) $b->end_date));

        $chunks = [];
        foreach ($payrolls as $payroll) {
            if ($payrollKind === self::KIND_USER) {
                $payroll->loadMissing(['UserData.guards']);
                $chunks[] = $this->userSlipViewDataService->buildFromPayroll($payroll);
            } else {
                $payroll->loadMissing([
                    'UserData.guards.types',
                    'UserData.latestSchedulingAsGuard.clients',
                ]);
                $chunks[] = $this->guardSlipViewDataService->buildFromPayroll($payroll);
            }
        }

        $latest = $chunks[array_key_last($chunks)];
        $monthStart = Carbon::parse($salaryMonth.'-01')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $mergedIncomes = $payrollKind === self::KIND_USER
            ? $this->mergeUserIncomeRows(array_column($chunks, 'incomes'), (float) array_sum(array_column($chunks, 'sum_income')))
            : $this->mergeGuardIncomeRows(array_column($chunks, 'incomes'));

        $mergedDeductions = $this->mergeDeductionRows(array_column($chunks, 'deductions'));

        $sumIncome = round(array_sum(array_column($chunks, 'sum_income')), 2);
        $sumDed = round(array_sum(array_column($chunks, 'sum_ded')), 2);
        $netSalary = round(array_sum(array_column($chunks, 'net_salary')), 2);

        $status = collect($payrolls)->contains(fn (PayRoll $p) => $p->status === 'Unpaid') ? 'Unpaid' : 'Paid';

        $paymentDates = collect($payrolls)
            ->map(fn (PayRoll $p) => $p->payment_date)
            ->filter()
            ->values();

        $base = [
            'is_monthly_summary' => true,
            'slip_variant' => $payrollKind === self::KIND_USER ? 'user' : 'guard',
            'warnings' => $warnings,
            'period_start' => $monthStart->format('Y-m-d'),
            'period_end' => $monthEnd->format('Y-m-d'),
            'month_year_label' => $salaryMonth,
            'payment_date' => $paymentDates->isNotEmpty() ? $paymentDates->last() : null,
            'status' => $status,
            'user_name' => $latest['user_name'],
            'work_unit_display' => $latest['work_unit_display'],
            'incomes' => $mergedIncomes,
            'deductions' => $mergedDeductions,
            'sum_income' => $sumIncome,
            'sum_ded' => $sumDed,
            'net_salary' => $netSalary,
            'ytd_income' => $latest['ytd_income'],
            'ytd_tax' => $latest['ytd_tax'],
            'ytd_social_security' => $latest['ytd_social_security'],
            'ytd_provident_fund' => $latest['ytd_provident_fund'],
        ];

        if ($payrollKind === self::KIND_USER) {
            return array_merge($base, [
                'position_display' => $latest['position_display'] ?? '—',
                'pay_rate_display' => $latest['pay_rate_display'] ?? '0',
                'ot_rate_display' => $latest['ot_rate_display'] ?? '0',
                'rate_unit' => $latest['rate_unit'] ?? 'ชม.',
                'employee_code_display' => $latest['employee_code_display'] ?? '—',
                'bank_name' => $latest['bank_name'] ?? '—',
                'bank_account' => $latest['bank_account'] ?? '—',
            ]);
        }

        return array_merge($base, [
            'guard_detail' => $latest['guard_detail'],
            'pay_per_day_display' => $latest['pay_per_day_display'] ?? '0',
            'ot_per_day_display' => $latest['ot_per_day_display'] ?? '0',
            'rate_unit' => 'วัน',
        ]);
    }

    /**
     * @param  array<int, array<int, array{label: string, amount: string}>>  $incomeGroups
     * @return array<int, array{label: string, amount: string}>
     */
    private function mergeGuardIncomeRows(array $incomeGroups): array
    {
        $labels = [
            'วันทำงาน (วัน)',
            'เงินเดือนค่าจ้าง',
            'ค่าล่วงเวลา โอที (OT)',
            'ค่าตำแหน่ง/ค่าบริหาร',
            'วันนักขัตฤกษ์',
            'ค่ากะดึก/ค่าตรวจตรา',
            'ค่าเบี้ยขยัน',
            'ค่าเดินทาง',
            'เงินสวัสดิการ',
            'เงินโบนัส',
        ];

        return $this->mergeIncomeRowsByLabelOrder($incomeGroups, $labels, []);
    }

    /**
     * @param  array<int, array<int, array{label: string, amount: string}>>  $incomeGroups
     * @return array<int, array{label: string, amount: string}>
     */
    private function mergeUserIncomeRows(array $incomeGroups, float $sumIncome): array
    {
        $labels = [
            'เงินเดือนค่าจ้าง',
            'ค่าล่วงเวลา OT',
            'ค่าตอบแทน',
            'ค่าตำแหน่ง',
            'ค่าบริการ',
            'ค่าประสบการณ์',
            'ค่าน้ำมัน',
            'ค่าโทรศัพท์',
            'เบี้ยขยัน',
        ];
        $exclude = ['รวมค่าจ้าง/เดือน', 'รวมรับทั้งสิ้น'];

        $merged = $this->mergeIncomeRowsByLabelOrder($incomeGroups, $labels, $exclude);

        $gross = 0.0;
        $ot = 0.0;
        foreach ($incomeGroups as $rows) {
            foreach ($rows as $row) {
                if (($row['label'] ?? '') === 'เงินเดือนค่าจ้าง') {
                    $gross += $this->parseFormattedAmount((string) ($row['amount'] ?? '-'));
                }
                if (($row['label'] ?? '') === 'ค่าล่วงเวลา OT') {
                    $ot += $this->parseFormattedAmount((string) ($row['amount'] ?? '-'));
                }
            }
        }
        $wageMonth = round($gross + $ot, 2);

        $withSummary = [];
        $insertedWage = false;
        foreach ($merged as $row) {
            if (($row['label'] ?? '') === 'ค่าตอบแทน' && ! $insertedWage) {
                $withSummary[] = [
                    'label' => 'รวมค่าจ้าง/เดือน',
                    'amount' => abs($wageMonth) < 0.00001 ? '-' : number_format($wageMonth, 2),
                ];
                $insertedWage = true;
            }
            $withSummary[] = $row;
        }
        if (! $insertedWage) {
            array_unshift($withSummary, [
                'label' => 'รวมค่าจ้าง/เดือน',
                'amount' => abs($wageMonth) < 0.00001 ? '-' : number_format($wageMonth, 2),
            ]);
        }

        $withSummary[] = [
            'label' => 'รวมรับทั้งสิ้น',
            'amount' => abs($sumIncome) < 0.00001 ? '-' : number_format($sumIncome, 2),
        ];

        return $withSummary;
    }

    /**
     * @param  array<int, array<int, array{label: string, amount: string}>>  $incomeGroups
     * @param  array<int, string>  $orderedLabels
     * @param  array<int, string>  $excludeLabels
     * @return array<int, array{label: string, amount: string}>
     */
    private function mergeIncomeRowsByLabelOrder(array $incomeGroups, array $orderedLabels, array $excludeLabels): array
    {
        $byLabel = [];
        foreach ($incomeGroups as $rows) {
            foreach ($rows as $row) {
                $label = (string) ($row['label'] ?? '');
                if ($label === '' || in_array($label, $excludeLabels, true)) {
                    continue;
                }
                if (! isset($byLabel[$label])) {
                    $byLabel[$label] = [];
                }
                $byLabel[$label][] = (string) ($row['amount'] ?? '-');
            }
        }

        $fixed = [];
        foreach ($orderedLabels as $label) {
            if (! isset($byLabel[$label])) {
                continue;
            }
            $fixed[] = [
                'label' => $label,
                'amount' => $this->sumFormattedAmounts($byLabel[$label], $label === 'วันทำงาน (วัน)'),
            ];
            unset($byLabel[$label]);
        }

        $extra = [];
        foreach ($byLabel as $label => $amounts) {
            $extra[] = [
                'label' => $label,
                'amount' => $this->sumFormattedAmounts($amounts, false),
            ];
        }

        return array_merge($fixed, $extra);
    }

    /**
     * @param  array<int, array<int, array{label: string, amount: string}>>  $deductionGroups
     * @return array<int, array{label: string, amount: string}>
     */
    private function mergeDeductionRows(array $deductionGroups): array
    {
        $fixedLabels = [
            'ภาษี ณ ที่จ่าย',
            'ประกันสังคม 5%',
            'หักมาทำงานสาย',
            'หักออกก่อนเวลา',
            'หักขาดงาน',
            'หักเงินเบิกล่วงหน้า',
            'หักเงินเบิกค่าบ้านพัก',
            'หักเงินกู้',
            'รับสภาพหนี้ (หักจากเงินเดือน)',
            'ใบเบิก (หักจากเงินเดือน)',
        ];

        $byKey = [];
        foreach ($deductionGroups as $rows) {
            foreach ($rows as $row) {
                $label = (string) ($row['label'] ?? '');
                $key = $this->deductionMergeKey($label);
                if (! isset($byKey[$key])) {
                    $byKey[$key] = ['amounts' => [], 'labels' => []];
                }
                $byKey[$key]['amounts'][] = (string) ($row['amount'] ?? '-');
                $byKey[$key]['labels'][] = $label;
            }
        }

        $merged = [];
        foreach ($fixedLabels as $fixedLabel) {
            $key = $this->deductionMergeKey($fixedLabel);
            if (! isset($byKey[$key])) {
                continue;
            }
            $entry = $byKey[$key];
            $merged[] = [
                'label' => $this->mergeDeductionLabelHtml($entry['labels']),
                'amount' => $this->sumFormattedAmounts($entry['amounts'], false),
            ];
            unset($byKey[$key]);
        }

        foreach ($byKey as $entry) {
            $merged[] = [
                'label' => $this->mergeDeductionLabelHtml($entry['labels']),
                'amount' => $this->sumFormattedAmounts($entry['amounts'], false),
            ];
        }

        return $merged;
    }

    private function deductionMergeKey(string $label): string
    {
        $plain = trim(strip_tags($label));
        $map = [
            'หักเงินเบิกล่วงหน้า' => 'withdraw',
            'รับสภาพหนี้ (หักจากเงินเดือน)' => 'debt',
            'ใบเบิก (หักจากเงินเดือน)' => 'stock',
        ];

        foreach ($map as $prefix => $key) {
            if (str_starts_with($plain, $prefix)) {
                return $key;
            }
        }

        return $plain;
    }

    /**
     * @param  array<int, string>  $labels
     */
    private function mergeDeductionLabelHtml(array $labels): string
    {
        if ($labels === []) {
            return '';
        }
        if (count($labels) === 1) {
            return $labels[0];
        }

        $firstPlain = explode('<div class="text-muted', $labels[0])[0];
        $combined = trim((string) $firstPlain);
        $inner = '';
        foreach ($labels as $html) {
            if (preg_match('/<div class="text-muted mt-1 ps-2"[^>]*>(.*)<\/div>\s*<\/div>/s', $html, $m)) {
                $inner .= $m[1];
            }
        }

        if ($inner !== '') {
            return $combined.'<div class="text-muted mt-1 ps-2" style="font-size: 11px; line-height: 1.2;">'.$inner.'</div>';
        }

        return $labels[0];
    }

    /**
     * @param  array<int, string>  $amounts
     */
    private function sumFormattedAmounts(array $amounts, bool $isDayCount): string
    {
        $sum = 0.0;
        $hasValue = false;
        foreach ($amounts as $amt) {
            $parsed = $this->parseFormattedAmount($amt);
            if ($parsed === null) {
                continue;
            }
            $sum += $parsed;
            $hasValue = true;
        }

        if (! $hasValue || abs($sum) < 0.00001) {
            return '-';
        }

        if ($isDayCount) {
            return number_format($sum, 2, '.', '');
        }

        return number_format($sum, 2);
    }

    private function parseFormattedAmount(string $amt): ?float
    {
        if ($amt === '-' || $amt === '') {
            return null;
        }

        return (float) preg_replace('/[^0-9.]/', '', $amt);
    }
}
