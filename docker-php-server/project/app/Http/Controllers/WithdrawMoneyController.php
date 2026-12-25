<?php

namespace App\Http\Controllers;

use App\Exports\WithdrawMoneyIndexSheetsExport;
use App\Exports\WithdrawMoneyReportSheetsExport;
use App\Models\ReserveMoney;
use App\Models\User;
use App\Models\WithdrawMoney;
use App\Models\WithdrawMoneyReportSignature;
use App\Repositories\WithdrawMoneyReportSignatureRepository;
use App\Services\PatrolWorkService;
use App\Services\ReserveMoneyService;
use App\Services\WithdrawMoneyService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;

class WithdrawMoneyController extends Controller
{
    public function __construct(
        protected WithdrawMoneyService $withdrawMoneyService,
        protected ReserveMoneyService $reserveMoneyService,
        protected WithdrawMoneyReportSignatureRepository $reportSignatureRepository,
        protected PatrolWorkService $patrolWorkService
    ) {
    }

    /**
     * รปภ. หรือผู้มีบทบาท Patrol ใน tenant เดียวกัน — เบิก/ดูรายการในฐานะตนเอง (สอดคล้อง Api\WithdrawMoneyController)
     */
    protected function webSelfWithdrawUser(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        if (in_array($user->type ?? '', ['security guard', 'security_guard'], true)) {
            return true;
        }
        $pid = (int) ($user->parent_id ?? 0);
        if ($pid <= 0) {
            return false;
        }

        return $this->patrolWorkService->isPatrolRoleUserForParent($pid, (int) $user->id);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $guardId = $request->input('guard_id');
        $status = $request->input('status');
        $withdrawalType = $request->input('withdrawal_type');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $pid = parentId();
        $isSelfWithdrawUser = $this->webSelfWithdrawUser(\Auth::user());
        if ($isSelfWithdrawUser) {
            $guardId = \Auth::id();
        }

        $dateValidator = \Validator::make(
            [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            [
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
            ]
        );
        if ($dateValidator->fails()) {
            return redirect()->route('withdraw-money.index', $request->except(['start_date', 'end_date']))
                ->with('error', $dateValidator->getMessageBag()->first());
        }

        $startDateForQuery = $request->filled('start_date') ? $startDate : null;
        $endDateForQuery = $request->filled('end_date') ? $endDate : null;

        $includeReserve = \Auth::user()->can('manage reserve money')
            || \Auth::user()->can('show reserve money')
            || \Auth::user()->can('manage withdraw money');

        $indexRows = $this->withdrawMoneyService->paginateUnifiedIndexRows(
            $pid,
            $guardId,
            $status,
            $withdrawalType,
            $startDateForQuery,
            $endDateForQuery,
            $includeReserve
        );

        $withdrawalsTotalAmount = $this->withdrawMoneyService->sumUnifiedIndexAmount(
            $pid,
            $guardId,
            $status,
            $withdrawalType,
            $startDateForQuery,
            $endDateForQuery,
            $includeReserve
        );

        $guards = $isSelfWithdrawUser
            ? collect([\Auth::id() => \Auth::user()->name])->prepend(__('Select Guard'), '')
            : $this->withdrawMoneyService->getGuardsForSelect($pid);

        return view('withdraw-money.index', compact('indexRows', 'withdrawalsTotalAmount', 'guards'));
    }

    /**
     * ส่งออกรายการเบิกเงินเป็น Excel (ตามตัวกรองเดียวกับหน้ารายการ)
     */
    public function exportExcel(Request $request)
    {
        if (!\Auth::user()->can('manage withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $isSelfWithdrawUser = $this->webSelfWithdrawUser(\Auth::user());
        $guardId = $isSelfWithdrawUser ? \Auth::id() : $request->input('guard_id');
        $guardIdNorm = ($guardId !== null && $guardId !== '') ? (int) $guardId : null;
        $statusNorm = $request->filled('status') ? $request->input('status') : null;
        $withdrawalTypeNorm = $request->filled('withdrawal_type') ? $request->input('withdrawal_type') : null;
        $startDateNorm = $request->filled('start_date') ? $request->input('start_date') : null;
        $endDateNorm = $request->filled('end_date') ? $request->input('end_date') : null;

        $validator = \Validator::make(
            [
                'guard_id' => $guardIdNorm,
                'status' => $statusNorm,
                'withdrawal_type' => $withdrawalTypeNorm,
                'start_date' => $startDateNorm,
                'end_date' => $endDateNorm,
            ],
            [
                'guard_id' => 'nullable|integer|min:1',
                'status' => 'nullable|in:Pending,Approved,Rejected',
                'withdrawal_type' => 'nullable|in:normal,cash,non_security_guard,rent_withdraw,mts_salary,fuel_withdraw,reserve_general,reserve_fuel',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
            ]
        );

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $sheetsData = $this->withdrawMoneyService->getIndexExportSheetsData(
            $pid,
            $guardIdNorm,
            $statusNorm,
            $withdrawalTypeNorm,
            $startDateNorm,
            $endDateNorm
        );
        $reserveSheetsData = $this->reserveMoneyService->getIndexExportSheetsDataForWithdrawExport(
            $pid,
            $statusNorm,
            $startDateNorm,
            $endDateNorm
        );
        $filename = 'withdraw_money_list_' . date('Y-m-d_His') . '.xlsx';
        $dateRangeLine = withdrawMoneyExportDateRangeLine($startDateNorm, $endDateNorm);

        return Excel::download(
            new WithdrawMoneyIndexSheetsExport($sheetsData, $dateRangeLine, $reserveSheetsData),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * ส่งออกใบสรุปรายการเบิกเงิน (รายงาน) เป็น Excel
     */
    public function exportReportExcel(Request $request)
    {
        if (!\Auth::user()->can('manage withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if (in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard'])) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $guardId = $request->filled('guard_id') ? (int) $request->guard_id : null;
        $status = $request->input('status', 'Approved');
        if ($status === '') {
            $status = null;
        }
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $tier = $request->input('tier');
        $validator = \Validator::make(
            [
                'guard_id' => $guardId,
                'status' => $status,
                'tier' => $tier,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            [
                'guard_id' => 'nullable|integer|min:1',
                'status' => 'nullable|in:Pending,Approved,Rejected',
                'tier' => 'nullable|in:new,under_2_months,over_2_months',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
            ]
        );

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $startDateNorm = $request->filled('start_date') ? $startDate : null;
        $endDateNorm = $request->filled('end_date') ? $endDate : null;

        $sheetsData = $this->withdrawMoneyService->getReportExportSheetsData(
            $pid,
            $guardId,
            $status,
            $startDateNorm,
            $endDateNorm,
            $tier !== '' ? $tier : null
        );
        $filename = 'withdraw_money_report_' . date('Y-m-d_His') . '.xlsx';
        $dateRangeLine = withdrawMoneyExportDateRangeLine($startDateNorm, $endDateNorm);

        return Excel::download(new WithdrawMoneyReportSheetsExport($sheetsData, $dateRangeLine), $filename, \Maatwebsite\Excel\Excel::XLSX);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (!\Auth::user()->can('create withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $isSelfWithdrawUser = $this->webSelfWithdrawUser(\Auth::user());
        $isSecurityGuard = in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard']);
        $guards = $isSelfWithdrawUser
            ? collect([\Auth::id() => \Auth::user()->name])
            : $this->withdrawMoneyService->getGuardsForSelect(parentId());
        $staffNonGuard = $isSelfWithdrawUser
            ? collect()
            : $this->withdrawMoneyService->getNonSecurityGuardStaffForSelect(parentId());

        $todayYmd = Carbon::today()->format('Y-m-d');
        $canCreateReserve = \Auth::user()->can('create reserve money');
        $banks = $canCreateReserve
            ? \App\Support\ThaiBankCatalog::options(parentId())
            : [];
        $reserveRequesters = $canCreateReserve
            ? $this->reserveMoneyService->getRequesterUsersForSelect(parentId())
            : collect();

        return view('withdraw-money.create', compact(
            'guards',
            'staffNonGuard',
            'isSecurityGuard',
            'isSelfWithdrawUser',
            'todayYmd',
            'canCreateReserve',
            'banks',
            'reserveRequesters'
        ));
    }

    /**
     * รายการวันที่เลือกได้สำหรับฟอร์มเบิกเงิน (AJAX)
     */
    public function allowedWithdrawDates(Request $request)
    {
        if (! \Auth::user()->can('create withdraw money')) {
            abort(403);
        }

        $withdrawalType = $request->query('withdrawal_type', WithdrawMoney::TYPE_NORMAL);
        $tier = $request->query('tier');
        $isSelfWithdrawUser = $this->webSelfWithdrawUser(\Auth::user());
        $guardId = $isSelfWithdrawUser
            ? (int) \Auth::id()
            : (int) $request->query('guard_id', 0);

        if (! $isSelfWithdrawUser && $guardId < 1) {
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
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (!\Auth::user()->can('create withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $withdrawalType = $request->input('withdrawal_type', 'normal');
        $isSelfWithdrawUser = $this->webSelfWithdrawUser(\Auth::user());
        $isSecurityGuard = in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard']);

        if (in_array($withdrawalType, [
            WithdrawMoneyService::FILTER_RESERVE_GENERAL,
            WithdrawMoneyService::FILTER_RESERVE_FUEL,
        ], true)) {
            if (! \Auth::user()->can('create reserve money')) {
                return redirect()->back()->with('error', __('Permission Denied.'))->withInput();
            }
            $reserveType = $withdrawalType === WithdrawMoneyService::FILTER_RESERVE_FUEL
                ? ReserveMoney::TYPE_FUEL
                : ReserveMoney::TYPE_GENERAL;
            try {
                $this->reserveMoneyService->createFromRequest($request, parentId(), $reserveType, (int) \Auth::id());
            } catch (InvalidArgumentException $e) {
                return redirect()->back()->with('error', $e->getMessage())->withInput();
            }

            return redirect()->route('withdraw-money.index', [
                'withdrawal_type' => $withdrawalType,
            ])->with('success', __('บันทึกสำรองเบิกเงินสำเร็จ รอการอนุมัติ'));
        }

        if ($isSecurityGuard && $withdrawalType === 'non_security_guard') {
            return redirect()->back()->with('error', __('Permission Denied.'))->withInput();
        }

        $rules = [
            'withdraw_date' => 'required|date',
            'notes' => 'nullable|string|max:500',
            'withdrawal_type' => 'required|in:normal,cash,non_security_guard,rent_withdraw,mts_salary,fuel_withdraw',
        ];
        if (! $isSelfWithdrawUser) {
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
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        $guardId = $isSelfWithdrawUser
            ? \Auth::id()
            : (int) $request->guard_id;

        try {
            $this->withdrawMoneyService->assertWithdrawDateAllowedForRequest(
                (int) $guardId,
                $withdrawalType,
                $withdrawalType === WithdrawMoney::TYPE_NORMAL ? $request->input('tier') : null,
                (string) $request->withdraw_date
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

        try {
            if ($withdrawalType === 'cash') {
                $this->withdrawMoneyService->createCashWithdrawRequest(
                    (int) $guardId,
                    parentId(),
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
                    parentId(),
                    (float) $request->amount,
                    $request->withdraw_date,
                    $request->notes,
                    $stored['request_attachment'],
                    $stored['request_attachment_original']
                );
            } elseif ($withdrawalType === 'mts_salary') {
                $this->withdrawMoneyService->createMtsSalaryWithdrawRequest(
                    $guardId,
                    parentId(),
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
                    parentId(),
                    (float) $request->amount,
                    $request->withdraw_date,
                    $request->notes,
                    $stored['request_attachment'],
                    $stored['request_attachment_original']
                );
            } elseif ($withdrawalType === 'non_security_guard') {
                $this->withdrawMoneyService->createNonSecurityGuardWithdrawRequest(
                    $guardId,
                    parentId(),
                    $request->withdraw_date,
                    $request->notes,
                    (float) $request->amount
                );
            } else {
                $this->withdrawMoneyService->createWithdrawRequest(
                    $guardId,
                    parentId(),
                    $request->withdraw_date,
                    $request->notes,
                    (float) $request->amount,
                    $request->input('tier')
                );
            }
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('withdraw-money.index')->with('success', __('เบิกเงินสำเร็จ รอการอนุมัติ'));
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        if (! \Auth::user()->can('manage withdraw money') && ! \Auth::user()->can('approve withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $withdrawal = $this->withdrawMoneyService->findById(decrypt($id), parentId());
        if (!$withdrawal) {
            return redirect()->route('withdraw-money.index')->with('error', __('ไม่พบข้อมูล'));
        }
        $isSelfWithdrawUser = $this->webSelfWithdrawUser(\Auth::user());
        if ($isSelfWithdrawUser && $withdrawal->guard_id !== \Auth::id()) {
            return redirect()->route('withdraw-money.index')->with('error', __('Permission Denied.'));
        }

        return view('withdraw-money.show', compact('withdrawal'));
    }

  /**
     * แก้ไขข้อมูลคำขอเบิก (ไม่รวมรายการสำรองเบิก)
     */
    public function edit($id)
    {
        if (! \Auth::user()->can('manage withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $withdrawal = $this->withdrawMoneyService->findById(decrypt($id), parentId());
        if (! $withdrawal) {
            return redirect()->route('withdraw-money.index')->with('error', __('ไม่พบข้อมูล'));
        }

        return view('withdraw-money.edit', compact('withdrawal'));
    }

    public function update(Request $request, $id)
    {
        if (! \Auth::user()->can('manage withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $withdrawal = $this->withdrawMoneyService->findById(decrypt($id), parentId());
        if (! $withdrawal) {
            return redirect()->route('withdraw-money.index')->with('error', __('ไม่พบข้อมูล'));
        }

        $rules = [
            'withdraw_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:500',
        ];
        if (($withdrawal->withdrawal_type ?? 'normal') === WithdrawMoney::TYPE_NORMAL) {
            $rules['tier'] = 'required|in:new,under_2_months,over_2_months';
        }

        $validator = \Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first())->withInput();
        }

        try {
            $this->withdrawMoneyService->updateWithdrawFromAdmin(
                decrypt($id),
                parentId(),
                (string) $request->withdraw_date,
                (float) $request->amount,
                $request->input('tier'),
                $request->input('notes')
            );
        } catch (InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('withdraw-money.index')->with('success', __('บันทึกการแก้ไขข้อมูลเบิกเงินเรียบร้อย'));
    }

    /**
     * Remove the specified withdraw request (และหักยอด expense «เบิกเงิน» ถ้าเคยอนุมัติแล้ว).
     */
    public function destroy($id)
    {
        if (! \Auth::user()->can('manage withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $reason = trim((string) request('reason'));
        if ($reason === '') {
            return redirect()->route('withdraw-money.index')->with('error', 'กรุณาระบุเหตุผลการยกเลิก');
        }

        try {
            $this->withdrawMoneyService->deleteWithdraw(decrypt($id), parentId(), $reason, (int) \Auth::id());
        } catch (InvalidArgumentException $e) {
            return redirect()->route('withdraw-money.index')->with('error', $e->getMessage());
        }

        return redirect()->route('withdraw-money.index')->with('success', __('ลบรายการเบิกเงินเรียบร้อย — ปรับยอดค่าใช้จ่าย (เบิกเงิน) ตามวันที่แล้ว'));
    }

    /**
     * Update status (approve/reject).
     */
    public function updateStatus(Request $request, $id)
    {
        if (!\Auth::user()->can('approve withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'status' => 'required|in:Approved,Rejected',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        try {
            $this->withdrawMoneyService->updateStatus(decrypt($id), parentId(), $request->status, (int) \Auth::id());
        } catch (\InvalidArgumentException $e) {
            // TOR SYS-02: ห้ามผู้จัดทำอนุมัติเอง
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', __('อัปเดตสถานะเรียบร้อยแล้ว'));
    }

    /**
     * อัปเดตสถานะหลายรายการ (อนุมัติ / ปฏิเสธ)
     */
    public function bulkUpdateStatus(Request $request)
    {
        if (! \Auth::user()->can('approve withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'status' => 'required|in:Approved,Rejected',
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $ids = [];
        foreach ($request->input('ids', []) as $enc) {
            try {
                $ids[] = (int) decrypt($enc);
            } catch (\Throwable $e) {
                return redirect()->back()->with('error', __('Something went wrong.'));
            }
        }

        $processed = $this->withdrawMoneyService->bulkUpdateStatus($ids, parentId(), $request->status);

        if ($processed === 0) {
            return redirect()->back()->with('error', __('Withdraw money bulk none pending'));
        }

        return redirect()->back()->with('success', __('Withdraw money bulk updated count', ['count' => $processed]));
    }

    /**
     * ออกรายงานใบสรุปรายการเบิกเงิน
     */
    public function report(Request $request)
    {
        if (!\Auth::user()->can('manage withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if (in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard'])) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $isSelfWithdrawUser = $this->webSelfWithdrawUser(\Auth::user());
        $guardId = $isSelfWithdrawUser ? \Auth::id() : $request->input('guard_id');
        $status = $request->input('status', 'Approved');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $tier = $request->input('tier');
        $reportType = $request->input('report_type', 'default');
        $withdrawalType = ($reportType === 'cash') ? 'cash' : 'normal';

        $withdrawals = $this->withdrawMoneyService->getForReport($pid, $guardId, $status, $startDate, $endDate, $tier, $withdrawalType);
        $totalAmount = $withdrawals->sum('amount');

        $guards = $isSelfWithdrawUser
            ? collect([\Auth::id() => \Auth::user()->name])->prepend(__('Select Guard'), '')
            : $this->withdrawMoneyService->getGuardsForSelect($pid);

        $reportSignature = WithdrawMoneyReportSignature::where('parent_id', $pid)
            ->where('report_type', $reportType)
            ->where('guard_id', $guardId)
            ->where('tier', $tier ?? '')
            ->where('status', $status ?? '')
            ->where('start_date', $startDate)
            ->where('end_date', $endDate)
            ->first();

        return view('withdraw-money.report', compact('withdrawals', 'totalAmount', 'guards', 'reportSignature', 'reportType'));
    }

    /**
     * บันทึกรายงานลงฐานข้อมูลเมื่อกดพิมพ์ (เพื่อให้มาแนบเอกสารภายหลังได้)
     */
    public function createReportRecord(Request $request)
    {
        if (!\Auth::user()->can('manage withdraw money')) {
            return response()->json(['success' => false, 'message' => __('Permission Denied.')], 403);
        }
        if (in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard'])) {
            return response()->json(['success' => false, 'message' => __('Permission Denied.')], 403);
        }

        $pid = parentId();
        $isSelfWithdrawUser = $this->webSelfWithdrawUser(\Auth::user());
        $guardId = $isSelfWithdrawUser ? \Auth::id() : ($request->filled('guard_id') ? (int) $request->guard_id : null);
        $tier = $request->input('tier');
        $status = $request->input('status', 'Approved');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $reportType = $request->input('report_type', 'default');

        $this->reportSignatureRepository->createOrGetReportRecord([
            'parent_id' => $pid,
            'report_type' => $reportType,
            'guard_id' => $guardId,
            'tier' => $tier,
            'status' => $status,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'uploaded_by' => \Auth::id(),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * อัปโหลดเอกสารที่พิมพ์ออกมาและเซ็นแล้วกลับเข้าระบบ
     */
    public function uploadReportSigned(Request $request)
    {
        if (!\Auth::user()->can('manage withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if (in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard'])) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
            'signed_attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:' . fileMaxKb('upload'),
        ]);
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        $pid = parentId();
        $isSelfWithdrawUser = $this->webSelfWithdrawUser(\Auth::user());
        $guardId = $isSelfWithdrawUser ? \Auth::id() : ($request->filled('guard_id') ? (int) $request->guard_id : null);
        $tier = $request->input('tier');
        $status = $request->input('status', 'Approved');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $reportType = $request->input('report_type', 'default');

        $file = $request->file('signed_attachment');
        $ext = $file->getClientOriginalExtension();
        $name = 'wm-report-' . time() . '-' . \Str::random(8) . '.' . $ext;

        $record = WithdrawMoneyReportSignature::where('parent_id', $pid)
            ->where('report_type', $reportType)
            ->where('guard_id', $guardId)
            ->where('tier', $tier ?? '')
            ->where('status', $status ?? '')
            ->where('start_date', $startDate)
            ->where('end_date', $endDate)
            ->first();

        if ($record && $record->signed_attachment && Storage::disk('public')->exists('upload/withdraw-money-report/' . $record->signed_attachment)) {
            Storage::disk('public')->delete('upload/withdraw-money-report/' . $record->signed_attachment);
        }

        $file->storeAs('upload/withdraw-money-report', $name, 'public');

        WithdrawMoneyReportSignature::updateOrCreate(
            [
                'parent_id' => $pid,
                'report_type' => $reportType,
                'guard_id' => $guardId,
                'tier' => $tier ?? '',
                'status' => $status ?? '',
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            [
                'signed_attachment' => $name,
                'original_filename' => $file->getClientOriginalName(),
                'uploaded_by' => \Auth::id(),
            ]
        );

        $params = array_filter([
            'report_type' => $reportType,
            'guard_id' => $guardId,
            'tier' => $tier,
            'status' => $status,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ], fn ($v) => $v !== null && $v !== '');

        if ($request->input('redirect_to') === 'signatures') {
            return redirect()->route('withdraw-money.report.signatures', array_filter(['guard_id' => $guardId]))->with('success', __('แนบเอกสารที่เซ็นแล้วเรียบร้อย'));
        }

        return redirect()->route('withdraw-money.report', $params)->with('success', __('แนบเอกสารที่เซ็นแล้วเรียบร้อย'));
    }

    /**
     * รายการเอกสารที่แนบแล้ว (ใบสรุปรายการเบิกเงิน)
     */
    public function reportSignatures(Request $request)
    {
        if (!\Auth::user()->can('manage withdraw money')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if (in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard'])) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $isSelfWithdrawUser = $this->webSelfWithdrawUser(\Auth::user());
        $guardId = $isSelfWithdrawUser ? \Auth::id() : ($request->filled('guard_id') ? (int) $request->guard_id : null);
        $reportType = $request->input('report_type');
        $tier = $request->input('tier');
        $status = $request->input('status');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $signedStatus = $request->input('signed_status');

        $signatures = $this->reportSignatureRepository->getSignaturesForList(
            $pid,
            $guardId,
            $reportType,
            $tier,
            $status,
            $startDate,
            $endDate,
            $signedStatus
        );
        $guards = $isSelfWithdrawUser
            ? collect([\Auth::id() => \Auth::user()->name])->prepend(__('Select Guard'), '')
            : $this->withdrawMoneyService->getGuardsForSelect($pid);

        return view('withdraw-money.signatures', compact('signatures', 'guards'));
    }
}
