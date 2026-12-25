<?php

namespace App\Services;

use App\Models\StockItem;
use App\Models\UniformReturn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class UniformReturnService
{
    public function __construct(
        protected StockMovementService $stockMovementService
    ) {
    }

    /**
     * Process a uniform return, calculate 50% refund & resale price, create/find
     * separate -2ND stock item, and receive returned qty into second-hand stock.
     *
     * @param array<string, mixed> $data
     * @throws InvalidArgumentException
     */
    public function processReturn(array $data, int $parentId, int $createdBy): UniformReturn
    {
        $minMonths = (int) config('warehouse.uniform_return_min_months', 0);
        $monthsWorked = (int) ($data['months_worked'] ?? 0);
        if ($monthsWorked < $minMonths) {
            throw new InvalidArgumentException("อายุงานไม่ถึงเกณฑ์รับคืนชุด (ขั้นต่ำ {$minMonths} เดือน)");
        }

        $quantity = (int) ($data['quantity'] ?? 0);
        if ($quantity <= 0) {
            throw new InvalidArgumentException('จำนวนที่รับคืนต้องมากกว่า 0');
        }

        $refundRate = (float) config('warehouse.uniform_refund_rate', 0.5);
        $secondHandRate = (float) config('warehouse.second_hand_price_rate', 0.5);

        return DB::transaction(function () use ($data, $parentId, $createdBy, $monthsWorked, $quantity, $refundRate, $secondHandRate) {
            $sourceItem = StockItem::where('parent_id', $parentId)->lockForUpdate()->findOrFail((int) $data['stock_item_id']);
            $originalPrice = isset($data['original_price']) && $data['original_price'] !== '' && $data['original_price'] !== null
                ? (float) $data['original_price']
                : ($sourceItem->effectiveGuardDeductPrice() > 0 ? $sourceItem->effectiveGuardDeductPrice() : (float) $sourceItem->unit_price);

            $refundAmount = round($originalPrice * $quantity * $refundRate, 2);
            $resalePrice = round($originalPrice * $secondHandRate, 2);

            $secondHandItem = $this->findOrCreateSecondHandItem($sourceItem, $resalePrice, $parentId);

            $return = UniformReturn::create([
                'parent_id' => $parentId,
                'return_no' => UniformReturn::generateReturnNo($parentId),
                'guard_user_id' => (int) $data['guard_user_id'],
                'stock_item_id' => $sourceItem->id,
                'second_hand_stock_item_id' => $secondHandItem->id,
                'quantity' => $quantity,
                'months_worked' => $monthsWorked,
                'original_price' => $originalPrice,
                'refund_rate' => $refundRate,
                'refund_amount' => $refundAmount,
                'resale_price' => $resalePrice,
                'accounting_status' => 'pending_accounting',
                'returned_at' => $data['returned_at'] ?? now()->toDateString(),
                'created_by' => $createdBy,
                'notes' => $data['notes'] ?? null,
            ]);

            $movement = $this->stockMovementService->receive(
                $secondHandItem->id,
                $quantity,
                'รับคืนชุดมือสอง ' . $return->return_no,
                $parentId,
                $createdBy,
                null,
                'URN ' . $return->return_no
            );

            $dirty = false;
            if (Schema::hasColumn('stock_movements', 'reference_type')) {
                $movement->setAttribute('reference_type', 'uniform_return');
                $dirty = true;
            }
            if (Schema::hasColumn('stock_movements', 'reference_id')) {
                $movement->setAttribute('reference_id', $return->id);
                $dirty = true;
            }
            if ($dirty) {
                $movement->save();
            }

            return $return->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    protected function findOrCreateSecondHandItem(StockItem $source, float $resalePrice, int $parentId): StockItem
    {
        $baseCode = trim((string) $source->equipment_code);
        $secondHandCode = str_ends_with(strtoupper($baseCode), '-2ND')
            ? $baseCode
            : ($baseCode !== '' ? $baseCode . '-2ND' : 'EQ-' . $source->id . '-2ND');

        $existing = StockItem::where('parent_id', $parentId)
            ->where('equipment_code', $secondHandCode)
            ->when($source->warehouse_id, fn ($q) => $q->where('warehouse_id', $source->warehouse_id))
            ->lockForUpdate()
            ->first();

        if ($existing) {
            return $existing;
        }

        $attributes = [
            'equipment_code' => $secondHandCode,
            'category_id' => $source->category_id,
            'name' => $source->name . ' (มือสอง)',
            'type' => $source->type,
            'size' => $source->size,
            'quantity' => 0,
            'unit_price' => $resalePrice,
            'selling_price' => $resalePrice,
            'description' => $source->description,
            'brand_model' => $source->brand_model,
            'parent_id' => $parentId,
            'warehouse_id' => $source->warehouse_id,
        ];

        if (Schema::hasColumn('stock_items', 'guard_deduct_price')) {
            $attributes['guard_deduct_price'] = $resalePrice;
        }
        if (Schema::hasColumn('stock_items', 'item_condition')) {
            $attributes['item_condition'] = 'second_hand';
        }
        if (Schema::hasColumn('stock_items', 'min_stock')) {
            $attributes['min_stock'] = 0;
        }

        return StockItem::create($attributes);
    }

    public function settle(UniformReturn $return): UniformReturn
    {
        $return->accounting_status = 'settled';
        $return->save();

        return $return;
    }
}
