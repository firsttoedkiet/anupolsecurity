<?php

namespace App\Services;

use Illuminate\Support\Collection;

final class PayrollMonthlySummaryExportService
{
    public const HEADINGS = [
        'ลำดับ',
        'รหัสพนักงาน',
        'ชื่อ - นามสกุล',
        'ประเภท / ตำแหน่ง',
        'รูปแบบงวด',
        'งวด 1–15',
        'งวด 16–สิ้นเดือน',
        'เงินเดือนค่าจ้าง',
        'ค่าล่วงเวลา (OT)',
        'รวมรายได้',
        'ประกันสังคม',
        'ภาษี ณ ที่จ่าย',
        'รวมหัก',
        'รับสุทธิ',
        'หมายเหตุ',
    ];

    /**
     * @param  Collection<int, array<string, mixed>>  $summaryRows
     * @return array{rows: array<int, array<int, float|int|string>>, totals: array<string, float>}
     */
    public function buildExportPayload(Collection $summaryRows, string $payrollKind): array
    {
        $rows = [];
        $totals = $this->emptyTotals();
        $index = 0;

        foreach ($summaryRows as $summary) {
            if (empty($summary['slip'])) {
                continue;
            }
            $row = $this->buildRow($summary, $payrollKind, ++$index);
            $rows[] = $row['cells'];
            $this->accumulateTotals($totals, $row['numeric']);
        }

        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array{cells: array<int, float|int|string>, numeric: array<string, float>}
     */
    private function buildRow(array $summary, string $payrollKind, int $sequence): array
    {
        $slip = $summary['slip'];
        $employeeCode = $this->employeeCode($summary, $payrollKind, $slip);
        $subtitle = (string) ($summary['employee_subtitle'] ?? '');

        $gross = $this->amountFromSlipLines($slip['incomes'] ?? [], ['เงินเดือนค่าจ้าง']);
        $ot = $this->amountFromSlipLines($slip['incomes'] ?? [], ['ค่าล่วงเวลา โอที (OT)', 'ค่าล่วงเวลา OT']);
        $socialSecurity = $this->amountFromSlipLines($slip['deductions'] ?? [], ['ประกันสังคม 5%']);
        $tax = $this->amountFromSlipLines($slip['deductions'] ?? [], ['ภาษี ณ ที่จ่าย']);

        $sumIncome = (float) ($summary['sum_income'] ?? $slip['sum_income'] ?? 0);
        $sumDed = (float) ($summary['sum_ded'] ?? $slip['sum_ded'] ?? 0);
        $netSalary = (float) ($summary['net_salary'] ?? $slip['net_salary'] ?? 0);

        $periodModeLabel = ! empty($summary['has_full_month'])
            ? __('payroll.monthly_summary.mode_full_month')
            : __('payroll.monthly_summary.mode_half_month');

        $warnings = implode('; ', $summary['warnings'] ?? []);

        $numeric = [
            'gross' => $gross,
            'ot' => $ot,
            'sum_income' => $sumIncome,
            'social_security' => $socialSecurity,
            'tax' => $tax,
            'sum_ded' => $sumDed,
            'net_pay' => $netSalary,
        ];

        $cells = [
            $sequence,
            $employeeCode,
            (string) ($summary['employee_name'] ?? ''),
            $subtitle,
            $periodModeLabel,
            ! empty($summary['has_full_month']) ? '—' : ($summary['has_first'] ? __('Yes') : __('No')),
            ! empty($summary['has_full_month']) ? '—' : ($summary['has_second'] ? __('Yes') : __('No')),
            $this->fmt($gross),
            $this->fmt($ot),
            $this->fmt($sumIncome),
            $this->fmt($socialSecurity),
            $this->fmt($tax),
            $this->fmt($sumDed),
            $this->fmt($netSalary),
            $warnings,
        ];

        return ['cells' => $cells, 'numeric' => $numeric];
    }

    /**
     * @param  array<string, mixed>  $slip
     */
    private function employeeCode(array $summary, string $payrollKind, array $slip): string
    {
        if ($payrollKind === PayrollMonthlySummaryService::KIND_USER) {
            return (string) ($slip['employee_code_display'] ?? '—');
        }

        $guardDetail = $slip['guard_detail'] ?? null;
        if ($guardDetail && $guardDetail->guard_id !== null && $guardDetail->guard_id !== '') {
            return guardPrefix().$guardDetail->guard_id;
        }

        return '—';
    }

    /**
     * @param  array<int, array{label: string, amount: string}>  $lines
     * @param  array<int, string>  $labels
     */
    private function amountFromSlipLines(array $lines, array $labels): float
    {
        $sum = 0.0;
        foreach ($lines as $line) {
            $label = (string) ($line['label'] ?? '');
            if (! in_array($label, $labels, true)) {
                continue;
            }
            $amount = (string) ($line['amount'] ?? '-');
            if ($amount === '-' || $amount === '') {
                continue;
            }
            $sum += (float) preg_replace('/[^0-9.]/', '', $amount);
        }

        return round($sum, 2);
    }

    /**
     * @param  array<string, float>  $totals
     * @param  array<string, float>  $numeric
     */
    private function accumulateTotals(array &$totals, array $numeric): void
    {
        foreach ($numeric as $key => $value) {
            $totals[$key] = round(($totals[$key] ?? 0) + $value, 2);
        }
    }

    /**
     * @return array<string, float>
     */
    private function emptyTotals(): array
    {
        return [
            'gross' => 0.0,
            'ot' => 0.0,
            'sum_income' => 0.0,
            'social_security' => 0.0,
            'tax' => 0.0,
            'sum_ded' => 0.0,
            'net_pay' => 0.0,
        ];
    }

    private function fmt(float $value): float
    {
        return round($value, 2);
    }

    /**
     * @param  array{salary_month?: string, payroll_kind?: string, guard_id?: int, guard_type?: int, user_id?: int}  $filters
     */
    public static function filterSummaryLine(array $filters, string $payrollKind): string
    {
        $parts = [];
        $kindLabels = PayrollMonthlySummaryService::kindLabels();
        $parts[] = __('Type').': '.($kindLabels[$payrollKind] ?? $payrollKind);

        if (! empty($filters['salary_month'])) {
            $parts[] = __('Month').': '.$filters['salary_month'];
        }
        if (! empty($filters['guard_id'])) {
            $parts[] = __('Guard').': #'.$filters['guard_id'];
        }
        if (! empty($filters['guard_type'])) {
            $parts[] = __('Guard Type').': #'.$filters['guard_type'];
        }
        if (! empty($filters['user_id'])) {
            $parts[] = __('User').': #'.$filters['user_id'];
        }

        return $parts !== [] ? implode(' | ', $parts) : __('All records');
    }
}
