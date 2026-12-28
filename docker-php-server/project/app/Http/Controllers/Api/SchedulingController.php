<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GuardAttendanceOpenService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SchedulingController extends Controller
{
    /**
     * ดึงตารางงานของ guard ตามเวลาที่ยิง API
     * คืน 1 รายการ: กะที่อยู่ในช่วง from_time–to_time หรืออยู่ในช่วงก่อนเริ่มกะไม่เกิน
     * guard_check_in_early_minutes (ค่าเริ่มต้น 60 นาที = 1 ชม.) เพื่อให้ลงเวลาเข้างานบนแอปได้ก่อนเวลาเข้างาน
     * ถ้าไม่มีกะเลย → schedules เป็น []
     *
     * Query: ?time=12:00 (optional) ไม่ส่งใช้เวลาปัจจุบัน
     *
     * carryover_snapshot=1 + reference_date=Y-m-d — คืนกะที่ครอบคลุมวันนั้นตามตารางมอบหมาย (ไม่กรองช่วงเวลาปัจจุบัน)
     * ใช้เมื่อมี attendance ค้างจากวันก่อนและต้องการชื่อไซต์/พิกัดจากวันที่เช็คอินจริง
     *
     * Response (ยกเว้น carryover_snapshot): tomorrow_date (Y-m-d), tomorrow_schedules — กะทั้งหมดของวันถัดไป (ไม่กรองตามเวลาปัจจุบัน)
     */
    public function getGuardSchedules(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'security guard') {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied. Only security guards can access this endpoint.'
            ], 403);
        }

        $carryoverSnapshot = filter_var($request->query('carryover_snapshot', false), FILTER_VALIDATE_BOOLEAN);

        $calendarDayStr = Carbon::now('Asia/Bangkok')->toDateString();
        if ($carryoverSnapshot) {
            $referenceDateInput = $request->query('reference_date');
            if ($referenceDateInput === null || $referenceDateInput === '') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'reference_date is required when carryover_snapshot is set.',
                ], 422);
            }
            try {
                $calendarDayStr = Carbon::parse($referenceDateInput, config('app.timezone'))->toDateString();
            } catch (\Exception $e) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid reference_date format. Use Y-m-d.',
                ], 422);
            }
        }

        $tz = config('app.timezone');
        $dayName = Carbon::parse($calendarDayStr)->timezone($tz)->format('l');

        $timeInput = $request->input('time');
        if ($timeInput !== null && $timeInput !== '') {
            try {
                $checkTime = Carbon::parse($timeInput);
                $currentTime = $checkTime->format('H:i');
            } catch (\Exception $e) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid time format. Use HH:mm or H:mm (e.g. 12:00 or 16:30).'
                ], 422);
            }
        } else {
            $currentTime = Carbon::now('Asia/Bangkok')->format('H:i');
        }

        $rows = $this->guardScheduleRowsForCalendarDay($user, $calendarDayStr);
        $guardCheckInEarlyMinutes = max(0, (int) config('attendance.guard_check_in_early_minutes', 60));

        if ($carryoverSnapshot && $rows->isNotEmpty()) {
            /** คืนทุกแถวในวัน — แอปใช้เวลาเช็คอินคัดกะที่ถูก (หลายกะ/มอบหมายตามลำดับ start_date,id) */
            $schedules = $this->mapScheduleRowsToApiPayload($rows);
            $noScheduleImageUrl = null;
            if (count($schedules) === 0) {
                $noScheduleImageUrl = asset('upload/image.png');
            }
            $tomorrowPayload = $this->buildTomorrowSchedulesPayload($user);

            return response()->json([
                'status' => 'success',
                'data' => array_merge([
                    'date' => $calendarDayStr,
                    'time' => $currentTime,
                    'total' => count($schedules),
                    'schedules' => $schedules,
                    'today_schedules' => $schedules,
                    'no_schedule_image_url' => $noScheduleImageUrl,
                    'guard_check_in_early_minutes' => $guardCheckInEarlyMinutes,
                    'holiday_name' => $this->holidayNameFor($user, $calendarDayStr),
                    'is_non_working_holiday' => \App\Support\HolidayPolicy::isNonWorkingDayRaw(
                        (string) $user->type,
                        $calendarDayStr,
                        null,
                        (int) ($user->parent_id ?: $user->id)
                    ),
                ], $tomorrowPayload),
            ], 200);
        }

        $normalizedRows = $rows->map(function ($row) use ($currentTime) {
            $from = $this->normalizeTime($row->from_time);
            $to = $this->normalizeTime($row->to_time);
            if ($from === null || $to === null) {
                return ['row' => $row, 'in_range' => false, 'from' => $from, 'to' => $to];
            }
            $inRange = $this->isCurrentTimeInShiftWindow($currentTime, $from, $to);

            return ['row' => $row, 'in_range' => $inRange, 'from' => $from, 'to' => $to];
        });

        $inWindow = $normalizedRows->firstWhere('in_range', true);
        if (!$inWindow && $guardCheckInEarlyMinutes > 0) {
            $inWindow = $normalizedRows->first(function (array $item) use ($calendarDayStr, $currentTime, $guardCheckInEarlyMinutes) {
                if ($item['in_range'] || $item['from'] === null) {
                    return false;
                }

                return $this->isInEarlyCheckInWindow($calendarDayStr, $currentTime, $item['from'], $guardCheckInEarlyMinutes);
            });
        }

        $rowToUse = $inWindow ? $inWindow['row'] : null;

        $schedules = $rowToUse ? $this->mapScheduleRowsToApiPayload(collect([$rowToUse])) : [];

        // ยังเช็คอินอยู่แต่ API ไม่เจอกะ (เช่น เปิดแอปใหม่กลางกะข้ามคืน) — ใช้ตารางงานจาก attendance ที่เปิดอยู่
        if (count($schedules) === 0) {
            $schedules = $this->schedulesForOpenAttendance($user);
        }

        $noScheduleImageUrl = null;
        if (count($schedules) === 0) {
            $noScheduleImageUrl = asset('upload/image.png');
        }

        $tomorrowPayload = $this->buildTomorrowSchedulesPayload($user);
        $todaySchedulesAll = $this->mapScheduleRowsToApiPayload($rows);

        return response()->json([
            'status' => 'success',
            'data' => array_merge([
                'date' => $calendarDayStr,
                'time' => $currentTime,
                'total' => count($schedules),
                'schedules' => $schedules,
                'today_schedules' => $todaySchedulesAll,
                'no_schedule_image_url' => $noScheduleImageUrl,
                'guard_check_in_early_minutes' => $guardCheckInEarlyMinutes,
                'holiday_name' => $this->holidayNameFor($user, $calendarDayStr),
            ], $tomorrowPayload),
        ], 200);
    }

    /**
     * TOR SYS-05b: ชื่อวันหยุดของวันใน tenant ของ user (null เมื่อไม่ใช่วันหยุด)
     */
    private function holidayNameFor(User $user, string $date): ?string
    {
        return \App\Support\HolidayCatalog::name($date, (int) ($user->parent_id ?: $user->id));
    }

    /**
     * มอบหมายงานของรปภ. ที่ครอบคลุมวันที่กำหนด (ตามกะเวลาในวันนั้น — ชื่อวันใน duty_working_times)
     *
     * @return Collection<int, object>
     */
    private function guardScheduleRowsForCalendarDay(User $user, string $calendarDayStr): Collection
    {
        $tz = config('app.timezone');
        $dayName = Carbon::parse($calendarDayStr)->timezone($tz)->format('l');

        return DB::table('schedulings')
            ->select(
                'schedulings.id',
                'schedulings.location',
                'schedulings.start_date',
                'schedulings.end_date',
                'schedulings.notes',
                'user_clients.name as client_name',
                'user_clients.phone_number as client_phone',
                'user_clients.profile as client_profile',
                'client_locations.site_name',
                'client_locations.location as location_name',
                'client_locations.site_instruction',
                'client_locations.radius',
                'client_locations.latitude',
                'client_locations.longitude',
                'duty_times.title as duty_name',
                'duty_times.average_hour_per_day',
                'duty_times.company as duty_company',
                'duty_working_times.from_time',
                'duty_working_times.to_time'
            )
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'schedulings.client')
            ->leftJoin('duty_times', 'duty_times.id', '=', 'schedulings.duty_time')
            ->leftJoin('client_locations', 'schedulings.location', '=', 'client_locations.id')
            ->join('duty_working_times', function ($join) use ($dayName, $user) {
                $join->on('duty_working_times.duty_time_id', '=', 'schedulings.duty_time')
                    ->where('duty_working_times.day', '=', $dayName)
                    ->where('duty_working_times.parent_id', '=', $user->parent_id);
            })
            ->where('schedulings.guard_id', $user->id)
            ->where('schedulings.parent_id', $user->parent_id)
            ->where('schedulings.start_date', '<=', $calendarDayStr)
            ->where('schedulings.end_date', '>=', $calendarDayStr)
            ->orderByDesc('schedulings.start_date')
            ->orderByDesc('schedulings.id')
            ->get();
    }

    /**
     * @return array{tomorrow_date: string, tomorrow_schedules: array<int, array<string, mixed>>}
     */
    private function buildTomorrowSchedulesPayload(User $user): array
    {
        $tz = config('app.timezone');
        $tomorrowStr = Carbon::now($tz)->addDay()->toDateString();
        $rowsTomorrow = $this->guardScheduleRowsForCalendarDay($user, $tomorrowStr);

        return [
            'tomorrow_date' => $tomorrowStr,
            'tomorrow_schedules' => $this->mapScheduleRowsToApiPayload($rowsTomorrow),
        ];
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function mapScheduleRowsToApiPayload(Collection $rows): array
    {
        return $rows->map(function ($row) {
            $locationImageUrl = null;
            if (!empty($row->client_profile)) {
                $path = 'upload/profile/' . $row->client_profile;
                if (Storage::disk('public')->exists($path)) {
                    $locationImageUrl = asset('storage/' . $path);
                }
            }

            return [
                'id' => $row->id,
                'start_date' => $row->start_date,
                'end_date' => $row->end_date,
                'notes' => $row->notes,
                'client_name' => $row->client_name,
                'client_phone' => $row->client_phone,
                'location_image_url' => $locationImageUrl,
                'site_name' => $row->site_name,
                'location_name' => $row->location_name,
                'site_instruction' => $row->site_instruction,
                'latitude' => $row->latitude !== null ? (float) $row->latitude : null,
                'longitude' => $row->longitude !== null ? (float) $row->longitude : null,
                'radius' => $row->radius !== null ? (int) $row->radius : null,
                'duty_name' => $row->duty_name,
                'average_hour_per_day' => $row->average_hour_per_day,
                'duty_company' => $row->duty_company,
                'from_time' => $row->from_time,
                'to_time' => $row->to_time,
            ];
        })->values()->all();
    }

    /**
     * กะจาก attendance ที่ยังไม่ checkout — ให้แอปแสดงกะ/ปุ่มออกงานได้แม้ filter เวลาปัจจุบันไม่ match
     *
     * @return array<int, array<string, mixed>>
     */
    private function schedulesForOpenAttendance(User $user): array
    {
        $open = app(GuardAttendanceOpenService::class)->findLatestOpen($user);
        if (!$open || !$open->date) {
            return [];
        }

        $attDate = Carbon::parse($open->date)->toDateString();
        $rows = $this->guardScheduleRowsForCalendarDay($user, $attDate);
        if ($rows->isEmpty()) {
            return [];
        }

        $matched = $rows->first(function ($row) use ($open) {
            return (int) ($row->location ?? 0) === (int) $open->location;
        }) ?? $rows->first();

        return $this->mapScheduleRowsToApiPayload(collect([$matched]));
    }

    /**
     * อยู่ในช่วงกะหรือไม่ — รองรับกะข้ามคืนและกะ 24 ชม. (from_time เท่ากับ to_time เช่น 07:00–07:00)
     */
    private function isCurrentTimeInShiftWindow(string $currentTime, string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }
        if ($from < $to) {
            return $currentTime >= $from && $currentTime <= $to;
        }

        return $currentTime >= $from || $currentTime <= $to;
    }

    /**
     * Normalize time string to HH:mm for comparison (e.g. "8:00" -> "08:00")
     */
    private function normalizeTime(?string $time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }
        try {
            return Carbon::parse($time)->format('H:i');
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * เวลาปัจจุบันอยู่ในช่วง [from_time − earlyMinutes, from_time) บนวันที่ $today (timezone แอป)
     */
    private function isInEarlyCheckInWindow(string $today, string $currentTimeHi, string $fromHi, int $earlyMinutes): bool
    {
        if ($earlyMinutes <= 0) {
            return false;
        }
        $tz = config('app.timezone');
        try {
            $currentDt = Carbon::parse("{$today} {$currentTimeHi}", $tz);
            $fromDt = Carbon::parse("{$today} {$fromHi}", $tz);
        } catch (\Exception $e) {
            return false;
        }
        $earlyStart = $fromDt->copy()->subMinutes($earlyMinutes);

        return $currentDt->gte($earlyStart) && $currentDt->lt($fromDt);
    }
}
