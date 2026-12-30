<?php

namespace App\Services\Warehouse;

use App\Models\StockItem;
use App\Models\StockLowAlert;
use App\Support\WarehousePolicySettings;
use Illuminate\Support\Facades\DB;

/**
 * แจ้งเตือนสต็อก 3 ระดับ: ใกล้ถึงจุดสั่งซื้อ ถึงจุดสั่งซื้อ และหมดคลัง
 * ใช้ร่วมกันทั้งตอนยอดเปลี่ยน (StockMovementService) และการสแกนประจำวัน
 */
class StockAlertService
{
    public const CREATED = 'created';
    public const ESCALATED = 'escalated';
    public const UPDATED = 'updated';
    public const RESOLVED = 'resolved';

    private const CAUSES = [
        'requisition' => 'จ่ายตามใบเบิก',
        'issue' => 'จ่ายออกจากคลัง',
        'transfer' => 'โอนไปคลังอื่น',
        'adjustment' => 'ปรับยอดตรวจนับ',
        'sell' => 'ขายออก',
        'dispose' => 'ตัดจำหน่าย',
        'manual_edit' => 'แก้ไขรายการเคลื่อนไหว',
        'receive' => 'รับเข้าคลัง',
    ];

    public function __construct(private readonly WarehouseNotifier $notifier)
    {
    }

    public function resolveAlertLevel(StockItem $item, ?int $quantity = null): ?string
    {
        $quantity ??= (int) $item->quantity;

        return match (true) {
            $quantity <= 0 => StockLowAlert::LEVEL_OUT_OF_STOCK,
            $quantity <= (int) $item->min_stock => StockLowAlert::LEVEL_LOW_STOCK,
            $quantity <= $item->effectivePreReorderQty() => StockLowAlert::LEVEL_PRE_REORDER,
            default => null,
        };
    }

    /** เรียกหลังยอดสินค้าเปลี่ยนและบันทึกสำเร็จแล้ว ส่งกระดิ่งเฉพาะเมื่อเริ่มเตือนหรือรุนแรงขึ้น */
    public function evaluateAfterQuantityChange(int $stockItemId, int $previousQty, string $cause, ?string $reference = null): void
    {
        $result = DB::transaction(function () use ($stockItemId, $previousQty) {
            $item = StockItem::lockForUpdate()->find($stockItemId);
            if (!$item) {
                return null;
            }
            $level = $this->resolveAlertLevel($item);
            $worsened = StockLowAlert::rank($level) > StockLowAlert::rank($this->resolveAlertLevel($item, $previousQty));
            $decreased = (int) $item->quantity < $previousQty;
            // ผู้ดูแลตรวจแล้วว่ายังไม่สั่ง ไม่เตือนซ้ำจนกว่าจะลดลงถึงระดับที่แย่กว่าเดิม
            $mayOpen = $decreased && ($worsened || !$this->lastReviewedWithoutOrder($item));

            return [$item, $this->apply($item, $mayOpen, $worsened && $level === StockLowAlert::LEVEL_OUT_OF_STOCK)];
        }, 3);

        if ($result && in_array($result[1], [self::CREATED, self::ESCALATED], true)) {
            $this->notify($result[0], $cause, $reference);
        }
    }

    /**
     * ใช้กับการสแกน: ปรับแจ้งเตือนให้ตรงกับยอดปัจจุบันโดยไม่ส่งกระดิ่ง ผู้เรียกรวมส่งครั้งเดียวเอง
     */
    public function syncItem(StockItem $item): ?string
    {
        return DB::transaction(function () use ($item) {
            $locked = StockItem::lockForUpdate()->find($item->id);
            if (!$locked) {
                return null;
            }
            // สินค้าที่ไม่ได้ตั้งจุดสั่งซื้อและตรวจแล้วว่ายังไม่สั่ง ไม่ต้องเตือนซ้ำทุกวัน
            $noReorderPoint = (int) $locked->min_stock <= 0 && $locked->effectivePreReorderQty() <= 0;

            return $this->apply($locked, !($noReorderPoint && $this->lastReviewedWithoutOrder($locked)));
        }, 3);
    }

    /** @param bool $justRanOut เพิ่งหมด ต้องแจ้งเสมอแม้มีใบขอซื้อค้างอยู่ */
    private function apply(StockItem $item, bool $mayOpen, bool $justRanOut = false): ?string
    {
        $level = $this->resolveAlertLevel($item);
        $open = StockLowAlert::where('parent_id', $item->parent_id)
            ->where('stock_item_id', $item->id)
            ->where('status', StockLowAlert::STATUS_OPEN)
            ->lockForUpdate()
            ->first();

        if ($level === null) {
            $open?->update(['status' => StockLowAlert::STATUS_RESTOCKED, 'current_qty' => (int) $item->quantity, 'last_checked_at' => now()]);

            return $open ? self::RESOLVED : null;
        }

        $values = [
            'warehouse_id' => $item->warehouse_id,
            'current_qty' => (int) $item->quantity,
            'min_stock' => (int) $item->min_stock,
            'pre_reorder_qty' => $item->effectivePreReorderQty(),
            'alert_level' => $level,
            'last_checked_at' => now(),
        ];
        if ($open) {
            $escalated = StockLowAlert::rank($level) > StockLowAlert::rank($open->alert_level);
            $open->update($values);

            return $escalated ? self::ESCALATED : self::UPDATED;
        }
        if (!$mayOpen || (!$justRanOut && $this->alreadyOrdered($item, $level))) {
            return null;
        }
        StockLowAlert::create($values + [
            'parent_id' => $item->parent_id,
            'stock_item_id' => $item->id,
            'status' => StockLowAlert::STATUS_OPEN,
        ]);

        return self::CREATED;
    }

    /** มีใบขอซื้อจากแจ้งเตือนเดิมค้างอยู่ ไม่ต้องแจ้งซ้ำ เว้นแต่ของเพิ่งแย่ลงจนหมด */
    private function alreadyOrdered(StockItem $item, string $level): bool
    {
        return StockLowAlert::where('parent_id', $item->parent_id)
            ->where('stock_item_id', $item->id)
            ->where('status', StockLowAlert::STATUS_PR_CREATED)
            ->when($level === StockLowAlert::LEVEL_OUT_OF_STOCK, fn ($q) => $q->where('alert_level', $level))
            ->whereHas('purchaseRequest', fn ($q) => $q
                ->whereNotIn('status', ['rejected', 'cancelled'])
                ->whereDoesntHave('purchaseOrders', fn ($po) => $po->where('status', 'closed')))
            ->exists();
    }

    private function lastReviewedWithoutOrder(StockItem $item): bool
    {
        return StockLowAlert::where('parent_id', $item->parent_id)
            ->where('stock_item_id', $item->id)
            ->latest('id')
            ->value('status') === StockLowAlert::STATUS_REVIEWED_NO_ORDER;
    }

    private function notify(StockItem $item, string $cause, ?string $reference): void
    {
        $level = $this->resolveAlertLevel($item);
        $isOut = $level === StockLowAlert::LEVEL_OUT_OF_STOCK;
        $title = match ($level) {
            StockLowAlert::LEVEL_OUT_OF_STOCK => 'สินค้าหมดคลัง',
            StockLowAlert::LEVEL_LOW_STOCK => 'สินค้าถึงจุดสั่งซื้อ',
            default => 'สินค้าใกล้ถึงจุดสั่งซื้อ',
        };
        $limits = $isOut ? '' : sprintf(' (จุดสั่งซื้อ %d เตือนล่วงหน้า %d)', (int) $item->min_stock, $item->effectivePreReorderQty());

        $this->notifier->sendToPermissions(
            (int) $item->parent_id,
            $isOut
                ? ['manage stock', 'manage warehouse', 'create purchase request', 'approve stock requisition']
                : ['manage stock', 'create purchase request'],
            sprintf('%s: %s (%s)', $title, $item->documentName(), $item->equipment_code),
            sprintf(
                '%s %s คงเหลือ %d ชิ้น%s จาก%s%s เมื่อ %s',
                $item->warehouse?->name ?? 'ยังไม่ระบุคลัง',
                StockItem::$conditions[$item->conditionKey()],
                (int) $item->quantity,
                $limits,
                self::CAUSES[$cause] ?? 'การเปลี่ยนยอด',
                $reference ? ' ' . $reference : '',
                now()->format('d/m/Y H:i')
            ),
            route('warehouse.dashboard') . '#low-stock-alerts',
            'stock_item',
            (int) $item->id,
            null,
            $isOut ? ['owner', 'Warehouse Head'] : [],
            StockLowAlert::$levels[$level]['severity'],
            false
        );
    }
}
