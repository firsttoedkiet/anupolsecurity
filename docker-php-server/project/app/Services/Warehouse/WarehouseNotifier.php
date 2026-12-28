<?php

namespace App\Services\Warehouse;

use App\Models\User;
use App\Services\Marketing\UserNotificationService;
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
}
