<?php

namespace App\Services\Marketing;

use App\Models\MarketingWorkflowLog;
use App\Models\User;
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

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super admin', 'owner', 'CEO', 'Test - CEO'])) {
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

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super admin', 'owner', 'Marketing Manager', 'Test - Marketing Manager'])) {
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
            || self::isMarketingManager($user);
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
            || $user->hasAnyRole(['Operations', 'Test - Operations (OP)', 'manager', 'owner', 'super admin']);
    }
}
