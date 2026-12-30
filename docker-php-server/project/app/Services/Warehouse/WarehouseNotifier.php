<?php

namespace App\Services\Warehouse;

use App\Models\User;
use App\Services\Marketing\UserNotificationService;
use App\Services\RoleDelegationService;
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
        ?int $relatedId = null,
        string $severity = 'info'
    ): bool {
        $user = $userId ? User::find($userId) : null;
        if (!$user) {
            return false;
        }

        try {
            $this->notifications->sendToUser(
                $this->notifications->resolveParentId($user),
                (int) $user->id,
                'warehouse',
                $title,
                $message,
                $url,
                $relatedType,
                $relatedId,
                $severity
            );

            return true;
        } catch (\Throwable $e) {
            Log::warning('warehouse.notification.failed', ['user_id' => $userId, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * ส่งถึงทุกคนในบริษัทที่มีสิทธิ์ข้อใดข้อหนึ่ง ปกติยกเว้นคนที่กดเอง
     *
     * @param list<string> $permissions
     * @param callable(User): bool|null $only กรองผู้รับเพิ่มจากสิทธิ์
     * @param bool $excludeActor ไม่ส่งหาคนที่กดเอง
     * @param list<string> $orRoles บทบาทหรือประเภทผู้ใช้ที่ได้รับด้วยแม้ไม่มีสิทธิ์ข้างต้น
     */
    public function sendToPermissions(
        int $parentId,
        array $permissions,
        string $title,
        string $message,
        ?string $url = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
        ?callable $only = null,
        array $orRoles = [],
        string $severity = 'info',
        bool $excludeActor = true
    ): int {
        $named = fn ($q) => $q->whereIn('name', $permissions);
        $delegatees = app(RoleDelegationService::class)->delegateeIds($parentId, $permissions, $orRoles);
        $recipients = User::query()
            ->where(fn ($q) => $q->where('parent_id', $parentId)->orWhere('id', $parentId))
            ->when($excludeActor, fn ($q) => $q->where('id', '!=', (int) Auth::id()))
            ->where(fn ($q) => $q->whereHas('permissions', $named)->orWhereHas('roles.permissions', $named)->orWhereIn('id', $delegatees)
                ->when($orRoles !== [], fn ($q) => $q->orWhereIn('type', $orRoles)->orWhereHas('roles', fn ($r) => $r->whereIn('name', $orRoles))))
            ->get();

        return $recipients
            ->when($only !== null, fn ($users) => $users->filter($only))
            ->filter(fn (User $user) => $this->send((int) $user->id, $title, $message, $url, $relatedType, $relatedId, $severity))
            ->count();
    }
}
