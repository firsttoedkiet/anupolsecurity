<?php

namespace App\Http\Controllers;

use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockControlExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StockControlController extends Controller
{
    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $pid = parentId();
        $canViewCost = \Auth::user()->can('view stock cost price');
        $warehouses = Warehouse::forDropdown();
        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);
        $warehouseId = $request->filled('warehouse_id') ? (int) $request->input('warehouse_id') : null;
        $stockItemId = $request->filled('stock_item_id') ? (int) $request->input('stock_item_id') : null;
        $startDate = $request->filled('start_date') ? (string) $request->input('start_date') : null;
        $endDate = $request->filled('end_date') ? (string) $request->input('end_date') : null;

        $stockItems = StockItem::query()
            ->where('parent_id', $pid)
            ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->orderBy('name')
            ->orderBy('equipment_code')
            ->get();

        $stockCardRows = collect();
        $openingBalances = [];
        $runningBalances = [];

        $movementQuery = StockMovement::query()
            ->with(['stockItem', 'toStockItem', 'goodsReceipt', 'stockRequisition', 'creator'])
            ->where('parent_id', $pid);

        if ($stockItemId !== null) {
            $movementQuery->where(function ($q) use ($stockItemId) {
                $q->where('stock_item_id', $stockItemId)
                    ->orWhere('to_stock_item_id', $stockItemId);
            });
        } elseif ($warehouseId !== null) {
            $itemIds = $stockItems->pluck('id')->all();
            if (!empty($itemIds)) {
                $movementQuery->where(function ($q) use ($itemIds) {
                    $q->whereIn('stock_item_id', $itemIds)
                        ->orWhereIn('to_stock_item_id', $itemIds);
                });
            } else {
                $movementQuery->whereRaw('1 = 0');
            }
        }

        // Compute opening balances prior to start_date
        if ($startDate !== null) {
            $startAt = Carbon::parse($startDate)->startOfDay();
            $priorMovements = (clone $movementQuery)
                ->where('created_at', '<', $startAt)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            foreach ($priorMovements as $m) {
                $this->applyMovementToBalance($openingBalances, $m, $stockItemId, $warehouseId, $stockItems->pluck('id')->all());
            }
            $movementQuery->where('created_at', '>=', $startAt);
        }

        if ($endDate !== null) {
            $endAt = Carbon::parse($endDate)->endOfDay();
            $movementQuery->where('created_at', '<=', $endAt);
        }

        $movements = $movementQuery
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $runningBalances = $openingBalances;
        $warehouseItemIds = $stockItems->pluck('id')->all();

        foreach ($movements as $m) {
            $entries = $this->expandMovementForStockCard($m, $stockItemId, $warehouseId, $warehouseItemIds);
            foreach ($entries as $entry) {
                $itemId = $entry['stock_item_id'];
                $runningBalances[$itemId] = ($runningBalances[$itemId] ?? 0) + $entry['delta'];
                $entry['running_balance'] = $runningBalances[$itemId];
                $entry['doc_reference'] = $this->resolveDocReference($m);
                $entry['unit_price'] = $canViewCost ? (float) ($entry['item']?->unit_price ?? 0) : null;
                $entry['total_value'] = $canViewCost ? ($entry['running_balance'] * (float) ($entry['item']?->unit_price ?? 0)) : null;
                $stockCardRows->push($entry);
            }
        }

        $selectedItem = $stockItemId !== null ? $stockItems->firstWhere('id', $stockItemId) : null;
        $openingBalance = $stockItemId !== null ? ($openingBalances[$stockItemId] ?? 0) : null;
        $closingBalance = $stockItemId !== null ? ($runningBalances[$stockItemId] ?? ($openingBalances[$stockItemId] ?? 0)) : null;

        return view('stock-control.index', compact(
            'warehouses',
            'year',
            'month',
            'warehouseId',
            'stockItems',
            'stockItemId',
            'selectedItem',
            'startDate',
            'endDate',
            'stockCardRows',
            'canViewCost',
            'openingBalance',
            'closingBalance'
        ));
    }

    protected function applyMovementToBalance(array &$balances, StockMovement $m, ?int $stockItemId, ?int $warehouseId, array $warehouseItemIds): void
    {
        foreach ($this->expandMovementForStockCard($m, $stockItemId, $warehouseId, $warehouseItemIds) as $entry) {
            $itemId = $entry['stock_item_id'];
            $balances[$itemId] = ($balances[$itemId] ?? 0) + $entry['delta'];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function expandMovementForStockCard(StockMovement $m, ?int $stockItemId, ?int $warehouseId, array $warehouseItemIds): array
    {
        $entries = [];
        $qty = (int) $m->quantity;

        if ($m->type === 'receive') {
            $entries[] = [
                'movement' => $m,
                'stock_item_id' => (int) $m->stock_item_id,
                'item' => $m->stockItem,
                'type' => 'receive',
                'in_qty' => $qty,
                'out_qty' => 0,
                'delta' => $qty,
            ];
        } elseif (in_array($m->type, StockMovement::OUTBOUND_TYPES, true)) {
            $entries[] = [
                'movement' => $m,
                'stock_item_id' => (int) $m->stock_item_id,
                'item' => $m->stockItem,
                'type' => $m->type,
                'in_qty' => 0,
                'out_qty' => $qty,
                'delta' => -$qty,
            ];
        } elseif ($m->type === 'adjustment') {
            $entries[] = [
                'movement' => $m,
                'stock_item_id' => (int) $m->stock_item_id,
                'item' => $m->stockItem,
                'type' => 'adjustment',
                'in_qty' => $qty >= 0 ? $qty : 0,
                'out_qty' => $qty < 0 ? abs($qty) : 0,
                'delta' => $qty,
            ];
        } elseif ($m->type === 'transfer') {
            $includeSource = ($stockItemId === null && ($warehouseId === null || in_array((int) $m->stock_item_id, $warehouseItemIds, true)))
                || ($stockItemId !== null && (int) $m->stock_item_id === $stockItemId);
            if ($includeSource) {
                $entries[] = [
                    'movement' => $m,
                    'stock_item_id' => (int) $m->stock_item_id,
                    'item' => $m->stockItem,
                    'type' => 'transfer_out',
                    'in_qty' => 0,
                    'out_qty' => $qty,
                    'delta' => -$qty,
                ];
            }

            $includeDest = $m->to_stock_item_id !== null && (
                ($stockItemId === null && ($warehouseId === null || in_array((int) $m->to_stock_item_id, $warehouseItemIds, true)))
                || ($stockItemId !== null && (int) $m->to_stock_item_id === $stockItemId)
            );
            if ($includeDest) {
                $entries[] = [
                    'movement' => $m,
                    'stock_item_id' => (int) $m->to_stock_item_id,
                    'item' => $m->toStockItem,
                    'type' => 'transfer_in',
                    'in_qty' => $qty,
                    'out_qty' => 0,
                    'delta' => $qty,
                ];
            }
        }

        return $entries;
    }

    protected function resolveDocReference(StockMovement $m): string
    {
        if ($m->reference) {
            return (string) $m->reference;
        }
        if ($m->goodsReceipt) {
            return 'GR ' . $m->goodsReceipt->reference_no;
        }
        if ($m->stockRequisition) {
            return 'ใบเบิก ' . $m->stockRequisition->requisition_no;
        }

        return '-';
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
