<?php

namespace App\Http\Controllers;

use App\Services\PayrollReportService;
use Illuminate\Http\Request;

class PayrollReportController extends Controller
{
    public function __construct(
        protected PayrollReportService $payrollReportService
    ) {
    }

    /**
     * แสดงหน้ารายการเอกสาร Payroll และรายงานโอนเงินเดือน
     *
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function documents(Request $request)
    {
        if (!\Auth::user()->can('manage payroll documents')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $periods = $this->payrollReportService->getAvailablePeriods($pid);
        $reportTypeOptions = PayrollReportService::getReportTypeOptions();

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $effectiveDate = $request->input('effective_date', date('d/m/Y'));
        $allowedReportTypes = array_keys(PayrollReportService::getReportTypeOptions());
        $reportType = $request->input('report_type', PayrollReportService::REPORT_TYPE_SALARY);
        if (! in_array($reportType, $allowedReportTypes, true)) {
            $reportType = PayrollReportService::REPORT_TYPE_SALARY;
        }

        $reportData = null;
        if ($startDate && $endDate) {
            $reportData = $this->payrollReportService->getBankTransferReportData(
                $pid,
                $startDate,
                $endDate,
                $effectiveDate,
                $reportType
            );
        }

        $logoBase64 = $this->getLogoBase64();

        return view('payroll-report.documents', compact('periods', 'reportData', 'startDate', 'endDate', 'effectiveDate', 'reportType', 'reportTypeOptions', 'logoBase64'));
    }

    /**
     * อ่านไฟล์โลโก้และแปลงเป็น base64 สำหรับฝังในเอกสาร (พิมพ์/Export Excel)
     */
    private function getLogoBase64(): ?string
    {
        $paths = [
            storage_path('app/public/upload/images/logo_bank.png'),
            storage_path('upload/images/logo_bank.png'),
            public_path('storage/upload/images/logo_bank.png'),
        ];

        foreach ($paths as $path) {
            if (file_exists($path) && is_readable($path)) {
                $data = file_get_contents($path);
                return $data !== false ? base64_encode($data) : null;
            }
        }

        return null;
    }
}
