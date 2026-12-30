<?php

namespace App\Services\Warehouse;

use App\Models\PayRoll;
use App\Models\StockRequisition;
use App\Models\StockRequisitionDeductionSchedule as Schedule;
use App\Models\StockRequisitionReceipt;
use App\Models\User;
use App\Support\WarehousePolicySettings;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Feedback #27: กระจายยอดหักเงินเดือนเป็นรายสัปดาห์ ไม่เกิน 500 บาท/สัปดาห์ (จันทร์–อาทิตย์)
 * และ 1,000 บาทต่อเดือนปฏิทินและต่อรอบจ่าย 26–25 เพดานนับรวมทุกใบเบิกของพนักงานคนเดียวกัน
 */
class StockRequisitionDeductionCapService
{
    /** @return Collection<int, Schedule> */
    public function scheduleForReceipt(StockRequisition $requisition, StockRequisitionReceipt $receipt, Carbon $startDate): Collection
    {
        return DB::transaction(function () use ($requisition, $receipt, $startDate) {
            // ใบเบิกสองใบของคนเดียวกันที่ยืนยันพร้อมกันต้องต่อคิว ไม่เช่นนั้นจะจองเพดานซ้อนกัน
            User::whereKey($receipt->guard_user_id)->lockForUpdate()->first(['id']);
            if (Schedule::where('receipt_id', $receipt->id)->exists()) {
                return Schedule::where('receipt_id', $receipt->id)->orderBy('scheduled_date')->get();
            }

            return $this->plan((int) $receipt->guard_user_id, (int) $receipt->parent_id, $this->slices($receipt, $startDate))
                ->map(fn (array $slot) => Schedule::create($slot + [
                    'parent_id' => $receipt->parent_id,
                    'stock_requisition_id' => $requisition->id,
                    'receipt_id' => $receipt->id,
                    'guard_user_id' => $receipt->guard_user_id,
                    'status' => Schedule::SCHEDULED,
                ]));
        });
    }

    /**
     * ตัวอย่างงวดหักก่อนส่งใบเบิก ไม่บันทึกข้อมูล
     *
     * @return Collection<int, array{scheduled_date: string, iso_year_week: string, year_month: string, planned_amount: float}>
     */
    public function previewSchedule(int $guardUserId, int $parentId, float $amount, Carbon $startDate): Collection
    {
        return $this->plan($guardUserId, $parentId, [[$startDate, $amount]]);
    }

    /**
     * ข้อมูลตัวอย่างงวดหักสำหรับหน้าจอเว็บและมือถือ คิดเสมือนเริ่มหักวันนี้
     *
     * @return array{weekly_cap: float, monthly_cap: float, rows: list<array{date: string, amount: float}>}
     */
    public function previewForDisplay(int $userId, int $parentId, float $amount): array
    {
        return [
            'weekly_cap' => WarehousePolicySettings::requisitionDeductionWeeklyCap($parentId),
            'monthly_cap' => WarehousePolicySettings::requisitionDeductionMonthlyCap($parentId),
            'rows' => $this->previewSchedule($userId, $parentId, $amount, now()->startOfDay())
                ->map(fn ($row) => ['date' => btDate($row['scheduled_date'], 'd/m/Y'), 'amount' => $row['planned_amount']])
                ->all(),
        ];
    }

    /**
     * ใบที่สำนักงานตั้งให้ผ่อนรายเดือน แบ่งยอดตามจำนวนเดือนก่อน แล้วแต่ละส่วนยังอยู่ใต้เพดาน
     *
     * @return list<array{0: Carbon, 1: float}>
     */
    private function slices(StockRequisitionReceipt $receipt, Carbon $startDate): array
    {
        $months = $receipt->deduction_mode === 'installment' ? max(2, (int) $receipt->installments) : 1;
        $cents = (int) round((float) $receipt->amount * 100);
        $each = intdiv($cents, $months);

        return array_map(
            fn (int $k) => [$startDate->copy()->addMonthsNoOverflow($k), ($k === $months - 1 ? $cents - $each * ($months - 1) : $each) / 100],
            range(0, $months - 1)
        );
    }

    /** @param list<array{0: Carbon, 1: float}> $slices */
    private function plan(int $guardUserId, int $parentId, array $slices): Collection
    {
        // เพดานรายสัปดาห์ที่ตั้งสูงกว่ารายเดือนไม่มีผลเพิ่ม เพราะเพดานเดือนคุมอีกชั้น
        $weeklyCap = WarehousePolicySettings::requisitionDeductionWeeklyCap($parentId);
        $monthlyCap = WarehousePolicySettings::requisitionDeductionMonthlyCap($parentId);
        $firstDay = $slices[0][0]->copy()->startOfDay();

        $payrolls = PayRoll::where('parent_id', $parentId)
            ->where('guard_id', $guardUserId)
            ->whereDate('end_date', '>=', $firstDay->toDateString())
            ->get(['start_date', 'end_date'])
            ->map(fn ($p) => [Carbon::parse($p->start_date)->startOfDay(), Carbon::parse($p->end_date)->startOfDay()]);
        $booked = Schedule::where('parent_id', $parentId)
            ->where('guard_user_id', $guardUserId)
            ->whereIn('status', Schedule::COUNTED)
            // ย้อนพอให้ครอบคลุมทั้งเดือนและรอบ 26–25 ของวันแรก
            ->whereDate('scheduled_date', '>=', $firstDay->copy()->subMonthsNoOverflow(2)->toDateString())
            ->get(['scheduled_date', 'planned_amount'])
            ->map(fn ($s) => ['date' => $s->scheduled_date->copy()->startOfDay(), 'amount' => (float) $s->planned_amount]);

        $slots = collect();
        foreach ($slices as [$start, $amount]) {
            $remaining = round($amount, 2);
            $cursor = $start->copy()->startOfDay();
            // กันวนไม่จบ: หนึ่งรอบเลื่อนอย่างน้อย 1 วัน และหักได้อย่างน้อย 1 บาทต่อเดือน
            for ($guard = 0; $remaining > 0 && $guard < 20000; $guard++) {
                $paid = $payrolls->first(fn ($p) => $cursor->betweenIncluded($p[0], $p[1]));
                if ($paid) {
                    $cursor = $paid[1]->copy()->addDay();
                    continue;
                }

                [$cycleStart, $cycleEnd] = self::payCycle($cursor);
                $availWeek = $weeklyCap - $this->bookedBetween($booked, $cursor->copy()->startOfWeek(Carbon::MONDAY), $cursor->copy()->endOfWeek(Carbon::SUNDAY));
                $availMonth = $monthlyCap - $this->bookedBetween($booked, $cursor->copy()->startOfMonth(), $cursor->copy()->endOfMonth());
                $availCycle = $monthlyCap - $this->bookedBetween($booked, $cycleStart, $cycleEnd);
                $slot = max(0.0, round(min($remaining, $availWeek, $availMonth, $availCycle), 2));

                if ($slot > 0) {
                    $slots->push([
                        'scheduled_date' => $cursor->toDateString(),
                        'iso_year_week' => $cursor->format('o-\WW'),
                        'year_month' => $cursor->format('Y-m'),
                        'planned_amount' => $slot,
                    ]);
                    $booked->push(['date' => $cursor->copy(), 'amount' => $slot]);
                    $remaining = round($remaining - $slot, 2);
                }

                $cursor = match (true) {
                    round($availMonth - $slot, 2) <= 0 => $cursor->copy()->addMonthNoOverflow()->startOfMonth(),
                    round($availCycle - $slot, 2) <= 0 => $cycleEnd->copy()->addDay()->startOfDay(),
                    default => $cursor->copy()->startOfWeek(Carbon::MONDAY)->addWeek(),
                };
            }
            if ($remaining > 0) {
                throw new \RuntimeException('Deduction schedule did not converge.');
            }
        }

        return $slots;
    }

    /**
     * รอบจ่าย 26–25 ที่วันนี้อยู่
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function payCycle(Carbon $date): array
    {
        $start = $date->day >= 26 ? $date->copy()->day(26) : $date->copy()->subMonthNoOverflow()->day(26);

        return [$start->startOfDay(), $start->copy()->addMonthNoOverflow()->day(25)->endOfDay()];
    }

    private function bookedBetween(Collection $booked, Carbon $from, Carbon $to): float
    {
        return round((float) $booked->filter(fn ($row) => $row['date']->betweenIncluded($from, $to))->sum('amount'), 2);
    }
}
