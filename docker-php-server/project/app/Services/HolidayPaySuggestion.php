<?php

namespace App\Services;

use App\Models\GeneralSetting;
use App\Models\PayRoll;
use App\Models\User;
use App\Support\HolidayPayRules;
use App\Support\HolidayWorkCounter;

/**
 * TOR SYS-05.7: ค่าแนะนำ "ค่าจ้างเมื่อทำงานในวันหยุด" สำหรับสลิปเงินเดือน
 *
 * กติกาการจ่าย (owner decision 2026-12-29):
 *  - ใช้ตัวคูณตามกฎหมายเป็นค่าเริ่มต้น (general_settings.holiday_pay_rules, default 2)
 *  - วันหยุดที่ทำงานอยู่ "ในจำนวนวันที่จ่ายแล้ว" ของงวดนี้อยู่แล้ว:
 *      ยาม   → PayRoll::SalaryData() คิดค่าจ้างจาก attendance ทุกแถวในช่วงงวด
 *              (PayPerDay × วันที่ลงเวลา) ไม่ได้ตัดวันหยุดออก
 *      พนักงาน → UserPayrollService::salaryBreakdownForUserPayroll() คิดจากนาทีลงเวลา
 *              ทุกแถวในช่วงงวดเช่นกัน
 *    ดังนั้นเงินฐานของวันหยุดถูกจ่ายไปแล้ว 1 เท่า → ส่วนเพิ่มตามกฎหมายคือ
 *    (daily_multiplier − 1) เท่าของค่าจ้างรายวัน เช่น default 2 → จ่ายเพิ่มอีก 1 เท่า
 *  - ค่าจ้างรายวันใช้ตัวเดียวกับที่สลิปใช้อยู่:
 *      ยาม   = SalaryData()['PayPerDay'] (guard.pay_per_hour หรือ rate_hourly × 8 หรือ hr_rates.daily_default)
 *      พนักงาน = SalaryData()['PayPerHour'] × GuardPayrollBracketEarningsService::MAX_REGULAR_HOURS_PER_DAY (8 ชม.)
 *  - เป็นเพียง "ค่าแนะนำ": เขียนลง slip_holiday_pay เฉพาะเมื่อช่องยังว่าง/0 เท่านั้น
 *    ค่าที่ผู้ใช้บันทึกเอง (ไม่ใช่ 0) จะไม่ถูกทับ และแก้ได้ตลอดเหมือนเดิม
 */
final class HolidayPaySuggestion
{
    public function __construct(
        private HolidayWorkCounter $counter
    ) {
    }

    /**
     * @return array{days: int, dates: list<string>, names: array<string, string>, daily_wage: float, factor: float, amount: float}|null
     */
    public function suggest(PayRoll $payroll): ?array
    {
        $kind = ($payroll->payroll_kind ?? 'guard') === 'user' ? 'user' : 'guard';
        $parentId = (int) $payroll->parent_id;
        $from = trim((string) $payroll->start_date);
        $to = trim((string) $payroll->end_date);
        if ($parentId <= 0 || $from === '' || $to === '') {
            return null;
        }

        $user = User::query()
            ->whereKey((int) $payroll->guard_id)
            ->where('parent_id', $parentId)
            ->first();
        if ($user === null) {
            return null;
        }

        $count = $this->counter->count($user, $from, $to, $parentId);
        if ($count['days'] <= 0) {
            return null;
        }

        $dailyWage = $this->dailyWage($payroll, $kind);
        if ($dailyWage <= 0) {
            return null;
        }

        // วันหยุดถูกจ่ายฐานไปแล้วในงวด → จ่าย "ส่วนเพิ่ม" (multiplier − 1)
        $factor = max(0.0, (float) HolidayPayRules::get($parentId)['daily_multiplier'] - 1.0);
        if ($factor <= 0) {
            return null;
        }

        $amount = round($count['days'] * $dailyWage * $factor, 2);
        if ($amount <= 0) {
            return null;
        }

        return [
            'days' => $count['days'],
            'dates' => $count['dates'],
            'names' => $count['names'],
            'daily_wage' => $dailyWage,
            'factor' => $factor,
            'amount' => $amount,
        ];
    }

    /**
     * เติมค่าแนะนำลงสลิปเฉพาะเมื่อช่องยังว่าง/0 — ไม่ทับค่าที่บันทึกเอง
     *
     * @return array{days: int, dates: list<string>, names: array<string, string>, daily_wage: float, factor: float, amount: float}|null
     */
    public function applyIfEmpty(PayRoll $payroll): ?array
    {
        if ((float) ($payroll->slip_holiday_pay ?? 0) !== 0.0) {
            return null;
        }

        try {
            $suggestion = $this->suggest($payroll);
        } catch (\Throwable $e) {
            return null;
        }

        if ($suggestion === null) {
            return null;
        }

        $payroll->slip_holiday_pay = $suggestion['amount'];
        $payroll->saveQuietly();

        return $suggestion;
    }

    private function dailyWage(PayRoll $payroll, string $kind): float
    {
        $salaryData = [];
        try {
            $salaryData = $payroll->SalaryData();
        } catch (\Throwable $e) {
            $salaryData = [];
        }

        if ($kind === 'user') {
            $perHour = self::parseMoney($salaryData['PayPerHour'] ?? null);
            if ($perHour <= 0) {
                $perHour = (float) (GeneralSetting::getForParent((int) $payroll->parent_id)['rate_hourly'] ?? 0);
            }

            return round($perHour * GuardPayrollBracketEarningsService::MAX_REGULAR_HOURS_PER_DAY, 2);
        }

        $perDay = self::parseMoney($salaryData['PayPerDay'] ?? null);
        if ($perDay <= 0) {
            $rateHourly = (float) (GeneralSetting::getForParent((int) $payroll->parent_id)['rate_hourly'] ?? 0);
            $perDay = $rateHourly * GuardPayrollBracketEarningsService::MAX_REGULAR_HOURS_PER_DAY;
        }

        return round($perDay, 2);
    }

    private static function parseMoney($value): float
    {
        return (float) preg_replace('/[^0-9.]/', '', (string) ($value ?? '0'));
    }
}
