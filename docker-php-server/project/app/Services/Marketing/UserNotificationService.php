<?php

namespace App\Services\Marketing;

use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserNotificationState;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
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
        if (!$this->isReady()) {
            return new Collection();
        }

        return $this->queryFor($user)->unreadBy((int) $user->id)->orderByDesc('id')->limit($limit)->get();
    }

    /**
     * รายการล่าสุดในกล่องกระดิ่ง ทั้งที่อ่านแล้วและยังไม่อ่าน ยกเว้นที่ผู้ใช้ล้างออกแล้ว
     *
     * @return Collection<int, UserNotification>
     */
    public function recentForUser(User $user, int $limit = 20): Collection
    {
        if (!$this->isReady()) {
            return new Collection();
        }

        return $this->queryFor($user)
            ->notClearedBy((int) $user->id)
            ->with(['states' => fn ($state) => $state->where('user_id', $user->id)])
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * ประวัติทั้งหมดรวมรายการที่ล้างออกจากกล่องแล้ว
     */
    public function paginateForUser(User $user, bool $unreadOnly = false, int $perPage = 20): LengthAwarePaginator
    {
        return $this->queryFor($user)
            ->when($unreadOnly, fn ($query) => $query->unreadBy((int) $user->id))
            ->with(['states' => fn ($state) => $state->where('user_id', $user->id)])
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForUser(int $notificationId, User $user): ?UserNotification
    {
        return $this->queryFor($user)->find($notificationId);
    }

    public function unreadCountForUser(User $user): int
    {
        return $this->isReady() ? $this->queryFor($user)->unreadBy((int) $user->id)->count() : 0;
    }

    public function markRead(int $notificationId, User $user): bool
    {
        return $this->isReady()
            && $this->markQueryRead($this->queryFor($user)->whereKey($notificationId), $user) > 0;
    }

    public function markAllRead(User $user): int
    {
        return $this->isReady() ? $this->markQueryRead($this->queryFor($user), $user) : 0;
    }

    /**
     * เอารายการที่อ่านแล้วออกจากกล่องของผู้ใช้คนนี้ โดยไม่ลบข้อมูลและไม่กระทบคนอื่น
     */
    public function clearRead(User $user): int
    {
        if (!$this->isReady()) {
            return 0;
        }

        $ids = $this->queryFor($user)->readBy((int) $user->id)->notClearedBy((int) $user->id)->pluck('id');
        $this->saveStates($ids, $user, 'cleared_at');

        return $ids->count();
    }

    /**
     * แจ้งเตือนที่ส่งถึงคนเดียวบันทึกบนแถวเดิม ส่วนแจ้งเตือนบทบาทบันทึกแยกรายคน
     */
    private function markQueryRead(Builder $query, User $user): int
    {
        $query->unreadBy((int) $user->id);
        $roleIds = (clone $query)->whereNull('user_id')->pluck('id');
        $personal = (clone $query)->where('user_id', $user->id)->update(['read_at' => Carbon::now()]);
        $this->saveStates($roleIds, $user, 'read_at');

        return $personal + $roleIds->count();
    }

    /** @param \Illuminate\Support\Collection<int, int> $ids */
    private function saveStates(\Illuminate\Support\Collection $ids, User $user, string $column): void
    {
        foreach ($ids->chunk(500) as $chunk) {
            UserNotificationState::upsert(
                $chunk->map(fn ($id) => [
                    'user_notification_id' => $id,
                    'user_id' => $user->id,
                    $column => Carbon::now(),
                ])->values()->all(),
                ['user_notification_id', 'user_id'],
                [$column]
            );
        }
    }

    private function queryFor(User $user): Builder
    {
        $roleNames = $this->resolveRoleNames($user);
        $query = UserNotification::query()
            ->forUserOrRoles($this->resolveParentId($user), (int) $user->id, $roleNames);

        // แจ้งหลายบทบาทจะบันทึกบทบาทละแถว คนที่ถือสองบทบาท (รวมที่รับมอบชั่วคราว) ให้เห็นเรื่องเดียวกันครั้งเดียว
        if (count($roleNames) > 1) {
            $query->where(fn ($q) => $q->whereNotNull('user_notifications.user_id')->orWhereNotExists(fn ($twin) => $twin
                ->selectRaw('1')->from('user_notifications as twin')
                ->whereColumn('twin.parent_id', 'user_notifications.parent_id')
                ->whereNull('twin.user_id')
                ->whereIn('twin.role_name', $roleNames)
                ->whereColumn('twin.type', 'user_notifications.type')
                ->whereColumn('twin.title', 'user_notifications.title')
                ->whereColumn('twin.id', '<', 'user_notifications.id')
                ->whereRaw('twin.created_at >= user_notifications.created_at - INTERVAL 10 SECOND')));
        }

        return $query;
    }

    private function isReady(): bool
    {
        return Schema::hasTable('user_notifications') && Schema::hasTable('user_notification_states');
    }

    /** บริษัทที่ใช้ทั้งตอนบันทึกและตอนเปิดกล่องแจ้งเตือน ต้องตรงกัน */
    public function resolveParentId(User $user): int
    {
        // กฎเดียวกับ parentId(): เจ้าของใช้ id ตัวเองหรือบริษัทที่ผูกไว้ เพราะ parent_id ของเจ้าของชี้ไปที่ผู้ดูแลแพลตฟอร์ม
        if ($user->type === 'owner') {
            return (int) ($user->tenant_root_user_id ?: $user->id);
        }
        if ($user->type === 'super admin') {
            return (int) $user->id;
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
            // ผู้รับมอบบทบาทเห็นแจ้งเตือนของบทบาทนั้นระหว่างที่ยังมีผล
            $names = $user->getRoleNames()->merge($user->delegatedRoleNames())->toArray();
        }
        if (!empty($user->type) && !in_array($user->type, $names, true)) {
            $names[] = (string) $user->type;
        }

        return array_values(array_filter(array_unique($names)));
    }
}
