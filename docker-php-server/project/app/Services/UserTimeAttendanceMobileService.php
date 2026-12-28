<?php

namespace App\Services;

use App\Models\ClientLocation;
use App\Models\ClientUserAssignment;
use App\Models\DutyTime;
use App\Models\GeneralSettingShiftNotification;
use App\Models\User;
use App\Models\UserTimeAttendance;
use App\Repositories\UserTimeAttendanceRepository;
use App\Support\HolidayCatalog;
use App\Support\HolidayPolicy;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserTimeAttendanceMobileService
{
    private const UPLOAD_DIR = 'user-time-attendance';

    private const ASSIGNMENT_INELIGIBLE_TYPES = ['client', 'tenant', 'maintainer'];

    public function __construct(
        protected UserTimeAttendanceRepository $repository,
        protected UserTimeAttendanceCheckoutTimeService $userTimeAttendanceCheckoutTimeService
    ) {
    }

    public function isEligibleUser(User $user): bool
    {
        return !in_array($user->type, self::ASSIGNMENT_INELIGIBLE_TYPES, true);
    }

    public function resolveParentId(User $user): int
    {
        if ($user->type === 'owner') {
            return (int) $user->id;
        }

        return (int) ($user->parent_id ?? 0);
    }

    /**
     * @return array{date: string, items: array<int, array<string, mixed>>}
     */
    public function buildTodayPayload(User $user): array
    {
        if (!$this->isEligibleUser($user)) {
            return ['date' => Carbon::now('Asia/Bangkok')->toDateString(), 'items' => []];
        }

        $parentId = $this->resolveParentId($user);
        if ($parentId <= 0) {
            return ['date' => Carbon::now('Asia/Bangkok')->toDateString(), 'items' => []];
        }

        $today = Carbon::now('Asia/Bangkok')->toDateString();
        $items = [];

        $assignments = ClientUserAssignment::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $user->id)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->with(['clientUser', 'clientLocation', 'dutys'])
            ->orderBy('id')
            ->get();

        $dutyByClientLocation = [];
        foreach ($assignments as $asg) {
            $k = (int) $asg->client_id . '|' . (int) $asg->location;
            if (!array_key_exists($k, $dutyByClientLocation)) {
                $dutyByClientLocation[$k] = (int) $asg->duty_time;
            }
        }

        $timesheets = UserTimeAttendance::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $user->id)
            ->whereDate('attendance_date', $today)
            ->with(['clientUser', 'clientLocation'])
            ->orderBy('id')
            ->get();

        foreach ($timesheets as $row) {
            $k = (int) $row->client_id . '|' . (int) $row->location;
            $dutyId = $dutyByClientLocation[$k] ?? 0;
            if ($dutyId <= 0) {
                $dutyId = $this->resolveDutyTimeIdForAttendanceRow($row, $parentId);
            }
            $items[] = $this->serializeTimesheetRow($row, $parentId, $dutyId);
        }

        foreach ($assignments as $asg) {
            $exists = UserTimeAttendance::query()
                ->where('parent_id', $parentId)
                ->where('user_id', $user->id)
                ->whereDate('attendance_date', $today)
                ->where('client_id', $asg->client_id)
                ->where('location', $asg->location)
                ->exists();

            if ($exists) {
                continue;
            }

            [$dutyStart, $dutyEnd] = $this->resolveDutyTimesForToday((int) $asg->duty_time);
            $timeStartHi = substr($dutyStart, 0, 5);
            $timeEndHi = substr((string) $dutyEnd, 0, 5);
            $nowBangkok = Carbon::now('Asia/Bangkok');
            $flags = $this->attendanceFlagsForSerializedItem(
                false,
                null,
                $nowBangkok,
                $today,
                $parentId,
                (int) $asg->duty_time,
                $timeStartHi,
                $timeStartHi,
                $timeEndHi,
                $asg->assigneeUser,
                $asg->clientLocation
            );

            $items[] = array_merge([
                'kind' => 'assignment',
                'user_time_attendance_id' => null,
                'client_user_assignment_id' => $asg->id,
                'client_name' => $asg->clientUser?->name ?? '-',
                'location_label' => $asg->clientLocation
                    ? ($asg->clientLocation->site_name ?: $asg->clientLocation->location)
                    : '-',
                'time_start' => $timeStartHi,
                'time_end' => $timeEndHi,
                'checked_in' => false,
                'checked_out' => false,
                'can_start' => true,
                'check_in_photo_url' => null,
                'check_out_photo_url' => null,
                'check_in_at' => null,
                'check_out_at' => null,
                'is_late' => $flags['is_late'],
                'is_absent' => $flags['is_absent'],
            ], $this->siteMetaFromLocation($asg->clientLocation));
        }

        return [
            'date' => $today,
            'items' => $items,
            'holiday_name' => HolidayCatalog::name($today, $parentId),
        ];
    }

    /**
     * @return array{id: int, client_name: string, location_label: string}
     *
     * @throws ValidationException
     */
    public function startFromAssignment(User $user, int $assignmentId): array
    {
        $this->assertEligible($user);
        $parentId = $this->resolveParentId($user);
        $today = Carbon::now('Asia/Bangkok')->toDateString();

        $assignment = ClientUserAssignment::query()
            ->where('id', $assignmentId)
            ->where('parent_id', $parentId)
            ->where('user_id', $user->id)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->with(['clientUser', 'clientLocation', 'dutys'])
            ->first();

        if (!$assignment) {
            throw ValidationException::withMessages(['assignment_id' => [__('Record not found.')]]);
        }

        $existing = UserTimeAttendance::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $user->id)
            ->whereDate('attendance_date', $today)
            ->where('client_id', $assignment->client_id)
            ->where('location', $assignment->location)
            ->first();

        if ($existing) {
            return [
                'id' => $existing->id,
                'client_name' => $existing->clientUser?->name ?? '-',
                'location_label' => $existing->clientLocation
                    ? ($existing->clientLocation->site_name ?: $existing->clientLocation->location)
                    : '-',
            ];
        }

        [$timeStart, $timeEnd] = $this->resolveDutyTimesForToday((int) $assignment->duty_time);

        $row = $this->repository->create([
            'parent_id' => $parentId,
            'user_id' => $user->id,
            'client_id' => $assignment->client_id,
            'location' => $assignment->location,
            'attendance_date' => $today,
            'time_start' => $timeStart,
            'time_end' => $timeEnd,
            'notes' => null,
        ]);

        $row->load(['clientUser', 'clientLocation']);

        return [
            'id' => $row->id,
            'client_name' => $row->clientUser?->name ?? '-',
            'location_label' => $row->clientLocation
                ? ($row->clientLocation->site_name ?: $row->clientLocation->location)
                : '-',
        ];
    }

    /**
     * @return array{is_late: bool, is_absent: bool, check_in_at: string|null}
     *
     * @throws ValidationException
     */
    public function checkIn(
        User $user,
        ?int $recordId,
        ?int $assignmentId,
        float $latitude,
        float $longitude,
        ?UploadedFile $photo
    ): array {
        $this->assertEligible($user);
        $parentId = $this->resolveParentId($user);
        $resolvedId = $this->resolveRecordIdForCheckIn($user, $recordId, $assignmentId);
        $row = $this->repository->findForAssignee($resolvedId, $user->id, $parentId);
        if (!$row) {
            throw ValidationException::withMessages(['user_time_attendance_id' => [__('Record not found.')]]);
        }

        if ($this->isCheckedIn($row)) {
            throw ValidationException::withMessages(['user_time_attendance_id' => [__('Already checked in.')]]);
        }

        $this->assertCheckInNotPastAbsentCutoff($row, $parentId);

        $loc = $row->clientLocation ?? ClientLocation::find($row->location);
        $this->assertGeofenceIfConfigured($loc, $latitude, $longitude);

        $data = [
            'check_in_latitude' => $latitude,
            'check_in_longitude' => $longitude,
            'check_in_at' => Carbon::now('Asia/Bangkok'),
        ];

        if ($photo && $photo->isValid()) {
            $data['check_in_photo'] = $this->storePhoto($photo);
        }

        $this->repository->updateRow($row, $data);
        $row->refresh();

        $dutyId = $this->resolveDutyTimeIdForAttendanceRow($row, $parentId);
        $fromHi = $row->time_start ? substr((string) $row->time_start, 0, 5) : null;
        $flags = $this->attendanceFlagsForSerializedItem(
            true,
            $row->check_in_at,
            Carbon::now('Asia/Bangkok'),
            $row->attendance_date->format('Y-m-d'),
            $parentId,
            $dutyId,
            $fromHi,
            $fromHi,
            $row->time_end ? substr((string) $row->time_end, 0, 5) : null,
            $row->user,
            $loc
        );

        return [
            'is_late' => $flags['is_late'],
            'is_absent' => $flags['is_absent'],
            'is_holiday' => HolidayCatalog::isHoliday($row->attendance_date, $parentId),
            'check_in_at' => $row->check_in_at?->toIso8601String(),
        ];
    }

    /**
     * @throws ValidationException
     */
    private function resolveRecordIdForCheckIn(User $user, ?int $recordId, ?int $assignmentId): int
    {
        if ($recordId !== null && $recordId > 0) {
            return $recordId;
        }

        if ($assignmentId !== null && $assignmentId > 0) {
            $created = $this->startFromAssignment($user, $assignmentId);

            return (int) $created['id'];
        }

        throw ValidationException::withMessages([
            'user_time_attendance_id' => [__('Record not found.')],
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function checkOut(User $user, int $recordId, float $latitude, float $longitude, ?UploadedFile $photo): void
    {
        $this->assertEligible($user);
        $parentId = $this->resolveParentId($user);
        $row = $this->repository->findForAssignee($recordId, $user->id, $parentId);
        if (!$row) {
            throw ValidationException::withMessages(['user_time_attendance_id' => [__('Record not found.')]]);
        }

        if (!$this->isCheckedIn($row)) {
            throw ValidationException::withMessages(['user_time_attendance_id' => [__('Check in first.')]]);
        }

        if ($this->isCheckedOut($row)) {
            throw ValidationException::withMessages(['user_time_attendance_id' => [__('Already checked out.')]]);
        }

        $loc = $row->clientLocation ?? ClientLocation::find($row->location);
        $this->assertGeofenceIfConfigured($loc, $latitude, $longitude);

        // อย่าเขียนทับ time_end — ต้องคงเป็นเวลาเลิกกะตามตาราง (duty) สำหรับสลิป/payroll/หน้าแสดงผล
        // เวลาเลิกงานจริงใช้ check_out_at (กฎเดียวกับ Guard attendance: กะ / ข้ามคืน / เกิน 24 ชม.)
        $data = [
            'check_out_latitude' => $latitude,
            'check_out_longitude' => $longitude,
            'check_out_at' => $this->userTimeAttendanceCheckoutTimeService->resolveCheckOutAt($row, $parentId),
        ];

        if ($photo && $photo->isValid()) {
            $data['check_out_photo'] = $this->storePhoto($photo);
        }

        $this->repository->updateRow($row, $data);
    }

    private function assertEligible(User $user): void
    {
        if (!$this->isEligibleUser($user)) {
            throw ValidationException::withMessages(['user' => [__('Access denied.')]]);
        }
        if ($this->resolveParentId($user) <= 0) {
            throw ValidationException::withMessages(['user' => [__('Invalid tenant context.')]]);
        }
    }

    /**
     * หลังเวลา absent_notify ของวันลงเวลานั้น (หรือวันที่ลงเวลาผ่านไปแล้ว) ไม่อนุญาตให้เช็คอิน
     *
     * @throws ValidationException
     */
    private function assertCheckInNotPastAbsentCutoff(UserTimeAttendance $row, int $parentId): void
    {
        $dateStr = $row->attendance_date instanceof \Carbon\Carbon
            ? $row->attendance_date->format('Y-m-d')
            : (string) $row->attendance_date;
        $todayStr = Carbon::now('Asia/Bangkok')->toDateString();

        if ($dateStr < $todayStr) {
            throw ValidationException::withMessages([
                'user_time_attendance_id' => [__('Check-in is closed for this attendance date.')],
            ]);
        }

        if ($dateStr > $todayStr) {
            throw ValidationException::withMessages([
                'user_time_attendance_id' => [__('Cannot check in for a future attendance date.')],
            ]);
        }

        $dutyId = $this->resolveDutyTimeIdForAttendanceRow($row, $parentId);
        $fromHi = $row->time_start ? substr((string) $row->time_start, 0, 5) : null;
        $notify = GeneralSettingShiftNotification::getNotifyTimesForDutyTime(
            $dutyId > 0 ? $dutyId : 0,
            $parentId,
            $fromHi
        );
        $absentN = GeneralSettingShiftNotification::normalizeTime($notify['absent_notify'] ?? '');
        if ($absentN === '') {
            return;
        }

        $nowHi = GeneralSettingShiftNotification::normalizeTime(
            Carbon::now('Asia/Bangkok')->format('H:i')
        );
        if ($nowHi >= $absentN) {
            throw ValidationException::withMessages([
                'user_time_attendance_id' => [__('Cannot check in: absent cutoff time has passed.')],
            ]);
        }
    }

    private function isCheckedIn(UserTimeAttendance $row): bool
    {
        return $row->check_in_at !== null
            || $row->check_in_photo !== null
            || $row->check_in_latitude !== null
            || $row->check_in_longitude !== null;
    }

    private function isCheckedOut(UserTimeAttendance $row): bool
    {
        return $row->check_out_at !== null
            || $row->check_out_photo !== null
            || $row->check_out_latitude !== null
            || $row->check_out_longitude !== null;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTimesheetRow(UserTimeAttendance $row, int $parentId, int $dutyTimeId): array
    {
        $checkedIn = $this->isCheckedIn($row);
        $checkedOut = $this->isCheckedOut($row);
        $dateStr = $row->attendance_date instanceof \Carbon\Carbon
            ? $row->attendance_date->format('Y-m-d')
            : (string) $row->attendance_date;
        $fromHi = $row->time_start ? substr((string) $row->time_start, 0, 5) : null;
        $flags = $this->attendanceFlagsForSerializedItem(
            $checkedIn,
            $row->check_in_at,
            Carbon::now('Asia/Bangkok'),
            $dateStr,
            $parentId,
            $dutyTimeId,
            $fromHi,
            $fromHi,
            $row->time_end ? substr((string) $row->time_end, 0, 5) : null,
            $row->user,
            $row->clientLocation
        );

        return array_merge([
            'kind' => 'timesheet',
            'user_time_attendance_id' => $row->id,
            'client_user_assignment_id' => null,
            'client_name' => $row->clientUser?->name ?? '-',
            'location_label' => $row->clientLocation
                ? ($row->clientLocation->site_name ?: $row->clientLocation->location)
                : '-',
            'time_start' => $row->time_start ? substr((string) $row->time_start, 0, 5) : null,
            'time_end' => $row->time_end ? substr((string) $row->time_end, 0, 5) : null,
            'checked_in' => $checkedIn,
            'checked_out' => $checkedOut,
            'can_start' => false,
            'check_in_photo_url' => $row->check_in_photo
                ? asset('storage/' . self::UPLOAD_DIR . '/' . $row->check_in_photo)
                : null,
            'check_out_photo_url' => $row->check_out_photo
                ? asset('storage/' . self::UPLOAD_DIR . '/' . $row->check_out_photo)
                : null,
            'check_in_at' => $row->check_in_at?->toIso8601String(),
            'check_out_at' => $row->check_out_at?->toIso8601String(),
            'is_late' => $flags['is_late'],
            'is_absent' => $flags['is_absent'],
            'is_holiday' => HolidayCatalog::isHoliday($dateStr, $parentId),
        ], $this->siteMetaFromLocation($row->clientLocation));
    }

    /**
     * สอดคล้อง AttendanceController / NotifyLateAbsentLineCommand:
     * - ยังไม่เช็คอิน: มาสาย = late_notify <= เวลาปัจจุบัน < absent_notify; ขาด = เวลาปัจจุบัน >= absent_notify
     * - เช็คอินแล้ว: มาสาย = เวลาเช็คอิน >= late_notify
     *
     * @return array{is_late: bool, is_absent: bool}
     */
    private function attendanceFlagsForSerializedItem(
        bool $checkedIn,
        ?Carbon $checkInAt,
        Carbon $nowBangkok,
        string $attendanceDateYmd,
        int $parentId,
        int $dutyTimeId,
        ?string $fromTimeForNotifyLookup,
        ?string $timeStartHiFallback,
        ?string $timeEndHiFallback,
        ?object $actorUser = null,
        ?ClientLocation $location = null
    ): array {
        // TOR SYS-05b: วันหยุด (ออฟฟิศหยุด/หน้างานปิด/ไม่ยกเว้นตำแหน่ง) — ไม่คิดสาย-ขาด
        if (HolidayPolicy::isNonWorkingDay($actorUser, $attendanceDateYmd, $location, $parentId)) {
            return ['is_late' => false, 'is_absent' => false];
        }

        $notify = GeneralSettingShiftNotification::getNotifyTimesForDutyTime(
            $dutyTimeId > 0 ? $dutyTimeId : 0,
            $parentId,
            $fromTimeForNotifyLookup
        );
        $lateN = GeneralSettingShiftNotification::normalizeTime($notify['late_notify'] ?? '');
        $absentN = GeneralSettingShiftNotification::normalizeTime($notify['absent_notify'] ?? '');

        if ($lateN !== '' && $absentN !== '') {
            return $this->attendanceFlagsFromNotifyTimes($checkedIn, $checkInAt, $nowBangkok, $lateN, $absentN);
        }

        return $this->attendanceFlagsFallbackFromShiftTimes(
            $checkedIn,
            $timeStartHiFallback,
            $timeEndHiFallback,
            $checkInAt,
            $nowBangkok,
            $attendanceDateYmd
        );
    }

    /**
     * @return array{is_late: bool, is_absent: bool}
     */
    private function attendanceFlagsFromNotifyTimes(
        bool $checkedIn,
        ?Carbon $checkInAt,
        Carbon $nowBangkok,
        string $lateNotifyHi,
        string $absentNotifyHi
    ): array {
        if ($checkedIn) {
            if (!$checkInAt) {
                return ['is_late' => false, 'is_absent' => false];
            }
            $checkHi = GeneralSettingShiftNotification::normalizeTime(
                $checkInAt->copy()->timezone('Asia/Bangkok')->format('H:i')
            );

            return [
                'is_late' => $checkHi >= $lateNotifyHi,
                'is_absent' => false,
            ];
        }

        $compareHi = GeneralSettingShiftNotification::normalizeTime($nowBangkok->format('H:i'));
        $isAbsent = $compareHi >= $absentNotifyHi;
        $isLate = !$isAbsent && $compareHi >= $lateNotifyHi;

        return ['is_late' => $isLate, 'is_absent' => $isAbsent];
    }

    /**
     * เมื่อไม่มี late_notify/absent_notify ใช้ logic เดิม (grace + เลิกกะ)
     *
     * @return array{is_late: bool, is_absent: bool}
     */
    private function attendanceFlagsFallbackFromShiftTimes(
        bool $checkedIn,
        ?string $timeStartHi,
        ?string $timeEndHi,
        ?Carbon $checkInAt,
        Carbon $nowBangkok,
        string $attendanceDateYmd
    ): array {
        $isLate = false;
        $isAbsent = false;

        if ($checkedIn) {
            if ($checkInAt && $timeStartHi) {
                $grace = max(0, (int) config('attendance.late_grace_minutes', 5));
                try {
                    $scheduledStart = Carbon::parse(
                        $attendanceDateYmd . ' ' . $this->ensureHmsTime($timeStartHi),
                        'Asia/Bangkok'
                    );
                    $ci = $checkInAt->copy()->timezone('Asia/Bangkok');
                    $isLate = $ci->gt($scheduledStart->copy()->addMinutes($grace));
                } catch (\Throwable) {
                    $isLate = false;
                }
            }
        } else {
            if ($timeEndHi && $timeStartHi && $this->timeHiToMinutes($timeEndHi) < $this->timeHiToMinutes($timeStartHi)) {
                return ['is_late' => false, 'is_absent' => false];
            }
            if ($timeEndHi) {
                try {
                    $scheduledEnd = Carbon::parse(
                        $attendanceDateYmd . ' ' . $this->ensureHmsTime($timeEndHi),
                        'Asia/Bangkok'
                    );
                    $isAbsent = $nowBangkok->gt($scheduledEnd);
                } catch (\Throwable) {
                    $isAbsent = false;
                }
            }
        }

        return ['is_late' => $isLate, 'is_absent' => $isAbsent];
    }

    private function resolveDutyTimeIdForAttendanceRow(UserTimeAttendance $row, int $parentId): int
    {
        $dateStr = $row->attendance_date instanceof \Carbon\Carbon
            ? $row->attendance_date->format('Y-m-d')
            : (string) $row->attendance_date;

        $asg = ClientUserAssignment::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $row->user_id)
            ->where('client_id', $row->client_id)
            ->where('location', $row->location)
            ->whereDate('start_date', '<=', $dateStr)
            ->whereDate('end_date', '>=', $dateStr)
            ->orderBy('id')
            ->first();

        return $asg ? (int) $asg->duty_time : 0;
    }

    private function ensureHmsTime(string $hiOrHms): string
    {
        $t = trim($hiOrHms);
        if (preg_match('/^\d{2}:\d{2}$/', $t)) {
            return $t . ':00';
        }
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $t)) {
            return $t;
        }

        return '08:30:00';
    }

    private function timeHiToMinutes(string $hi): int
    {
        $parts = explode(':', $this->ensureHmsTime($hi));

        return ((int) ($parts[0] ?? 0)) * 60 + (int) ($parts[1] ?? 0);
    }

    /**
     * @return array{site_latitude: float|null, site_longitude: float|null, site_radius: int|null}
     */
    private function siteMetaFromLocation(?ClientLocation $loc): array
    {
        if (!$loc) {
            return ['site_latitude' => null, 'site_longitude' => null, 'site_radius' => null];
        }

        return [
            'site_latitude' => $loc->latitude !== null ? (float) $loc->latitude : null,
            'site_longitude' => $loc->longitude !== null ? (float) $loc->longitude : null,
            'site_radius' => $loc->radius !== null ? (int) $loc->radius : null,
        ];
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    private function resolveDutyTimesForToday(int $dutyTimeId): array
    {
        if ($dutyTimeId <= 0) {
            return ['08:30:00', '17:30:00'];
        }

        $duty = DutyTime::with('workingTime')->find($dutyTimeId);
        if (!$duty || $duty->workingTime->isEmpty()) {
            return ['08:30:00', '17:30:00'];
        }

        $dayName = Carbon::now('Asia/Bangkok')->format('l');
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

    private function assertGeofenceIfConfigured(?ClientLocation $loc, float $lat, float $lng): void
    {
        if (!$loc || $loc->latitude === null || $loc->longitude === null) {
            return;
        }
        if ($loc->radius === null || (int) $loc->radius <= 0) {
            return;
        }

        $targetLat = (float) $loc->latitude;
        $targetLng = (float) $loc->longitude;
        $radiusMeters = (int) $loc->radius;
        $distanceMeters = $this->haversineDistanceMeters($lat, $lng, $targetLat, $targetLng);
        if ($distanceMeters > $radiusMeters) {
            throw ValidationException::withMessages([
                'latitude' => [__('You are outside the allowed check-in radius.') . ' ' . round($distanceMeters) . 'm / ' . $radiusMeters . 'm'],
            ]);
        }
    }

    private function haversineDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function storePhoto(UploadedFile $file): string
    {
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $name = Str::uuid()->toString() . '.' . $ext;
        $file->storeAs(self::UPLOAD_DIR, $name, 'public');
        \App\Jobs\OptimizeCheckInPhoto::dispatch('public', self::UPLOAD_DIR . '/' . $name);

        return $name;
    }
}
