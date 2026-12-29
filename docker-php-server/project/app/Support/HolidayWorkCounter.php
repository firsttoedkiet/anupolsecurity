<?php

namespace App\Support;

use App\Models\Attendance;
use App\Models\ClientUserAssignment;
use App\Models\Leave;
use App\Models\User;
use App\Models\UserTimeAttendance;

/**
 * TOR SYS-05.7: นับ "วันหยุดที่พนักงานทำงานจริง" ในช่วงงวดเงินเดือน
 *
 * แหล่งข้อมูลและกติกา (mirror  attendance tracking / HolidayPolicy):
 *  - วันนั้นต้องเป็นวันหยุดของ tenant ตาม HolidayCatalog (general_settings.holidays)
 *  - นับเมื่อพนักงานมีหลักฐานทำงานในวันนั้น:
 *      (ก) มีแถวลงเวลา/ลงเวลางาน (attendances.end_time สำหรับยาม หรือ
 *          user_time_attendances.time_end สำหรับพนักงาน) = ทำงานจริง
 *      (ข) มี assignment ครอบวันนั้น และ HolidayPolicy::isNonWorkingDay = false
 *          (ตำแหน่งอยู่ใน holiday_work_positions หรือหน้างาน "เปิดทำการวันหยุด")
 *    ถ้า assignment ครอบวันแต่เป็นวันหยุดที่ปิดทำการ/ตำแหน่งหยุด → ไม่นับ
 *  - ไม่นับวันที่มีใบลาหยุดเต็มวันซึ่งอนุมัติแล้ว (status Approved/Approve,
 *    leave_unit ไม่ใช่ hour) — ข้อมูลลาอยู่ในตาราง leaves จุดเดียวกันนี้
 *  - ใบลาเป็นชั่วโมง (leave_unit = hour) ไม่ตัดทั้งวัน จึงยังนับถ้ามีหลักฐานทำงาน
 *
 * หมายเหตุ: กติกานี้ใช้ "การมีอยู่ของ assignment" เป็นตัวแทนวันทำงานตามตาราง
 * (เหมือน UserAssignmentAttendanceTrackingService) ไม่ได้ตรวจเวลาเข้า-ออกของกะนั้น
 * — ถ้ามีแถวลงเวลาจริง ระบบจะใช้หลักฐานลงเวลาเป็นตัวตัดสินก่อนเสมอ
 */
class HolidayWorkCounter
{
    /**
     * @return array{days: int, dates: list<string>, names: array<string, string>}
     */
    public function count(User $user, string $fromDate, string $toDate, ?int $parentId = null): array
    {
        $empty = ['days' => 0, 'dates' => [], 'names' => []];
        $parentId = $parentId ?? (int) ($user->parent_id ?? 0);
        $userId = (int) $user->id;

        $from = self::toYmd($fromDate);
        $to = self::toYmd($toDate);
        if ($from === null || $to === null || $from > $to) {
            return $empty;
        }

        $holidayRows = array_values(array_filter(
            HolidayCatalog::rows($parentId),
            fn (array $row) => $row['date'] >= $from && $row['date'] <= $to
        ));
        if ($holidayRows === []) {
            return $empty;
        }

        $holidayDates = array_column($holidayRows, 'date');
        $leaveDates = $this->approvedFullDayLeaveDates($userId, $parentId, $from, $to);
        $attendedDates = $this->attendanceEvidenceDates($userId, $parentId, $holidayDates);
        $assignments = $this->assignmentsInRange($userId, $parentId, $from, $to);

        $counted = [];
        $names = [];
        foreach ($holidayRows as $row) {
            $date = $row['date'];

            if (isset($leaveDates[$date])) {
                continue;
            }

            if (isset($attendedDates[$date])) {
                $counted[] = $date;
                $names[$date] = $row['name'];
                continue;
            }

            $assignment = $this->assignmentCovering($assignments, $date);
            if ($assignment === null) {
                continue;
            }

            if (HolidayPolicy::isNonWorkingDay($user, $date, $assignment->clientLocation, $parentId)) {
                continue;
            }

            $counted[] = $date;
            $names[$date] = $row['name'];
        }

        return [
            'days' => count($counted),
            'dates' => $counted,
            'names' => $names,
        ];
    }

    /**
     * วันที่ในตาราง leaves ที่อนุมัติแล้วและเป็นวันลาเต็มวัน (ไม่ใช่ลาเป็นชั่วโมง)
     *
     * @return array<string, true>
     */
    private function approvedFullDayLeaveDates(int $userId, int $parentId, string $from, string $to): array
    {
        $out = [];

        try {
            $leaves = Leave::query()
                ->where('parent_id', $parentId)
                ->where('guard_id', $userId)
                ->whereIn('status', ['Approved', 'Approve'])
                ->where(function ($q) {
                    $q->whereNull('leave_unit')->orWhere('leave_unit', '!=', 'hour');
                })
                ->whereDate('start_date', '<=', $to)
                ->whereDate('end_date', '>=', $from)
                ->get(['start_date', 'end_date']);

            foreach ($leaves as $leave) {
                $start = self::toYmd((string) ($leave->start_date ?? ''));
                $end = self::toYmd((string) ($leave->end_date ?? ''));
                if ($start === null || $end === null || $start > $end) {
                    continue;
                }
                $cursor = max($start, $from);
                $last = min($end, $to);
                while ($cursor <= $last) {
                    $out[$cursor] = true;
                    $cursor = date('Y-m-d', strtotime($cursor . ' +1 day'));
                }
            }
        } catch (\Throwable $e) {
            // ไม่มีข้อมูลลา/ตารางยังไม่พร้อม = ไม่ตัดวัน (ตัวนับต้องไม่ทำให้หน้าจอพัง)
        }

        return $out;
    }

    /**
     * หลักฐานการทำงานจากตารางลงเวลาทั้งสองระบบ (ยาม = attendances, พนักงาน = user_time_attendances)
     *
     * @param list<string> $holidayDates
     * @return array<string, true>
     */
    private function attendanceEvidenceDates(int $userId, int $parentId, array $holidayDates): array
    {
        $out = [];

        try {
            $guardDates = Attendance::query()
                ->where('parent_id', $parentId)
                ->where('guard_id', $userId)
                ->whereIn('date', $holidayDates)
                ->whereNotNull('end_time')
                ->pluck('date');
            foreach ($guardDates as $date) {
                $ymd = self::toYmd((string) $date);
                if ($ymd !== null) {
                    $out[$ymd] = true;
                }
            }

            $staffDates = UserTimeAttendance::query()
                ->where('parent_id', $parentId)
                ->where('user_id', $userId)
                ->whereIn('attendance_date', $holidayDates)
                ->whereNotNull('time_end')
                ->pluck('attendance_date');
            foreach ($staffDates as $date) {
                $ymd = self::toYmd((string) $date);
                if ($ymd !== null) {
                    $out[$ymd] = true;
                }
            }
        } catch (\Throwable $e) {
            // ตารางลงเวลายังไม่พร้อม = ไม่ใช้หลักฐานส่วนนี้
        }

        return $out;
    }

    /**
     * @return \Illuminate\Support\Collection<int, ClientUserAssignment>
     */
    private function assignmentsInRange(int $userId, int $parentId, string $from, string $to): \Illuminate\Support\Collection
    {
        try {
            return ClientUserAssignment::query()
                ->where('parent_id', $parentId)
                ->where('user_id', $userId)
                ->whereDate('start_date', '<=', $to)
                ->whereDate('end_date', '>=', $from)
                ->with('clientLocation')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * @param \Illuminate\Support\Collection<int, ClientUserAssignment> $assignments
     */
    private function assignmentCovering(\Illuminate\Support\Collection $assignments, string $date): ?ClientUserAssignment
    {
        foreach ($assignments as $assignment) {
            $start = $assignment->start_date ? $assignment->start_date->toDateString() : null;
            $end = $assignment->end_date ? $assignment->end_date->toDateString() : null;
            if ($start !== null && $end !== null && $start <= $date && $end >= $date) {
                return $assignment;
            }
        }

        return null;
    }

    private static function toYmd(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1) {
            $ymd = substr($value, 0, 10);
            [$y, $m, $d] = array_map('intval', explode('-', $ymd));

            return checkdate($m, $d, $y) ? $ymd : null;
        }

        $ts = strtotime($value);

        return $ts === false ? null : date('Y-m-d', $ts);
    }
}
