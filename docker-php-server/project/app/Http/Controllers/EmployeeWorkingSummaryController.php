<?php

namespace App\Http\Controllers;

use App\Exports\EmployeeWorkingSummaryReportExport;
use App\Models\EmployeeWorkingSummary;
use App\Models\User;
use App\Services\EmployeeWorkingSummaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EmployeeWorkingSummaryController extends Controller
{
    public function __construct(
        protected EmployeeWorkingSummaryService $service,
    ) {
    }

    public function report(Request $request): View|RedirectResponse
    {
        if (! \Auth::user()->can('manage employee working summary')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $this->validateReportRequest($request);
        $report = $request->boolean('run')
            ? $this->makeReport($request, parentId(), $validated)
            : $this->service->emptyReportShell(
                (int) ($validated['period_month'] ?? now()->month),
                (int) ($validated['period_year_be'] ?? (now()->year + 543)),
                $validated['period_half'] ?? (now()->day > 15 ? EmployeeWorkingSummary::PERIOD_SECOND : EmployeeWorkingSummary::PERIOD_FIRST),
                $validated['period_scope'] ?? EmployeeWorkingSummary::PERIOD_SCOPE_HALF,
                $validated['report_view'] ?? EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE,
                $validated['range_start'] ?? null,
                $validated['range_end'] ?? null,
            );

        $pid = parentId();
        $clients = User::query()->where('parent_id', $pid)->where('type', 'client')->orderBy('name')->get(['id', 'name']);
        $guards = User::query()->where('parent_id', $pid)->where('type', 'security guard')->orderBy('name')->get(['id', 'name']);

        $periodMonth = (int) ($validated['period_month'] ?? now()->month);
        $periodYearBe = (int) ($validated['period_year_be'] ?? (now()->year + 543));
        $periodHalf = $validated['period_half'] ?? (now()->day > 15 ? EmployeeWorkingSummary::PERIOD_SECOND : EmployeeWorkingSummary::PERIOD_FIRST);
        $periodScope = $validated['period_scope'] ?? EmployeeWorkingSummary::PERIOD_SCOPE_HALF;
        $reportView = $validated['report_view'] ?? EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE;

        return view('summary-of-working.report', compact(
            'report',
            'periodMonth',
            'periodYearBe',
            'periodHalf',
            'periodScope',
            'reportView',
            'clients',
            'guards',
        ));
    }

    public function exportExcel(Request $request): BinaryFileResponse|RedirectResponse
    {
        if (! \Auth::user()->can('manage employee working summary')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $this->validateReportRequest($request);
        $report = $this->makeReport($request, parentId(), $validated);

        $filename = 'employee-working-summary-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(
            new EmployeeWorkingSummaryReportExport($report),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateReportRequest(Request $request): array
    {
        return $request->validate([
            'period_month' => 'nullable|integer|min:1|max:12',
            'period_year_be' => 'nullable|integer|min:2460|max:2700',
            'period_half' => 'nullable|in:first,second',
            'period_scope' => 'nullable|in:half,month,year,range',
            'report_view' => 'nullable|in:employee,day,month,year,unit',
            'range_start' => 'nullable|required_if:period_scope,range|date',
            'range_end' => 'nullable|required_if:period_scope,range|date|after_or_equal:range_start',
            'guard_user_id' => 'nullable|integer|exists:users,id',
            'client_id' => 'nullable|integer|exists:users,id',
            'min_total_days' => 'nullable|numeric|min:0',
            'max_total_days' => 'nullable|numeric|min:0',
            'row_remarks' => 'nullable|array',
            'row_remarks.*' => 'nullable|string|max:500',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function makeReport(Request $request, int $parentId, array $validated): array
    {
        $periodMonth = (int) ($validated['period_month'] ?? now()->month);
        $periodYearBe = (int) ($validated['period_year_be'] ?? (now()->year + 543));
        $periodHalf = $validated['period_half'] ?? (now()->day > 15 ? EmployeeWorkingSummary::PERIOD_SECOND : EmployeeWorkingSummary::PERIOD_FIRST);
        $periodScope = $validated['period_scope'] ?? EmployeeWorkingSummary::PERIOD_SCOPE_HALF;
        $reportView = $validated['report_view'] ?? EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE;

        $filters = [
            'guard_user_id' => $validated['guard_user_id'] ?? null,
            'client_id' => $validated['client_id'] ?? null,
            'min_total_days' => $validated['min_total_days'] ?? null,
            'max_total_days' => $validated['max_total_days'] ?? null,
            'period_scope' => $periodScope,
            'report_view' => $reportView,
            'range_start' => $validated['range_start'] ?? null,
            'range_end' => $validated['range_end'] ?? null,
        ];

        $footerOverrides = $this->service->footerOverridesFromReportInput(
            $request->all(),
            $parentId,
            $periodMonth,
            $periodYearBe,
            $periodHalf,
            $filters
        );

        return $this->service->buildReport($parentId, $periodMonth, $periodYearBe, $periodHalf, $filters, $footerOverrides);
    }
}
