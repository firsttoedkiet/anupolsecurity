<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\DutyTime;
use App\Models\GeneralSetting;
use App\Models\Scheduling;
use App\Models\SpotCheck;
use App\Models\User;
use App\Services\SpotCheckGuardTodayService;
use App\Services\SpotCheckReportService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class SpotCheckController extends Controller
{
    public function __construct(
        protected SpotCheckReportService $spotCheckReportService,
        protected SpotCheckGuardTodayService $spotCheckGuardTodayService
    ) {
    }

    /**
     * รายงานการตรวจจุด (สำหรับ owner/manager ใน Mobile) แสดงแบบ grouped ประกอบจุดที่เช็คและยังไม่เช็ค
     * Query: date_from, date_to, guard_id, client_location_id, status
     */
    public function managerList(Request $request)
    {
        $user = $request->user();

        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);

        $filters = ['parent_id' => $pid];
        if ($request->filled('date_from')) {
            $filters['date_from'] = $request->date_from;
        }
        if ($request->filled('date_to')) {
            $filters['date_to'] = $request->date_to;
        }
        if ($request->filled('guard_id')) {
            $filters['guard_id'] = (int) $request->guard_id;
        }
        if ($request->filled('client_location_id')) {
            $filters['location_ids'] = [(int) $request->client_location_id];
        }
        if (in_array($request->input('status'), [SpotCheck::STATUS_NORMAL, SpotCheck::STATUS_ABNORMAL])) {
            $filters['status'] = $request->status;
        }

        if ($request->input('mode') === 'site_day') {
            $summaries = $this->spotCheckReportService->getSiteDaySummaries($filters);
            $total = $summaries->count();
            $perPage = min((int) $request->input('per_page', 6), 50);
            $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
            $page = max(1, min((int) $request->input('page', 1), $totalPages));
            $skip = ($page - 1) * $perPage;
            $pageRows = $summaries->slice($skip, $perPage)->values();
            $list = $pageRows->map(function (array $row) {
                return [
                    'key' => $row['client_location_id'].'-'.$row['date'],
                    'client_location_id' => (int) $row['client_location_id'],
                    'date' => $row['date'],
                    'date_display' => $row['date_display'],
                    'site_name' => $row['site_name'],
                    'distinct_points_checked' => (int) $row['distinct_points_checked'],
                    'total_points_on_site' => (int) $row['total_points_on_site'],
                    'total_records' => (int) $row['total_records'],
                    'guard_names' => $row['guard_names'],
                    'guard_count' => (int) $row['guard_count'],
                    'has_abnormal' => (bool) $row['has_abnormal'],
                    'time_range_display' => $row['time_range_display'],
                    'max_round_count' => (int) ($row['max_round_count'] ?? 0),
                ];
            })->values()->all();

            return response()->json([
                'success' => true,
                'data' => $list,
                'pagination' => [
                    'current_page' => $page,
                    'total_pages' => $totalPages,
                    'total' => $total,
                    'per_page' => $perPage,
                ],
                'mode' => 'site_day',
            ], 200);
        }

        $groups = $this->spotCheckReportService->getGroupedReport($filters);

        $perPage = min((int) $request->input('per_page', 6), 50);
        $total = $groups->count();
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
        $page = max(1, min((int) $request->input('page', 1), $totalPages));
        $skip = ($page - 1) * $perPage;
        $pageGroups = $groups->slice($skip, $perPage)->values();

        $list = $pageGroups->map(function ($group) {
            $points = collect($group['points'])->map(function ($point) use ($group) {
                $base = [
                    'sub_site_index' => $point['sub_site_index'],
                    'sub_site_name' => $point['sub_site_name'],
                    'checked' => $point['checked'],
                    'check_count' => $point['check_count'] ?? 0,
                ];
                $allChecks = $point['all_spot_checks'] ?? [];
                $rounds = [];
                $cnt = count($allChecks);
                for ($r = 1; $r <= $cnt; $r++) {
                    $idx = $cnt - $r;
                    $pc = $allChecks[$idx] ?? null;
                    if ($pc) {
                        [$lat, $lng] = $this->resolveSpotCheckCoordinates($pc);
                        $rounds[] = [
                            'checked_at' => $pc->checked_at?->toIso8601String(),
                            'checked_at_display' => $pc->checked_at?->format('d/m/Y H:i'),
                            'status' => $pc->status ?? SpotCheck::STATUS_NORMAL,
                            'notes' => $pc->notes,
                            'photo_url' => $pc->photo ? asset('storage/upload/spot-check/' . $pc->photo) : null,
                            'latitude' => $lat,
                            'longitude' => $lng,
                        ];
                    }
                }
                $base['rounds'] = array_reverse($rounds);
                if ($point['checked'] && $point['spot_check']) {
                    $sc = $point['spot_check'];
                    [$lat, $lng] = $this->resolveSpotCheckCoordinates($sc);
                    $base['spot_check'] = [
                        'id' => $sc->id,
                        'checked_at' => $sc->checked_at?->toIso8601String(),
                        'checked_at_display' => $sc->checked_at?->format('d/m/Y H:i'),
                        'status' => $sc->status ?? SpotCheck::STATUS_NORMAL,
                        'notes' => $sc->notes,
                        'photo_url' => $sc->photo ? asset('storage/upload/spot-check/' . $sc->photo) : null,
                        'latitude' => $lat,
                        'longitude' => $lng,
                    ];
                }

                return $base;
            })->values()->all();

            return [
                'key' => $group['guard_id'] . '-' . $group['client_location_id'] . '-' . $group['date'],
                'guard_id' => $group['guard_id'],
                'guard_name' => $group['guard_name'],
                'site_name' => $group['site_name'],
                'client_location_id' => $group['client_location_id'],
                'date' => $group['date'],
                'date_display' => $group['date_display'],
                'shift_text' => $group['shift_text'],
                'total_points' => $group['total_points'],
                'checked_count' => $group['checked_count'],
                'round_count' => $group['round_count'] ?? 0,
                'has_abnormal' => $group['has_abnormal'],
                'points' => $points,
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => $list,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total' => $total,
                'per_page' => $perPage,
            ],
        ], 200);
    }

    /**
     * สรุปรายวันตามไซต์ — ไทม์ไลน์ทุกยาม (owner/manager mobile)
     */
    public function managerSiteDayDetail(Request $request)
    {
        $user = $request->user();

        if (! in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);

        $validated = $request->validate([
            'client_location_id' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:normal,abnormal'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $clientLocationId = (int) $validated['client_location_id'];
        $date = $validated['date'];

        $belongsToTenant = Client::query()
            ->where('parent_id', $pid)
            ->whereHas('location', fn ($q) => $q->where('id', $clientLocationId))
            ->exists();

        if (! $belongsToTenant) {
            return response()->json(['success' => false, 'message' => __('Not found.')], 404);
        }

        $location = ClientLocation::query()
            ->with(['client.users:id,name'])
            ->find($clientLocationId);

        if ($location === null) {
            return response()->json(['success' => false, 'message' => __('Not found.')], 404);
        }

        $filters = [
            'parent_id' => $pid,
            'location_ids' => [$clientLocationId],
            'date_from' => $date,
            'date_to' => $date,
        ];
        if (! empty($validated['status'])) {
            $filters['status'] = $validated['status'];
        }

        $summary = $this->spotCheckReportService->getSiteDaySummaries($filters)->first();
        if ($summary === null) {
            $subSites = is_array($location->sub_sites) ? $location->sub_sites : [];
            $clientName = trim((string) ($location->client?->users?->name ?? ''));
            $summary = [
                'client_location_id' => $clientLocationId,
                'date' => $date,
                'date_display' => Carbon::parse($date)->format('d/m/Y'),
                'site_name' => $location->site_name ?? '-',
                'client_name' => $clientName !== '' ? $clientName : '-',
                'total_points_on_site' => count($subSites),
                'distinct_points_checked' => 0,
                'total_records' => 0,
                'guard_names' => [],
                'guard_count' => 0,
                'has_abnormal' => false,
                'time_range_display' => '-',
                'max_round_count' => 0,
            ];
        }

        $perPage = (int) config('spot_check.timeline_per_page', 15);
        $page = isset($validated['page']) ? (int) $validated['page'] : 1;
        $timelinePaginator = $this->spotCheckReportService->paginateTimelineForSiteDay($filters, $perPage, $page);
        $roundById = $this->spotCheckReportService->getRoundNumbersBySpotCheckIdForFilters($filters);

        $items = [];
        foreach ($timelinePaginator->items() as $sc) {
            if (! $sc instanceof SpotCheck) {
                continue;
            }
            $rid = (int) $sc->id;
            [$lat, $lng] = $this->resolveSpotCheckCoordinates($sc);
            $items[] = [
                'id' => $rid,
                'status' => $sc->status ?? SpotCheck::STATUS_NORMAL,
                'notes' => $sc->notes,
                'checked_at' => $sc->checked_at?->toIso8601String(),
                'photo_url' => $sc->photo ? asset('storage/upload/spot-check/'.$sc->photo) : null,
                'guard_name' => $sc->guardUser?->name ?? '-',
                'sub_site_name' => $this->subSiteLabelForSpotCheck($sc),
                'sub_site_index' => (int) $sc->sub_site_index,
                'round_number' => $roundById[$rid] ?? null,
                'latitude' => $lat,
                'longitude' => $lng,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'client_location_id' => (int) $summary['client_location_id'],
                    'date' => $summary['date'],
                    'date_display' => $summary['date_display'],
                    'site_name' => $summary['site_name'],
                    'client_name' => $summary['client_name'],
                    'total_points_on_site' => (int) $summary['total_points_on_site'],
                    'distinct_points_checked' => (int) $summary['distinct_points_checked'],
                    'total_records' => (int) $summary['total_records'],
                    'guard_names' => $summary['guard_names'],
                    'guard_count' => (int) $summary['guard_count'],
                    'has_abnormal' => (bool) $summary['has_abnormal'],
                    'time_range_display' => $summary['time_range_display'],
                    'max_round_count' => (int) ($summary['max_round_count'] ?? 0),
                ],
                'timeline' => [
                    'items' => $items,
                    'current_page' => $timelinePaginator->currentPage(),
                    'last_page' => $timelinePaginator->lastPage(),
                    'per_page' => $timelinePaginator->perPage(),
                    'total' => $timelinePaginator->total(),
                ],
            ],
        ], 200);
    }

    /**
     * บันทึกการตรวจจุด (เมื่อยามสแกน QR หรือกดตรวจที่จุด)
     * Body: location_id, sub_index [, notes]
     * รอบละครั้งต่อจุด (ระดับไซต์ + กะเดียวกัน): ยามหลายคนที่ไซต์และ duty_time เดียวกันร่วมเติมรอบได้ — เช็คจุดไหนก่อนในรอบเดียวกันก็ได้
     * แต่ทุกจุดต้องครบจำนวนครั้งเท่ากันในรอบนั้นก่อนจึงจะเพิ่มรอบถัดไปได้ (แยกกะคนละชุดรอบ)
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'security guard') {
            return response()->json([
                'status' => 'error',
                'message' => __('Access denied. Only security guards can record spot checks.'),
            ], 403);
        }

        $locationId = $request->input('location_id');
        $subIndex = $request->integer('sub_index');
        $notes = $request->input('notes', '');

        if (!$locationId) {
            return response()->json([
                'status' => 'error',
                'message' => __('Location ID is required.'),
            ], 422);
        }

        $location = ClientLocation::where('id', $locationId)
            ->where('parent_id', $user->parent_id)
            ->first();

        // ถ้าไม่เจอ: ใช้ได้ถ้ายามมีกะที่ไซต์นี้ (วันนี้หรือวันที่เช็คอินเมื่อกะค้าง — รองรับ parent_id ไม่ตรงหรือข้อมูลเก่า parent_id = 0)
        if (!$location) {
            $location = ClientLocation::find($locationId);
            if ($location && ! $this->resolveSchedulingForSpotCheckAtLocation($user, (int) $locationId)) {
                $location = null;
            }
        }

        if (!$location) {
            return response()->json([
                'status' => 'error',
                'message' => __('Site not found.'),
            ], 422);
        }

        $subSites = is_array($location->sub_sites) ? $location->sub_sites : [];
        if ($subIndex < 0 || $subIndex >= count($subSites)) {
            return response()->json([
                'status' => 'error',
                'message' => __('Invalid sub-site index.'),
            ], 422);
        }

        $today = Carbon::now()->toDateString();
        $now = Carbon::now();

        $scheduling = $this->resolveSchedulingForSpotCheckAtLocation($user, (int) $locationId);
        if (!$scheduling || !(int) $scheduling->duty_time) {
            return response()->json([
                'status' => 'error',
                'message' => __('No valid shift assignment for this site today.'),
            ], 422);
        }

        $dutyTimeId = (int) $scheduling->duty_time;
        $saveLocationId = (int) $scheduling->location;

        if ($saveLocationId > 0 && $saveLocationId !== (int) $location->id) {
            $canonicalLocation = ClientLocation::where('id', $saveLocationId)
                ->where(function ($q) use ($user) {
                    $q->where('parent_id', $user->parent_id)->orWhere('parent_id', 0);
                })
                ->first();
            if ($canonicalLocation) {
                $location = $canonicalLocation;
                $subSites = is_array($location->sub_sites) ? $location->sub_sites : [];
                if ($subIndex < 0 || $subIndex >= count($subSites)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => __('Invalid sub-site index.'),
                    ], 422);
                }
            }
        }

        $attendance = $this->resolveOpenAttendanceForSpotCheck($user, $saveLocationId)
            ?? $this->resolveOpenAttendanceForSpotCheck($user, (int) $locationId);
        if (!$attendance) {
            return response()->json([
                'status' => 'error',
                'message' => __('You must check in before recording a spot check.'),
            ], 422);
        }

        // ไม่เทียบ from_time จาก duty_working_times อีกเมื่อเช็คอินแล้ว — กันบั๊กกะข้ามคืน/วันปฏิทินกับหน้าแรกไม่ตรงกัน
        $calendarToday = $today;
        $attendanceDateStr = Carbon::parse($attendance->date)->toDateString();
        $secondaryCalendarDay = ($attendanceDateStr !== $calendarToday) ? $attendanceDateStr : null;

        $countsRows = $this->spotChecksBaseQuery($saveLocationId, $calendarToday, (int) $user->parent_id, $dutyTimeId, $secondaryCalendarDay, $user, $attendance)
            ->get();
        $countsByIndex = $this->filterSpotChecksForViewerDutyClockWindow($countsRows, $user, $dutyTimeId, $attendance)
            ->groupBy('sub_site_index')
            ->map(fn ($items) => $items->count())
            ->all();
        $totalPoints = count($subSites);
        $currentCount = (int) ($countsByIndex[$subIndex] ?? 0);
        if (! $this->canAllowSpotCheck($countsByIndex, $subIndex, $totalPoints)) {
            return response()->json([
                'status' => 'error',
                'message' => __('Cannot record this spot check right now. Please complete pending points in the current round or refresh and try again.'),
            ], 422);
        }

        // ตรวจสอบระยะเวลาขั้นต่ำระหว่างรอบ (เมื่อเริ่มรอบถัดไป)
        $minIntervalMinutes = (int) (GeneralSetting::getForParent($user->parent_id)['check_spot_min_interval_minutes'] ?? 0);
        if ($minIntervalMinutes > 0 && $currentCount > 0) {
            $lastCandidates = $this->spotChecksBaseQuery($saveLocationId, $calendarToday, (int) $user->parent_id, $dutyTimeId, $secondaryCalendarDay, $user, $attendance)
                ->where('guard_id', $user->id)
                ->orderBy('checked_at', 'desc')
                ->get();
            $lastCheck = $this->filterSpotChecksForViewerDutyClockWindow($lastCandidates, $user, $dutyTimeId, $attendance)->first();
            if ($lastCheck) {
                $minutesSinceLastCheck = (int) $lastCheck->checked_at->diffInMinutes($now, true);
                if ($minutesSinceLastCheck < $minIntervalMinutes) {
                    $remaining = $minIntervalMinutes - $minutesSinceLastCheck;
                    return response()->json([
                        'status' => 'error',
                        'message' => __('ต้องรออีก :minutes นาทีก่อนเริ่มรอบถัดไป (กำหนดขั้นต่ำ :min นาทีระหว่างรอบ)', [
                            'minutes' => $remaining,
                            'min' => $minIntervalMinutes,
                        ]),
                    ], 422);
                }
            }
        }

        $sub = $subSites[$subIndex];
        $subLat = isset($sub['latitude']) && $sub['latitude'] !== '' && $sub['latitude'] !== null ? (float) $sub['latitude'] : null;
        $subLng = isset($sub['longitude']) && $sub['longitude'] !== '' && $sub['longitude'] !== null ? (float) $sub['longitude'] : null;
        $subRadius = isset($sub['radius']) && $sub['radius'] !== '' && $sub['radius'] !== null ? (int) $sub['radius'] : null;

        if ($subLat !== null && $subLng !== null && $subRadius !== null && $subRadius > 0) {
            $reqLat = $request->input('latitude');
            $reqLng = $request->input('longitude');
            if ($reqLat === null || $reqLng === null || $reqLat === '' || $reqLng === '') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'ต้องระบุตำแหน่ง (latitude และ longitude) เพื่อตรวจจุดที่จุดนี้',
                ], 422);
            }
            $distanceMeters = $this->haversineDistance((float) $reqLat, (float) $reqLng, $subLat, $subLng);
            if ($distanceMeters > $subRadius) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'คุณอยู่นอกรัศมีที่อนุญาตสำหรับการตรวจจุด ' . round($distanceMeters) . 'm / ' . $subRadius . 'm',
                ], 422);
            }
        }

        $status = $this->computeSpotCheckStatus($saveLocationId, $subIndex, $now, (int) $user->parent_id, $dutyTimeId, $secondaryCalendarDay, $user, $attendance);

        $spot = new SpotCheck();
        $spot->guard_id = $user->id;
        $spot->attendance_id = $attendance->id;
        $spot->client_location_id = $saveLocationId;
        $spot->sub_site_index = $subIndex;
        $spot->checked_at = $now;
        $spot->status = $status;
        $spot->notes = $notes;
        $spot->parent_id = $user->parent_id;

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $fileName = 'spot_' . $user->id . '_' . time() . '.' . ($file->getClientOriginalExtension() ?: 'jpg');
            $file->storeAs('upload/spot-check', $fileName, 'public');
            $spot->photo = $fileName;
        }

        $spot->save();

        $subName = $sub['sub_site_name'] ?? ('จุดที่ ' . ($subIndex + 1));

        return response()->json([
            'status' => 'success',
            'message' => __('Spot check recorded.'),
            'data' => [
                'id' => $spot->id,
                'client_location_id' => $spot->client_location_id,
                'sub_site_index' => $spot->sub_site_index,
                'sub_site_name' => $subName,
                'checked_at' => $spot->checked_at->toIso8601String(),
                'status' => $spot->status,
            ],
        ], 200);
    }

    /**
     * รายการจุดที่ต้องตรวจวันนี้ (จาก schedule ปัจจุบัน + sub_sites)
     * หากมี attendance ที่ยังไม่ check-out จะใช้ location จาก attendance เป็นตัวเลือกไซต์หลัก (ตรงกับที่เช็คอิน)
     */
    public function todaySpots(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'security guard') {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied.',
            ], 403);
        }

        $today = Carbon::now()->toDateString();

        $scheduling = $this->resolvePrimarySchedulingForSpotUi($user, $today);

        if (!$scheduling) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'site_name' => null,
                    'location_id' => null,
                    'spots' => [],
                    'current_attendance' => null,
                    'duty_shift' => null,
                    'can_spot_check' => false,
                ],
            ], 200);
        }

        $location = ClientLocation::find($scheduling->location);
        if (!$location) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'site_name' => null,
                    'location_id' => null,
                    'spots' => [],
                    'current_attendance' => null,
                    'duty_shift' => null,
                    'can_spot_check' => false,
                ],
            ], 200);
        }

        $dutyTime = DutyTime::find($scheduling->duty_time);
        $dutyName = $dutyTime ? $dutyTime->title : null;

        $locLat = $location->latitude !== null && $location->latitude !== '' ? (float) $location->latitude : null;
        $locLng = $location->longitude !== null && $location->longitude !== '' ? (float) $location->longitude : null;
        $subSites = is_array($location->sub_sites) ? $location->sub_sites : [];
        $spots = [];
        foreach ($subSites as $i => $sub) {
            $subLat = isset($sub['latitude']) && $sub['latitude'] !== '' && $sub['latitude'] !== null ? (float) $sub['latitude'] : $locLat;
            $subLng = isset($sub['longitude']) && $sub['longitude'] !== '' && $sub['longitude'] !== null ? (float) $sub['longitude'] : $locLng;
            $spots[] = [
                'sub_site_index' => $i,
                'sub_site_name' => $sub['sub_site_name'] ?? ('จุดที่ ' . ($i + 1)),
                'site_instruction' => $sub['site_instruction'] ?? null,
                'latitude' => $subLat,
                'longitude' => $subLng,
            ];
        }

        $currentAttendance = $this->resolveOpenAttendanceForSpotCheck($user, (int) $scheduling->location);

        $resolved = $this->spotCheckGuardTodayService->resolveDutyShiftAndSpotCheckEligibility(
            $user,
            (int) $scheduling->duty_time,
            $currentAttendance,
            $dutyName
        );
        $dutyShiftData = $resolved['duty_shift'];
        $canSpotCheck = $resolved['can_spot_check'];

        $currentAttendanceData = null;
        if ($currentAttendance) {
            $currentAttendanceData = [
                'date' => $currentAttendance->date,
                'start_time' => $currentAttendance->start_time ? \Carbon\Carbon::parse($currentAttendance->start_time)->format('H:i') : null,
                'end_time' => $currentAttendance->end_time ? \Carbon\Carbon::parse($currentAttendance->end_time)->format('H:i') : null,
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'site_name' => $location->site_name,
                'location_id' => (int) $location->id,
                'latitude' => $locLat,
                'longitude' => $locLng,
                'spots' => $spots,
                'current_attendance' => $currentAttendanceData,
                'duty_shift' => $dutyShiftData,
                'can_spot_check' => $canSpotCheck,
            ],
        ], 200);
    }

    /**
     * รายการการตรวจจุดที่บันทึกวันนี้ — ไซต์และกะเดียวกับผู้ใช้ (รวมยามที่กะ/duty_time เดียวกัน ใช้ประกอบรอบร่วม)
     * เลือกไซต์ตาม attendance ที่เปิดอยู่ก่อน (สอดคล้อง today-spots)
     */
    public function todayChecks(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'security guard') {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied.',
            ], 403);
        }

        $today = Carbon::now()->toDateString();

        $scheduling = $this->resolvePrimarySchedulingForSpotUi($user, $today);
        $scheduling?->loadMissing('dutys');
        $dutyName = $scheduling && $scheduling->dutys ? $scheduling->dutys->title : null;

        if (!$scheduling || !$scheduling->location || !(int) $scheduling->duty_time) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'date' => $today,
                    'checks' => [],
                ],
            ], 200);
        }

        $locationId = (int) $scheduling->location;
        $refined = $this->resolveSchedulingForSpotCheckAtLocation($user, $locationId);
        if ($refined && (int) $refined->duty_time) {
            $scheduling = $refined;
            $scheduling->loadMissing('dutys');
            $dutyName = $scheduling->dutys ? $scheduling->dutys->title : null;
        }

        $dutyTimeId = (int) $scheduling->duty_time;

        $openAttendance = $this->resolveOpenAttendanceForSpotCheck($user, $locationId);
        $secondaryCalendarDay = null;
        if ($openAttendance) {
            $ad = Carbon::parse($openAttendance->date)->toDateString();
            if ($ad !== $today) {
                $secondaryCalendarDay = $ad;
            }
        }

        $checks = $this->spotChecksBaseQuery($locationId, $today, (int) $user->parent_id, $dutyTimeId, $secondaryCalendarDay, $openAttendance ? $user : null, $openAttendance)
            ->with([
                'attendance:id,date,start_time,end_time',
                'clientLocation:id,site_name,sub_sites,latitude,longitude',
                'guardUser:id,name',
            ])
            ->orderBy('checked_at', 'desc')
            ->get();
        $checks = $this->filterSpotChecksForViewerDutyClockWindow($checks, $user, $dutyTimeId, $openAttendance);

        $list = $checks->map(function ($c) use ($dutyName, $user) {
            $loc = $c->clientLocation;
            $subName = null;
            $subSiteLat = null;
            $subSiteLng = null;
            if ($loc && is_array($loc->sub_sites) && isset($loc->sub_sites[$c->sub_site_index])) {
                $sub = $loc->sub_sites[$c->sub_site_index];
                $subName = $sub['sub_site_name'] ?? ('จุดที่ ' . ($c->sub_site_index + 1));
                $subSiteLat = isset($sub['latitude']) && $sub['latitude'] !== '' && $sub['latitude'] !== null ? (float) $sub['latitude'] : null;
                $subSiteLng = isset($sub['longitude']) && $sub['longitude'] !== '' && $sub['longitude'] !== null ? (float) $sub['longitude'] : null;
            }
            $locLat = $loc && $loc->latitude !== null && $loc->latitude !== '' ? (float) $loc->latitude : null;
            $locLng = $loc && $loc->longitude !== null && $loc->longitude !== '' ? (float) $loc->longitude : null;
            $latitude = $subSiteLat ?? $locLat;
            $longitude = $subSiteLng ?? $locLng;
            $shiftText = null;
            if ($c->attendance) {
                $att = $c->attendance;
                $d = $att->date ? \Carbon\Carbon::parse($att->date)->format('d/m/Y') : '';
                $s = $att->start_time ? \Carbon\Carbon::parse($att->start_time)->format('H:i') : '';
                $e = $att->end_time ? \Carbon\Carbon::parse($att->end_time)->format('H:i') : '';
                $shiftText = trim($d . ($s ? ' ' . $s : '') . ($e ? ' - ' . $e : ''));
            }
            return [
                'id' => $c->id,
                'guard_id' => $c->guard_id,
                'guard_name' => $c->guardUser?->name,
                'client_location_id' => $c->client_location_id,
                'sub_site_index' => $c->sub_site_index,
                'sub_site_name' => $subName,
                'site_name' => $loc ? $loc->site_name : null,
                'checked_at' => $c->checked_at->toIso8601String(),
                'status' => $c->status ?? SpotCheck::STATUS_NORMAL,
                'notes' => $c->notes,
                'photo_url' => $c->photo ? asset('storage/upload/spot-check/' . $c->photo) : null,
                'shift_text' => $shiftText,
                'duty_name' => $c->guard_id === $user->id ? $dutyName : null,
                'latitude' => $latitude,
                'longitude' => $longitude,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => [
                'date' => $today,
                'checks' => $list,
            ],
        ], 200);
    }

    /**
     * คำนวณสถานะ ปกติ/ผิดปกติ ตามระยะเวลาจากจุดก่อนหน้าในลำดับ (sub_site_index - 1)
     * - จุดแรก (sub_index 0) = ปกติเสมอ
     * - จุดถัดไป: เทียบกับจุดก่อนหน้าในลำดับ ถ้าเวลาห่าง <= check_spot_max_minutes = ปกติ, เกิน = ผิดปกติ
     *   (ไม่เทียบกับจุดอื่นที่เช็คล่าสุด เพื่อไม่ให้จุดแรกของรอบ 2 ผิดปกติจากการเทียบกับจุดสุดท้ายของรอบ 1)
     * - รองรับหลายยามในกะเดียวกัน: เทียบกับจุดก่อนหน้าในลำดับ (ผู้บันทึกใดก็ได้) ภายในไซต์ + วัน + duty_time เดียวกัน
     *
     * @param  ?string  $secondaryCalendarDay  วันที่ปฏิทินของแถว attendance เมื่อข้ามเที่ยงคืน (รวมรอบตรวจจุดให้ต่อเนื่องกัน)
     * @param  ?User  $viewerUser  ผู้บันทึก — ใช้คัดรายการเข้ากับ attendance เข้างานรอบปัจจุบัน (ไม่ดึงของกะเก่าที่ checkout แล้วในวันเดียวกัน)
     */
    private function computeSpotCheckStatus(int $clientLocationId, int $subSiteIndex, Carbon $checkedAt, int $parentId, int $dutyTimeId, ?string $secondaryCalendarDay = null, ?User $viewerUser = null, ?Attendance $viewerOpenAttendance = null): string
    {
        if ($subSiteIndex <= 0) {
            return SpotCheck::STATUS_NORMAL;
        }

        $primaryDay = $checkedAt->toDateString();

        $lastCandidates = $this->spotChecksBaseQuery($clientLocationId, $primaryDay, $parentId, $dutyTimeId, $secondaryCalendarDay, $viewerUser, $viewerOpenAttendance)
            ->where('sub_site_index', $subSiteIndex - 1)
            ->where('checked_at', '<', $checkedAt)
            ->orderBy('checked_at', 'desc')
            ->get();
        $last = $viewerUser !== null
            ? $this->filterSpotChecksForViewerDutyClockWindow($lastCandidates, $viewerUser, $dutyTimeId, $viewerOpenAttendance)->first()
            : $lastCandidates->first();

        if (!$last) {
            return SpotCheck::STATUS_NORMAL;
        }

        $settings = GeneralSetting::getForParent($parentId ?? 0);
        $maxMinutes = (int) ($settings['check_spot_max_minutes'] ?? 30);
        $maxMinutes = $maxMinutes > 0 ? $maxMinutes : 30;

        $diffMinutes = (int) $last->checked_at->diffInMinutes($checkedAt, true);

        return $diffMinutes <= $maxMinutes ? SpotCheck::STATUS_NORMAL : SpotCheck::STATUS_ABNORMAL;
    }

    /**
     * Distance between two points in meters (Haversine formula).
     */
    private function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // meters
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * เลือก scheduling หลักสำหรับหน้าตรวจจุด / today-checks:
     * 1) ถ้ามี attendance วันนี้ที่ยังไม่ check-out และมี location → ใช้ตารางที่ไซต์นั้น
     * 2) ไม่งั้นใช้แถว scheduling ล่าสุดของวัน (เดิม)
     */
    private function resolvePrimarySchedulingForSpotUi(User $user, string $today): ?Scheduling
    {
        $openAttendance = $this->resolveOpenAttendanceForSpotCheck($user, null);

        if ($openAttendance && (int) $openAttendance->location > 0) {
            $locId = (int) $openAttendance->location;
            $atLocation = $this->resolveSchedulingForGuardAtLocation($user, $locId, $today, $openAttendance);
            if (! $atLocation && $openAttendance->date) {
                $attDay = Carbon::parse($openAttendance->date)->toDateString();
                $atLocation = $this->resolveSchedulingForGuardAtLocation($user, $locId, $attDay, $openAttendance);
            }
            if ($atLocation) {
                return $atLocation;
            }
        }

        return Scheduling::where('guard_id', $user->id)
            ->where('parent_id', $user->parent_id)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('start_date')
            ->first()
            ?? Scheduling::where('guard_id', $user->id)
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->orderByDesc('start_date')
                ->first();
    }

    /**
     * ตารางเฝ้าระวังของยามที่ไซต์นี้ในวันที่ระบุ (ลอง parent_id ก่อน แล้วค่อยแบบ legacy)
     * เมื่อมีหลายแถว (มอบหมายหลายกะที่ไซต์เดียวกัน) เลือกตามช่วงเวลากะจริง / เวลาเช็คอิน — ไม่ใช้แค่ orderBy อย่างเดียว
     */
    private function resolveSchedulingForGuardAtLocation(User $user, int $locationId, string $today, ?Attendance $openAttendance = null): ?Scheduling
    {
        $base = Scheduling::query()
            ->where('guard_id', $user->id)
            ->where('location', $locationId)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('start_date')
            ->orderByDesc('id');

        $candidates = (clone $base)->where('parent_id', $user->parent_id)->get();
        if ($candidates->isEmpty()) {
            $candidates = $base->get();
        }

        return $this->pickSchedulingWhenMultipleAtSameSite($user, $candidates, $openAttendance);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Scheduling>  $candidates
     */
    private function pickSchedulingWhenMultipleAtSameSite(User $user, $candidates, ?Attendance $openAttendance): ?Scheduling
    {
        if ($candidates->isEmpty()) {
            return null;
        }

        if ($candidates->count() === 1) {
            return $candidates->first();
        }

        $now = Carbon::now();

        $activeNow = $candidates->filter(function (Scheduling $s) use ($user, $openAttendance, $now) {
            $dutyId = (int) $s->duty_time;

            return $dutyId > 0 && $this->spotCheckGuardTodayService->instantFallsInDutyTimeWindow($user, $dutyId, $now, $openAttendance);
        });

        if ($activeNow->count() === 1) {
            return $activeNow->first();
        }

        if ($activeNow->count() > 1) {
            return $activeNow->sortByDesc(fn (Scheduling $s) => $s->start_date)->first();
        }

        if ($openAttendance && $openAttendance->start_time && $openAttendance->date) {
            $datePart = Carbon::parse($openAttendance->date)->format('Y-m-d');
            $timePart = Carbon::parse($openAttendance->start_time)->format('H:i:s');
            $attInstant = Carbon::parse($datePart.' '.$timePart);

            $activeAtt = $candidates->filter(function (Scheduling $s) use ($user, $openAttendance, $attInstant) {
                $dutyId = (int) $s->duty_time;

                return $dutyId > 0 && $this->spotCheckGuardTodayService->instantFallsInDutyTimeWindow($user, $dutyId, $attInstant, $openAttendance);
            });

            if ($activeAtt->isNotEmpty()) {
                return $activeAtt->sortByDesc(fn (Scheduling $s) => $s->start_date)->first();
            }
        }

        return $candidates->sortByDesc(fn (Scheduling $s) => $s->start_date)->first();
    }

    /**
     * วันที่อ้างอิงสำหรับจับคู่ scheduling กับไซต์ตรวจจุด — วันนี้ และวันที่ attendance เมื่อเช็คอินค้างที่ไซต์นี้ (กะข้ามเที่ยงคืน)
     *
     * @return list<string> รายการ Y-m-d ไม่ซ้ำ
     */
    private function referenceDatesForSpotScheduling(User $user, int $locationId): array
    {
        $dates = [Carbon::now()->toDateString()];
        $open = $this->resolveOpenAttendanceForSpotCheck($user, null);
        if (
            $open
            && (int) $open->location === (int) $locationId
            && $open->date
        ) {
            $d = Carbon::parse($open->date)->toDateString();
            if (! in_array($d, $dates, true)) {
                $dates[] = $d;
            }
        }

        return $dates;
    }

    /**
     * ตารางมอบหมายที่ไซต์นี้สำหรับบันทึกตรวจจุด — ลองวันนี้ก่อน แล้ววันที่เช็คอิน (กะค้าง)
     */
    private function resolveSchedulingForSpotCheckAtLocation(User $user, int $locationId): ?Scheduling
    {
        $openAtSite = $this->resolveOpenAttendanceForSpotCheck($user, $locationId);

        foreach ($this->referenceDatesForSpotScheduling($user, $locationId) as $refDate) {
            $row = $this->resolveSchedulingForGuardAtLocation($user, $locationId, $refDate, $openAtSite);
            if ($row) {
                return $row;
            }
        }

        return null;
    }

    /**
     * เข้าเวรที่ยังไม่ check-out — ไม่บังคับวันที่ปฏิทินเท่ากับวันนี้ (รองรับกะข้ามเที่ยงคืน)
     *
     * @param  ?int  $locationId  ถ้าระบุ จะจับคู่ไซต์ที่เช็คอินเท่านั้น
     */
    private function resolveOpenAttendanceForSpotCheck(User $user, ?int $locationId = null): ?Attendance
    {
        $q = Attendance::query()
            ->where('guard_id', $user->id)
            ->where('parent_id', $user->parent_id)
            ->whereNull('end_time')
            ->orderByDesc('id');

        if ($locationId !== null && $locationId > 0) {
            $q->where('location', $locationId);
        }

        return $q->first();
    }

    /**
     * Query spot_checks ที่นับรวมในรอบเดียวกัน: client_location + วันที่บันทึก + parent_id + กะ (duty_time จาก scheduling)
     *
     * @param  ?string  $secondaryCalendarDay  วันปฏิทินเพิ่ม (เช่น วันเช็คอินเมื่อข้ามคืน) ให้รวม checked_at ของสองวัน
     * @param  ?User  $viewerForShiftScope  เมื่อมี $viewerOpenAttendance — ไม่แสดง/ไม่นับรายการของผู้ใช้ที่ผูก attendance เก่าที่ checkout แล้ว (กะซ้อนวันเดียวกัน เช่น ดึงจบ 17:00 แล้วเข้าดึงใหม่ 20:00)
     */
    private function spotChecksBaseQuery(int $clientLocationId, string $primaryCalendarDay, int $parentId, int $dutyTimeId, ?string $secondaryCalendarDay = null, ?User $viewerForShiftScope = null, ?Attendance $viewerOpenAttendance = null): Builder
    {
        $q = SpotCheck::query()
            ->where('client_location_id', $clientLocationId)
            ->where('parent_id', $parentId);

        if ($secondaryCalendarDay !== null && $secondaryCalendarDay !== $primaryCalendarDay) {
            $q->where(function ($w) use ($primaryCalendarDay, $secondaryCalendarDay) {
                $w->whereDate('checked_at', $primaryCalendarDay)
                    ->orWhereDate('checked_at', $secondaryCalendarDay);
            });
        } else {
            $q->whereDate('checked_at', $primaryCalendarDay);
        }

        if ($dutyTimeId <= 0) {
            return $this->withSpotChecksViewerShiftScope($q, $viewerForShiftScope, $viewerOpenAttendance);
        }

        /*
         * จับคู่กะกับรายการตรวจจุด:
         * 1) ตามวันที่ของ checked_at (เดิม)
         * 2) ถ้าไม่ผ่าน (เช่น กะข้ามคืน: attendance วันที่ 12 แต่ checked_at ปฏิทินวันที่ 13 ขณะที่ end_date ตารางเป็น 12)
         *    ใช้วันที่ของแถว attendance ที่แนบกับ spot_check แทน — สอดคล้องกับวันที่ลงเวรเข้างาน
         */
        $q->where(function ($outer) use ($clientLocationId, $parentId, $dutyTimeId) {
            $outer->whereExists(function ($sub) use ($clientLocationId, $parentId, $dutyTimeId) {
                $sub->selectRaw('1')
                    ->from('schedulings')
                    ->whereColumn('schedulings.guard_id', 'spot_checks.guard_id')
                    ->where('schedulings.location', $clientLocationId)
                    ->where('schedulings.duty_time', $dutyTimeId)
                    ->where(function ($w) use ($parentId) {
                        $w->where('schedulings.parent_id', $parentId)
                            ->orWhere('schedulings.parent_id', 0);
                    })
                    ->whereRaw('DATE(schedulings.start_date) <= DATE(spot_checks.checked_at)')
                    ->whereRaw('DATE(schedulings.end_date) >= DATE(spot_checks.checked_at)');
            })
                ->orWhereExists(function ($sub) use ($clientLocationId, $parentId, $dutyTimeId) {
                    $sub->selectRaw('1')
                        ->from('schedulings')
                        ->join('attendances', 'attendances.id', '=', 'spot_checks.attendance_id')
                        ->whereColumn('schedulings.guard_id', 'spot_checks.guard_id')
                        ->where('schedulings.location', $clientLocationId)
                        ->where('schedulings.duty_time', $dutyTimeId)
                        ->where(function ($w) use ($parentId) {
                            $w->where('schedulings.parent_id', $parentId)
                                ->orWhere('schedulings.parent_id', 0);
                        })
                        ->whereColumn('attendances.guard_id', 'spot_checks.guard_id')
                        ->whereRaw('DATE(schedulings.start_date) <= DATE(attendances.date)')
                        ->whereRaw('DATE(schedulings.end_date) >= DATE(attendances.date)');
                });
        });

        return $this->withSpotChecksViewerShiftScope($q, $viewerForShiftScope, $viewerOpenAttendance);
    }

    /**
     * ยามถูกมอบหมายหลายแถว scheduling (เช้า+ดึง) — EXISTS เดิมยังผูก duty_time ได้แม้ผู้บันทึกเข้ากะเช้าจริงๆ
     * กรองให้เหลือเฉพาะรายการที่ checked_at อยู่ในช่วง duty_working_times ของกะที่ผู้ดู (dutyTimeId)
     *
     * @param  Collection<int, SpotCheck>  $rows
     * @return Collection<int, SpotCheck>
     */
    private function filterSpotChecksForViewerDutyClockWindow(Collection $rows, ?User $viewerUser, int $dutyTimeId, ?Attendance $viewerOpenAttendance = null): Collection
    {
        if ($dutyTimeId <= 0 || $viewerUser === null) {
            return $rows;
        }

        $viewerId = (int) $viewerUser->id;
        $openAttendanceId = $viewerOpenAttendance ? (int) $viewerOpenAttendance->id : null;

        return $rows->filter(function (SpotCheck $c) use ($viewerUser, $dutyTimeId, $viewerOpenAttendance, $viewerId, $openAttendanceId) {
            if ($openAttendanceId !== null
                && (int) $c->guard_id === $viewerId
                && (int) $c->attendance_id === $openAttendanceId) {
                return true;
            }

            $at = $c->checked_at instanceof Carbon ? $c->checked_at->copy() : Carbon::parse($c->checked_at);

            return $this->spotCheckGuardTodayService->instantFallsInDutyTimeWindow($viewerUser, $dutyTimeId, $at, $viewerOpenAttendance);
        })->values();
    }

    /**
     * ยามคนเดียวกันเข้าหลายรอบในวันเดียวกัน: ไม่นับรายการที่ผูก attendance เก่าของผู้ดู (ที่ checkout แล้ว) — รายการของยามอื่นยังเห็นตามเดิม
     */
    private function withSpotChecksViewerShiftScope(Builder $q, ?User $viewerForShiftScope, ?Attendance $viewerOpenAttendance): Builder
    {
        if ($viewerForShiftScope === null || $viewerOpenAttendance === null) {
            return $q;
        }

        $viewerId = (int) $viewerForShiftScope->id;
        $openId = (int) $viewerOpenAttendance->id;

        return $q->where(function ($w) use ($viewerId, $openId) {
            $w->whereNull('spot_checks.attendance_id')
                ->orWhereExists(function ($sub) use ($viewerId, $openId) {
                    $sub->selectRaw('1')
                        ->from('attendances')
                        ->whereColumn('attendances.id', 'spot_checks.attendance_id')
                        ->where(function ($inner) use ($viewerId, $openId) {
                            $inner->where('attendances.guard_id', '!=', $viewerId)
                                ->orWhere('attendances.id', $openId)
                                ->orWhereNull('attendances.end_time');
                        });
                });
        });
    }

    /**
     * @return array{0: float|null, 1: float|null}
     */
    private function resolveSpotCheckCoordinates(?SpotCheck $sc): array
    {
        if ($sc === null) {
            return [null, null];
        }
        $loc = $sc->clientLocation;
        $subSiteLat = null;
        $subSiteLng = null;
        if ($loc && is_array($loc->sub_sites ?? null) && isset($loc->sub_sites[$sc->sub_site_index])) {
            $sub = $loc->sub_sites[$sc->sub_site_index];
            $subSiteLat = isset($sub['latitude']) && $sub['latitude'] !== '' && $sub['latitude'] !== null ? (float) $sub['latitude'] : null;
            $subSiteLng = isset($sub['longitude']) && $sub['longitude'] !== '' && $sub['longitude'] !== null ? (float) $sub['longitude'] : null;
        }
        $locLat = $loc && $loc->latitude !== null && $loc->latitude !== '' ? (float) $loc->latitude : null;
        $locLng = $loc && $loc->longitude !== null && $loc->longitude !== '' ? (float) $loc->longitude : null;

        return [$subSiteLat ?? $locLat, $subSiteLng ?? $locLng];
    }

    private function subSiteLabelForSpotCheck(SpotCheck $sc): string
    {
        $loc = $sc->clientLocation;
        $idx = (int) $sc->sub_site_index;
        if ($loc === null) {
            return __('Point no').' '.($idx + 1);
        }
        $subSites = is_array($loc->sub_sites) ? $loc->sub_sites : [];
        $sub = $subSites[$idx] ?? null;
        $name = is_array($sub) ? (string) ($sub['sub_site_name'] ?? '') : '';

        return $name !== '' ? $name : __('Point no').' '.($idx + 1);
    }

    /**
     * อนุญาตเมื่อจุดนำรอบ (สลับยาม → รอบใหม่ของจุดนั้น) หรือจุดที่ยังตามทันรอบ (min) หรือกฎเดิม max−min ≤ 1 หลังบวก 1
     *
     * @param  array<int, int>  $countsByIndex
     */
    private function canAllowSpotCheck(array $countsByIndex, int $subIndex, int $totalPoints): bool
    {
        if ($totalPoints === 0) {
            return true;
        }
        $current = (int) ($countsByIndex[$subIndex] ?? 0);
        $min = PHP_INT_MAX;
        $max = 0;
        for ($idx = 0; $idx < $totalPoints; $idx++) {
            $c = (int) ($countsByIndex[$idx] ?? 0);
            $min = min($min, $c);
            $max = max($max, $c);
        }
        if ($current > $min && $current === $max) {
            return true;
        }
        if ($current === $min) {
            return true;
        }
        $newCount = $current + 1;
        $minAfter = PHP_INT_MAX;
        $maxAfter = 0;
        for ($idx = 0; $idx < $totalPoints; $idx++) {
            $c = (int) ($countsByIndex[$idx] ?? 0);
            if ($idx === $subIndex) {
                $c = $newCount;
            }
            $minAfter = min($minAfter, $c);
            $maxAfter = max($maxAfter, $c);
        }

        return ($maxAfter - $minAfter) <= 1;
    }
}
