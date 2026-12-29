<?php

namespace Tests\Feature\Warehouse;

use App\Models\StockCount;
use App\Services\StockCountService;

trait ExplainsVariance
{
    /** คลังแจ้งสาเหตุและขอปรับเท่าผลต่าง ก่อนส่งหัวหน้าคลังตรวจ */
    private function explain(StockCount $count, int $userId = 200): StockCount
    {
        $rows = $count->fresh('items')->varianceItems()
            ->mapWithKeys(fn ($item) => [$item->id => ['adjustment_reason' => 'นับแล้วไม่ตรง', 'proposed_adjust_qty' => $item->diff_qty]])
            ->all();

        return app(StockCountService::class)->explainVariance($count, $rows, $userId)->fresh('items');
    }
}
