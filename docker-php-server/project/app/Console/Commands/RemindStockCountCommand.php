<?php

namespace App\Console\Commands;

use App\Models\GeneralSetting;
use App\Models\StockCount;
use App\Models\Warehouse;
use App\Services\Warehouse\WarehouseNotifier;
use App\Support\WarehousePolicySettings;
use Illuminate\Console\Command;

/**
 * ข้อ 21: แจ้งเตือนตรวจนับสต็อกประจำเดือนตามวันที่ตั้งค่าไว้ต่อบริษัท (ไม่สร้างใบนับอัตโนมัติ)
 */
class RemindStockCountCommand extends Command
{
    protected $signature = 'warehouse:remind-stock-count {--parent_id= : รันเฉพาะบริษัทนี้}';

    protected $description = 'แจ้งเตือนตรวจนับสต็อกประจำเดือนให้ผู้มีสิทธิ์ตรวจนับและจัดการคลัง';

    public function handle(WarehouseNotifier $notifier): int
    {
        $now = now()->timezone('Asia/Bangkok');
        $yearMonth = $now->format('Y-m');
        $todayDay = (int) $now->day;
        $daysInMonth = (int) $now->daysInMonth;

        $parentOpt = $this->option('parent_id');
        if ($parentOpt !== null && $parentOpt !== '') {
            $parentIds = [(int) $parentOpt];
        } else {
            $parentIds = Warehouse::where('is_active', true)->distinct()->pluck('parent_id')
                ->merge(GeneralSetting::distinct()->pluck('parent_id'))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();
        }

        $sentCompanies = 0;

        foreach ($parentIds as $parentId) {
            $targetDay = WarehousePolicySettings::countReminderDay($parentId);
            if ($targetDay === null) {
                continue;
            }

            // เดือนที่ไม่มีวันที่นั้น (เช่น ตั้ง 31 เดือน ก.พ.) ให้ใช้วันสุดท้ายของเดือน
            $effectiveDay = min($targetDay, $daysInMonth);
            if ($todayDay !== $effectiveDay) {
                continue;
            }

            if (WarehousePolicySettings::countReminderLastMonth($parentId) === $yearMonth) {
                continue;
            }

            $warehouses = Warehouse::where('parent_id', $parentId)
                ->where('is_active', true)
                ->get(['id', 'name']);

            if ($warehouses->isEmpty()) {
                continue;
            }

            $countedWarehouseIds = StockCount::where('parent_id', $parentId)
                ->where('status', '!=', 'cancelled')
                ->whereYear('count_date', $now->year)
                ->whereMonth('count_date', $now->month)
                ->pluck('warehouse_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $missing = $warehouses->reject(fn ($w) => in_array((int) $w->id, $countedWarehouseIds, true));
            if ($missing->isEmpty()) {
                WarehousePolicySettings::markCountReminderSent($parentId, $yearMonth);
                continue;
            }

            $names = $missing->pluck('name')->implode(', ');
            $notifier->sendToPermissions(
                $parentId,
                ['count stock', 'manage stock'],
                'แจ้งเตือนตรวจนับสต็อกประจำเดือน ' . $now->format('m/Y'),
                'ถึงกำหนดตรวจนับสต็อกประจำเดือน คลังที่ยังไม่มีใบตรวจนับในเดือนนี้: ' . $names,
                route('stock-count.index'),
                'stock_count',
                null
            );

            WarehousePolicySettings::markCountReminderSent($parentId, $yearMonth);
            $sentCompanies++;
        }

        $this->info("ส่งแจ้งเตือนตรวจนับประจำเดือนแล้ว {$sentCompanies} บริษัท");

        return self::SUCCESS;
    }
}
