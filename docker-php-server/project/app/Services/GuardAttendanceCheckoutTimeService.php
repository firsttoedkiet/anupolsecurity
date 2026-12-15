<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\DutyWorkingTime;
use App\Models\GeneralSettingShiftNotification;
use App\Models\Scheduling;
use Carbon\Carbon;

class GuardAttendanceCheckoutTimeService
{
    private const TZ = 'Asia/Bangkok';

    /**
     * บันทึกเวลาเช็คเอาท์ตามเวลาจริงที่กดออกงาน (ไม่ตัดเป็นเวลาเลิกกะ)
     */
    public function resolveEndTimeForCheckout(Attendance $attendance): string
    {
        return Carbon::now(self::TZ)->format('H:i:s');
    }

    /**
     * เวลาเริ่มสำหรับคิดชั่วโมงจ่าย/โอที — ไม่นับนาทีก่อน from_time ของกะ (start_time ใน attendance ยังเป็นเวลาเช็คอินจริง)
     */
    public function resolveEffectiveStartTimeForPayroll(Attendance $attendance): ?string
    {
        $tz = self::TZ;
        $checkInAt = $this->resolveCheckInAt($attendance, $tz);
        if ($checkInAt === null) {
            return null;
        }

        $duty = $this->resolveDutyWorkingForAttendance($attendance);
        if ($duty === null || $duty->from_time === null || $duty->from_time === '') {
            return $this->normalizeTimeToHis((string) $attendance->start_time);
        }

        $dateStr = $attendance->date instanceof \Carbon\CarbonInterface
            ? $attendance->date->format('Y-m-d')
            : (string) $attendance->date;

        $fromTime = (string) $duty->from_time;
        $toTime = (string) ($duty->to_time ?? '');

        try {
            $fromHi = Carbon::parse($fromTime)->format('H:i');
            $toHi = Carbon::parse($toTime)->format('H:i');
        } catch (\Throwable) {
            return $checkInAt->format('H:i:s');
        }

        if ($fromHi <= $toHi) {
            try {
                $shiftStart = Carbon::parse($dateStr.' '.$this->normalizeTimeToHis($fromTime), $tz);
            } catch (\Throwable) {
                return $checkInAt->format('H:i:s');
            }
        } else {
            $shiftStart = $this->resolveShiftStartForDutyScoring($dateStr, $fromTime, $toTime, $checkInAt);
        }

        if ($checkInAt->lt($shiftStart)) {
            return $shiftStart->format('H:i:s');
        }

        return $checkInAt->format('H:i:s');
    }

    private function resolveCheckInAt(Attendance $attendance, string $tz): ?Carbon
    {
        $dateStr = $attendance->date instanceof \Carbon\CarbonInterface
            ? $attendance->date->format('Y-m-d')
            : (string) $attendance->date;

        $st = $attendance->start_time;
        if ($st === null || $st === '') {
            return null;
        }

        if ($st instanceof \Carbon\CarbonInterface) {
            return Carbon::parse($st)->timezone($tz);
        }

        $str = (string) $st;
        if (str_contains($str, ' ') || str_contains($str, 'T')) {
            try {
                return Carbon::parse($str, $tz)->timezone($tz);
            } catch (\Throwable) {
                return null;
            }
        }

        $his = $this->normalizeTimeToHis($str);
        try {
            return Carbon::parse($dateStr . ' ' . $his, $tz);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * เลือกกะที่ตรงกับเวลาเช็คอินจริง (รองรับเช็คอินก่อนกะกลางคืน เช่น 18:47 ก่อน 19:00)
     */
    public function resolveDutyWorkingForAttendance(Attendance $attendance): ?DutyWorkingTime
    {
        $dateStr = $attendance->date instanceof \Carbon\CarbonInterface
            ? $attendance->date->format('Y-m-d')
            : (string) $attendance->date;

        $checkInAt = $this->resolveCheckInAt($attendance, self::TZ);
        $earlyMinutes = max(0, (int) config('attendance.guard_check_in_early_minutes', 60));
        $parentId = (int) $attendance->parent_id;
        $dayName = Carbon::parse($dateStr, self::TZ)->locale('en')->dayName;

        $clientId = $attendance->client ? (int) $attendance->client : null;
        $locationId = $attendance->location ? (int) $attendance->location : null;

        $schedDutyIds = Scheduling::query()
            ->where('guard_id', (int) $attendance->guard_id)
            ->where('parent_id', $parentId)
            ->whereDate('start_date', '<=', $dateStr)
            ->whereDate('end_date', '>=', $dateStr)
            ->when($clientId, fn ($q) => $q->where('client', $clientId))
            ->when($locationId, fn ($q) => $q->where('location', $locationId))
            ->pluck('duty_time')
            ->unique()
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($schedDutyIds->count() === 1) {
            $scheduledDuty = DutyWorkingTime::resolveForDutyDay((int) $schedDutyIds->first(), $dayName, $parentId);
            if ($scheduledDuty) {
                return $scheduledDuty;
            }
        }

        $duties = $this->collectDutyCandidates(
            $parentId,
            (int) $attendance->guard_id,
            $dateStr,
            $dayName,
            $clientId,
            $locationId
        );

        if ($schedDutyIds->isNotEmpty()) {
            $duties = array_values(array_filter(
                $duties,
                fn (DutyWorkingTime $d) => $schedDutyIds->contains((int) $d->duty_time_id)
            ));
        }

        if ($duties === []) {
            return null;
        }

        $bestDuty = null;
        $bestScore = null;
        $checkMin = $checkInAt
            ? ((int) $checkInAt->format('H') * 60 + (int) $checkInAt->format('i'))
            : null;

        foreach ($duties as $duty) {
            if (!$checkInAt) {
                continue;
            }

            if ($checkMin !== null && $checkMin >= 17 * 60 && $this->isDayBoundDuty($duty)) {
                continue;
            }

            $earlyBefore = $this->isEarlyCheckInBeforeFrom($duty->from_time, $duty->to_time, $checkInAt, $earlyMinutes);
            if (!$this->checkInWithinDutyWindow($duty->from_time, $duty->to_time, $checkInAt) && !$earlyBefore) {
                continue;
            }

            $pref = $this->dutyResolutionPreferenceMinutes($dateStr, $duty->from_time, $duty->to_time, $checkInAt, $earlyBefore);
            if ($pref !== null && $pref >= -0.5 && ($bestScore === null || $pref < $bestScore)) {
                $bestScore = $pref;
                $bestDuty = $duty;
            }
        }

        if ($bestDuty) {
            return $bestDuty;
        }

        if ($checkMin !== null && $checkMin >= 17 * 60) {
            $eveningEarlyDuty = $this->pickEveningEarlyCheckInDuty($duties, $checkMin);
            if ($eveningEarlyDuty) {
                return $eveningEarlyDuty;
            }

            foreach ($duties as $duty) {
                if (! $this->isDayBoundDuty($duty)) {
                    return $duty;
                }
            }
        }

        return $duties[0] ?? null;
    }

    /**
     * รวม duty_time จากตารางมอบหมาย + general_setting_shift_notifications (กะกลางคืนในระบบ)
     *
     * @return list<DutyWorkingTime>
     */
    private function collectDutyCandidates(
        int $parentId,
        int $guardId,
        string $dateStr,
        string $dayName,
        ?int $clientId,
        ?int $locationId
    ): array {
        $dutyTimeIds = collect();

        $schedQuery = Scheduling::query()
            ->where('guard_id', $guardId)
            ->where('parent_id', $parentId)
            ->whereDate('start_date', '<=', $dateStr)
            ->whereDate('end_date', '>=', $dateStr);
        if ($clientId) {
            $schedQuery->where('client', $clientId);
        }
        if ($locationId) {
            $schedQuery->where('location', $locationId);
        }
        $dutyTimeIds = $dutyTimeIds->merge($schedQuery->pluck('duty_time'));

        $dutyTimeIds = $dutyTimeIds->merge(
            GeneralSettingShiftNotification::query()
                ->where('parent_id', $parentId)
                ->pluck('duty_time_id')
        );

        $duties = [];
        $seen = [];
        foreach ($dutyTimeIds->unique()->filter() as $dtId) {
            $dtId = (int) $dtId;
            if (isset($seen[$dtId])) {
                continue;
            }
            $duty = DutyWorkingTime::resolveForDutyDay($dtId, $dayName, $parentId);
            if ($duty && $duty->from_time !== null && $duty->from_time !== '' && $duty->to_time !== null && $duty->to_time !== '') {
                $duties[] = $duty;
                $seen[$dtId] = true;
            }
        }

        $extraRows = DutyWorkingTime::query()
            ->where('day', $dayName)
            ->where(function ($q) use ($parentId) {
                $q->where('parent_id', $parentId)->orWhere('parent_id', 0);
            })
            ->get();
        foreach ($extraRows as $duty) {
            $dtId = (int) $duty->duty_time_id;
            if (isset($seen[$dtId])) {
                continue;
            }
            if ($duty->from_time !== null && $duty->from_time !== '' && $duty->to_time !== null && $duty->to_time !== '') {
                $duties[] = $duty;
                $seen[$dtId] = true;
            }
        }

        // กะข้ามคืนจากวันอื่น (import DB ไม่ครบทุก day)
        $nightTemplates = DutyWorkingTime::query()
            ->where(function ($q) use ($parentId) {
                $q->where('parent_id', $parentId)->orWhere('parent_id', 0);
            })
            ->whereNotNull('from_time')
            ->whereNotNull('to_time')
            ->get()
            ->filter(fn (DutyWorkingTime $d) => ! $this->isDayBoundDuty($d));
        foreach ($nightTemplates as $duty) {
            $dtId = (int) $duty->duty_time_id;
            if (isset($seen[$dtId])) {
                continue;
            }
            $duties[] = $duty;
            $seen[$dtId] = true;
        }

        return $duties;
    }

    /**
     * เช็คอินก่อนเวลาเริ่มกะเย็น — เลือกกะที่ from_time ช้าที่สุดที่ยังไม่ถึง (เช่น 18:07 → 18:30 ไม่ใช่ 18:00)
     *
     * @param  list<DutyWorkingTime>  $duties
     */
    private function pickEveningEarlyCheckInDuty(array $duties, int $checkMin): ?DutyWorkingTime
    {
        $best = null;
        $bestFromMin = null;

        foreach ($duties as $duty) {
            if ($this->isDayBoundDuty($duty) || ! $duty->from_time) {
                continue;
            }

            try {
                $fromMin = (int) Carbon::parse((string) $duty->from_time)->format('H') * 60
                    + (int) Carbon::parse((string) $duty->from_time)->format('i');
            } catch (\Throwable) {
                continue;
            }

            if ($fromMin < 17 * 60 || $checkMin >= $fromMin) {
                continue;
            }

            if ($bestFromMin === null || $fromMin > $bestFromMin) {
                $bestFromMin = $fromMin;
                $best = $duty;
            }
        }

        return $best;
    }

    public function isDayBoundDuty(DutyWorkingTime $duty): bool
    {
        try {
            $fromHi = Carbon::parse((string) $duty->from_time)->format('H:i');
            $toHi = Carbon::parse((string) $duty->to_time)->format('H:i');
        } catch (\Throwable) {
            return true;
        }

        return $fromHi <= $toHi;
    }

    /**
     * คัดกะตามเวลาเช็คอินเมื่อมอบหมายหลายแถว client/location เดียวกัน (ชื่อวันเดียวกัน)
     */
    private function checkInWithinDutyWindow(string $fromTime, string $toTime, Carbon $checkInAt): bool
    {
        $fromHi = Carbon::parse($fromTime)->format('H:i');
        $toHi = Carbon::parse($toTime)->format('H:i');
        $checkHi = $checkInAt->format('H:i');

        if ($fromHi === $toHi) {
            return true;
        }

        return ($fromHi <= $toHi)
            ? ($checkHi >= $fromHi && $checkHi <= $toHi)
            : ($checkHi >= $fromHi || $checkHi <= $toHi);
    }

    /**
     * เช็คอินก่อน from_time ภายใน guard_check_in_early_minutes
     * - กะในวัน (from <= to): ถ้าเวลาลงทะเบียนก่อนเวลาเข้า (เช่น 09:50 ก่อนกะ 10:00)
     * - กะข้ามคืน: ช่วงเย็นระหว่างเลิกกะถึงเริ่มกะถัดไป (เช่น 18:50 ก่อน 19:00)
     */
    private function isEarlyCheckInBeforeFrom(string $fromTime, string $toTime, Carbon $checkInAt, int $earlyMinutes): bool
    {
        if ($earlyMinutes <= 0) {
            return false;
        }
        $fromHi = Carbon::parse($fromTime)->format('H:i');
        $toHi = Carbon::parse($toTime)->format('H:i');
        $checkHi = $checkInAt->format('H:i');

        if ($fromHi > $toHi) {
            if ($checkHi >= $fromHi || $checkHi <= $toHi) {
                return false;
            }
        } elseif ($checkHi >= $fromHi) {
            return false;
        }

        try {
            $fromDt = Carbon::parse($checkInAt->format('Y-m-d') . ' ' . $this->normalizeTimeToHis($fromTime), self::TZ);
        } catch (\Throwable) {
            return false;
        }
        $diffSec = $fromDt->getTimestamp() - $checkInAt->getTimestamp();

        return $diffSec >= 0 && $diffSec <= $earlyMinutes * 60;
    }

    /**
     * ค่าน้อย = กะที่ “ใกล้” จุดอ้างอิงมากกว่า (ในช่วงกะ / ก่อนเริ่มกะแบบ early / กะข้ามคืน)
     */
    private function dutyResolutionPreferenceMinutes(
        string $dateStr,
        string $fromTime,
        string $toTime,
        Carbon $checkInAt,
        bool $isEarlyBeforeStart
    ): ?float {
        $tz = self::TZ;
        try {
            $fromHi = Carbon::parse($fromTime)->format('H:i');
            $toHi = Carbon::parse($toTime)->format('H:i');
        } catch (\Throwable) {
            return null;
        }

        if ($isEarlyBeforeStart) {
            try {
                $start = Carbon::parse($dateStr . ' ' . $this->normalizeTimeToHis($fromTime), $tz);
            } catch (\Throwable) {
                return null;
            }

            return ($start->getTimestamp() - $checkInAt->getTimestamp()) / 60.0;
        }

        if ($fromHi <= $toHi) {
            try {
                $start = Carbon::parse($dateStr . ' ' . $this->normalizeTimeToHis($fromTime), $tz);
            } catch (\Throwable) {
                return null;
            }

            return ($checkInAt->getTimestamp() - $start->getTimestamp()) / 60.0;
        }

        $startAt = $this->resolveShiftStartForDutyScoring($dateStr, $fromTime, $toTime, $checkInAt);

        return ($checkInAt->getTimestamp() - $startAt->getTimestamp()) / 60.0;
    }

    /**
     * เวลาเริ่มกะสำหรับคิดระยะห่างจากเช็คอิน (กะข้ามคืน: ส่วนเช้าของวัน calendar = เริ่มวันก่อนเวลา from)
     */
    private function resolveShiftStartForDutyScoring(string $dateStr, string $fromTime, string $toTime, Carbon $checkInAt): Carbon
    {
        $tz = self::TZ;
        $fromHi = Carbon::parse($fromTime)->format('H:i');
        $toHi = Carbon::parse($toTime)->format('H:i');
        $fromMin = (int) substr($fromHi, 0, 2) * 60 + (int) substr($fromHi, 3, 2);
        $toMin = (int) substr($toHi, 0, 2) * 60 + (int) substr($toHi, 3, 2);
        $checkMin = (int) $checkInAt->format('H') * 60 + (int) $checkInAt->format('i');
        $start = Carbon::parse($dateStr . ' ' . $this->normalizeTimeToHis($fromTime), $tz);

        if ($fromMin <= $toMin) {
            return $start;
        }
        if ($checkMin <= $toMin) {
            return $start->copy()->subDay();
        }

        return $start;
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
