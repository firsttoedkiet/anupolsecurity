<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Data\WithdrawMoneyUnifiedIndexRow;
use App\Models\ReserveMoney;
use App\Models\User;
use App\Models\WithdrawMoney;
use App\Services\PatrolWorkService;
use App\Services\ReserveMoneyService;
use App\Services\WithdrawMoneyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use InvalidArgumentException;

class WithdrawMoneyController extends Controller
{
    public function __construct(
        protected WithdrawMoneyService $withdrawMoneyService,
        protected ReserveMoneyService $reserveMoneyService,
        protected PatrolWorkService $patrolWorkService
    ) {
    }

    protected function isSecurityGuardUserType(User $user): bool
    {
        return in_array($user->type ?? '', ['security guard', 'security_guard'], true);
    }

    /**
     * รปภ. หรือผู้ใช้ที่มีบทบาท Patrol ของ tenant เดียวกัน — เบิกเงิน/ดูประวัติผ่านมือถือ
     */
    protected function isMobileSelfWithdrawUser(User $user): bool
    {
        if ($this->isSecurityGuardUserType($user)) {
            return true;
        }
        $pid = (int) ($user->parent_id ?? 0);
        if ($pid <= 0) {
            return false;
        }

        return $this->patrolWorkService->isPatrolRoleUserForParent($pid, (int) $user->id);
    }

    /**
     * รายการเบิกเงินของผู้ใช้เอง (รปภ. หรือผู้มีบทบาท Patrol ของ tenant เดียวกัน)
     */
    public function history(Request $request)
    {
        $user = $request->user();

        if (! $this->isMobileSelfWithdrawUser($user)) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (
            ! $user->can('manage withdraw money')
            && ! $user->can('create withdraw money')
            && ! $user->can('create reserve money')
        ) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $status = $request->input('status', '');
        $withdrawalType = $request->input('withdrawal_type', '');
        $perPage = (int) $request->input('per_page', 15);

        $pid = (int) ($user->parent_id ?? $user->id);
        $rows = $this->withdrawMoneyService->getMobileSelfHistoryRows(
            $pid,
            (int) $user->id,
            $status !== '' ? $status : null,
            $withdrawalType !== '' ? $withdrawalType : null
        );

        $data = $rows->map(fn (WithdrawMoneyUnifiedIndexRow $row) => $this->mapUnifiedIndexRowForApi($row, $pid));

        $page = max(1, (int) $request->input('page', 1));
        $total = $data->count();
        $items = $data->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json([
            'success' => true,
            'data' => $items,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => (int) ceil($total / $perPage) ?: 1,
                'total' => $total,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * ตรวจสอบสิทธิ์การเบิกเงิน (รปภ. = ตนเอง | owner/manager ส่ง guard_id + withdrawal_type)
     */
    public function checkEligibility(Request $request)
    {
        $user = $request->user();

        if (! $user->can('create withdraw money')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $isSelfWithdrawMobile = $this->isMobileSelfWithdrawUser($user);
        $withdrawalType = $request->input('withdrawal_type', 'normal');
        $requestDate = $request->input('withdraw_date');
        if ($this->isSecurityGuardUserType($user) && $withdrawalType === 'non_security_guard') {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (in_array($withdrawalType, ['cash', 'rent_withdraw', 'mts_salary', 'fuel_withdraw'], true)) {
            return response()->json([
                'success' => true,
                'data' => [
                    'eligible' => true,
                    'tier' => null,
                    'amount' => 0,
                    'message' => '',
                ],
            ]);
        }

        if ($isSelfWithdrawMobile) {
            $result = $withdrawalType === 'non_security_guard'
                ? $this->withdrawMoneyService->checkNonSecurityGuardEligibility($user->id, $requestDate)
                : $this->withdrawMoneyService->checkEligibility($user->id, $requestDate);

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        }

        $guardId = (int) $request->input('guard_id');
        if ($guardId < 1) {
            return response()->json(['success' => false, 'message' => 'กรุณาเลือกพนักงาน'], 422);
        }

        $parentId = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $targetUser = User::find($guardId);
        if (! $targetUser || (int) $targetUser->parent_id !== (int) $parentId) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลพนักงานหรือไม่พบสิทธิ์'], 422);
        }

        if ($withdrawalType === 'non_security_guard') {
            $result = $this->withdrawMoneyService->checkNonSecurityGuardEligibility($guardId, $requestDate);
        } else {
            $result = $this->withdrawMoneyService->checkEligibility($guardId, $requestDate);
        }

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    /**
     * ข้อมูลสำหรับฟอร์มเบิกเงิน (รายชื่อ รปภ. / พนักงานยกเว้น รปภ.)
     */
    public function formOptions(Request $request)
    {
        $user = $request->user();

        if (! $user->can('create withdraw money')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $isSelfWithdrawMobile = $this->isMobileSelfWithdrawUser($user);
        $tierOptions = WithdrawMoneyService::normalWithdrawTierOptions();

        $banks = $this->banksForApi();
        $canCreateReserve = $user->can('create reserve money');

        $parentId = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);

        if ($isSelfWithdrawMobile) {
            $reserveRequesterUsers = $canCreateReserve
                ? [['id' => (int) $user->id, 'name' => (string) $user->name]]
                : [];

            return response()->json([
                'success' => true,
                'data' => [
                    'mode' => 'self',
                    'normal_withdraw_tier_options' => $tierOptions,
                    'can_create_reserve_money' => $canCreateReserve,
                    'banks' => $banks,
                    'reserve_requester_users' => $reserveRequesterUsers,
                    'default_requester_user_id' => $canCreateReserve ? (int) $user->id : null,
                ],
            ]);
        }
        $guards = $this->withdrawMoneyService->getGuardsForSelect($parentId)
            ->filter(fn ($name, $id) => $id !== '')
            ->map(fn ($name, $id) => ['id' => (int) $id, 'name' => $name])
            ->values();
        $staffNonGuard = $this->withdrawMoneyService->getNonSecurityGuardStaffForSelect($parentId)
            ->filter(fn ($name, $id) => $id !== '')
            ->map(fn ($name, $id) => ['id' => (int) $id, 'name' => $name])
            ->values();

        $reserveRequesterUsers = $canCreateReserve
            ? $this->reserveRequesterUsersForApi($parentId)
            : [];

        return response()->json([
            'success' => true,
            'data' => [
                'mode' => 'select_employee',
                'guards' => $guards,
                'staff_non_guard' => $staffNonGuard,
                'normal_withdraw_tier_options' => $tierOptions,
                'can_create_reserve_money' => $canCreateReserve,
                'banks' => $banks,
                'reserve_requester_users' => $reserveRequesterUsers,
            ],
        ]);
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function reserveRequesterUsersForApi(int $parentId): array
    {
        return $this->reserveMoneyService->getRequesterUsersForSelect($parentId)
            ->filter(fn ($name, $id) => $id !== '')
            ->map(fn ($name, $id) => ['id' => (int) $id, 'name' => (string) $name])
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function banksForApi(): array
    {
        $banks = \App\Support\ThaiBankCatalog::options();
        $out = [];
        foreach ($banks as $value => $label) {
            if ($value === '') {
                continue;
            }
            $out[] = ['value' => (string) $value, 'label' => (string) $label];
        }

        return $out;
    }

    /**
     * วันที่เลือกได้ / แนะนำระดับและจำนวนเงิน — ใช้กับฟอร์มมือถือ (สอดคล้องหน้าเว็บ)
     */
    public function allowedWithdrawDates(Request $request)
    {
        $user = $request->user();

        if (! $user->can('create withdraw money')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $withdrawalType = $request->query('withdrawal_type', WithdrawMoney::TYPE_NORMAL);
        if (in_array($withdrawalType, [
            WithdrawMoneyService::FILTER_RESERVE_GENERAL,
            WithdrawMoneyService::FILTER_RESERVE_FUEL,
        ], true)) {
            return response()->json([
                'success' => true,
                'dates' => null,
                'mode' => 'free',
                'today' => Carbon::today()->format('Y-m-d'),
                'suggested_tier' => null,
                'suggested_amount' => null,
                'profile_hint' => null,
            ]);
        }

        $tier = $request->query('tier');
        $isSelfWithdrawMobile = $this->isMobileSelfWithdrawUser($user);

        $guardId = $isSelfWithdrawMobile
            ? (int) $user->id
            : (int) $request->query('guard_id', 0);

        if (! $isSelfWithdrawMobile && $guardId < 1) {
            return response()->json([
                'success' => true,
                'dates' => [],
                'mode' => 'pick_guard',
                'today' => Carbon::today()->format('Y-m-d'),
                'suggested_tier' => null,
                'suggested_amount' => null,
                'profile_hint' => null,
            ]);
        }

        if (! $isSelfWithdrawMobile) {
            $parentId = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
            $targetUser = User::find($guardId);
            if (! $targetUser || (int) $targetUser->parent_id !== (int) $parentId) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่พบข้อมูลพนักงานหรือไม่พบสิทธิ์',
                ], 422);
            }
        }

        $requestedTier = $tier !== null && $tier !== '' ? (string) $tier : null;
        $suggestedTier = null;
        if ($withdrawalType === WithdrawMoney::TYPE_NORMAL) {
            $suggestedTier = $this->withdrawMoneyService->suggestNormalTierForGuard($guardId);
        }
        $effectiveTier = $requestedTier ?? $suggestedTier;

        $dates = $this->withdrawMoneyService->getSelectableWithdrawDatesForWebUi(
            $guardId,
            (string) $withdrawalType,
            $effectiveTier,
            Carbon::today()
        );

        $tierForAmount = $withdrawalType === WithdrawMoney::TYPE_NORMAL ? $effectiveTier : null;
        $suggestedAmount = $this->withdrawMoneyService->getSuggestedAmountForWithdrawal(
            (string) $withdrawalType,
            $tierForAmount
        );

        $profileHint = $withdrawalType === WithdrawMoney::TYPE_NORMAL
            ? $this->withdrawMoneyService->normalWithdrawEligibilityHintForGuard($guardId)
            : null;

        return response()->json([
            'success' => true,
            'dates' => $dates,
            'mode' => $dates === null ? 'free' : 'fixed',
            'today' => Carbon::today()->format('Y-m-d'),
            'suggested_tier' => $suggestedTier,
            'suggested_amount' => $suggestedAmount,
            'profile_hint' => $profileHint,
        ]);
    }

    /**
     * สร้างคำขอเบิกเงิน (รปภ. = ตนเอง | owner/manager ส่ง guard_id)
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if (! $user->can('create withdraw money')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $isSelfWithdrawMobile = $this->isMobileSelfWithdrawUser($user);
        $withdrawalType = $request->input('withdrawal_type', 'normal');

        if ($this->isSecurityGuardUserType($user) && $withdrawalType === 'non_security_guard') {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $parentId = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);

        if (in_array($withdrawalType, [
            WithdrawMoneyService::FILTER_RESERVE_GENERAL,
            WithdrawMoneyService::FILTER_RESERVE_FUEL,
        ], true)) {
            if (! $user->can('create reserve money')) {
                return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
            }
            $reserveType = $withdrawalType === WithdrawMoneyService::FILTER_RESERVE_FUEL
                ? ReserveMoney::TYPE_FUEL
                : ReserveMoney::TYPE_GENERAL;
            try {
                $this->reserveMoneyService->createFromRequest($request, (int) $parentId, $reserveType, (int) $user->id);
            } catch (InvalidArgumentException $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return response()->json([
                'success' => true,
                'message' => __('บันทึกสำรองเบิกเงินสำเร็จ รอการอนุมัติ'),
            ]);
        }

        $rules = [
            'withdraw_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
            'withdrawal_type' => 'required|in:normal,cash,non_security_guard,rent_withdraw,mts_salary,fuel_withdraw',
        ];
        if (! $isSelfWithdrawMobile) {
            $rules['guard_id'] = 'required|exists:users,id';
        }
        $simpleTypes = ['normal', 'cash', 'non_security_guard', 'rent_withdraw', 'mts_salary', 'fuel_withdraw'];
        if (in_array($withdrawalType, $simpleTypes, true)) {
            $rules['amount'] = 'required|numeric|min:0.01';
        }
        if ($withdrawalType === 'normal') {
            $rules['tier'] = 'required|in:new,under_2_months,over_2_months';
        }
        if (in_array($withdrawalType, [WithdrawMoney::TYPE_RENT_WITHDRAW, WithdrawMoney::TYPE_FUEL_WITHDRAW], true)) {
            $rules['request_attachment'] = 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload');
        }

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->getMessageBag()->first(),
            ], 422);
        }

        $guardId = $isSelfWithdrawMobile
            ? $user->id
            : (int) $request->guard_id;

        if (! $isSelfWithdrawMobile) {
            $targetUser = User::find($guardId);
            if (! $targetUser || (int) $targetUser->parent_id !== (int) $parentId) {
                return response()->json([
                    'success' => false,
                    'message' => 'ไม่พบข้อมูลพนักงานหรือไม่พบสิทธิ์',
                ], 422);
            }
        }

        try {
            $this->withdrawMoneyService->assertWithdrawDateAllowedForRequest(
                (int) $guardId,
                $withdrawalType,
                $withdrawalType === WithdrawMoney::TYPE_NORMAL ? $request->input('tier') : null,
                (string) $request->withdraw_date
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        try {
            if ($withdrawalType === 'cash') {
                $this->withdrawMoneyService->createCashWithdrawRequest(
                    $guardId,
                    $parentId,
                    (float) $request->amount,
                    $request->withdraw_date,
                    $request->notes
                );
            } elseif ($withdrawalType === 'rent_withdraw') {
                $stored = $this->withdrawMoneyService->storeRentWithdrawRequestAttachment(
                    $request->file('request_attachment')
                );
                $this->withdrawMoneyService->createRentWithdrawRequest(
                    $guardId,
                    $parentId,
                    (float) $request->amount,
                    $request->withdraw_date,
                    $request->notes,
                    $stored['request_attachment'],
                    $stored['request_attachment_original']
                );
            } elseif ($withdrawalType === 'mts_salary') {
                $this->withdrawMoneyService->createMtsSalaryWithdrawRequest(
                    $guardId,
                    $parentId,
                    (float) $request->amount,
                    $request->withdraw_date,
                    $request->notes
                );
            } elseif ($withdrawalType === 'fuel_withdraw') {
                $stored = $this->withdrawMoneyService->storeRequestAttachment(
                    $request->file('request_attachment'),
                    'fuel'
                );
                $this->withdrawMoneyService->createFuelWithdrawRequest(
                    $guardId,
                    $parentId,
                    (float) $request->amount,
                    $request->withdraw_date,
                    $request->notes,
                    $stored['request_attachment'],
                    $stored['request_attachment_original']
                );
            } elseif ($withdrawalType === 'non_security_guard') {
                $this->withdrawMoneyService->createNonSecurityGuardWithdrawRequest(
                    $guardId,
                    $parentId,
                    $request->withdraw_date,
                    $request->notes,
                    (float) $request->amount
                );
            } else {
                $this->withdrawMoneyService->createWithdrawRequest(
                    $guardId,
                    $parentId,
                    $request->withdraw_date,
                    $request->notes,
                    (float) $request->amount,
                    $request->input('tier')
                );
            }
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => __('เบิกเงินสำเร็จ รอการอนุมัติ'),
        ]);
    }

    /**
     * รายละเอียดการเบิกเงิน
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        if (! $this->isMobileSelfWithdrawUser($user)) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (!$user->can('manage withdraw money') && !$user->can('create withdraw money')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $parentId = $user->parent_id ?? $user->id;
        $withdrawal = $this->withdrawMoneyService->findById((int) $id, $parentId);

        if (!$withdrawal || $withdrawal->guard_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูล'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->mapWithdrawalForApi($withdrawal),
        ]);
    }

    /**
     * รายการเบิกเงินสำหรับ Owner/Manager (อนุมัติคำขอ)
     */
    public function managerList(Request $request)
    {
        $user = $request->user();
        $isOwnerOrManager = in_array($user->type ?? '', ['owner', 'manager']);

        if (!$isOwnerOrManager) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (!$user->can('manage withdraw money') && !$user->can('approve withdraw money')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $guardId = $request->input('guard_id', '');
        $status = $request->input('status', '');
        $withdrawalType = $request->input('withdrawal_type', '');
        $perPage = (int) $request->input('per_page', 15);

        $includeReserve = $user->can('manage reserve money')
            || $user->can('show reserve money')
            || $user->can('manage withdraw money');

        $rows = $this->withdrawMoneyService->getUnifiedIndexRows(
            $pid,
            $guardId ? (int) $guardId : null,
            $status ?: null,
            $withdrawalType ?: null,
            null,
            null,
            $includeReserve
        );

        $data = $rows->map(fn (WithdrawMoneyUnifiedIndexRow $row) => $this->mapUnifiedIndexRowForApi($row, $pid));

        $page = max(1, (int) $request->input('page', 1));
        $total = $data->count();
        $items = $data->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json([
            'success' => true,
            'data' => $items,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => (int) ceil($total / $perPage) ?: 1,
                'total' => $total,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * รายละเอียดการเบิกเงิน (สำหรับ Owner/Manager)
     */
    public function managerShow(Request $request, $id)
    {
        $user = $request->user();
        $isOwnerOrManager = in_array($user->type ?? '', ['owner', 'manager']);

        if (!$isOwnerOrManager) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (!$user->can('manage withdraw money') && !$user->can('approve withdraw money')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $withdrawal = $this->withdrawMoneyService->findById((int) $id, $pid);

        if (!$withdrawal) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูล'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->mapWithdrawalForApi($withdrawal, true),
        ]);
    }

    /**
     * อัปเดตสถานะ (อนุมัติ/ไม่อนุมัติ) สำหรับ Owner/Manager
     */
    public function managerUpdateStatus(Request $request, $id)
    {
        $user = $request->user();
        $isOwnerOrManager = in_array($user->type ?? '', ['owner', 'manager']);

        if (!$isOwnerOrManager) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        if (!$user->can('approve withdraw money')) {
            return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
        }

        $validator = \Validator::make($request->all(), [
            'status' => 'required|in:Approved,Rejected',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->getMessageBag()->first(),
            ], 422);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);

        if ($request->input('source') === 'reserve') {
            if (! $user->can('approve reserve money')) {
                return response()->json(['success' => false, 'message' => 'Permission denied.'], 403);
            }
            if ($request->status !== 'Approved') {
                return response()->json([
                    'success' => false,
                    'message' => __('รายการสำรองเบิกเงินอนุมัติหรือลบได้เท่านั้น'),
                ], 422);
            }
            $record = $this->reserveMoneyService->findByIdAndParent((int) $id, $pid);
            if (! $record) {
                return response()->json(['success' => false, 'message' => __('ไม่พบข้อมูล')], 404);
            }
            if ($record->isApproved()) {
                return response()->json(['success' => false, 'message' => __('อนุมัติแล้ว')], 422);
            }
            try {
                $this->reserveMoneyService->approve($record, (int) $user->id);
            } catch (\InvalidArgumentException $e) {
                // TOR SYS-02: ห้ามผู้จัดทำอนุมัติเอง
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => __('อนุมัติสำเร็จ'),
            ]);
        }

        try {
            $this->withdrawMoneyService->updateStatus((int) $id, $pid, $request->status, (int) $user->id);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => __('อัปเดตสถานะเรียบร้อยแล้ว'),
        ]);
    }

    private function mapUnifiedIndexRowForApi(WithdrawMoneyUnifiedIndexRow $row, int $parentId): array
    {
        if ($row->isReserve()) {
            $record = $this->reserveMoneyService->findByIdAndParent($row->id, $parentId);
            $dateStr = $row->date instanceof \Carbon\CarbonInterface
                ? $row->date->format('Y-m-d')
                : ($row->date ? Carbon::parse($row->date)->format('Y-m-d') : '');
            $label = $row->typeKey === WithdrawMoneyService::FILTER_RESERVE_FUEL
                ? __('สำรองเบิกเงินค่าน้ำมัน')
                : __('สำรองเบิกเงินทั่วไป');

            return [
                'source' => 'reserve',
                'id' => $row->id,
                'guard_id' => 0,
                'guard_name' => $row->employeeName ?? '-',
                'withdrawal_type' => $row->typeKey,
                'withdrawal_type_label' => $label,
                'amount' => $row->amount,
                'withdraw_date' => $dateStr,
                'withdraw_date_display' => $dateStr ? Carbon::parse($dateStr)->format('d/m/Y') : '-',
                'status' => $row->status,
                'status_label' => $this->getStatusLabel($row->status),
                'notes' => null,
                'created_at' => $record?->created_at?->format('d/m/Y H:i') ?? '',
                'reserve_type' => $record?->type,
                'item_count' => $record?->items?->count() ?? 0,
            ];
        }

        $item = $this->withdrawMoneyService->findById($row->id, $parentId);
        if (! $item) {
            return [
                'source' => 'withdraw',
                'id' => $row->id,
                'guard_id' => 0,
                'guard_name' => $row->employeeName ?? '-',
                'withdrawal_type' => $row->typeKey,
                'withdrawal_type_label' => WithdrawMoney::withdrawalTypeLabel($row->typeKey),
                'amount' => $row->amount,
                'withdraw_date' => '',
                'withdraw_date_display' => '-',
                'status' => $row->status,
                'status_label' => $this->getStatusLabel($row->status),
            ];
        }

        return array_merge(
            ['source' => 'withdraw'],
            $this->mapWithdrawalForApi($item, true)
        );
    }

    private function getStatusLabel(string $status): string
    {
        return match ($status) {
            'Pending' => 'รออนุมัติ',
            'Approved' => 'อนุมัติแล้ว',
            'Rejected' => 'ไม่อนุมัติ',
            default => $status,
        };
    }

    private function mapWithdrawalForApi(WithdrawMoney $item, bool $includeGuard = false): array
    {
        $row = [
            'id' => $item->id,
            'withdrawal_type' => $item->withdrawal_type,
            'withdrawal_type_label' => WithdrawMoney::withdrawalTypeLabel($item->withdrawal_type),
            'amount' => (float) $item->amount,
            'withdraw_date' => $item->withdraw_date?->format('Y-m-d'),
            'withdraw_date_display' => $item->withdraw_date?->format('d/m/Y'),
            'status' => $item->status,
            'status_label' => $this->getStatusLabel($item->status),
            'notes' => $item->notes,
            'created_at' => $item->created_at?->format('d/m/Y H:i'),
        ];

        if ($includeGuard) {
            $row['guard_id'] = $item->guard_id;
            $row['guard_name'] = $item->userData?->name ?? '-';
        }

        return array_merge($row, $this->withdrawMoneyService->formatRequestAttachmentForApi($item));
    }
}
