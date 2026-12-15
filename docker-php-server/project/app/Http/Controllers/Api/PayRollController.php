<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcceptTheDebt;
use App\Models\AcceptTheDebtInstallment;
use App\Models\Attendance;
use App\Models\Guard;
use App\Models\GuardType;
use App\Models\Notification;
use App\Models\PayRoll;
use App\Models\User;
use App\Models\WithdrawMoney;
use App\Services\GuardPayrollGenerationService;
use App\Services\GuardPayrollNetSalaryService;
use App\Services\GuardPayrollPaymentDateService;
use App\Services\GuardPayrollThaiSlipPayloadService;
use App\Services\GuardPayrollYtdAccumulatorService;
use App\Services\PatrolWorkService;
use App\Services\PayRollService;
use App\Services\Pnd3Service;
use App\Services\StockRequisitionPayrollDeductionService;
use App\Services\UserPayrollService;
use App\Services\UserPayrollThaiSlipPayloadService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PayRollController extends Controller
{
    public function __construct(
        protected PayRollService $payRollService,
        protected PatrolWorkService $patrolWorkService,
        protected StockRequisitionPayrollDeductionService $stockRequisitionPayrollDeductionService,
        protected GuardPayrollNetSalaryService $guardPayrollNetSalaryService,
        protected GuardPayrollPaymentDateService $guardPayrollPaymentDateService,
        protected GuardPayrollYtdAccumulatorService $guardPayrollYtdAccumulatorService,
        protected GuardPayrollThaiSlipPayloadService $guardPayrollThaiSlipPayloadService,
        protected UserPayrollThaiSlipPayloadService $userPayrollThaiSlipPayloadService,
        protected UserPayrollService $userPayrollService,
        protected GuardPayrollGenerationService $guardPayrollGenerationService,
    ) {
    }

    /**
     * รายการใบ slip เงินเดือน (สำหรับ security guard - เฉพาะของตัวเอง)
     */
    public function history(Request $request)
    {
        $user = $request->user();

        $perPage = (int) $request->input('per_page', 10);
        $status = $request->input('status', '');

        if ($this->isGuardMobileUser($user)) {
            $query = PayRoll::where('guard_id', $user->id)
                ->where(function ($q) {
                    $q->where('payroll_kind', 'guard')->orWhereNull('payroll_kind');
                });
        } elseif ($this->isPatrolStaffUser($user)) {
            $query = PayRoll::where('guard_id', $user->id)
                ->where('payroll_kind', 'user');
        } else {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $query->orderBy('created_at', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        $paginated = $query->paginate($perPage);
        $prefix = payrollPrefix();

        $data = $paginated->map(function ($item) use ($prefix) {
            return [
                'id' => $item->id,
                'payroll_no' => $prefix . $item->payroll_id,
                'start_date' => $item->start_date ? \Carbon\Carbon::parse($item->start_date)->format('d/m/Y') : null,
                'end_date' => $item->end_date ? \Carbon\Carbon::parse($item->end_date)->format('d/m/Y') : null,
                'payment_date' => $item->payment_date ? \Carbon\Carbon::parse($item->payment_date)->format('d/m/Y') : null,
                'salary_month' => $item->salary_month,
                'salary' => (float) $item->salary,
                'status' => $item->status,
                'status_label' => $item->status === 'Paid' ? 'จ่ายแล้ว' : ($item->status === 'Unpaid' ? 'ยังไม่จ่าย' : $item->status),
                'created_at' => $item->created_at?->format('d/m/Y'),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * รายละเอียดใบ slip เงินเดือน
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        if ($this->isGuardMobileUser($user)) {
            $payroll = PayRoll::where('guard_id', $user->id)
                ->where(function ($q) {
                    $q->where('payroll_kind', 'guard')->orWhereNull('payroll_kind');
                })
                ->findOrFail($id);
        } elseif ($this->isPatrolStaffUser($user)) {
            $payroll = PayRoll::where('guard_id', $user->id)
                ->where('payroll_kind', 'user')
                ->findOrFail($id);
        } else {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $isUserPayroll = (($payroll->payroll_kind ?? 'guard') === 'user');
        if (!$isUserPayroll) {
            $tenantId = (int) $payroll->parent_id;
            $payroll->loadMissing([
                'UserData.guards.types',
                'UserData.latestSchedulingAsGuard' => static function ($q) use ($tenantId): void {
                    $q->where('schedulings.parent_id', $tenantId);
                },
                'UserData.latestSchedulingAsGuard.clients:id,name',
            ]);
        }

        $userData = $payroll->UserData;
        $guard = $userData?->guards;
        $salaryData = $payroll->SalaryData();
        $withdrawData = $payroll->getWithdrawDeductions();
        $acceptTheDebtData = $payroll->getAcceptTheDebtDeductions();
        $stockRequisitionData = $payroll->getStockRequisitionDeductions();

        $grossSalary = (float) preg_replace('/[^0-9.]/', '', $salaryData['total_salary'] ?? '0');
        $otPay = (float) ($salaryData['ot_pay'] ?? 0);
        $totalLateFine = (float) ($salaryData['total_late_fine'] ?? 0);
        if ($isUserPayroll) {
            $deductWithholdingTax = (bool) ($userData->deduct_withholding_tax ?? false);
            $deductSocialSecurity = (bool) ($userData->deduct_social_security ?? false);
        } else {
            $deductWithholdingTax = (bool) optional($guard)->deduct_withholding_tax;
            $deductSocialSecurity = (bool) optional($guard)->deduct_social_security;
        }
        if ($isUserPayroll) {
            $taxableBase = max(0, $grossSalary + $otPay - $totalLateFine);
            $withheldTax = $deductWithholdingTax ? round($taxableBase * (Pnd3Service::WITHHOLDING_RATE / 100), 2) : 0;
            $socialSecurity = 0;
            if ($deductSocialSecurity) {
                $socialSecurityBase = max(0, $grossSalary - $totalLateFine);
                if ($socialSecurityBase <= 1650) {
                    $socialSecurity = 83;
                } elseif ($socialSecurityBase >= 17500) {
                    $socialSecurity = 875;
                } else {
                    $socialSecurity = round($socialSecurityBase * 0.05, 2);
                }
            }
        } else {
            $withheldTax = $deductWithholdingTax ? (float) ($salaryData['withholding_tax'] ?? 0) : 0.0;
            $socialSecurity = $deductSocialSecurity ? (float) ($salaryData['social_security'] ?? 0) : 0.0;
        }

        $guardDetail = [
            'name' => $userData?->name ?? '-',
            'type' => $isUserPayroll ? ($userData->type ?? '-') : (optional($guard?->types)->name ?? '-'),
            'email' => $userData?->email ?? '-',
            'phone_number' => $userData?->phone_number ?? '-',
            'city' => $guard?->city ?? '-',
            'state' => $guard?->state ?? '-',
            'country' => $guard?->country ?? '-',
        ];

        $thaiSlip = $isUserPayroll
            ? $this->userPayrollThaiSlipPayloadService->build(
                $payroll,
                $salaryData,
                $grossSalary,
                $otPay,
                $totalLateFine,
                $withheldTax,
                $socialSecurity,
                $deductWithholdingTax,
                $deductSocialSecurity,
                $withdrawData,
                $acceptTheDebtData,
                $stockRequisitionData
            )
            : $this->guardPayrollThaiSlipPayloadService->build(
                $payroll,
                $salaryData,
                $grossSalary,
                $otPay,
                $totalLateFine,
                $withheldTax,
                $socialSecurity,
                $deductWithholdingTax,
                $deductSocialSecurity,
                $withdrawData,
                $acceptTheDebtData,
                $stockRequisitionData
            );

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $payroll->id,
                'payroll_no' => payrollPrefix() . $payroll->payroll_id,
                'payroll_kind' => $payroll->payroll_kind ?? 'guard',
                'guard_detail' => $guardDetail,
                'created_at' => $payroll->created_at?->format('d/m/Y'),
                'start_date' => $payroll->start_date ? \Carbon\Carbon::parse($payroll->start_date)->format('d/m/Y') : null,
                'end_date' => $payroll->end_date ? \Carbon\Carbon::parse($payroll->end_date)->format('d/m/Y') : null,
                'total_hours' => $salaryData['time'] ?? '00:00',
                'total_minutes' => (float) ($salaryData['total_minutes'] ?? 0),
                'pay_per_hour' => $salaryData['PayPerHour'] ?? '0',
                'status' => $payroll->status,
                'status_label' => $payroll->status === 'Paid' ? 'จ่ายแล้ว' : ($payroll->status === 'Unpaid' ? 'ยังไม่จ่าย' : $payroll->status),
                'gross_salary' => $salaryData['total_salary'] ?? '0',
                'ot_time' => $salaryData['ot_time'] ?? '0 hr 0 min',
                'ot_pay' => $salaryData['ot_pay_formatted'] ?? '0',
                'total_ot_minutes' => $salaryData['total_ot_minutes'] ?? 0,
                'late_fine' => $salaryData['total_late_fine_formatted'] ?? '0',
                'total_late_fine' => $salaryData['total_late_fine'] ?? 0,
                'withdraw_deductions' => $withdrawData['items']->map(fn ($w) => [
                    'withdraw_date' => $w->withdraw_date?->format('d/m/Y'),
                    'amount' => (float) $w->amount,
                    'withdrawal_type' => $w->withdrawal_type,
                    'withdrawal_type_label' => WithdrawMoney::withdrawalTypeLabel($w->withdrawal_type),
                ])->values()->all(),
                'total_withdraw_deduction' => $withdrawData['total'],
                'accept_the_debt_deductions' => $acceptTheDebtData['items']->map(fn ($i) => [
                    'document_no' => $i->acceptTheDebt->document_no ?? '-',
                    'installment_date' => $i->installment_date?->format('d/m/Y'),
                    'amount' => (float) $i->amount,
                ])->values()->all(),
                'total_accept_the_debt_deduction' => $acceptTheDebtData['total'],
                'stock_requisition_deductions' => $stockRequisitionData['items']->map(fn ($sr) => [
                    'requisition_no' => $sr->requisition_no ?? '-',
                    'disbursed_at' => $sr->disbursed_at?->format('d/m/Y'),
                    'amount' => (float) ($sr->payroll_period_deduction ?? $sr->total_amount),
                ])->values()->all(),
                'total_stock_requisition_deduction' => $stockRequisitionData['total'],
                'withheld_tax' => $withheldTax,
                'social_security' => $socialSecurity,
                'total_salary' => $payroll->salary,
                'company_name' => getSettingsValByName('company_name') ?? '-',
                'company_phone' => getSettingsValByName('company_phone') ?? '-',
                'company_email' => getSettingsValByName('company_email') ?? '-',
                'attendance_raw_minutes' => (int) ($salaryData['attendance_raw_minutes'] ?? 0),
                'attendance_time' => $salaryData['attendance_time'] ?? '00:00',
                'patrol_raw_minutes' => (int) ($salaryData['patrol_raw_minutes'] ?? 0),
                'patrol_time' => $salaryData['patrol_time'] ?? '00:00',
                'work_days_count' => (float) ($salaryData['work_days_count'] ?? 0),
                'thai_slip' => $thaiSlip,
            ],
        ]);
    }

    private function isGuardMobileUser(User $user): bool
    {
        return $user->type === 'security guard' || $user->type === 'security_guard';
    }

    private function isPatrolStaffUser(User $user): bool
    {
        $parentId = (int) ($user->parent_id ?? 0);

        return $parentId > 0 && $this->patrolWorkService->isPatrolRoleUserForParent($parentId, (int) $user->id);
    }

    /**
     * รายการใบ slip เงินเดือนทั้งหมด (สำหรับ owner/manager)
     */
    public function managerList(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $perPage = (int) $request->input('per_page', 10);
        $status = $request->input('status', '');

        $query = PayRoll::with('UserData')
            ->where('parent_id', $pid)
            ->orderBy('created_at', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        $paginated = $query->paginate($perPage);
        $prefix = payrollPrefix();

        $data = $paginated->map(function ($item) use ($prefix) {
            $kind = $item->payroll_kind ?? 'guard';

            return [
                'id' => $item->id,
                'payroll_no' => $prefix . $item->payroll_id,
                'payroll_kind' => $kind,
                'payroll_kind_label' => $kind === 'user' ? 'พนักงาน' : 'รปภ.',
                'guard_name' => $item->UserData?->name ?? '-',
                'start_date' => $item->start_date ? \Carbon\Carbon::parse($item->start_date)->format('d/m/Y') : null,
                'end_date' => $item->end_date ? \Carbon\Carbon::parse($item->end_date)->format('d/m/Y') : null,
                'payment_date' => $item->payment_date ? \Carbon\Carbon::parse($item->payment_date)->format('d/m/Y') : null,
                'salary_month' => $item->salary_month,
                'salary' => (float) $item->salary,
                'status' => $item->status,
                'status_label' => $item->status === 'Paid' ? 'จ่ายแล้ว' : ($item->status === 'Unpaid' ? 'ยังไม่จ่าย' : $item->status),
                'created_at' => $item->created_at?->format('d/m/Y'),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'total_pages' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * รายละเอียดใบ slip เงินเดือน (สำหรับ owner/manager)
     */
    public function managerShow(Request $request, $id)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $payroll = PayRoll::where('parent_id', $pid)->findOrFail($id);

        $isUserPayroll = (($payroll->payroll_kind ?? 'guard') === 'user');
        if (!$isUserPayroll) {
            $tenantId = (int) $payroll->parent_id;
            $payroll->loadMissing([
                'UserData.guards.types',
                'UserData.latestSchedulingAsGuard' => static function ($q) use ($tenantId): void {
                    $q->where('schedulings.parent_id', $tenantId);
                },
                'UserData.latestSchedulingAsGuard.clients:id,name',
            ]);
        }

        $userData = $payroll->UserData;
        $guard = $userData?->guards;
        $salaryData = $payroll->SalaryData();
        $withdrawData = $payroll->getWithdrawDeductions();
        $acceptTheDebtData = $payroll->getAcceptTheDebtDeductions();
        $stockRequisitionData = $payroll->getStockRequisitionDeductions();

        $grossSalary = (float) preg_replace('/[^0-9.]/', '', $salaryData['total_salary'] ?? '0');
        $otPay = (float) ($salaryData['ot_pay'] ?? 0);
        $totalLateFine = (float) ($salaryData['total_late_fine'] ?? 0);
        if ($isUserPayroll) {
            $deductWithholdingTax = (bool) ($userData->deduct_withholding_tax ?? false);
            $deductSocialSecurity = (bool) ($userData->deduct_social_security ?? false);
        } else {
            $deductWithholdingTax = (bool) optional($guard)->deduct_withholding_tax;
            $deductSocialSecurity = (bool) optional($guard)->deduct_social_security;
        }
        if ($isUserPayroll) {
            $taxableBase = max(0, $grossSalary + $otPay - $totalLateFine);
            $withheldTax = $deductWithholdingTax ? round($taxableBase * (Pnd3Service::WITHHOLDING_RATE / 100), 2) : 0;
            $socialSecurity = 0;
            if ($deductSocialSecurity) {
                $socialSecurityBase = max(0, $grossSalary - $totalLateFine);
                if ($socialSecurityBase <= 1650) {
                    $socialSecurity = 83;
                } elseif ($socialSecurityBase >= 17500) {
                    $socialSecurity = 875;
                } else {
                    $socialSecurity = round($socialSecurityBase * 0.05, 2);
                }
            }
        } else {
            $withheldTax = $deductWithholdingTax ? (float) ($salaryData['withholding_tax'] ?? 0) : 0.0;
            $socialSecurity = $deductSocialSecurity ? (float) ($salaryData['social_security'] ?? 0) : 0.0;
        }

        $guardDetail = [
            'name' => $userData?->name ?? '-',
            'type' => $isUserPayroll ? ($userData->type ?? '-') : (optional($guard?->types)->name ?? '-'),
            'email' => $userData?->email ?? '-',
            'phone_number' => $userData?->phone_number ?? '-',
            'city' => $guard?->city ?? '-',
            'state' => $guard?->state ?? '-',
            'country' => $guard?->country ?? '-',
        ];

        $thaiSlip = $isUserPayroll
            ? $this->userPayrollThaiSlipPayloadService->build(
                $payroll,
                $salaryData,
                $grossSalary,
                $otPay,
                $totalLateFine,
                $withheldTax,
                $socialSecurity,
                $deductWithholdingTax,
                $deductSocialSecurity,
                $withdrawData,
                $acceptTheDebtData,
                $stockRequisitionData
            )
            : $this->guardPayrollThaiSlipPayloadService->build(
                $payroll,
                $salaryData,
                $grossSalary,
                $otPay,
                $totalLateFine,
                $withheldTax,
                $socialSecurity,
                $deductWithholdingTax,
                $deductSocialSecurity,
                $withdrawData,
                $acceptTheDebtData,
                $stockRequisitionData
            );

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $payroll->id,
                'payroll_no' => payrollPrefix() . $payroll->payroll_id,
                'payroll_kind' => $payroll->payroll_kind ?? 'guard',
                'guard_detail' => $guardDetail,
                'created_at' => $payroll->created_at?->format('d/m/Y'),
                'start_date' => $payroll->start_date ? \Carbon\Carbon::parse($payroll->start_date)->format('d/m/Y') : null,
                'end_date' => $payroll->end_date ? \Carbon\Carbon::parse($payroll->end_date)->format('d/m/Y') : null,
                'total_hours' => $salaryData['time'] ?? '00:00',
                'total_minutes' => (float) ($salaryData['total_minutes'] ?? 0),
                'pay_per_hour' => $salaryData['PayPerHour'] ?? '0',
                'status' => $payroll->status,
                'status_label' => $payroll->status === 'Paid' ? 'จ่ายแล้ว' : ($payroll->status === 'Unpaid' ? 'ยังไม่จ่าย' : $payroll->status),
                'gross_salary' => $salaryData['total_salary'] ?? '0',
                'ot_time' => $salaryData['ot_time'] ?? '0 hr 0 min',
                'ot_pay' => $salaryData['ot_pay_formatted'] ?? '0',
                'total_ot_minutes' => $salaryData['total_ot_minutes'] ?? 0,
                'late_fine' => $salaryData['total_late_fine_formatted'] ?? '0',
                'total_late_fine' => $salaryData['total_late_fine'] ?? 0,
                'withdraw_deductions' => $withdrawData['items']->map(fn ($w) => [
                    'withdraw_date' => $w->withdraw_date?->format('d/m/Y'),
                    'amount' => (float) $w->amount,
                    'withdrawal_type' => $w->withdrawal_type,
                    'withdrawal_type_label' => WithdrawMoney::withdrawalTypeLabel($w->withdrawal_type),
                ])->values()->all(),
                'total_withdraw_deduction' => $withdrawData['total'],
                'accept_the_debt_deductions' => $acceptTheDebtData['items']->map(fn ($i) => [
                    'document_no' => $i->acceptTheDebt->document_no ?? '-',
                    'installment_date' => $i->installment_date?->format('d/m/Y'),
                    'amount' => (float) $i->amount,
                ])->values()->all(),
                'total_accept_the_debt_deduction' => $acceptTheDebtData['total'],
                'stock_requisition_deductions' => $stockRequisitionData['items']->map(fn ($sr) => [
                    'requisition_no' => $sr->requisition_no ?? '-',
                    'disbursed_at' => $sr->disbursed_at?->format('d/m/Y'),
                    'amount' => (float) ($sr->payroll_period_deduction ?? $sr->total_amount),
                ])->values()->all(),
                'total_stock_requisition_deduction' => $stockRequisitionData['total'],
                'withheld_tax' => $withheldTax,
                'social_security' => $socialSecurity,
                'total_salary' => $payroll->salary,
                'company_name' => getSettingsValByName('company_name') ?? '-',
                'company_phone' => getSettingsValByName('company_phone') ?? '-',
                'company_email' => getSettingsValByName('company_email') ?? '-',
                'attendance_raw_minutes' => (int) ($salaryData['attendance_raw_minutes'] ?? 0),
                'attendance_time' => $salaryData['attendance_time'] ?? '00:00',
                'patrol_raw_minutes' => (int) ($salaryData['patrol_raw_minutes'] ?? 0),
                'patrol_time' => $salaryData['patrol_time'] ?? '00:00',
                'work_days_count' => (float) ($salaryData['work_days_count'] ?? 0),
                'thai_slip' => $thaiSlip,
            ],
        ]);
    }

    /**
     * ข้อมูลฟอร์มสร้าง Payroll (Guard Types สำหรับ owner/manager)
     */
    public function managerFormData(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $guardTypes = GuardType::where('parent_id', $pid)->orderBy('name')->get(['id', 'name']);

        $guardTypesList = collect([['id' => '', 'name' => 'เลือกประเภทพนักงาน (ทั้งหมด)']])
            ->merge($guardTypes->map(fn ($g) => ['id' => (string) $g->id, 'name' => $g->name]))
            ->values()
            ->all();

        $guards = User::where('parent_id', $pid)
            ->where('type', 'security guard')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($u) => ['id' => (string) $u->id, 'name' => $u->name])
            ->values()
            ->all();

        $staffUsers = $this->userPayrollService->staffUsersForSelect($pid)
            ->filter(fn ($name, $id) => (string) $id !== '')
            ->map(fn ($name, $id) => ['id' => (string) $id, 'name' => $name])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => [
                'guard_types' => $guardTypesList,
                'guards' => $guards,
                'staff_users' => $staffUsers,
            ],
        ]);
    }

    /**
     * สร้าง Payroll (Generate) สำหรับ owner/manager - เหมือน back office
     */
    public function managerStore(Request $request)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);

        if ($request->input('payroll_target') === 'user') {
            return $this->managerStoreUserPayroll($request, $pid);
        }

        $guardId = $request->input('guard_id');
        $guardType = $request->input('guard_type');
        $generateMode = $request->input('generate_mode');
        $payrollType = $request->input('payroll_type', 'monthly');
        $salaryMonth = $request->input('salary_month');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if (!$startDate || !$endDate) {
            return response()->json(['success' => false, 'message' => 'กรุณาระบุ start_date และ end_date'], 422);
        }

        $startDate = Carbon::parse((string) $startDate)->format('Y-m-d');
        $endDate = Carbon::parse((string) $endDate)->format('Y-m-d');

        if ($generateMode === 'individual') {
            if (empty($guardId)) {
                return response()->json(['success' => false, 'message' => 'กรุณาเลือกพนักงานเมื่อเลือกรายบุคคล'], 422);
            }
        }

        $guardQuery = Guard::where('parent_id', $pid);
        if (!empty($guardId)) {
            $guardQuery->where('user_id', $guardId);
        } elseif (!empty($guardType)) {
            $guardQuery->where('guard_type', $guardType);
        }
        $guardIds = $guardQuery->pluck('user_id')->map(fn ($id) => (int) $id)->values()->all();

        if ($guardIds === []) {
            return response()->json(['success' => false, 'message' => 'ไม่พบพนักงานในเงื่อนไขที่เลือก'], 422);
        }

        $result = $this->guardPayrollGenerationService->generateForGuards(
            (int) $pid,
            $guardIds,
            $startDate,
            $endDate,
            (string) $payrollType,
            $salaryMonth,
        );

        if ($result['created_count'] === 0) {
            return response()->json(['success' => false, 'message' => 'ไม่พบ Attendance ในช่วงวันที่ที่เลือก (หรือสร้าง Payroll ไปแล้ว)'], 422);
        }

        $message = "ประมวลผล Payroll เรียบร้อยแล้ว {$result['created_count']} รายการ";
        if ($result['notification_skipped']) {
            $message .= ' (ข้ามแจ้งเตือนอีเมล/SMS ในโหมดหลายคนเพื่อป้องกัน timeout)';
        }
        if ($result['error_message'] !== '') {
            $message .= ' ('.$result['error_message'].')';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => ['created_count' => $result['created_count']],
        ]);
    }

    /**
     * เปลี่ยนสถานะ Payroll (สำหรับ owner/manager)
     */
    public function managerUpdateStatus(Request $request, $id)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $status = $request->input('status');
        if (!in_array($status, ['Paid', 'Unpaid'])) {
            return response()->json(['success' => false, 'message' => 'สถานะไม่ถูกต้อง (ต้องเป็น Paid หรือ Unpaid)'], 422);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $payroll = PayRoll::where('parent_id', $pid)->findOrFail($id);
        $payroll->status = $status;
        $payroll->save();

        return response()->json([
            'success' => true,
            'message' => 'เปลี่ยนสถานะเรียบร้อยแล้ว',
            'data' => ['status' => $payroll->status],
        ]);
    }

    /**
     * อัปเดตรายการรับ/หักบนสลิป (payroll_kind = user)
     */
    public function managerUpdateSlip(Request $request, $id)
    {
        $user = $request->user();
        if (!in_array($user->type, ['owner', 'manager'])) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $validator = \Validator::make($request->all(), $this->userPayrollService->slipUpdateValidationRules());
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $pid = $user->type === 'owner' ? $user->id : ($user->parent_id ?? $user->id);
        $payroll = PayRoll::where('parent_id', $pid)->findOrFail($id);
        if (($payroll->payroll_kind ?? 'guard') !== 'user') {
            return response()->json(['success' => false, 'message' => 'รายการนี้ไม่ใช่บัญชีเงินเดือนพนักงาน'], 422);
        }

        $this->userPayrollService->applySlipFieldsFromRequest($payroll, $request->all());
        $payroll->salary = $this->userPayrollService->recalculateNetSalary($payroll);
        $payroll->save();

        return response()->json([
            'success' => true,
            'message' => 'บันทึกรายการสลิปเรียบร้อยแล้ว',
            'data' => ['salary' => (float) $payroll->salary],
        ]);
    }

    private function managerStoreUserPayroll(Request $request, int $pid)
    {
        $generateMode = $request->input('generate_mode');
        $userId = $request->input('user_id') ?: $request->input('guard_id');

        try {
            $result = $this->userPayrollService->generatePayrolls([
                'generate_mode' => $generateMode === 'individual' ? 'individual' : 'all',
                'user_id' => $userId,
                'payroll_type' => $request->input('payroll_type', 'monthly'),
                'salary_month' => $request->input('salary_month'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ], $pid);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        if ($result['created'] === 0) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบการลงเวลาหรืองานตรวจในช่วงวันที่ที่เลือก',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'สร้าง Payroll พนักงานเรียบร้อยแล้ว '.$result['created'].' รายการ'.$result['notification_error'],
            'data' => ['created_count' => $result['created']],
        ]);
    }
}
