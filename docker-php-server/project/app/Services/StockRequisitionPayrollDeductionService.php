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

    /**
     * วันที่ใช้เลือกงวดของเดือนที่การเงินกำหนด วันที่ 25 อยู่ในงวดเต็มเดือน งวด 16–สิ้นเดือน และงวด 26–25
     * อย่างละหนึ่งงวดเท่านั้น จึงไม่หักซ้ำเมื่อจ่ายเงินเดือนละสองงวด
     */
    private const PERIOD_ANCHOR_DAY = 25;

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
     * ใบเบิกที่ผ่านขั้นตอนการเงินจะถูกหักเมื่อสถานะเป็น deducted ตามงวดที่การเงินเลือก
     * ใบเก่าที่สถานะเป็น none ยังคิดตามวันที่จ่ายของ เพื่อไม่ให้ยอดในสลิปเดิมเปลี่ยน
     *
     * @return array{items: Collection<int, StockRequisition>, total: float}
     */
    public function deductionsForUserInPeriod(int $requesterId, int $parentId, string $periodStart, string $periodEnd): array
    {
        $query = StockRequisition::query()
            ->where('requester_id', $requesterId)
            ->where('parent_id', $parentId)
            ->whereIn('status', ['disbursed', 'completed'])
            ->whereNotNull('disbursed_at');

        // ใบที่การเงินตรวจแล้วใช้งวดที่เลือก ซึ่งอาจปิดก่อนวันที่จ่ายของ เช่น งวด 26–25
        if (Schema::hasColumn('stock_requisitions', 'payroll_deduction_status')) {
            $query->where(function ($q) use ($periodEnd) {
                $q->where('payroll_deduction_status', 'deducted')
                    ->orWhereDate('disbursed_at', '<=', $periodEnd);
            });
        } else {
            $query->whereDate('disbursed_at', '<=', $periodEnd);
        }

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

        $payrollStatus = (string) ($r->getAttributes()['payroll_deduction_status'] ?? 'none');
        if ($payrollStatus === 'pending_deduction') {
            return 0.0;
        }
        if ($payrollStatus === 'deducted') {
            $month = self::parsePayrollMonth((string) $r->payroll_period);
            if ($month !== null) {
                return $r->status === 'completed'
                    ? $this->verifiedAmountForPeriod($r, $month, $periodStart, $periodEnd)
                    : 0.0;
            }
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

    /**
     * แปลงงวด YYYY-MM (ค.ศ. หรือ พ.ศ.) เป็นวันแรกของเดือน คืน null เมื่อรูปแบบไม่ถูกต้อง
     */
    public static function parsePayrollMonth(string $period): ?Carbon
    {
        if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', trim($period), $m)) {
            return null;
        }
        $year = (int) $m[1];
        if ($year >= 2400) {
            $year -= 543;
        }

        return Carbon::create($year, (int) $m[2], 1)->startOfDay();
    }

    private function verifiedAmountForPeriod(StockRequisition $r, Carbon $month, string $periodStart, string $periodEnd): float
    {
        $total = $r->chargeableAmount();
        if ($total <= 0) {
            return 0.0;
        }

        $isInstallment = ($r->payroll_deduction_mode ?? self::MODE_FULL) === self::MODE_INSTALLMENT;
        $n = $isInstallment ? max(1, (int) ($r->payroll_deduction_installments ?? 1)) : 1;
        $ps = Carbon::parse($periodStart)->startOfDay();
        $pe = Carbon::parse($periodEnd)->endOfDay();

        $amount = 0.0;
        for ($k = 0; $k < $n; $k++) {
            $anchor = $month->copy()->addMonthsNoOverflow($k)->day(self::PERIOD_ANCHOR_DAY);
            if ($anchor->betweenIncluded($ps, $pe)) {
                $amount += $n === 1 ? $total : $this->installmentSliceAmount($total, $n, $k);
            }
        }

        return round($amount, 2);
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
