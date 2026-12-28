<?php

namespace App\Services;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * ค่าจ้างยามตามช่วงชั่วโมงต่อกะ (1 attendance ที่ checkout แล้ว = 1 กะ):
 * 1–8 ชม. คิดจากจ่ายต่อวัน / 8 × ชม.ปกติจริงของกะนั้น,
 * ชม.ที่ 9–12 (สูงสุด 4 ชม.) คิดจากค่าโอทีต่อวัน / 4 × ชม.โอทีจริงของกะนั้น
 * (ควบกะ 2 กะในวันเดียว = คิด 8+4 แยกกะ ไม่รวมชั่วโมงข้ามกะ)
 *
 * ประกันสังคม (พนักงาน): เงินเดือนรายวัน × min(วันทำงานจริง, เพดานวันของงวด) × 5%
 * - งวดครึ่งเดือน (1-15 หรือ 16-สิ้นเดือน): เพดาน 13 วัน
 * - งวด 26-25 และงวดเต็มเดือน: เพดาน 26 วัน
 *
 * กรณีตั้งค่า pay_per_day + ot_pay_per_day และระบุช่วงงวด: คิดค่าจ้าง+โอทีเต็มอัตราต่อวัน × จำนวนวันที่เช็คอิน/เช็คเอาท์จริง (distinct date จาก attendance)
 * (ภาษีหัก ณ ที่จ่ายคำนวณแยกใน GuardPayrollWithholdingTaxService)
 */
final class GuardPayrollBracketEarningsService
{
    public function __construct(
        private GuardAttendanceCheckoutTimeService $guardAttendanceCheckoutTimeService,
    ) {
    }

    public const LUNCH_MINUTES_PER_DAY = 60;

    public const MAX_REGULAR_HOURS_PER_DAY = 8.0;

    public const MAX_OT_HOURS_PER_DAY = 4.0;

    /** จำนวนวันต่อครึ่งเดือนที่ใช้คูณฐานหัก ประกัน/ภาษี (ตามสเปก 13 วันต่อช่วง) */
    public const CONTRIBUTION_DAYS_PER_HALF_MONTH = 13;

    public const SOCIAL_SECURITY_EMPLOYEE_RATE_PERCENT = 5.0;

    /**
     * @param  Collection<int, Attendance>  $rows
     * @return array{
     *     gross_salary: float,
     *     ot_pay: float,
     *     total_regular_minutes: float,
     *     total_ot_minutes: float,
     *     total_late_fine: float,
     *     pay_per_day: float,
     *     ot_pay_per_day: float,
     *     work_days_count: int,
     *     social_security_employee: float,
     *     withholding_tax: float
     * }
     */
    public function computeFromAttendanceRows(
        Collection $rows,
        float $payPerDay,
        float $otPayPerDay,
        float $rateOtFallback,
        ?string $periodStart = null,
        ?string $periodEnd = null,
        ?float $socialRate = null
    ): array {
        if ($this->shouldUsePeriodFlatDailyPay($payPerDay, $otPayPerDay, $periodStart, $periodEnd, $rows)) {
            return $this->computePeriodFlatDailyPay($rows, $payPerDay, $otPayPerDay, (string) $periodStart, (string) $periodEnd, $socialRate);
        }

        $buckets = [];
        $periodCalendarDays = [];
        $totalRegularHours = 0.0;
        $totalOtHours = 0.0;
        $totalLateFine = 0.0;
        $shiftCount = 0;

        foreach ($rows as $row) {
            if (! $row instanceof Attendance) {
                continue;
            }

            $shiftCount++;
            $late = (float) ($row->late_fine ?? 0);
            $totalLateFine += $late;

            $netMinutes = max(0, $this->netWorkMinutesForRow($row));
            $h = $netMinutes / 60.0;
            $regH = min(self::MAX_REGULAR_HOURS_PER_DAY, $h);
            $otH = min(self::MAX_OT_HOURS_PER_DAY, max(0.0, $h - self::MAX_REGULAR_HOURS_PER_DAY));
            $totalRegularHours += $regH;
            $totalOtHours += $otH;

            $regularPayShift = ($payPerDay > 0 && self::MAX_REGULAR_HOURS_PER_DAY > 0)
                ? ($payPerDay / self::MAX_REGULAR_HOURS_PER_DAY) * $regH
                : 0.0;

            $otPayShift = 0.0;
            if ($otPayPerDay > 0 && self::MAX_OT_HOURS_PER_DAY > 0) {
                $otPayShift = ($otPayPerDay / self::MAX_OT_HOURS_PER_DAY) * $otH;
            } elseif ($rateOtFallback > 0) {
                $otPayShift = $otH * $rateOtFallback;
            }

            $dateStr = (string) $row->date;
            $periodCalendarDays[$dateStr] = true;
            $c = Carbon::parse($dateStr);
            $key = $c->format('Y-m').'_'.($c->day <= 15 ? '1' : '2');
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['regular' => 0.0, 'ot' => 0.0, 'late' => 0.0, 'calendar_days' => []];
            }
            $buckets[$key]['regular'] += $regularPayShift;
            $buckets[$key]['ot'] += $otPayShift;
            $buckets[$key]['late'] += $late;
            $buckets[$key]['calendar_days'][$dateStr] = true;
        }

        foreach ($buckets as $bucketKey => $bucket) {
            $buckets[$bucketKey]['days'] = count($bucket['calendar_days']);
            unset($buckets[$bucketKey]['calendar_days']);
        }

        $gross = ($payPerDay > 0 && self::MAX_REGULAR_HOURS_PER_DAY > 0)
            ? round(($payPerDay / self::MAX_REGULAR_HOURS_PER_DAY) * $totalRegularHours, 2)
            : 0.0;

        if ($otPayPerDay > 0 && self::MAX_OT_HOURS_PER_DAY > 0) {
            $otPay = round(($otPayPerDay / self::MAX_OT_HOURS_PER_DAY) * $totalOtHours, 2);
        } elseif ($rateOtFallback > 0) {
            $otPay = round($totalOtHours * $rateOtFallback, 2);
        } else {
            $otPay = 0.0;
        }

        $socialSecurity = $this->socialSecurityForPeriod(
            $payPerDay,
            count($periodCalendarDays),
            $periodStart,
            $periodEnd,
            $socialRate
        );
        $withholdingTax = 0.0;

        return [
            'gross_salary' => $gross,
            'ot_pay' => $otPay,
            'total_regular_minutes' => round($totalRegularHours * 60, 2),
            'total_ot_minutes' => round($totalOtHours * 60, 2),
            'total_late_fine' => round($totalLateFine, 2),
            'pay_per_day' => $payPerDay,
            'ot_pay_per_day' => $otPayPerDay,
            'work_days_count' => $shiftCount,
            'social_security_employee' => $socialSecurity,
            'withholding_tax' => $withholdingTax,
        ];
    }

    /**
     * @param  Collection<int, Attendance>  $rows
     */
    private function shouldUsePeriodFlatDailyPay(
        float $payPerDay,
        float $otPayPerDay,
        ?string $periodStart,
        ?string $periodEnd,
        Collection $rows
    ): bool {
        return $payPerDay > 0
            && $otPayPerDay > 0
            && $periodStart !== null
            && $periodEnd !== null
            && ! $rows->isEmpty();
    }

    /**
     * @param  Collection<int, Attendance>  $rows
     * @return array{
     *     gross_salary: float,
     *     ot_pay: float,
     *     total_regular_minutes: float,
     *     total_ot_minutes: float,
     *     total_late_fine: float,
     *     pay_per_day: float,
     *     ot_pay_per_day: float,
     *     work_days_count: int,
     *     social_security_employee: float,
     *     withholding_tax: float
     * }
     */
    private function computePeriodFlatDailyPay(
        Collection $rows,
        float $payPerDay,
        float $otPayPerDay,
        string $periodStart,
        string $periodEnd,
        ?float $socialRate
    ): array {
        $totalLateFine = 0.0;
        $buckets = [];
        $periodCalendarDays = [];

        foreach ($rows as $row) {
            if (! $row instanceof Attendance) {
                continue;
            }

            $totalLateFine += (float) ($row->late_fine ?? 0);

            $dateStr = (string) $row->date;
            $periodCalendarDays[$dateStr] = true;
            $c = Carbon::parse($dateStr);
            $key = $c->format('Y-m').'_'.($c->day <= 15 ? '1' : '2');
            if (! isset($buckets[$key])) {
                $buckets[$key] = ['regular' => 0.0, 'ot' => 0.0, 'late' => 0.0, 'calendar_days' => [], 'shift_count' => 0];
            }
            $buckets[$key]['late'] += (float) ($row->late_fine ?? 0);
            $buckets[$key]['calendar_days'][$dateStr] = true;
            $buckets[$key]['shift_count'] += 1;
        }

        $workDays = 0;
        foreach ($buckets as $bucketKey => $bucket) {
            $daysInBucket = count($bucket['calendar_days']);
            $shiftsInBucket = (int) ($bucket['shift_count'] ?? 0);
            $workDays += $shiftsInBucket;
            $buckets[$bucketKey]['days'] = $daysInBucket;
            $buckets[$bucketKey]['regular'] = $payPerDay * $shiftsInBucket;
            $buckets[$bucketKey]['ot'] = $otPayPerDay * $shiftsInBucket;
            unset($buckets[$bucketKey]['calendar_days']);
            unset($buckets[$bucketKey]['shift_count']);
        }

        $gross = round($workDays * $payPerDay, 2);
        $otPay = round($workDays * $otPayPerDay, 2);

        return [
            'gross_salary' => $gross,
            'ot_pay' => $otPay,
            'total_regular_minutes' => round($workDays * self::MAX_REGULAR_HOURS_PER_DAY * 60, 2),
            'total_ot_minutes' => round($workDays * self::MAX_OT_HOURS_PER_DAY * 60, 2),
            'total_late_fine' => round($totalLateFine, 2),
            'pay_per_day' => $payPerDay,
            'ot_pay_per_day' => $otPayPerDay,
            'work_days_count' => $workDays,
            'social_security_employee' => $this->socialSecurityForPeriod(
                $payPerDay,
                count($periodCalendarDays),
                $periodStart,
                $periodEnd,
                $socialRate
            ),
            'withholding_tax' => 0.0,
        ];
    }

    /**
     * จำนวนวันปฏิทินในช่วงงวด (รวมวันเริ่มและวันสิ้นสุด).
     * ค่าจ้าง/วันทำงานบนสลิปใช้วันเช็คอินจริงแทน — helper นี้เก็ไว้สำหรับอ้างอิงหรือ UI แสดงความยาวงวด
     */
    private function inclusiveCalendarDays(string $periodStart, string $periodEnd): int
    {
        $start = Carbon::parse($periodStart)->startOfDay();
        $end = Carbon::parse($periodEnd)->startOfDay();

        return (int) $start->diffInDays($end) + 1;
    }

    private function socialSecurityForPeriod(
        float $payPerDay,
        int $distinctWorkDays,
        ?string $periodStart,
        ?string $periodEnd,
        ?float $socialRate
    ): float
    {
        if ($payPerDay <= 0 || $distinctWorkDays <= 0) {
            return 0.0;
        }

        $ssRate = ($socialRate ?? self::SOCIAL_SECURITY_EMPLOYEE_RATE_PERCENT) / 100;
        $dayCap = $this->resolveSocialSecurityDayCap($periodStart, $periodEnd);
        $daysForSocialSecurity = min($dayCap, max(0, $distinctWorkDays));

        return round($payPerDay * $daysForSocialSecurity * $ssRate, 2);
    }

    private function resolveSocialSecurityDayCap(?string $periodStart, ?string $periodEnd): int
    {
        if ($periodStart === null || $periodEnd === null || $periodStart === '' || $periodEnd === '') {
            return self::CONTRIBUTION_DAYS_PER_HALF_MONTH * 2;
        }

        $start = Carbon::parse($periodStart)->startOfDay();
        $end = Carbon::parse($periodEnd)->startOfDay();

        $isFirstHalf = $start->day === 1 && $end->day === 15;
        $isSecondHalf = $start->day === 16 && $end->isSameDay($end->copy()->endOfMonth());
        if ($isFirstHalf || $isSecondHalf) {
            return self::CONTRIBUTION_DAYS_PER_HALF_MONTH;
        }

        $is26To25 = $start->day === 26
            && $end->day === 25
            && $start->copy()->addMonth()->format('Y-m') === $end->format('Y-m');
        if ($is26To25) {
            return self::CONTRIBUTION_DAYS_PER_HALF_MONTH * 2;
        }

        $inclusiveDays = (int) $start->diffInDays($end) + 1;
        if ($inclusiveDays <= 16) {
            return self::CONTRIBUTION_DAYS_PER_HALF_MONTH;
        }

        return self::CONTRIBUTION_DAYS_PER_HALF_MONTH * 2;
    }

    private function netWorkMinutesForRow(Attendance $row): int
    {
        $startTime = $this->guardAttendanceCheckoutTimeService->resolveEffectiveStartTimeForPayroll($row)
            ?? (string) $row->start_time;
        $raw = $this->shiftLengthMinutes((string) $row->date, $startTime, (string) $row->end_time);

        return max(0, $raw - self::LUNCH_MINUTES_PER_DAY);
    }

    private function shiftLengthMinutes(string $date, string $startTime, string $endTime): int
    {
        $start = Carbon::parse($date.' '.trim($startTime));
        $end = Carbon::parse($date.' '.trim($endTime));
        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->copy()->addDay();
        }

        return (int) $start->diffInMinutes($end);
    }
}
