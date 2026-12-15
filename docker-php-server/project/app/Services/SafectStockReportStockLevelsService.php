<?php

namespace App\Services;

use App\Models\StockItem;

/**
 * ดึงจำนวนคงเหลือและราคา/หน่วยจาก stock_items ตาม id (หนึ่งแถวต่อหนึ่งรายการอุปกรณ์)
 */
class SafectStockReportStockLevelsService
{
    public function __construct(
        protected SafectStockReportService $safectStockReportService,
    ) {
    }

    /**
     * @return array<string, array{opening_stock: int, unit_price: float}>
     */
    public function aggregateForParent(int $parentId, ?int $warehouseId = null): array
    {
        $keys = array_column($this->safectStockReportService->itemDefinitionsFromStock($parentId), 'key');
        if ($keys === []) {
            return [];
        }

        $q = StockItem::query()
            ->where('parent_id', $parentId);

        if ($warehouseId !== null) {
            $q->where('warehouse_id', $warehouseId);
        }

        $out = [];
        foreach ($q->orderBy('id')->cursor() as $row) {
            $key = (string) $row->id;
            if (! in_array($key, $keys, true)) {
                continue;
            }
            $out[$key] = [
                'opening_stock' => (int) $row->quantity,
                'unit_price' => (float) $row->unit_price,
            ];
        }

        foreach ($keys as $key) {
            if (! isset($out[$key])) {
                $out[$key] = ['opening_stock' => 0, 'unit_price' => 0.0];
            }
        }

        return $out;
    }
}
