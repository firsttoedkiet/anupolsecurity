<?php

namespace App\Services;

use App\Models\ApprovalDelegate;
use App\Models\ApprovalDecision;
use App\Models\ApprovalMatrixRule;
use App\Models\Expense;
use App\Models\Leave;
use App\Models\ReserveMoney;
use App\Models\User;
use App\Models\WithdrawMoney;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * เอนจินอนุมัติกลาง (TOR SYS-04)
 *
 * ออกแบบเป็น read-through: สถานะจริงยังอยู่ในคอลัมน์ของโมดูลต้นทาง
 * (leaves.status, reserve_money.status, withdraw_money.status, expenses.approval_status)
 * เพื่อให้ endpoint เดิมทุกตัว (web + mobile) ทำงานต่อได้ไม่แตกแขนงสถานะ
 * เอนจินเพิ่มเฉพาะ: matrix สิทธิ์ตามวงเงิน, การมอบหมายชั่วคราว, กล่องรวมรออนุมัติ
 * และ log การตัดสินใจ (approval_decisions — เขียนอัตโนมัติผ่าน trait RecordsApprovalDecisions)
 */
class ApprovalService
{
    /** @var array<string, array<string, mixed>>|null */
    private static ?array $moduleCache = null;

    /** @var array{source?:string, on_behalf_of?:int|null, reason?:string|null, decided_by?:int|null}|null */
    private static ?array $inboxHint = null;

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function modules(): array
    {
        if (self::$moduleCache !== null) {
            return self::$moduleCache;
        }

        return self::$moduleCache = [
            'leave' => [
                'module' => 'leave',
                'label' => 'ใบลา',
                'model' => Leave::class,
                'status_column' => 'status',
                'pending_values' => ['Pending', 'manager_conform'],
                'approved_values' => ['Approved', 'Approve'],
                'rejected_values' => ['Reject', 'Rejected'],
                'allow_reject' => true,
                'amount_column' => null,
                'amount_accessor' => null,
                'creator_columns' => ['guard_id'],
                'reason_column' => 'reject_reason',
                'default_permissions' => ['leave approve', 'approve leave'],
                'route' => 'leave.show',
                'view_id' => 'encrypt',
            ],
            'reserve-money' => [
                'module' => 'reserve-money',
                'label' => 'ใบเงินสำรองจ่าย',
                'model' => ReserveMoney::class,
                'status_column' => 'status',
                'pending_values' => [ReserveMoney::STATUS_PENDING],
                'approved_values' => [ReserveMoney::STATUS_APPROVED],
                'rejected_values' => [ReserveMoney::STATUS_REJECTED],
                'allow_reject' => true,
                'amount_column' => null,
                'amount_accessor' => 'total_amount',
                'creator_columns' => ['created_by', 'requester_user_id'],
                'reason_column' => 'reject_reason',
                'default_permissions' => ['approve reserve money', 'manage reserve money'],
                'route' => 'reserve-money.show',
                'view_id' => 'encrypt',
            ],
            'withdraw-money' => [
                'module' => 'withdraw-money',
                'label' => 'ใบเบิกเงิน',
                'model' => WithdrawMoney::class,
                'status_column' => 'status',
                'pending_values' => ['Pending'],
                'approved_values' => ['Approved'],
                'rejected_values' => ['Rejected'],
                'allow_reject' => true,
                'amount_column' => 'amount',
                'amount_accessor' => null,
                'creator_columns' => ['guard_id'],
                'reason_column' => 'reject_reason',
                'default_permissions' => ['approve withdraw money', 'manage withdraw money'],
                'route' => 'withdraw-money.show',
                'view_id' => 'encrypt',
            ],
            'expense' => [
                'module' => 'expense',
                'label' => 'ค่าใช้จ่าย (คีย์มือ)',
                'model' => Expense::class,
                'status_column' => 'approval_status',
                'pending_values' => ['pending'],
                'approved_values' => ['approved'],
                'rejected_values' => ['rejected'],
                'allow_reject' => true,
                'amount_column' => 'amount',
                'amount_accessor' => null,
                'creator_columns' => ['created_by'],
                'reason_column' => 'reject_reason',
                'default_permissions' => ['approve expense', 'manage expense'],
                'route' => 'expense.show',
                'view_id' => 'encrypt',
            ],
        ];
    }

    public static function moduleFor(string $module): ?array
    {
        return static::modules()[$module] ?? null;
    }

    public static function configForModel(Model $model): ?array
    {
        foreach (static::modules() as $config) {
            if ($model instanceof $config['model']) {
                return $config;
            }
        }

        return null;
    }

    public static function setInboxHint(?array $hint): void
    {
        self::$inboxHint = $hint;
    }

    /**
     * บันทึกการตัดสินใจลง approval_decisions
     */
    public static function recordDecision(Model $model, string $action, array $config): void
    {
        $hint = self::$inboxHint;
        $amount = static::amountOf($config, $model);
        $reason = $hint['reason'] ?? ($action === 'rejected' ? $model->getAttribute($config['reason_column']) : null);

        $parent = $model->getAttribute('parent_id');

        ApprovalDecision::create([
            'parent_id' => $parent !== null ? (int) $parent : (int) parentId(),
            'module' => $config['module'],
            'record_id' => (int) $model->getKey(),
            'action' => $action,
            'amount' => $amount,
            'decided_by' => $hint['decided_by'] ?? ($hint['user'] ?? null) ?? Auth::id(),
            'on_behalf_of' => $hint['on_behalf_of'] ?? null,
            'reason' => $reason,
            'source' => $hint['source'] ?? 'module',
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    public static function amountOf(array $config, Model $record): ?float
    {
        if ($config['amount_accessor'] !== null) {
            $value = $record->getAttribute($config['amount_accessor']);

            return $value === null ? null : (float) $value;
        }

        if ($config['amount_column'] !== null) {
            $value = $record->getAttribute($config['amount_column']);

            return $value === null ? null : (float) $value;
        }

        return null;
    }

    /**
     * Permission ที่ต้องมีตาม approval matrix (NULL = ไม่มี rule ให้ใช้ default ของโมดูล)
     *
     * @return list<string>|null
     */
    public static function requiredPermissions(string $module, ?float $amount, int $parentId): ?array
    {
        $rules = ApprovalMatrixRule::query()
            ->where('module', $module)
            ->where(function ($q) use ($parentId): void {
                $q->where('parent_id', $parentId)->orWhereNull('parent_id');
            })
            ->get();

        if ($rules->isEmpty()) {
            return null;
        }

        $matching = $rules->filter(function (ApprovalMatrixRule $rule) use ($amount): bool {
            return $rule->coversAmount($amount);
        });

        if ($matching->isEmpty()) {
            return null;
        }

        return array_values(array_unique($matching->pluck('permission')->all()));
    }

    /**
     * ตรวจสิทธิ์ตัดสินใจตาม matrix/default (ไม่ดู delegation)
     */
    public static function hasBaseAuthority(User $user, array $config, ?float $amount, int $parentId): bool
    {
        if (in_array($user->type, ['super admin', 'owner'], true)) {
            return true;
        }

        $permissions = static::requiredPermissions($config['module'], $amount, $parentId)
            ?? $config['default_permissions'];

        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{can: bool, on_behalf_of: int|null}
     */
    public static function eligibility(User $user, array $config, Model $record, int $parentId): array
    {
        return static::eligibilityForAmount($user, $config, static::amountOf($config, $record), $parentId);
    }

    /**
     * @return array{can: bool, on_behalf_of: int|null}
     */
    private static function eligibilityForAmount(User $user, array $config, ?float $amount, int $parentId): array
    {
        if (static::hasBaseAuthority($user, $config, $amount, $parentId)) {
            return ['can' => true, 'on_behalf_of' => null];
        }

        // delegation: ผู้รับมอบต้องได้รับสิทธิ์จากผู้ซึ่งมีสิทธิ์จริงในโมดูล/วงเงินนี้
        $delegates = ApprovalDelegate::activeFor((int) $user->id, $parentId, $config['module']);
        foreach ($delegates as $delegate) {
            $fromUser = User::find($delegate->from_user_id);
            if ($fromUser !== null && static::hasBaseAuthority($fromUser, $config, $amount, $parentId)) {
                return ['can' => true, 'on_behalf_of' => (int) $delegate->from_user_id];
            }
        }

        return ['can' => false, 'on_behalf_of' => null];
    }

    /**
     * รายการรออนุมัติทั้งหมดที่ user นี้มีสิทธิ์ตัดสินใจ (read-through จากตารางโมดูล)
     *
     * @return list<array<string, mixed>>
     */
    public static function pendingItems(User $user, int $parentId): array
    {
        $items = [];

        foreach (static::modules() as $module => $config) {
            $modelClass = $config['model'];
            $instance = new $modelClass();

            $query = $modelClass::query()
                ->whereIn($config['status_column'], $config['pending_values'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(100);

            if (Schema::hasColumn($instance->getTable(), 'parent_id')) {
                $query->where('parent_id', $parentId);
            }

            // cross-check ตัวเอง: ผู้สร้าง/ผู้ขอห้ามอนุมัติรายการของตนเอง
            $creatorCols = array_filter($config['creator_columns'], function (string $col) use ($instance): bool {
                return Schema::hasColumn($instance->getTable(), $col);
            });

            foreach ($query->get() as $record) {
                $isMine = false;
                foreach ($creatorCols as $col) {
                    if ((int) ($record->getAttribute($col) ?? 0) === (int) $user->id) {
                        $isMine = true;
                        break;
                    }
                }
                if ($isMine) {
                    continue;
                }

                $eligibility = static::eligibility($user, $config, $record, $parentId);
                if (! $eligibility['can']) {
                    continue;
                }

                $items[] = [
                    'module' => $module,
                    'module_label' => $config['label'],
                    'record_id' => (int) $record->getKey(),
                    'title' => static::displayLabel($record, $config),
                    'requester' => static::requesterName($record, $config),
                    'amount' => static::amountOf($config, $record),
                    'created_at' => $record->getAttribute('created_at'),
                    'allow_reject' => $config['allow_reject'],
                    'view_url' => static::viewUrl($config, $record),
                    'on_behalf_of' => $eligibility['on_behalf_of'],
                ];
            }
        }

        usort($items, function (array $a, array $b): int {
            return ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0);
        });

        return $items;
    }

    /** เปิดดูเอกสารต้นทางได้เมื่อเป็นผู้ขอเอง หรือมีสิทธิ์อนุมัติ (รวมที่ได้รับมอบหมาย) */
    public static function canViewRecord(User $user, Model $record, int $parentId): bool
    {
        $config = static::configForModel($record);
        if ($config === null) {
            return false;
        }
        foreach ($config['creator_columns'] as $column) {
            if ((int) $record->getAttribute($column) === (int) $user->id) {
                return true;
            }
        }

        return static::eligibility($user, $config, $record, $parentId)['can'];
    }

    /**
     * การตัดสินใจล่าสุดที่ user นี้ดูได้: ที่ตนเองตัดสิน ที่มีผู้ตัดสินแทนตน และรายการที่ตนมีสิทธิ์อนุมัติ
     * สิทธิ์ขึ้นกับโมดูลและวงเงินจึงกรองใน SQL ไม่ได้ ดูย้อนหลังไม่เกิน 300 รายการเพื่อไม่ให้หน้าช้า
     *
     * @return Collection<int, ApprovalDecision>
     */
    public static function recentDecisions(User $user, int $parentId, int $limit = 15): Collection
    {
        $allowed = [];

        return ApprovalDecision::query()
            ->where('parent_id', $parentId)
            ->latest('id')
            ->limit(300)
            ->get()
            ->filter(function (ApprovalDecision $decision) use ($user, $parentId, &$allowed): bool {
                if (in_array((int) $user->id, [(int) $decision->decided_by, (int) $decision->on_behalf_of], true)) {
                    return true;
                }
                $config = static::moduleFor($decision->module);
                if ($config === null) {
                    return in_array($user->type, ['super admin', 'owner'], true);
                }
                $amount = $decision->amount === null ? null : (float) $decision->amount;

                return $allowed[$decision->module . '|' . ($amount ?? '-')]
                    ??= static::eligibilityForAmount($user, $config, $amount, $parentId)['can'];
            })
            ->take($limit)
            ->values()
            ->load('decider');
    }

    private static function displayLabel(Model $record, array $config): string
    {
        $candidates = [
            'document_number', 'document_no', 'requisition_no', 'reference_no', 'ref_no',
            'title', 'requester_name', 'applicant_name', 'type',
        ];

        foreach ($candidates as $field) {
            $value = $record->getAttribute($field);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        if ($record->getAttribute('start_date')) {
            return 'ลาระหว่าง '.$record->getAttribute('start_date').' - '.$record->getAttribute('end_date');
        }

        return $config['label'].' #'.$record->getKey();
    }

    private static function requesterName(Model $record, array $config): string
    {
        if ($record->getAttribute('requester_name')) {
            return (string) $record->getAttribute('requester_name');
        }

        foreach ($config['creator_columns'] as $col) {
            $id = $record->getAttribute($col);
            if (! empty($id)) {
                $name = User::whereKey((int) $id)->value('name');
                if ($name) {
                    return (string) $name;
                }
            }
        }

        return '—';
    }

    private static function viewUrl(array $config, Model $record): ?string
    {
        if ($config['route'] === null || ! Route::has($config['route'])) {
            return null;
        }

        try {
            $param = ($config['view_id'] ?? 'encrypt') === 'raw'
                ? (int) $record->getKey()
                : Crypt::encrypt((int) $record->getKey());

            return route($config['route'], $param);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * ตัดสินใจอนุมัติ/ปฏิเสธจากกล่องรวม — ใช้ตรรกะเดียวกับ endpoint ของโมดูลต้นทาง
     *
     * @return array{ok: bool, message: string}
     */
    public static function decide(User $user, string $module, string $idParam, string $action, ?string $reason): array
    {
        $config = static::moduleFor($module);
        if ($config === null) {
            return ['ok' => false, 'message' => 'ไม่พบโมดูลที่ร้องขอ'];
        }

        if ($action === 'reject' && ! $config['allow_reject']) {
            return ['ok' => false, 'message' => 'โมดูลนี้ไม่รองรับการปฏิเสธผ่านกล่องรออนุมัติ'];
        }
        if ($action === 'reject' && trim((string) $reason) === '') {
            return ['ok' => false, 'message' => 'กรุณาระบุเหตุผลการปฏิเสธ'];
        }

        try {
            $recordId = (int) Crypt::decrypt($idParam);
        } catch (\Throwable $e) {
            $recordId = is_numeric($idParam) ? (int) $idParam : 0;
        }
        if ($recordId <= 0) {
            return ['ok' => false, 'message' => 'รหัสอ้างอิงไม่ถูกต้อง'];
        }

        $modelClass = $config['model'];
        $instance = new $modelClass();
        $query = $modelClass::query();
        $parentId = (int) parentId();
        if (Schema::hasColumn($instance->getTable(), 'parent_id')) {
            $query->where('parent_id', $parentId);
        }

        $record = $query->find($recordId);
        if (! $record) {
            return ['ok' => false, 'message' => 'ไม่พบรายการ'];
        }

        $status = (string) ($record->getAttribute($config['status_column']) ?? '');
        if (! in_array($status, $config['pending_values'], true)) {
            return ['ok' => false, 'message' => 'รายการไม่อยู่ในสถานะรออนุมัติแล้ว'];
        }

        // Maker ≠ Approver
        foreach ($config['creator_columns'] as $col) {
            if (Schema::hasColumn($instance->getTable(), $col)
                && (int) ($record->getAttribute($col) ?? 0) === (int) $user->id) {
                return ['ok' => false, 'message' => 'อนุมัติหรือปฏิเสธรายการของตนเองไม่ได้'];
            }
        }

        $eligibility = static::eligibility($user, $config, $record, $parentId);
        if (! $eligibility['can']) {
            return ['ok' => false, 'message' => 'คุณไม่มีสิทธิ์อนุมัติรายการในวงเงิน/ประเภทนี้'];
        }

        $approved = $action === 'approve';

        self::setInboxHint([
            'source' => 'inbox',
            'decided_by' => (int) $user->id,
            'on_behalf_of' => $eligibility['on_behalf_of'],
            'reason' => $approved ? (trim((string) $reason) !== '' ? trim((string) $reason) : null) : trim((string) $reason),
        ]);

        try {
            static::applyTransition($module, $record, $approved, trim((string) $reason), (int) $user->id, $parentId);

            return [
                'ok' => true,
                'message' => $approved
                    ? 'อนุมัติรายการเรียบร้อย ('.$config['label'].' #'.$record->getKey().')'
                    : 'ปฏิเสธรายการเรียบร้อย ('.$config['label'].' #'.$record->getKey().')',
            ];
        } catch (InvalidArgumentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } finally {
            self::$inboxHint = null;
        }
    }

    private static function applyTransition(string $module, Model $record, bool $approved, string $reason, int $userId, int $parentId): void
    {
        switch ($module) {
            case 'reserve-money':
                $service = app(ReserveMoneyService::class);
                $approved ? $service->approve($record, $userId) : $service->reject($record, $userId, $reason);
                break;

            case 'withdraw-money':
                // เขียนเหตุผล/ผู้อนุมัติไว้ก่อน เพื่อให้ model event บันทึกพร้อมข้อมูลครบ
                if ($approved) {
                    $record->setAttribute('approved_by', $userId);
                    $record->setAttribute('approved_at', now());
                    $record->setAttribute('reject_reason', null);
                } else {
                    $record->setAttribute('reject_reason', $reason);
                }
                $record->save();

                app(WithdrawMoneyService::class)
                    ->updateStatus((int) $record->getKey(), $parentId, $approved ? 'Approved' : 'Rejected', $userId);
                break;

            case 'leave':
                $config = static::moduleFor('leave');
                $oldStatus = (string) $record->getAttribute($config['status_column']);

                $record->setAttribute('status', $approved ? 'Approved' : 'Reject');
                if ($approved) {
                    $record->setAttribute('approved_by', $userId);
                    $record->setAttribute('reject_reason', null);
                } else {
                    $record->setAttribute('reject_reason', $reason);
                }
                $record->save();

                static::notifyLeaveApplicant($record, $approved, $oldStatus);
                break;

            case 'expense':
                $record->setAttribute('approval_status', $approved ? 'approved' : 'rejected');
                if ($approved) {
                    $record->setAttribute('approved_by', $userId);
                    $record->setAttribute('approved_at', now());
                    $record->setAttribute('reject_reason', null);
                } else {
                    $record->setAttribute('reject_reason', $reason);
                }
                $record->save();
                break;

            default:
                throw new InvalidArgumentException('ยังไม่รองรับโมดูลนี้ในกล่องรออนุมัติ');
        }
    }

    /**
     * ส่ง LINE แจ้งผลสถานะใบลาให้ผู้สมัคร — pattern เดียวกับ LeaveController
     */
    private static function notifyLeaveApplicant(Model $leave, bool $approved, string $oldStatus): void
    {
        try {
            $guardId = (int) ($leave->getAttribute('guard_id') ?? 0);
            if ($guardId <= 0) {
                return;
            }
            $guard = User::find($guardId);
            if (! $guard || empty($guard->line_user_id)) {
                return;
            }

            $message = $approved
                ? 'ใบลาของคุณได้รับอนุมัติแล้ว'
                : 'ใบลาของคุณไม่ได้รับอนุมัติ'.($leave->getAttribute('reject_reason') ? ' — เหตุผล: '.$leave->getAttribute('reject_reason') : '');

            app(LineMessagingService::class)->pushForSecurityGuard($guard->line_user_id, $message, 'approval-inbox');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Approval inbox LINE leave notify failed: '.$e->getMessage());
        }
    }
}
