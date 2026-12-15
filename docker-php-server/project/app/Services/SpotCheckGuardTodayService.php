<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\DutyWorkingTime;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SpotCheckGuardTodayService
{
    /** ต้องตรงกับค่าใน duty_working_times.day (ภาษาอังกฤษ) — ไม่ใช้ format('l') ตาม locale แอป เพราะ config locale = thai จะได้ชื่อวันไทยแล้วคิวรีไม่ตรง */
    private const TZ = 'Asia/Bangkok';

    /**
     * คำนวณกะที่ใช้แสดง + สิทธิ์ตรวจจุดตามเวลาจริง (รองรับกะข้ามเที่ยงคืนโดยดู duty_working_times ของเมื่อวานและวันนี้)
     *
     * @return array{duty_shift: ?array{from_time: ?string, to_time: ?string, duty_name: ?string}, can_spot_check: bool}
     */
    public function resolveDutyShiftAndSpotCheckEligibility(
        User $user,
        int $dutyTimeId,
        ?Attendance $openAttendanceAtLocation,
        ?string $dutyName
    ): array {
        $now = Carbon::now(self::TZ);

        if ($dutyTimeId <= 0) {
            return [
                'duty_shift' => null,
                'can_spot_check' => true,
            ];
        }

        $yesterdayDay = $this->englishDayName($now->copy()->subDay());
        $todayDay = $this->englishDayName($now);
        $dayNames = array_values(array_unique([$yesterdayDay, $todayDay]));

        /** @var Collection<int, DutyWorkingTime> $candidates */
        $candidates = DutyWorkingTime::query()
            ->where('duty_time_id', $dutyTimeId)
            ->whereIn('day', $dayNames)
            ->where(function ($q) use ($user) {
                $q->where('parent_id', $user->parent_id)->orWhere('parent_id', 0);
            })
            ->get();

        $activeRow = $this->firstRowContainingInstant($candidates, $now, $openAttendanceAtLocation);

        $todayRow = $candidates->firstWhere('day', $todayDay);
        $displayRow = $activeRow ?? $todayRow ?? $candidates->first();

        $dutyShift = $this->mapRowToShiftPayload($displayRow, $dutyName);
        $canSpotCheck = $this->computeCanSpotCheck($openAttendanceAtLocation, $candidates, $activeRow);

        return [
            'duty_shift' => $dutyShift,
            'can_spot_check' => $canSpotCheck,
        ];
    }

    /**
     * @param  Collection<int, DutyWorkingTime>  $candidates
     */
    private function computeCanSpotCheck(
        ?Attendance $openAttendanceAtLocation,
        Collection $candidates,
        ?DutyWorkingTime $activeRow
    ): bool {
        if ($openAttendanceAtLocation !== null) {
            return true;
        }

        if ($candidates->isEmpty()) {
            return true;
        }

        $hasAnyFrom = $candidates->contains(function (DutyWorkingTime $r) {
            return $r->from_time !== null && $r->from_time !== '';
        });

        if (! $hasAnyFrom) {
            return true;
        }

        return $activeRow !== null;
    }

    /**
     * ช่วงเวลาทำงานของ duty_time นี้ครอบคลุม $instant หรือไม่ (ใช้เลือก scheduling เมื่อมีหลายกะที่ไซต์เดียวกัน)
     */
    public function instantFallsInDutyTimeWindow(
        User $user,
        int $dutyTimeId,
        Carbon $instant,
        ?Attendance $openAttendance = null
    ): bool {
        if ($dutyTimeId <= 0) {
            return true;
        }

        $instant = $instant->copy()->timezone(self::TZ);

        $yesterdayDay = $this->englishDayName($instant->copy()->subDay());
        $todayDay = $this->englishDayName($instant);
        $dayNames = array_values(array_unique([$yesterdayDay, $todayDay]));

        $candidates = DutyWorkingTime::query()
            ->where('duty_time_id', $dutyTimeId)
            ->whereIn('day', $dayNames)
            ->where(function ($q) use ($user) {
                $q->where('parent_id', $user->parent_id)->orWhere('parent_id', 0);
            })
            ->get();

        if ($candidates->isEmpty()) {
            return false;
        }

        return $this->firstRowContainingInstant($candidates, $instant, $openAttendance) !== null;
    }

    /**
     * @param  Collection<int, DutyWorkingTime>  $candidates
     */
    private function firstRowContainingInstant(
        Collection $candidates,
        Carbon $instant,
        ?Attendance $openAttendance
    ): ?DutyWorkingTime {
        $instant = $instant->copy()->timezone(self::TZ);

        $matching = $candidates->filter(function (DutyWorkingTime $r) use ($instant) {
            return $this->isNowWithinDutyWindow($r->from_time, $r->to_time, $instant);
        });

        if ($matching->isEmpty()) {
            return null;
        }

        if ($matching->count() === 1) {
            return $matching->first();
        }

        if ($openAttendance && $openAttendance->date) {
            $attDay = $this->englishDayName(Carbon::parse($openAttendance->date, self::TZ)->startOfDay());
            $pref = $matching->firstWhere('day', $attDay);
            if ($pref) {
                return $pref;
            }
        }

        return $matching->first();
    }

    private function englishDayName(Carbon $at): string
    {
        return $at->copy()->timezone(self::TZ)->locale('en')->dayName;
    }

    private function isNowWithinDutyWindow($fromTime, $toTime, Carbon $now): bool
    {
        if ($fromTime === null || $fromTime === '') {
            return false;
        }

        $now = $now->copy()->timezone(self::TZ);

        $fromMin = $this->timeToMinutesFromMidnight($fromTime);
        $cur = $now->hour * 60 + $now->minute;

        if ($toTime === null || $toTime === '') {
            return $cur >= $fromMin;
        }

        $toMin = $this->timeToMinutesFromMidnight($toTime);

        if ($fromMin <= $toMin) {
            return $cur >= $fromMin && $cur < $toMin;
        }

        return $cur >= $fromMin || $cur < $toMin;
    }

    /**
     * @param  string|\DateTimeInterface|null  $time
     */
    private function timeToMinutesFromMidnight($time): int
    {
        $c = Carbon::parse($time);

        return $c->hour * 60 + $c->minute;
    }

    private function mapRowToShiftPayload(?DutyWorkingTime $row, ?string $dutyName): ?array
    {
        if (! $row) {
            return null;
        }

        return [
            'from_time' => $row->from_time ? Carbon::parse($row->from_time)->format('H:i') : null,
            'to_time' => $row->to_time ? Carbon::parse($row->to_time)->format('H:i') : null,
            'duty_name' => $dutyName,
        ];
    }
}
