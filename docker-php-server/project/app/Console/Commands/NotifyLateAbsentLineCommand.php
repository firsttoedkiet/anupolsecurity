<?php

namespace App\Console\Commands;

use App\Models\DutyTime;
use App\Models\GeneralSetting;
use App\Models\GeneralSettingShiftNotification;
use App\Services\LineManagementMulticastRecipientService;
use App\Services\LineMessagingService;
use App\Services\LineMessageTemplateService;
use App\Support\HolidayPolicy;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotifyLateAbsentLineCommand extends Command
{
    protected $signature = 'notify:late-absent-line {--force : บังคับส่งทันทีโดยไม่เช็คเวลา (สำหรับทดสอบ)}';

    protected $description = 'ส่งแจ้งเตือน LINE OA หลัก — มาสาย/ขาด/ร่วมแถว (ตามประเภทผู้ใช้ + permission ใน config)';

    public function __construct(
        protected LineMessagingService $lineMessagingService,
        protected LineMessageTemplateService $lineMessageTemplateService,
        protected LineManagementMulticastRecipientService $lineManagementMulticastRecipientService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $now = Carbon::now('Asia/Bangkok');
        $today = $now->toDateString();
        $currentTime = $now->format('H:i');
        $dayName = $now->locale('en')->dayName;
        $force = $this->option('force');

        $parentIds = DB::table('general_settings')->pluck('parent_id');
        $sentLineup = 0;
        $sentLate = 0;
        $sentAbsent = 0;

        foreach ($parentIds as $parentId) {
            $gs = GeneralSetting::where('parent_id', $parentId)->first();
            $dutyTimes = DutyTime::where('parent_id', $parentId)->get();

            foreach ($dutyTimes as $dutyTime) {
                $notifyTimes = $this->getNotifyTimesForDutyTime($dutyTime->id, $parentId, $gs);

                if ($force || $currentTime === $this->normalizeTime($notifyTimes['lineup_notify'] ?? '')) {
                    if ($this->processLineup($parentId, $today, $dayName, $dutyTime->id, $dutyTime->title, $notifyTimes, $gs)) {
                        $sentLineup++;
                    }
                }
                if ($force || $currentTime === $this->normalizeTime($notifyTimes['late_notify'] ?? '')) {
                    if ($this->processLate($parentId, $today, $dayName, $dutyTime->id, $dutyTime->title, $notifyTimes, $gs)) {
                        $sentLate++;
                    }
                }
                if ($force || $currentTime === $this->normalizeTime($notifyTimes['absent_notify'] ?? '')) {
                    if ($this->processAbsent($parentId, $today, $dayName, $dutyTime->id, $dutyTime->title, $notifyTimes, $gs)) {
                        $sentAbsent++;
                    }
                }
            }
        }

        if ($force) {
            $this->info('Force mode: ส่งแจ้งเตือนแล้ว (ถ้ามีข้อมูล)');
        }

        return 0;
    }

    private function getNotifyTimesForDutyTime(int $dutyTimeId, int $parentId, $gsRow): array
    {
        $sn = GeneralSettingShiftNotification::where('duty_time_id', $dutyTimeId)
            ->where('parent_id', $parentId)
            ->first();

        if ($sn) {
            return [
                'lineup_notify' => $sn->lineup_notify,
                'normal_notify' => $sn->normal_notify,
                'late_notify' => $sn->late_notify,
                'absent_notify' => $sn->absent_notify,
            ];
        }

        $firstFrom = DB::table('duty_working_times')
            ->where('duty_time_id', $dutyTimeId)
            ->whereNotNull('from_time')->where('from_time', '!=', '')->min('from_time');
        $isMorning = !$firstFrom || substr($firstFrom, 0, 5) < '12:00';

        $prefix = $isMorning ? 'shift_morning_' : 'shift_night_';

        return [
            'lineup_notify' => $gsRow->{$prefix . 'lineup_notify'} ?? '',
            'normal_notify' => $gsRow->{$prefix . 'normal_notify'} ?? '',
            'late_notify' => $gsRow->{$prefix . 'late_notify'} ?? '',
            'absent_notify' => $gsRow->{$prefix . 'absent_notify'} ?? '',
        ];
    }

    private function normalizeTime(?string $t): string
    {
        if (empty($t)) {
            return '';
        }
        $parts = explode(':', trim($t));
        $h = str_pad((int) ($parts[0] ?? 0), 2, '0', STR_PAD_LEFT);
        $m = str_pad((int) ($parts[1] ?? 0), 2, '0', STR_PAD_LEFT);
        return $h . ':' . $m;
    }

    private function processLineup(int $parentId, string $today, string $dayName, int $dutyTimeId, string $shiftLabel, array $notifyTimes, $gsRow): bool
    {
        $cacheKey = 'late_absent_line_' . $parentId . '_lineup_' . $dutyTimeId . '_' . $today;
        if (!$this->option('force') && cache()->has($cacheKey)) {
            return false;
        }

        $guards = $this->getMissingCheckInGuardsForLineup($parentId, $today, $dayName, $dutyTimeId, $gsRow);
        if ($guards->isEmpty()) {
            return false;
        }

        $this->sendToManagers($parentId, 'lineup', $shiftLabel, $guards);
        if (!$this->option('force')) {
            cache()->put($cacheKey, true, now()->endOfDay());
        }
        return true;
    }

    private function processLate(int $parentId, string $today, string $dayName, int $dutyTimeId, string $shiftLabel, array $notifyTimes, $gsRow): bool
    {
        $cacheKey = 'late_absent_line_' . $parentId . '_late_' . $dutyTimeId . '_' . $today;
        if (!$this->option('force') && cache()->has($cacheKey)) {
            return false;
        }

        $guards = $this->getMissingCheckInGuards($parentId, $today, $dayName, $dutyTimeId, 'late', $notifyTimes, $gsRow);
        if ($guards->isEmpty()) {
            return false;
        }

        $this->sendToManagers($parentId, 'late', $shiftLabel, $guards);
        if (!$this->option('force')) {
            cache()->put($cacheKey, true, now()->endOfDay());
        }
        return true;
    }

    private function processAbsent(int $parentId, string $today, string $dayName, int $dutyTimeId, string $shiftLabel, array $notifyTimes, $gsRow): bool
    {
        $cacheKey = 'late_absent_line_' . $parentId . '_absent_' . $dutyTimeId . '_' . $today;
        if (!$this->option('force') && cache()->has($cacheKey)) {
            return false;
        }

        $guards = $this->getMissingCheckInGuards($parentId, $today, $dayName, $dutyTimeId, 'absent', $notifyTimes, $gsRow);
        if ($guards->isEmpty()) {
            return false;
        }

        $this->sendToManagers($parentId, 'absent', $shiftLabel, $guards);
        if (!$this->option('force')) {
            cache()->put($cacheKey, true, now()->endOfDay());
        }
        return true;
    }

    /**
     * ร่วมแถว = คนที่ assign ที่สถานที่เช็คอิน + มีกะทำงาน (scheduling) ผลัดนั้นวันนี้ แต่ยังไม่เช็คอิน
     * รวมเจ้าหน้าที่บทบาทจาก config(main_oa_line_notice_user_types) ที่ assign ที่สถานที่เช็คอิน + มีกะ ...
     */
    private function getMissingCheckInGuardsForLineup(int $parentId, string $today, string $dayName, int $dutyTimeId, $gsRow): \Illuminate\Support\Collection
    {
        $firstFrom = DB::table('duty_working_times')
            ->where('duty_time_id', $dutyTimeId)
            ->where('parent_id', $parentId)
            ->whereNotNull('from_time')->where('from_time', '!=', '')->min('from_time');
        $isMorning = !$firstFrom || substr($firstFrom, 0, 5) < '12:00';

        // --- security guard: ดึง user ที่มีกะ duty_time นี้ ---
        // TOR SYS-05b: วันหยุด — กรองคนที่ไม่ต้องเข้างานออก (หน้างานปิด/ออฟฟิศหยุด) ไม่ส่ง "ร่วมแถว"
        $shiftRows = DB::table('schedulings')
            ->select(
                'schedulings.guard_id',
                'user_guards.type as guard_type',
                'client_locations.open_on_public_holidays as site_open_holiday'
            )
            ->join('duty_working_times', function ($join) use ($dayName, $parentId, $dutyTimeId) {
                $join->on('duty_working_times.duty_time_id', '=', 'schedulings.duty_time')
                    ->where('duty_working_times.duty_time_id', '=', $dutyTimeId)
                    ->where('duty_working_times.day', '=', $dayName)
                    ->where('duty_working_times.parent_id', '=', $parentId);
            })
            ->leftJoin('users as user_guards', 'user_guards.id', '=', 'schedulings.guard_id')
            ->leftJoin('client_locations', 'client_locations.id', '=', 'schedulings.location')
            ->where('schedulings.parent_id', $parentId)
            ->where('schedulings.duty_time', $dutyTimeId)
            ->where('schedulings.start_date', '<=', $today)
            ->where('schedulings.end_date', '>=', $today)
            ->whereNotNull('duty_working_times.from_time')
            ->where('duty_working_times.from_time', '!=', '')
            ->get();

        $userIdsWithShift = $shiftRows
            ->reject(fn ($row) => HolidayPolicy::isNonWorkingDayRaw(
                (string) ($row->guard_type ?? ''),
                $today,
                isset($row->site_open_holiday) ? (bool) $row->site_open_holiday : null,
                $parentId
            ))
            ->pluck('guard_id')
            ->unique()
            ->all();

        // --- เจ้าหน้าที่บทบาทจาก main_oa (ไม่มีกะ) --- assign แล้ว รวมเฉพาะผลัดเช้า ...
        $mainOaAssigneeIds = [];
        if ($isMorning) {
            $eligibleMainOaUserIds = $this->lineManagementMulticastRecipientService->mainOaEligibleUserIds(
                $parentId,
                LineManagementMulticastRecipientService::MAIN_OA_CONTEXT_SHIFT_ATTENDANCE_LINE
            );
            if ($eligibleMainOaUserIds !== []) {
                $mainOaAssigneeIds = DB::table('check_in_location_user')
                    ->join('check_in_locations', 'check_in_locations.id', '=', 'check_in_location_user.check_in_location_id')
                    ->where('check_in_location_user.parent_id', $parentId)
                    ->where('check_in_locations.parent_id', $parentId)
                    ->where('check_in_locations.is_active', true)
                    ->whereIn('check_in_location_user.user_id', $eligibleMainOaUserIds)
                    ->pluck('check_in_location_user.user_id')
                    ->unique()
                    ->all();
            }
        }

        $allUserIds = array_unique(array_merge($userIdsWithShift, $mainOaAssigneeIds));

        if (empty($allUserIds)) {
            return collect();
        }

        $assigned = DB::table('check_in_location_user')
            ->select(
                'check_in_location_user.user_id',
                'check_in_location_user.check_in_location_id',
                'check_in_locations.name as location_name',
                'users.name as guard_name'
            )
            ->join('check_in_locations', 'check_in_locations.id', '=', 'check_in_location_user.check_in_location_id')
            ->join('users', 'users.id', '=', 'check_in_location_user.user_id')
            ->where('check_in_location_user.parent_id', $parentId)
            ->where('check_in_locations.parent_id', $parentId)
            ->where('check_in_locations.is_active', true)
            ->whereIn('check_in_location_user.user_id', $allUserIds)
            ->get();

        $checkedInPairs = DB::table('check_in_records')
            ->where('parent_id', $parentId)
            ->where('check_in_date', $today)
            ->get()
            ->map(fn ($r) => $r->check_in_location_id . '_' . $r->user_id)
            ->flip()
            ->all();

        $byUser = [];
        foreach ($assigned as $row) {
            $key = $row->check_in_location_id . '_' . $row->user_id;
            if (isset($checkedInPairs[$key])) {
                continue;
            }
            $uid = $row->user_id;
            if (!isset($byUser[$uid])) {
                $byUser[$uid] = (object) [
                    'guard_id' => $uid,
                    'guard_name' => $row->guard_name ?? __('Unknown'),
                    'client_name' => '-',
                    'location_name' => $row->location_name ?? '-',
                    'from_time' => '-',
                ];
            } else {
                $byUser[$uid]->location_name .= ', ' . ($row->location_name ?? '-');
            }
        }

        return collect(array_values($byUser));
    }

    /**
     * - late: late_notify <= ตอนนี้ < absent_notify
     * - absent: ตอนนี้ >= absent_notify
     */
    private function getMissingCheckInGuards(int $parentId, string $today, string $dayName, int $dutyTimeId, string $status, array $notifyTimes, $gsRow): \Illuminate\Support\Collection
    {
        $lateNotify = $this->normalizeTime($notifyTimes['late_notify'] ?? '');
        $absentNotify = $this->normalizeTime($notifyTimes['absent_notify'] ?? '');
        $currentTime = Carbon::now('Asia/Bangkok')->format('H:i');

        $graceMinutes = (int) ($gsRow->replacement_grace_minutes ?? 60);

        $schedulings = DB::table('schedulings')
            ->select(
                'schedulings.id',
                'schedulings.guard_id',
                'schedulings.is_replacement',
                'schedulings.replacement_assigned_at',
                'user_guards.name as guard_name',
                'user_guards.type as guard_type',
                'user_clients.name as client_name',
                'client_locations.site_name',
                'client_locations.location as location_name',
                'client_locations.open_on_public_holidays as site_open_holiday',
                'duty_working_times.from_time'
            )
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'schedulings.client')
            ->leftJoin('client_locations', 'client_locations.id', '=', 'schedulings.location')
            ->join('duty_working_times', function ($join) use ($dayName, $parentId, $dutyTimeId) {
                $join->on('duty_working_times.duty_time_id', '=', 'schedulings.duty_time')
                    ->where('duty_working_times.duty_time_id', '=', $dutyTimeId)
                    ->where('duty_working_times.day', '=', $dayName)
                    ->where('duty_working_times.parent_id', '=', $parentId);
            })
            ->leftJoin('attendances', function ($join) use ($today) {
                $join->on('attendances.guard_id', '=', 'schedulings.guard_id')
                    ->where('attendances.date', '=', $today)
                    ->whereColumn('attendances.parent_id', 'schedulings.parent_id');
            })
            ->leftJoin('users as user_guards', 'user_guards.id', '=', 'schedulings.guard_id')
            ->where('schedulings.parent_id', $parentId)
            ->where('schedulings.duty_time', $dutyTimeId)
            ->where('schedulings.start_date', '<=', $today)
            ->where('schedulings.end_date', '>=', $today)
            ->whereNull('attendances.id')
            ->whereNotNull('duty_working_times.from_time')
            ->where('duty_working_times.from_time', '!=', '')
            ->get();

        $list = collect();
        foreach ($schedulings as $row) {
            // TOR SYS-05b: วันหยุด — เลิกส่ง LINE สาย/ขาด ให้คนที่ต้องหยุดวันนี้
            if (HolidayPolicy::isNonWorkingDayRaw(
                (string) ($row->guard_type ?? ''),
                $today,
                isset($row->site_open_holiday) ? (bool) $row->site_open_holiday : null,
                $parentId
            )) {
                continue;
            }
            if ($status === 'late') {
                if ($lateNotify === '' || $absentNotify === '' || $currentTime < $lateNotify || $currentTime >= $absentNotify) {
                    continue;
                }
            } else {
                if ($absentNotify === '' || $currentTime < $absentNotify) {
                    continue;
                }
            }

            if ($row->is_replacement && $row->replacement_assigned_at) {
                $graceEnd = Carbon::parse($row->replacement_assigned_at, config('app.timezone'))->addMinutes($graceMinutes);
                if (Carbon::now(config('app.timezone'))->lte($graceEnd)) {
                    continue;
                }
            }

            $list->push((object) [
                'guard_id' => $row->guard_id,
                'guard_name' => $row->guard_name ?? __('Unknown'),
                'client_name' => $row->client_name ?? '-',
                'location_name' => $row->site_name ?? $row->location_name ?? '-',
                'from_time' => $row->from_time ? substr($row->from_time, 0, 5) : '-',
            ]);
        }

        return $list->unique('guard_id')->values();
    }

    private function sendToManagers(int $parentId, string $type, string $shiftLabel, \Illuminate\Support\Collection $guards): void
    {
        $lineUserIds = $this->lineManagementMulticastRecipientService->mainOaMulticastLineUserIds(
            $parentId,
            LineManagementMulticastRecipientService::MAIN_OA_CONTEXT_SHIFT_ATTENDANCE_LINE
        );
        if (empty($lineUserIds)) {
            return;
        }

        try {
            $todayFormatted = btDate(Carbon::now('Asia/Bangkok'), 'd/m/Y');
            $message = $type === 'lineup'
                ? $this->lineMessageTemplateService->getLineupNotifyMessage($shiftLabel, $guards, $todayFormatted)
                : $this->lineMessageTemplateService->getLateAbsentNotifyMessage($type, $shiftLabel, $guards, $todayFormatted);
            $this->lineMessagingService->multicast($lineUserIds, $message, 'console:late-absent-notify');
        } catch (\Exception $e) {
            Log::error('Notify Late/Absent LINE Error: ' . $e->getMessage(), [
                'parent_id' => $parentId,
                'type' => $type,
                'shift_label' => $shiftLabel,
            ]);
        }
    }
}
