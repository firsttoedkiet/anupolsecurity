<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * วันที่ชำระเงินตามงวดครึ่งเดือน: จบงวดไม่เกินวันที่ 15 → จ่ายวันที่ 16 เดือนเดียวกับวันสิ้นงวด;
 * จบงวดตั้งแต่วันที่ 16 ขึ้นไป → จ่ายวันที่ 1 ของเดือนถัดไป
 */
final class GuardPayrollPaymentDateService
{
    public function resolvePaymentDateForPeriod(Carbon|string|\DateTimeInterface $endDate): string
    {
        $end = Carbon::parse($endDate);
        if ($end->day <= 15) {
            return $end->copy()->day(16)->format('Y-m-d');
        }

        return $end->copy()->addMonthNoOverflow()->startOfMonth()->format('Y-m-d');
    }
}
