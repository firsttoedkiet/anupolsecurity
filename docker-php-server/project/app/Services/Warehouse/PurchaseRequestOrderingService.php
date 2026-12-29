<?php

namespace App\Services\Warehouse;

use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * จำนวนในใบขอซื้อที่ยังออกใบสั่งซื้อได้ ใช้กันการสั่งซื้อซ้ำ
 *
 * ใบสั่งซื้อทุกใบที่ยังไม่ยกเลิกนับเป็นสั่งแล้ว รวมแบบร่างและใบที่ไม่อนุมัติซึ่งแก้แล้วส่งใหม่ได้
 * ใบที่ปิดแล้วนับเท่าที่รับจริง ส่วนที่ผู้ขายไม่ส่งจึงสั่งใหม่ได้
 */
class PurchaseRequestOrderingService
{
    /** รายการที่ยังสั่งได้ พร้อมจำนวนคงเหลือ (ไม่บันทึกลงฐานข้อมูล) */
    public function remainingItems(PurchaseRequest $pr, ?int $exceptOrderId = null): Collection
    {
        $ordered = $this->orderedByKey($pr, $exceptOrderId);

        return $pr->items->map(function (PurchaseRequestItem $item) use (&$ordered) {
            $key = $this->key($item->stock_item_id, $item->item_name);
            $used = min((float) $item->quantity, $ordered[$key] ?? 0.0);
            $ordered[$key] = ($ordered[$key] ?? 0.0) - $used;
            $left = clone $item;
            $left->quantity = round((float) $item->quantity - $used, 2);

            return $left;
        })->filter(fn ($item) => (float) $item->quantity > 0)->values();
    }

    /** ใบขอซื้อที่อนุมัติแล้วและยังมีของให้สั่ง */
    public function openRequestIds(int $parentId): array
    {
        return PurchaseRequest::with(['items', 'purchaseOrders.items'])
            ->where('parent_id', $parentId)
            ->where('status', 'submitted')
            ->get()
            ->filter(fn (PurchaseRequest $pr) => !$this->hasOrders($pr) || $this->remainingItems($pr)->isNotEmpty())
            ->modelKeys();
    }

    /**
     * ใบแรกของใบขอซื้อใช้กติกาเดิม ใบถัดไปต้องไม่เกินจำนวนที่เหลือ
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function assertCanOrder(PurchaseRequest $pr, array $rows, ?int $exceptOrderId = null): void
    {
        $pr->load(['items', 'purchaseOrders.items']);
        if (!$this->hasOrders($pr, $exceptOrderId)) {
            return;
        }

        $left = [];
        foreach ($this->remainingItems($pr, $exceptOrderId) as $item) {
            $key = $this->key($item->stock_item_id, $item->item_name);
            $left[$key] = ($left[$key] ?? 0.0) + (float) $item->quantity;
        }
        if ($left === []) {
            throw new InvalidArgumentException(__('ใบขอซื้อนี้ออกใบสั่งซื้อครบแล้ว สั่งซ้ำไม่ได้'));
        }

        foreach ($rows as $row) {
            $key = $this->key($row['stock_item_id'] ?? null, $row['item_name'] ?? '');
            $left[$key] = round(($left[$key] ?? 0.0) - (float) $row['quantity'], 2);
            if ($left[$key] < 0) {
                throw new InvalidArgumentException(__('รายการ :item เกินจำนวนที่ยังสั่งได้จากใบขอซื้อนี้', ['item' => $row['item_name'] ?? '-']));
            }
        }
    }

    private function hasOrders(PurchaseRequest $pr, ?int $exceptOrderId = null): bool
    {
        return $this->activeOrders($pr, $exceptOrderId)->isNotEmpty();
    }

    private function activeOrders(PurchaseRequest $pr, ?int $exceptOrderId): Collection
    {
        return $pr->purchaseOrders->filter(fn (PurchaseOrder $po) => $po->status !== 'cancelled' && (int) $po->id !== (int) $exceptOrderId);
    }

    /** @return array<string, float> */
    private function orderedByKey(PurchaseRequest $pr, ?int $exceptOrderId): array
    {
        $ordered = [];
        foreach ($this->activeOrders($pr, $exceptOrderId) as $po) {
            $received = $po->status === 'closed' ? GoodsReceiptItem::getReceivedByPoItem((int) $po->id) : null;
            foreach ($po->items as $item) {
                $key = $this->key($item->stock_item_id, $item->item_name);
                $ordered[$key] = ($ordered[$key] ?? 0.0) + (float) ($received === null ? $item->quantity : ($received[$item->id] ?? 0));
            }
        }

        return $ordered;
    }

    private function key($stockItemId, ?string $name): string
    {
        return $stockItemId ? 'id:' . (int) $stockItemId : 'name:' . mb_strtolower(trim((string) $name));
    }
}
