<?php

namespace App\Services\Warehouse;

use App\Models\User;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * ส่งแจ้งเตือนงานคลังเข้ากระดิ่งในระบบ ถ้าส่งไม่สำเร็จจะไม่หยุดงานคลัง
 */
class WarehouseNotifier
{
    public function __construct(private readonly UserNotificationService $notifications)
    {
    }

    public function send(
        ?int $userId,
        string $title,
        string $message,
        ?string $url = null,
        ?string $relatedType = null,
        ?int $relatedId = null
    ): bool {
        $user = $userId ? User::find($userId) : null;
        if (!$user) {
            return false;
        }

        try {
            $this->notifications->sendToUser(
                (int) ($user->parent_id ?: $user->id),
                (int) $user->id,
                'warehouse',
                $title,
                $message,
                $url,
                $relatedType,
                $relatedId
            );

            return true;
        } catch (\Throwable $e) {
            Log::warning('warehouse.notification.failed', ['user_id' => $userId, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * ส่งถึงทุกคนในบริษัทที่มีสิทธิ์ข้อใดข้อหนึ่ง ยกเว้นคนที่กดเอง
     *
     * @param list<string> $permissions
     */
    public function sendToPermissions(
        int $parentId,
        array $permissions,
        string $title,
        string $message,
        ?string $url = null,
        ?string $relatedType = null,
        ?int $relatedId = null
    ): int {
        $named = fn ($q) => $q->whereIn('name', $permissions);
        $recipients = User::query()
            ->where(fn ($q) => $q->where('parent_id', $parentId)->orWhere('id', $parentId))
            ->where('id', '!=', (int) Auth::id())
            ->where(fn ($q) => $q->whereHas('permissions', $named)->orWhereHas('roles.permissions', $named))
            ->pluck('id');

        return $recipients
            ->filter(fn ($id) => $this->send((int) $id, $title, $message, $url, $relatedType, $relatedId))
            ->count();
    }
}
