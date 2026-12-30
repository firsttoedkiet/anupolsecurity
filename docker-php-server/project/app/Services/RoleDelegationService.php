<?php

namespace App\Services;

use App\Http\Controllers\RoleDelegationController;
use App\Models\Leave;
use App\Models\RoleDelegation;
use App\Models\User;
use App\Services\Marketing\UserNotificationService;
use App\Support\RoleCapacity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * มอบหมายบทบาทชั่วคราว (Feedback #22)
 *
 * สิทธิ์ที่รับมอบคำนวณสดทุกคำขอจากช่วงเวลา ไม่เขียนลง model_has_roles งานตามเวลาแค่ปรับสถานะและแจ้งเตือน
 * หากงานตามเวลาหยุด สิทธิ์จึงยังหมดตรงเวลา
 */
class RoleDelegationService
{
    public const MAX_CONCURRENT = 2;

    /**
     * สิทธิ์ที่ไม่ส่งต่อไปกับบทบาท เพราะใช้เพิ่มสิทธิ์ถาวรให้ตัวเองหรือมอบต่อเป็นลูกโซ่ได้
     */
    public const NOT_DELEGABLE = [
        'manage role', 'create role', 'edit role', 'delete role',
        'manage permission', 'create permission', 'edit permission', 'delete permission',
        'manage user', 'create user', 'edit user', 'delete user',
        'manage role delegation', 'approve role delegation',
    ];

    /** @var array<int, Collection<int, RoleDelegation>> */
    private array $memo = [];

    private int $suspended = 0;

    private ?int $only = null;

    public function __construct(private readonly UserNotificationService $notifications)
    {
    }

    public function forget(): void
    {
        $this->memo = [];
    }

    // ==================== สิทธิ์ที่มีผลตอนนี้ ====================

    /** @return Collection<int, RoleDelegation> */
    public function activeForUser(User $user): Collection
    {
        if ($this->suspended > 0 || ! $user->id) {
            return collect();
        }

        return $this->candidates($user)
            ->filter(fn (RoleDelegation $d) => $d->starts_at <= now() && $d->ends_at >= now() && ($this->only === null || (int) $d->id === $this->only))
            ->values();
    }

    /** @return Collection<int, RoleDelegation> รายการที่อนุมัติแล้วและยังไม่หมดเวลา จำไว้ตลอดคำขอ */
    private function candidates(User $user): Collection
    {
        return $this->memo[(int) $user->id] ??= $this->loadCandidates($user);
    }

    private function loadCandidates(User $user): Collection
    {
        try {
            $rows = RoleDelegation::query()
                ->where('delegatee_id', $user->id)
                ->whereIn('status', [RoleDelegation::SCHEDULED, RoleDelegation::ACTIVE])
                ->whereNotNull('approved_by')
                ->where('ends_at', '>=', now())
                ->with(['role.permissions', 'delegator.roles'])
                ->get();
        } catch (QueryException $e) {
            // ขึ้นโค้ดก่อนรัน migration ต้องไม่ทำให้ทั้งระบบเปิดไม่ได้
            return collect();
        }
        $company = $this->notifications->resolveParentId($user);

        // ผู้มอบถูกปิดบัญชีหรือเสียบทบาทนั้นไปแล้ว ผู้รับมอบก็ใช้ต่อไม่ได้
        return $rows->filter(fn (RoleDelegation $d) => (int) $d->parent_id === $company
            && $d->role !== null
            && $d->delegator !== null
            && (int) $d->delegator->is_active === 1
            && $this->notifications->resolveParentId($d->delegator) === $company
            && $d->delegator->roles->contains('id', $d->delegated_role_id))->values();
    }

    /** @return Collection<int, string> */
    public function permissionsOf(RoleDelegation $delegation): Collection
    {
        return $delegation->role->permissions->pluck('name')->diff(self::NOT_DELEGABLE)->values();
    }

    /** @return Collection<int, string> */
    public function delegatedPermissionsForUser(User $user): Collection
    {
        return $this->activeForUser($user)->flatMap(fn (RoleDelegation $d) => $this->permissionsOf($d))->unique()->values();
    }

    /**
     * ตรวจด้วยบทบาทถาวรอย่างเดียว ไม่นับที่รับมอบ
     *
     * @template T
     * @param callable(): T $check
     * @return T
     */
    public function permanently(callable $check): mixed
    {
        $this->suspended++;
        try {
            return $check();
        } finally {
            $this->suspended--;
        }
    }

    /**
     * หน้าแรกและกล่องงานแสดงตามบทบาทเดิม จนกว่าผู้ใช้จะเลือกมุมมองของบทบาทที่รับมอบ ไม่มีผลต่อสิทธิ์
     *
     * @template T
     * @param callable(): T $check
     * @return T
     */
    public function inDisplayContext(User $user, callable $check): mixed
    {
        $selected = (int) session(RoleDelegationController::CONTEXT_KEY);

        return $selected > 0 && $this->activeForUser($user)->contains('id', $selected) ? $check() : $this->permanently($check);
    }

    /** ผู้มอบของรายการที่ทำให้ผ่านการตรวจ คืน null เมื่อผ่านด้วยบทบาทถาวร หรือไม่ผ่านเลย */
    public function grantedBy(User $user, callable $check): ?RoleDelegation
    {
        $active = $this->activeForUser($user);
        if ($active->isEmpty() || $this->permanently($check)) {
            return null;
        }
        $previous = $this->only;
        try {
            foreach ($active as $delegation) {
                $this->only = (int) $delegation->id;
                if ($check()) {
                    return $delegation;
                }
            }
        } finally {
            $this->only = $previous;
        }

        return null;
    }

    /** @return list<RoleCapacity> ฐานะของตัวเองก่อน ตามด้วยบทบาทที่รับมอบ */
    public function capacities(User $user): array
    {
        $own = new RoleCapacity(
            $user->getRoleNames()->push((string) $user->type)->values()->all(),
            fn (string $permission) => $this->permanently(fn () => $user->can($permission))
        );

        return [$own, ...$this->activeForUser($user)->map(function (RoleDelegation $d): RoleCapacity {
            $permissions = $this->permissionsOf($d)->flip();

            return new RoleCapacity([$d->role->name], fn (string $permission) => $permissions->has($permission));
        })->all()];
    }

    /**
     * ผู้ที่รับมอบบทบาทซึ่งมีสิทธิ์ข้อใดข้อหนึ่ง หรือชื่อบทบาทตรง ใช้หาผู้รับแจ้งเตือน
     *
     * @param list<string> $permissions
     * @param list<string> $roles
     * @return list<int>
     */
    public function delegateeIds(int $parentId, array $permissions, array $roles = []): array
    {
        $permissions = array_values(array_diff($permissions, self::NOT_DELEGABLE));
        try {
            return RoleDelegation::query()->currentlyActive()->where('parent_id', $parentId)
                ->whereHas('role', fn ($q) => $q->whereIn('name', $roles)->orWhereHas('permissions', fn ($p) => $p->whereIn('name', $permissions)))
                ->pluck('delegatee_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        } catch (QueryException $e) {
            return [];
        }
    }

    // ==================== จัดการรายการ ====================

    public function isOwnerLevel(User $user): bool
    {
        return in_array($user->type, ['owner', 'super admin'], true);
    }

    /** สร้างแทนผู้อื่นและมีผลทันที */
    public function canManage(User $user): bool
    {
        return $this->isOwnerLevel($user) || $this->permanently(fn () => $user->can('manage role delegation'));
    }

    public function canApprove(User $user): bool
    {
        return $this->canManage($user) || $this->permanently(fn () => $user->can('approve role delegation'));
    }

    /** ผู้อนุมัติต้องไม่ใช่ผู้มอบหรือผู้รับมอบเอง ยกเว้นเจ้าของบริษัท และบทบาทเจ้าของต้องให้เจ้าของอนุมัติ */
    public function canDecide(User $user, RoleDelegation $delegation): bool
    {
        if ($delegation->status !== RoleDelegation::PENDING || ! $delegation->ends_at->isFuture() || ! $this->canApprove($user)) {
            return false;
        }

        return $this->isOwnerLevel($user)
            || ($delegation->role?->name !== 'owner' && ! in_array((int) $user->id, [(int) $delegation->delegator_id, (int) $delegation->delegatee_id], true));
    }

    public function canRevoke(User $user, RoleDelegation $delegation): bool
    {
        return $delegation->isOpen()
            && (in_array((int) $user->id, [(int) $delegation->delegator_id, (int) $delegation->created_by], true) || $this->canManage($user));
    }

    /** บทบาทถาวรที่ผู้ใช้คนนี้มอบได้ ไม่รวมบทบาทที่รับมอบมา */
    public function delegableRoles(User $delegator): Collection
    {
        return $delegator->roles
            ->filter(fn (Role $role) => ! in_array($role->name, ['super admin', 'client'], true) && ($role->name !== 'owner' || $delegator->type === 'owner'))
            ->values();
    }

    /** @param array{delegator_id: int, delegatee_id: int, role_id: int, starts_at: string, ends_at: string, reason?: ?string, leave_id?: ?int} $data */
    public function createDelegation(User $actor, int $parentId, array $data): RoleDelegation
    {
        $startsAt = Carbon::parse($data['starts_at']);
        $endsAt = Carbon::parse($data['ends_at']);

        $delegation = DB::transaction(function () use ($actor, $parentId, $data, $startsAt, $endsAt): RoleDelegation {
            // ล็อกผู้รับมอบ กันสองคำขอพร้อมกันเกินจำนวนที่กำหนด
            $delegatee = $this->companyUser($parentId, $data['delegatee_id'], true) ?? $this->fail('delegatee_id', __('ไม่พบผู้รับมอบหมายในบริษัทนี้'));
            $delegator = $this->companyUser($parentId, $data['delegator_id']) ?? $this->fail('delegator_id', __('ไม่พบผู้มอบหมายในบริษัทนี้'));

            if ((int) $delegator->id === (int) $delegatee->id) {
                $this->fail('delegatee_id', __('มอบหมายให้ตนเองไม่ได้'));
            }
            if ((int) $delegator->id !== (int) $actor->id && ! $this->canManage($actor)) {
                $this->fail('delegator_id', __('มอบหมายได้เฉพาะบทบาทของตนเอง'));
            }
            if ($endsAt <= $startsAt || $endsAt->isPast()) {
                $this->fail('ends_at', __('เวลาสิ้นสุดต้องอยู่หลังเวลาเริ่ม และยังไม่ผ่านไป'));
            }
            $role = $this->delegableRoles($delegator)->firstWhere('id', $data['role_id'])
                ?? $this->fail('role_id', __('มอบได้เฉพาะบทบาทถาวรที่ผู้มอบถืออยู่'));
            if ($role->name === 'owner' && ! $this->isOwnerLevel($actor)) {
                $this->fail('role_id', __('บทบาทเจ้าของมอบได้โดยเจ้าของบริษัทเท่านั้น'));
            }
            if ($delegatee->roles->contains('id', $role->id)) {
                $this->fail('delegatee_id', __('ผู้รับมอบมีบทบาทนี้อยู่แล้ว'));
            }
            if (! empty($data['leave_id']) && ! Leave::query()->whereKey($data['leave_id'])->where('parent_id', $parentId)->where('guard_id', $delegator->id)->exists()) {
                $this->fail('leave_id', __('ใบลานี้ไม่ใช่ของผู้มอบหมาย'));
            }
            $this->assertRoomFor($delegatee, $delegator, $role, $startsAt, $endsAt);

            // ผู้มีอำนาจที่มอบบทบาทให้ตัวเองต้องให้คนอื่นอนุมัติ
            $immediate = $this->isOwnerLevel($actor) || ($this->canManage($actor) && (int) $actor->id !== (int) $delegatee->id);

            return RoleDelegation::create([
                'parent_id' => $parentId,
                'delegator_id' => $delegator->id,
                'delegatee_id' => $delegatee->id,
                'delegated_role_id' => $role->id,
                'leave_id' => $data['leave_id'] ?? null,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => $immediate ? $this->approvedStatus($startsAt) : RoleDelegation::PENDING,
                'reason' => $data['reason'] ?? null,
                'created_by' => $actor->id,
                'approved_by' => $immediate ? $actor->id : null,
                'approved_at' => $immediate ? now() : null,
            ]);
        });

        if ($delegation->status === RoleDelegation::PENDING) {
            $this->notifyApprovers($delegation, $actor);
        } else {
            $this->notifyBoth($delegation, $actor, 'role_delegation_granted', __('ได้รับมอบหมายบทบาทชั่วคราว'), __('มอบหมายบทบาทแล้ว'));
        }

        return $delegation;
    }

    public function approveDelegation(RoleDelegation $delegation, User $actor): RoleDelegation
    {
        $delegation = $this->change($delegation, function (RoleDelegation $locked) use ($actor): void {
            if (! $this->canDecide($actor, $locked)) {
                $this->fail('delegation', __('รายการนี้อนุมัติไม่ได้ หรือมีผู้ดำเนินการไปแล้ว'));
            }
            // ผู้มอบอาจเสียบทบาทไประหว่างรออนุมัติ
            if (! $locked->delegator || ! $this->delegableRoles($locked->delegator)->contains('id', $locked->delegated_role_id)) {
                $this->fail('delegation', __('ผู้มอบไม่ได้ถือบทบาทนี้แล้ว'));
            }
            $locked->fill(['status' => $this->approvedStatus($locked->starts_at), 'approved_by' => $actor->id, 'approved_at' => now()]);
        });
        $this->notifyBoth($delegation, $actor, 'role_delegation_granted', __('ได้รับมอบหมายบทบาทชั่วคราว'), __('คำขอมอบหมายบทบาทได้รับอนุมัติ'));

        return $delegation;
    }

    public function rejectDelegation(RoleDelegation $delegation, User $actor, string $reason): RoleDelegation
    {
        $delegation = $this->change($delegation, function (RoleDelegation $locked) use ($actor, $reason): void {
            if (! $this->canDecide($actor, $locked)) {
                $this->fail('delegation', __('รายการนี้อนุมัติไม่ได้ หรือมีผู้ดำเนินการไปแล้ว'));
            }
            $locked->fill(['status' => RoleDelegation::REJECTED, 'revoked_by' => $actor->id, 'revoked_at' => now(), 'revoke_reason' => $reason]);
        });
        $this->send($delegation, [(int) $delegation->delegator_id, (int) $delegation->created_by], $actor, 'role_delegation_rejected', __('คำขอมอบหมายบทบาทไม่ได้รับอนุมัติ'), $reason);

        return $delegation;
    }

    public function revokeDelegation(RoleDelegation $delegation, User $actor, ?string $reason = null): RoleDelegation
    {
        $delegation = $this->change($delegation, function (RoleDelegation $locked) use ($actor, $reason): void {
            if (! $this->canRevoke($actor, $locked)) {
                $this->fail('delegation', __('ยกเลิกรายการนี้ไม่ได้'));
            }
            $locked->fill(['status' => RoleDelegation::REVOKED, 'revoked_by' => $actor->id, 'revoked_at' => now(), 'revoke_reason' => $reason ?: 'manual']);
        });
        if ($delegation->approved_by) {
            $this->notifyBoth($delegation, $actor, 'role_delegation_revoked', __('บทบาทชั่วคราวถูกยกเลิก'), __('การมอบหมายบทบาทถูกยกเลิก'));
        }

        return $delegation;
    }

    /** ปรับสถานะตามเวลาและแจ้งเตือน เรียกซ้ำได้ @return array{activated: int, expired: int} */
    public function syncLifecycleStatuses(): array
    {
        $result = ['activated' => 0, 'expired' => 0];
        $due = RoleDelegation::query()->whereIn('status', RoleDelegation::OPEN)
            ->where(fn ($q) => $q->where('ends_at', '<', now())
                ->orWhere(fn ($s) => $s->where('status', RoleDelegation::SCHEDULED)->where('starts_at', '<=', now())))
            ->get();

        foreach ($due as $row) {
            $from = null;
            $changed = $this->change($row, function (RoleDelegation $locked) use (&$from): void {
                if ($locked->ends_at->isPast() && in_array($locked->status, RoleDelegation::OPEN, true)) {
                    $from = $locked->status;
                    $locked->fill(['status' => RoleDelegation::EXPIRED, 'revoked_at' => now(), 'revoke_reason' => 'auto_expired']);
                } elseif ($locked->status === RoleDelegation::SCHEDULED && $locked->starts_at->isPast()) {
                    $from = $locked->status;
                    $locked->status = RoleDelegation::ACTIVE;
                }
            });
            if ($from === null) {
                continue;
            }
            if ($changed->status === RoleDelegation::ACTIVE) {
                $result['activated']++;
                $this->send($changed, [(int) $changed->delegatee_id], null, 'role_delegation_started', __('เริ่มใช้บทบาทชั่วคราวได้แล้ว'));
            } else {
                $result['expired']++;
                $title = $from === RoleDelegation::PENDING ? __('คำขอมอบหมายบทบาทหมดเวลาโดยไม่มีผู้อนุมัติ') : __('บทบาทชั่วคราวหมดเวลาแล้ว');
                $to = $from === RoleDelegation::PENDING ? [$changed->delegator_id] : [$changed->delegator_id, $changed->delegatee_id];
                $this->send($changed, array_map('intval', $to), null, 'role_delegation_expired', $title);
            }
        }

        return $result;
    }

    // ==================== ภายใน ====================

    private function approvedStatus(Carbon $startsAt): string
    {
        return $startsAt->isFuture() ? RoleDelegation::SCHEDULED : RoleDelegation::ACTIVE;
    }

    /** รับมอบทับช่วงเวลากันได้ไม่เกินสองรายการ ณ ขณะใดขณะหนึ่ง (Q20) */
    private function assertRoomFor(User $delegatee, User $delegator, Role $role, Carbon $startsAt, Carbon $endsAt): void
    {
        $overlaps = RoleDelegation::query()->where('delegatee_id', $delegatee->id)
            ->whereIn('status', RoleDelegation::OPEN)
            ->where('starts_at', '<', $endsAt)->where('ends_at', '>', $startsAt)->where('ends_at', '>=', now())
            ->get();

        if ($overlaps->contains(fn ($d) => (int) $d->delegator_id === (int) $delegator->id && (int) $d->delegated_role_id === (int) $role->id)) {
            $this->fail('delegatee_id', __('มีการมอบหมายบทบาทนี้ในช่วงเวลาเดียวกันอยู่แล้ว'));
        }
        // จำนวนที่ทับกันเพิ่มขึ้นได้เฉพาะตอนที่มีรายการเริ่ม จึงนับแค่จุดเริ่มเหล่านั้น
        $points = $overlaps->pluck('starts_at')->filter(fn ($at) => $at > $startsAt)->push($startsAt);
        foreach ($points as $point) {
            if ($overlaps->filter(fn ($d) => $d->starts_at <= $point && $d->ends_at > $point)->count() >= self::MAX_CONCURRENT) {
                $this->fail('delegatee_id', __('ผู้รับมอบมีบทบาทชั่วคราวครบ :max รายการในช่วงเวลานี้แล้ว', ['max' => self::MAX_CONCURRENT]));
            }
        }
    }

    private function companyUser(int $parentId, int $id, bool $lock = false): ?User
    {
        $user = User::query()->whereKey($id)->where('is_active', 1)->whereNotIn('type', ['client', 'super admin'])
            ->when($lock, fn ($q) => $q->lockForUpdate())->first();

        return $user && $this->notifications->resolveParentId($user) === $parentId ? $user : null;
    }

    private function change(RoleDelegation $delegation, callable $apply): RoleDelegation
    {
        return DB::transaction(function () use ($delegation, $apply): RoleDelegation {
            $locked = RoleDelegation::query()->lockForUpdate()->findOrFail($delegation->id);
            $apply($locked);
            $locked->save();

            return $locked;
        });
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function notifyApprovers(RoleDelegation $delegation, User $actor): void
    {
        $approvers = User::query()->where('is_active', 1)
            ->where(fn ($q) => $q->where('id', $delegation->parent_id)->orWhere('parent_id', $delegation->parent_id)->orWhere('tenant_root_user_id', $delegation->parent_id))
            ->get()
            ->filter(fn (User $user) => $this->notifications->resolveParentId($user) === (int) $delegation->parent_id && $this->canDecide($user, $delegation));
        $this->send($delegation, $approvers->modelKeys(), $actor, 'role_delegation_requested', __('คำขอมอบหมายบทบาทรออนุมัติ'), null, 'warn');
    }

    private function notifyBoth(RoleDelegation $delegation, User $actor, string $type, string $delegateeTitle, string $delegatorTitle): void
    {
        $this->send($delegation, [(int) $delegation->delegatee_id], $actor, $type, $delegateeTitle, null, 'warn');
        $this->send($delegation, [(int) $delegation->delegator_id], $actor, $type, $delegatorTitle);
    }

    /** @param list<int> $userIds */
    private function send(RoleDelegation $delegation, array $userIds, ?User $actor, string $type, string $title, ?string $extra = null, string $severity = 'info'): void
    {
        $delegation->loadMissing(['role', 'delegator', 'delegatee']);
        $body = __(':role ของ :from มอบให้ :to ตั้งแต่ :start ถึง :end', [
            'role' => $delegation->role?->name ?? '-',
            'from' => $delegation->delegator?->name ?? '-',
            'to' => $delegation->delegatee?->name ?? '-',
            'start' => btDate($delegation->starts_at, 'd/m/Y H:i'),
            'end' => btDate($delegation->ends_at, 'd/m/Y H:i'),
        ]) . ($extra ? ' | ' . $extra : '');
        foreach (array_unique($userIds) as $userId) {
            if ($actor && (int) $actor->id === $userId) {
                continue;
            }
            $this->notifications->sendToUser((int) $delegation->parent_id, $userId, $type, $title, $body, route('role-delegation.index'), 'role_delegations', (int) $delegation->id, $severity);
        }
    }
}
