<?php

namespace App\Http\Controllers;

use App\Models\PayRoll;
use App\Services\PayRollService;
use App\Services\UserPayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class UserPayrollController extends Controller
{
    public function __construct(
        protected UserPayrollService $userPayrollService,
        protected PayRollService $payRollService
    ) {
    }

    public function index(Request $request)
    {
        if (! $this->canManageUserPayroll()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:Paid,Unpaid'],
            'salary_month' => ['nullable', 'date_format:Y-m'],
            'period_scope' => ['nullable', 'in:month,first,second,period_26_25'],
        ]);

        $filters = $this->payRollService->normalizeUserIndexFilters($validated);
        $staff = $this->userPayrollService->staffUsersForSelect(parentId());
        $PayRolls = $this->userPayrollService->payRollsForParent(parentId(), $filters);
        $payrollsTotalSalary = $this->payRollService->sumSalaryForUserPayrollIndex(parentId(), $filters);

        return view('user_payroll.index', compact('staff', 'PayRolls', 'payrollsTotalSalary'));
    }

    public function store(Request $request)
    {
        if (! $this->canGenerateUserPayroll()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $isIndividual = $request->generate_mode === 'individual';
        if ($isIndividual) {
            $validator = \Validator::make($request->all(), [
                'user_id' => 'required|exists:users,id',
            ]);
            if ($validator->fails()) {
                return redirect()->back()->with('error', $validator->getMessageBag()->first());
            }
        }

        $payrollTypeInput = $request->input('payroll_type', 'monthly');
        if (is_array($payrollTypeInput)) {
            $payrollTypeInput = (string) (end($payrollTypeInput) ?: 'monthly');
        }

        try {
            $result = $this->userPayrollService->generatePayrolls([
                'generate_mode' => $isIndividual ? 'individual' : 'all',
                'user_id' => $request->input('user_id'),
                'payroll_type' => $payrollTypeInput,
                'salary_month' => $request->input('salary_month'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ], parentId());
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', collect($e->errors())->flatten()->first());
        }

        if ($result['created'] === 0) {
            return redirect()->back()->with('error', __('No attendance or patrol visits available for payroll in this period.'));
        }

        $msg = __('Payroll Generated Successfully.').$result['notification_error'];

        return redirect()->back()->with('success', $msg);
    }

    public function show($id)
    {
        if (! $this->canShowUserPayroll()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $payroll = PayRoll::findOrFail($id);
        if (($payroll->payroll_kind ?? 'guard') !== 'user' || (int) $payroll->parent_id !== (int) parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        return view('user_payroll.show', compact('payroll'));
    }

    public function edit($id)
    {
        if (! $this->canEditUserPayroll()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $payroll = PayRoll::findOrFail($id);
        if (($payroll->payroll_kind ?? 'guard') !== 'user' || (int) $payroll->parent_id !== (int) parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $staff = $this->userPayrollService->staffUsersForSelect(parentId());

        $slipExtraEarnings = $this->userPayrollService->slipExtraEarningsForEdit($payroll);
        $slipExtraDeductions = $this->userPayrollService->slipExtraDeductionsForEdit($payroll);

        // TOR SYS-05.7: ค่าแนะนำค่าจ้างวันหยุดสำหรับงวดนี้ (แสดงเป็นคำใบ้ ไม่ทับค่าที่บันทึกไว้)
        $holidayPayHint = null;
        try {
            $holidayPayHint = app(\App\Services\HolidayPaySuggestion::class)->suggest($payroll);
        } catch (\Throwable $e) {
            $holidayPayHint = null;
        }

        return view('user_payroll.edit', compact('staff', 'payroll', 'slipExtraEarnings', 'slipExtraDeductions', 'holidayPayHint'));
    }

    public function update(Request $request, $id)
    {
        if (! $this->canEditUserPayroll()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validator = \Validator::make(
            $request->all(),
            array_merge([
                'user_id' => 'required|exists:users,id',
                'start_date' => 'required',
                'end_date' => 'required',
                'status' => 'required|in:Paid,Unpaid',
            ], $this->userPayrollService->slipUpdateValidationRules())
        );
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $id = decrypt($id);
        $payRoll = PayRoll::findOrFail($id);
        if (($payRoll->payroll_kind ?? 'guard') !== 'user' || (int) $payRoll->parent_id !== (int) parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        try {
            $this->userPayrollService->assertStaffUser(parentId(), (int) $request->user_id);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', collect($e->errors())->flatten()->first());
        }

        $payRoll->start_date = $request->start_date;
        $payRoll->end_date = $request->end_date;
        $payRoll->guard_id = $request->user_id;
        $payRoll->status = $request->status;
        $this->userPayrollService->applySlipFieldsFromRequest($payRoll, $request->all());
        $payRoll->salary = $this->userPayrollService->recalculateNetSalary($payRoll);
        $payRoll->save();

        return redirect()->back()->with('success', __('Payroll Updated Successfully.'));
    }

    public function destroy($id)
    {
        if (! $this->canDeleteUserPayroll()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $id = decrypt($id);
        $payRoll = PayRoll::findOrFail($id);
        if (($payRoll->payroll_kind ?? 'guard') !== 'user' || (int) $payRoll->parent_id !== (int) parentId()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $this->payRollService->deletePayrollWithLinkedRows($payRoll);

        return redirect()->back()->with('success', __('payroll successfully deleted.'));
    }

    /** สิทธิ์ user payroll ใหม่ หรือ user time attendance เดิม (backward compatible) */
    protected function canManageUserPayroll(): bool
    {
        $u = Auth::user();

        return $u && ($u->can('manage user payroll') || $u->can('manage user time attendance'));
    }

    protected function canGenerateUserPayroll(): bool
    {
        $u = Auth::user();

        return $u && ($u->can('generate user payroll') || $u->can('manage user payroll') || $u->can('manage user time attendance'));
    }

    protected function canShowUserPayroll(): bool
    {
        $u = Auth::user();

        return $u && ($u->can('show user payroll') || $u->can('show user time attendance'));
    }

    protected function canEditUserPayroll(): bool
    {
        $u = Auth::user();

        return $u && ($u->can('edit user payroll') || $u->can('edit user time attendance'));
    }

    protected function canDeleteUserPayroll(): bool
    {
        $u = Auth::user();

        return $u && ($u->can('delete user payroll') || $u->can('delete user time attendance'));
    }
}
