<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * กฎเช็คเอาท์เดียวกันกับ Guard attendance: เวลาจริง / เวลาสิ้นสุดกะ / กะข้ามคืน
 * ช้ากว่าจุดสิ้นสุดกะเกิน 1 ชม. → บันทึกเป็นเวลาเลิกกะ (ไม่ใช้เวลาจริง)
 */
final class ShiftCheckoutMomentResolver
{
    /** ช่วงหลังเลิกกะที่ยังให้ใช้เวลาจริงได้ — เลยกว่านี้ให้ใช้จุดสิ้นสุดกะ */
    private const GRACE_HOURS_AFTER_SHIFT_END = 1;

    public function resolve(
        Carbon $attendanceDayStart,
        string $fromHis,
        string $toHis,
        Carbon $now,
        string $tz = 'Asia/Bangkok'
    ): Carbon {
        $attendanceDay = $attendanceDayStart->copy()->timezone($tz)->startOfDay();
        $todayStart = $now->copy()->timezone($tz)->startOfDay();
        $fromHis = $this->normalizeTimeToHis($fromHis);
        $toHis = $this->normalizeTimeToHis($toHis);

        $shiftEndAt = $this->resolveShiftEndAt($attendanceDay, $fromHis, $toHis, $tz);
        if ($shiftEndAt === null) {
            return $now->copy()->timezone($tz);
        }

        $graceEndAt = $shiftEndAt->copy()->addHours(self::GRACE_HOURS_AFTER_SHIFT_END);
        if ($now->gt($graceEndAt)) {
            return $shiftEndAt->copy()->timezone($tz);
        }

        $isOvernight = $this->isOvernightShift($fromHis, $toHis);

        if ($attendanceDay->equalTo($todayStart)) {
            return $now->copy()->timezone($tz);
        }

        if ($isOvernight) {
            $nextDayAfterAttendance = $attendanceDay->copy()->addDay();
            if ($todayStart->equalTo($nextDayAfterAttendance) && $now->lte($shiftEndAt)) {
                return $now->copy()->timezone($tz);
            }
        }

        return $shiftEndAt->copy()->timezone($tz);
    }

    private function resolveShiftEndAt(Carbon $attendanceDay, string $fromHis, string $toHis, string $tz): ?Carbon
    {
        try {
            if ($this->isOvernightShift($fromHis, $toHis)) {
                $endDateStr = $attendanceDay->copy()->addDay()->toDateString();

                return Carbon::parse($endDateStr . ' ' . $toHis, $tz);
            }

            return Carbon::parse($attendanceDay->toDateString() . ' ' . $toHis, $tz);
        } catch (\Throwable) {
            return null;
        }
    }

    private function isOvernightShift(string $fromHis, string $toHis): bool
    {
        if ($fromHis === '00:00:00' && $toHis === '00:00:00') {
            return false;
        }

        $base = '2000-01-01';
        try {
            $from = Carbon::parse($base . ' ' . $fromHis);
            $to = Carbon::parse($base . ' ' . $toHis);
        } catch (\Throwable) {
            return false;
        }

        return $to->lt($from);
    }

    private function normalizeTimeToHis(string $t): string
    {
        $t = trim($t);
        if ($t === '') {
            return '00:00:00';
        }
        try {
            return Carbon::parse($t)->format('H:i:s');
        } catch (\Throwable) {
            return '00:00:00';
        }
    }
}
