<?php

namespace App\Services;

use App\Models\PayRoll;
use App\Models\StockRequisition;
use App\Models\StockRequisitionDeductionSchedule;
use App\Models\StockRequisitionReceipt;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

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

    public function totalForUserInPeriod(int $requesterId, int $parentId, string $periodStart, string $periodEnd, ?int $payrollId = null): float
    {
        return $this->deductionsForUserInPeriod($requesterId, $parentId, $periodStart, $periodEnd, $payrollId)['total'];
    }

    /**
     * ข้อ 1 & 2: คำนวณยอดหักเงินเดือนของพนักงานในช่วงงวด
     * - ใบที่มีรอบการรับ (stock_requisition_receipts) คิดจากรอบการรับเท่านั้น (รองรับ partially_disbursed / disbursed / completed)
     * - ใบเก่าที่ไม่มีรอบการรับ คงสูตรเดิม 100% เพื่อไม่ให้สลิปเดิมเปลี่ยน
     *
     * @param  int|null  $payrollId  สลิปที่กำลังคิด งวดที่สลิปอื่นหักไปแล้วจะไม่นับซ้ำ
     * @return array{items: Collection<int, StockRequisition>, total: float}
     */
    public function deductionsForUserInPeriod(int $requesterId, int $parentId, string $periodStart, string $periodEnd, ?int $payrollId = null): array
    {
        $hasReceiptsTable = Schema::hasTable('stock_requisition_receipts');

        $query = StockRequisition::query()
            ->where('requester_id', $requesterId)
            ->where('parent_id', $parentId)
            ->where('payment_method', '!=', StockRequisition::PAYMENT_CASH)
            ->whereIn('status', ['partially_disbursed', 'disbursed', 'completed'])
            ->where(function ($q) use ($hasReceiptsTable, $periodEnd) {
                if ($hasReceiptsTable) {
                    $q->whereHas('receipts', fn ($rq) => $rq->where('amount', '>', 0));
                }
                $q->orWhere(function ($legacy) use ($periodEnd) {
                    $legacy->whereIn('status', ['disbursed', 'completed'])
                        ->whereNotNull('disbursed_at');
                    if (Schema::hasColumn('stock_requisitions', 'payroll_deduction_status')) {
                        $legacy->where(function ($s) use ($periodEnd) {
                            $s->where('payroll_deduction_status', 'deducted')
                                ->orWhere(function ($old) use ($periodEnd) {
                                    $old->where('payroll_deduction_status', 'none')
                                        ->whereDate('disbursed_at', '<=', $periodEnd);
                                });
                        });
                    } else {
                        $legacy->whereDate('disbursed_at', '<=', $periodEnd);
                    }
                    if ($this->hasPayrollDeductibleColumn()) {
                        $legacy->where('is_payroll_deductible', true);
                    }
                });
            });

        $with = ['items', 'deductionSchedules'];
        if ($hasReceiptsTable) {
            $with[] = 'receipts';
        }

        $items = $query
            ->with($with)
            ->orderBy('disbursed_at')
            ->orderBy('id')
            ->get();

        $total = 0.0;
        $out = collect();
        $seen = [];

        foreach ($items as $r) {
            if (isset($seen[$r->id])) {
                continue;
            }
            $seen[$r->id] = true;

            $amt = $this->deductionAmountForPeriod($r, $periodStart, $periodEnd, $payrollId);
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

    public function deductionAmountForPeriod(StockRequisition $r, string $periodStart, string $periodEnd, ?int $payrollId = null): float
    {
        // ชำระเงินสดแล้วต้องไม่โผล่ในสลิป
        if ($r->isCash()) {
            return 0.0;
        }

        $ps = Carbon::parse($periodStart)->startOfDay();
        $pe = Carbon::parse($periodEnd)->endOfDay();

        // 0. ใบที่มีตารางงวดตามเพดาน ใช้ตารางเท่านั้น ใบเก่าที่ไม่มีตารางใช้สูตรเดิมด้านล่าง
        $scheduled = $this->scheduledAmountForPeriod($r, $ps, $pe, $payrollId);
        if ($scheduled !== null) {
            return $scheduled;
        }

        // 1. ใบที่มีรอบการรับ -> คิดจากรอบการรับเท่านั้น (รวมหลายรอบของใบเดียวกัน)
        if (Schema::hasTable('stock_requisition_receipts')) {
            $receipts = $r->relationLoaded('receipts') ? $r->receipts : $r->receipts()->get();
            if ($receipts->isNotEmpty()) {
                return $this->receiptsAmountForPeriod($receipts, $ps, $pe);
            }
        }

        // 2. ใบที่ไม่มีรอบการรับ: ตรวจสถานะ
        $payrollStatus = (string) ($r->getAttributes()['payroll_deduction_status'] ?? 'none');
        if (in_array($payrollStatus, ['pending_deduction', 'not_charged'], true)) {
            return 0.0;
        }

        if (! in_array($r->status, ['disbursed', 'completed'], true) || ! $r->disbursed_at) {
            return 0.0;
        }

        if (array_key_exists('is_payroll_deductible', $r->getAttributes()) && ! (bool) $r->getAttribute('is_payroll_deductible')) {
            return 0.0;
        }

        if ($payrollStatus === 'deducted') {
            $month = self::parsePayrollMonth((string) $r->payroll_period);
            if ($month !== null) {
                return $r->status === 'completed'
                    ? $this->verifiedAmountForPeriod($r, $month, $periodStart, $periodEnd)
                    : 0.0;
            }
            // ใบเก่าที่หักแล้วแต่ไม่มีงวด คิดตามวันที่จ่ายของเหมือนเดิม ใบใหม่ที่ deducted มีรอบการรับเสมอจึงไม่ถึงจุดนี้
        }

        // 3. ใบเก่ามาก (none + คิดเงิน) -> ทางเดิมตามวันที่จ่ายของ
        $total = (float) $r->total_amount;
        if ($total <= 0) {
            return 0.0;
        }

        $mode = $r->payroll_deduction_mode ?? self::MODE_FULL;
        $n = max(1, (int) ($r->payroll_deduction_installments ?? 1));

        $disbursed = Carbon::parse($r->disbursed_at)->startOfDay();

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

    /** ยอดตามตารางงวดหัก คืน null เมื่อใบนี้ไม่มีตาราง */
    private function scheduledAmountForPeriod(StockRequisition $r, Carbon $ps, Carbon $pe, ?int $payrollId): ?float
    {
        $rows = $r->deductionSchedules;
        if ($rows->isEmpty()) {
            return null;
        }
        $sum = $rows
            ->whereIn('status', StockRequisitionDeductionSchedule::COUNTED)
            ->filter(fn ($row) => $row->scheduled_date->betweenIncluded($ps, $pe)
                && ($payrollId === null || $row->payroll_id === null || (int) $row->payroll_id === $payrollId))
            ->sum(fn ($row) => (float) $row->planned_amount);
        // รอบรับที่เริ่มหักก่อนมีตารางงวด (ใบที่รับของหลายรอบคร่อมวันอัปเกรด) ยังใช้สูตรเดิม
        $legacy = $r->receipts->whereNotIn('id', $rows->pluck('receipt_id')->filter()->all());

        return round($sum + $this->receiptsAmountForPeriod($legacy, $ps, $pe), 2);
    }

    /** ออกสลิปแล้ว: ผูกงวดในช่วงของสลิปไว้กับสลิปนี้ เพื่อไม่ให้สลิปอื่นหักซ้ำ */
    public function markSchedulesDeductedForPayroll(PayRoll $payroll): void
    {
        $this->releaseSchedulesForPayroll($payroll);
        StockRequisitionDeductionSchedule::where('parent_id', $payroll->parent_id)
            ->where('guard_user_id', $payroll->guard_id)
            ->where('status', StockRequisitionDeductionSchedule::SCHEDULED)
            ->whereDate('scheduled_date', '>=', Carbon::parse($payroll->start_date)->toDateString())
            ->whereDate('scheduled_date', '<=', Carbon::parse($payroll->end_date)->toDateString())
            ->update([
                'status' => StockRequisitionDeductionSchedule::DEDUCTED,
                'actual_deducted_amount' => DB::raw('planned_amount'),
                'payroll_id' => $payroll->id,
            ]);
    }

    /** ลบสลิปที่ยังไม่จ่าย: คืนงวดเป็นรอหัก */
    public function releaseSchedulesForPayroll(PayRoll $payroll): void
    {
        StockRequisitionDeductionSchedule::where('payroll_id', $payroll->id)
            ->where('status', StockRequisitionDeductionSchedule::DEDUCTED)
            ->update([
                'status' => StockRequisitionDeductionSchedule::SCHEDULED,
                'actual_deducted_amount' => 0,
                'payroll_id' => null,
            ]);
    }

    /**
     * ข้อ 1 & 2: คำนวณยอดหักจากรอบการรับทั้งหมดของใบเบิกในงวด [ps, pe]
     *
     * @param  Collection<int, StockRequisitionReceipt>  $receipts
     */
    private function receiptsAmountForPeriod(Collection $receipts, Carbon $ps, Carbon $pe): float
    {
        $sum = 0.0;
        foreach ($receipts as $receipt) {
            $amount = (float) $receipt->amount;
            if ($amount <= 0 || !$receipt->charge_date) {
                continue;
            }
            $mode = (string) ($receipt->deduction_mode ?: self::MODE_FULL);
            $n = $mode === self::MODE_INSTALLMENT ? max(2, (int) ($receipt->installments ?? 2)) : 1;
            $base = Carbon::parse($receipt->charge_date)->startOfDay();

            for ($k = 0; $k < $n; $k++) {
                $due = $base->copy()->addMonthsNoOverflow($k);
                if ($due->betweenIncluded($ps, $pe)) {
                    $sum += $n === 1 ? $amount : $this->installmentSliceAmount($amount, $n, $k);
                }
            }
        }

        return round($sum, 2);
    }

    /**
     * ข้อ 2: เลือก charge_date ของรอบการรับ ตามเวลา Asia/Bangkok
     * ถ้างวดเงินเดือนที่ครอบคลุมวันนั้นออกเงินเดือนให้คนนี้แล้ว ให้เลื่อนเป็น end_date + 1 วันจนพ้น
     */
    public function resolveChargeDate(
        int $guardUserId,
        int $parentId,
        Carbon $receivedAt,
        ?string $legacyPayrollPeriod = null
    ): Carbon {
        $date = $receivedAt->copy()->timezone('Asia/Bangkok')->startOfDay();

        if ($legacyPayrollPeriod !== null && trim($legacyPayrollPeriod) !== '') {
            $legacyMonth = self::parsePayrollMonth($legacyPayrollPeriod);
            if ($legacyMonth !== null && $legacyMonth->gt($date->copy()->startOfMonth())) {
                $date = $legacyMonth->copy()->day(self::PERIOD_ANCHOR_DAY)->startOfDay();
            }
        }

        if (!Schema::hasTable('pay_rolls')) {
            return $date;
        }

        for ($i = 0; $i < 24; $i++) {
            $existing = PayRoll::where('parent_id', $parentId)
                ->where('guard_id', $guardUserId)
                ->whereDate('start_date', '<=', $date->toDateString())
                ->whereDate('end_date', '>=', $date->toDateString())
                ->orderByDesc('end_date')
                ->first(['end_date']);

            if (!$existing || !$existing->end_date) {
                break;
            }

            $date = Carbon::parse($existing->end_date)->addDay()->startOfDay();
        }

        return $date;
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
        $normalizedInstallments = $mode === self::MODE_INSTALLMENT ? max(2, min(60, $installments)) : 1;

        if ($requisition->deductionSchedules()->exists()) {
            throw new InvalidArgumentException(__('ใบนี้หักตามตารางงวดที่จำกัดเพดานแล้ว เปลี่ยนเงื่อนไขการหักไม่ได้'));
        }

        if (Schema::hasTable('stock_requisition_receipts')) {
            $receipts = $requisition->receipts()->where('amount', '>', 0)->get();
            if ($receipts->isNotEmpty() && Schema::hasTable('pay_rolls')) {
                foreach ($receipts as $receipt) {
                    if (!$receipt->charge_date) {
                        continue;
                    }
                    $oldMode = (string) ($receipt->deduction_mode ?: self::MODE_FULL);
                    $oldN = $oldMode === self::MODE_INSTALLMENT ? max(2, (int) ($receipt->installments ?? 2)) : 1;
                    $base = Carbon::parse($receipt->charge_date)->startOfDay();
                    for ($k = 0; $k < $oldN; $k++) {
                        $due = $base->copy()->addMonthsNoOverflow($k)->toDateString();
                        $alreadyBilled = PayRoll::where('parent_id', $requisition->parent_id)
                            ->where('guard_id', $receipt->guard_user_id)
                            ->whereDate('start_date', '<=', $due)
                            ->whereDate('end_date', '>=', $due)
                            ->exists();
                        if ($alreadyBilled) {
                            throw new InvalidArgumentException(__('ไม่สามารถเปลี่ยนเงื่อนไขการผ่อนได้ เนื่องจากมีงวดที่ออกเงินเดือนไปแล้ว'));
                        }
                    }
                }

                // ยังไม่มีงวดใดออกเงินเดือน -> อัปเดตเงื่อนไขในรอบที่มีอยู่ให้สอดคล้องกัน
                foreach ($receipts as $receipt) {
                    $receipt->deduction_mode = $mode;
                    $receipt->installments = $normalizedInstallments;
                    $receipt->save();
                }
            }
        }

        $requisition->payroll_deduction_mode = $mode;
        $requisition->payroll_deduction_installments = $normalizedInstallments;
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
