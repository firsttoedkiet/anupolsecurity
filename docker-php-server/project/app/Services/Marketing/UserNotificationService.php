<?php

namespace App\Services\Marketing;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class UserNotificationService
{
    public function sendToUser(
        int $parentId,
        int $userId,
        string $type,
        string $title,
        ?string $body = null,
        ?string $actionUrl = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
        ?string $severity = null
    ): UserNotification {
        return UserNotification::create([
            'parent_id' => $parentId,
            'user_id' => $userId,
            'role_name' => null,
            'type' => $type,
            'severity' => in_array($severity, ['info', 'warn', 'critical'], true) ? $severity : 'info',
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'read_at' => null,
        ]);
    }

    public function sendToRole(
        int $parentId,
        string $roleName,
        string $type,
        string $title,
        ?string $body = null,
        ?string $actionUrl = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
        ?string $severity = null
    ): UserNotification {
        return UserNotification::create([
            'parent_id' => $parentId,
            'user_id' => null,
            'role_name' => $roleName,
            'type' => $type,
            'severity' => in_array($severity, ['info', 'warn', 'critical'], true) ? $severity : 'info',
            'title' => $title,
            'body' => $body,
            'action_url' => $actionUrl,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'read_at' => null,
        ]);
    }

    /**
     * @return Collection<int, UserNotification>
     */
    public function unreadForUser(User $user, int $limit = 15): Collection
    {
        if (!Schema::hasTable('user_notifications')) {
            return new Collection();
        }

        $parentId = $this->resolveParentId($user);
        $roleNames = $this->resolveRoleNames($user);

        return UserNotification::query()
            ->forUserOrRoles($parentId, (int) $user->id, $roleNames)
            ->unread()
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function unreadCountForUser(User $user): int
    {
        if (!Schema::hasTable('user_notifications')) {
            return 0;
        }

        $parentId = $this->resolveParentId($user);
        $roleNames = $this->resolveRoleNames($user);

        return UserNotification::query()
            ->forUserOrRoles($parentId, (int) $user->id, $roleNames)
            ->unread()
            ->count();
    }

    public function markRead(int $notificationId, User $user): bool
    {
        if (!Schema::hasTable('user_notifications')) {
            return false;
        }

        $parentId = $this->resolveParentId($user);
        $roleNames = $this->resolveRoleNames($user);

        $updated = UserNotification::query()
            ->where('id', $notificationId)
            ->forUserOrRoles($parentId, (int) $user->id, $roleNames)
            ->whereNull('read_at')
            ->update(['read_at' => Carbon::now()]);

        return $updated > 0;
    }

    public function markAllRead(User $user): int
    {
        if (!Schema::hasTable('user_notifications')) {
            return 0;
        }

        $parentId = $this->resolveParentId($user);
        $roleNames = $this->resolveRoleNames($user);

        return UserNotification::query()
            ->forUserOrRoles($parentId, (int) $user->id, $roleNames)
            ->unread()
            ->update(['read_at' => Carbon::now()]);
    }

    private function resolveParentId(User $user): int
    {
        if (method_exists($user, 'parentId')) {
            return (int) $user->parentId();
        }

        return (int) ($user->parent_id ?: $user->id);
    }

    /**
     * บทบาทที่ใช้จับคู่แจ้งเตือน: role ในระบบสิทธิ์รวมกับ users.type
     *
     * @return list<string>
     */
    public function resolveRoleNames(User $user): array
    {
        $names = [];
        if (method_exists($user, 'getRoleNames')) {
            $names = $user->getRoleNames()->toArray();
        }
        if (!empty($user->type) && !in_array($user->type, $names, true)) {
            $names[] = (string) $user->type;
        }

        return array_values(array_filter(array_unique($names)));
    }
}
