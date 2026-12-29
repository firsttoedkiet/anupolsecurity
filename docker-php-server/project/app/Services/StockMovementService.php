<?php

namespace App\Services;

use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
    /** @var array<string, bool> */
    protected array $columnExistsCache = [];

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

        return DB::transaction(function () use ($stockItemId, $quantity, $note, $parentId, $createdBy, $goodsReceiptId, $reference, $occurredAt) {
            $item = $this->resolveStockItem($stockItemId, $parentId, true);
            $pid = $parentId ?? $item->parent_id;
            $this->assertWarehouseNotFrozen((int) $item->warehouse_id, $pid);

            $item->quantity += $quantity;
            $item->save();

            return $this->createMovement(
                'receive',
                $item->id,
                $quantity,
                null,
                null,
                $note,
                $pid,
                $createdBy,
                null,
                $reference,
                $goodsReceiptId,
                $occurredAt
            );
        }, 3);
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
        ?CarbonInterface $occurredAt = null,
        bool $allowNegative = false,
        ?int $approvedBy = null,
        ?string $reason = null
    ): StockMovement {
        $this->validateQuantity($quantity);

        return DB::transaction(function () use ($stockItemId, $quantity, $note, $parentId, $createdBy, $stockRequisitionId, $reference, $occurredAt, $allowNegative, $approvedBy, $reason) {
            $item = $this->resolveStockItem($stockItemId, $parentId, true);
            $pid = $parentId ?? $item->parent_id;
            $this->assertWarehouseNotFrozen((int) $item->warehouse_id, $pid);

            $goingNegative = $item->quantity < $quantity;
            if ($goingNegative) {
                $trimmedReason = trim((string) $reason);
                if (!($allowNegative === true && $approvedBy !== null && $trimmedReason !== '')) {
                    $this->validateStockAvailable($item, $quantity);
                }
            }

            $item->quantity -= $quantity;
            $item->save();

            return $this->createMovement(
                'issue',
                $item->id,
                $quantity,
                null,
                null,
                $note,
                $pid,
                $createdBy,
                $stockRequisitionId,
                $reference,
                null,
                $occurredAt,
                null,
                null,
                $goingNegative ? $approvedBy : null,
                $goingNegative ? trim((string) $reason) : null
            );
        }, 3);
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

        return DB::transaction(function () use ($stockItemId, $toWarehouseId, $quantity, $note, $parentId, $createdBy, $occurredAt) {
            $sourceMeta = $this->resolveStockItem($stockItemId, $parentId, false);
            if ($sourceMeta->warehouse_id == $toWarehouseId) {
                throw new InvalidArgumentException(__('คลังปลายทางต้องต่างจากคลังต้นทาง'));
            }

            $pid = $parentId ?? $sourceMeta->parent_id;
            $toItemMeta = $this->findOrCreateStockItemInWarehouse($sourceMeta, $toWarehouseId, $pid);

            $ids = [(int) $sourceMeta->id, (int) $toItemMeta->id];
            sort($ids);

            $locked = [];
            foreach ($ids as $id) {
                $locked[$id] = StockItem::where('id', $id)->lockForUpdate()->firstOrFail();
            }

            $item = $locked[(int) $sourceMeta->id];
            $toItem = $locked[(int) $toItemMeta->id];

            $this->assertWarehouseNotFrozen((int) $item->warehouse_id, $pid);
            $this->assertWarehouseNotFrozen((int) $toWarehouseId, $pid);

            $this->validateStockAvailable($item, $quantity);

            $item->quantity -= $quantity;
            $item->save();

            $toItem->quantity += $quantity;
            $toItem->save();

            return $this->createMovement(
                'transfer',
                $item->id,
                $quantity,
                $toWarehouseId,
                $toItem->id,
                $note,
                $pid,
                $createdBy,
                null,
                null,
                null,
                $occurredAt
            );
        }, 3);
    }

    /**
     * ปรับยอดสต็อก (สำหรับตรวจนับสต็อก WH-05)
     *
     * @throws InvalidArgumentException
     */
    public function adjust(
        int $stockItemId,
        int $newQuantity,
        ?string $reason = null,
        ?int $parentId = null,
        ?int $createdBy = null,
        ?string $reference = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?CarbonInterface $occurredAt = null
    ): StockMovement {
        if ($newQuantity < 0) {
            throw new InvalidArgumentException(__('จำนวนหลังปรับยอดต้องไม่ติดลบ'));
        }

        return DB::transaction(function () use ($stockItemId, $newQuantity, $reason, $parentId, $createdBy, $reference, $referenceType, $referenceId, $occurredAt) {
            $item = $this->resolveStockItem($stockItemId, $parentId, true);
            $pid = $parentId ?? $item->parent_id;

            $delta = $newQuantity - (int) $item->quantity;
            $item->quantity = $newQuantity;
            $item->save();

            return $this->createMovement(
                'adjustment',
                $item->id,
                $delta,
                null,
                null,
                $reason,
                $pid,
                $createdBy,
                null,
                $reference,
                null,
                $occurredAt,
                $referenceType,
                $referenceId
            );
        }, 3);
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

    /**
     * บล็อกความเคลื่อนไหวรับ/จ่าย/โอน หากคลังกำลังอยู่ในรอบตรวจนับที่เปิดระงับการรับ–จ่าย (freeze_stock_movements = true)
     *
     * @throws InvalidArgumentException
     */
    protected function assertWarehouseNotFrozen(int $warehouseId, ?int $parentId = null): void
    {
        if (!array_key_exists('stock_counts.freeze_stock_movements', $this->columnExistsCache)) {
            $this->columnExistsCache['stock_counts.freeze_stock_movements'] =
                Schema::hasTable('stock_counts') && Schema::hasColumn('stock_counts', 'freeze_stock_movements');
        }

        if (!$this->columnExistsCache['stock_counts.freeze_stock_movements']) {
            return;
        }

        $query = StockCount::where('warehouse_id', $warehouseId)
            ->where('freeze_stock_movements', true)
            // เริ่มระงับเมื่อถึงเวลาตัดยอด ใบที่ตั้งเวลาไว้ล่วงหน้ายังรับ–จ่ายได้
            ->where(fn ($q) => $q->whereNull('cutoff_at')->orWhere('cutoff_at', '<=', now()))
            ->whereNotIn('status', ['verified', 'cancelled'])
            // Flow 04: ส่งกลับไปแก้ใบเบิกแล้ว คลังต้องรับ–จ่ายได้จนกว่าจะเริ่มนับใหม่
            ->where(fn ($q) => $q->where('status', '!=', 'on_hold')->orWhere('disbursement_issue', false));

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        }

        $activeCount = $query->first(['id', 'count_no', 'status']);
        if ($activeCount) {
            throw new InvalidArgumentException(
                __('ไม่สามารถเคลื่อนไหวสต็อกได้ เนื่องจากคลังนี้กำลังอยู่ในรอบตรวจนับที่ระงับการรับ–จ่าย') . ' (' . $activeCount->count_no . ')'
            );
        }
    }

    protected function resolveStockItem(int $stockItemId, ?int $parentId, bool $lockForUpdate = false): StockItem
    {
        $query = StockItem::where('id', $stockItemId);

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        }

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $item = $query->firstOrFail();
        return $item;
    }

    protected function hasMovementColumn(string $column): bool
    {
        if (!array_key_exists($column, $this->columnExistsCache)) {
            $this->columnExistsCache[$column] = Schema::hasColumn('stock_movements', $column);
        }

        return $this->columnExistsCache[$column];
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
        ?CarbonInterface $occurredAt = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $allowNegativeApprovedBy = null,
        ?string $allowNegativeReason = null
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
        if ($referenceType !== null && $this->hasMovementColumn('reference_type')) {
            $movement->reference_type = $referenceType;
        }
        if ($referenceId !== null && $this->hasMovementColumn('reference_id')) {
            $movement->reference_id = $referenceId;
        }
        if ($allowNegativeApprovedBy !== null && $this->hasMovementColumn('allow_negative_approved_by')) {
            $movement->allow_negative_approved_by = $allowNegativeApprovedBy;
        }
        if ($allowNegativeReason !== null && $this->hasMovementColumn('allow_negative_reason')) {
            $movement->allow_negative_reason = $allowNegativeReason;
        }
        if ($occurredAt !== null) {
            $movement->created_at = $occurredAt;
            $movement->updated_at = $occurredAt;
        }
        $movement->save();

        return $movement;
    }

    public function isManualEditable(StockMovement $movement): bool
    {
        return $movement->goods_receipt_id === null
            && $movement->stock_requisition_id === null
            && $movement->type !== 'adjustment'
            && !in_array($movement->reference_type, ['stock_count', 'uniform_return'], true);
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

            $this->assertItemsNotFrozen([$movement->stock_item_id, $movement->to_stock_item_id], $parentId);
            $this->reverseManualMovementEffects($movement);
            $movement->delete();
        }, 3);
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

            $this->assertItemsNotFrozen([$locked->stock_item_id, $locked->to_stock_item_id, $stockItemId], $parentId);
            if ($toWarehouseId !== null) {
                $this->assertWarehouseNotFrozen($toWarehouseId, $parentId);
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
        }, 3);
    }

    /**
     * @param array<int, int|null> $stockItemIds
     */
    protected function assertItemsNotFrozen(array $stockItemIds, int $parentId): void
    {
        $warehouseIds = StockItem::whereIn('id', array_filter($stockItemIds))->whereNotNull('warehouse_id')->distinct()->pluck('warehouse_id');
        foreach ($warehouseIds as $warehouseId) {
            $this->assertWarehouseNotFrozen((int) $warehouseId, $parentId);
        }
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
