<?php

namespace App\Http\Controllers;

use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class StockAgingReportController extends Controller
{
    public function index(Request $request)
    {
        if (!\Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $data = $this->buildReportData($request, parentId());

        return view('stock.aging-report', $data);
    }

    public function export(Request $request)
    {
        if (!\Auth::user()->can('manage stock')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $data = $this->buildReportData($request, parentId());
        $canViewCost = $data['canViewCost'];
        $filename = 'stock_aging_report_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($data, $canViewCost) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for proper Thai rendering in Excel
            fwrite($out, "\xEF\xBB\xBF");

            $deadHeader = ['Section', 'Code', 'Name', 'Warehouse', 'Category', 'Quantity', 'Last Movement Date', 'Days Idle'];
            if ($canViewCost) {
                $deadHeader[] = 'Unit Cost';
                $deadHeader[] = 'Stock Value';
            }
            fputcsv($out, $deadHeader);

            foreach ($data['deadStockItems'] as $row) {
                $line = [
                    'Dead Stock',
                    $row['item']->equipment_code,
                    $row['item']->name,
                    $row['item']->warehouse?->name ?? '-',
                    $row['item']->category?->name ?? '-',
                    $row['item']->quantity,
                    $row['last_movement_at'] ? $row['last_movement_at']->format('Y-m-d') : 'Never',
                    $row['days_idle'] ?? 'N/A',
                ];
                if ($canViewCost) {
                    $line[] = number_format((float) $row['item']->unit_price, 2, '.', '');
                    $line[] = number_format((float) $row['stock_value'], 2, '.', '');
                }
                fputcsv($out, $line);
            }

            fputcsv($out, []);
            $slowHeader = ['Section', 'Code', 'Name', 'Warehouse', 'Category', 'Quantity', 'Movement Count', 'Moved Qty'];
            if ($canViewCost) {
                $slowHeader[] = 'Unit Cost';
                $slowHeader[] = 'Stock Value';
            }
            fputcsv($out, $slowHeader);

            foreach ($data['slowMovingItems'] as $row) {
                $line = [
                    'Slow Moving',
                    $row['item']->equipment_code,
                    $row['item']->name,
                    $row['item']->warehouse?->name ?? '-',
                    $row['item']->category?->name ?? '-',
                    $row['item']->quantity,
                    $row['movement_count'],
                    $row['moved_qty'],
                ];
                if ($canViewCost) {
                    $line[] = number_format((float) $row['item']->unit_price, 2, '.', '');
                    $line[] = number_format((float) $row['stock_value'], 2, '.', '');
                }
                fputcsv($out, $line);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildReportData(Request $request, int $pid): array
    {
        $canViewCost = \Auth::user()->can('view stock cost price');
        $warehouses = Warehouse::forDropdown();
        $warehouseId = $request->filled('warehouse_id') ? (int) $request->input('warehouse_id') : null;
        $idleDays = max(1, (int) $request->input('idle_days', 90));
        $startDate = $request->filled('start_date')
            ? Carbon::parse((string) $request->input('start_date'))->startOfDay()
            : now()->subDays($idleDays)->startOfDay();
        $endDate = $request->filled('end_date')
            ? Carbon::parse((string) $request->input('end_date'))->endOfDay()
            : now()->endOfDay();

        $items = StockItem::query()
            ->with(['category', 'warehouse'])
            ->where('parent_id', $pid)
            ->when($warehouseId !== null, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->orderBy('name')
            ->get();

        $itemIds = $items->pluck('id')->all();

        $lastMovementMap = [];
        $periodStats = [];

        if (!empty($itemIds)) {
            $movements = StockMovement::query()
                ->where('parent_id', $pid)
                ->where(function ($q) use ($itemIds) {
                    $q->whereIn('stock_item_id', $itemIds)
                        ->orWhereIn('to_stock_item_id', $itemIds);
                })
                ->select(['stock_item_id', 'to_stock_item_id', 'quantity', 'created_at'])
                ->get();

            foreach ($movements as $m) {
                $at = $m->created_at ? Carbon::parse($m->created_at) : null;
                $absQty = abs((int) $m->quantity);
                $inPeriod = $at !== null && $at->between($startDate, $endDate);

                $touchedIds = array_unique(array_filter([
                    (int) $m->stock_item_id,
                    $m->to_stock_item_id !== null ? (int) $m->to_stock_item_id : null,
                ]));

                foreach ($touchedIds as $id) {
                    if (!in_array($id, $itemIds, true)) {
                        continue;
                    }
                    if ($at !== null && (!isset($lastMovementMap[$id]) || $at->greaterThan($lastMovementMap[$id]))) {
                        $lastMovementMap[$id] = $at;
                    }
                    if ($inPeriod) {
                        if (!isset($periodStats[$id])) {
                            $periodStats[$id] = ['count' => 0, 'qty' => 0];
                        }
                        $periodStats[$id]['count']++;
                        $periodStats[$id]['qty'] += $absQty;
                    }
                }
            }
        }

        $cutoff = now()->subDays($idleDays)->startOfDay();
        $totalQty = 0;
        $totalValuation = 0.0;
        $deadStockItems = collect();
        $slowMovingItems = collect();

        foreach ($items as $item) {
            $qty = (int) $item->quantity;
            $value = $qty * (float) $item->unit_price;
            $totalQty += $qty;
            $totalValuation += $value;

            /** @var Carbon|null $lastAt */
            $lastAt = $lastMovementMap[$item->id] ?? null;
            $daysIdle = $lastAt !== null ? (int) $lastAt->diffInDays(now()) : null;

            if ($qty > 0 && ($lastAt === null || $lastAt->lt($cutoff))) {
                $deadStockItems->push([
                    'item' => $item,
                    'last_movement_at' => $lastAt,
                    'days_idle' => $daysIdle,
                    'stock_value' => $canViewCost ? $value : null,
                ]);
            }

            $stats = $periodStats[$item->id] ?? ['count' => 0, 'qty' => 0];
            $slowMovingItems->push([
                'item' => $item,
                'movement_count' => $stats['count'],
                'moved_qty' => $stats['qty'],
                'last_movement_at' => $lastAt,
                'stock_value' => $canViewCost ? $value : null,
            ]);
        }

        $deadStockItems = $deadStockItems->sortBy(function (array $row) {
            return $row['last_movement_at'] ? $row['last_movement_at']->timestamp : 0;
        })->values();

        $slowMovingItems = $slowMovingItems->sort(function (array $a, array $b) {
            return [$a['movement_count'], $a['moved_qty'], $a['item']->name]
                <=> [$b['movement_count'], $b['moved_qty'], $b['item']->name];
        })->values();

        return [
            'warehouses' => $warehouses,
            'warehouseId' => $warehouseId,
            'idleDays' => $idleDays,
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'canViewCost' => $canViewCost,
            'totalSkuCount' => $items->count(),
            'totalQty' => $totalQty,
            'totalValuation' => $canViewCost ? $totalValuation : null,
            'deadStockItems' => $deadStockItems,
            'slowMovingItems' => $slowMovingItems,
        ];
    }
}
