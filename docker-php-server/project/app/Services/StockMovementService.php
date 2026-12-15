<?php

namespace App\Services;

use App\Models\StockItem;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Service สำหรับการรับเข้า/จ่ายออก/โอนสินค้าระหว่างคลัง
 *
 * ตัวอย่างการใช้งานจาก Module อื่น:
 *
 *   $service = app(StockMovementService::class);
 *
 *   // รับเข้าคลัง
 *   $movement = $service->receive($stockItemId, $quantity, 'รับจากผู้ขาย', parentId(), Auth::id());
 *
 *   // จ่ายออก
 *   $movement = $service->issue($stockItemId, $quantity, 'จ่ายให้ยาม', parentId(), Auth::id());
 *
 *   // โอนระหว่างคลัง
 *   $movement = $service->transfer($stockItemId, $toWarehouseId, $quantity, null, parentId(), Auth::id());
 *
 * @throws InvalidArgumentException เมื่อจำนวนไม่เพียงพอ หรือข้อมูลไม่ถูกต้อง
 */

class StockMovementService
{
    /**
     * รับเข้าคลัง - เพิ่มจำนวนสินค้า
     *
     * @param int $stockItemId
     * @param int $quantity
     * @param string|null $note
     * @param int|null $parentId
     * @param int|null $createdBy
     * @return StockMovement
     * @throws InvalidArgumentException
     */
    public function receive(
        int $stockItemId,
        int $quantity,
        ?string $note = null,
        ?int $parentId = null,
        ?int $createdBy = null,
        ?int $goodsReceiptId = null,
        ?string $reference = null,
        ?CarbonInterface $occurredAt = null
    ): StockMovement {
        $this->validateQuantity($quantity);

        $item = $this->resolveStockItem($stockItemId, $parentId);
        $pid = $parentId ?? $item->parent_id;

        return DB::transaction(function () use ($item, $quantity, $note, $pid, $createdBy, $goodsReceiptId, $reference, $occurredAt) {
            $item->quantity += $quantity;
            $item->save();

            return $this->createMovement('receive', $item->id, $quantity, null, null, $note, $pid, $createdBy, null, $reference, $goodsReceiptId, $occurredAt);
        });
    }

    /**
     * จ่ายออกจากคลัง - ลดจำนวนสินค้า
     *
     * @param int $stockItemId
     * @param int $quantity
     * @param string|null $note
     * @param int|null $parentId
     * @param int|null $createdBy
     * @return StockMovement
     * @throws InvalidArgumentException
     */
    public function issue(
        int $stockItemId,
        int $quantity,
        ?string $note = null,
        ?int $parentId = null,
        ?int $createdBy = null,
        ?int $stockRequisitionId = null,
        ?string $reference = null,
        ?CarbonInterface $occurredAt = null
    ): StockMovement {
        $this->validateQuantity($quantity);

        $item = $this->resolveStockItem($stockItemId, $parentId);
        $this->validateStockAvailable($item, $quantity);
        $pid = $parentId ?? $item->parent_id;

        return DB::transaction(function () use ($item, $quantity, $note, $pid, $createdBy, $stockRequisitionId, $reference, $occurredAt) {
            $item->quantity -= $quantity;
            $item->save();

            return $this->createMovement('issue', $item->id, $quantity, null, null, $note, $pid, $createdBy, $stockRequisitionId, $reference, null, $occurredAt);
        });
    }

    /**
     * โอนระหว่างคลัง
     *
     * @param int $stockItemId คลังต้นทาง
     * @param int $toWarehouseId คลังปลายทาง
     * @param int $quantity
     * @param string|null $note
     * @param int|null $parentId
     * @param int|null $createdBy
     * @return StockMovement
     * @throws InvalidArgumentException
     */
    public function transfer(
        int $stockItemId,
        int $toWarehouseId,
        int $quantity,
        ?string $note = null,
        ?int $parentId = null,
        ?int $createdBy = null,
        ?CarbonInterface $occurredAt = null
    ): StockMovement {
        $this->validateQuantity($quantity);

        $item = $this->resolveStockItem($stockItemId, $parentId);
        $this->validateStockAvailable($item, $quantity);

        if ($item->warehouse_id == $toWarehouseId) {
            throw new InvalidArgumentException(__('คลังปลายทางต้องต่างจากคลังต้นทาง'));
        }

        $pid = $parentId ?? $item->parent_id;

        return DB::transaction(function () use ($item, $toWarehouseId, $quantity, $note, $pid, $createdBy, $occurredAt) {
            $toItem = $this->findOrCreateStockItemInWarehouse($item, $toWarehouseId, $pid);

            $item->quantity -= $quantity;
            $item->save();

            $toItem->quantity += $quantity;
            $toItem->save();

            return $this->createMovement('transfer', $item->id, $quantity, $toWarehouseId, $toItem->id, $note, $pid, $createdBy, null, null, null, $occurredAt);
        });
    }

    protected function validateQuantity(int $quantity): void
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException(__('จำนวนต้องมากกว่า 0'));
        }
    }

    protected function validateStockAvailable(StockItem $item, int $quantity): void
    {
        if ($item->quantity < $quantity) {
            throw new InvalidArgumentException(__('จำนวนในคลังไม่เพียงพอ') . ' (' . $item->quantity . ')');
        }
    }

    protected function resolveStockItem(int $stockItemId, ?int $parentId): StockItem
    {
        $query = StockItem::where('id', $stockItemId);

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        }

        $item = $query->firstOrFail();
        return $item;
    }

    protected function findOrCreateStockItemInWarehouse(StockItem $sourceItem, int $warehouseId, int $parentId): StockItem
    {
        $toItem = StockItem::where('parent_id', $parentId)
            ->where('warehouse_id', $warehouseId)
            ->where('category_id', $sourceItem->category_id)
            ->where('name', $sourceItem->name)
            ->where('size', $sourceItem->size)
            ->where('type', $sourceItem->type)
            ->first();

        if (!$toItem) {
            $toItem = new StockItem();
            $toItem->equipment_code = StockItem::generateEquipmentCode($parentId);
            $toItem->category_id = $sourceItem->category_id;
            $toItem->name = $sourceItem->name;
            $toItem->type = $sourceItem->type;
            $toItem->size = $sourceItem->size;
            $toItem->quantity = 0;
            $toItem->unit_price = $sourceItem->unit_price;
            $toItem->description = $sourceItem->description;
            $toItem->brand_model = $sourceItem->brand_model;
            $toItem->warehouse_id = $warehouseId;
            $toItem->parent_id = $parentId;
            $toItem->save();
        }

        return $toItem;
    }

    protected function createMovement(
        string $type,
        int $stockItemId,
        int $quantity,
        ?int $toWarehouseId,
        ?int $toStockItemId,
        ?string $note,
        int $parentId,
        ?int $createdBy,
        ?int $stockRequisitionId = null,
        ?string $reference = null,
        ?int $goodsReceiptId = null,
        ?CarbonInterface $occurredAt = null
    ): StockMovement {
        $movement = new StockMovement();
        $movement->type = $type;
        $movement->stock_item_id = $stockItemId;
        $movement->quantity = $quantity;
        $movement->to_warehouse_id = $toWarehouseId;
        $movement->to_stock_item_id = $toStockItemId;
        $movement->note = $note;
        $movement->reference = $reference;
        $movement->parent_id = $parentId;
        $movement->created_by = $createdBy;
        $movement->stock_requisition_id = $stockRequisitionId;
        $movement->goods_receipt_id = $goodsReceiptId;
        if ($occurredAt !== null) {
            $movement->created_at = $occurredAt;
            $movement->updated_at = $occurredAt;
        }
        $movement->save();

        return $movement;
    }

    public function isManualEditable(StockMovement $movement): bool
    {
        return $movement->goods_receipt_id === null && $movement->stock_requisition_id === null;
    }

    /**
     * ลบรายการเคลื่อนไหวที่บันทึกด้วยมือ และย้อนผลต่อยอดสต็อก
     *
     * @throws InvalidArgumentException
     */
    public function deleteManualMovement(int $movementId, int $parentId): void
    {
        DB::transaction(function () use ($movementId, $parentId) {
            $movement = StockMovement::query()
                ->where('parent_id', $parentId)
                ->lockForUpdate()
                ->findOrFail($movementId);

            if (!$this->isManualEditable($movement)) {
                throw new InvalidArgumentException(__('ไม่สามารถลบรายการที่เชื่อมกับเอกสารอื่นได้'));
            }

            $this->reverseManualMovementEffects($movement);
            $movement->delete();
        });
    }

    /**
     * แก้ไขรายการเคลื่อนไหวที่บันทึกด้วยมือ (ย้อนผลเดิมแล้วบันทึกผลใหม่)
     *
     * @throws InvalidArgumentException
     */
    public function updateManualMovement(
        int $movementId,
        int $parentId,
        string $type,
        int $stockItemId,
        int $quantity,
        ?int $toWarehouseId,
        ?string $note,
        ?CarbonInterface $occurredAt
    ): void {
        $this->validateQuantity($quantity);

        DB::transaction(function () use ($movementId, $parentId, $type, $stockItemId, $quantity, $toWarehouseId, $note, $occurredAt) {
            $locked = StockMovement::query()
                ->where('parent_id', $parentId)
                ->lockForUpdate()
                ->findOrFail($movementId);

            if (!$this->isManualEditable($locked)) {
                throw new InvalidArgumentException(__('ไม่สามารถแก้ไขรายการที่เชื่อมกับเอกสารอื่นได้'));
            }

            $this->reverseManualMovementEffects($locked);

            $newSource = $this->resolveStockItem($stockItemId, $parentId);
            $locked->type = $type;
            $locked->stock_item_id = $newSource->id;
            $locked->quantity = $quantity;
            $locked->note = $note;
            $locked->to_warehouse_id = null;
            $locked->to_stock_item_id = null;

            if ($type === 'transfer') {
                if ($toWarehouseId === null) {
                    throw new InvalidArgumentException(__('กรุณาเลือกคลังปลายทาง'));
                }
                if ((int) $newSource->warehouse_id === (int) $toWarehouseId) {
                    throw new InvalidArgumentException(__('คลังปลายทางต้องต่างจากคลังต้นทาง'));
                }
                $toItem = $this->findOrCreateStockItemInWarehouse($newSource, $toWarehouseId, $parentId);
                $locked->to_warehouse_id = $toWarehouseId;
                $locked->to_stock_item_id = $toItem->id;
            }

            $this->applyManualMovementEffects($locked);

            if ($occurredAt !== null) {
                $locked->created_at = $occurredAt;
                $locked->updated_at = $occurredAt;
            } else {
                $locked->updated_at = now();
            }
            $locked->timestamps = false;
            $locked->save();
        });
    }

    protected function reverseManualMovementEffects(StockMovement $m): void
    {
        match ($m->type) {
            'receive' => $this->reverseReceiveMovement($m),
            'issue' => $this->reverseIssueMovement($m),
            'transfer' => $this->reverseTransferMovement($m),
            default => throw new InvalidArgumentException(__('ประเภทการเคลื่อนไหวไม่ถูกต้อง')),
        };
    }

    protected function reverseReceiveMovement(StockMovement $m): void
    {
        $item = StockItem::lockForUpdate()->findOrFail($m->stock_item_id);
        if ($item->quantity < $m->quantity) {
            throw new InvalidArgumentException(__('ไม่สามารถย้อนรับเข้าได้ ยอดคงเหลือไม่พอ'));
        }
        $item->quantity -= $m->quantity;
        $item->save();
    }

    protected function reverseIssueMovement(StockMovement $m): void
    {
        $item = StockItem::lockForUpdate()->findOrFail($m->stock_item_id);
        $item->quantity += $m->quantity;
        $item->save();
    }

    protected function reverseTransferMovement(StockMovement $m): void
    {
        if ($m->to_stock_item_id === null) {
            throw new InvalidArgumentException(__('ข้อมูลการโอนไม่สมบูรณ์'));
        }
        $ids = [(int) $m->stock_item_id, (int) $m->to_stock_item_id];
        sort($ids);
        $first = StockItem::lockForUpdate()->findOrFail($ids[0]);
        $second = StockItem::lockForUpdate()->findOrFail($ids[1]);
        $dest = $first->id === $m->to_stock_item_id ? $first : $second;
        $source = $first->id === $m->stock_item_id ? $first : $second;

        if ($dest->quantity < $m->quantity) {
            throw new InvalidArgumentException(__('ไม่สามารถย้อนการโอนได้ ยอดที่คลังปลายทางไม่พอ'));
        }

        $dest->quantity -= $m->quantity;
        $dest->save();

        $source->quantity += $m->quantity;
        $source->save();
    }

    protected function applyManualMovementEffects(StockMovement $m): void
    {
        match ($m->type) {
            'receive' => $this->forwardReceiveMovement($m),
            'issue' => $this->forwardIssueMovement($m),
            'transfer' => $this->forwardTransferMovement($m),
            default => throw new InvalidArgumentException(__('ประเภทการเคลื่อนไหวไม่ถูกต้อง')),
        };
    }

    protected function forwardReceiveMovement(StockMovement $m): void
    {
        $item = StockItem::lockForUpdate()->findOrFail($m->stock_item_id);
        $item->quantity += $m->quantity;
        $item->save();
    }

    protected function forwardIssueMovement(StockMovement $m): void
    {
        $item = StockItem::lockForUpdate()->findOrFail($m->stock_item_id);
        $this->validateStockAvailable($item, $m->quantity);
        $item->quantity -= $m->quantity;
        $item->save();
    }

    protected function forwardTransferMovement(StockMovement $m): void
    {
        if ($m->to_stock_item_id === null) {
            throw new InvalidArgumentException(__('ข้อมูลการโอนไม่สมบูรณ์'));
        }

        $ids = [(int) $m->stock_item_id, (int) $m->to_stock_item_id];
        sort($ids);
        $first = StockItem::lockForUpdate()->findOrFail($ids[0]);
        $second = StockItem::lockForUpdate()->findOrFail($ids[1]);
        $source = $first->id === $m->stock_item_id ? $first : $second;
        $dest = $first->id === $m->to_stock_item_id ? $first : $second;

        $this->validateStockAvailable($source, $m->quantity);

        $source->quantity -= $m->quantity;
        $source->save();

        $dest->quantity += $m->quantity;
        $dest->save();
    }
}
