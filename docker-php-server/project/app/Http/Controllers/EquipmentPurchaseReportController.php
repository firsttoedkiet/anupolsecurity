<?php

namespace App\Http\Controllers;

use App\Services\EquipmentPurchaseReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class EquipmentPurchaseReportController extends Controller
{
    public function exportExcel(Request $request, EquipmentPurchaseReportService $reportService)
    {
        if (!$this->userCanAccessReport()) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $validated = $request->validate([
            'month_from' => 'required|date_format:Y-m',
            'month_to' => 'required|date_format:Y-m|after_or_equal:month_from',
        ]);

        $from = Carbon::createFromFormat('Y-m', $validated['month_from'])->startOfMonth()->startOfDay();
        $to = Carbon::createFromFormat('Y-m', $validated['month_to'])->endOfMonth()->endOfDay();

        $spreadsheet = $reportService->buildSpreadsheet(parentId(), $from, $to);
        $filename = $reportService->suggestFilename($from, $to);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function userCanAccessReport(): bool
    {
        $u = \Auth::user();

        return $u->can('manage stock requisition')
            || $u->can('manage purchase request')
            || $u->can('manage purchase order');
    }
}
