<?php

namespace App\Services;

use App\Models\PayRoll;
use Illuminate\Support\Str;

final class GuardPayrollSlipManualLinesService
{
    /**
     * @param  array<int, array{label?: mixed, amount?: mixed}>|null  $rows
     * @return array<int, array{label: string, amount: float}>
     */
    public function normalizeLineInput(?array $rows): array
    {
        if ($rows === null || $rows === []) {
            return [];
        }
        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = Str::limit(trim(strip_tags((string) ($row['label'] ?? ''))), 500);
            $amtRaw = $row['amount'] ?? 0;
            $amount = is_numeric($amtRaw) ? (float) $amtRaw : 0.0;
            $amount = round(max(0, $amount), 2);
            if ($label === '' && $amount <= 0) {
                continue;
            }
            $out[] = [
                'label' => $label !== '' ? $label : '-',
                'amount' => $amount,
            ];
        }

        return $out;
    }

    /**
     * @return array<int, array{label: string, amount: float}>
     */
    public function extraEarningsFromModel(PayRoll $payroll): array
    {
        $raw = $payroll->slip_extra_earnings;

        return $this->normalizeLineInput(is_array($raw) ? $raw : null);
    }

    /**
     * @return array<int, array{label: string, amount: float}>
     */
    public function extraDeductionsFromModel(PayRoll $payroll): array
    {
        $raw = $payroll->slip_extra_deductions;

        return $this->normalizeLineInput(is_array($raw) ? $raw : null);
    }

    public function totalManualEarnings(PayRoll $payroll): float
    {
        $fixed = (float) ($payroll->slip_position_allowance ?? 0)
            + (float) ($payroll->slip_holiday_pay ?? 0)
            + (float) ($payroll->slip_welfare ?? 0)
            + (float) ($payroll->slip_bonus ?? 0)
            + (float) ($payroll->slip_night_shift_allowance ?? 0)
            + (float) ($payroll->slip_diligence_allowance ?? 0)
            + (float) ($payroll->slip_travel_allowance ?? 0);
        $extra = 0.0;
        foreach ($this->extraEarningsFromModel($payroll) as $row) {
            $extra += $row['amount'];
        }

        return round($fixed + $extra, 2);
    }

    public function totalManualDeductions(PayRoll $payroll): float
    {
        $fixed = (float) ($payroll->slip_absence_deduction ?? 0)
            + (float) ($payroll->slip_housing_deduction ?? 0)
            + (float) ($payroll->slip_loan_deduction ?? 0);
        $extra = 0.0;
        foreach ($this->extraDeductionsFromModel($payroll) as $row) {
            $extra += $row['amount'];
        }

        return round($fixed + $extra, 2);
    }
}
