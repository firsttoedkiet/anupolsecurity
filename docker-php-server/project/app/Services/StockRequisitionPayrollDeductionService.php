<?php

namespace App\Services;

use App\Models\StockRequisition;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class StockRequisitionPayrollDeductionService
{
    public const MODE_FULL = 'full';

    public const MODE_INSTALLMENT = 'installment';

    protected ?bool $hasDeductibleColumn = null;

    protected function hasPayrollDeductibleColumn(): bool
    {
        if ($this->hasDeductibleColumn === null) {
            $this->hasDeductibleColumn = Schema::hasColumn('stock_requisitions', 'is_payroll_deductible');
        }

        return $this->hasDeductibleColumn;
    }

    public function totalForUserInPeriod(int $requesterId, int $parentId, string $periodStart, string $periodEnd): float
    {
        return $this->deductionsForUserInPeriod($requesterId, $parentId, $periodStart, $periodEnd)['total'];
    }

    /**
     * @return array{items: Collection<int, StockRequisition>, total: float}
     */
    public function deductionsForUserInPeriod(int $requesterId, int $parentId, string $periodStart, string $periodEnd): array
    {
        $query = StockRequisition::query()
            ->where('requester_id', $requesterId)
            ->where('parent_id', $parentId)
            ->whereIn('status', ['disbursed', 'completed'])
            ->whereNotNull('disbursed_at')
            ->whereDate('disbursed_at', '<=', $periodEnd);

        if ($this->hasPayrollDeductibleColumn()) {
            $query->where('is_payroll_deductible', true);
        }

        $items = $query
            ->with('items')
            ->orderBy('disbursed_at')
            ->get();

        $total = 0.0;
        $out = collect();

        foreach ($items as $r) {
            $amt = $this->deductionAmountForPeriod($r, $periodStart, $periodEnd);
            if ($amt <= 0) {
                continue;
            }
            $rounded = round($amt, 2);
            $r->setAttribute('payroll_period_deduction', $rounded);
            $out->push($r);
            $total += $rounded;
        }

        return [
            'items' => $out,
            'total' => round($total, 2),
        ];
    }

    public function deductionAmountForPeriod(StockRequisition $r, string $periodStart, string $periodEnd): float
    {
        if (! in_array($r->status, ['disbursed', 'completed'], true) || ! $r->disbursed_at) {
            return 0.0;
        }

        if (array_key_exists('is_payroll_deductible', $r->getAttributes()) && ! (bool) $r->getAttribute('is_payroll_deductible')) {
            return 0.0;
        }

        $total = (float) $r->total_amount;
        if ($total <= 0) {
            return 0.0;
        }

        $mode = $r->payroll_deduction_mode ?? self::MODE_FULL;
        $n = max(1, (int) ($r->payroll_deduction_installments ?? 1));

        $disbursed = Carbon::parse($r->disbursed_at)->startOfDay();
        $ps = Carbon::parse($periodStart)->startOfDay();
        $pe = Carbon::parse($periodEnd)->endOfDay();

        if ($disbursed->gt($pe)) {
            return 0.0;
        }

        if ($mode !== self::MODE_INSTALLMENT || $n <= 1) {
            if ($disbursed->lt($ps) || $disbursed->gt($pe)) {
                return 0.0;
            }

            return $total;
        }

        $anchorMonth = $disbursed->copy()->startOfMonth();
        $periodMonth = $ps->copy()->startOfMonth();
        $k = (int) $anchorMonth->diffInMonths($periodMonth, false);

        if ($k < 0 || $k >= $n) {
            return 0.0;
        }

        return $this->installmentSliceAmount($total, $n, $k);
    }

    public function applySettings(StockRequisition $requisition, string $mode, int $installments): void
    {
        $mode = $mode === self::MODE_INSTALLMENT ? self::MODE_INSTALLMENT : self::MODE_FULL;
        $requisition->payroll_deduction_mode = $mode;
        if ($mode === self::MODE_INSTALLMENT) {
            $requisition->payroll_deduction_installments = max(2, min(60, $installments));
        } else {
            $requisition->payroll_deduction_installments = 1;
        }
        $requisition->save();
    }

    private function installmentSliceAmount(float $total, int $n, int $k): float
    {
        $n = max(2, $n);
        if ($k < 0 || $k >= $n) {
            return 0.0;
        }

        $totalCents = (int) round($total * 100);
        $eachCents = intdiv($totalCents, $n);
        if ($k === $n - 1) {
            return round(($totalCents - $eachCents * ($n - 1)) / 100, 2);
        }

        return round($eachCents / 100, 2);
    }
}
