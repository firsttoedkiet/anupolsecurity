<?php

namespace App\Console\Commands;

use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\Warehouse;
use App\Support\WarehousePolicySettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * ย้ายสินค้ามือสองที่ยังปนอยู่ในคลังอื่นเข้าคลังมือสอง
 * ย้ายทั้งรายการสินค้า ยอดคงเหลือ ประวัติเคลื่อนไหว และใบรับคืนที่อ้างถึงจึงไม่เปลี่ยน
 */
class SplitSecondHandStockCommand extends Command
{
    protected $signature = 'warehouse:split-second-hand-stock {--parent_id= : รหัสบริษัท} {--dry-run : แสดงรายการที่จะย้ายโดยไม่บันทึก}';

    protected $description = 'ย้ายสินค้ามือสองออกจากคลังมือหนึ่งหรือคลังรวมเข้าคลังมือสอง';

    public function handle(): int
    {
        $parentId = (int) $this->option('parent_id');
        if ($parentId <= 0) {
            $this->error('กรุณาระบุ --parent_id');

            return self::FAILURE;
        }
        $dryRun = (bool) $this->option('dry-run');

        return DB::transaction(function () use ($parentId, $dryRun) {
            $secondHandIds = Warehouse::where('parent_id', $parentId)->condition('second_hand')->pluck('id');
            $items = StockItem::with('warehouse')
                ->where('parent_id', $parentId)
                ->condition('second_hand')
                ->whereNotNull('warehouse_id')
                ->whereNotIn('warehouse_id', $secondHandIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // ใบตรวจนับที่ยังไม่จบอ้างยอดของคลังเดิมอยู่ ต้องปิดใบก่อนจึงย้ายได้
            $counting = StockCount::where('parent_id', $parentId)
                ->whereNotIn('status', ['verified', 'cancelled'])
                ->join('stock_count_items', 'stock_count_items.stock_count_id', '=', 'stock_counts.id')
                ->pluck('stock_count_items.stock_item_id')
                ->all();
            [$skipped, $movable] = $items->partition(fn ($item) => in_array($item->id, $counting));

            $this->table(['รหัส', 'ชื่อ', 'คลังเดิม', 'จำนวน', 'ผล'], $items->map(fn ($item) => [
                $item->equipment_code, $item->name, $item->warehouse?->name, $item->quantity,
                in_array($item->id, $counting) ? 'ข้าม (อยู่ในใบตรวจนับ)' : ($dryRun ? 'จะย้าย' : 'ย้าย'),
            ])->all());

            if ($dryRun || $movable->isEmpty()) {
                $this->info(($dryRun ? 'ทดลอง: จะย้าย ' : 'ย้าย ') . $movable->count() . ' รายการ ข้าม ' . $skipped->count() . ' รายการ');

                return self::SUCCESS;
            }

            $target = WarehousePolicySettings::defaultSecondHandWarehouseId($parentId)
                ?? $this->createWarehouse($parentId)->id;
            $sourceIds = $movable->pluck('warehouse_id')->unique();
            foreach ($movable as $item) {
                $item->update(['warehouse_id' => $target]);
            }

            // คลังรวมที่ไม่เหลือของมือสองแล้วกลับเป็นคลังมือหนึ่ง
            Warehouse::whereIn('id', $sourceIds)
                ->condition('mixed')
                ->whereDoesntHave('stockItems', fn ($q) => $q->condition('second_hand'))
                ->update(['stock_condition' => 'new']);

            $this->info('ย้าย ' . $movable->count() . ' รายการ เข้าคลัง ' . Warehouse::find($target)->name . ' ข้าม ' . $skipped->count() . ' รายการ');

            return self::SUCCESS;
        });
    }

    private function createWarehouse(int $parentId): Warehouse
    {
        return Warehouse::create([
            'name' => 'คลังสินค้ามือสอง',
            'code' => Warehouse::generateCode($parentId),
            'type' => 'center',
            'stock_condition' => 'second_hand',
            'is_active' => true,
            'parent_id' => $parentId,
        ]);
    }
}
