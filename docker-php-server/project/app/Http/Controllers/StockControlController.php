<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Services\StockControlExportService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StockControlController extends Controller
{
    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $warehouses = Warehouse::forDropdown();
        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);
        $warehouseId = $request->filled('warehouse_id') ? $request->input('warehouse_id') : null;

        return view('stock-control.index', compact('warehouses', 'year', 'month', 'warehouseId'));
    }

    public function exportExcel(Request $request, StockControlExportService $stockControlExportService)
    {
        if (!\Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $rawWarehouseId = $request->input('warehouse_id');
        $request->merge([
            'warehouse_id' => ($rawWarehouseId === '' || $rawWarehouseId === null) ? null : (int) $rawWarehouseId,
        ]);

        $validated = $request->validate([
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'year' => 'required|integer|min:2000|max:2100',
            'month' => 'required|integer|min:1|max:12',
        ]);

        $pid = parentId();
        $warehouseId = isset($validated['warehouse_id']) ? (int) $validated['warehouse_id'] : null;
        $warehouseScopeLabel = __('ทุกคลัง');
        if ($warehouseId !== null) {
            $warehouseScopeLabel = (string) Warehouse::where('id', $warehouseId)
                ->where('parent_id', $pid)
                ->firstOrFail()
                ->name;
        }

        $spreadsheet = $stockControlExportService->buildSpreadsheet(
            $pid,
            $warehouseId,
            (int) $validated['year'],
            (int) $validated['month'],
            $warehouseScopeLabel
        );

        $filename = $stockControlExportService->suggestFilename(
            (int) $validated['year'],
            (int) $validated['month'],
            $warehouseScopeLabel
        );

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
