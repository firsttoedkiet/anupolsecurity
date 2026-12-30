<?php

namespace App\Services;

use App\Models\LineBudget;
use App\Models\LineMessageLog;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * LINE budget (TOR SYS-15): นับ usage รายเดือน, เตือน 80/100%, stop gate
 *
 * ลำดับเพดาน: line_budgets ของ tenant -> config('line.budget.monthly_limit') -> ไม่จำกัด
 * ทุกการ call API (รวมที่ถูกบล็อก) ถูกเขียนลง line_message_logs
 */
class LineBudgetService
{
    /** @param int|null $explicitParentId ระบุบริษัทเอง สำหรับงานตามเวลาที่ไม่มีผู้ใช้ล็อกอิน */
    public function resolveParentId(?int $explicitParentId = null): int
    {
        if ($explicitParentId !== null) {
            return $explicitParentId;
        }
        if (! Auth::check()) {
            return 0;
        }

        try {
            return (int) parentId();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function limitFor(int $parentId): ?int
    {
        if (! Schema::hasTable('line_budgets')) {
            return null;
        }

        $budget = LineBudget::query()->where('parent_id', $parentId)->first();
        if ($budget) {
            return $budget->is_active ? $budget->monthly_limit : null;
        }

        return config('line.budget.monthly_limit');
    }

    public function warnPercent(int $parentId): int
    {
        $budget = Schema::hasTable('line_budgets')
            ? LineBudget::query()->where('parent_id', $parentId)->first()
            : null;

        $percent = $budget ? $budget->warn_percent : (int) config('line.budget.warn_percent', 80);

        return max(1, min(99, $percent ?: 80));
    }

    public function usageThisMonth(int $parentId): int
    {
        if (! Schema::hasTable('line_message_logs')) {
            return 0;
        }

        return (int) LineMessageLog::query()
            ->where('parent_id', $parentId)
            ->where('blocked', false)
            ->where('status', '!=', LineMessageLog::STATUS_FAILED)
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('recipients');
    }

    /**
     * stop gate: ยังส่งได้อีก $count recipients เดือนนี้หรือไม่
     */
    public function allowSend(int $parentId, int $count): bool
    {
        $limit = $this->limitFor($parentId);
        if ($limit === null) {
            return true;
        }

        return ($this->usageThisMonth($parentId) + $count) <= $limit;
    }

    /**
     * บันทึกผล + ตรวจเส้นเตือน 80%/100% (dedupe ประเภทละ 1 ครั้งต่อเดือน)
     *
     * @param array{category?: ?string, related_type?: ?string, related_id?: ?int, dedupe_key?: ?string, status?: string, error_message?: ?string} $context
     */
    public function record(int $parentId, string $channel, ?string $source, int $recipients, bool $blocked, array $context = []): void
    {
        if (! Schema::hasTable('line_message_logs')) {
            return;
        }

        try {
            $status = $context['status'] ?? ($blocked ? LineMessageLog::STATUS_BLOCKED_BUDGET : LineMessageLog::STATUS_SENT);
            LineMessageLog::create([
                'parent_id' => $parentId ?: null,
                'channel' => $channel,
                'source' => $source,
                'recipients' => $recipients,
                'blocked' => $blocked,
                'status' => $status,
            ] + $context);

            if ($status === LineMessageLog::STATUS_SENT) {
                $this->checkThresholds($parentId);
            }
        } catch (\Throwable $e) {
            Log::warning('Line budget log failed: '.$e->getMessage());
        }
    }

    private function checkThresholds(int $parentId): void
    {
        $limit = $this->limitFor($parentId);
        if ($limit === null || $limit <= 0) {
            return;
        }

        $used = $this->usageThisMonth($parentId);
        $percent = (int) floor($used / $limit * 100);

        if ($percent >= 100) {
            $this->notifyOwnersOncePerMonth($parentId, 'line_budget_exhausted', 'critical',
                'LINE quota เต็ม 100% แล้ว — ระบบหยุดส่งข้อความอัตโนมัติ',
                'ใช้ไป '.$used.' จากโควตา '.$limit.' ข้อความเดือนนี้ ยกเลิก stop gate ที่ Line Budget หรือเพิ่มโควตา');
        } elseif ($percent >= $this->warnPercent($parentId)) {
            $this->notifyOwnersOncePerMonth($parentId, 'line_budget_warn', 'warn',
                'LINE quota ใช้ไป '.$percent.'% แล้ว',
                'ใช้ไป '.$used.' จากโควตา '.$limit.' ข้อความเดือนนี้ (เตือนที่ '.$this->warnPercent($parentId).'%)');
        }
    }

    private function notifyOwnersOncePerMonth(int $parentId, string $type, string $severity, string $title, string $body): void
    {
        if (! Schema::hasTable('user_notifications')) {
            return;
        }

        $alreadySent = UserNotification::query()
            ->where('type', $type)
            ->where('related_type', 'line_budget')
            ->where('related_id', $parentId ?: null)
            ->where('created_at', '>=', now()->startOfMonth())
            ->exists();

        if ($alreadySent) {
            return;
        }

        foreach ($this->budgetOwners($parentId) as $target) {
            app(UserNotificationService::class)->sendToUser(
                $parentId ?: (int) $target->id, (int) $target->id, $type, $title, $body,
                route('line-budget.index', $parentId ? [] : ['global' => 1]),
                'line_budget', $parentId ?: null, $severity
            );
        }
    }

    /**
     * รหัสบริษัทคือ id ของบัญชีเจ้าของเอง (parent_id ของเจ้าของชี้ไปที่ผู้ดูแลแพลตฟอร์ม)
     * รวมเจ้าของร่วมที่ผูกผ่าน tenant_root_user_id ส่วนโควตากลาง (0) เป็นของผู้ดูแลแพลตฟอร์ม
     *
     * @return Collection<int, User>
     */
    private function budgetOwners(int $parentId): Collection
    {
        $query = User::query()->where('is_active', 1);
        if ($parentId === 0) {
            return $query->where('type', 'super admin')->get(['id']);
        }

        return $query->whereIn('type', ['owner', 'super admin'])
            ->where(fn ($q) => $q->where('id', $parentId)->orWhere('tenant_root_user_id', $parentId))
            ->get(['id']);
    }

    /**
     * สถิติรายเดือนสำหรับหน้า budget (เดือนล่าสุดก่อน)
     *
     * @return list<array{month:string, used:int, blocked:int}>
     */
    public function monthlyStats(int $parentId, int $months = 3): array
    {
        $stats = [];
        $limit = $this->limitFor($parentId);

        for ($i = 0; $i < $months; $i++) {
            $start = now()->startOfMonth()->subMonths($i);
            $end = (clone $start)->endOfMonth();

            $sent = (int) (Schema::hasTable('line_message_logs')
                ? LineMessageLog::query()
                    ->where('parent_id', $parentId)
                    ->where('blocked', false)
                    ->where('status', '!=', LineMessageLog::STATUS_FAILED)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('recipients')
                : 0);

            $blocked = (int) (Schema::hasTable('line_message_logs')
                ? LineMessageLog::query()
                    ->where('parent_id', $parentId)
                    ->where('blocked', true)
                    ->whereBetween('created_at', [$start, $end])
                    ->count()
                : 0);

            $stats[] = [
                'month' => $start->format('m/Y'),
                'used' => $sent,
                'blocked' => $blocked,
            ];
        }

        return $stats;
    }
}
