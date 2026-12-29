<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UserNotificationController extends Controller
{
    public function __construct(private readonly UserNotificationService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['unread_count' => 0, 'items' => []], 401);
        }

        $limit = max(1, min(50, (int) $request->query('limit', 15)));
        $items = $this->service->unreadForUser($user, $limit);

        return response()->json([
            'unread_count' => $this->service->unreadCountForUser($user),
            'items' => $items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'type' => $item->type,
                    'title' => $item->title,
                    'body' => $item->body,
                    'action_url' => $item->action_url,
                    'related_type' => $item->related_type,
                    'related_id' => $item->related_id,
                    'read_at' => optional($item->read_at)->toIso8601String(),
                    'created_at' => optional($item->created_at)->toIso8601String(),
                ];
            })->values(),
        ]);
    }

    /** หน้าดูทั้งหมด รวมรายการที่ล้างออกจากกล่องแล้ว */
    public function all(Request $request): View
    {
        $unreadOnly = $request->query('filter') === 'unread';

        return view('notifications.index', [
            'notifications' => $this->service->paginateForUser(Auth::user(), $unreadOnly),
            'unreadOnly' => $unreadOnly,
        ]);
    }

    /** เปิดรายการ: บันทึกว่าอ่านแล้วก่อนพาไปหน้าเอกสาร */
    public function open(int $id): RedirectResponse
    {
        $notification = $this->service->findForUser($id, Auth::user());
        abort_if($notification === null, 404);
        $this->service->markRead($id, Auth::user());

        return redirect()->to($notification->action_url ?: route('marketing.notifications.all'));
    }

    public function clearRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $count = $this->service->clearRead($user);

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'updated' => $count, 'unread_count' => $this->service->unreadCountForUser($user)])
            : redirect()->back();
    }

    public function markRead(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        $ok = $this->service->markRead($id, $user);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'ok' => $ok,
                'unread_count' => $this->service->unreadCountForUser($user),
            ]);
        }

        return redirect()->back();
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        $count = $this->service->markAllRead($user);

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'updated' => $count,
                'unread_count' => $this->service->unreadCountForUser($user),
            ]);
        }

        return redirect()->back()->with('success', __('Marked all notifications as read'));
    }
}
