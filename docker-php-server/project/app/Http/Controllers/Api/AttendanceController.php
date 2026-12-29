<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClientLocation;
use App\Models\DutyWorkingTime;
use App\Models\GeneralSetting;
use App\Models\GeneralSettingShiftNotification;
use App\Models\Scheduling;
use App\Models\User;
use App\Services\GuardAttendanceCheckoutTimeService;
use App\Services\GuardAttendanceOpenService;
use App\Services\AttendanceFineService;
use App\Services\AttendanceCoordinates;
use App\Services\ReplacementGuardAvailabilityService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AttendanceController extends Controller
{
    public function __construct(
        private GuardAttendanceOpenService $guardAttendanceOpenService,
        private GuardAttendanceCheckoutTimeService $guardAttendanceCheckoutTimeService,
        private AttendanceFineService $attendanceFineService,
    ) {
    }

    /**
     * Check In - ลงเวลาขึ้นงาน
     * ใช้ scheduling ปัจจุบันของ guard (วันนี้อยู่ในช่วง start_date - end_date) สร้าง attendance ใหม่
     */
    public function checkIn(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'security guard') {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied. Only security guards can check in.',
            ], 403);
        }

        $today = Carbon::now('Asia/Bangkok')->toDateString();
        $checkInTime = Carbon::now('Asia/Bangkok')->format('H:i:s');

        $scheduling = $this->attendanceFineService->resolveSchedulingForGuardCheckIn(
            (int) $user->parent_id,
            (int) $user->id,
            $today,
            $checkInTime
        );

        if (!$scheduling) {
            return response()->json([
                'status' => 'error',
                'message' => __('Schedule Not Found.'),
            ], 422);
        }

        $existing = $this->guardAttendanceOpenService->findLatestOpen($user);

        if ($existing) {
            return response()->json([
                'status' => 'error',
                'message' => __('Already checked in. Check out first.'),
            ], 422);
        }

        $reqLat = $request->input('latitude');
        $reqLng = $request->input('longitude');
        if ($reqLat === null || $reqLng === null || $reqLat === '' || $reqLng === '') {
            return response()->json([
                'status' => 'error',
                'message' => __('Latitude and longitude are required for check-in.'),
            ], 422);
        }

        if (!AttendanceCoordinates::valid($reqLat, $reqLng)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid latitude or longitude.'], 422);
        }

        $clientLocation = ClientLocation::find($scheduling->location);
        if (!$clientLocation || $clientLocation->latitude === null || $clientLocation->longitude === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Site location is not configured for check-in.'),
            ], 422);
        }
        if ($clientLocation->radius === null || (int) $clientLocation->radius <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => __('Site radius is not configured for check-in.'),
            ], 422);
        }

        $targetLat = (float) $clientLocation->latitude;
        $targetLng = (float) $clientLocation->longitude;
        $radiusMeters = (int) $clientLocation->radius;
        $distanceMeters = $this->haversineDistance((float) $reqLat, (float) $reqLng, $targetLat, $targetLng);
        if ($distanceMeters > $radiusMeters) {
            return response()->json([
                'status' => 'error',
                'message' => __('You are outside the allowed check-in radius.') . ' ' . round($distanceMeters) . 'm / ' . $radiusMeters . 'm',
            ], 422);
        }

        $attendance = new Attendance();
        $attendance->guard_id = $user->id;
        $attendance->client = $scheduling->client;
        $attendance->location = $scheduling->location;
        $attendance->date = $today;
        $attendance->start_time = $checkInTime;
        $attendance->end_time = null;
        $attendance->notes = $request->input('notes', 'บันทึกการเข้างาน/ออกงาน');
        $attendance->parent_id = $user->parent_id;
        $attendance->check_in_latitude = (float) $reqLat;
        $attendance->check_in_longitude = (float) $reqLng;

        $fines = $this->attendanceFineService->resolveFinesForAttendance((int) $user->parent_id, $attendance);
        $attendance->late_fine = number_format($fines['late_fine'], 2, '.', '');

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $fileName = 'checkin_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('upload/attendance', $fileName, 'public');
            \App\Jobs\OptimizeCheckInPhoto::dispatch('public', 'upload/attendance/' . $fileName);
            $attendance->check_in_photo = $fileName;
        }

        try {
        $attendance->save();
        } catch (\Throwable $e) {
            Log::error('attendance check-in save failed', [
                'guard_id' => $user->id,
                'parent_id' => $user->parent_id,
                'date' => $today,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => __('Unable to save check-in. Please contact administrator.'),
            ], 500);
        }

        return response()->json([
            'status' => 'success',
            'message' => __('Clock In Successfully'),
            'data' => [
                'id' => $attendance->id,
                'date' => $attendance->date,
                'start_time' => $attendance->start_time,
                'location_id' => $attendance->location,
            ],
        ], 200);
    }

    /**
     * Check Out - ลงเวลาออกงาน
     * Body: attendance_id (id ของ attendance ที่จะ check out)
     */
    public function checkOut(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'security guard') {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied. Only security guards can check out.',
            ], 403);
        }

        $attendanceId = $request->input('attendance_id') ?? $request->input('aid');

        if (!$attendanceId) {
            return response()->json([
                'status' => 'error',
                'message' => 'attendance_id is required.',
            ], 422);
        }

        $attendance = Attendance::where('id', $attendanceId)
            ->where('guard_id', $user->id)
            ->where('parent_id', $user->parent_id)
            ->whereNull('end_time')
            ->first();

        if (!$attendance) {
            return response()->json([
                'status' => 'error',
                'message' => __('Attendance not found or already checked out.'),
            ], 422);
        }

        $reqLat = $request->input('latitude');
        $reqLng = $request->input('longitude');
        if ($reqLat === null || $reqLng === null || $reqLat === '' || $reqLng === '') {
            return response()->json([
                'status' => 'error',
                'message' => __('Latitude and longitude are required for check-out.'),
            ], 422);
        }

        if (!AttendanceCoordinates::valid($reqLat, $reqLng)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid latitude or longitude.'], 422);
        }

        $clientLocation = ClientLocation::find($attendance->location);
        if (!$clientLocation || $clientLocation->latitude === null || $clientLocation->longitude === null) {
            return response()->json([
                'status' => 'error',
                'message' => __('Site location is not configured for check-in.'),
            ], 422);
        }
        if ($clientLocation->radius === null || (int) $clientLocation->radius <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => __('Site radius is not configured for check-in.'),
            ], 422);
        }

        $targetLat = (float) $clientLocation->latitude;
        $targetLng = (float) $clientLocation->longitude;
        $radiusMeters = (int) $clientLocation->radius;
        $distanceMeters = $this->haversineDistance((float) $reqLat, (float) $reqLng, $targetLat, $targetLng);
        if ($distanceMeters > $radiusMeters) {
            return response()->json([
                'status' => 'error',
                'message' => __('You are outside the allowed check-out radius.') . ' ' . round($distanceMeters) . 'm / ' . $radiusMeters . 'm',
            ], 422);
        }

        $attendance->end_time = $this->guardAttendanceCheckoutTimeService->resolveEndTimeForCheckout($attendance);
        $attendance->check_out_latitude = (float) $reqLat;
        $attendance->check_out_longitude = (float) $reqLng;

        $fines = $this->attendanceFineService->resolveFinesForAttendance((int) $user->parent_id, $attendance);
        $attendance->late_fine = number_format($fines['late_fine'], 2, '.', '');
        if (Attendance::hasEarlyCheckoutFineColumn()) {
            $attendance->early_checkout_fine = number_format($fines['early_checkout_fine'], 2, '.', '');
        }

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $fileName = 'checkout_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->storeAs('upload/attendance', $fileName, 'public');
            \App\Jobs\OptimizeCheckInPhoto::dispatch('public', 'upload/attendance/' . $fileName);
            $attendance->check_out_photo = $fileName;
        }

        try {
        $attendance->save();
        } catch (\Throwable $e) {
            Log::error('attendance check-out save failed', [
                'guard_id' => $user->id,
                'attendance_id' => $attendance->id,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => __('Unable to save check-out. Please contact administrator.'),
            ], 500);
        }

        return response()->json([
            'status' => 'success',
            'message' => __('Clock Out Successfully'),
            'data' => [
                'id' => $attendance->id,
                'date' => $attendance->date,
                'start_time' => $attendance->start_time,
                'end_time' => $attendance->end_time,
            ],
        ], 200);
    }

    /**
     * สถานะลงเวลาวันนี้ - มีการ check in ที่ยังไม่ check out หรือไม่ (สำหรับแสดงปุ่ม Check Out)
     */
    public function todayStatus(Request $request)
    {
        $user = $request->user();

        if ($user->type !== 'security guard') {
            return response()->json([
                'status' => 'error',
                'message' => 'Access denied.',
            ], 403);
        }

        $current = $this->guardAttendanceOpenService->findLatestOpen($user);

        $photoUrl = null;
        if ($current && $current->check_in_photo) {
            $photoUrl = asset('storage/upload/attendance/' . $current->check_in_photo);
        }

        $attendanceDate = null;
        if ($current && $current->date) {
            $attendanceDate = Carbon::parse($current->date)->toDateString();
        }

        $todayBangkok = Carbon::now('Asia/Bangkok')->toDateString();
        $isCarryoverCheckout = $current && $attendanceDate !== null && $attendanceDate !== $todayBangkok;

        return response()->json([
            'status' => 'success',
            'data' => [
                'checked_in' => (bool) $current,
                'attendance_id' => $current ? $current->id : null,
                'start_time' => $current ? $current->start_time : null,
                'attendance_date' => $attendanceDate,
                'is_carryover_checkout' => $isCarryoverCheckout,
                'check_in_photo_url' => $photoUrl,
            ],
        ], 200);
    }

    /**
     * ประวัติลงเวลาของรปภ. เอง
     */
    public function myList(Request $request)
    {
        $user = $request->user();
        if ($user->type !== 'security guard') {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 50);
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = DB::table('attendances')
            ->select(
                'attendances.id',
                'attendances.date',
                'attendances.start_time',
                'attendances.end_time',
                'attendances.late_fine',
                'attendances.notes',
                'user_clients.name as client_name',
                'client_locations.site_name',
                'client_locations.location as location_name'
            )
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'attendances.client')
            ->leftJoin('client_locations', 'client_locations.id', '=', 'attendances.location')
            ->where('attendances.guard_id', $user->id)
            ->where('attendances.parent_id', $user->parent_id);

        if ($dateFrom) {
            $query->where('attendances.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->where('attendances.date', '<=', $dateTo);
        }

        $paginated = $query->orderBy('attendances.date', 'desc')
            ->orderBy('attendances.id', 'desc')
            ->paginate($perPage);

        $attendanceModels = Attendance::query()
            ->whereIn('id', collect($paginated->items())->pluck('id'))
            ->get()
            ->keyBy('id');

        $data = collect($paginated->items())->map(function ($row) use ($attendanceModels, $user) {
            $status = $row->end_time ? 'checked_out' : 'checked_in';
            $model = $attendanceModels->get($row->id);
            $lateFine = $model
                ? $this->resolvedLateFineForAttendance($model)
                : (float) ($row->late_fine ?? 0);

            return [
                'id' => $row->id,
                'client_name' => $row->client_name ?? '-',
                'location' => $row->site_name ?? $row->location_name ?? '-',
                'date' => $row->date ? btDate($row->date) : null,
                'date_raw' => $row->date,
                'start_time' => $row->start_time ? substr($row->start_time, 0, 5) : null,
                'end_time' => $row->end_time ? substr($row->end_time, 0, 5) : null,
                'late_fine' => $lateFine,
                'status' => $status,
                'status_label' => $status === 'checked_out' ? 'เช็คเอาท์แล้ว' : 'กำลังทำงาน',
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * รายละเอียดลงเวลาของรปภ. เอง
     */
    public function myShow(Request $request, $id)
    {
        $user = $request->user();
        if ($user->type !== 'security guard') {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $attendance = Attendance::where('guard_id', $user->id)
            ->where('parent_id', $user->parent_id)
            ->find($id);

        if (! $attendance) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูล'], 404);
        }

        $client = $attendance->clients;
        $locationModel = ClientLocation::find($attendance->location);
        $locationLabel = $locationModel ? ($locationModel->site_name ?? $locationModel->location ?? '-') : '-';

        $workingDuration = null;
        if ($attendance->start_time && $attendance->end_time) {
            $start = Carbon::parse($attendance->date.' '.$attendance->start_time);
            $end = Carbon::parse($attendance->date.' '.$attendance->end_time);
            if ($end->lt($start)) {
                $end->addDay();
            }
            $diff = $start->diff($end);
            $parts = [];
            if ($diff->h > 0) {
                $parts[] = $diff->h.' ชม.';
            }
            if ($diff->i > 0) {
                $parts[] = $diff->i.' นาที';
            }
            $workingDuration = ! empty($parts) ? implode(' ', $parts) : '0 นาที';
        } elseif ($attendance->start_time && ! $attendance->end_time) {
            $start = Carbon::parse($attendance->date.' '.$attendance->start_time);
            $diff = $start->diff(Carbon::now());
            $parts = [];
            if ($diff->h > 0) {
                $parts[] = $diff->h.' ชม.';
            }
            if ($diff->i > 0) {
                $parts[] = $diff->i.' นาที';
            }
            $workingDuration = (! empty($parts) ? implode(' ', $parts) : '0 นาที').' (กำลังทำงาน)';
        }

        $checkInPhotoUrl = null;
        $checkOutPhotoUrl = null;
        if ($attendance->check_in_photo) {
            $checkInPhotoUrl = asset('storage/upload/attendance/'.$attendance->check_in_photo);
        }
        if ($attendance->check_out_photo) {
            $checkOutPhotoUrl = asset('storage/upload/attendance/'.$attendance->check_out_photo);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $attendance->id,
                'guard_name' => $user->name ?? '-',
                'client_name' => $client?->name ?? '-',
                'location' => $locationLabel,
                'date' => $attendance->date ? btDate($attendance->date) : null,
                'start_time' => $attendance->start_time ? substr($attendance->start_time, 0, 5) : null,
                'end_time' => $attendance->end_time ? substr($attendance->end_time, 0, 5) : null,
                'working_duration' => $workingDuration,
                'status' => $attendance->end_time ? 'checked_out' : 'checked_in',
                'status_label' => $attendance->end_time ? 'เช็คเอาท์แล้ว' : 'กำลังทำงาน',
                'notes' => $attendance->notes ?? '-',
                'late_fine' => $this->resolvedLateFineForAttendance($attendance),
                'check_in_photo_url' => $checkInPhotoUrl,
                'check_out_photo_url' => $checkOutPhotoUrl,
            ],
        ]);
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
     * หาตารางงานวันนี้ให้ตรงกับ API schedules (มี duty_working_times ในวันนั้น)
     */
    private function resolveSchedulingForCheckIn(User $user, string $today): ?Scheduling
    {
        $dayName = Carbon::parse($today, 'Asia/Bangkok')->locale('en')->dayName;

        $schedulingId = DB::table('schedulings')
            ->join('duty_working_times', function ($join) use ($dayName, $user) {
                $join->on('duty_working_times.duty_time_id', '=', 'schedulings.duty_time')
                    ->where('duty_working_times.day', '=', $dayName)
                    ->where('duty_working_times.parent_id', '=', $user->parent_id);
            })
            ->where('schedulings.guard_id', $user->id)
            ->where('schedulings.parent_id', $user->parent_id)
            ->where('schedulings.start_date', '<=', $today)
            ->where('schedulings.end_date', '>=', $today)
            ->orderByDesc('schedulings.start_date')
            ->orderByDesc('schedulings.id')
            ->value('schedulings.id');

        if ($schedulingId) {
            return Scheduling::find($schedulingId);
        }

        return Scheduling::where('guard_id', $user->id)
            ->where('parent_id', $user->parent_id)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * รายการ Attendance ทั้งหมด (สำหรับ owner/manager)
     */
    public function managerList(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $perPage = (int) $request->input('per_page', 10);
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $guardId = $request->input('guard_id');

        $query = DB::table('attendances')
            ->select(
                'attendances.id',
                'attendances.guard_id',
                'attendances.client',
                'attendances.location',
                'attendances.date',
                'attendances.start_time',
                'attendances.end_time',
                'attendances.notes',
                'attendances.late_fine',
                'user_guards.name as guard_name',
                'user_clients.name as client_name',
                'client_locations.site_name',
                'client_locations.location as location_name'
            )
            ->leftJoin('users as user_guards', 'user_guards.id', '=', 'attendances.guard_id')
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'attendances.client')
            ->leftJoin('client_locations', 'client_locations.id', '=', 'attendances.location')
            ->where('attendances.parent_id', $pid);

        if ($dateFrom) {
            $query->where('attendances.date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->where('attendances.date', '<=', $dateTo);
        }
        if ($guardId) {
            $query->where('attendances.guard_id', $guardId);
        }
        if ($request->filled('client_id')) {
            $query->where('attendances.client', $request->client_id);
        }

        $status = $request->input('status');
        if ($status === 'checked_out') {
            $query->whereNotNull('attendances.end_time');
        } elseif ($status === 'checked_in') {
            $query->whereNull('attendances.end_time');
        }

        $paginated = $query->orderBy('attendances.date', 'desc')
            ->orderBy('attendances.id', 'desc')
            ->paginate($perPage);

        $data = collect($paginated->items())->map(function ($row) {
            $locationLabel = $row->site_name ?? $row->location_name ?? '-';
            $status = $row->end_time ? 'checked_out' : 'checked_in';
            return [
                'id' => $row->id,
                'guard_id' => $row->guard_id,
                'guard_name' => $row->guard_name ?? '-',
                'client_name' => $row->client_name ?? '-',
                'location' => $locationLabel,
                'date' => $row->date ? btDate($row->date) : null,
                'start_time' => $row->start_time ? substr($row->start_time, 0, 5) : null,
                'end_time' => $row->end_time ? substr($row->end_time, 0, 5) : null,
                'status' => $status,
                'status_label' => $status === 'checked_out' ? 'เช็คเอาท์แล้ว' : 'กำลังทำงาน',
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * รายชื่อลูกค้า (สำหรับ owner/manager)
     */
    public function managerClients(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }
        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $clients = User::where('parent_id', $pid)
            ->where('type', 'client')
            ->orderBy('name')
            ->get(['id', 'name']);
        return response()->json([
            'success' => true,
            'data' => $clients->map(fn ($c) => ['id' => $c->id, 'name' => $c->name]),
        ]);
    }

    /**
     * รายละเอียด Attendance (สำหรับ owner/manager)
     */
    public function managerShow(Request $request, $id)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $attendance = Attendance::where('parent_id', $pid)->find($id);
        if (!$attendance) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูล'], 404);
        }

        $guard = $attendance->guards;
        $client = $attendance->clients;
        $locationModel = \App\Models\ClientLocation::find($attendance->location);
        $locationLabel = $locationModel ? ($locationModel->site_name ?? $locationModel->location ?? '-') : '-';

        $workingDuration = null;
        if ($attendance->start_time && $attendance->end_time) {
            $start = Carbon::parse($attendance->date . ' ' . $attendance->start_time);
            $end = Carbon::parse($attendance->date . ' ' . $attendance->end_time);
            if ($end->lt($start)) {
                $end->addDay();
            }
            $diff = $start->diff($end);
            $parts = [];
            if ($diff->h > 0) {
                $parts[] = $diff->h . ' ชม.';
            }
            if ($diff->i > 0) {
                $parts[] = $diff->i . ' นาที';
            }
            $workingDuration = !empty($parts) ? implode(' ', $parts) : '0 นาที';
        } elseif ($attendance->start_time && !$attendance->end_time) {
            $start = Carbon::parse($attendance->date . ' ' . $attendance->start_time);
            $diff = $start->diff(Carbon::now());
            $parts = [];
            if ($diff->h > 0) {
                $parts[] = $diff->h . ' ชม.';
            }
            if ($diff->i > 0) {
                $parts[] = $diff->i . ' นาที';
            }
            $workingDuration = (!empty($parts) ? implode(' ', $parts) : '0 นาที') . ' (กำลังทำงาน)';
        }

        $checkInPhotoUrl = null;
        $checkOutPhotoUrl = null;
        if ($attendance->check_in_photo) {
            $checkInPhotoUrl = asset('storage/upload/attendance/' . $attendance->check_in_photo);
        }
        if ($attendance->check_out_photo) {
            $checkOutPhotoUrl = asset('storage/upload/attendance/' . $attendance->check_out_photo);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $attendance->id,
                'guard_name' => $guard?->name ?? '-',
                'client_name' => $client?->name ?? '-',
                'location' => $locationLabel,
                'date' => $attendance->date ? btDate($attendance->date) : null,
                'start_time' => $attendance->start_time ? substr($attendance->start_time, 0, 5) : null,
                'end_time' => $attendance->end_time ? substr($attendance->end_time, 0, 5) : null,
                'working_duration' => $workingDuration,
                'status' => $attendance->end_time ? 'checked_out' : 'checked_in',
                'status_label' => $attendance->end_time ? 'เช็คเอาท์แล้ว' : 'กำลังทำงาน',
                'notes' => $attendance->notes ?? '-',
                'late_fine' => $this->resolvedLateFineForAttendance($attendance),
                'check_in_latitude' => $attendance->check_in_latitude,
                'check_in_longitude' => $attendance->check_in_longitude,
                'check_out_latitude' => $attendance->check_out_latitude,
                'check_out_longitude' => $attendance->check_out_longitude,
                'check_in_photo_url' => $checkInPhotoUrl,
                'check_out_photo_url' => $checkOutPhotoUrl,
            ],
        ]);
    }

    /**
     * ติดตามลงเวลา: ยังไม่เช็คอิน / รายงานมาสาย / ขาดงาน (สำหรับ owner/manager)
     */
    public function managerTracking(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $today = $request->input('date', Carbon::now()->toDateString());
        $dayName = Carbon::parse($today)->locale('en')->dayName;
        $settings = GeneralSetting::getForParent($pid);
        $absentMinutes = (int) ($settings['check_spot_max_minutes'] ?? 30);
        $graceMinutes = (int) ($settings['replacement_grace_minutes'] ?? 60);
        $compareTime = $this->getCompareTimeForDate($today);

        $query = DB::table('schedulings')
            ->select(
                'schedulings.id as scheduling_id',
                'schedulings.guard_id',
                'schedulings.client',
                'schedulings.location',
                'schedulings.start_date as scheduling_start_date',
                'schedulings.end_date as scheduling_end_date',
                'schedulings.is_replacement',
                'schedulings.replacement_assigned_at',
                'user_guards.name as guard_name',
                'user_guards.phone_number as guard_phone',
                'user_guards.type as guard_type',
                'user_clients.name as client_name',
                'client_locations.site_name',
                'client_locations.location as location_name',
                'duty_times.title as duty_name',
                'duty_working_times.from_time',
                'duty_working_times.to_time',
                ...\App\Support\HolidayPolicy::siteSelectColumns()
            )
            ->join('duty_working_times', function ($join) use ($dayName, $pid) {
                $join->on('duty_working_times.duty_time_id', '=', 'schedulings.duty_time')
                    ->where('duty_working_times.day', '=', $dayName)
                    ->where('duty_working_times.parent_id', '=', $pid);
            })
            ->leftJoin('attendances', function ($join) use ($today) {
                $join->on('attendances.guard_id', '=', 'schedulings.guard_id')
                    ->where('attendances.date', '=', $today)
                    ->whereColumn('attendances.parent_id', 'schedulings.parent_id');
            })
            ->leftJoin('users as user_guards', 'user_guards.id', '=', 'schedulings.guard_id')
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'schedulings.client')
            ->leftJoin('client_locations', 'client_locations.id', '=', 'schedulings.location')
            ->leftJoin('duty_times', 'duty_times.id', '=', 'schedulings.duty_time')
            ->where('schedulings.parent_id', $pid)
            ->where('schedulings.start_date', '<=', $today)
            ->where('schedulings.end_date', '>=', $today)
            ->whereNull('attendances.id');

        if ($request->filled('client_id')) {
            $query->where('schedulings.client', $request->client_id);
        }

        $notCheckedInRows = $query->orderBy('duty_working_times.from_time')->get();

        $notCheckedInRows = $notCheckedInRows->filter(function ($row) use ($graceMinutes, $today, $pid) {
            if ($row->is_replacement && $row->replacement_assigned_at) {
                $graceEnd = Carbon::parse($row->replacement_assigned_at, config('app.timezone'))->addMinutes($graceMinutes);
                if (Carbon::now(config('app.timezone'))->lte($graceEnd)) {
                    return false;
                }
            }
            // TOR SYS-05b: วันหยุด — หน้างานปิด/คนที่ไม่ต้องทำงาน วันนี้ไม่ขึ้น "ยังไม่เช็คอิน"
            if (\App\Support\HolidayPolicy::isNonWorkingDayRaw(
                (string) ($row->guard_type ?? ''),
                $today,
                isset($row->site_open_holiday) ? (bool) $row->site_open_holiday : null,
                $pid
            )) {
                return false;
            }
            return true;
        })->values();

        $notCheckedIn = $notCheckedInRows->map(function ($row) use ($compareTime, $absentMinutes, $today) {
            $locationLabel = $row->site_name ?? $row->location_name ?? '-';
            $fromTime = $row->from_time ? substr($row->from_time, 0, 5) : null;
            $toTime = $row->to_time ? substr($row->to_time, 0, 5) : null;
            $timeStatus = 'on_time';
            if ($row->from_time) {
                $fromToday = Carbon::parse($today . ' ' . $row->from_time, 'Asia/Bangkok');
                $absentCutoff = $fromToday->copy()->addMinutes($absentMinutes);
                if ($compareTime->lt($fromToday)) {
                    $timeStatus = 'not_yet';
                } elseif ($compareTime->gte($absentCutoff)) {
                    $timeStatus = 'absent';
                }
            }
            return [
                'scheduling_id' => $row->scheduling_id,
                'guard_id' => $row->guard_id,
                'guard_name' => $row->guard_name ?? '-',
                'guard_phone' => $row->guard_phone ?? null,
                'client_name' => $row->client_name ?? '-',
                'location' => $locationLabel,
                'duty_name' => $row->duty_name ?? '-',
                'from_time' => $fromTime,
                'to_time' => $toTime,
                'time_status' => $timeStatus,
                'scheduling_start_date' => $row->scheduling_start_date ?? null,
                'scheduling_end_date' => $row->scheduling_end_date ?? null,
            ];
        });

        $absent = $notCheckedIn->filter(function ($r) {
            return $r['time_status'] === 'absent';
        })->values()->all();

        $notCheckedInOnly = $notCheckedIn->filter(function ($r) {
            return $r['time_status'] !== 'absent';
        })->values()->all();

        $lateRows = DB::table('attendances')
            ->select(
                'attendances.id',
                'attendances.guard_id',
                'attendances.client',
                'attendances.location',
                'attendances.date',
                'attendances.start_time',
                'attendances.end_time',
                'attendances.late_fine',
                'user_guards.name as guard_name',
                'user_guards.phone_number as guard_phone',
                'user_clients.name as client_name',
                'client_locations.site_name',
                'client_locations.location as location_name'
            )
            ->leftJoin('users as user_guards', 'user_guards.id', '=', 'attendances.guard_id')
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'attendances.client')
            ->leftJoin('client_locations', 'client_locations.id', '=', 'attendances.location')
            ->where('attendances.parent_id', $pid)
            ->where('attendances.date', $today)
            ->where('attendances.late_fine', '>', 0)
            ->when($request->filled('client_id'), function ($query) use ($request) {
                $query->where('attendances.client', $request->input('client_id'));
            })
            ->orderBy('attendances.start_time')
            ->get();

        $late = $lateRows->map(function ($row) {
            $locationLabel = $row->site_name ?? $row->location_name ?? '-';
            return [
                'id' => $row->id,
                'guard_id' => $row->guard_id,
                'guard_name' => $row->guard_name ?? '-',
                'guard_phone' => $row->guard_phone ?? null,
                'client_name' => $row->client_name ?? '-',
                'location' => $locationLabel,
                'date' => $row->date ? btDate($row->date) : null,
                'start_time' => $row->start_time ? substr($row->start_time, 0, 5) : null,
                'end_time' => $row->end_time ? substr($row->end_time, 0, 5) : null,
                'late_fine' => (float) $row->late_fine,
            ];
        })->all();

        return response()->json([
            'success' => true,
            'data' => [
                'date' => btDate($today),
                'holiday_name' => \App\Support\HolidayCatalog::name($today, $pid),
                'not_checked_in' => $notCheckedInOnly,
                'late' => $late,
                'absent' => $absent,
            ],
        ]);
    }

    private function normalizeNotifyTime(?string $t): string
    {
        if (empty($t)) {
            return '';
        }
        $parts = explode(':', trim($t));
        $h = str_pad((int) ($parts[0] ?? 0), 2, '0', STR_PAD_LEFT);
        $m = str_pad((int) ($parts[1] ?? 0), 2, '0', STR_PAD_LEFT);
        return $h . ':' . $m;
    }

    private function getCompareTimeForDate(string $today): Carbon
    {
        $todayStr = Carbon::parse($today, 'Asia/Bangkok')->toDateString();
        $isToday = ($todayStr === Carbon::now('Asia/Bangkok')->toDateString());
        if ($isToday) {
            return Carbon::now('Asia/Bangkok');
        }
        if (Carbon::parse($todayStr)->lt(Carbon::today())) {
            return Carbon::parse($todayStr . ' 23:59:59', 'Asia/Bangkok');
        }
        return Carbon::parse($todayStr . ' 00:00:00', 'Asia/Bangkok');
    }

    /**
     * รายชื่อรปภ.ที่ว่างวันที่กำหนด (สำหรับหาคนแทน)
     */
    public function managerAvailableReplacementGuards(Request $request, ReplacementGuardAvailabilityService $availabilityService)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }
        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $schedulingId = (int) $request->input('scheduling_id');
        $date = $request->input('date', Carbon::now()->toDateString());

        $scheduling = Scheduling::where('id', $schedulingId)
            ->where('parent_id', $pid)
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->first();

        if (!$scheduling) {
            return response()->json(['success' => false, 'message' => 'ไม่พบตารางงาน'], 404);
        }

        $busyGuardIds = $availabilityService->getBusyGuardIdsForDateAndDuty(
            $pid,
            $date,
            (int) ($scheduling->duty_time ?? 0),
            null
        );

        $guards = User::where('parent_id', $pid)
            ->where('type', 'security guard')
            ->whereNotIn('id', $busyGuardIds)
            ->orderBy('name')
            ->get(['id', 'name', 'phone_number']);

        $shiftsByGuard = $availabilityService->getShiftsOnDateForGuards($pid, $date, $guards->pluck('id')->all());

        return response()->json([
            'success' => true,
            'data' => $guards->map(function ($g) use ($shiftsByGuard) {
                return [
                    'id' => $g->id,
                    'name' => $g->name,
                    'phone_number' => $g->phone_number,
                    'shifts_on_date' => $shiftsByGuard[$g->id] ?? [],
                ];
            })->values(),
        ]);
    }

    /**
     * มอบหมายคนแทน (หาคนแทน)
     */
    public function managerReplaceAbsentGuard(Request $request, ReplacementGuardAvailabilityService $availabilityService)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }
        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);

        $request->validate([
            'scheduling_id' => 'required|integer',
            'new_guard_id' => 'required|integer',
            'replacement_start_date' => 'required|date',
            'replacement_end_date' => 'required|date|after_or_equal:replacement_start_date',
        ]);

        $scheduling = Scheduling::where('id', $request->scheduling_id)
            ->where('parent_id', $pid)
            ->first();

        if (!$scheduling) {
            return response()->json(['success' => false, 'message' => 'ไม่พบตารางงาน'], 404);
        }

        $newGuard = User::where('id', $request->new_guard_id)
            ->where('parent_id', $pid)
            ->where('type', 'security guard')
            ->first();

        if (!$newGuard) {
            return response()->json(['success' => false, 'message' => 'ไม่พบรปภ.'], 404);
        }

        $repStart = $request->replacement_start_date;
        $repEnd = $request->replacement_end_date;
        $origStart = $scheduling->start_date;
        $origEnd = $scheduling->end_date;

        if ($repStart < $origStart || $repEnd > $origEnd) {
            return response()->json(['success' => false, 'message' => 'ช่วงวันที่ต้องอยู่ระหว่างช่วงตารางงาน'], 422);
        }

        if ($availabilityService->guardHasShiftConflictForReplacementRange(
            $pid,
            (int) $newGuard->id,
            (int) $scheduling->id,
            $repStart,
            $repEnd,
            (int) ($scheduling->duty_time ?? 0),
            null
        )) {
            return response()->json(['success' => false, 'message' => 'รปภ.มีงานในช่วงวันที่นี้แล้ว'], 422);
        }

        $origGuardId = $scheduling->guard_id;

        if ($repStart === $origStart && $repEnd === $origEnd) {
            $scheduling->guard_id = $newGuard->id;
            $scheduling->is_replacement = true;
            $scheduling->replaced_guard_id = $origGuardId;
            $scheduling->replacement_assigned_at = Carbon::now(config('app.timezone'));
            $scheduling->save();
        } else {
            $newScheduling = Scheduling::create([
                'guard_id' => $newGuard->id,
                'start_date' => $repStart,
                'end_date' => $repEnd,
                'client' => $scheduling->client,
                'location' => $scheduling->location,
                'duty_time' => $scheduling->duty_time,
                'notes' => $scheduling->notes,
                'parent_id' => $pid,
                'is_replacement' => true,
                'replaced_guard_id' => $origGuardId,
                'replacement_assigned_at' => Carbon::now(config('app.timezone')),
            ]);

            if ($repStart === $origStart) {
                $scheduling->start_date = Carbon::parse($repEnd)->addDay()->toDateString();
                $scheduling->save();
            } elseif ($repEnd === $origEnd) {
                $scheduling->end_date = Carbon::parse($repStart)->subDay()->toDateString();
                $scheduling->save();
            } else {
                $scheduling->end_date = Carbon::parse($repStart)->subDay()->toDateString();
                $scheduling->save();
                Scheduling::create([
                    'guard_id' => $origGuardId,
                    'start_date' => Carbon::parse($repEnd)->addDay()->toDateString(),
                    'end_date' => $origEnd,
                    'client' => $scheduling->client,
                    'location' => $scheduling->location,
                    'duty_time' => $scheduling->duty_time,
                    'notes' => $scheduling->notes,
                    'parent_id' => $pid,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'มอบหมายคนแทนสำเร็จ',
            'guard_name' => $newGuard->name,
        ]);
    }

    private function resolvedLateFineForAttendance(Attendance $attendance): float
    {
        $parentId = (int) $attendance->parent_id;

        return $this->attendanceFineService->resolveFinesForAttendance($parentId, $attendance)['late_fine'];
    }
}
