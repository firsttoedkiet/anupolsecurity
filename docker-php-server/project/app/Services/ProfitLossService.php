<?php

namespace App\Services;

use App\Repositories\ExpenseRepository;
use App\Repositories\ProfitLossRepository;
use Carbon\Carbon;
use Illuminate\Support\Arr;

class ProfitLossService
{
    public function __construct(
        protected ProfitLossRepository $profitLossRepository,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function buildReport(int $parentId, int $month, int $year): array
    {
        $start = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->endOfDay();

        $serviceRevenue = $this->sumCompletedReceiptsTotal($parentId, $start, $end);
        $amountsByTitle = $this->profitLossRepository->expenseAmountsByTitle($parentId, $start, $end);
        $remaining = $amountsByTitle;

        $payRollGuard = $this->profitLossRepository->sumPayRollGuardNet($parentId, $start, $end);
        $payRollUser = $this->profitLossRepository->sumPayRollUserNet($parentId, $start, $end);
        $payRollGuardUnpaid = $this->profitLossRepository->sumPayRollGuardUnpaidNet($parentId, $start, $end);
        $payRollUserUnpaid = $this->profitLossRepository->sumPayRollUserUnpaidNet($parentId, $start, $end);

        /** หัวข้อ expense เดิมที่สะท้อน payroll — ไม่ใช้ในค่าแรงทางตรง (ดึงจาก pay_rolls: รปภ. / user payroll) และไม่ให้ไปโผล่ในดำเนินงาน */
        foreach (ExpenseRepository::payrollExpenseTitles() as $payrollTitle) {
            unset($remaining[$payrollTitle]);
        }

        $config = config('profit_loss', []);

        $otherRevenueRows = $this->buildOtherRevenueRows($parentId, $start, $end, $remaining, Arr::get($config, 'other_revenue_rows', []));
        $otherRevenueTotal = round(collect($otherRevenueRows)->sum('amount'), 2);
        $totalRevenue = round($serviceRevenue + $otherRevenueTotal, 2);

        $directRows = [];
        foreach (Arr::get($config, 'direct_labor_rows', []) as $rowCfg) {
            $source = $rowCfg['source'] ?? 'expense';
            $labelKey = $rowCfg['label_key'] ?? '';
            if ($source === 'pay_roll_guard') {
                $directRows[] = [
                    'label' => __($labelKey),
                    'amount' => $payRollGuard,
                ];

                continue;
            }
            if ($source === 'pay_roll_user') {
                $directRows[] = [
                    'label' => __($labelKey),
                    'amount' => $payRollUser,
                ];

                continue;
            }
            if ($source === 'pay_roll_guard_unpaid') {
                $directRows[] = [
                    'label' => __($labelKey),
                    'amount' => $payRollGuardUnpaid,
                ];

                continue;
            }
            if ($source === 'pay_roll_user_unpaid') {
                $directRows[] = [
                    'label' => __($labelKey),
                    'amount' => $payRollUserUnpaid,
                ];

                continue;
            }
            $titles = array_values(array_filter((array) ($rowCfg['expense_titles'] ?? [])));
            $amt = $this->takeSumForTitles($remaining, $titles);
            $directRows[] = [
                'label' => __($labelKey),
                'amount' => $amt,
            ];
        }

        $directTotal = round(collect($directRows)->sum('amount'), 2);
        $grossProfit = round($totalRevenue - $directTotal, 2);

        $operatingRows = [];

        ksort($remaining, SORT_STRING);
        foreach ($remaining as $title => $amount) {
            $amount = round((float) $amount, 2);
            $label = $title !== '' ? $title : __('profit_loss.expense_no_title');
            $operatingRows[] = [
                'label' => $label,
                'amount' => $amount,
            ];
        }

        $operatingTotal = round(collect($operatingRows)->sum('amount'), 2);
        $netProfit = round($grossProfit - $operatingTotal, 2);

        return [
            'period_start' => $start,
            'period_end' => $end,
            'service_revenue' => $serviceRevenue,
            'other_revenue_rows' => $otherRevenueRows,
            'other_revenue_total' => $otherRevenueTotal,
            'total_revenue' => $totalRevenue,
            'direct_labor_rows' => $directRows,
            'direct_labor_total' => $directTotal,
            'gross_profit' => $grossProfit,
            'operating_rows' => $operatingRows,
            'operating_total' => $operatingTotal,
            'net_profit' => $netProfit,
            'pay_roll_guard_total' => $payRollGuard,
            'pay_roll_user_total' => $payRollUser,
        ];
    }

    /**
     * @param  array<string, float>  $remaining
     * @param  array<int, array<string, mixed>>  $rowConfigs
     * @return list<array{label: string, amount: float}>
     */
    protected function buildOtherRevenueRows(int $parentId, Carbon $start, Carbon $end, array &$remaining, array $rowConfigs): array
    {
        $out = [];
        foreach ($rowConfigs as $rowCfg) {
            $source = $rowCfg['source'] ?? 'expense';
            $labelKey = $rowCfg['label_key'] ?? '';
            if ($source === 'payroll_withdraw_deduction') {
                $out[] = [
                    'label' => __($labelKey),
                    'amount' => $this->profitLossRepository->sumWithdrawDeductionsFromPaidPayrolls($parentId, $start, $end),
                ];

                continue;
            }
            if ($source === 'payroll_stock_requisition_deduction') {
                $out[] = [
                    'label' => __($labelKey),
                    'amount' => $this->profitLossRepository->sumStockRequisitionDeductionsFromPaidPayrolls($parentId, $start, $end),
                ];

                continue;
            }
            if ($source === 'payroll_accept_the_debt_deduction') {
                $out[] = [
                    'label' => __($labelKey),
                    'amount' => $this->profitLossRepository->sumAcceptTheDebtDeductionsFromPaidPayrolls($parentId, $start, $end),
                ];

                continue;
            }
            $titles = array_values(array_filter((array) ($rowCfg['expense_titles'] ?? [])));
            $amt = $this->takeSumForTitles($remaining, $titles);
            $out[] = [
                'label' => __($labelKey),
                'amount' => $amt,
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, float>  $remaining
     * @param  list<string>  $titles
     */
    protected function takeSumForTitles(array &$remaining, array $titles): float
    {
        $sum = 0.0;
        foreach ($titles as $title) {
            if ($title === '' || ! array_key_exists($title, $remaining)) {
                continue;
            }
            $sum += $remaining[$title];
            unset($remaining[$title]);
        }

        return round($sum, 2);
    }

    protected function sumCompletedReceiptsTotal(int $parentId, Carbon $start, Carbon $end): float
    {
        $receipts = $this->profitLossRepository->receiptsCompletedInPeriod($parentId, $start, $end);
        $sum = 0.0;
        foreach ($receipts as $receipt) {
            $totals = $receipt->getTotals();
            $sum += (float) ($totals['total_amount'] ?? 0);
        }

        return round($sum, 2);
    }
}
