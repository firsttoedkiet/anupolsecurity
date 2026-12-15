<?php

namespace App\Http\Controllers;

use App\Exports\ReceiptReportExport;
use App\Models\Receipt;
use App\Services\ReceiptReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

class ReceiptReportController extends Controller
{
    private const REPORT_FILTER_ALL = '__all__';

    public function __construct(
        protected ReceiptReportService $receiptReportService
    ) {
    }

    /**
     * แสดงหน้ารายงานการวางบิล
     *
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function index(Request $request)
    {
        if (!\Auth::user()->can('report invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $clientId = $request->user()->type === 'client' ? $request->user()->id : $request->input('client_id');
        $clientId = !empty($clientId) ? (int) $clientId : null;

        $dates = $this->parseReceiptReportDateFilters($request);
        $billMonth = $dates['billMonth'];
        $billYear = $dates['billYear'];
        $receiveMonth = $dates['receiveMonth'];
        $receiveYear = $dates['receiveYear'];

        $billStatus = $request->input('bill_status');
        $paymentStatus = $request->input('payment_status');

        $params = [
            'parent_id' => $parentId,
            'bill_month' => $dates['bill_month'],
            'bill_year' => $dates['bill_year'],
            'receive_month' => $dates['receive_month'],
            'receive_year' => $dates['receive_year'],
            'client_id' => $clientId,
            'bill_status' => $billStatus ?: null,
            'payment_status' => $paymentStatus ?: null,
        ];

        $reportData = $this->receiptReportService->getReportData($params);
        $totals = $this->receiptReportService->getTotals($reportData);
        $clients = $request->user()->type === 'client'
            ? collect([$request->user()->id => $request->user()->name])->prepend(__('-- เลือกลูกค้าทั้งหมด --'), '')
            : $this->receiptReportService->getClientsForSelect($parentId);

        $titleBillMonth = $dates['bill_month'] !== null && $dates['bill_month'] !== '' ? (int) $dates['bill_month'] : null;
        $titleBillYear = $dates['bill_year'] !== null && $dates['bill_year'] !== '' ? (int) $dates['bill_year'] : null;
        $titleReceiveMonth = $dates['receive_month'] !== null && $dates['receive_month'] !== '' ? (int) $dates['receive_month'] : null;
        $titleReceiveYear = $dates['receive_year'] !== null && $dates['receive_year'] !== '' ? (int) $dates['receive_year'] : null;
        $title = $this->buildExportTitle(
            $titleBillMonth,
            $titleBillYear,
            $titleReceiveMonth,
            $titleReceiveYear
        );

        return view('receipt-report.index', compact('reportData', 'totals', 'clients', 'billMonth', 'billYear', 'receiveMonth', 'receiveYear', 'billStatus', 'paymentStatus', 'title'));
    }

    /**
     * Export รายงานการวางบิลเป็น Excel
     */
    public function exportExcel(Request $request)
    {
        if (!\Auth::user()->can('report invoice-new')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $parentId = parentId();
        $clientId = $request->user()->type === 'client' ? $request->user()->id : $request->input('client_id');
        $clientId = !empty($clientId) ? (int) $clientId : null;

        $dates = $this->parseReceiptReportDateFilters($request);
        $billStatus = $request->input('bill_status') ?: null;
        $paymentStatus = $request->input('payment_status') ?: null;

        $params = [
            'parent_id' => $parentId,
            'bill_month' => $dates['bill_month'],
            'bill_year' => $dates['bill_year'],
            'receive_month' => $dates['receive_month'],
            'receive_year' => $dates['receive_year'],
            'client_id' => $clientId,
            'bill_status' => $billStatus,
            'payment_status' => $paymentStatus,
        ];

        $reportData = $this->receiptReportService->getReportData($params);
        $totals = $this->receiptReportService->getTotals($reportData);
        $titleBillMonth = $dates['bill_month'] !== null && $dates['bill_month'] !== '' ? (int) $dates['bill_month'] : null;
        $titleBillYear = $dates['bill_year'] !== null && $dates['bill_year'] !== '' ? (int) $dates['bill_year'] : null;
        $receiveMonthForTitle = $dates['receive_month'] !== null && $dates['receive_month'] !== '' ? (int) $dates['receive_month'] : null;
        $titleReceiveYear = $dates['receive_year'] !== null && $dates['receive_year'] !== '' ? (int) $dates['receive_year'] : null;
        $title = $this->buildExportTitle($titleBillMonth, $titleBillYear, $receiveMonthForTitle, $titleReceiveYear);

        $receiveMonthForFile = $receiveMonthForTitle !== null ? sprintf('%02d', $receiveMonthForTitle) : '00';
        $billMonthForFile = $titleBillMonth !== null ? sprintf('%02d', $titleBillMonth) : '00';
        $billYearForFile = $titleBillYear !== null ? sprintf('%04d', $titleBillYear) : '0000';
        $receiveYearForFile = $titleReceiveYear !== null ? sprintf('%04d', $titleReceiveYear) : '0000';
        $filename = 'รายงานการวางบิล_b' . $billYearForFile . $billMonthForFile . '_r' . $receiveYearForFile . $receiveMonthForFile . '.xlsx';

        return Excel::download(new ReceiptReportExport($reportData, $totals, $title), $filename);
    }

    /**
     * อัปเดตค่าธรรมเนียมของใบรับจากหน้ารายงาน (ว่าง = ใช้คำนวณอัตโนมัติ)
     */
    public function updateFee(Request $request, int $receipt)
    {
        if (!\Auth::user()->can('report invoice-new')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $request->validate([
            'fee' => 'nullable|numeric',
        ]);

        $receiptModel = \App\Models\Receipt::where('parent_id', parentId())->findOrFail($receipt);
        $receiptModel->fee = $request->filled('fee') ? round((float) $request->input('fee'), 2) : null;
        $receiptModel->save();

        $resolvedFee = $this->receiptReportService->resolveReceiptFee($receiptModel->fresh());

        return response()->json([
            'fee' => $resolvedFee,
            'fee_is_manual' => $receiptModel->fee !== null,
        ]);
    }

    /**
     * อัปเดตยอดเงินรับจริง — คำนวณค่าธรรมเนียม = ยอดรับจริง − รับสุทธิรวมอัตโนมัติ
     */
    public function updateActualReceivedAmount(Request $request, int $receipt)
    {
        if (!\Auth::user()->can('report invoice-new')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $request->validate([
            'actual_received_amount' => 'nullable|numeric|min:0',
        ]);

        $receiptModel = Receipt::where('parent_id', parentId())->findOrFail($receipt);
        $receiptModel->actual_received_amount = $request->filled('actual_received_amount')
            ? round((float) $request->input('actual_received_amount'), 2)
            : null;
        $receiptModel->fee = null;
        $receiptModel->save();

        $fresh = $receiptModel->fresh();
        $resolvedFee = $this->receiptReportService->resolveReceiptFee($fresh);

        return response()->json([
            'actual_received_amount' => $fresh->actual_received_amount !== null ? (float) $fresh->actual_received_amount : null,
            'fee' => $resolvedFee,
            'fee_is_manual' => false,
            'receipt_net_receive_total' => $this->receiptReportService->computeReceiptNetReceiveTotal($fresh),
        ]);
    }

    /**
     * อัปเดตสถานะการติดตามของใบรับจากหน้ารายงาน
     */
    public function updateFollowUpStatus(Request $request, int $receipt)
    {
        if (!\Auth::user()->can('report invoice-new')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        $request->validate([
            'follow_up_status' => 'nullable|string|max:500',
        ]);

        $receiptModel = \App\Models\Receipt::where('parent_id', parentId())->findOrFail($receipt);
        $value = trim((string) $request->input('follow_up_status', ''));
        $receiptModel->follow_up_status = $value !== '' ? $value : null;
        $receiptModel->save();

        return response()->json([
            'follow_up_status' => $receiptModel->follow_up_status,
        ]);
    }

    /**
     * อัปเดตวันที่โอนของใบรับจากหน้ารายงาน
     */
    public function updateTransferDate(Request $request, int $receipt)
    {
        if (!\Auth::user()->can('report invoice-new')) {
            return response()->json(['message' => __('Permission Denied.')], 403);
        }

        if (! Schema::hasColumn('receipts', 'transfer_date')) {
            return response()->json([
                'message' => __('ยังไม่ได้ติดตั้งคอลัมน์วันที่โอน กรุณารัน php artisan migrate'),
            ], 503);
        }

        $request->validate([
            'transfer_date' => 'nullable|date',
        ]);

        $receiptModel = Receipt::where('parent_id', parentId())->findOrFail($receipt);
        $transferDate = $request->filled('transfer_date') ? $request->input('transfer_date') : null;

        $receiptModel->forceFill([
            'transfer_date' => $transferDate,
        ])->save();

        $receiptModel->refresh();

        if ($transferDate !== null && $receiptModel->transfer_date === null) {
            return response()->json([
                'message' => __('บันทึกวันที่โอนไม่สำเร็จ'),
            ], 422);
        }

        return response()->json([
            'transfer_date' => $receiptModel->transfer_date ? dateFormatThaiBuddhist($receiptModel->transfer_date) : null,
            'transfer_date_value' => $receiptModel->transfer_date ? Carbon::parse($receiptModel->transfer_date)->format('Y-m-d') : '',
        ]);
    }

    private function buildExportTitle(?int $billMonth, ?int $billYear, ?int $receiveMonth, ?int $receiveYear): string
    {
        $thaiMonths = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม',
            4 => 'เมษายน', 5 => 'พฤษภาคม', 6 => 'มิถุนายน',
            7 => 'กรกฎาคม', 8 => 'สิงหาคม', 9 => 'กันยายน',
            10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
        ];

        if ($billYear !== null) {
            $billYearThai = $billYear + 543;
            if ($billMonth !== null && $billMonth >= 1 && $billMonth <= 12) {
                $billPart = "ใบวางบิลประจำเดือน {$thaiMonths[$billMonth]} {$billYearThai}";
            } else {
                $billPart = "ใบวางบิลทุกเดือน พ.ศ. {$billYearThai}";
            }
        } else {
            $billPart = __('ไม่กรองช่วงวางบิล');
        }

        if ($receiveYear !== null) {
            $receiveYearThai = $receiveYear + 543;
            if ($receiveMonth !== null && $receiveMonth >= 1 && $receiveMonth <= 12) {
                $receivePart = "รับ {$thaiMonths[$receiveMonth]} {$receiveYearThai}";
            } else {
                $receivePart = "รับเงินทุกเดือน พ.ศ. {$receiveYearThai}";
            }
        } else {
            $receivePart = __('ไม่กรองช่วงรับเงิน');
        }

        return "{$billPart} · {$receivePart}";
    }

    /**
     * @return array{
     *     billMonth: string,
     *     billYear: string,
     *     receiveMonth: string,
     *     receiveYear: string,
     *     bill_month: ?string,
     *     bill_year: ?string,
     *     receive_month: ?string,
     *     receive_year: ?string
     * }
     */
    private function parseReceiptReportDateFilters(Request $request): array
    {
        $prevMonth = now()->subMonth();
        $now = now();

        $billMonth = $request->has('bill_month')
            ? $this->sanitizeMonthDisplay($request->input('bill_month'))
            : (string) $prevMonth->month;
        $billYear = $request->has('bill_year')
            ? $this->sanitizeYearDisplayForBill($request->input('bill_year'), $prevMonth)
            : (string) $prevMonth->year;
        $receiveMonth = $request->has('receive_month')
            ? $this->sanitizeMonthDisplay($request->input('receive_month'))
            : (string) $now->month;
        $receiveYear = $request->has('receive_year')
            ? $this->sanitizeYearDisplayForReceive($request->input('receive_year'), $now)
            : (string) $now->year;

        $billResolved = $this->resolveBillDateFilters($billMonth, $billYear);
        $receiveResolved = $this->resolveReceiveDateFilters($receiveMonth, $receiveYear);

        return [
            'billMonth' => $billMonth,
            'billYear' => $billYear,
            'receiveMonth' => $receiveMonth,
            'receiveYear' => $receiveYear,
            'bill_month' => $billResolved['bill_month'],
            'bill_year' => $billResolved['bill_year'],
            'receive_month' => $receiveResolved['receive_month'],
            'receive_year' => $receiveResolved['receive_year'],
        ];
    }

    /**
     * @return array{bill_month: ?string, bill_year: ?string}
     */
    private function resolveBillDateFilters(string $monthDisplay, string $yearDisplay): array
    {
        if ($yearDisplay === self::REPORT_FILTER_ALL) {
            return ['bill_month' => null, 'bill_year' => null];
        }

        if ($monthDisplay === self::REPORT_FILTER_ALL) {
            return ['bill_month' => null, 'bill_year' => $yearDisplay];
        }

        return ['bill_month' => $monthDisplay, 'bill_year' => $yearDisplay];
    }

    /**
     * @return array{receive_month: ?string, receive_year: ?string}
     */
    private function resolveReceiveDateFilters(string $monthDisplay, string $yearDisplay): array
    {
        if ($yearDisplay === self::REPORT_FILTER_ALL) {
            return ['receive_month' => null, 'receive_year' => null];
        }

        if ($monthDisplay === self::REPORT_FILTER_ALL) {
            return ['receive_month' => null, 'receive_year' => $yearDisplay];
        }

        return ['receive_month' => $monthDisplay, 'receive_year' => $yearDisplay];
    }

    private function sanitizeMonthDisplay(mixed $value): string
    {
        if ($value === null || $value === '') {
            return self::REPORT_FILTER_ALL;
        }
        $s = (string) $value;
        if ($s === '__none__') {
            return self::REPORT_FILTER_ALL;
        }
        if ($s === self::REPORT_FILTER_ALL) {
            return $s;
        }
        $m = (int) $s;

        return ($m >= 1 && $m <= 12) ? (string) $m : self::REPORT_FILTER_ALL;
    }

    private function sanitizeYearDisplayForBill(mixed $value, Carbon $prevMonth): string
    {
        if ($value === null || $value === '') {
            return (string) $prevMonth->year;
        }
        $s = (string) $value;
        if ($s === self::REPORT_FILTER_ALL) {
            return $s;
        }
        if ($s === '__none__') {
            return (string) $prevMonth->year;
        }
        $y = (int) $s;
        $maxY = (int) now()->year;
        $minY = $maxY - 5;

        return ($y >= $minY && $y <= $maxY) ? (string) $y : (string) $prevMonth->year;
    }

    private function sanitizeYearDisplayForReceive(mixed $value, Carbon $now): string
    {
        if ($value === null || $value === '') {
            return (string) $now->year;
        }
        $s = (string) $value;
        if ($s === self::REPORT_FILTER_ALL) {
            return $s;
        }
        if ($s === '__none__') {
            return (string) $now->year;
        }
        $y = (int) $s;
        $maxY = (int) now()->year;
        $minY = $maxY - 5;

        return ($y >= $minY && $y <= $maxY) ? (string) $y : (string) $now->year;
    }
}
