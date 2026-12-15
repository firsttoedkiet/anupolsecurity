<?php

namespace App\Services;

use App\Models\ClientUserAssignment;
use App\Models\DutyWorkingTime;
use App\Models\UserTimeAttendance;
use Carbon\Carbon;

class UserTimeAttendanceCheckoutTimeService
{
    private const TZ = 'Asia/Bangkok';

    public function __construct(
        private ShiftCheckoutMomentResolver $shiftCheckoutMomentResolver
    ) {
    }

    public function resolveCheckOutAt(UserTimeAttendance $row, int $parentId): Carbon
    {
        $tz = self::TZ;
        $now = Carbon::now($tz);
        $checkInAt = $row->check_in_at?->copy()->timezone($tz);
        if (!$checkInAt) {
            return $now;
        }

        $attendanceDay = Carbon::parse($row->attendance_date)->timezone($tz)->startOfDay();
        $dutyWorking = $this->findDutyWorkingForRow($row, $parentId);

        if (!$dutyWorking || $dutyWorking->to_time === null || $dutyWorking->to_time === '') {
            return $now;
        }

        $fromHis = $this->normalizeTimeToHis((string) ($dutyWorking->from_time ?? ''));
        $toHis = $this->normalizeTimeToHis((string) $dutyWorking->to_time);

        return $this->shiftCheckoutMomentResolver->resolve(
            $attendanceDay,
            $fromHis,
            $toHis,
            $now,
            $tz
        );
    }

    private function findDutyWorkingForRow(UserTimeAttendance $row, int $parentId): ?DutyWorkingTime
    {
        $dateStr = $row->attendance_date instanceof \Carbon\CarbonInterface
            ? $row->attendance_date->format('Y-m-d')
            : (string) $row->attendance_date;

        $assignment = ClientUserAssignment::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $row->user_id)
            ->where('client_id', $row->client_id)
            ->where('location', $row->location)
            ->whereDate('start_date', '<=', $dateStr)
            ->whereDate('end_date', '>=', $dateStr)
            ->orderBy('id')
            ->first();

        if (!$assignment || !$assignment->duty_time) {
            return null;
        }

        $dayName = Carbon::parse($dateStr, self::TZ)->locale('en')->dayName;

        return DutyWorkingTime::query()
            ->where('duty_time_id', $assignment->duty_time)
            ->where('parent_id', $parentId)
            ->where('day', $dayName)
            ->first();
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
