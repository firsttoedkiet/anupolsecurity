<?php

namespace App\Console\Commands;

use App\Models\StockItem;
use App\Services\Warehouse\WarehouseDashboardService;
use Illuminate\Console\Command;

class WarehouseCheckLowStock extends Command
{
    protected $signature = 'warehouse:check-low-stock {--parent_id= : Limit scan to a specific parent_id}';

    protected $description = 'Scan warehouse stock items at or below minimum stock and upsert open low-stock alerts';

    public function handle(WarehouseDashboardService $dashboardService): int
    {
        $parentOption = $this->option('parent_id');
        if ($parentOption !== null && $parentOption !== '') {
            $parentIds = [(int) $parentOption];
        } else {
            $parentIds = StockItem::query()
                ->whereNotNull('parent_id')
                ->distinct()
                ->pluck('parent_id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        $totalChecked = 0;
        $totalCreated = 0;
        $totalUpdated = 0;

        foreach ($parentIds as $parentId) {
            $res = $dashboardService->scanLowStockItems($parentId);
            $totalChecked += $res['checked'];
            $totalCreated += $res['created'];
            $totalUpdated += $res['updated'];
        }

        $this->info("Low-stock check completed across " . count($parentIds) . " tenant(s): checked={$totalChecked}, created={$totalCreated}, updated={$totalUpdated}");

        return self::SUCCESS;
    }
}
