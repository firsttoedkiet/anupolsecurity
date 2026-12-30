<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\PatrolWorkRepository;
use App\Services\PatrolWorkMobileService;
use App\Services\PatrolWorkService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PatrolWorkMobileController extends Controller
{
    public function __construct(
        protected PatrolWorkMobileService $service
    ) {
    }

    public function today(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->service->buildTodayPayload($request->user()),
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $this->service->isEligiblePatrolUser($user)) {
            return response()->json(['status' => 'error', 'message' => __('Access denied.')], 403);
        }

        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $parentId = $this->service->resolveParentId($user);
        $perPage = min(max((int) ($validated['per_page'] ?? 15), 1), 50);
        $paginator = app(PatrolWorkService::class)->paginateMobileHistoryForUser(
            $parentId,
            (int) $user->id,
            $validated,
            $perPage
        );

        $tz = config('app.timezone', 'Asia/Bangkok');
        $items = collect($paginator->items())->map(function ($row) use ($tz) {
            $day = $row->visit_day ?? null;
            $firstIn = $row->first_check_in_at
                ? Carbon::parse($row->first_check_in_at)->timezone($tz)
                : null;

            return [
                'visit_day' => $day,
                'visit_day_display' => $day ? btDate(Carbon::parse($day)->timezone($tz)) : null,
                'visits_count' => (int) ($row->visits_count ?? 0),
                'sites_count' => (int) ($row->sites_count ?? 0),
                'first_check_in_display' => $firstIn ? $firstIn->format('H:i') : null,
                'last_check_in_display' => ! empty($row->last_check_in_at)
                    ? Carbon::parse($row->last_check_in_at)->timezone($tz)->format('H:i')
                    : null,
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data' => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'total_pages' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }

    public function historyDay(Request $request, string $date): JsonResponse
    {
        $user = $request->user();
        if (! $this->service->isEligiblePatrolUser($user)) {
            return response()->json(['status' => 'error', 'message' => __('Access denied.')], 403);
        }

        $parentId = $this->service->resolveParentId($user);
        $visits = app(PatrolWorkRepository::class)->visitsForUserOnDayForParent($parentId, (int) $user->id, $date);
        $tz = config('app.timezone', 'Asia/Bangkok');

        $items = $visits->map(function ($visit) use ($tz) {
            $loc = $visit->clientLocation;
            $durationText = null;
            if ($visit->check_in_at && $visit->check_out_at) {
                $mins = $visit->check_in_at->diffInMinutes($visit->check_out_at);
                $durationText = intdiv($mins, 60).' ชม. '.($mins % 60).' น.';
            } elseif ($visit->check_in_at) {
                $durationText = 'ยังไม่เช็คเอาท์';
            }

            return [
                'id' => $visit->id,
                'site_label' => $loc ? $loc->mainSiteShortLabel() : '—',
                'client_name' => $loc?->client?->users?->name ?? '—',
                'check_in_display' => $visit->check_in_at ? btDate($visit->check_in_at->timezone($tz), 'd/m/Y H:i') : null,
                'check_out_display' => $visit->check_out_at ? btDate($visit->check_out_at->timezone($tz), 'd/m/Y H:i') : null,
                'duration_text' => $durationText,
                'check_in_photo_url' => $visit->check_in_photo
                    ? asset('storage/patrol-work-visits/'.$visit->check_in_photo)
                    : null,
                'check_out_photo_url' => $visit->check_out_photo
                    ? asset('storage/patrol-work-visits/'.$visit->check_out_photo)
                    : null,
                'status' => $visit->check_out_at ? 'completed' : 'open',
                'status_label' => $visit->check_out_at ? 'เสร็จสิ้น' : 'กำลังปฏิบัติงาน',
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'visit_day' => $date,
                'visit_day_display' => btDate(Carbon::parse($date)->timezone($tz)),
                'visits' => $items,
            ],
        ]);
    }

    public function acceptAssignment(Request $request, int $id): JsonResponse
    {
        try {
            $assignment = $this->service->acceptAssignment($request->user(), $id);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => collect($e->errors())->flatten()->first() ?: __('Something went wrong.'),
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => __('รับงานตรวจพื้นที่เรียบร้อยแล้ว'),
            'data' => $assignment,
        ]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        $request->validate([
            'client_location_id' => 'required|integer',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'photo' => 'required|image|max:' . fileMaxKb('upload'),
        ]);

        try {
            /** @var \Illuminate\Http\UploadedFile $photo */
            $photo = $request->file('photo');
            $result = $this->service->checkIn(
                $request->user(),
                (int) $request->client_location_id,
                (float) $request->latitude,
                (float) $request->longitude,
                $photo
            );

            return response()->json([
                'status' => 'success',
                'message' => __('Patrol check-in recorded.'),
                'data' => $result,
            ]);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: __('Something went wrong.');

            return response()->json(['status' => 'error', 'message' => $message], 422);
        }
    }

    public function checkOut(Request $request): JsonResponse
    {
        $request->validate([
            'patrol_work_visit_id' => 'required|integer',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'photo' => 'required|image|max:' . fileMaxKb('upload'),
        ]);

        try {
            /** @var \Illuminate\Http\UploadedFile $photo */
            $photo = $request->file('photo');
            $this->service->checkOut(
                $request->user(),
                (int) $request->patrol_work_visit_id,
                (float) $request->latitude,
                (float) $request->longitude,
                $photo
            );

            return response()->json([
                'status' => 'success',
                'message' => __('Patrol check-out recorded.'),
            ]);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: __('Something went wrong.');

            return response()->json(['status' => 'error', 'message' => $message], 422);
        }
    }
}
