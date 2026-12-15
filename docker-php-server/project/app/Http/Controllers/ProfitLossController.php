<?php

namespace App\Http\Controllers;

use App\Exports\ProfitLossExport;
use App\Services\ProfitLossReportExportService;
use App\Services\ProfitLossService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ProfitLossController extends Controller
{
    public function __construct(
        protected ProfitLossService $profitLossService,
        protected ProfitLossReportExportService $profitLossReportExportService
    ) {
    }

    public function index(Request $request)
    {
        if (! \Auth::user()->can('profit loss report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        [$month, $year] = $this->resolveMonthYear($request);
        $parentId = parentId();
        $report = $this->profitLossService->buildReport($parentId, $month, $year);

        $companyName = trim((string) getSettingsValByName('company_name'));
        if ($companyName === '') {
            $companyName = (string) config('app.name', '');
        }

        /** @var Carbon $periodEnd */
        $periodEnd = $report['period_end'];
        $periodEndThai = $this->formatPeriodEndThai($periodEnd);

        return view('profit-loss.index', [
            'report' => $report,
            'month' => $month,
            'year' => $year,
            'companyName' => $companyName,
            'periodEndThai' => $periodEndThai,
        ]);
    }

    public function exportExcel(Request $request)
    {
        if (! \Auth::user()->can('profit loss report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        [$month, $year] = $this->resolveMonthYear($request);
        $parentId = parentId();
        $report = $this->profitLossService->buildReport($parentId, $month, $year);
        $rows = $this->profitLossReportExportService->buildLabelAmountRows($report);
        $sheetTitle = __('profit_loss.page_title').' '.$year.'-'.$month;

        $filename = 'profit-loss-'.$year.'-'.str_pad((string) $month, 2, '0', STR_PAD_LEFT).'.xlsx';

        return Excel::download(
            new ProfitLossExport($rows, $sheetTitle),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    public function print(Request $request)
    {
        if (! \Auth::user()->can('profit loss report')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        [$month, $year] = $this->resolveMonthYear($request);
        $parentId = parentId();
        $report = $this->profitLossService->buildReport($parentId, $month, $year);

        $companyName = trim((string) getSettingsValByName('company_name'));
        if ($companyName === '') {
            $companyName = (string) config('app.name', '');
        }

        /** @var Carbon $periodEnd */
        $periodEnd = $report['period_end'];
        $periodEndThai = $this->formatPeriodEndThai($periodEnd);

        return view('profit-loss.print', [
            'report' => $report,
            'month' => $month,
            'year' => $year,
            'companyName' => $companyName,
            'periodEndThai' => $periodEndThai,
        ]);
    }

    /**
     * @return array{0: int, 1: int}
     */
    protected function resolveMonthYear(Request $request): array
    {
        $prevMonth = now()->subMonth();
        $month = (int) $request->input('month', $prevMonth->month);
        $year = (int) $request->input('year', $prevMonth->year);

        $currentYear = (int) now()->year;
        if ($month < 1 || $month > 12) {
            $month = max(1, min(12, $prevMonth->month));
        }
        if ($year < $currentYear - 10 || $year > $currentYear + 1) {
            $year = $prevMonth->year;
        }

        return [$month, $year];
    }

    protected function formatPeriodEndThai(Carbon $periodEnd): string
    {
        $thaiMonths = [1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน', 5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม', 9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'];

        return $periodEnd->format('j').' '.($thaiMonths[(int) $periodEnd->format('n')] ?? '').' '.((int) $periodEnd->format('Y') + 543);
    }
}
