<?php

namespace App\Services;

use App\Models\ClientUserAssignment;
use App\Models\DutyTime;
use App\Models\GeneralSettingShiftNotification;
use App\Models\UserTimeAttendance;
use App\Support\HolidayCatalog;
use App\Support\HolidayPolicy;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class UserAssignmentAttendanceTrackingService
{
    /**
     * @return array{late: Collection<int, object>, absent: Collection<int, object>, date: string, holiday_name: string|null}
     */
    public function buildReport(int $parentId, string $dateYmd): array
    {
        $date = Carbon::parse($dateYmd, 'Asia/Bangkok')->toDateString();
        $dayName = Carbon::parse($date, 'Asia/Bangkok')->locale('en')->dayName;

        if (Carbon::parse($date, 'Asia/Bangkok')->startOfDay()->gt(Carbon::now('Asia/Bangkok')->startOfDay())) {
            return [
                'late' => collect(),
                'absent' => collect(),
                'date' => $date,
            ];
        }

        $compareTime = $this->getCompareTimeForDate($date);
        $compareHi = GeneralSettingShiftNotification::normalizeTime($compareTime->format('H:i'));

        $assignments = ClientUserAssignment::query()
            ->where('parent_id', $parentId)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->with(['assigneeUser', 'clientUser', 'clientLocation', 'dutys'])
            ->orderBy('user_id')
            ->orderBy('id')
            ->get();

        $lateList = collect();
        $absentList = collect();

        foreach ($assignments as $asg) {
            // TOR SYS-05b: วันหยุด — ออฟฟิศหยุดอัตโนมัติ/หน้างานปิด = ไม่นับสาย-ขาดวันนี้
            if (HolidayPolicy::isNonWorkingDay($asg->assigneeUser, $date, $asg->clientLocation, $parentId)) {
                continue;
            }

            $dutyTimeId = (int) $asg->duty_time;
            [$dutyStart] = $this->resolveDutyTimesForDate($dutyTimeId, $dayName);
            $timeStartHi = substr($dutyStart, 0, 5);

            $notify = GeneralSettingShiftNotification::getNotifyTimesForDutyTime(
                $dutyTimeId > 0 ? $dutyTimeId : 0,
                $parentId,
                $timeStartHi
            );
            $lateN = GeneralSettingShiftNotification::normalizeTime($notify['late_notify'] ?? '');
            $absentN = GeneralSettingShiftNotification::normalizeTime($notify['absent_notify'] ?? '');

            if ($lateN === '' || $absentN === '') {
                continue;
            }

            $uta = UserTimeAttendance::query()
                ->where('parent_id', $parentId)
                ->where('user_id', $asg->user_id)
                ->whereDate('attendance_date', $date)
                ->where('client_id', $asg->client_id)
                ->where('location', $asg->location)
                ->first();

            $checkedIn = $uta !== null && $this->isCheckedIn($uta);

            $base = (object) [
                'user_name' => $asg->assigneeUser?->name ?? '-',
                'user_phone' => $asg->assigneeUser?->phone_number ?? '',
                'client_name' => $asg->clientUser?->name ?? '-',
                'location_label' => $asg->clientLocation
                    ? ($asg->clientLocation->site_name ?: $asg->clientLocation->location)
                    : '-',
                'duty_title' => $asg->dutys?->title ?? '-',
                'time_start' => $timeStartHi,
                'late_notify' => $lateN,
                'absent_notify' => $absentN,
            ];

            if ($checkedIn) {
                if (!$uta->check_in_at) {
                    continue;
                }
                $checkHi = GeneralSettingShiftNotification::normalizeTime(
                    $uta->check_in_at->copy()->timezone('Asia/Bangkok')->format('H:i')
                );
                if ($checkHi >= $lateN) {
                    $row = clone $base;
                    $row->check_in_at = $uta->check_in_at;
                    $row->remark = __('Checked in at') . ' ' . $checkHi;
                    $lateList->push($row);
                }
            } else {
                if ($compareHi >= $absentN) {
                    $row = clone $base;
                    $row->check_in_at = null;
                    $row->remark = __('After absent notify, no check-in');
                    $absentList->push($row);
                } elseif ($compareHi >= $lateN) {
                    $row = clone $base;
                    $row->check_in_at = null;
                    $row->remark = __('Not checked in (late window)');
                    $lateList->push($row);
                }
            }
        }

        return [
            'late' => $lateList,
            'absent' => $absentList,
            'holiday_name' => HolidayCatalog::name($date, $parentId),
            'date' => $date,
        ];
    }

    private function getCompareTimeForDate(string $dateYmd): Carbon
    {
        $todayStr = Carbon::now('Asia/Bangkok')->toDateString();
        $parsed = Carbon::parse($dateYmd, 'Asia/Bangkok')->toDateString();
        if ($parsed === $todayStr) {
            return Carbon::now('Asia/Bangkok');
        }
        if (Carbon::parse($parsed, 'Asia/Bangkok')->lt(Carbon::now('Asia/Bangkok')->startOfDay())) {
            return Carbon::parse($parsed . ' 23:59:59', 'Asia/Bangkok');
        }

        return Carbon::parse($parsed . ' 00:00:00', 'Asia/Bangkok');
    }

    private function isCheckedIn(UserTimeAttendance $row): bool
    {
        return $row->check_in_photo !== null
            || $row->check_in_latitude !== null
            || $row->check_in_longitude !== null;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveDutyTimesForDate(int $dutyTimeId, string $dayName): array
    {
        if ($dutyTimeId <= 0) {
            return ['08:30:00', '17:30:00'];
        }

        $duty = DutyTime::with('workingTime')->find($dutyTimeId);
        if (!$duty || $duty->workingTime->isEmpty()) {
            return ['08:30:00', '17:30:00'];
        }

        $wt = $duty->workingTime->firstWhere('day', $dayName) ?? $duty->workingTime->first();
        if (!$wt) {
            return ['08:30:00', '17:30:00'];
        }

        $from = $this->normalizeTimeString($wt->from_time ?? '08:30');
        $to = $this->normalizeTimeString($wt->to_time ?? '17:30');

        return [$from, $to];
    }

    private function normalizeTimeString(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '08:30:00';
        }
        if (preg_match('/^\d{2}:\d{2}$/', $value)) {
            return $value . ':00';
        }

        return strlen($value) >= 8 ? substr($value, 0, 8) : $value . ':00';
    }
}
