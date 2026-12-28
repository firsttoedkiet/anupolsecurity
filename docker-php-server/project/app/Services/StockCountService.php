<?php

namespace App\Services;

use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\StockItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class StockCountService
{
    public function __construct(
        protected StockMovementService $stockMovementService
    ) {
    }

    /**
     * Create a new StockCount snapshot for all items in the warehouse.
     */
    public function createCount(int $warehouseId, ?string $countDate, ?int $warehouseKeeperId, int $parentId, int $createdBy, bool $freezeStockMovements = false): StockCount
    {
        return DB::transaction(function () use ($warehouseId, $countDate, $warehouseKeeperId, $parentId, $createdBy, $freezeStockMovements) {
            $attrs = [
                'parent_id' => $parentId,
                'count_no' => StockCount::generateCountNo($parentId),
                'warehouse_id' => $warehouseId,
                'count_date' => $countDate ?: now()->toDateString(),
                'status' => 'draft',
                'warehouse_keeper_id' => $warehouseKeeperId,
                'created_by' => $createdBy,
            ];
            if (Schema::hasColumn('stock_counts', 'freeze_stock_movements')) {
                $attrs['freeze_stock_movements'] = $freezeStockMovements;
            }
            $count = StockCount::create($attrs);

            $items = StockItem::where('parent_id', $parentId)
                ->where('warehouse_id', $warehouseId)
                ->orderBy('id')
                ->get();

            foreach ($items as $item) {
                StockCountItem::create([
                    'stock_count_id' => $count->id,
                    'stock_item_id' => $item->id,
                    'system_qty' => (int) $item->quantity,
                    'counted_qty' => null,
                    'diff_qty' => 0,
                ]);
            }

            return $count->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Record blind count quantities. Enforces counted_by !== warehouse_keeper_id.
     * Does NOT modify stock_items.quantity until level-2 verify().
     *
     * @param array<int, array<string, mixed>> $items keyed by stock_count_item_id or list containing id/stock_count_item_id
     * @throws InvalidArgumentException
     */
    public function recordCount(StockCount $count, array $items, int $userId): StockCount
    {
        return DB::transaction(function () use ($count, $items, $userId) {
            $locked = StockCount::with('items')->lockForUpdate()->findOrFail($count->id);

            if (!in_array($locked->status, ['draft', 'recount', 'rejected'], true)) {
                throw new InvalidArgumentException('ไม่สามารถบันทึกผลนับซ้ำในสถานะปัจจุบันได้');
            }

            if ($locked->warehouse_keeper_id !== null && (int) $locked->warehouse_keeper_id === $userId) {
                throw new InvalidArgumentException('ผู้ดูแลคลังไม่สามารถเป็นผู้ตรวจนับสินค้าของคลังตนเองได้');
            }

            foreach ($locked->items as $countItem) {
                $payload = $items[$countItem->id] ?? null;
                if ($payload === null) {
                    foreach ($items as $row) {
                        if (is_array($row) && (int) ($row['id'] ?? $row['stock_count_item_id'] ?? 0) === (int) $countItem->id) {
                            $payload = $row;
                            break;
                        }
                    }
                }

                if ($payload === null || !array_key_exists('counted_qty', $payload) || $payload['counted_qty'] === '' || $payload['counted_qty'] === null) {
                    continue;
                }

                $countedQty = (int) $payload['counted_qty'];
                if ($countedQty < 0) {
                    throw new InvalidArgumentException('จำนวนที่นับได้ต้องไม่ติดลบ');
                }

                $countItem->counted_qty = $countedQty;
                $countItem->diff_qty = $countedQty - (int) $countItem->system_qty;
                $countItem->adjustment_reason = $payload['adjustment_reason'] ?? $countItem->adjustment_reason;
                if (!empty($payload['item_condition']) && in_array($payload['item_condition'], ['new', 'second_hand', 'repair'], true)) {
                    $countItem->item_condition = $payload['item_condition'];
                }
                $countItem->save();
            }

            $locked->counted_by = $userId;
            $locked->counted_at = now();
            $locked->status = 'counted';
            $locked->save();

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Level-2 verification. Enforces verified_by !== counted_by and verified_by !== created_by.
     * Adjusts stock_items.quantity ONLY here via StockMovementService::adjust().
     *
     * @throws InvalidArgumentException
     */
    public function verify(StockCount $count, int $userId): StockCount
    {
        return DB::transaction(function () use ($count, $userId) {
            $locked = StockCount::with('items')->lockForUpdate()->findOrFail($count->id);

            if ($locked->status !== 'counted') {
                throw new InvalidArgumentException('ต้องอยู่ในสถานะนับแล้วก่อนทำการตรวจสอบยืนยัน');
            }

            if ($locked->counted_by !== null && (int) $locked->counted_by === $userId) {
                throw new InvalidArgumentException('ผู้ตรวจนับไม่สามารถยืนยันผลตรวจนับของตนเองได้');
            }

            if ($locked->created_by !== null && (int) $locked->created_by === $userId) {
                throw new InvalidArgumentException('ผู้สร้างใบตรวจนับไม่สามารถยืนยันรายการของตนเองได้');
            }

            $sortedItems = $locked->items->sortBy('stock_item_id')->values();
            foreach ($sortedItems as $countItem) {
                if ($countItem->counted_qty === null) {
                    continue;
                }

                $reason = $countItem->adjustment_reason ?: ('ตรวจนับสต็อก ' . $locked->count_no);
                $this->stockMovementService->adjust(
                    (int) $countItem->stock_item_id,
                    (int) $countItem->counted_qty,
                    $reason,
                    (int) $locked->parent_id,
                    $userId,
                    'CNT ' . $locked->count_no,
                    'stock_count',
                    (int) $locked->id
                );
            }

            $locked->verified_by = $userId;
            $locked->verified_at = now();
            $locked->status = 'verified';
            $locked->save();

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Reject a counted sheet and send back for recount.
     *
     * @throws InvalidArgumentException
     */
    public function reject(StockCount $count, int $userId, string $reason): StockCount
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException('กรุณาระบุเหตุผลการปฏิเสธ');
        }

        return DB::transaction(function () use ($count, $userId, $trimmed) {
            $locked = StockCount::lockForUpdate()->findOrFail($count->id);

            if ($locked->status !== 'counted') {
                throw new InvalidArgumentException('สามารถปฏิเสธได้เฉพาะใบตรวจนับที่นับแล้วเท่านั้น');
            }

            $locked->status = 'rejected';
            $locked->reject_reason = $trimmed;
            $locked->verified_by = $userId;
            $locked->verified_at = now();
            $locked->save();

            return $locked;
        }, 3);
    }

    /**
     * Flow 05 (3-Role): Step 2 — Second verifier confirms count.
     * - If all items match (diff_qty == 0): closes directly as 'verified' without altering stock.
     * - If variance exists: moves to 'verified_pending_approval' for final adjustment approver.
     */
    public function verifyStep2(StockCount $count, int $verifierId): StockCount
    {
        return DB::transaction(function () use ($count, $verifierId) {
            $locked = StockCount::with('items')->lockForUpdate()->findOrFail($count->id);

            if ($locked->status !== 'counted') {
                throw new InvalidArgumentException('ต้องอยู่ในสถานะนับแล้วก่อนทำการทวนสอบโดยผู้ตรวจคนที่สอง');
            }
            if ($locked->counted_by !== null && (int) $locked->counted_by === $verifierId) {
                throw new InvalidArgumentException('ผู้ตรวจนับไม่สามารถเป็นผู้ทวนสอบคนที่สองของตนเองได้');
            }

            $hasVariance = $locked->items->contains(fn ($it) => $it->counted_qty !== null && (int) $it->diff_qty !== 0);

            $locked->verified_by = $verifierId;
            $locked->verified_at = now();
            $locked->status = $hasVariance ? 'verified_pending_approval' : 'verified';
            $locked->save();

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Flow 05 (3-Role): Step 3 — Final approver approves stock adjustment (Approver != Counter && Approver != Verifier).
     */
    public function approveAdjustment(StockCount $count, int $approverId): StockCount
    {
        return DB::transaction(function () use ($count, $approverId) {
            $locked = StockCount::with('items')->lockForUpdate()->findOrFail($count->id);

            if ($locked->status !== 'verified_pending_approval') {
                throw new InvalidArgumentException('ใบตรวจนับต้องผ่านการทวนสอบจากผู้ตรวจคนที่สองก่อนอนุมัติปรับยอด');
            }
            if ($locked->counted_by !== null && (int) $locked->counted_by === $approverId) {
                throw new InvalidArgumentException('ผู้ตรวจนับไม่สามารถอนุมัติปรับยอดของตนเองได้');
            }
            if ($locked->verified_by !== null && (int) $locked->verified_by === $approverId) {
                throw new InvalidArgumentException('ผู้ทวนสอบคนที่สองไม่สามารถเป็นผู้อนุมัติปรับยอดขั้นสุดท้ายคนเดียวกันได้');
            }

            $sortedItems = $locked->items->sortBy('stock_item_id')->values();
            foreach ($sortedItems as $countItem) {
                if ($countItem->counted_qty === null || (int) $countItem->diff_qty === 0) {
                    continue;
                }

                if ($locked->freeze_stock_movements) {
                    $targetQty = (int) $countItem->counted_qty;
                } else {
                    $currentItem = StockItem::where('id', (int) $countItem->stock_item_id)
                        ->lockForUpdate()
                        ->firstOrFail();
                    $targetQty = max(0, (int) $currentItem->quantity + (int) $countItem->diff_qty);
                }

                $reason = $countItem->adjustment_reason ?: ('อนุมัติปรับยอดตรวจนับ ' . $locked->count_no);
                $this->stockMovementService->adjust(
                    (int) $countItem->stock_item_id,
                    $targetQty,
                    $reason,
                    (int) $locked->parent_id,
                    $approverId,
                    'CNT ' . $locked->count_no,
                    'stock_count',
                    (int) $locked->id
                );
            }

            $locked->approved_by = $approverId;
            $locked->approved_at = now();
            $locked->status = 'verified';
            $locked->save();

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Flow 05: Send count back for recount (from 'counted' or 'verified_pending_approval').
     */
    public function requestRecount(StockCount $count, int $userId, string $reason): StockCount
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException('กรุณาระบุเหตุผล/ข้อสังเกตสำหรับการนับซ้ำ');
        }

        return DB::transaction(function () use ($count, $userId, $trimmed) {
            $locked = StockCount::lockForUpdate()->findOrFail($count->id);
            if (!in_array($locked->status, ['counted', 'verified_pending_approval'], true)) {
                throw new InvalidArgumentException('ไม่สามารถส่งกลับนับซ้ำในสถานะปัจจุบันได้');
            }

            $locked->status = 'recount';
            $locked->reject_reason = $trimmed;
            $locked->recount_count = ((int) ($locked->recount_count ?? 0)) + 1;
            $locked->verified_by = $userId;
            $locked->verified_at = now();
            $locked->save();

            return $locked;
        }, 3);
    }

    /**
     * Flow 04 Wave 6: Put a stock count on hold (pending investigation) without adjusting stock.
     */
    public function holdAdjustment(StockCount $count, int $userId, string $reason): StockCount
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException('กรุณาระบุเหตุผลการพักรายการตรวจนับ');
        }

        return DB::transaction(function () use ($count, $userId, $trimmed) {
            $locked = StockCount::lockForUpdate()->findOrFail($count->id);
            if (!in_array($locked->status, ['counted', 'verified_pending_approval'], true)) {
                throw new InvalidArgumentException('สามารถพักรายการได้เฉพาะใบตรวจนับที่นับแล้วหรือรออนุมัติปรับยอดเท่านั้น');
            }

            $locked->status = 'on_hold';
            $locked->hold_reason = $trimmed;
            $locked->held_by = $userId;
            $locked->held_at = now();
            $locked->save();

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Flow 04 (D2): Resume a stock count from 'on_hold' to either 'verified_pending_approval' or 'recount'.
     * Enforces SoD and appends an audit note to hold_reason.
     *
     * @throws InvalidArgumentException
     */
    public function resumeFromHold(StockCount $count, int $userId, string $targetStatus, ?string $note = null): StockCount
    {
        if (!in_array($targetStatus, ['verified_pending_approval', 'recount'], true)) {
            throw new InvalidArgumentException('สถานะปลายทางไม่ถูกต้อง (ต้องเป็น verified_pending_approval หรือ recount)');
        }

        $trimmedNote = trim((string) $note);

        return DB::transaction(function () use ($count, $userId, $targetStatus, $trimmedNote) {
            $locked = StockCount::with('items')->lockForUpdate()->findOrFail($count->id);

            if ($locked->status !== 'on_hold') {
                throw new InvalidArgumentException('สามารถดำเนินการต่อได้เฉพาะใบตรวจนับที่อยู่ในสถานะพักรายการ (On Hold) เท่านั้น');
            }

            if ($targetStatus === 'verified_pending_approval') {
                if ($locked->counted_by !== null && (int) $locked->counted_by === $userId) {
                    throw new InvalidArgumentException('ผู้ตรวจนับไม่สามารถปลดพักเพื่อส่งอนุมัติปรับยอดของตนเองได้');
                }
                if ($locked->verified_by === null) {
                    $locked->verified_by = $userId;
                    $locked->verified_at = now();
                }
            } else {
                $locked->recount_count = ((int) ($locked->recount_count ?? 0)) + 1;
                $locked->reject_reason = $trimmedNote !== ''
                    ? $trimmedNote
                    : ($locked->hold_reason ?: 'ส่งกลับให้นับซ้ำหลังปลดพักรายการ');
            }

            if ($trimmedNote !== '') {
                $prefix = $locked->hold_reason ? ($locked->hold_reason . ' | ') : '';
                $locked->hold_reason = $prefix . '[ปลดพัก: ' . $trimmedNote . ']';
            }

            $locked->status = $targetStatus;
            $locked->save();

            return $locked->fresh('items.stockItem');
        }, 3);
    }
}
