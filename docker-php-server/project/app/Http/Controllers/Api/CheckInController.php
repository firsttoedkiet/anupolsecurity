<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CheckInLocationService;
use App\Services\CheckInService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckInController extends Controller
{
    public function __construct(
        protected CheckInService $service,
        protected CheckInLocationService $checkInLocationService
    ) {
    }

    private function resolveParentId($user): int
    {
        return $user->type === 'owner' ? (int) $user->id : (int) ($user->parent_id ?? $user->id);
    }

    private function isAllowedUser($user): bool
    {
        return in_array($user->type, ['security guard', 'owner', 'manager'], true);
    }

    /**
     * รายการสถานที่เช็คอินที่ user ถูก assign (สำหรับ Mobile)
     */
    public function locations(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$this->isAllowedUser($user)) {
            return response()->json(['status' => 'error', 'message' => __('Access denied.')], 403);
        }

        $pid = $this->resolveParentId($user);
        $locations = $this->service->getLocationsForCheckIn($pid, $user->id);
        $today = Carbon::now('Asia/Bangkok')->toDateString();
        $locationIds = $locations->pluck('id')->map(fn ($id) => (int) $id)->all();
        $lineupPhotos = $this->service->getTodayLineupPhotosForLocations($pid, $today, $locationIds);
        $uid = (int) $user->id;

        $list = $locations->map(function ($loc) use ($lineupPhotos, $uid) {
            $photo = $lineupPhotos->get($loc->id);
            $canUpload = $this->checkInLocationService->isUserLineupHead($loc, $uid);

            return [
                'id' => $loc->id,
                'name' => $loc->name,
                'instruction' => $loc->instruction,
                'latitude' => (float) $loc->latitude,
                'longitude' => (float) $loc->longitude,
                'radius' => (int) $loc->radius,
                'team_leader' => $loc->teamLeader
                    ? ['id' => (int) $loc->teamLeader->id, 'name' => (string) $loc->teamLeader->name]
                    : null,
                'deputy_team_leader' => $loc->deputyTeamLeader
                    ? ['id' => (int) $loc->deputyTeamLeader->id, 'name' => (string) $loc->deputyTeamLeader->name]
                    : null,
                'can_upload_lineup_photo' => $canUpload,
                'lineup_photo_url' => $photo ? asset('storage/' . $photo->photo_path) : null,
                'lineup_photo_uploaded_by_name' => $photo && $photo->uploadedBy
                    ? (string) $photo->uploadedBy->name
                    : null,
            ];
        })->values()->all();

        return response()->json([
            'status' => 'success',
            'data' => ['locations' => $list],
        ]);
    }

    /**
     * เวลาปลดล็อกเช็คอิน (รปภ.) — 1 ชม. ก่อน lineup_notify
     */
    public function lineupGate(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$this->isAllowedUser($user)) {
            return response()->json(['status' => 'error', 'message' => __('Access denied.')], 403);
        }

        if ($user->type !== 'security guard') {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'gate_applies' => false,
                    'locked' => false,
                    'lineup_notify' => null,
                    'unlock_at' => null,
                    'lineup_at' => null,
                ],
            ]);
        }

        $pid = $this->resolveParentId($user);
        $state = $this->service->getCheckInLineupGateState($pid, (int) $user->id);

        return response()->json([
            'status' => 'success',
            'data' => $state,
        ]);
    }

    /**
     * บันทึกการเช็คอินวันนี้ของ user
     */
    public function todayRecords(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$this->isAllowedUser($user)) {
            return response()->json(['status' => 'error', 'message' => __('Access denied.')], 403);
        }

        $records = $this->service->getTodayRecordsByUser($user->id);

        $list = $records->map(fn ($r) => [
            'id' => $r->id,
            'check_in_location_id' => $r->check_in_location_id,
            'location_name' => $r->checkInLocation?->name ?? '-',
            'check_in_date' => $r->check_in_date !== null
                ? Carbon::parse($r->check_in_date)->format('Y-m-d')
                : null,
            'check_in_time' => $r->check_in_time ? substr($r->check_in_time, 0, 5) : null,
            'notes' => $r->notes,
        ])->values()->all();

        return response()->json([
            'status' => 'success',
            'data' => ['records' => $list],
        ]);
    }

    /**
     * เช็คอินที่สถานที่
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$this->isAllowedUser($user)) {
            return response()->json(['status' => 'error', 'message' => __('Access denied.')], 403);
        }

        $request->validate([
            'location_id' => 'required|integer|exists:check_in_locations,id',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'notes' => 'nullable|string|max:500',
        ]);

        $pid = $this->resolveParentId($user);

        if ($user->type === 'security guard') {
            $this->service->assertSecurityGuardCheckInLineupWindow($pid, (int) $user->id);
        }

        try {
            $record = $this->service->performCheckIn(
                (int) $request->location_id,
                $user->id,
                $pid,
                (float) $request->latitude,
                (float) $request->longitude,
                $request->notes
            );

            return response()->json([
                'status' => 'success',
                'message' => __('Check-in successful.'),
                'data' => [
                    'id' => $record->id,
                    'check_in_location_id' => $record->check_in_location_id,
                    'check_in_date' => $record->check_in_date !== null
                        ? Carbon::parse($record->check_in_date)->format('Y-m-d')
                        : null,
                    'check_in_time' => $record->check_in_time ? substr($record->check_in_time, 0, 5) : null,
                ],
            ]);
        } catch (ValidationException $e) {
            $message = $e->validator->errors()->first() ?: __('Check-in failed.');
            return response()->json(['status' => 'error', 'message' => $message], 422);
        }
    }

    /**
     * อัปโหลดภาพรวมแถว — หัวหน้าชุดหรือรองหัวหน้าชุดเท่านั้น (รปภ. ใช้กฎเวลาเดียวกับเช็คอิน)
     */
    public function lineupPhoto(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $this->isAllowedUser($user)) {
            return response()->json(['status' => 'error', 'message' => __('Access denied.')], 403);
        }

        $request->validate([
            'location_id' => 'required|integer|exists:check_in_locations,id',
            'photo' => 'required|image|max:' . fileMaxKb('upload'),
        ]);

        $pid = $this->resolveParentId($user);

        if ($user->type === 'security guard') {
            $this->service->assertSecurityGuardCheckInLineupWindow($pid, (int) $user->id);
        }

        try {
            $row = $this->service->storeLineupPhoto(
                $pid,
                (int) $user->id,
                (int) $request->input('location_id'),
                $request->file('photo')
            );

            return response()->json([
                'status' => 'success',
                'message' => __('Lineup photo saved.'),
                'data' => [
                    'lineup_photo_url' => asset('storage/' . $row->photo_path),
                    'lineup_photo_uploaded_by_name' => $row->uploadedBy?->name
                        ? (string) $row->uploadedBy->name
                        : null,
                ],
            ]);
        } catch (ValidationException $e) {
            $message = $e->validator->errors()->first() ?: __('Upload failed.');

            return response()->json(['status' => 'error', 'message' => $message], 422);
        }
    }

    /**
     * ยอดรวมต่อสถานที่ (เฉพาะที่ user เป็นคนรับผิดชอบ ดูยอดรวม) สำหรับ Mobile ภาพรวมตามจุด
     * คนที่แค่ถูก assign เช็คอินแต่ไม่ใช่คนรับผิดชอบจะไม่เห็น
     */
    public function locationTotals(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$this->isAllowedUser($user)) {
            return response()->json(['status' => 'error', 'message' => __('Access denied.')], 403);
        }

        $pid = $this->resolveParentId($user);
        $today = Carbon::now()->toDateString();
        $allTotals = $this->service->getLocationTotals($pid, $today);

        $responsibleIds = DB::table('check_in_location_responsible_user')
            ->where('user_id', $user->id)
            ->where('parent_id', $pid)
            ->pluck('check_in_location_id')
            ->all();

        $totals = $allTotals->filter(fn ($t) => in_array($t->location_id, $responsibleIds, true))
            ->map(fn ($t) => [
                'location_id' => $t->location_id,
                'location_name' => $t->location_name,
                'total_assigned' => $t->total_assigned,
                'checked_in_count' => $t->checked_in_count,
                'missing_count' => $t->missing_count,
                'late_count' => $t->late_count ?? 0,
            ])
            ->values()
            ->all();

        return response()->json([
            'status' => 'success',
            'data' => ['totals' => $totals],
        ]);
    }

    /**
     * รายชื่อผู้ถูก assign ต่อจุด + สถานะเช็คอิน (เฉพาะจุดที่ user เป็นคนรับผิดชอบ)
     */
    public function locationMemberBreakdown(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$this->isAllowedUser($user)) {
            return response()->json(['status' => 'error', 'message' => __('Access denied.')], 403);
        }

        $pid = $this->resolveParentId($user);
        $today = Carbon::now('Asia/Bangkok')->toDateString();

        $responsibleIds = DB::table('check_in_location_responsible_user')
            ->where('user_id', $user->id)
            ->where('parent_id', $pid)
            ->pluck('check_in_location_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($responsibleIds === []) {
            return response()->json([
                'status' => 'success',
                'data' => ['by_location' => []],
            ]);
        }

        $breakdown = $this->service->getResponsibleLocationsMemberBreakdown($pid, $today, $responsibleIds);

        return response()->json([
            'status' => 'success',
            'data' => ['by_location' => $breakdown->values()->all()],
        ]);
    }
}
