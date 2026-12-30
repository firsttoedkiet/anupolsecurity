<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSurveyInfo;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Marketing\MarketingWorkflowLogService;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** กระดิ่งแจ้งเตือนบนมือถือ ใช้รายการและสถานะอ่านชุดเดียวกับเว็บ */
class UserNotificationMobileController extends Controller
{
    private const SURVEY_TYPES = ['site_survey_infos', SiteSurveyInfo::class];

    public function __construct(private readonly UserNotificationService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = $this->service->recentForUser($user, max(1, min(50, (int) $request->query('limit', 30))));
        $openSurveyIds = $this->openSurveyIds($items, $user);

        return response()->json([
            'success' => true,
            'unread_count' => $this->service->unreadCountForUser($user),
            'items' => $items->map(fn (UserNotification $item) => [
                'id' => (int) $item->id,
                'type' => $item->type,
                'severity' => $item->severity ?: 'info',
                'title' => $item->title,
                'body' => $item->body,
                'is_read' => $item->isReadBy((int) $user->id),
                'created_at' => btDate($item->created_at, 'd/m/Y H:i'),
                'mobile_route' => $this->mobileRoute($item, $openSurveyIds),
            ])->values(),
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'unread_count' => $this->service->unreadCountForUser($request->user()),
        ]);
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if ($this->service->findForUser($id, $user) === null) {
            return response()->json(['success' => false, 'message' => __('Record not found.')], 404);
        }
        $this->service->markRead($id, $user);

        return $this->unreadCount($request);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $this->service->markAllRead($request->user());

        return $this->unreadCount($request);
    }

    /**
     * ใบสำรวจที่ผู้ใช้เปิดบนมือถือได้ตอนนี้ งานที่ย้ายไปให้คนอื่นแล้วจะไม่อยู่ในรายการ
     *
     * @param  Collection<int, UserNotification>  $items
     * @return array<int, int>
     */
    private function openSurveyIds(Collection $items, User $user): array
    {
        $ids = $items->whereIn('related_type', self::SURVEY_TYPES)->pluck('related_id')->filter()->unique();
        if ($ids->isEmpty()) {
            return [];
        }

        return SiteSurveyInfo::query()
            ->where('parent_id', $this->service->resolveParentId($user))
            ->whereIn('id', $ids)
            ->when(
                ! MarketingWorkflowLogService::isOperationsStaff($user),
                fn ($query) => $query->where('patrol_user_id', $user->id)
            )
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * หน้าในแอปที่ตรงกับแจ้งเตือน ถ้าไม่มีหน้าให้เปิดจะเป็น null
     *
     * @param  array<int, int>  $openSurveyIds
     */
    private function mobileRoute(UserNotification $item, array $openSurveyIds): ?string
    {
        if (in_array($item->related_type, self::SURVEY_TYPES, true)) {
            if (in_array((int) $item->related_id, $openSurveyIds, true)) {
                return '/patrol-surveys/' . $item->related_id;
            }

            return in_array($item->type, ['survey_assigned_patrol', 'survey_op_returned', 'survey_reassigned_away'], true)
                ? '/patrol-surveys'
                : null;
        }

        return $item->related_type === 'patrol_work_assignments' ? '/mobile/guard/home' : null;
    }
}
