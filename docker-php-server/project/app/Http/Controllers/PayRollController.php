<?php

namespace App\Http\Controllers;

use App\Models\AcceptTheDebt;
use App\Models\AcceptTheDebtInstallment;
use App\Models\Attendance;
use App\Models\Guard;
use App\Models\GuardType;
use App\Models\Notification;
use App\Models\PayRoll;
use App\Models\User;
use App\Models\WithdrawMoney;
use App\Services\GuardPayrollEarlyCheckoutFineService;
use App\Services\GuardPayrollLateFineService;
use App\Services\GuardPayrollNetSalaryService;
use App\Services\GuardPayrollGenerationService;
use App\Services\GuardPayrollPaymentDateService;
use App\Services\GuardPayrollRecalculateService;
use App\Services\GuardPayrollSlipManualLinesService;
use App\Services\GuardPayrollYtdAccumulatorService;
use App\Exports\GuardPayrollIndexExport;
use App\Services\GuardPayrollIndexExportService;
use App\Services\PayRollService;
use App\Services\StockRequisitionPayrollDeductionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
class PayRollController extends Controller
{
    public function __construct(
        protected PayRollService $payRollService,
        protected GuardPayrollIndexExportService $guardPayrollIndexExportService,
        protected StockRequisitionPayrollDeductionService $stockRequisitionPayrollDeductionService,
        protected GuardPayrollSlipManualLinesService $guardPayrollSlipManualLinesService,
        protected GuardPayrollNetSalaryService $guardPayrollNetSalaryService,
        protected GuardPayrollPaymentDateService $guardPayrollPaymentDateService,
        protected GuardPayrollYtdAccumulatorService $guardPayrollYtdAccumulatorService,
        protected GuardPayrollRecalculateService $guardPayrollRecalculateService,
        protected GuardPayrollLateFineService $guardPayrollLateFineService,
        protected GuardPayrollEarlyCheckoutFineService $guardPayrollEarlyCheckoutFineService,
        protected GuardPayrollGenerationService $guardPayrollGenerationService,
    ) {
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function index(Request $request)
    {
        if (\Auth::user()->can('manage payroll')) {
            $guardType = GuardType::where('parent_id', parentId())->get()->pluck('name', 'id');
            $guardType->prepend(__('Select Guard Type'), '');
            $unit = User::where('parent_id', parentId())->where('type', 'client')->orderBy('name')->get()->pluck('name', 'id');
            $unit->prepend(__('เลือกหน่วยงาน'), '');

            $validated = $request->validate([
                'guard_id' => ['nullable', 'integer'],
                'guard_type' => ['nullable', 'integer'],
                'client_id' => ['nullable', 'integer'],
                'status' => ['nullable', 'in:Paid,Unpaid'],
                'salary_month' => ['nullable', 'date_format:Y-m'],
                'period_scope' => ['nullable', 'in:month,first,second,period_26_25'],
            ]);

            $filters = $this->payRollService->normalizeGuardIndexFilters($validated);
            $forcedGuardId = \Auth::user()->type === 'security guard' ? (int) \Auth::id() : null;
            $guardQuery = User::where('parent_id', parentId())->where('type', 'security guard');
            if (! empty($filters['client_id'])) {
                $selectedClientId = (int) $filters['client_id'];
                $guardQuery->whereHas('latestSchedulingAsGuard', function ($q) use ($selectedClientId): void {
                    $q->where('parent_id', parentId())
                        ->where('client', $selectedClientId);
                });
            }
            $guard = $guardQuery->orderBy('name')->get()->pluck('name', 'id');
            $guard->prepend(__('Select Guard'), '');

            $PayRolls = $this->payRollService->guardPayrollsForIndex(parentId(), $forcedGuardId, $filters);
            $payrollsTotalSalary = $this->payRollService->sumSalaryForIndexFilters(parentId(), $forcedGuardId, $filters);

            return view('payroll.index', compact('guardType', 'guard', 'unit', 'PayRolls', 'payrollsTotalSalary'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    /**
     * ส่งออกรายการเงินเดือนยามเป็น Excel (ตามตัวกรองเดียวกับหน้ารายการ)
     */
    public function exportExcel(Request $request)
    {
        if (! \Auth::user()->can('manage payroll')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'guard_id' => ['nullable', 'integer'],
            'guard_type' => ['nullable', 'integer'],
            'client_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:Paid,Unpaid'],
            'salary_month' => ['nullable', 'date_format:Y-m'],
            'period_scope' => ['nullable', 'in:month,first,second,period_26_25'],
        ]);

        $filters = $this->payRollService->normalizeGuardIndexFilters($validated);
        $forcedGuardId = \Auth::user()->type === 'security guard' ? (int) \Auth::id() : null;
        // คำนวณเงินเดือนใหม่ทีละใบ ถ้าส่งออกทั้งประวัติจะใช้เวลาเกินที่เซิร์ฟเวอร์ให้
        if (! $forcedGuardId && empty($filters['date_from']) && empty($filters['guard_id'])) {
            return redirect()->back()->with('error', __('กรุณาเลือกเดือนเงินเดือนหรือพนักงาน แล้วกดค้นหาก่อนส่งออก Excel'));
        }
        @set_time_limit(180);
        $payRolls = $this->payRollService->guardPayrollsForIndexExport(parentId(), $forcedGuardId, $filters);

        $payload = $this->guardPayrollIndexExportService->buildExportPayload($payRolls);
        $titleLine = __('Generated Payroll List');
        $filterLine = GuardPayrollIndexExportService::filterSummaryLine($filters);
        $filename = 'payroll_list_'.date('Y-m-d_His').'.xlsx';

        return Excel::download(
            new GuardPayrollIndexExport(
                collect($payload['rows']),
                $payload['totals'],
                $titleLine,
                $filterLine
            ),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function create()
    {
        return redirect()->back();
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $generateMode = (string) $request->input('generate_mode', 'all');
        if (! in_array($generateMode, ['all', 'individual', 'unit'], true)) {
            $generateMode = 'all';
        }

        if ($generateMode === 'individual') {
            $validator = \Validator::make($request->all(), [
                'guard_id' => 'required|exists:users,id',
            ]);
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
            }
        }

        if ($generateMode === 'unit') {
            $validator = \Validator::make($request->all(), [
                'client_id' => 'required|exists:users,id',
            ]);
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
            }
        }

        $guardId = $request->guard_id;
        $clientId = ! empty($request->client_id) ? (int) $request->client_id : null;
        $guardType = $request->guardType;
        $payroll_type = $request->payroll_type;
        $salary_month = $request->salary_month;
        $start_date = Carbon::parse((string) $request->start_date)->format('Y-m-d');
        $end_date = Carbon::parse((string) $request->end_date)->format('Y-m-d');
        $Guard_query = Guard::where('parent_id', parentId());

        if ($generateMode === 'individual' && ! empty($guardId)) {
            $Guard_query->where('user_id', $guardId);
        } elseif ($generateMode === 'unit' && ! empty($clientId)) {
            $guardUserIds = User::query()
                ->where('parent_id', parentId())
                ->where('type', 'security guard')
                ->whereHas('latestSchedulingAsGuard', function ($q) use ($clientId): void {
                    $q->where('parent_id', parentId())
                        ->where('client', $clientId);
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if ($guardUserIds === []) {
                return redirect()->back()->with('error', __('No guard found for selected unit.'));
            }

            $Guard_query->whereIn('user_id', $guardUserIds);
        } elseif (! empty($guardType)) {
            $Guard_query->whereIn('guard_type', (array) $guardType);
        }
        $guard = $Guard_query->get()->pluck('user_id')->map(fn ($id) => (int) $id)->values()->all();
        $pid = (int) parentId();

        $result = $this->guardPayrollGenerationService->generateForGuards(
            $pid,
            $guard,
            $start_date,
            $end_date,
            (string) $payroll_type,
            $salary_month,
            fn (PayRoll $target) => $this->resetManualSlipFields($target),
        );

        if ($result['created_count'] === 0) {
            return redirect()->back()->with('error', __('ไม่พบการลงเวลาในช่วงที่เลือก (หรือสร้างเงินเดือนไปแล้ว)'));
        }

        $successMessage = __('Payroll Generated Successfully.').' ('.$result['created_count'].' รายการ)';
        if ($result['notification_skipped']) {
            $successMessage .= ' (ข้ามแจ้งเตือนอีเมล/SMS ในโหมดหลายคนเพื่อป้องกัน timeout)';
        }
        if ($result['error_message'] !== '') {
            $successMessage .= $result['error_message'];
        }

        return redirect()->back()->with('success', $successMessage);
    }

    /**
     * Start a new payroll slip with blank manual lines (no carry-over from older periods).
     */
    private function resetManualSlipFields(PayRoll $target): void
    {
        $target->slip_work_unit = null;
        $target->slip_position_allowance = 0;
        $target->slip_holiday_pay = 0;
        $target->slip_welfare = 0;
        $target->slip_bonus = 0;
        $target->slip_night_shift_allowance = 0;
        $target->slip_diligence_allowance = 0;
        $target->slip_travel_allowance = 0;
        $target->slip_absence_deduction = 0;
        $target->slip_housing_deduction = 0;
        $target->slip_loan_deduction = 0;
        $target->slip_extra_earnings = [];
        $target->slip_extra_deductions = [];
    }

    /**
     * Display the specified resource.
     *
     * @param  string  $id
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function show($id)
    {
        if (\Auth::user()->can('show payroll')) {
            $id = decrypt($id);
            $tenantId = parentId();
            $payroll = PayRoll::with([
                'UserData' => static function ($q) use ($tenantId): void {
                    $q->with([
                        'guards.types',
                        'latestSchedulingAsGuard' => static function ($sq) use ($tenantId): void {
                            $sq->where('schedulings.parent_id', $tenantId);
                        },
                        'latestSchedulingAsGuard.clients:id,name',
                    ]);
                },
            ])->findOrFail($id);
            if (($payroll->payroll_kind ?? 'guard') === 'user') {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
            if (\Auth::user()->type === 'security guard' && $payroll->guard_id != \Auth::id()) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
            $payroll = $this->guardPayrollRecalculateService->refreshNetSalaryAndYearToDate($payroll);

            return view('payroll.show', compact('payroll'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  string  $id
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function edit($id)
    {
        if (\Auth::user()->can('edit payroll')) {
            $id = decrypt($id);
            $payroll = PayRoll::findOrFail($id);
            if (($payroll->payroll_kind ?? 'guard') === 'user') {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }

            $guard = User::where('parent_id', parentId())->where('type', 'security guard')->get()->pluck('name', 'id');
            $guard->prepend(__('Select Guard'), '');
            $slipExtraEarnings = $this->guardPayrollSlipManualLinesService->extraEarningsFromModel($payroll);
            $slipExtraDeductions = $this->guardPayrollSlipManualLinesService->extraDeductionsFromModel($payroll);
            if ($slipExtraEarnings === []) {
                $slipExtraEarnings = [['label' => '', 'amount' => '']];
            }
            if ($slipExtraDeductions === []) {
                $slipExtraDeductions = [['label' => '', 'amount' => '']];
            }

            $payroll = $this->guardPayrollRecalculateService->refreshNetSalaryAndYearToDate($payroll);
            $editDisplay = $this->guardPayrollYtdAccumulatorService->buildEditDisplayValues($payroll);
            $lateFineFromAttendance = $this->guardPayrollLateFineService->totalFromAttendance($payroll);
            $slipLateFineValue = $payroll->slip_late_fine_deduction !== null
                ? (float) $payroll->slip_late_fine_deduction
                : $lateFineFromAttendance;
            $earlyCheckoutFineFromAttendance = $this->guardPayrollEarlyCheckoutFineService->totalFromAttendance($payroll);
            $slipEarlyCheckoutFineValue = $payroll->slip_early_checkout_fine_deduction !== null
                ? (float) $payroll->slip_early_checkout_fine_deduction
                : $earlyCheckoutFineFromAttendance;

            // TOR SYS-05.7: ค่าแนะนำค่าจ้างวันหยุดสำหรับงวดนี้ (แสดงเป็นคำใบ้ ไม่ทับค่าที่บันทึกไว้)
            $holidayPayHint = null;
            try {
                $holidayPayHint = app(\App\Services\HolidayPaySuggestion::class)->suggest($payroll);
            } catch (\Throwable $e) {
                $holidayPayHint = null;
            }

            return view('payroll.edit', compact(
                'guard',
                'payroll',
                'slipExtraEarnings',
                'slipExtraDeductions',
                'editDisplay',
                'lateFineFromAttendance',
                'slipLateFineValue',
                'earlyCheckoutFineFromAttendance',
                'slipEarlyCheckoutFineValue',
                'holidayPayHint'
            ))->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        if (\Auth::user()->can('edit payroll')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'guard_id' => 'required',
                    'start_date' => 'required',
                    'end_date' => 'required',
                    'status' => 'required|in:Paid,Unpaid',
                    'slip_position_allowance' => 'nullable|numeric|min:0',
                    'slip_holiday_pay' => 'nullable|numeric|min:0',
                    'slip_welfare' => 'nullable|numeric|min:0',
                    'slip_bonus' => 'nullable|numeric|min:0',
                    'slip_night_shift_allowance' => 'nullable|numeric|min:0',
                    'slip_diligence_allowance' => 'nullable|numeric|min:0',
                    'slip_travel_allowance' => 'nullable|numeric|min:0',
                    'slip_absence_deduction' => 'nullable|numeric|min:0',
                    'slip_late_fine_deduction' => 'nullable|numeric|min:0',
                    'slip_early_checkout_fine_deduction' => 'nullable|numeric|min:0',
                    'slip_housing_deduction' => 'nullable|numeric|min:0',
                    'slip_loan_deduction' => 'nullable|numeric|min:0',
                    'slip_ytd_provident_fund' => 'nullable|numeric|min:0',
                    'slip_extra_earnings' => 'nullable|array',
                    'slip_extra_earnings.*.label' => 'nullable|string|max:500',
                    'slip_extra_earnings.*.amount' => 'nullable|numeric|min:0',
                    'slip_extra_deductions' => 'nullable|array',
                    'slip_extra_deductions.*.label' => 'nullable|string|max:500',
                    'slip_extra_deductions.*.amount' => 'nullable|numeric|min:0',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->back()->with('error', $messages->first());
            }
            $id = decrypt($id);
            $PayRoll = PayRoll::findOrFail($id);
            if (($PayRoll->payroll_kind ?? 'guard') === 'user') {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
            $origGuardId = (int) $PayRoll->guard_id;
            $origEndDate = (string) $PayRoll->end_date;
            $tenantId = (int) $PayRoll->parent_id;
            $PayRoll->start_date = $request->start_date;
            $PayRoll->end_date = $request->end_date;
            $PayRoll->guard_id = $request->guard_id;
            $PayRoll->status = $request->status;
            $PayRoll->payment_date = $this->guardPayrollPaymentDateService->resolvePaymentDateForPeriod($request->end_date);
            $PayRoll->slip_position_allowance = $request->input('slip_position_allowance', 0);
            $PayRoll->slip_holiday_pay = $request->input('slip_holiday_pay', 0);
            $PayRoll->slip_welfare = $request->input('slip_welfare', 0);
            $PayRoll->slip_bonus = $request->input('slip_bonus', 0);
            $PayRoll->slip_night_shift_allowance = $request->input('slip_night_shift_allowance', 0);
            $PayRoll->slip_diligence_allowance = $request->input('slip_diligence_allowance', 0);
            $PayRoll->slip_travel_allowance = $request->input('slip_travel_allowance', 0);
            $PayRoll->slip_absence_deduction = $request->input('slip_absence_deduction', 0);
            $PayRoll->slip_late_fine_deduction = $request->input('slip_late_fine_deduction', 0);
            $PayRoll->slip_early_checkout_fine_deduction = $request->input('slip_early_checkout_fine_deduction', 0);
            $PayRoll->slip_housing_deduction = $request->input('slip_housing_deduction', 0);
            $PayRoll->slip_loan_deduction = $request->input('slip_loan_deduction', 0);
            $PayRoll->slip_ytd_provident_fund = $request->input('slip_ytd_provident_fund') !== null && $request->input('slip_ytd_provident_fund') !== ''
                ? $request->input('slip_ytd_provident_fund')
                : null;
            $PayRoll->slip_extra_earnings = $this->guardPayrollSlipManualLinesService->normalizeLineInput(
                $request->input('slip_extra_earnings')
            );
            $PayRoll->slip_extra_deductions = $this->guardPayrollSlipManualLinesService->normalizeLineInput(
                $request->input('slip_extra_deductions')
            );
            $PayRoll->save();
            $PayRoll = $this->guardPayrollRecalculateService->refreshNetSalaryAndYearToDate($PayRoll);

            $origYear = (int) Carbon::parse($origEndDate)->year;
            $newGuardId = (int) $PayRoll->guard_id;
            $newYear = (int) Carbon::parse((string) $PayRoll->end_date)->year;
            if ($origGuardId !== $newGuardId || $origYear !== $newYear) {
                $this->guardPayrollYtdAccumulatorService->syncYearToDateTotals($tenantId, $origGuardId, $origYear);
            }

            return redirect()
                ->route('payroll.show', encrypt($PayRoll->id))
                ->with('success', __('Payroll Updated Successfully.'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  string  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        if (\Auth::user()->can('delete payroll')) {
            $id = decrypt($id);
            $payRoll = PayRoll::findOrFail($id);
            if (($payRoll->payroll_kind ?? 'guard') === 'user') {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
            $tenantId = (int) $payRoll->parent_id;
            $deletedGuardId = (int) $payRoll->guard_id;
            $deletedYear = (int) Carbon::parse((string) $payRoll->end_date)->year;
            $this->payRollService->deletePayrollWithLinkedRows($payRoll);
            $this->guardPayrollYtdAccumulatorService->syncYearToDateTotals($tenantId, $deletedGuardId, $deletedYear);

            return redirect()->back()->with('success', __('ซ่อนรายการเงินเดือนจากหน้าเว็บแล้ว (ข้อมูลยังอยู่ในระบบ)'));
        } else {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
    }

    public function bulkDestroy(Request $request)
    {
        if (! \Auth::user()->can('delete payroll')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make($request->all(), [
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
            } catch (\Throwable) {
                return redirect()->back()->with('error', __('Something went wrong.'));
            }
        }

        $ids = array_values(array_unique(array_filter($ids, fn (int $id) => $id > 0)));
        if ($ids === []) {
            return redirect()->back()->with('error', __('ไม่พบรายการที่เลือกสำหรับลบ'));
        }

        $tenantId = parentId();
        $payRolls = PayRoll::query()
            ->where('parent_id', $tenantId)
            ->whereIn('id', $ids)
            ->where(function ($q): void {
                $q->where('payroll_kind', 'guard')->orWhereNull('payroll_kind');
            })
            ->get();

        if ($payRolls->isEmpty()) {
            return redirect()->back()->with('error', __('ไม่พบรายการที่เลือกสำหรับลบ'));
        }

        $ytdKeys = [];
        $deleted = 0;

        foreach ($payRolls as $payRoll) {
            $guardId = (int) $payRoll->guard_id;
            $year = (int) Carbon::parse((string) $payRoll->end_date)->year;
            $ytdKeys[$guardId.'|'.$year] = [$guardId, $year];
            $this->payRollService->deletePayrollWithLinkedRows($payRoll);
            $deleted++;
        }

        foreach ($ytdKeys as [$guardId, $year]) {
            $this->guardPayrollYtdAccumulatorService->syncYearToDateTotals($tenantId, $guardId, $year);
        }

        return redirect()->back()->with('success', __('ซ่อนรายการเงินเดือนจากหน้าเว็บแล้ว :count รายการ (ข้อมูลยังอยู่ในระบบ)', ['count' => $deleted]));
    }
}
