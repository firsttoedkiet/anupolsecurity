<?php

namespace App\Console\Commands;

use App\Models\StockItem;
use App\Services\Warehouse\StockItemCatalogGroupingService as Grouping;
use Illuminate\Console\Command;

/** Feedback #26: ใส่รหัสกลุ่มให้สินค้าเดิมที่เป็นรุ่นเดียวกันหลายไซซ์ */
class BackfillStockItemGroupsCommand extends Command
{
    protected $signature = 'warehouse:backfill-item-groups {--dry-run : แสดงผลโดยไม่บันทึก}';

    protected $description = 'กำหนด item_group_code ให้สินค้ารุ่นเดียวกันที่มีหลายไซซ์';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $updated = 0;
        StockItem::orderBy('id')->get()->groupBy('parent_id')->each(function ($items, $parentId) use ($dryRun, &$updated) {
            $next = 1 + (int) $items->map(fn ($item) => preg_match('/^GRP-(\d+)$/', (string) $item->item_group_code, $m) ? (int) $m[1] : 0)->max();
            $sized = $items->filter(fn (StockItem $item) => Grouping::sizeOf($item) !== null);
            foreach ($sized->groupBy(fn (StockItem $item) => mb_strtolower(Grouping::baseName((string) $item->name))) as $name => $family) {
                $missing = $family->filter(fn (StockItem $item) => trim((string) $item->item_group_code) === '');
                if ($missing->isEmpty()) {
                    continue;
                }
                // ไซซ์ใหม่ของรุ่นที่มีรหัสอยู่แล้วใช้รหัสเดิม
                $code = $family->pluck('item_group_code')->filter()->first() ?: sprintf('GRP-%04d', $next++);
                $this->line("[{$parentId}] {$code} {$name}: " . $missing->map(fn ($item) => $item->equipment_code . '/' . Grouping::sizeOf($item))->implode(', '));
                $updated += $missing->count();
                if (!$dryRun) {
                    StockItem::whereKey($missing->modelKeys())->update(['item_group_code' => $code]);
                }
            }
        });
        $this->info(($dryRun ? 'จะกำหนดรหัสกลุ่ม ' : 'กำหนดรหัสกลุ่มแล้ว ') . $updated . ' รายการ');

        return self::SUCCESS;
    }
}
