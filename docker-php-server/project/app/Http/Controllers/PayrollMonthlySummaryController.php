<?php

namespace App\Http\Controllers;

use App\Exports\GuardPayrollIndexExport;
use App\Exports\PayrollMonthlySummaryExport;
use App\Models\GuardType;
use App\Models\User;
use App\Services\GuardPayrollIndexExportService;
use App\Services\PayrollMonthlySummaryExportService;
use App\Services\PayrollMonthlySummaryService;
use App\Services\UserPayrollService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Maatwebsite\Excel\Facades\Excel;

class PayrollMonthlySummaryController extends Controller
{
    public function __construct(
        protected PayrollMonthlySummaryService $monthlySummaryService,
        protected GuardPayrollIndexExportService $guardPayrollIndexExportService,
        protected PayrollMonthlySummaryExportService $monthlySummaryExportService,
        protected UserPayrollService $userPayrollService,
    ) {
    }

    public function index(Request $request)
    {
        $canGuard = \Auth::user()->can('manage payroll');
        $canUser = \Auth::user()->can('manage user payroll');

        if (! $canGuard && ! $canUser) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $requestedKind = $request->input('payroll_kind');
        if ($requestedKind === null && $canUser && ! $canGuard) {
            $payrollKind = PayrollMonthlySummaryService::KIND_USER;
        } elseif ($requestedKind === null && $canGuard) {
            $payrollKind = PayrollMonthlySummaryService::KIND_GUARD;
        } else {
            $payrollKind = PayrollMonthlySummaryService::normalizeKind($requestedKind);
        }

        if ($payrollKind === PayrollMonthlySummaryService::KIND_USER && ! $canUser) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if ($payrollKind === PayrollMonthlySummaryService::KIND_GUARD && ! $canGuard) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'guard_id' => ['nullable', 'integer'],
            'guard_type' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'salary_month' => ['nullable', 'date_format:Y-m'],
            'payroll_kind' => ['nullable', 'in:guard,user'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        $salaryMonth = $validated['salary_month'] ?? now()->format('Y-m');
        $filters = array_filter([
            'guard_id' => ! empty($validated['guard_id']) ? (int) $validated['guard_id'] : null,
            'guard_type' => ! empty($validated['guard_type']) ? (int) $validated['guard_type'] : null,
            'user_id' => ! empty($validated['user_id']) ? (int) $validated['user_id'] : null,
        ], fn ($v) => $v !== null);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $allRows = $this->monthlySummaryService->listRowsForMonth(parentId(), $salaryMonth, $payrollKind, $filters);
        $totalNet = (float) $allRows->sum(fn ($row) => (float) ($row['net_salary'] ?? 0));
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $rows = new LengthAwarePaginator(
            $allRows->forPage($currentPage, $perPage)->values(),
            $allRows->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $guardType = GuardType::where('parent_id', parentId())->get()->pluck('name', 'id');
        $guardType->prepend(__('Select Guard Type'), '');
        $guard = User::where('parent_id', parentId())->where('type', 'security guard')->get()->pluck('name', 'id');
        $guard->prepend(__('Select Guard'), '');

        $staff = $this->userPayrollService->staffUsersForSelect(parentId());

        return view('payroll.monthly-summary', compact(
            'rows',
            'salaryMonth',
            'guardType',
            'guard',
            'staff',
            'totalNet',
            'filters',
            'payrollKind',
            'canGuard',
            'canUser'
        ));
    }

    public function exportExcel(Request $request)
    {
        $canGuard = \Auth::user()->can('manage payroll');
        $canUser = \Auth::user()->can('manage user payroll');

        if (! $canGuard && ! $canUser) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $requestedKind = $request->input('payroll_kind');
        if ($requestedKind === null && $canUser && ! $canGuard) {
            $payrollKind = PayrollMonthlySummaryService::KIND_USER;
        } elseif ($requestedKind === null && $canGuard) {
            $payrollKind = PayrollMonthlySummaryService::KIND_GUARD;
        } else {
            $payrollKind = PayrollMonthlySummaryService::normalizeKind($requestedKind);
        }

        if ($payrollKind === PayrollMonthlySummaryService::KIND_USER && ! $canUser) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }
        if ($payrollKind === PayrollMonthlySummaryService::KIND_GUARD && ! $canGuard) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'guard_id' => ['nullable', 'integer'],
            'guard_type' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'salary_month' => ['nullable', 'date_format:Y-m'],
            'payroll_kind' => ['nullable', 'in:guard,user'],
        ]);

        $salaryMonth = $validated['salary_month'] ?? now()->format('Y-m');
        $filters = array_filter([
            'salary_month' => $salaryMonth,
            'payroll_kind' => $payrollKind,
            'guard_id' => ! empty($validated['guard_id']) ? (int) $validated['guard_id'] : null,
            'guard_type' => ! empty($validated['guard_type']) ? (int) $validated['guard_type'] : null,
            'user_id' => ! empty($validated['user_id']) ? (int) $validated['user_id'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        $rows = $this->monthlySummaryService->listRowsForMonth(parentId(), $salaryMonth, $payrollKind, $filters);
        $titleLine = __('payroll.monthly_summary.title');
        $filterLine = PayrollMonthlySummaryExportService::filterSummaryLine($filters, $payrollKind);
        $filename = 'payroll_monthly_summary_'.$payrollKind.'_'.$salaryMonth.'_'.date('Y-m-d_His').'.xlsx';

        if ($payrollKind === PayrollMonthlySummaryService::KIND_GUARD) {
            $payload = $this->guardPayrollIndexExportService->buildExportPayloadFromMonthlySummaries(
                $rows,
                $this->monthlySummaryService,
                parentId(),
                $salaryMonth
            );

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

        $payload = $this->monthlySummaryExportService->buildExportPayload($rows, $payrollKind);

        return Excel::download(
            new PayrollMonthlySummaryExport(
                collect($payload['rows']),
                $payload['totals'],
                $titleLine,
                $filterLine
            ),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function show(Request $request, string $employeeId, string $salaryMonth)
    {
        $payrollKind = PayrollMonthlySummaryService::normalizeKind($request->input('payroll_kind'));

        if ($payrollKind === PayrollMonthlySummaryService::KIND_USER) {
            if (! \Auth::user()->can('show user payroll') && ! \Auth::user()->can('manage user payroll')) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }
        } elseif (! \Auth::user()->can('show payroll') && ! \Auth::user()->can('manage payroll')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        if (! preg_match('/^\d{4}-\d{2}$/', $salaryMonth)) {
            return redirect()->route('payroll-monthly-summary.index')->with('error', __('Invalid month.'));
        }

        try {
            $employeeUserId = (int) decrypt($employeeId);
        } catch (\Throwable) {
            return redirect()->route('payroll-monthly-summary.index')->with('error', __('Permission Denied.'));
        }

        $summary = $this->monthlySummaryService->buildMonthlySummary(parentId(), $employeeUserId, $salaryMonth, $payrollKind);
        if ($summary['slip'] === null) {
            return redirect()
                ->route('payroll-monthly-summary.index', [
                    'salary_month' => $salaryMonth,
                    'payroll_kind' => $payrollKind,
                ])
                ->with('error', __('payroll.monthly_summary.no_payroll'));
        }

        $slip = $summary['slip'];
        $slip['warnings'] = $summary['warnings'];

        return view('payroll.monthly-summary-show', [
            'slip' => $slip,
            'salaryMonth' => $salaryMonth,
            'employeeUserId' => $employeeUserId,
            'payrollKind' => $payrollKind,
        ]);
    }
}
