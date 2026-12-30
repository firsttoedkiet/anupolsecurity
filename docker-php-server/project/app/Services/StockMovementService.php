<?php

namespace App\Services;

use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\StockRequisition;
use App\Models\Warehouse;
use App\Services\Warehouse\StockAlertService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
            $this->assertItemsNotFrozen([(int) $item->id], (int) $pid);

            $item->quantity += $quantity;
            $item->save();
            $this->scheduleAlertCheck($item->id, $item->quantity - $quantity, 'receive', $reference);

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
            $this->assertItemsNotFrozen([(int) $item->id], (int) $pid);

            $goingNegative = $item->quantity < $quantity;
            if ($goingNegative) {
                $trimmedReason = trim((string) $reason);
                if (!($allowNegative === true && $approvedBy !== null && $trimmedReason !== '')) {
                    $this->validateStockAvailable($item, $quantity);
                }
            }

            $item->quantity -= $quantity;
            $item->save();
            $this->scheduleAlertCheck(
                $item->id,
                $item->quantity + $quantity,
                $stockRequisitionId ? 'requisition' : 'issue',
                $reference ?: ($stockRequisitionId ? StockRequisition::whereKey($stockRequisitionId)->value('requisition_no') : null)
            );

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
        ?CarbonInterface $occurredAt = null,
        bool $downgradeToSecondHand = false
    ): StockMovement {
        $this->validateQuantity($quantity);

        return DB::transaction(function () use ($stockItemId, $toWarehouseId, $quantity, $note, $parentId, $createdBy, $occurredAt, $downgradeToSecondHand) {
            $sourceMeta = $this->resolveStockItem($stockItemId, $parentId, false);
            if ($sourceMeta->warehouse_id == $toWarehouseId) {
                throw new InvalidArgumentException(__('คลังปลายทางต้องต่างจากคลังต้นทาง'));
            }

            $pid = $parentId ?? $sourceMeta->parent_id;
            $toItemMeta = $this->findOrCreateStockItemInWarehouse($sourceMeta, $toWarehouseId, $pid, $downgradeToSecondHand);

            $ids = [(int) $sourceMeta->id, (int) $toItemMeta->id];
            sort($ids);

            $locked = [];
            foreach ($ids as $id) {
                $locked[$id] = StockItem::where('id', $id)->lockForUpdate()->firstOrFail();
            }

            $item = $locked[(int) $sourceMeta->id];
            $toItem = $locked[(int) $toItemMeta->id];

            $this->assertItemsNotFrozen([(int) $item->id, (int) $toItem->id], (int) $pid);

            $this->validateStockAvailable($item, $quantity);

            $item->quantity -= $quantity;
            $item->save();

            $toItem->quantity += $quantity;
            $toItem->save();
            $this->scheduleAlertCheck($item->id, $item->quantity + $quantity, 'transfer');
            $this->scheduleAlertCheck($toItem->id, $toItem->quantity - $quantity, 'receive');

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
     * ขายออก - ลดยอดและเก็บราคาขายกับผู้ซื้อไว้ในคลัง (ไม่ลงบัญชีให้อัตโนมัติ)
     *
     * @throws InvalidArgumentException
     */
    public function sell(
        int $stockItemId,
        int $quantity,
        float $unitSalePrice,
        ?string $buyerName = null,
        ?string $note = null,
        ?int $parentId = null,
        ?int $createdBy = null,
        ?CarbonInterface $occurredAt = null
    ): StockMovement {
        return $this->removeFromStock('sell', $stockItemId, $quantity, $note, $parentId, $createdBy, $occurredAt, [
            'unit_sale_price' => $unitSalePrice,
            'counterparty_name' => $buyerName,
        ]);
    }

    /**
     * ตัดจำหน่าย - ลดยอดสินค้าที่เสียหายหรือเลิกใช้ ต้องมีเหตุผลเสมอ
     *
     * @throws InvalidArgumentException
     */
    public function dispose(
        int $stockItemId,
        int $quantity,
        string $reason,
        ?string $receiverName = null,
        ?int $parentId = null,
        ?int $createdBy = null,
        ?CarbonInterface $occurredAt = null
    ): StockMovement {
        return $this->removeFromStock('dispose', $stockItemId, $quantity, $reason, $parentId, $createdBy, $occurredAt, [
            'counterparty_name' => $receiverName,
        ]);
    }

    /** @param array<string, mixed> $sale */
    private function removeFromStock(string $type, int $stockItemId, int $quantity, ?string $note, ?int $parentId, ?int $createdBy, ?CarbonInterface $occurredAt, array $sale): StockMovement
    {
        $this->validateQuantity($quantity);
        $sale = $this->saleAttributes($type, $quantity, $note, $sale);

        return DB::transaction(function () use ($type, $stockItemId, $quantity, $note, $parentId, $createdBy, $occurredAt, $sale) {
            $item = $this->resolveStockItem($stockItemId, $parentId, true);
            $pid = (int) ($parentId ?? $item->parent_id);
            $this->assertItemsNotFrozen([(int) $item->id], $pid);
            $this->validateStockAvailable($item, $quantity);

            $item->quantity -= $quantity;
            $item->save();
            $this->scheduleAlertCheck($item->id, $item->quantity + $quantity, $type);

            return $this->createMovement($type, $item->id, $quantity, null, null, $note, $pid, $createdBy, null, null, null, $occurredAt, sale: $sale);
        }, 3);
    }

    /**
     * ตรวจและจัดข้อมูลการขาย/ตัดจำหน่าย ประเภทอื่นคืนค่าว่างเพื่อล้างของเดิมเมื่อแก้รายการ
     *
     * @param  array<string, mixed>  $sale
     * @return array{unit_sale_price: ?float, total_sale_amount: ?float, counterparty_name: ?string}
     */
    protected function saleAttributes(string $type, int $quantity, ?string $note, array $sale): array
    {
        $price = null;
        if ($type === 'sell') {
            if (!is_numeric($sale['unit_sale_price'] ?? null) || (float) $sale['unit_sale_price'] < 0) {
                throw new InvalidArgumentException(__('กรุณาระบุราคาขายต่อหน่วย'));
            }
            $price = round((float) $sale['unit_sale_price'], 2);
        }
        if ($type === 'dispose' && trim((string) $note) === '') {
            throw new InvalidArgumentException(__('กรุณาระบุเหตุผลการตัดจำหน่าย'));
        }
        $name = in_array($type, ['sell', 'dispose'], true) ? trim((string) ($sale['counterparty_name'] ?? '')) : '';

        return [
            'unit_sale_price' => $price,
            'total_sale_amount' => $price === null ? null : round($price * $quantity, 2),
            'counterparty_name' => $name === '' ? null : $name,
        ];
    }

    /**
     * รับเข้าด้วยมือหรือสแกน: สภาพสินค้าต้องตรงกับคลังที่สินค้าอยู่
     *
     * @throws InvalidArgumentException
     */
    public function assertReceivableByHand(int $stockItemId, ?int $parentId = null): void
    {
        $item = $this->resolveStockItem($stockItemId, $parentId);
        if ($item->warehouse && !$item->warehouse->accepts($item->conditionKey())) {
            throw new InvalidArgumentException(__('รับเข้าไม่ได้ สินค้า:condition ไม่ตรงกับ:warehouse', [
                'condition' => $item->conditionLabel(),
                'warehouse' => __(Warehouse::$stockConditions[$item->warehouse->stock_condition]) . ' (' . $item->warehouse->name . ')',
            ]));
        }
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
            $this->scheduleAlertCheck($item->id, $newQuantity - $delta, 'adjustment', $reference);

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
     * ข้อ 20: บล็อกความเคลื่อนไหวรับ/จ่าย/โอน เฉพาะสินค้าที่อยู่ในใบนับซึ่งเปิดระงับและยังไม่ส่งผลนับ (draft/recount/rejected)
     *
     * @param  array<int, int|null>  $stockItemIds
     * @throws InvalidArgumentException
     */
    protected function assertItemsNotFrozen(array $stockItemIds, ?int $parentId = null): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $stockItemIds))));
        if ($ids === []) {
            return;
        }

        if (!array_key_exists('stock_counts.freeze_stock_movements', $this->columnExistsCache)) {
            $this->columnExistsCache['stock_counts.freeze_stock_movements'] =
                Schema::hasTable('stock_counts') && Schema::hasColumn('stock_counts', 'freeze_stock_movements');
        }

        if (!$this->columnExistsCache['stock_counts.freeze_stock_movements']) {
            return;
        }

        $query = StockCount::query()
            ->where('freeze_stock_movements', true)
            // เริ่มระงับเมื่อถึงเวลาตัดยอด ใบที่ตั้งเวลาไว้ล่วงหน้ายังรับ–จ่ายได้
            ->where(fn ($q) => $q->whereNull('cutoff_at')->orWhere('cutoff_at', '<=', now()))
            // ระงับเฉพาะช่วงที่ยังรอส่งผลนับ (draft / recount / rejected) พอส่งผลนับแล้วปล่อยทันที
            ->whereIn('status', ['draft', 'recount', 'rejected'])
            ->whereHas('items', fn ($q) => $q->whereIn('stock_item_id', $ids));

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        }

        $activeCount = $query->with(['items' => fn ($q) => $q->whereIn('stock_item_id', $ids)->with('stockItem')])
            ->first(['id', 'count_no', 'status']);

        if ($activeCount) {
            $frozenItemName = $activeCount->items->first()?->stockItem?->name ?? '-';
            throw new InvalidArgumentException(
                __('ไม่สามารถเคลื่อนไหวสินค้า :item ได้ เนื่องจากกำลังอยู่ในรอบตรวจนับที่ระงับการรับ–จ่าย (:count)', [
                    'item' => $frozenItemName,
                    'count' => $activeCount->count_no,
                ])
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

    protected function findOrCreateStockItemInWarehouse(StockItem $sourceItem, int $warehouseId, int $parentId, bool $downgradeToSecondHand = false): StockItem
    {
        $warehouse = Warehouse::where('parent_id', $parentId)->findOrFail($warehouseId);
        $sourceCondition = $sourceItem->conditionKey();
        $targetCondition = $downgradeToSecondHand ? 'second_hand' : $sourceCondition;
        if (!$warehouse->accepts($targetCondition)) {
            throw new InvalidArgumentException($targetCondition === 'second_hand'
                ? __('โอนสินค้ามือสองเข้าคลังมือหนึ่งไม่ได้')
                : __('โอนสินค้ามือหนึ่งเข้าคลังมือสองไม่ได้ ถ้าต้องการเปลี่ยนเป็นของมือสอง ให้เลือก "โอนปรับสภาพเป็นมือสอง"'));
        }
        if ($sourceCondition === 'new' && $targetCondition === 'second_hand') {
            $resale = round($sourceItem->effectiveGuardDeductPrice() * (float) config('warehouse.second_hand_price_rate', 0.5), 2);

            return $this->findOrCreateSecondHandItem($sourceItem, $resale, (float) $sourceItem->unit_price, $warehouseId, $parentId);
        }

        $toItem = StockItem::where('parent_id', $parentId)
            ->where('warehouse_id', $warehouseId)
            ->where('category_id', $sourceItem->category_id)
            ->where('name', $sourceItem->name)
            ->where('size', $sourceItem->size)
            ->where('type', $sourceItem->type)
            ->where('item_condition', $targetCondition)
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
            $toItem->selling_price = $sourceItem->selling_price;
            $toItem->guard_deduct_price = $sourceItem->guard_deduct_price;
            $toItem->item_condition = $targetCondition;
            $toItem->description = $sourceItem->description;
            $toItem->brand_model = $sourceItem->brand_model;
            $toItem->warehouse_id = $warehouseId;
            $toItem->parent_id = $parentId;
            $toItem->save();
        }

        return $toItem;
    }

    /**
     * สินค้ามือสองของสินค้านี้ในคลังที่ระบุ รหัสลงท้าย -2ND ใช้ร่วมกันทั้งรับคืนชุดและโอนปรับสภาพ
     */
    public function findOrCreateSecondHandItem(StockItem $source, float $resalePrice, float $unitCost, ?int $warehouseId, int $parentId): StockItem
    {
        $base = preg_replace('/-2ND$/i', '', trim((string) $source->equipment_code)) ?: 'EQ-' . $source->id;
        $code = $base . '-2ND';
        // รหัสสินค้าห้ามซ้ำทั้งบริษัท ถ้ารหัสหลักอยู่คลังอื่นแล้วให้ใส่เลขคลังกำกับ
        $codeInWarehouse = $base . '-W' . $warehouseId . '-2ND';

        $existing = StockItem::where('parent_id', $parentId)
            ->whereIn('equipment_code', [$code, $codeInWarehouse])
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->lockForUpdate()
            ->first();
        if ($existing) {
            return $existing;
        }

        $codeTaken = StockItem::withTrashed()->where('parent_id', $parentId)->where('equipment_code', $code)->exists();

        return StockItem::create([
            'equipment_code' => $codeTaken ? $codeInWarehouse : $code,
            'category_id' => $source->category_id,
            'name' => str_contains((string) $source->name, 'มือสอง') ? $source->name : $source->name . ' (มือสอง)',
            'type' => $source->type,
            'size' => $source->size,
            'quantity' => 0,
            'unit_price' => $unitCost,
            'selling_price' => $resalePrice,
            'guard_deduct_price' => $resalePrice,
            'item_condition' => 'second_hand',
            'min_stock' => 0,
            'description' => $source->description,
            'brand_model' => $source->brand_model,
            'parent_id' => $parentId,
            'warehouse_id' => $warehouseId,
        ]);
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
        ?string $allowNegativeReason = null,
        array $sale = []
    ): StockMovement {
        $movement = new StockMovement();
        $movement->fill($sale);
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
            $before = $this->lockedQuantities([$movement->stock_item_id, $movement->to_stock_item_id]);
            $this->reverseManualMovementEffects($movement);
            $movement->delete();
            $this->scheduleAlertChecks($before);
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
        ?CarbonInterface $occurredAt,
        array $sale = [],
        bool $downgradeToSecondHand = false
    ): void {
        $this->validateQuantity($quantity);

        $sale = $this->saleAttributes($type, $quantity, $note, $sale);

        DB::transaction(function () use ($movementId, $parentId, $type, $stockItemId, $quantity, $toWarehouseId, $note, $occurredAt, $sale, $downgradeToSecondHand) {
            $locked = StockMovement::query()
                ->where('parent_id', $parentId)
                ->lockForUpdate()
                ->findOrFail($movementId);

            if (!$this->isManualEditable($locked)) {
                throw new InvalidArgumentException(__('ไม่สามารถแก้ไขรายการที่เชื่อมกับเอกสารอื่นได้'));
            }

            $this->assertItemsNotFrozen([$locked->stock_item_id, $locked->to_stock_item_id, $stockItemId], $parentId);
            $before = $this->lockedQuantities([$locked->stock_item_id, $locked->to_stock_item_id, $stockItemId]);
            $this->reverseManualMovementEffects($locked);

            $newSource = $this->resolveStockItem($stockItemId, $parentId);
            if ($type === 'receive') {
                $this->assertReceivableByHand($newSource->id, $parentId);
            }
            $locked->fill($sale);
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
                $toItem = $this->findOrCreateStockItemInWarehouse($newSource, $toWarehouseId, $parentId, $downgradeToSecondHand);
                $this->assertItemsNotFrozen([$toItem->id], $parentId);
                $locked->to_warehouse_id = $toWarehouseId;
                $locked->to_stock_item_id = $toItem->id;
                $before += $this->lockedQuantities([$toItem->id]);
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
            $this->scheduleAlertChecks($before);
        }, 3);
    }

    /**
     * ตรวจแจ้งเตือนสต็อกหลัง transaction ชั้นนอกสุดบันทึกสำเร็จเท่านั้น
     * ถ้าการแจ้งเตือนผิดพลาด ยอดสต็อกที่บันทึกไปแล้วไม่ได้รับผล
     */
    private function scheduleAlertCheck(int $stockItemId, int $previousQty, string $cause, ?string $reference = null): void
    {
        DB::afterCommit(function () use ($stockItemId, $previousQty, $cause, $reference) {
            try {
                app(StockAlertService::class)->evaluateAfterQuantityChange($stockItemId, $previousQty, $cause, $reference);
            } catch (\Throwable $e) {
                Log::warning('warehouse.stock_alert.failed', ['stock_item_id' => $stockItemId, 'error' => $e->getMessage()]);
            }
        });
    }

    /** @param array<int, int> $before ยอดก่อนแก้ แยกตามรหัสสินค้า */
    private function scheduleAlertChecks(array $before): void
    {
        foreach ($before as $itemId => $quantity) {
            $this->scheduleAlertCheck((int) $itemId, (int) $quantity, 'manual_edit');
        }
    }

    /**
     * @param  array<int, int|null>  $itemIds
     * @return array<int, int>
     */
    private function lockedQuantities(array $itemIds): array
    {
        return StockItem::whereIn('id', array_filter($itemIds))->orderBy('id')->lockForUpdate()->pluck('quantity', 'id')->all();
    }

    protected function reverseManualMovementEffects(StockMovement $m): void
    {
        match ($m->type) {
            'receive' => $this->reverseReceiveMovement($m),
            'issue', 'sell', 'dispose' => $this->reverseIssueMovement($m),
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
            'issue', 'sell', 'dispose' => $this->forwardIssueMovement($m),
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
