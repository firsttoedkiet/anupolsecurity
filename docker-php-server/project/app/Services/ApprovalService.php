<?php

namespace App\Services;

use App\Http\Controllers\PurchaseOrderController;
use App\Models\ApprovalDelegate;
use App\Models\ApprovalDecision;
use App\Models\ApprovalMatrixRule;
use App\Models\Expense;
use App\Models\Leave;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Quotation;
use App\Models\ReserveMoney;
use App\Models\SecurityEmploymentContract;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\WithdrawMoney;
use App\Services\Marketing\ApproverSignatureService;
use App\Services\Marketing\MarketingWorkflowLogService;
use App\Services\Warehouse\ProcurementNotifier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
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

    private static bool $decisionRecordedInTransition = false;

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
            'purchase-request' => [
                'module' => 'purchase-request',
                'label' => 'ใบขอสั่งซื้อ (PR)',
                'model' => PurchaseRequest::class,
                'status_column' => 'status',
                'pending_values' => ['pending'],
                'approved_values' => ['submitted'],
                'rejected_values' => ['rejected'],
                'allow_reject' => true,
                'amount_column' => null,
                'amount_accessor' => 'grand_total',
                'creator_columns' => ['created_by', 'requester_id'],
                'reason_column' => 'reject_reason',
                'default_permissions' => ['approve purchase request'],
                'route' => 'purchase-request.show',
                'view_id' => 'encrypt',
                'with' => ['items'],
            ],
            'purchase-order' => [
                'module' => 'purchase-order',
                'label' => 'ใบสั่งซื้อ (PO)',
                'model' => PurchaseOrder::class,
                'status_column' => 'status',
                'pending_values' => ['pending', 'pending_executive_approval', 'emergency_pending_approval'],
                'approved_values' => ['submitted'],
                'rejected_values' => ['rejected'],
                'allow_reject' => true,
                'amount_column' => null,
                'amount_accessor' => 'net_amount',
                'creator_columns' => ['created_by'],
                'reason_column' => 'reject_reason',
                'default_permissions' => ['approve purchase order', 'executive approve purchase order', 'approve emergency purchase order'],
                'route' => 'purchase-order.show',
                'view_id' => 'encrypt',
                'with' => ['items'],
            ],
            'stock-requisition' => [
                'module' => 'stock-requisition',
                'label' => 'ใบเบิกอุปกรณ์',
                'model' => StockRequisition::class,
                'status_column' => 'status',
                'pending_values' => ['pending', 'submitted', 'pending_executive_approval'],
                'approved_values' => ['approved'],
                'rejected_values' => ['rejected'],
                'allow_reject' => true,
                'amount_column' => 'total_cost_amount',
                'amount_accessor' => null,
                'creator_columns' => ['created_by', 'requester_id'],
                'reason_column' => 'rejection_reason',
                'default_permissions' => ['disburse stock requisition', 'manage stock', 'approve stock requisition', 'executive approve stock requisition'],
                'route' => 'stock-requisition.show',
                'view_id' => 'encrypt',
            ],
            'quotation' => [
                'module' => 'quotation',
                'label' => 'ใบเสนอราคา',
                'model' => Quotation::class,
                'status_column' => 'approval_status',
                'pending_values' => ['pending_mk_manager', 'pending_executive'],
                'approved_values' => ['approved'],
                'rejected_values' => ['mk_manager_rejected', 'executive_rejected'],
                'allow_reject' => true,
                'amount_column' => null,
                'amount_accessor' => 'grand_total',
                'creator_columns' => ['created_by'],
                'reason_column' => 'executive_note',
                'default_permissions' => ['approve quotation', 'manage quotation'],
                'route' => 'marketing.v24.quotation.show',
                'view_id' => 'raw',
                'with' => ['items'],
            ],
            'employment-contract' => [
                'module' => 'employment-contract',
                'label' => 'สัญญาว่าจ้าง',
                'model' => SecurityEmploymentContract::class,
                'status_column' => 'executive_approval_status',
                'pending_values' => ['pending_mk_manager', 'pending_executive'],
                'approved_values' => ['approved'],
                'rejected_values' => ['mk_manager_rejected', 'executive_rejected'],
                'allow_reject' => true,
                'amount_column' => 'total_amount',
                'amount_accessor' => null,
                'creator_columns' => ['created_by'],
                'reason_column' => 'executive_note',
                'default_permissions' => ['approve security employment contract', 'manage security employment contract'],
                'route' => 'marketing.v24.contract.show',
                'view_id' => 'raw',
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

        self::$decisionRecordedInTransition = true;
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
     * ตรวจสิทธิ์ตามขั้นตอนเฉพาะของโมดูลที่มีการอนุมัติหลายขั้น (PO, ใบเบิกอุปกรณ์, ใบเสนอราคา, สัญญาว่าจ้าง)
     */
    private static function hasStageAuthority(User $user, array $config, Model $record, ?float $amount, int $parentId): bool
    {
        $module = $config['module'];
        $isOwner = in_array($user->type, ['super admin', 'owner'], true);

        if ($module === 'purchase-order' && $record instanceof PurchaseOrder) {
            if ($record->status === 'pending_executive_approval') {
                if ($record->head_approved_by !== null && (int) $record->head_approved_by === (int) $user->id) {
                    return false;
                }

                return $isOwner || $user->can('executive approve purchase order');
            }
            if ($record->status === 'emergency_pending_approval') {
                return $isOwner || $user->can('approve emergency purchase order');
            }
            if ($record->status === 'pending') {
                return $isOwner || $user->can('approve purchase order');
            }

            return false;
        }

        if ($module === 'stock-requisition' && $record instanceof StockRequisition) {
            $stage = $record->approvalStage();
            if ($stage === null) {
                return false;
            }
            if (in_array((int) $user->id, [(int) $record->warehouse_checked_by, (int) $record->head_approved_by], true)) {
                return false;
            }
            if ($isOwner) {
                return true;
            }

            return app(StockRequisitionAccess::class)->canDecide($user, $record);
        }

        if ($module === 'quotation' && $record instanceof Quotation) {
            if ($record->approval_status === 'pending_mk_manager') {
                return MarketingWorkflowLogService::isMarketingManager($user);
            }
            if ($record->approval_status === 'pending_executive') {
                return MarketingWorkflowLogService::isExecutive($user);
            }

            return false;
        }

        if ($module === 'employment-contract' && $record instanceof SecurityEmploymentContract) {
            if ($record->executive_approval_status === 'pending_mk_manager') {
                return MarketingWorkflowLogService::isMarketingManager($user);
            }
            if ($record->executive_approval_status === 'pending_executive') {
                return MarketingWorkflowLogService::isExecutive($user);
            }

            return false;
        }

        return static::hasBaseAuthority($user, $config, $amount, $parentId);
    }

    /**
     * @return array{can: bool, on_behalf_of: int|null}
     */
    public static function eligibility(User $user, array $config, Model $record, int $parentId): array
    {
        return static::resolveEligibility($user, $config, $record, static::amountOf($config, $record), $parentId);
    }

    /**
     * มีเอกสาร: ตรวจตามขั้นที่เอกสารรออยู่ ไม่มีเอกสาร (ประวัติการตัดสินใจ): ตรวจสิทธิ์ของโมดูลและวงเงิน
     *
     * @return array{can: bool, on_behalf_of: int|null}
     */
    private static function resolveEligibility(User $user, array $config, ?Model $record, ?float $amount, int $parentId): array
    {
        $hasAuthority = static fn (User $candidate): bool => $record !== null
            ? static::hasStageAuthority($candidate, $config, $record, $amount, $parentId)
            : static::hasBaseAuthority($candidate, $config, $amount, $parentId);

        if ($hasAuthority($user)) {
            return ['can' => true, 'on_behalf_of' => null];
        }

        // delegation: ผู้รับมอบต้องได้รับสิทธิ์จากผู้ซึ่งมีสิทธิ์จริงในโมดูล/วงเงินนี้
        $delegates = ApprovalDelegate::activeFor((int) $user->id, $parentId, $config['module']);
        foreach ($delegates as $delegate) {
            $fromUser = User::find($delegate->from_user_id);
            if ($fromUser !== null && $hasAuthority($fromUser)) {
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

            if (! empty($config['with'])) {
                $query->with($config['with']);
            }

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
                    'stage_label' => static::stageLabel($module, $record),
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

    private static function stageLabel(string $module, Model $record): ?string
    {
        if ($module === 'purchase-request') {
            return 'รอหัวหน้าคลังอนุมัติ';
        }
        if ($module === 'purchase-order' && $record instanceof PurchaseOrder) {
            return match ($record->status) {
                'pending' => 'รอหัวหน้าคลังอนุมัติ',
                'pending_executive_approval' => 'รอผู้บริหารอนุมัติ',
                'emergency_pending_approval' => 'รออนุมัติฉุกเฉินย้อนหลัง',
                default => null,
            };
        }
        if ($module === 'stock-requisition' && $record instanceof StockRequisition) {
            return match ($record->approvalStage()) {
                'staff' => 'รอเจ้าหน้าที่คลังตรวจ',
                'head' => 'รอหัวหน้าคลังอนุมัติ',
                'executive' => 'รอผู้บริหารอนุมัติ',
                default => null,
            };
        }
        if ($module === 'quotation' && $record instanceof Quotation) {
            return match ($record->approval_status) {
                'pending_mk_manager' => 'รอหัวหน้าฝ่ายการตลาดตรวจสอบ',
                'pending_executive' => 'รอผู้บริหารอนุมัติ',
                default => null,
            };
        }
        if ($module === 'employment-contract' && $record instanceof SecurityEmploymentContract) {
            return match ($record->executive_approval_status) {
                'pending_mk_manager' => 'รอหัวหน้าฝ่ายการตลาดตรวจสอบ',
                'pending_executive' => 'รอผู้บริหารอนุมัติ',
                default => null,
            };
        }

        return null;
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
                    ??= static::resolveEligibility($user, $config, null, $amount, $parentId)['can'];
            })
            ->take($limit)
            ->values()
            ->load('decider');
    }

    private static function displayLabel(Model $record, array $config): string
    {
        $candidates = [
            'document_number', 'document_no', 'requisition_no', 'quotation_prefix_id', 'contract_no',
            'reference_no', 'ref_no', 'title', 'requester_name', 'applicant_name', 'type',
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
        if ($record->getAttribute('proposer')) {
            return (string) $record->getAttribute('proposer');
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

        self::$decisionRecordedInTransition = false;

        try {
            static::applyTransition($module, $record, $approved, trim((string) $reason), (int) $user->id, $parentId);

            if (! self::$decisionRecordedInTransition) {
                static::recordDecision($record->fresh() ?? $record, $approved ? 'approved' : 'rejected', $config);
            }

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
            self::$decisionRecordedInTransition = false;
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

            case 'purchase-request':
                static::applyPurchaseRequestTransition($record, $approved, $reason, $userId);
                break;

            case 'purchase-order':
                static::applyPurchaseOrderTransition($record, $approved, $reason, $userId);
                break;

            case 'stock-requisition':
                static::applyStockRequisitionTransition($record, $approved, $reason, $userId);
                break;

            case 'quotation':
                static::applyQuotationTransition($record, $approved, $reason, $userId, $parentId);
                break;

            case 'employment-contract':
                static::applyEmploymentContractTransition($record, $approved, $reason, $userId, $parentId);
                break;

            default:
                throw new InvalidArgumentException('ยังไม่รองรับโมดูลนี้ในกล่องรออนุมัติ');
        }
    }

    private static function applyPurchaseRequestTransition(Model $record, bool $approved, string $reason, int $userId): void
    {
        if (! $record instanceof PurchaseRequest) {
            throw new InvalidArgumentException('เอกสารไม่ใช่ใบขอสั่งซื้อ');
        }

        if ($approved) {
            $user = User::find($userId);
            $guard = app(WarehouseApprovalGuardService::class);
            $guard->assertCanSign($record, 'approver', $userId);

            if (empty($record->approver_signature)) {
                $sig = app(ApproverSignatureService::class)->copyToDocument($user, 'warehouse/signatures');
                if ($sig !== null) {
                    $record->approver_signature = $sig;
                }
            }
            $guard->recordSigner($record, 'approver', $userId);
            $record->status = 'submitted';
            $record->reject_reason = null;
            $record->save();
            app(ProcurementNotifier::class)->requestApproved($record);
        } else {
            $record->status = 'rejected';
            $record->reject_reason = $reason;
            $record->save();
            app(ProcurementNotifier::class)->requestRejected($record);
        }
    }

    private static function applyPurchaseOrderTransition(Model $record, bool $approved, string $reason, int $userId): void
    {
        if (! $record instanceof PurchaseOrder) {
            throw new InvalidArgumentException('เอกสารไม่ใช่ใบสั่งซื้อ');
        }

        if (! $approved) {
            $record->status = 'rejected';
            $record->reject_reason = $reason;
            $record->save();
            app(ProcurementNotifier::class)->orderRejected($record);

            return;
        }

        $user = User::find($userId);
        $signature = app(ApproverSignatureService::class)->copyToDocument($user, 'warehouse/signatures');

        if ($record->status === 'pending') {
            $record->head_approved_by = $userId;
            $record->head_approved_at = now();
            if ($signature !== null) {
                $record->head_approver_signature = $signature;
            }
            $record->status = 'pending_executive_approval';
            $record->save();
            app(ProcurementNotifier::class)->orderHeadApproved($record);

            return;
        }

        if ($record->status === 'pending_executive_approval') {
            $record->executive_approved_by = $userId;
            $record->executive_approved_at = now();
            if ($signature !== null) {
                $record->executive_approver_signature = $signature;
                $record->order_approver_signature = $signature;
            }
            $record->order_approver_signed_by = $userId;
            $record->status = 'submitted';
            $record->save();
            app(PurchaseOrderController::class)->finalizeApprovedPurchaseOrder($record);
            app(ProcurementNotifier::class)->orderApproved($record);

            return;
        }

        if ($record->status === 'emergency_pending_approval') {
            app(WarehouseApprovalGuardService::class)->assertCanSign($record, 'order_approver', $userId);
            if ($signature !== null) {
                $record->order_approver_signature = $signature;
            }
            $record->order_approver_signed_by = $userId;
            if (Schema::hasColumn($record->getTable(), 'emergency_approved_by')) {
                $record->setAttribute('emergency_approved_by', $userId);
            }
            if (Schema::hasColumn($record->getTable(), 'emergency_approved_at')) {
                $record->setAttribute('emergency_approved_at', now());
            }
            $record->status = 'submitted';
            $record->save();
            app(PurchaseOrderController::class)->finalizeApprovedPurchaseOrder($record);
            app(ProcurementNotifier::class)->orderApproved($record);

            return;
        }

        throw new InvalidArgumentException('สถานะใบสั่งซื้อไม่รองรับการอนุมัติ');
    }

    private static function applyStockRequisitionTransition(Model $record, bool $approved, string $reason, int $userId): void
    {
        if (! $record instanceof StockRequisition) {
            throw new InvalidArgumentException('เอกสารไม่ใช่ใบเบิกอุปกรณ์');
        }

        $service = app(\App\Services\StockRequisitionE2eService::class);
        if (! $approved) {
            $service->reject($record, $userId, $reason);

            return;
        }

        $stage = $record->approvalStage();
        $user = User::find($userId);
        $signature = app(ApproverSignatureService::class)->copyToDocument($user, 'warehouse/signatures');
        $note = $reason !== '' ? $reason : null;

        match ($stage) {
            'staff' => $service->staffApprove($record, $userId, $signature, $note),
            'head' => $service->headApprove($record, $userId, $signature, null, $note),
            'executive' => $service->executiveApprove($record, $userId, $signature, $note),
            default => throw new InvalidArgumentException('ใบเบิกอุปกรณ์ไม่ได้อยู่ในสถานะรออนุมัติ'),
        };
    }

    private static function applyQuotationTransition(Model $record, bool $approved, string $reason, int $userId, int $parentId): void
    {
        if (! $record instanceof Quotation) {
            throw new InvalidArgumentException('เอกสารไม่ใช่ใบเสนอราคา');
        }

        $user = User::find($userId);
        $signatures = app(ApproverSignatureService::class);
        $workflowLog = app(MarketingWorkflowLogService::class);
        $fromStatus = (string) $record->approval_status;

        if ($fromStatus === 'pending_mk_manager') {
            $record->mk_manager_note = $reason !== '' ? $reason : null;
            $record->mk_manager_reviewed_by = $userId;
            $record->mk_manager_reviewed_at = Carbon::now();

            if ($approved) {
                $record->approval_status = 'pending_executive';
                $record->save();
                if ($user) {
                    $signatures->stamp($record, 'proposer', $user);
                }
                $workflowLog->record(
                    $parentId,
                    'quotation',
                    (int) $record->id,
                    'mk_manager_approve',
                    $fromStatus,
                    'pending_executive',
                    $reason !== '' ? $reason : __('หัวหน้าฝ่ายการตลาดตรวจสอบแล้ว ถูกต้อง — ส่งต่อผู้บริหารอนุมัติ')
                );
                $workflowLog->notifyRoles(
                    $parentId,
                    ['CEO', 'owner'],
                    'quotation_pending_executive',
                    __('ใบเสนอราคารอผู้บริหารอนุมัติ').': '.$record->quotation_prefix_id,
                    ($record->customer_name ?: '-').' | '.__('ยอดรวม :amount บาท', ['amount' => number_format((float) $record->grand_total, 2)]),
                    route('marketing.v24.quotation.show', $record->id),
                    'quotations',
                    (int) $record->id
                );

                return;
            }

            $signatures->clearApprovals($record);
            $record->approval_status = 'mk_manager_rejected';
            $record->revision_no = ((int) ($record->revision_no ?: 1)) + 1;
            $record->save();
            $workflowLog->record($parentId, 'quotation', (int) $record->id, 'mk_manager_reject', $fromStatus, 'mk_manager_rejected', $reason);
            $workflowLog->notifyRoles(
                $parentId,
                ['Marketing'],
                'quotation_mk_manager_rejected',
                __('หัวหน้าฝ่ายการตลาดส่งกลับใบเสนอราคาให้แก้ไข').': '.$record->quotation_prefix_id,
                $reason,
                route('marketing.v24.quotation.show', $record->id),
                'quotations',
                (int) $record->id
            );

            return;
        }

        if ($fromStatus === 'pending_executive') {
            $record->executive_note = $reason !== '' ? $reason : null;
            $record->executive_reviewed_by = $userId;
            $record->executive_reviewed_at = Carbon::now();

            if ($approved) {
                $record->approval_status = 'approved';
                $record->save();
                if ($user) {
                    $signatures->stamp($record, 'managing_director', $user);
                }
                $workflowLog->record(
                    $parentId,
                    'quotation',
                    (int) $record->id,
                    'executive_approve',
                    $fromStatus,
                    'approved',
                    $reason !== '' ? $reason : __('ผู้บริหารอนุมัติใบเสนอราคา')
                );
                $workflowLog->notifyRoles(
                    $parentId,
                    ['Marketing'],
                    'quotation_executive_approved',
                    __('ผู้บริหารอนุมัติใบเสนอราคาแล้ว').': '.$record->quotation_prefix_id,
                    trim(($record->customer_name ?: '-').($reason !== '' ? ' | '.__('หมายเหตุ: :note', ['note' => $reason]) : '')),
                    route('marketing.v24.quotation.show', $record->id),
                    'quotations',
                    (int) $record->id
                );

                return;
            }

            $signatures->clearApprovals($record);
            $record->approval_status = 'executive_rejected';
            $record->revision_no = ((int) ($record->revision_no ?: 1)) + 1;
            $record->save();
            $workflowLog->record($parentId, 'quotation', (int) $record->id, 'executive_reject', $fromStatus, 'executive_rejected', $reason);
            $workflowLog->notifyRoles(
                $parentId,
                ['Marketing'],
                'quotation_executive_rejected',
                __('ผู้บริหารส่งกลับใบเสนอราคาให้แก้ไข').': '.$record->quotation_prefix_id,
                $reason,
                route('marketing.v24.quotation.show', $record->id),
                'quotations',
                (int) $record->id
            );

            return;
        }

        throw new InvalidArgumentException('ใบเสนอราคาไม่ได้อยู่ในสถานะรออนุมัติ');
    }

    private static function applyEmploymentContractTransition(Model $record, bool $approved, string $reason, int $userId, int $parentId): void
    {
        if (! $record instanceof SecurityEmploymentContract) {
            throw new InvalidArgumentException('เอกสารไม่ใช่สัญญาว่าจ้าง');
        }

        $user = User::find($userId);
        $signatures = app(ApproverSignatureService::class);
        $workflowLog = app(MarketingWorkflowLogService::class);
        $fromStatus = (string) $record->executive_approval_status;

        $refreshPdf = function () use ($record): void {
            try {
                app(SecurityEmploymentContractAutoSignedPdfService::class)->generateAndAttachSignedPdf($record->fresh());
            } catch (\Throwable $e) {
                Log::error('Contract PDF refresh failed from approval inbox', ['contract_id' => $record->id, 'message' => $e->getMessage()]);
            }
        };

        if ($fromStatus === 'pending_mk_manager') {
            $record->mk_manager_note = $reason !== '' ? $reason : null;
            $record->mk_manager_reviewed_by = $userId;
            $record->mk_manager_reviewed_at = Carbon::now();

            if ($approved) {
                $record->executive_approval_status = 'pending_executive';
                $record->save();
                if ($user) {
                    $signatures->stamp($record, 'contractor_witness', $user);
                }
                $refreshPdf();
                $workflowLog->record(
                    $parentId,
                    'contract',
                    (int) $record->id,
                    'mk_manager_approve',
                    $fromStatus,
                    'pending_executive',
                    $reason !== '' ? $reason : __('หัวหน้าฝ่ายการตลาดตรวจสอบสัญญาแล้ว ถูกต้อง — ส่งต่อผู้บริหารอนุมัติ')
                );
                $workflowLog->notifyRoles(
                    $parentId,
                    ['CEO', 'owner'],
                    'contract_pending_executive',
                    __('สัญญาจ้างรอผู้บริหารอนุมัติ').': '.$record->contract_no,
                    ($record->employer_company_name ?: '-').' | '.__('ยอดรวม :amount บาท', ['amount' => number_format((float) $record->total_amount, 2)]),
                    route('marketing.v24.contract.show', $record->id),
                    'security_employment_contracts',
                    (int) $record->id
                );

                return;
            }

            $signatures->clearApprovals($record);
            $record->executive_approval_status = 'mk_manager_rejected';
            $record->revision_no = ((int) ($record->revision_no ?: 1)) + 1;
            $record->save();
            $refreshPdf();
            $workflowLog->record($parentId, 'contract', (int) $record->id, 'mk_manager_reject', $fromStatus, 'mk_manager_rejected', $reason);
            $workflowLog->notifyRoles(
                $parentId,
                ['Marketing'],
                'contract_mk_manager_rejected',
                __('หัวหน้าฝ่ายการตลาดส่งกลับสัญญาให้แก้ไข').': '.$record->contract_no,
                $reason,
                route('marketing.v24.contract.show', $record->id),
                'security_employment_contracts',
                (int) $record->id
            );

            return;
        }

        if ($fromStatus === 'pending_executive') {
            $record->executive_note = $reason !== '' ? $reason : null;
            $record->executive_reviewed_by = $userId;
            $record->executive_reviewed_at = Carbon::now();

            if ($approved) {
                $record->executive_approval_status = 'approved';
                if ($record->customer_sign_status === 'revision_requested') {
                    $record->customer_sign_status = 'pending';
                }
                $record->save();
                if ($user) {
                    $signatures->stamp($record, 'contractor', $user);
                }
                $refreshPdf();
                $workflowLog->record(
                    $parentId,
                    'contract',
                    (int) $record->id,
                    'executive_approve',
                    $fromStatus,
                    'approved',
                    $reason !== '' ? $reason : __('ผู้บริหารอนุมัติสัญญาเรียบร้อยแล้ว')
                );
                $workflowLog->notifyRoles(
                    $parentId,
                    ['Marketing'],
                    'contract_executive_approved',
                    __('ผู้บริหารอนุมัติสัญญาแล้ว').': '.$record->contract_no,
                    trim(($record->employer_company_name ?: '-').($reason !== '' ? ' | '.__('หมายเหตุ: :note', ['note' => $reason]) : '')),
                    route('marketing.v24.contract.show', $record->id),
                    'security_employment_contracts',
                    (int) $record->id
                );

                return;
            }

            $signatures->clearApprovals($record);
            $record->executive_approval_status = 'executive_rejected';
            $record->revision_no = ((int) ($record->revision_no ?: 1)) + 1;
            $record->save();
            $refreshPdf();
            $workflowLog->record($parentId, 'contract', (int) $record->id, 'executive_reject', $fromStatus, 'executive_rejected', $reason);
            $workflowLog->notifyRoles(
                $parentId,
                ['Marketing'],
                'contract_executive_rejected',
                __('ผู้บริหารส่งกลับสัญญาให้แก้ไข').': '.$record->contract_no,
                $reason,
                route('marketing.v24.contract.show', $record->id),
                'security_employment_contracts',
                (int) $record->id
            );

            return;
        }

        throw new InvalidArgumentException('สัญญาว่าจ้างไม่ได้อยู่ในสถานะรออนุมัติ');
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
