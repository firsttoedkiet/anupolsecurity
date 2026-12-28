<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\DutyWorkingTime;
use App\Models\GeneralSetting;
use App\Models\GeneralSettingShiftNotification;
use App\Models\PayRoll;
use App\Models\Scheduling;
use Carbon\Carbon;

/**
 * ค่าปรับมาสาย / ออกก่อนเวลา จาก attendance
 */
final class AttendanceFineService
{
    private readonly GuardAttendanceCheckoutTimeService $guardAttendanceCheckoutTimeService;

    public function __construct(
        ?GuardAttendanceCheckoutTimeService $guardAttendanceCheckoutTimeService = null
    ) {
        $this->guardAttendanceCheckoutTimeService = $guardAttendanceCheckoutTimeService
            ?? app(GuardAttendanceCheckoutTimeService::class);
    }
    /**
     * @return array{late_fine: float, early_checkout_fine: float}
     */
    public function resolveFinesForAttendance(int $parentId, Attendance $attendance): array
    {
        return [
            'late_fine' => round($this->calculateLateFineFromAttendance($parentId, $attendance), 2),
            'early_checkout_fine' => round($this->calculateEarlyCheckoutFine($parentId, $attendance), 2),
        ];
    }

    public function calculateLateFineFromAttendance(int $parentId, Attendance $attendance): float
    {
        if (! $attendance->start_time) {
            return 0;
        }

        if ($this->isEveningCheckInExemptFromLateFine($parentId, $attendance)) {
            return 0;
        }

        $attendanceDate = (string) $attendance->date;
        $checkInTime = (string) $attendance->start_time;
        $scheduling = $this->resolveSchedulingForAttendance($parentId, $attendance);
        $dayName = Carbon::parse($attendanceDate)->locale('en')->dayName;

        $duty = null;
        if ($scheduling && $scheduling->duty_time) {
            $duty = DutyWorkingTime::resolveForDutyDay((int) $scheduling->duty_time, $dayName, $parentId);
        }
        if (! $duty) {
            $duty = $this->guardAttendanceCheckoutTimeService->resolveDutyWorkingForAttendance($attendance);
        }
        if (! $duty || ! $duty->from_time) {
            return 0;
        }

        try {
            $fromTimeHi = GeneralSettingShiftNotification::normalizeTime(
                Carbon::parse($duty->from_time)->format('H:i')
            );
            $checkInHi = GeneralSettingShiftNotification::normalizeTime(
                Carbon::parse($checkInTime)->format('H:i')
            );
            $checkMin = ((int) substr($checkInHi, 0, 2)) * 60 + (int) substr($checkInHi, 3, 2);

            if ($this->guardAttendanceCheckoutTimeService->isDayBoundDuty($duty) && $checkMin >= 17 * 60) {
                return 0;
            }

            if ($fromTimeHi !== '' && $checkInHi < $fromTimeHi) {
                return 0;
            }

            $notify = GeneralSettingShiftNotification::getNotifyTimesForDutyTime(
                (int) $duty->duty_time_id,
                $parentId,
                $fromTimeHi !== '' ? $fromTimeHi.':00' : null
            );
            $lateNotifyHi = GeneralSettingShiftNotification::normalizeTime($notify['late_notify'] ?? '');

            $lateThresholdHi = '';
            if ($lateNotifyHi !== '' && ($fromTimeHi === '' || $lateNotifyHi >= $fromTimeHi)) {
                $lateThresholdHi = $lateNotifyHi;
            } else {
                $grace = $this->graceMinutes($parentId, $attendanceDate);
                $lateThreshold = Carbon::parse($duty->from_time)->addMinutes($grace);
                $lateThresholdHi = GeneralSettingShiftNotification::normalizeTime($lateThreshold->format('H:i'));
            }

            if ($lateThresholdHi === '' || $checkInHi < $lateThresholdHi) {
                return 0;
            }

            if ($scheduling && $scheduling->is_replacement && $scheduling->replacement_assigned_at) {
                $settings = GeneralSetting::getForParent($parentId);
                $graceMinutes = (int) ($settings['replacement_grace_minutes'] ?? 60);
                $checkInDateTime = Carbon::parse($attendanceDate.' '.$checkInTime, config('app.timezone'));
                $graceEnd = Carbon::parse($scheduling->replacement_assigned_at, config('app.timezone'))->addMinutes($graceMinutes);
                if ($checkInDateTime->lte($graceEnd)) {
                    return 0;
                }
            }
        } catch (\Exception $e) {
            return 0;
        }

        $settings = GeneralSetting::getForParent($parentId);
        $rateFine = (float) ($settings['rate_fine'] ?? 0);

        return $rateFine > 0 ? $rateFine : 0;
    }

    /**
     * @return array{late_fine: float, early_checkout_fine: float}
     */
    public function totalsForPayroll(PayRoll $payroll): array
    {
        if (($payroll->payroll_kind ?? 'guard') === 'user') {
            return ['late_fine' => 0.0, 'early_checkout_fine' => 0.0];
        }

        $parentId = (int) $payroll->parent_id;
        $lateTotal = 0.0;
        $earlyTotal = 0.0;

        $rows = Attendance::query()
            ->where('guard_id', $payroll->guard_id)
            ->where('generate_payroll', $payroll->id)
            ->whereNotNull('end_time')
            ->whereBetween('date', [$payroll->start_date, $payroll->end_date])
            ->get();

        foreach ($rows as $row) {
            $fines = $this->resolveFinesForAttendance($parentId, $row);
            $lateTotal += $fines['late_fine'];
            $earlyTotal += $fines['early_checkout_fine'];
        }

        return [
            'late_fine' => round($lateTotal, 2),
            'early_checkout_fine' => round($earlyTotal, 2),
        ];
    }

    private function graceMinutes(int $parentId, string $date): int
    {
        $policy = app(HrPayrollPolicy::class)->rates($parentId, $date);
        return max(0, (int)($policy->grace_minutes ?? config('attendance.late_grace_minutes', 6)));
    }

    public function calculateLateFine(
        int $parentId,
        Scheduling $scheduling,
        string $checkInTime,
        ?string $attendanceDate = null
    ): float {
        $attendanceDate = $attendanceDate ?: Carbon::now(config('app.timezone'))->toDateString();
        $dayName = Carbon::parse($attendanceDate)->locale('en')->dayName;
        $dutyWorking = DutyWorkingTime::resolveForDutyDay(
            (int) $scheduling->duty_time,
            $dayName,
            $parentId
        );

        if (! $dutyWorking || ! $dutyWorking->from_time) {
            return 0;
        }

        try {
            $fromTimeHi = GeneralSettingShiftNotification::normalizeTime(
                Carbon::parse($dutyWorking->from_time)->format('H:i')
            );
            $checkInHi = GeneralSettingShiftNotification::normalizeTime(
                Carbon::parse($checkInTime)->format('H:i')
            );

            if ($fromTimeHi !== '' && $checkInHi < $fromTimeHi) {
                return 0;
            }

            $notify = GeneralSettingShiftNotification::getNotifyTimesForDutyTime(
                (int) $scheduling->duty_time,
                $parentId,
                $fromTimeHi !== '' ? $fromTimeHi.':00' : null
            );
            $lateNotifyHi = GeneralSettingShiftNotification::normalizeTime($notify['late_notify'] ?? '');

            $lateThresholdHi = '';
            if ($lateNotifyHi !== '' && ($fromTimeHi === '' || $lateNotifyHi >= $fromTimeHi)) {
                $lateThresholdHi = $lateNotifyHi;
            } else {
                $grace = $this->graceMinutes($parentId, $attendanceDate);
                $lateThreshold = Carbon::parse($dutyWorking->from_time)->addMinutes($grace);
                $lateThresholdHi = GeneralSettingShiftNotification::normalizeTime($lateThreshold->format('H:i'));
            }

            if ($lateThresholdHi === '' || $checkInHi < $lateThresholdHi) {
                return 0;
            }

            if ($scheduling->is_replacement && $scheduling->replacement_assigned_at) {
                $settings = GeneralSetting::getForParent($parentId);
                $graceMinutes = (int) ($settings['replacement_grace_minutes'] ?? 60);
                $checkInDateTime = Carbon::parse($attendanceDate.' '.$checkInTime, config('app.timezone'));
                $graceEnd = Carbon::parse($scheduling->replacement_assigned_at, config('app.timezone'))->addMinutes($graceMinutes);
                if ($checkInDateTime->lte($graceEnd)) {
                    return 0;
                }
            }
        } catch (\Exception $e) {
            return 0;
        }

        $settings = GeneralSetting::getForParent($parentId);
        $rateFine = (float) ($settings['rate_fine'] ?? 0);

        return $rateFine > 0 ? $rateFine : 0;
    }

    public function calculateEarlyCheckoutFine(int $parentId, Attendance $attendance): float
    {
        $dutyWorking = $this->resolveDutyWorkingForAttendance($parentId, $attendance);
        if (! $dutyWorking || ! $dutyWorking->from_time || ! $dutyWorking->to_time || ! $attendance->end_time) {
            return 0;
        }

        if ($attendance->start_time
            && $this->guardAttendanceCheckoutTimeService->isDayBoundDuty($dutyWorking)
            && $this->isOvernightWorkPattern((string) $attendance->start_time, (string) $attendance->end_time)) {
            return 0;
        }

        try {
            $tz = 'Asia/Bangkok';
            $date = (string) $attendance->date;
            $fromHis = Carbon::parse((string) $dutyWorking->from_time)->format('H:i:s');
            $toHis = Carbon::parse((string) $dutyWorking->to_time)->format('H:i:s');
            $endHis = Carbon::parse((string) $attendance->end_time)->format('H:i:s');

            $shiftStart = Carbon::parse($date.' '.$fromHis, $tz);
            $shiftEnd = Carbon::parse($date.' '.$toHis, $tz);
            if ($shiftEnd->lte($shiftStart)) {
                $shiftEnd->addDay();
            }

            $checkOut = Carbon::parse($date.' '.$endHis, $tz);
            if ($checkOut->lte($shiftStart)) {
                $checkOut->addDay();
            }

            if ($checkOut->gte($shiftEnd)) {
                return 0;
            }
        } catch (\Throwable $e) {
            return 0;
        }

        $settings = GeneralSetting::getForParent($parentId);
        $rateFine = (float) ($settings['rate_fine_early_checkout'] ?? 50);

        return $rateFine > 0 ? $rateFine : 0;
    }

    public function resolveDutyWorkingForAttendance(int $parentId, Attendance $attendance): ?DutyWorkingTime
    {
        return $this->guardAttendanceCheckoutTimeService->resolveDutyWorkingForAttendance($attendance);
    }

    public function resolveSchedulingForAttendance(int $parentId, Attendance $attendance): ?Scheduling
    {
        $attendanceDate = (string) $attendance->date;
        $query = Scheduling::where('guard_id', $attendance->guard_id)
            ->where('parent_id', $parentId)
            ->whereDate('start_date', '<=', $attendanceDate)
            ->whereDate('end_date', '>=', $attendanceDate);

        if ($attendance->client) {
            $query->where('client', $attendance->client);
        }
        if ($attendance->location) {
            $query->where('location', $attendance->location);
        }

        $candidates = $query->orderByDesc('start_date')->orderByDesc('id')->get();
        if ($candidates->isEmpty()) {
            return null;
        }

        if ($candidates->count() === 1) {
            return $candidates->first();
        }

        if ($attendance->start_time) {
            $matched = $this->pickSchedulingForCheckInTime(
                $parentId,
                $attendanceDate,
                (string) $attendance->start_time,
                $candidates
            );
            if ($matched) {
                return $matched;
            }
        }

        $duty = $this->guardAttendanceCheckoutTimeService->resolveDutyWorkingForAttendance($attendance);
        if ($duty) {
            $matched = $this->findSchedulingForDutyTime(
                $parentId,
                $attendance,
                $attendanceDate,
                (int) $duty->duty_time_id,
                $candidates
            );
            if ($matched) {
                return $matched;
            }
        }

        if ($attendance->start_time) {
            $matched = $this->pickSchedulingForCheckInTime(
                $parentId,
                $attendanceDate,
                (string) $attendance->start_time,
                $candidates
            );
            if ($matched) {
                return $matched;
            }
        }

        return $candidates->first();
    }

    /**
     * เลือกตารางงานที่ตรงกับเวลา check-in (รองรับหลายกะในวันเดียวกัน)
     */
    public function resolveSchedulingForGuardCheckIn(
        int $parentId,
        int $guardId,
        string $attendanceDate,
        string $checkInTime
    ): ?Scheduling {
        $candidates = Scheduling::where('guard_id', $guardId)
            ->where('parent_id', $parentId)
            ->whereDate('start_date', '<=', $attendanceDate)
            ->whereDate('end_date', '>=', $attendanceDate)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        return $this->pickSchedulingForCheckInTime($parentId, $attendanceDate, $checkInTime, $candidates)
            ?? $candidates->first();
    }

    /**
     * @param  iterable<int, Scheduling>  $candidates
     */
    private function pickSchedulingForCheckInTime(
        int $parentId,
        string $attendanceDate,
        string $checkInTime,
        iterable $candidates
    ): ?Scheduling {
        $candidateList = $candidates instanceof \Illuminate\Support\Collection
            ? $candidates->values()
            : collect(is_array($candidates) ? $candidates : iterator_to_array($candidates))->values();

        if ($candidateList->isEmpty()) {
            return null;
        }

        $first = $candidateList->first();
        $attendance = new Attendance([
            'guard_id' => $first->guard_id,
            'parent_id' => $parentId,
            'client' => $first->client,
            'location' => $first->location,
            'date' => $attendanceDate,
            'start_time' => $checkInTime,
        ]);

        $duty = $this->guardAttendanceCheckoutTimeService->resolveDutyWorkingForAttendance($attendance);
        if ($duty) {
            return $this->findSchedulingForDutyTime(
                $parentId,
                $attendance,
                $attendanceDate,
                (int) $duty->duty_time_id,
                $candidateList
            );
        }

        $tz = config('app.timezone', 'Asia/Bangkok');
        $dayName = Carbon::parse($attendanceDate)->locale('en')->dayName;
        $checkIn = Carbon::parse($attendanceDate.' '.$checkInTime, $tz);
        $matches = [];

        foreach ($candidateList as $scheduling) {
            $dutyWorking = DutyWorkingTime::resolveForDutyDay(
                (int) $scheduling->duty_time,
                $dayName,
                $parentId
            );

            if (! $dutyWorking || ! $dutyWorking->from_time) {
                continue;
            }

            foreach ($this->shiftWindowsForCheckIn($attendanceDate, $dutyWorking, $tz) as $window) {
                if ($checkIn->gte($window['start']) && $checkIn->lt($window['end'])) {
                    $matches[] = [
                        'scheduling' => $scheduling,
                        'start' => $window['start'],
                        'is_early' => (bool) ($window['is_early'] ?? false),
                        'is_night' => $this->isNightCrossMidnightDuty($dutyWorking),
                    ];
                    break;
                }
            }
        }

        if ($matches === []) {
            return null;
        }

        usort($matches, static function (array $a, array $b) use ($checkIn): int {
            if (($a['is_early'] ?? false) !== ($b['is_early'] ?? false)) {
                return ($b['is_early'] ?? false) <=> ($a['is_early'] ?? false);
            }
            if (($a['is_night'] ?? false) !== ($b['is_night'] ?? false)) {
                return ($b['is_night'] ?? false) <=> ($a['is_night'] ?? false);
            }

            return abs($checkIn->diffInSeconds($a['start'])) <=> abs($checkIn->diffInSeconds($b['start']));
        });

        return $matches[0]['scheduling'];
    }

    /**
     * @param  iterable<int, Scheduling>|\Illuminate\Support\Collection<int, Scheduling>  $candidates
     */
    private function findSchedulingForDutyTime(
        int $parentId,
        Attendance $attendance,
        string $attendanceDate,
        int $dutyTimeId,
        iterable $candidates
    ): ?Scheduling {
        $candidateList = $candidates instanceof \Illuminate\Support\Collection
            ? $candidates
            : collect(is_array($candidates) ? $candidates : iterator_to_array($candidates));

        $matched = $candidateList->firstWhere('duty_time', $dutyTimeId);
        if ($matched) {
            return $matched;
        }

        $fallbackQuery = Scheduling::query()
            ->where('guard_id', $attendance->guard_id)
            ->where('parent_id', $parentId)
            ->whereDate('start_date', '<=', $attendanceDate)
            ->whereDate('end_date', '>=', $attendanceDate)
            ->where('duty_time', $dutyTimeId);
        if ($attendance->client) {
            $fallbackQuery->where('client', $attendance->client);
        }
        if ($attendance->location) {
            $fallbackQuery->where('location', $attendance->location);
        }
        $matched = $fallbackQuery->orderByDesc('start_date')->orderByDesc('id')->first();
        if ($matched) {
            return $matched;
        }

        if ($candidateList->isNotEmpty()) {
            return null;
        }

        $stub = new Scheduling();
        $stub->duty_time = $dutyTimeId;
        $stub->guard_id = $attendance->guard_id;
        $stub->parent_id = $parentId;
        $stub->client = $attendance->client;
        $stub->location = $attendance->location;
        $stub->is_replacement = false;

        return $stub;
    }

    /**
     * @return list<array{start: Carbon, end: Carbon}>
     */
    private function shiftWindowsForCheckIn(string $attendanceDate, DutyWorkingTime $dutyWorking, string $tz): array
    {
        $fromHis = Carbon::parse((string) $dutyWorking->from_time)->format('H:i:s');
        $toHis = $dutyWorking->to_time
            ? Carbon::parse((string) $dutyWorking->to_time)->format('H:i:s')
            : $fromHis;

        $shiftStart = Carbon::parse($attendanceDate.' '.$fromHis, $tz);
        $shiftEnd = Carbon::parse($attendanceDate.' '.$toHis, $tz);
        if ($shiftEnd->lte($shiftStart)) {
            $shiftEnd->addDay();
        }

        $windows = [
            ['start' => $shiftStart, 'end' => $shiftEnd, 'is_early' => false],
        ];

        if ($shiftEnd->diffInHours($shiftStart) > 12) {
            $windows[] = [
                'start' => $shiftStart->copy()->subDay(),
                'end' => $shiftEnd->copy()->subDay(),
                'is_early' => false,
            ];
        }

        $earlyMinutes = max(0, (int) config('attendance.guard_check_in_early_minutes', 60));
        if ($earlyMinutes > 0) {
            $windows[] = [
                'start' => $shiftStart->copy()->subMinutes($earlyMinutes),
                'end' => $shiftStart,
                'is_early' => true,
            ];
        }

        return $windows;
    }

    private function isNightCrossMidnightDuty(DutyWorkingTime $dutyWorking): bool
    {
        return $this->guardAttendanceCheckoutTimeService->isDayBoundDuty($dutyWorking) === false
            && $dutyWorking->from_time
            && $dutyWorking->to_time;
    }

    /**
     * เช็คอินช่วงเย็น (≥17:00) ก่อนเกณฑ์มาสายของกะกลางคืน — ไม่ใช้กฎกะเช้า (07:06)
     * ครอบคลุมกรณี import DB แล้ว resolve กะผิด แต่ยามเข้า 18:12 ก่อนกะ 18:30
     */
    private function isEveningCheckInExemptFromLateFine(int $parentId, Attendance $attendance): bool
    {
        $checkMin = $this->timeStringToMinutes((string) $attendance->start_time);
        if ($checkMin === null || $checkMin < 17 * 60) {
            return false;
        }

        $attendanceDate = (string) $attendance->date;
        $dayName = Carbon::parse($attendanceDate)->locale('en')->dayName;

        $schedQuery = Scheduling::query()
            ->where('guard_id', $attendance->guard_id)
            ->where('parent_id', $parentId)
            ->whereDate('start_date', '<=', $attendanceDate)
            ->whereDate('end_date', '>=', $attendanceDate);
        if ($attendance->client) {
            $schedQuery->where('client', $attendance->client);
        }
        if ($attendance->location) {
            $schedQuery->where('location', $attendance->location);
        }
        foreach ($schedQuery->get() as $scheduling) {
            $duty = DutyWorkingTime::resolveForDutyDay((int) $scheduling->duty_time, $dayName, $parentId);
            if (! $duty || ! $duty->from_time) {
                continue;
            }
            $fromMin = $this->timeStringToMinutes(Carbon::parse((string) $duty->from_time)->format('H:i'));
            if ($fromMin !== null && $checkMin < $fromMin) {
                return true;
            }
        }

        $crossMidnight = DutyWorkingTime::query()
            ->where(function ($q) use ($parentId) {
                $q->where('parent_id', $parentId)->orWhere('parent_id', 0);
            })
            ->whereNotNull('from_time')
            ->whereNotNull('to_time')
            ->get()
            ->filter(fn (DutyWorkingTime $d) => ! $this->guardAttendanceCheckoutTimeService->isDayBoundDuty($d));

        $latestEveningFromBeforeCheckIn = null;
        foreach ($crossMidnight as $row) {
            $fromMin = $this->timeStringToMinutes(Carbon::parse((string) $row->from_time)->format('H:i'));
            if ($fromMin === null || $fromMin < 17 * 60 || $checkMin >= $fromMin) {
                continue;
            }
            if ($latestEveningFromBeforeCheckIn === null || $fromMin > $latestEveningFromBeforeCheckIn) {
                $latestEveningFromBeforeCheckIn = $fromMin;
            }
        }
        if ($latestEveningFromBeforeCheckIn !== null) {
            return true;
        }

        $lateNotifyMinutes = [];
        $settings = GeneralSetting::getForParent($parentId);
        foreach (['shift_night_late_notify'] as $key) {
            $normalized = GeneralSettingShiftNotification::normalizeTime((string) ($settings[$key] ?? ''));
            if ($normalized !== '') {
                $lateNotifyMinutes[] = $this->timeStringToMinutes($normalized);
            }
        }

        foreach ($crossMidnight as $row) {
            $notify = GeneralSettingShiftNotification::getNotifyTimesForDutyTime(
                (int) $row->duty_time_id,
                $parentId,
                Carbon::parse((string) $row->from_time)->format('H:i:s')
            );
            $lateHi = GeneralSettingShiftNotification::normalizeTime($notify['late_notify'] ?? '');
            if ($lateHi !== '') {
                $lateNotifyMinutes[] = $this->timeStringToMinutes($lateHi);
            }
        }

        $lateNotifyMinutes = array_values(array_filter($lateNotifyMinutes, fn ($m) => $m !== null));
        if ($lateNotifyMinutes === []) {
            $lateNotifyMinutes[] = 19 * 60 + 6;
        }

        return $checkMin < min($lateNotifyMinutes);
    }

    private function timeStringToMinutes(string $time): ?int
    {
        try {
            $parsed = Carbon::parse($time);

            return ((int) $parsed->format('H')) * 60 + (int) $parsed->format('i');
        } catch (\Throwable) {
            return null;
        }
    }

    /** เข้าช่วงเย็น (≥17:00) ออกช่วงเช้า (≤12:00) = กะข้ามคืน */
    private function isOvernightWorkPattern(string $startTime, string $endTime): bool
    {
        try {
            $startMin = ((int) Carbon::parse($startTime)->format('H')) * 60
                + (int) Carbon::parse($startTime)->format('i');
            $endMin = ((int) Carbon::parse($endTime)->format('H')) * 60
                + (int) Carbon::parse($endTime)->format('i');
        } catch (\Throwable) {
            return false;
        }

        return $startMin >= 17 * 60 && $endMin <= 12 * 60;
    }
}
