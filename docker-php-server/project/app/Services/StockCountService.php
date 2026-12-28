<?php

namespace App\Services;

use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\StockItem;
use App\Models\User;
use App\Services\Warehouse\WarehouseNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class StockCountService
{
    public function __construct(
        protected StockMovementService $stockMovementService
    ) {
    }

    protected function notifyPermission(StockCount $count, string $permission, string $title, string $text): void
    {
        app(WarehouseNotifier::class)->sendToPermissions(
            (int) $count->parent_id,
            [$permission],
            $title . ': ' . $count->count_no,
            $count->count_no . ' ' . $text,
            route('stock-count.show', $count->id),
            'stock_count',
            (int) $count->id
        );
    }

    /** แจ้งผู้นับและผู้สร้างใบว่าต้องนับใหม่ พร้อมเหตุผล */
    protected function notifyCounter(StockCount $count, int $actorId, string $reason): void
    {
        foreach (array_unique(array_filter([(int) $count->counted_by, (int) $count->created_by])) as $userId) {
            if ($userId !== $actorId) {
                app(WarehouseNotifier::class)->send(
                    $userId,
                    'ใบตรวจนับต้องนับใหม่: ' . $count->count_no,
                    $count->count_no . ' ถูกส่งกลับให้นับใหม่ เหตุผล: ' . $reason,
                    route('stock-count.show', $count->id),
                    'stock_count',
                    (int) $count->id
                );
            }
        }
    }

    /**
     * Create a new StockCount snapshot for all items in the warehouse.
     */
    public function createCount(int $warehouseId, ?string $countDate, ?int $warehouseKeeperId, int $parentId, int $createdBy, bool $freezeStockMovements = false, array $stockItemIds = []): StockCount
    {
        return DB::transaction(function () use ($warehouseId, $countDate, $warehouseKeeperId, $parentId, $createdBy, $freezeStockMovements, $stockItemIds) {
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
                ->when($stockItemIds, fn ($q) => $q->whereIn('id', $stockItemIds))
                ->orderBy('id')
                ->get();
            if ($stockItemIds && $items->isEmpty()) {
                throw new InvalidArgumentException(__('สินค้าที่เลือกไม่อยู่ในคลังนี้'));
            }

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
                throw new InvalidArgumentException(__('ไม่สามารถบันทึกผลนับซ้ำในสถานะปัจจุบันได้'));
            }

            if ($locked->warehouse_keeper_id !== null && (int) $locked->warehouse_keeper_id === $userId) {
                throw new InvalidArgumentException(__('ผู้ดูแลคลังไม่สามารถเป็นผู้ตรวจนับสินค้าของคลังตนเองได้'));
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
                    throw new InvalidArgumentException(__('จำนวนที่นับได้ต้องไม่ติดลบ'));
                }

                // เทียบกับยอดในระบบ ณ เวลาที่บันทึกผลนับ เพื่อไม่ให้การรับหรือจ่ายก่อนหน้านี้กลายเป็นส่วนต่าง
                $stockItem = StockItem::whereKey($countItem->stock_item_id)->lockForUpdate()->first();
                if ($stockItem) {
                    $countItem->system_qty = (int) $stockItem->quantity;
                }
                $countItem->counted_qty = $countedQty;
                $countItem->diff_qty = $countedQty - (int) $countItem->system_qty;
                $countItem->adjustment_reason = $payload['adjustment_reason'] ?? $countItem->adjustment_reason;
                $countItem->lot_no = $payload['lot_no'] ?? $countItem->lot_no;
                if (!empty($payload['item_condition']) && in_array($payload['item_condition'], ['new', 'second_hand', 'repair'], true)) {
                    $countItem->item_condition = $payload['item_condition'];
                }
                $countItem->save();
            }

            $locked->counted_by = $userId;
            $locked->counted_at = now();
            $locked->verified_by = null;
            $locked->verified_at = null;
            $locked->status = 'counted';
            $locked->save();
            $this->notifyPermission($locked, 'verify stock count', 'ใบตรวจนับรอตรวจผล', 'นับเสร็จแล้ว กรุณาตรวจผลนับ');

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * ยืนยันใบนับโดยผู้ตรวจคนที่สอง ซึ่งต้องไม่ใช่ผู้นับหรือผู้สร้างใบ ขั้นนี้ไม่ปรับยอดสต็อก
     * ใบที่มีผลต่างจะไปรออนุมัติปรับยอดในขั้นที่ 3
     *
     * @throws InvalidArgumentException
     */
    public function verify(StockCount $count, int $userId): StockCount
    {
        return DB::transaction(function () use ($count, $userId) {
            $locked = StockCount::with('items')->lockForUpdate()->findOrFail($count->id);

            if ($locked->status !== 'counted') {
                throw new InvalidArgumentException(__('ต้องอยู่ในสถานะนับแล้วก่อนทำการตรวจสอบยืนยัน'));
            }

            if ($locked->counted_by !== null && (int) $locked->counted_by === $userId) {
                throw new InvalidArgumentException(__('ผู้ตรวจนับไม่สามารถยืนยันผลตรวจนับของตนเองได้'));
            }

            if ($locked->created_by !== null && (int) $locked->created_by === $userId) {
                throw new InvalidArgumentException(__('ผู้สร้างใบตรวจนับไม่สามารถยืนยันรายการของตนเองได้'));
            }

            return $this->verifyStep2($locked, $userId);
        }, 3);
    }

    /**
     * ยกเลิกใบนับที่ยังไม่ปิด ไม่ปรับยอด และปลดล็อกคลังที่ระงับไว้
     *
     * @throws InvalidArgumentException
     */
    public function cancel(StockCount $count, int $userId, string $reason): StockCount
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException(__('กรุณาระบุเหตุผลการยกเลิก'));
        }

        return DB::transaction(function () use ($count, $userId, $trimmed) {
            $locked = StockCount::lockForUpdate()->findOrFail($count->id);
            if (in_array($locked->status, ['verified', 'cancelled'], true)) {
                throw new InvalidArgumentException(__('ใบตรวจนับนี้ปิดหรือยกเลิกไปแล้ว'));
            }

            $locked->status = 'cancelled';
            $locked->reject_reason = $trimmed . ' (' . (User::find($userId)?->name ?? $userId) . ' ' . now()->format('d/m/Y H:i') . ')';
            $locked->save();

            return $locked;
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
            throw new InvalidArgumentException(__('กรุณาระบุเหตุผลการปฏิเสธ'));
        }

        return DB::transaction(function () use ($count, $userId, $trimmed) {
            $locked = StockCount::lockForUpdate()->findOrFail($count->id);

            if ($locked->status !== 'counted') {
                throw new InvalidArgumentException(__('สามารถปฏิเสธได้เฉพาะใบตรวจนับที่นับแล้วเท่านั้น'));
            }

            $locked->status = 'rejected';
            $locked->reject_reason = $trimmed;
            $locked->verified_by = $userId;
            $locked->verified_at = now();
            $locked->save();
            $this->notifyCounter($locked, $userId, $trimmed);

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
                throw new InvalidArgumentException(__('ต้องอยู่ในสถานะนับแล้วก่อนทำการทวนสอบโดยผู้ตรวจคนที่สอง'));
            }
            if ($locked->counted_by !== null && (int) $locked->counted_by === $verifierId) {
                throw new InvalidArgumentException(__('ผู้ตรวจนับไม่สามารถเป็นผู้ทวนสอบคนที่สองของตนเองได้'));
            }

            $hasVariance = $locked->items->contains(fn ($it) => $it->counted_qty !== null && (int) $it->diff_qty !== 0);

            $locked->verified_by = $verifierId;
            $locked->verified_at = now();
            $locked->status = $hasVariance ? 'verified_pending_approval' : 'verified';
            $locked->save();
            if ($hasVariance) {
                $this->notifyPermission($locked, 'approve stock count', 'ใบตรวจนับรออนุมัติปรับยอด', 'มีส่วนต่าง กรุณาพิจารณาอนุมัติปรับยอด');
            }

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
                throw new InvalidArgumentException(__('ใบตรวจนับต้องผ่านการทวนสอบจากผู้ตรวจคนที่สองก่อนอนุมัติปรับยอด'));
            }
            if ($locked->counted_by !== null && (int) $locked->counted_by === $approverId) {
                throw new InvalidArgumentException(__('ผู้ตรวจนับไม่สามารถอนุมัติปรับยอดของตนเองได้'));
            }
            if ($locked->verified_by !== null && (int) $locked->verified_by === $approverId) {
                throw new InvalidArgumentException(__('ผู้ทวนสอบคนที่สองไม่สามารถเป็นผู้อนุมัติปรับยอดขั้นสุดท้ายคนเดียวกันได้'));
            }

            $sortedItems = $locked->items->sortBy('stock_item_id')->values();
            foreach ($sortedItems as $countItem) {
                if ($countItem->counted_qty === null || (int) $countItem->diff_qty === 0) {
                    continue;
                }

                $currentItem = StockItem::where('id', (int) $countItem->stock_item_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $targetQty = $locked->freeze_stock_movements
                    ? (int) $countItem->counted_qty
                    : max(0, (int) $currentItem->quantity + (int) $countItem->diff_qty);

                // เก็บราคาทุน ณ วันที่ปรับยอด เพราะราคาสินค้าเปลี่ยนได้ภายหลัง
                $countItem->unit_cost = $currentItem->unit_price;
                $countItem->variance_value = $currentItem->unit_price === null
                    ? null
                    : round(($targetQty - (int) $currentItem->quantity) * (float) $currentItem->unit_price, 2);
                $countItem->save();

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
            if ($locked->needsAccounting()) {
                $this->notifyPermission($locked, 'verify 3way match', 'ส่วนต่างตรวจนับรอบันทึกบัญชี', 'ปรับยอดแล้ว กรุณาบันทึกบัญชีมูลค่าส่วนต่าง');
            }

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /** การเงินบันทึกเลขอ้างอิงบัญชีของมูลค่าส่วนต่าง หลังปรับยอดแล้ว */
    public function recordAccounting(StockCount $count, int $userId, string $reference): StockCount
    {
        return DB::transaction(function () use ($count, $userId, $reference) {
            $locked = StockCount::with('items')->lockForUpdate()->findOrFail($count->id);
            if (!$locked->needsAccounting()) {
                throw new InvalidArgumentException(__('ใบตรวจนับนี้ไม่มีส่วนต่างที่รอบันทึกบัญชี'));
            }
            $locked->update([
                'accounting_ref' => trim($reference),
                'accounting_recorded_by' => $userId,
                'accounting_recorded_at' => now(),
            ]);

            return $locked;
        }, 3);
    }

    /**
     * Flow 05: Send count back for recount (from 'counted' or 'verified_pending_approval').
     */
    public function requestRecount(StockCount $count, int $userId, string $reason): StockCount
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException(__('กรุณาระบุเหตุผล/ข้อสังเกตสำหรับการนับซ้ำ'));
        }

        return DB::transaction(function () use ($count, $userId, $trimmed) {
            $locked = StockCount::lockForUpdate()->findOrFail($count->id);
            if (!in_array($locked->status, ['counted', 'verified_pending_approval'], true)) {
                throw new InvalidArgumentException(__('ไม่สามารถส่งกลับนับซ้ำในสถานะปัจจุบันได้'));
            }

            $locked->status = 'recount';
            $locked->reject_reason = $trimmed;
            $locked->recount_count = ((int) ($locked->recount_count ?? 0)) + 1;
            $locked->verified_by = $userId;
            $locked->verified_at = now();
            $locked->save();
            $this->notifyCounter($locked, $userId, $trimmed);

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
            throw new InvalidArgumentException(__('กรุณาระบุเหตุผลการพักรายการตรวจนับ'));
        }

        return DB::transaction(function () use ($count, $userId, $trimmed) {
            $locked = StockCount::lockForUpdate()->findOrFail($count->id);
            if (!in_array($locked->status, ['counted', 'verified_pending_approval'], true)) {
                throw new InvalidArgumentException(__('สามารถพักรายการได้เฉพาะใบตรวจนับที่นับแล้วหรือรออนุมัติปรับยอดเท่านั้น'));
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
            throw new InvalidArgumentException(__('สถานะปลายทางไม่ถูกต้อง ต้องเป็นรออนุมัติปรับยอดหรือนับซ้ำ'));
        }

        $trimmedNote = trim((string) $note);

        return DB::transaction(function () use ($count, $userId, $targetStatus, $trimmedNote) {
            $locked = StockCount::with('items')->lockForUpdate()->findOrFail($count->id);

            if ($locked->status !== 'on_hold') {
                throw new InvalidArgumentException(__('สามารถดำเนินการต่อได้เฉพาะใบตรวจนับที่อยู่ในสถานะพักรายการเท่านั้น'));
            }

            if ($targetStatus === 'verified_pending_approval') {
                if ($locked->counted_by !== null && (int) $locked->counted_by === $userId) {
                    throw new InvalidArgumentException(__('ผู้ตรวจนับไม่สามารถปลดพักเพื่อส่งอนุมัติปรับยอดของตนเองได้'));
                }
                // พักไว้ก่อนทวนสอบ ให้กลับไปทวนสอบ ไม่ข้ามไปขั้นอนุมัติ
                if ($locked->verified_by === null) {
                    $targetStatus = 'counted';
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
            match ($targetStatus) {
                'recount' => $this->notifyCounter($locked, $userId, (string) $locked->reject_reason),
                'counted' => $this->notifyPermission($locked, 'verify stock count', 'ใบตรวจนับรอตรวจผล', 'ปลดพักแล้ว กรุณาตรวจผลนับ'),
                default => $this->notifyPermission($locked, 'approve stock count', 'ใบตรวจนับรออนุมัติปรับยอด', 'ปลดพักแล้ว กรุณาพิจารณาอนุมัติปรับยอด'),
            };

            return $locked->fresh('items.stockItem');
        }, 3);
    }
}
