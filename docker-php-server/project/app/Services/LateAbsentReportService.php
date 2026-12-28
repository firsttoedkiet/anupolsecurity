<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\GeneralSetting;
use App\Models\GeneralSettingShiftNotification;
use App\Models\User;
use App\Repositories\LateAbsentReportRepository;
use App\Support\HolidayCatalog;
use App\Support\HolidayPolicy;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class LateAbsentReportService
{
    public function __construct(
        protected LateAbsentReportRepository $repository,
        protected SchedulingReplacementRowService $schedulingReplacementRowService,
        protected AttendanceFineService $attendanceFineService
    ) {
    }

    /**
     * @param  array{date?: string, client?: int, duty_time?: int}  $filters
     * @return array{lateList: Collection, absentList: Collection, lateCheckInList: Collection, earlyCheckoutList: Collection, today: string}
     */
    public function buildPageData(int $parentId, array $filters, User $user): array
    {
        $today = ! empty($filters['date']) ? $filters['date'] : Carbon::now()->toDateString();
        $dayName = Carbon::parse($today)->locale('en')->dayName;

        $checkedInWithFines = $this->listCheckedInAttendancesWithResolvedFines(
            $parentId,
            $today,
            $dayName,
            $filters,
            $user
        );

        return [
            'lateList' => $this->getLateList($parentId, $today, $dayName, $filters, $user),
            'absentList' => $this->getAbsentList($parentId, $today, $dayName, $filters, $user),
            'lateCheckInList' => $this->filterRowsByLateFine($checkedInWithFines),
            'earlyCheckoutList' => $this->filterRowsByEarlyCheckoutFine($checkedInWithFines),
            'today' => $today,
            'holidayName' => HolidayCatalog::name($today, $parentId),
        ];
    }

    /**
     * @param  array{date?: string, client?: int, duty_time?: int}  $filters
     */
    public function getLateList(int $parentId, string $today, string $dayName, array $filters, User $user): Collection
    {
        $settings = GeneralSetting::getForParent($parentId);
        $graceMinutes = (int) ($settings['replacement_grace_minutes'] ?? 60);
        $compareTime = $this->getCompareTimeForDate($today);
        $compareHi = $compareTime->format('H:i');

        $rows = $this->repository->listSchedulingsWithoutAttendance(
            $parentId,
            $today,
            $dayName,
            isset($filters['client']) ? (int) $filters['client'] : null,
            $user->type === 'client' ? (int) $user->id : null,
            isset($filters['duty_time']) ? (int) $filters['duty_time'] : null
        );

        $lateList = collect();
        $skippedForGraceWithReplaced = collect();

        foreach ($rows as $row) {
            $notifyTimes = GeneralSettingShiftNotification::getNotifyTimesForDutyTime(
                (int) $row->duty_time,
                $parentId,
                $row->from_time ?? null
            );
            $lateNotify = $this->normalizeNotifyTime($notifyTimes['late_notify'] ?? '');
            $absentNotify = $this->normalizeNotifyTime($notifyTimes['absent_notify'] ?? '');

            if ($lateNotify === '' || $absentNotify === '' || $compareHi < $lateNotify || $compareHi >= $absentNotify) {
                continue;
            }
            // TOR SYS-05b: วันหยุด (หน้างานปิด/ออฟฟิศหยุด) — ไม่นับสาย
            if ($this->rowOnHolidayBreak($row, $today, $parentId)) {
                continue;
            }
            if ($row->is_replacement && $row->replacement_assigned_at) {
                $graceEnd = Carbon::parse($row->replacement_assigned_at, config('app.timezone'))->addMinutes($graceMinutes);
                if ($compareTime->lte($graceEnd)) {
                    if (! empty($row->replaced_guard_id)) {
                        $row->shift_label = $row->duty_name ?? __('Unknown');
                        $skippedForGraceWithReplaced->push($row);
                    }

                    continue;
                }
            }
            $row->shift_label = $row->duty_name ?? __('Unknown');
            $lateList->push($row);
        }

        return $this->schedulingReplacementRowService->injectReplacedGuardRows($lateList, $skippedForGraceWithReplaced);
    }

    /**
     * @param  array{date?: string, client?: int, duty_time?: int}  $filters
     */
    public function getAbsentList(int $parentId, string $today, string $dayName, array $filters, User $user): Collection
    {
        $settings = GeneralSetting::getForParent($parentId);
        $graceMinutes = (int) ($settings['replacement_grace_minutes'] ?? 60);
        $compareTime = $this->getCompareTimeForDate($today);
        $compareHi = $compareTime->format('H:i');

        $rows = $this->repository->listSchedulingsWithoutAttendance(
            $parentId,
            $today,
            $dayName,
            isset($filters['client']) ? (int) $filters['client'] : null,
            $user->type === 'client' ? (int) $user->id : null,
            isset($filters['duty_time']) ? (int) $filters['duty_time'] : null
        );

        $absentList = collect();
        $skippedForGraceWithReplaced = collect();

        foreach ($rows as $row) {
            $notifyTimes = GeneralSettingShiftNotification::getNotifyTimesForDutyTime(
                (int) $row->duty_time,
                $parentId,
                $row->from_time ?? null
            );
            $absentNotify = $this->normalizeNotifyTime($notifyTimes['absent_notify'] ?? '');

            if ($absentNotify === '' || $compareHi < $absentNotify) {
                continue;
            }
            // TOR SYS-05b: วันหยุด (หน้างานปิด/ออฟฟิศหยุด) — ไม่นับขาด
            if ($this->rowOnHolidayBreak($row, $today, $parentId)) {
                continue;
            }
            if ($row->is_replacement && $row->replacement_assigned_at) {
                $graceEnd = Carbon::parse($row->replacement_assigned_at, config('app.timezone'))->addMinutes($graceMinutes);
                if ($compareTime->lte($graceEnd)) {
                    if (! empty($row->replaced_guard_id)) {
                        $row->shift_label = $row->duty_name ?? __('Unknown');
                        $skippedForGraceWithReplaced->push($row);
                    }

                    continue;
                }
            }
            $row->shift_label = $row->duty_name ?? __('Unknown');
            $absentList->push($row);
        }

        return $this->schedulingReplacementRowService->injectReplacedGuardRows($absentList, $skippedForGraceWithReplaced);
    }

    /**
     * @param  array{date?: string, client?: int, duty_time?: int}  $filters
     */
    public function getLateCheckInList(int $parentId, string $today, string $dayName, array $filters, User $user): Collection
    {
        return $this->filterRowsByLateFine(
            $this->listCheckedInAttendancesWithResolvedFines($parentId, $today, $dayName, $filters, $user)
        );
    }

    /**
     * @param  array{date?: string, client?: int, duty_time?: int}  $filters
     */
    public function getEarlyCheckoutList(int $parentId, string $today, string $dayName, array $filters, User $user): Collection
    {
        return $this->filterRowsByEarlyCheckoutFine(
            $this->listCheckedInAttendancesWithResolvedFines($parentId, $today, $dayName, $filters, $user)
        );
    }

    /**
     * @param  array{date?: string, client?: int, duty_time?: int}  $filters
     */
    private function listCheckedInAttendancesWithResolvedFines(
        int $parentId,
        string $today,
        string $dayName,
        array $filters,
        User $user
    ): Collection {
        $rows = $this->repository->listLateCheckInAttendances(
            $parentId,
            $today,
            $dayName,
            isset($filters['client']) ? (int) $filters['client'] : null,
            $user->type === 'client' ? (int) $user->id : null,
            isset($filters['duty_time']) ? (int) $filters['duty_time'] : null
        );

        $attendanceIds = $rows->pluck('attendance_id')->filter()->unique()->values();
        $attendanceModels = Attendance::query()
            ->whereIn('id', $attendanceIds)
            ->get()
            ->keyBy('id');

        return $rows->map(function ($row) use ($parentId, $attendanceModels) {
            $row->shift_label = $row->duty_name ?? __('Unknown');
            $model = $attendanceModels->get($row->attendance_id);
            if ($model) {
                $fineParentId = (int) ($model->parent_id ?: $parentId);
                $fines = $this->attendanceFineService->resolveFinesForAttendance($fineParentId, $model);
                $row->resolved_late_fine = $fines['late_fine'];
                $row->resolved_early_checkout_fine = $fines['early_checkout_fine'];
            } else {
                $row->resolved_late_fine = (float) ($row->late_fine ?? 0);
                $row->resolved_early_checkout_fine = Attendance::hasEarlyCheckoutFineColumn()
                    ? (float) ($row->early_checkout_fine ?? 0)
                    : 0.0;
            }

            return $row;
        })->filter(function ($row) {
            $lateFine = (float) ($row->resolved_late_fine ?? 0);
            $earlyFine = (float) ($row->resolved_early_checkout_fine ?? 0);

            return $lateFine > 0 || $earlyFine > 0;
        })->values();
    }

    private function filterRowsByLateFine(Collection $rows): Collection
    {
        return $rows->filter(function ($row) {
            return (float) ($row->resolved_late_fine ?? 0) > 0;
        })->values();
    }

    private function filterRowsByEarlyCheckoutFine(Collection $rows): Collection
    {
        return $rows->filter(function ($row) {
            return (float) ($row->resolved_early_checkout_fine ?? 0) > 0;
        })->values();
    }

    /**
     * TOR SYS-05b: แถวรายงาน (raw row จาก LateAbsentReportRepository) ตรงกติกาวันหยุดไหม
     * คอลัมน์ site_open_holiday ไม่มี → ตัดสินตาม type (หลัง migrate ก่อน deploy ปลอดภัย)
     */
    private function rowOnHolidayBreak(object $row, string $today, int $parentId): bool
    {
        return HolidayPolicy::isNonWorkingDayRaw(
            (string) ($row->guard_type ?? ''),
            $today,
            isset($row->site_open_holiday) ? (bool) $row->site_open_holiday : null,
            $parentId
        );
    }

    private function normalizeNotifyTime(?string $t): string
    {
        if (empty($t)) {
            return '';
        }
        $parts = explode(':', trim($t));
        $h = str_pad((int) ($parts[0] ?? 0), 2, '0', STR_PAD_LEFT);
        $m = str_pad((int) ($parts[1] ?? 0), 2, '0', STR_PAD_LEFT);

        return $h.':'.$m;
    }

    private function getCompareTimeForDate(string $today): Carbon
    {
        $todayStr = Carbon::parse($today, 'Asia/Bangkok')->toDateString();
        $isToday = ($todayStr === Carbon::now('Asia/Bangkok')->toDateString());
        if ($isToday) {
            return Carbon::now('Asia/Bangkok');
        }
        if (Carbon::parse($todayStr)->lt(Carbon::today())) {
            return Carbon::parse($todayStr.' 23:59:59', 'Asia/Bangkok');
        }

        return Carbon::parse($todayStr.' 00:00:00', 'Asia/Bangkok');
    }
}
