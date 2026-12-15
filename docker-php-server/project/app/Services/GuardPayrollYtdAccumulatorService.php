<?php

namespace App\Services;

use App\Models\Guard;
use App\Models\PayRoll;
use App\Repositories\PayRollRepository;

/**
 * ยอดสะสมเงินได้ / ภาษี / ประกันสังคม ตามงวดในปีปฏิทิน (รวมงวดปัจจุบัน)
 */
final class GuardPayrollYtdAccumulatorService
{
    public function __construct(
        private PayRollRepository $payRollRepository,
        private GuardPayrollSlipManualLinesService $slipManualLinesService,
    ) {
    }

    /**
     * @return array{income: float, tax: float, social: float}
     */
    public function periodIncomeTaxSocial(PayRoll $payroll): array
    {
        if (($payroll->payroll_kind ?? 'guard') === 'user') {
            return ['income' => 0.0, 'tax' => 0.0, 'social' => 0.0];
        }

        $sd = $payroll->SalaryData();
        $gross = (float) preg_replace('/[^0-9.]/', '', $sd['total_salary'] ?? '0');
        $otPay = (float) ($sd['ot_pay'] ?? 0);
        $manualEarn = $this->slipManualLinesService->totalManualEarnings($payroll);
        $income = round($gross + $otPay + $manualEarn, 2);

        $guardModel = Guard::query()
            ->where('user_id', $payroll->guard_id)
            ->where('parent_id', $payroll->parent_id)
            ->first();
        $deductWht = (bool) optional($guardModel)->deduct_withholding_tax;
        $deductSs = (bool) optional($guardModel)->deduct_social_security;
        $tax = $deductWht ? round((float) ($sd['withholding_tax'] ?? 0), 2) : 0.0;
        $social = $deductSs ? round((float) ($sd['social_security'] ?? 0), 2) : 0.0;

        return [
            'income' => $income,
            'tax' => $tax,
            'social' => $social,
        ];
    }

    public function syncYearToDateTotals(int $parentId, int $guardId, int $calendarYear): void
    {
        $rows = $this->payRollRepository->guardPayrollsOrderedForYearToDate($parentId, $guardId, $calendarYear);
        if ($rows->isEmpty()) {
            return;
        }

        $cumIncome = 0.0;
        $cumTax = 0.0;
        $cumSocial = 0.0;

        foreach ($rows as $p) {
            $p->refresh();
            $period = $this->periodIncomeTaxSocial($p);
            $cumIncome = round($cumIncome + $period['income'], 2);
            $cumTax = round($cumTax + $period['tax'], 2);
            $cumSocial = round($cumSocial + $period['social'], 2);

            $p->slip_ytd_income = $cumIncome;
            $p->slip_ytd_tax = $cumTax;
            $p->slip_ytd_social_security = $cumSocial;
            $p->saveQuietly();
        }
    }

    /**
     * ค่าที่แสดงบนฟอร์มแก้สลิป (หลัง sync แล้ว)
     *
     * @return array{
     *     period_withholding_tax: float,
     *     period_social_security: float,
     *     ytd_income: float,
     *     ytd_tax: float,
     *     ytd_social_security: float
     * }
     */
    public function buildEditDisplayValues(PayRoll $payroll): array
    {
        $sd = $payroll->SalaryData();

        return [
            'period_withholding_tax' => (float) ($sd['withholding_tax'] ?? 0),
            'period_social_security' => (float) ($sd['social_security'] ?? 0),
            'ytd_income' => (float) ($payroll->slip_ytd_income ?? 0),
            'ytd_tax' => (float) ($payroll->slip_ytd_tax ?? 0),
            'ytd_social_security' => (float) ($payroll->slip_ytd_social_security ?? 0),
        ];
    }
}
