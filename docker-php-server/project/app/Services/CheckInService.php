<?php

namespace App\Services;

use App\Models\CheckInLocationLineupPhoto;
use App\Models\CheckInRecord;
use App\Models\GeneralSettingShiftNotification;
use App\Repositories\CheckInRecordRepository;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CheckInService
{
    public function __construct(
        protected CheckInRecordRepository $recordRepository,
        protected CheckInLocationService $locationService
    ) {
    }

    public function getLocationsForCheckIn(int $parentId, ?int $userId = null): Collection
    {
        if ($userId !== null) {
            return $this->locationService->getLocationsForUser($parentId, $userId, true);
        }
        return $this->locationService->getLocations($parentId, true);
    }

    public function performCheckIn(
        int $locationId,
        int $userId,
        int $parentId,
        float $latitude,
        float $longitude,
        ?string $notes = null
    ): CheckInRecord {
        $location = $this->locationService->findLocation($locationId, $parentId);

        if (!$location) {
            throw ValidationException::withMessages([
                'location' => [__('Location not found.')],
            ]);
        }

        if (!$location->is_active) {
            throw ValidationException::withMessages([
                'location' => [__('This location is not available for check-in.')],
            ]);
        }

        if (!$this->locationService->userMayCheckInAtLocation($location, $userId)) {
            throw ValidationException::withMessages([
                'location' => [__('You are not assigned to this location.')],
            ]);
        }

        $targetLat = (float) $location->latitude;
        $targetLng = (float) $location->longitude;
        $radiusMeters = (int) $location->radius;

        $distanceMeters = CheckInLocationService::haversineDistance($latitude, $longitude, $targetLat, $targetLng);

        if ($distanceMeters > $radiusMeters) {
            throw ValidationException::withMessages([
                'location' => [
                    __('You are outside the allowed check-in radius.') . ' ' .
                    round($distanceMeters) . 'm / ' . $radiusMeters . 'm',
                ],
            ]);
        }

        if ($this->recordRepository->hasCheckedInToday($locationId, $userId)) {
            throw ValidationException::withMessages([
                'location' => [__('You have already checked in at this location today.')],
            ]);
        }

        $now = Carbon::now('Asia/Bangkok');

        return $this->recordRepository->create([
            'parent_id' => $parentId,
            'check_in_location_id' => $locationId,
            'user_id' => $userId,
            'check_in_date' => $now->toDateString(),
            'check_in_time' => $now->format('H:i:s'),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'notes' => $notes,
        ]);
    }

    public function getRecords(int $parentId, string $dateFrom, string $dateTo): Collection
    {
        return $this->recordRepository->getRecordsByParentAndDate($parentId, $dateFrom, $dateTo);
    }

    public function getTodayRecordsByUser(int $userId): Collection
    {
        $today = Carbon::now()->toDateString();

        return $this->recordRepository->getRecordsByUserAndDate($userId, $today);
    }

    public function deleteRecord(int $recordId, int $parentId): bool
    {
        $record = $this->recordRepository->findById($recordId, $parentId);

        if (!$record) {
            return false;
        }

        return $this->recordRepository->delete($record);
    }

    /**
     * ผู้ที่คาดว่าต้องเช็คอินต่อจุด: รายชื่อจาก pivot + หัวหน้าชุด + รองหัวหน้าชุด (ไม่นับ user ซ้ำ)
     *
     * @return Collection<int, object{location_name: string, members: Collection<int, object{user_id: int, user_name: string}>}>
     */
    private function getExpectedCheckInMembersByLocation(int $parentId): Collection
    {
        $locations = DB::table('check_in_locations')
            ->where('parent_id', $parentId)
            ->where('is_active', true)
            ->get(['id', 'name', 'team_leader_user_id', 'deputy_team_leader_user_id']);

        $pivotGrouped = DB::table('check_in_location_user')
            ->join('users', 'users.id', '=', 'check_in_location_user.user_id')
            ->where('check_in_location_user.parent_id', $parentId)
            ->select('check_in_location_id', 'users.id as user_id', 'users.name as user_name')
            ->get()
            ->groupBy('check_in_location_id');

        $extraIds = [];
        foreach ($locations as $loc) {
            if ($loc->team_leader_user_id) {
                $extraIds[] = (int) $loc->team_leader_user_id;
            }
            if ($loc->deputy_team_leader_user_id) {
                $extraIds[] = (int) $loc->deputy_team_leader_user_id;
            }
        }
        $extraIds = array_values(array_unique(array_filter($extraIds)));
        $namesById = $extraIds === []
            ? []
            : DB::table('users')->whereIn('id', $extraIds)->pluck('name', 'id')->all();

        $out = collect();
        foreach ($locations as $loc) {
            $lid = (int) $loc->id;
            $seen = [];
            $members = collect();

            foreach ($pivotGrouped->get($lid, collect()) as $row) {
                $uid = (int) $row->user_id;
                if (isset($seen[$uid])) {
                    continue;
                }
                $seen[$uid] = true;
                $members->push((object) [
                    'user_id' => $uid,
                    'user_name' => $row->user_name ?? __('Unknown'),
                ]);
            }

            foreach ([$loc->team_leader_user_id, $loc->deputy_team_leader_user_id] as $rawUid) {
                if (!$rawUid) {
                    continue;
                }
                $uid = (int) $rawUid;
                if (isset($seen[$uid])) {
                    continue;
                }
                $seen[$uid] = true;
                $members->push((object) [
                    'user_id' => $uid,
                    'user_name' => $namesById[$uid] ?? __('Unknown'),
                ]);
            }

            $out->put($lid, (object) [
                'location_name' => $loc->name ?? '-',
                'members' => $members,
            ]);
        }

        return $out;
    }

    /**
     * คนที่ต้องเช็คอินที่สถานที่ (รวมหัวหน้า/รอง) แต่ยังไม่เช็คอินในวันที่กำหนด (สำหรับ Tracking)
     */
    public function getMissingCheckIns(int $parentId, string $date): Collection
    {
        $byLoc = $this->getExpectedCheckInMembersByLocation($parentId);

        $checkedInPairs = DB::table('check_in_records')
            ->where('parent_id', $parentId)
            ->where('check_in_date', $date)
            ->get()
            ->map(fn ($r) => $r->check_in_location_id . '_' . $r->user_id)
            ->flip()
            ->all();

        $list = collect();
        foreach ($byLoc as $lid => $pack) {
            $locationName = $pack->location_name;
            foreach ($pack->members as $m) {
                $key = $lid . '_' . $m->user_id;
                if (isset($checkedInPairs[$key])) {
                    continue;
                }
                $list->push((object) [
                    'user_id' => $m->user_id,
                    'user_name' => $m->user_name,
                    'location_id' => $lid,
                    'location_name' => $locationName,
                ]);
            }
        }

        return $list;
    }

    /**
     * แถวสำหรับหน้า Tracking: missing + late (เช็คอินหลัง lineup_notify จาก general_setting_shift_notifications / fallback เช้า)
     *
     * @return Collection<int, object{user_id:int,user_name:string,location_id:int,location_name:string,status:string,check_in_time:?string,lineup_cutoff:?string}>
     */
    public function getCheckInTrackingDetailRows(int $parentId, string $date): Collection
    {
        $late = $this->collectLateAssignedCheckIns($parentId, $date);
        $missing = $this->getMissingCheckIns($parentId, $date);

        $rows = collect();
        foreach ($missing as $r) {
            $rows->push((object) [
                'user_id' => $r->user_id,
                'user_name' => $r->user_name,
                'location_id' => $r->location_id,
                'location_name' => $r->location_name,
                'status' => 'missing',
                'check_in_time' => null,
                'lineup_cutoff' => null,
            ]);
        }
        foreach ($late as $r) {
            $rows->push($r);
        }

        return $rows;
    }

    /**
     * เช็คอินแล้วแต่หลัง lineup_notify ของกะ (duty จาก scheduling วันนั้น — ไม่มีกะใช้ cutoff เช้าจาก general settings)
     *
     * @return Collection<int, object>
     */
    private function collectLateAssignedCheckIns(int $parentId, string $date): Collection
    {
        $byLoc = $this->getExpectedCheckInMembersByLocation($parentId);
        $assignedByKey = collect();
        foreach ($byLoc as $lid => $pack) {
            foreach ($pack->members as $m) {
                $assignedByKey->put($lid . '_' . $m->user_id, (object) [
                    'user_id' => $m->user_id,
                    'user_name' => $m->user_name,
                    'check_in_location_id' => $lid,
                    'location_name' => $pack->location_name,
                ]);
            }
        }

        $records = DB::table('check_in_records')
            ->where('parent_id', $parentId)
            ->where('check_in_date', $date)
            ->get(['user_id', 'check_in_location_id', 'check_in_time']);

        $dayName = Carbon::parse($date)->locale('en')->dayName;
        $dutyByGuard = $this->buildGuardDutyContextForDate($parentId, $date, $dayName);

        $lateList = collect();
        foreach ($records as $rec) {
            $key = $rec->check_in_location_id . '_' . $rec->user_id;
            if (!$assignedByKey->has($key)) {
                continue;
            }
            $meta = $assignedByKey[$key];
            $ctx = $dutyByGuard[(int) $rec->user_id] ?? null;
            $fromTimeHi = $ctx['from_time_hi'] ?? '08:00';
            $dutyTimeId = (int) ($ctx['duty_time_id'] ?? 0);

            $notify = GeneralSettingShiftNotification::getNotifyTimesForDutyTime(
                $dutyTimeId > 0 ? $dutyTimeId : 0,
                $parentId,
                $fromTimeHi
            );
            $lineupN = GeneralSettingShiftNotification::normalizeTime($notify['lineup_notify'] ?? '');
            if ($lineupN === '') {
                continue;
            }

            $checkHi = GeneralSettingShiftNotification::normalizeTime(substr((string) $rec->check_in_time, 0, 8));
            if ($checkHi === '' || strcmp($checkHi, $lineupN) <= 0) {
                continue;
            }

            $lateList->push((object) [
                'user_id' => (int) $rec->user_id,
                'user_name' => $meta->user_name ?? __('Unknown'),
                'location_id' => (int) $rec->check_in_location_id,
                'location_name' => $meta->location_name ?? '-',
                'status' => 'late',
                'check_in_time' => $checkHi,
                'lineup_cutoff' => $lineupN,
            ]);
        }

        return $lateList;
    }

    /**
     * guard_id แรกตามเวลาเริ่มกะ (จาก scheduling + duty_working_times วันนั้น)
     *
     * @return array<int, array{duty_time_id: int, from_time_hi: string}>
     */
    private function buildGuardDutyContextForDate(int $parentId, string $date, string $dayName): array
    {
        $rows = DB::table('schedulings')
            ->join('duty_working_times', function ($join) use ($dayName, $parentId) {
                $join->on('duty_working_times.duty_time_id', '=', 'schedulings.duty_time')
                    ->where('duty_working_times.day', '=', $dayName)
                    ->where('duty_working_times.parent_id', '=', (string) $parentId);
            })
            ->where('schedulings.parent_id', $parentId)
            ->where('schedulings.start_date', '<=', $date)
            ->where('schedulings.end_date', '>=', $date)
            ->whereNotNull('duty_working_times.from_time')
            ->where('duty_working_times.from_time', '!=', '')
            ->orderBy('duty_working_times.from_time')
            ->select('schedulings.guard_id', 'schedulings.duty_time', 'duty_working_times.from_time')
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $gid = (int) $r->guard_id;
            if (!isset($map[$gid])) {
                $map[$gid] = [
                    'duty_time_id' => (int) $r->duty_time,
                    'from_time_hi' => substr((string) $r->from_time, 0, 5),
                ];
            }
        }

        return $map;
    }

    /**
     * ยอดรวมต่อสถานที่: จำนวนคนที่ assign, จำนวนที่เช็คอินแล้ว (สำหรับหน้า Tracking)
     *
     * @param  Collection<int, object>|null  $precalcLateRows  ผลจาก collectLateAssignedCheckIns เพื่อไม่ query ซ้ำ
     */
    public function getLocationTotals(int $parentId, string $date, ?Collection $precalcLateRows = null): Collection
    {
        $locations = DB::table('check_in_locations')
            ->where('parent_id', $parentId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        $expectedByLoc = $this->getExpectedCheckInMembersByLocation($parentId);

        $checkedUserIdsByLoc = [];
        $records = DB::table('check_in_records')
            ->where('parent_id', $parentId)
            ->where('check_in_date', $date)
            ->get(['check_in_location_id', 'user_id']);
        foreach ($records as $r) {
            $lid = (int) $r->check_in_location_id;
            $uid = (int) $r->user_id;
            $checkedUserIdsByLoc[$lid][$uid] = true;
        }

        $lateRows = $precalcLateRows ?? $this->collectLateAssignedCheckIns($parentId, $date);
        $lateByLocation = $lateRows->groupBy('location_id')->map(fn ($g) => $g->count());

        return $locations->map(function ($loc) use ($expectedByLoc, $checkedUserIdsByLoc, $lateByLocation) {
            $lid = (int) $loc->id;
            $pack = $expectedByLoc->get($lid);
            $memberIds = $pack ? $pack->members->pluck('user_id')->all() : [];
            $totalAssigned = count($memberIds);
            $checkedSet = $checkedUserIdsByLoc[$lid] ?? [];
            $checkedIn = 0;
            foreach ($memberIds as $uid) {
                if (isset($checkedSet[$uid])) {
                    $checkedIn++;
                }
            }

            return (object) [
                'location_id' => $loc->id,
                'location_name' => $loc->name,
                'total_assigned' => $totalAssigned,
                'checked_in_count' => $checkedIn,
                'missing_count' => max(0, $totalAssigned - $checkedIn),
                'late_count' => (int) ($lateByLocation[$lid] ?? 0),
            ];
        });
    }

    /**
     * ภาพรวมแถวต่อจุดในวันที่ (หน้า Tracking)
     *
     * @return Collection<int|string, object{photo_url: string, uploaded_by_name: ?string}>
     */
    public function getLineupPhotosByLocationForDate(int $parentId, string $date): Collection
    {
        $rows = CheckInLocationLineupPhoto::query()
            ->where('parent_id', $parentId)
            ->whereDate('check_in_date', $date)
            ->with('uploadedBy')
            ->get();

        return $rows->keyBy('check_in_location_id')->map(function (CheckInLocationLineupPhoto $row) {
            return (object) [
                'photo_url' => asset('storage/' . $row->photo_path),
                'uploaded_by_name' => $row->uploadedBy?->name,
            ];
        });
    }

    /**
     * รายชื่อผู้ที่ต้องเช็คอินต่อจุด (รวมหัวหน้า/รอง) + สถานะ (ตรงเวลา / มาสาย / ยังไม่เช็ค) สำหรับคนรับผิดชอบจุด — เกณฑ์มาสาย = หลัง lineup_notify
     *
     * @param  list<int>  $locationIds
     * @return Collection<int, array{location_id: int, location_name: string, members: list<array<string, mixed>}>
     */
    public function getResponsibleLocationsMemberBreakdown(int $parentId, string $date, array $locationIds): Collection
    {
        $locationIds = array_values(array_unique(array_map('intval', $locationIds)));
        if ($locationIds === []) {
            return collect();
        }

        $locations = DB::table('check_in_locations')
            ->where('parent_id', $parentId)
            ->whereIn('id', $locationIds)
            ->get(['id', 'name'])
            ->keyBy('id');

        $expectedByLoc = $this->getExpectedCheckInMembersByLocation($parentId);

        $records = DB::table('check_in_records')
            ->where('parent_id', $parentId)
            ->where('check_in_date', $date)
            ->whereIn('check_in_location_id', $locationIds)
            ->get(['user_id', 'check_in_location_id', 'check_in_time']);

        $recordByPair = $records->keyBy(fn ($r) => $r->check_in_location_id . '_' . $r->user_id);

        $dayName = Carbon::parse($date)->locale('en')->dayName;
        $dutyByGuard = $this->buildGuardDutyContextForDate($parentId, $date, $dayName);

        $grouped = [];
        foreach ($locationIds as $lid) {
            $grouped[$lid] = [];
        }

        foreach ($locationIds as $lid) {
            $pack = $expectedByLoc->get($lid);
            if (!$pack) {
                continue;
            }
            foreach ($pack->members as $row) {
                $uid = (int) $row->user_id;
                $key = $lid . '_' . $uid;
                $rec = $recordByPair->get($key);

                if ($rec === null) {
                    $grouped[$lid][] = [
                        'user_id' => $uid,
                        'user_name' => $row->user_name ?? '',
                        'status' => 'missing',
                        'check_in_time' => null,
                        'lineup_cutoff' => null,
                    ];

                    continue;
                }

                $ctx = $dutyByGuard[$uid] ?? null;
                $fromTimeHi = $ctx['from_time_hi'] ?? '08:00';
                $dutyTimeId = (int) ($ctx['duty_time_id'] ?? 0);
                $notify = GeneralSettingShiftNotification::getNotifyTimesForDutyTime(
                    $dutyTimeId > 0 ? $dutyTimeId : 0,
                    $parentId,
                    $fromTimeHi
                );
                $lineupN = GeneralSettingShiftNotification::normalizeTime($notify['lineup_notify'] ?? '');
                $checkHi = GeneralSettingShiftNotification::normalizeTime(substr((string) $rec->check_in_time, 0, 8));

                if ($lineupN === '' || $checkHi === '' || strcmp($checkHi, $lineupN) <= 0) {
                    $grouped[$lid][] = [
                        'user_id' => $uid,
                        'user_name' => $row->user_name ?? '',
                        'status' => 'checked_on_time',
                        'check_in_time' => $checkHi !== '' ? $checkHi : null,
                        'lineup_cutoff' => $lineupN !== '' ? $lineupN : null,
                    ];
                } else {
                    $grouped[$lid][] = [
                        'user_id' => $uid,
                        'user_name' => $row->user_name ?? '',
                        'status' => 'checked_late',
                        'check_in_time' => $checkHi,
                        'lineup_cutoff' => $lineupN,
                    ];
                }
            }
        }

        $out = collect();
        foreach ($locationIds as $lid) {
            if (!$locations->has($lid)) {
                continue;
            }
            $members = $grouped[$lid] ?? [];
            usort($members, function ($a, $b) {
                $order = ['checked_on_time' => 0, 'checked_late' => 1, 'missing' => 2];
                $da = $order[$a['status']] ?? 9;
                $db = $order[$b['status']] ?? 9;
                if ($da !== $db) {
                    return $da <=> $db;
                }

                return strcmp((string) $a['user_name'], (string) $b['user_name']);
            });
            $out->push([
                'location_id' => $lid,
                'location_name' => $locations[$lid]->name ?? '-',
                'members' => $members,
            ]);
        }

        return $out;
    }

    /**
     * สถานะล็อกเช็คอินรปภ.: เปิดได้เมื่อถึงเวลา 1 ชม. ก่อน lineup_notify (สอดคล้อง tracking)
     *
     * @return array{gate_applies: bool, locked: bool, lineup_notify: ?string, unlock_at: ?string, lineup_at: ?string}
     */
    public function getCheckInLineupGateState(int $parentId, int $userId, ?string $date = null): array
    {
        $empty = [
            'gate_applies' => false,
            'locked' => false,
            'lineup_notify' => null,
            'unlock_at' => null,
            'lineup_at' => null,
        ];

        $date = $date ?? Carbon::now('Asia/Bangkok')->toDateString();
        $dayName = Carbon::parse($date)->locale('en')->dayName;
        $dutyByGuard = $this->buildGuardDutyContextForDate($parentId, $date, $dayName);
        $ctx = $dutyByGuard[$userId] ?? null;
        $fromTimeHi = $ctx['from_time_hi'] ?? '08:00';
        $dutyTimeId = (int) ($ctx['duty_time_id'] ?? 0);

        $notify = GeneralSettingShiftNotification::getNotifyTimesForDutyTime(
            $dutyTimeId > 0 ? $dutyTimeId : 0,
            $parentId,
            $fromTimeHi
        );
        $lineupN = GeneralSettingShiftNotification::normalizeTime($notify['lineup_notify'] ?? '');
        if ($lineupN === '') {
            return $empty;
        }

        try {
            $lineupAt = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} {$lineupN}:00", 'Asia/Bangkok');
        } catch (\Throwable) {
            return $empty;
        }

        $unlockAt = $lineupAt->copy()->subHour();
        $now = Carbon::now('Asia/Bangkok');

        return [
            'gate_applies' => true,
            'locked' => $now->lt($unlockAt),
            'lineup_notify' => $lineupN,
            'unlock_at' => $unlockAt->toIso8601String(),
            'lineup_at' => $lineupAt->toIso8601String(),
        ];
    }

    /**
     * รปภ. — ห้ามเช็คอินจนกว่าจะถึง 1 ชม. ก่อน lineup_notify
     */
    public function assertSecurityGuardCheckInLineupWindow(int $parentId, int $userId): void
    {
        $state = $this->getCheckInLineupGateState($parentId, $userId);
        if (!$state['gate_applies']) {
            return;
        }
        if (!$state['locked']) {
            return;
        }

        throw ValidationException::withMessages([
            'location' => [__('Check-in is available from 1 hour before lineup time.')],
        ]);
    }

    /**
     * @param  array<int>  $locationIds
     * @return Collection<string|int, CheckInLocationLineupPhoto>
     */
    public function getTodayLineupPhotosForLocations(int $parentId, string $date, array $locationIds): Collection
    {
        if ($locationIds === []) {
            return collect();
        }

        return CheckInLocationLineupPhoto::query()
            ->with('uploadedBy')
            ->where('parent_id', $parentId)
            ->where('check_in_date', $date)
            ->whereIn('check_in_location_id', $locationIds)
            ->get()
            ->keyBy('check_in_location_id');
    }

    /**
     * อัปโหลดภาพรวมแถว — เฉพาะหัวหน้าชุดหรือรองหัวหน้าชุด (ไม่บังคับ GPS)
     */
    public function storeLineupPhoto(int $parentId, int $userId, int $locationId, UploadedFile $file): CheckInLocationLineupPhoto
    {
        $location = $this->locationService->findLocation($locationId, $parentId);
        if (! $location || ! $location->is_active) {
            throw ValidationException::withMessages([
                'photo' => [__('Location not found.')],
            ]);
        }
        if (! $this->locationService->isUserLineupHead($location, $userId)) {
            throw ValidationException::withMessages([
                'photo' => [__('Only the team leader or deputy can upload the lineup photo.')],
            ]);
        }

        $date = Carbon::now('Asia/Bangkok')->toDateString();

        $existing = CheckInLocationLineupPhoto::query()
            ->where('check_in_location_id', $locationId)
            ->where('check_in_date', $date)
            ->first();

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }
        $filename = 'lineup_' . $locationId . '_' . str_replace('-', '', $date) . '_' . $userId . '_' . time() . '.' . $ext;
        $path = $file->storeAs('upload/check_in_lineup', $filename, 'public');

        if ($path === false) {
            throw ValidationException::withMessages([
                'photo' => [__('Could not store the file.')],
            ]);
        }

        \App\Jobs\OptimizeCheckInPhoto::dispatch('public', $path);

        if ($existing && $existing->photo_path && Storage::disk('public')->exists($existing->photo_path)) {
            Storage::disk('public')->delete($existing->photo_path);
        }

        $row = CheckInLocationLineupPhoto::updateOrCreate(
            [
                'check_in_location_id' => $locationId,
                'check_in_date' => $date,
            ],
            [
                'parent_id' => $parentId,
                'uploaded_by_user_id' => $userId,
                'photo_path' => $path,
            ]
        );
        $row->load('uploadedBy');

        return $row;
    }
}
