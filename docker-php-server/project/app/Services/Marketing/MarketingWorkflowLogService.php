<?php

namespace App\Services\Marketing;

use App\Models\MarketingWorkflowLog;
use App\Models\User;
use App\Services\RoleDelegationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

class MarketingWorkflowLogService
{
    public function __construct(
        protected ?UserNotificationService $notifications = null
    ) {
        $this->notifications = $this->notifications ?? app(UserNotificationService::class);
    }

    public function record(
        int $parentId,
        string $subjectType,
        int $subjectId,
        string $action,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        ?string $note = null,
        ?User $actor = null
    ): ?MarketingWorkflowLog {
        if (!Schema::hasTable('marketing_workflow_logs')) {
            return null;
        }

        $actor = $actor ?? auth()->user();
        $actorName = $actor ? trim((string) ($actor->name ?? $actor->email ?? 'System')) : 'System';
        $actorRole = $actor ? (string) ($actor->type ?? '') : 'system';

        // บันทึกว่าทำแทนใคร เมื่อขั้นนี้ผ่านได้เพราะบทบาทที่รับมอบ
        $required = match (true) {
            str_starts_with($action, 'executive_') => [self::class, 'isExecutive'],
            str_starts_with($action, 'mk_manager_'), $action === 'submit_executive' => [self::class, 'isMarketingManager'],
            default => null,
        };
        $delegation = $actor instanceof User && $required !== null
            ? app(RoleDelegationService::class)->grantedBy($actor, fn () => $required($actor))
            : null;
        if ($delegation) {
            $note = trim((string) $note . ' (' . __('รับมอบสิทธิ์แทน :name — บทบาท :role', ['name' => $delegation->delegator->name, 'role' => $delegation->role->name]) . ')');
        }

        return MarketingWorkflowLog::create([
            'parent_id' => $parentId,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
            'actor_id' => $actor ? (int) $actor->id : null,
            'actor_name' => $actorName,
            'actor_role' => $actorRole,
        ]);
    }

    /**
     * @return Collection<int, MarketingWorkflowLog>
     */
    public function history(string $subjectType, int $subjectId): Collection
    {
        if (!Schema::hasTable('marketing_workflow_logs')) {
            return new Collection();
        }

        return MarketingWorkflowLog::query()
            ->forSubject($subjectType, $subjectId)
            ->get();
    }

    /**
     * Send notification to one or more roles safely (skips if table missing).
     *
     * @param list<string> $roles
     */
    public function notifyRoles(
        int $parentId,
        array $roles,
        string $type,
        string $title,
        ?string $body = null,
        ?string $actionUrl = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
        ?string $severity = null
    ): void {
        if (!Schema::hasTable('user_notifications')) {
            return;
        }

        foreach (array_unique($roles) as $role) {
            try {
                $this->notifications->sendToRole(
                    $parentId,
                    $role,
                    $type,
                    $title,
                    $body,
                    $actionUrl,
                    $relatedType,
                    $relatedId,
                    $severity
                );
            } catch (\Throwable $e) {
                \Log::warning('Marketing workflow notifyRoles failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * @param list<string> $alsoNotifiedRoles บทบาทที่ได้รับเรื่องเดียวกันอยู่แล้ว ผู้ใช้ในบทบาทเหล่านี้จะไม่ได้รับซ้ำ
     */
    public function notifyUser(
        int $parentId,
        int $userId,
        string $type,
        string $title,
        ?string $body = null,
        ?string $actionUrl = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
        array $alsoNotifiedRoles = [],
        ?string $severity = null
    ): void {
        if (!Schema::hasTable('user_notifications')) {
            return;
        }

        if ($alsoNotifiedRoles !== []) {
            $user = User::find($userId);
            if ($user && array_intersect($alsoNotifiedRoles, $this->notifications->resolveRoleNames($user)) !== []) {
                return;
            }
        }

        try {
            $this->notifications->sendToUser(
                $parentId,
                $userId,
                $type,
                $title,
                $body,
                $actionUrl,
                $relatedType,
                $relatedId,
                $severity
            );
        } catch (\Throwable $e) {
            \Log::warning('Marketing workflow notifyUser failed: ' . $e->getMessage());
        }
    }

    /**
     * Check whether the given user has executive approval authority (CEO / owner / super admin).
     */
    public static function isExecutive(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $type = strtolower(trim((string) ($user->type ?? '')));
        if (in_array($type, ['super admin', 'owner', 'ceo'], true)) {
            return true;
        }

        if ($user->hasAnyRole(['super admin', 'owner', 'CEO', 'Test - CEO']) || $user->actsAsType(['owner', 'ceo'])) {
            return true;
        }

        if (method_exists($user, 'can') && ($user->can('approve quotation') || $user->can('approve security employment contract'))) {
            return true;
        }

        return false;
    }

    /**
     * Check whether the given user has Marketing Manager review authority (หัวหน้าฝ่ายการตลาด).
     */
    public static function isMarketingManager(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $type = strtolower(trim((string) ($user->type ?? '')));
        if (in_array($type, ['super admin', 'owner', 'marketing manager', 'หัวหน้าฝ่ายการตลาด'], true)) {
            return true;
        }

        if ($user->hasAnyRole(['super admin', 'owner', 'Marketing Manager', 'Test - Marketing Manager']) || $user->actsAsType(['owner', 'marketing manager'])) {
            return true;
        }

        if (method_exists($user, 'can') && ($user->can('review quotation as marketing manager') || $user->can('review security employment contract as marketing manager'))) {
            return true;
        }

        return false;
    }

    /**
     * ฝ่ายการตลาด (เจ้าหน้าที่และหัวหน้า) รวมเจ้าของระบบ
     */
    public static function isMarketingStaff(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return str_contains(strtolower(trim((string) ($user->type ?? ''))), 'marketing')
            || $user->hasAnyRole(['Marketing', 'Test - Marketing (MK)'])
            || $user->actsAsType(['marketing'])
            || self::isMarketingManager($user);
    }

    /**
     * ผู้บริหารที่อนุมัติได้แต่แก้เอกสารไม่ได้ ข้อห้ามนี้มาจากบทบาทถาวรเท่านั้น
     * คนที่รับมอบบทบาท CEO ชั่วคราวจึงยังแก้เอกสารตามบทบาทเดิมได้ และ CEO ที่รับมอบฝ่ายการตลาดก็แก้ได้
     */
    public static function isExecutiveOnly(?User $user): bool
    {
        if (!$user || in_array(strtolower(trim((string) $user->type)), ['super admin', 'owner'], true) || $user->hasAnyRole(['super admin', 'owner'])) {
            return false;
        }
        if (str_contains(strtolower((string) $user->type), 'marketing') || $user->hasEffectiveRole(['marketing', 'marketing manager', 'หัวหน้าฝ่ายการตลาด'])) {
            return false;
        }

        return str_contains(strtolower((string) $user->type), 'ceo')
            || app(RoleDelegationService::class)->permanently(fn () => self::isExecutive($user));
    }

    /**
     * ผู้รับมอบบทบาทห้ามตัดสินเอกสารที่ตัวเองจัดทำหรือตรวจไว้ในบทบาทเดิม
     *
     * @param callable(): bool $check บทบาทที่ต้องใช้ในขั้นนี้
     */
    public static function delegatedConflict(User $user, \Illuminate\Database\Eloquent\Model $document, callable $check): bool
    {
        return in_array((int) $user->id, [(int) $document->getAttribute('created_by'), (int) $document->getAttribute('mk_manager_reviewed_by')], true)
            && app(RoleDelegationService::class)->grantedBy($user, $check) !== null;
    }

    /** ทำงานฝ่ายการตลาดอย่างเดียว ไม่รวมเจ้าของ ผู้บริหาร และฝ่ายปฏิบัติการ */
    public static function isMarketingOnly(?User $user): bool
    {
        return self::isMarketingStaff($user) && !self::isExecutive($user) && !self::isOperationsStaff($user);
    }

    /**
     * ฝ่ายปฏิบัติการ รวมเจ้าของระบบ
     */
    public static function isOperationsStaff(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return in_array(strtolower(trim((string) ($user->type ?? ''))), ['operations', 'manager', 'owner', 'super admin'], true)
            || $user->actsAsType(['operations', 'manager', 'owner'])
            || $user->hasAnyRole(['Operations', 'Test - Operations (OP)', 'manager', 'owner', 'super admin']);
    }
}
