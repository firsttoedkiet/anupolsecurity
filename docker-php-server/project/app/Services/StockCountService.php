<?php

namespace App\Services;

use App\Models\StockCount;
use App\Models\StockCountHistory;
use App\Models\StockCountItem;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\User;
use App\Services\Warehouse\WarehouseNotifier;
use Carbon\Carbon;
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
        $this->notifyInvolved($count, $actorId, 'ใบตรวจนับต้องนับใหม่', 'ถูกส่งกลับให้นับใหม่ เหตุผล: ' . $reason);
    }

    /** แจ้งผู้สร้าง ผู้นับ และผู้ทวนสอบของใบนี้ ยกเว้นคนที่กดเอง */
    protected function notifyInvolved(StockCount $count, int $actorId, string $title, string $text): void
    {
        foreach (array_unique(array_filter([(int) $count->counted_by, (int) $count->created_by, (int) $count->verified_by])) as $userId) {
            if ($userId !== $actorId) {
                app(WarehouseNotifier::class)->send(
                    $userId,
                    $title . ': ' . $count->count_no,
                    $count->count_no . ' ' . $text,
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
    public function createCount(int $warehouseId, ?string $countDate, ?int $warehouseKeeperId, int $parentId, int $createdBy, bool $freezeStockMovements = false, array $stockItemIds = [], ?Carbon $cutoffAt = null, ?string $cycleType = 'monthly', ?string $cycleLabel = null, array $coCounterIds = []): StockCount
    {
        return DB::transaction(function () use ($warehouseId, $countDate, $warehouseKeeperId, $parentId, $createdBy, $freezeStockMovements, $stockItemIds, $cutoffAt, $cycleType, $cycleLabel, $coCounterIds) {
            $cycleType = $cycleType ?: 'monthly';
            $attrs = [
                'cycle_type' => $cycleType,
                'cycle_label' => trim((string) $cycleLabel) ?: StockCount::defaultCycleLabel($cycleType, $countDate ? Carbon::parse($countDate) : now()),
                'parent_id' => $parentId,
                'count_no' => StockCount::generateCountNo($parentId),
                'warehouse_id' => $warehouseId,
                'count_date' => $countDate ?: now()->toDateString(),
                'cutoff_at' => $cutoffAt ?? now(),
                'status' => 'draft',
                'warehouse_keeper_id' => $warehouseKeeperId,
                'created_by' => $createdBy,
            ];
            if (Schema::hasColumn('stock_counts', 'freeze_stock_movements')) {
                $attrs['freeze_stock_movements'] = $freezeStockMovements;
            }
            $count = StockCount::create($attrs);
            $this->syncCoCounters($count, $coCounterIds);
            $this->logHistory($count, 'created', $createdBy);

            $items = StockItem::where('parent_id', $parentId)
                ->where('warehouse_id', $warehouseId)
                ->when($stockItemIds, fn ($q) => $q->whereIn('id', $stockItemIds))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($stockItemIds && $items->isEmpty()) {
                throw new InvalidArgumentException(__('สินค้าที่เลือกไม่อยู่ในคลังนี้'));
            }
            $this->assertNotInOpenCount($items->modelKeys(), $parentId, (int) $count->id);

            foreach ($items as $item) {
                StockCountItem::create([
                    'stock_count_id' => $count->id,
                    'stock_item_id' => $item->id,
                    'system_qty' => (int) $item->quantity,
                    'counted_qty' => null,
                    'diff_qty' => 0,
                ]);
            }

            $this->notifyPermission($count, 'count stock', 'เปิดใบตรวจนับแล้ว', 'เวลาตัดยอด ' . $count->cutoff_at->format('d/m/Y H:i') . ' กรุณานับสินค้าหลังเวลานี้');

            return $count->fresh('items.stockItem');
        }, 3);
    }

    /**
     * ผู้ร่วมตรวจนับมีได้หลายคนและไม่บังคับ แต่ต้องไม่ใช่ผู้ดูแลคลังหรือผู้ตรวจนับ
     *
     * @throws InvalidArgumentException
     */
    protected function syncCoCounters(StockCount $count, array $userIds): void
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if ($count->warehouse_keeper_id && in_array((int) $count->warehouse_keeper_id, $userIds, true)) {
            throw new InvalidArgumentException(__('ผู้ดูแลคลังไม่สามารถเป็นผู้ร่วมตรวจนับได้'));
        }
        if ($count->counted_by && in_array((int) $count->counted_by, $userIds, true)) {
            throw new InvalidArgumentException(__('ผู้ตรวจนับไม่สามารถเป็นผู้ร่วมตรวจนับของใบเดียวกันได้'));
        }
        $inCompany = User::whereIn('id', $userIds)
            ->where(fn ($q) => $q->where('parent_id', $count->parent_id)->orWhere('id', $count->parent_id))
            ->count();
        if ($inCompany !== count($userIds)) {
            throw new InvalidArgumentException(__('ผู้ร่วมตรวจนับต้องเป็นผู้ใช้ในบริษัทเดียวกัน'));
        }

        $count->coCounters()->sync($userIds);
        $count->unsetRelation('coCounters');
    }

    /** เรียกก่อนเพิ่ม recount_count เพื่อให้เหตุการณ์ส่งกลับอยู่ในรอบที่ถูกส่งกลับ */
    protected function logHistory(StockCount $count, string $action, int $actorId, ?string $notes = null, bool $withItemsSnapshot = false): void
    {
        $coCounters = $count->coCounters()->pluck('users.name', 'users.id');
        StockCountHistory::create([
            'parent_id' => $count->parent_id,
            'stock_count_id' => $count->id,
            'round_no' => (int) $count->recount_count + 1,
            'action' => $action,
            'actor_id' => $actorId,
            'co_counter_ids' => $coCounters->keys()->all(),
            'co_counter_names' => $coCounters->values()->all(),
            'occurred_at' => now(),
            'notes' => $notes,
            'items_snapshot' => $withItemsSnapshot ? $count->load('items.stockItem')->itemsSnapshot() : null,
        ]);
    }

    /**
     * สินค้าหนึ่งรายการอยู่ในใบตรวจนับที่ยังไม่ปิดได้ใบเดียว ถ้าซ้ำกัน ผลต่างจะถูกปรับยอดซ้ำ
     *
     * @throws InvalidArgumentException
     */
    protected function assertNotInOpenCount(array $itemIds, int $parentId, int $exceptCountId): void
    {
        $open = StockCount::where('parent_id', $parentId)
            ->where('id', '!=', $exceptCountId)
            ->whereNotIn('status', ['verified', 'cancelled'])
            ->whereHas('items', fn ($q) => $q->whereIn('stock_item_id', $itemIds))
            ->orderBy('id')
            ->first(['id', 'count_no']);
        if (!$open) {
            return;
        }

        $name = StockItem::whereIn('id', $itemIds)
            ->whereIn('id', StockCountItem::where('stock_count_id', $open->id)->select('stock_item_id'))
            ->orderBy('id')
            ->value('name');

        throw new InvalidArgumentException(__('สินค้า :item อยู่ในใบตรวจนับ :count ที่ยังไม่ปิด กรุณาทำใบนั้นให้เสร็จหรือยกเลิกก่อน', [
            'item' => $name ?? '-',
            'count' => $open->count_no,
        ]));
    }

    /**
     * Record blind count quantities. Enforces counted_by !== warehouse_keeper_id.
     * Does NOT modify stock_items.quantity until level-2 verify().
     *
     * @param array<int, array<string, mixed>> $items keyed by stock_count_item_id or list containing id/stock_count_item_id
     * @param array<int, int>|null $coCounterIds null = ใช้ผู้ร่วมตรวจนับที่ระบุไว้ตอนสร้างใบ
     * @throws InvalidArgumentException
     */
    public function recordCount(StockCount $count, array $items, int $userId, ?array $coCounterIds = null): StockCount
    {
        return DB::transaction(function () use ($count, $items, $userId, $coCounterIds) {
            $locked = StockCount::with('items')->lockForUpdate()->findOrFail($count->id);

            if (!in_array($locked->status, ['draft', 'recount', 'rejected'], true)) {
                throw new InvalidArgumentException(__('ไม่สามารถบันทึกผลนับซ้ำในสถานะปัจจุบันได้'));
            }

            if ($locked->warehouse_keeper_id !== null && (int) $locked->warehouse_keeper_id === $userId) {
                throw new InvalidArgumentException(__('ผู้ดูแลคลังไม่สามารถเป็นผู้ตรวจนับสินค้าของคลังตนเองได้'));
            }

            if ($locked->cutoff_at && $locked->cutoff_at->isFuture()) {
                throw new InvalidArgumentException(__('ยังไม่ถึงเวลาตัดยอด :time จึงยังบันทึกผลนับไม่ได้', ['time' => $locked->cutoff_at->format('d/m/Y H:i')]));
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

                // คลังระงับรับ–จ่ายตั้งแต่เวลาตัดยอด ยอดตอนบันทึกผลจึงเท่ากับยอด ณ เวลาตัดยอด
                // อ่านใหม่ที่นี่เพราะรายการที่เกิดระหว่างสร้างใบกับเวลาตัดยอดต้องนับรวมด้วย
                $stockItem = StockItem::whereKey($countItem->stock_item_id)->lockForUpdate()->first();
                if ($stockItem) {
                    $countItem->system_qty = (int) $stockItem->quantity;
                }
                $countItem->counted_qty = $countedQty;
                $countItem->diff_qty = $countedQty - (int) $countItem->system_qty;
                $countItem->proposed_adjust_qty = null;
                $countItem->adjustment_reason = $payload['adjustment_reason'] ?? $countItem->adjustment_reason;
                $countItem->lot_no = $payload['lot_no'] ?? $countItem->lot_no;
                if (!empty($payload['item_condition']) && in_array($payload['item_condition'], ['new', 'second_hand', 'repair'], true)) {
                    $countItem->item_condition = $payload['item_condition'];
                }
                $countItem->save();
            }

            $locked->counted_by = $userId;
            // ถ้าไม่ได้ส่งรายชื่อมา คนที่เคยเป็นผู้ร่วมแล้วมานับเองถือเป็นผู้ตรวจนับ
            $this->syncCoCounters($locked, $coCounterIds ?? array_diff($locked->coCounters()->pluck('users.id')->all(), [$userId]));
            $locked->counted_at = now();
            $locked->verified_by = null;
            $locked->verified_at = null;
            $locked->variance_explained_by = null;
            $locked->variance_explained_at = null;
            $locked->disbursement_issue = false;
            $locked->faulty_requisition_id = null;

            // ข้อ 19: ถ้านับครบทุกบรรทัดและตรงทุกรายการ (diff_qty == 0) ให้จบทันทีโดยไม่ต้องตรวจรอบสอง
            $allCounted = $locked->items->isNotEmpty()
                && $locked->items->every(fn ($it) => $it->counted_qty !== null);
            $allMatched = $allCounted
                && $locked->items->every(fn ($it) => (int) $it->diff_qty === 0);

            if ($allMatched) {
                $locked->status = 'verified';
                $locked->verified_by = null;
                $locked->verified_at = now();
                $locked->save();
                $this->logHistory($locked, 'counted', $userId, null, true);

                if ($locked->created_by) {
                    app(WarehouseNotifier::class)->send(
                        (int) $locked->created_by,
                        'นับตรง จบการตรวจนับ: ' . $locked->count_no,
                        $locked->count_no . ' นับตรงทุกรายการ จบการตรวจนับแล้ว',
                        route('stock-count.show', $locked->id),
                        'stock_count',
                        (int) $locked->id
                    );
                }

                return $locked->fresh('items.stockItem');
            }

            $locked->status = 'counted';
            $locked->save();
            $this->logHistory($locked, 'counted', $userId, null, true);
            if ($locked->needsVarianceExplanation()) {
                $this->notifyPermission($locked, 'count stock', 'ใบตรวจนับมีผลต่าง', 'กรุณาตรวจใบเบิกที่เกี่ยวข้อง แล้วแจ้งสาเหตุและจำนวนที่ขอปรับ');
            } else {
                $this->notifyPermission($locked, 'verify stock count', 'ใบตรวจนับรอตรวจผล', 'นับเสร็จแล้ว กรุณาตรวจผลนับ');
            }

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Flow 04: คลังแจ้งสาเหตุและเสนอจำนวนที่ขอปรับ หลังระบบเทียบแล้วพบผลต่าง
     *
     * @param array<int, array{adjustment_reason?: string, proposed_adjust_qty?: int|string}> $items keyed by stock_count_item_id
     */
    public function explainVariance(StockCount $count, array $items, int $userId): StockCount
    {
        return DB::transaction(function () use ($count, $items, $userId) {
            $locked = StockCount::with('items.stockItem')->lockForUpdate()->findOrFail($count->id);
            if ($locked->status !== 'counted') {
                throw new InvalidArgumentException(__('แจ้งสาเหตุได้เฉพาะใบที่นับแล้วและรอตรวจผล'));
            }
            $variances = $locked->varianceItems();
            if ($variances->isEmpty()) {
                throw new InvalidArgumentException(__('ใบตรวจนับนี้ไม่มีผลต่าง'));
            }

            foreach ($variances as $item) {
                $name = $item->stockItem?->name ?? '-';
                $reason = trim((string) ($items[$item->id]['adjustment_reason'] ?? ''));
                if ($reason === '') {
                    throw new InvalidArgumentException(__('กรุณาระบุสาเหตุผลต่างของ :item', ['item' => $name]));
                }
                $diff = (int) $item->diff_qty;
                $proposed = (int) ($items[$item->id]['proposed_adjust_qty'] ?? $diff);
                if ($proposed < min(0, $diff) || $proposed > max(0, $diff)) {
                    throw new InvalidArgumentException(__('จำนวนที่ขอปรับของ :item ต้องไม่เกินผลต่าง :diff', ['item' => $name, 'diff' => $diff]));
                }
                $item->update(['adjustment_reason' => $reason, 'proposed_adjust_qty' => $proposed]);
            }

            $locked->update(['variance_explained_by' => $userId, 'variance_explained_at' => now()]);
            $this->logHistory($locked, 'variance_explained', $userId, null, true);
            $this->notifyPermission($locked, 'verify stock count', 'ใบตรวจนับรอตรวจผล', 'คลังแจ้งสาเหตุและจำนวนที่ขอปรับแล้ว กรุณาตรวจผลนับ');

            return $locked;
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
            $this->logHistory($locked, 'cancelled', $userId, $trimmed);
            $this->notifyInvolved($locked, $userId, 'ยกเลิกใบตรวจนับ', 'ถูกยกเลิก รับ–จ่ายของได้ตามปกติ เหตุผล: ' . $trimmed);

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

            $this->logHistory($locked, 'rejected', $userId, $trimmed, true);
            $locked->status = 'rejected';
            $locked->reject_reason = $trimmed;
            $locked->recount_count = (int) $locked->recount_count + 1;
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
            if ($locked->created_by !== null && (int) $locked->created_by === $verifierId) {
                throw new InvalidArgumentException(__('ผู้สร้างใบตรวจนับไม่สามารถยืนยันรายการของตนเองได้'));
            }
            if ($locked->needsVarianceExplanation()) {
                throw new InvalidArgumentException(__('ใบนี้มีผลต่าง ต้องรอคลังแจ้งสาเหตุและจำนวนที่ขอปรับก่อน'));
            }

            $hasVariance = $locked->items->contains(fn ($it) => $it->counted_qty !== null && (int) $it->diff_qty !== 0);

            $locked->verified_by = $verifierId;
            $locked->verified_at = now();
            $locked->status = $hasVariance ? 'verified_pending_approval' : 'verified';
            $locked->save();
            $this->logHistory($locked, 'verified_step2', $verifierId);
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
                // ปรับตามจำนวนที่คลังเสนอและผู้อนุมัติเห็นชอบ ใบเก่าที่ไม่มีจำนวนเสนอใช้ผลต่างทั้งหมด
                $adjustQty = (int) ($countItem->proposed_adjust_qty ?? $countItem->diff_qty);
                if ($adjustQty === 0) {
                    continue;
                }
                // ข้อ 20: ปล่อยรับ–จ่ายหลังส่งผลนับแล้ว จึงต้องปรับด้วยผลต่าง (delta) เสมอ ห้ามทับด้วย counted_qty
                $targetQty = (int) $currentItem->quantity + $adjustQty;
                if ($targetQty < 0) {
                    throw new InvalidArgumentException(__('ไม่สามารถปรับยอดสินค้า :item ได้ เนื่องจากยอดคงเหลือหลังปรับจะติดลบ (:qty)', [
                        'item' => $currentItem->name,
                        'qty' => $targetQty,
                    ]));
                }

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
            $this->logHistory($locked, 'approved', $approverId, null, true);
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
            $this->logHistory($locked, 'accounting_recorded', $userId, trim($reference));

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

            // rejected = ผู้อนุมัติไม่อนุมัติปรับยอด, recount = หัวหน้าคลังให้นับใหม่ ทั้งสองทางกลับไปนับ
            $disapproved = $locked->status === 'verified_pending_approval';
            $this->logHistory($locked, $disapproved ? 'rejected' : 'recount_requested', $userId, $trimmed, true);
            $locked->status = $disapproved ? 'rejected' : 'recount';
            $locked->reject_reason = $trimmed;
            $locked->recount_count = ((int) ($locked->recount_count ?? 0)) + 1;
            if (!$disapproved) {
                $locked->verified_by = $userId;
                $locked->verified_at = now();
            }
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
            $this->logHistory($locked, 'held', $userId, $trimmed);
            $this->notifyInvolved($locked, $userId, 'พักใบตรวจนับ', 'ถูกพักรอตรวจสอบ เหตุผล: ' . $trimmed);

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Flow 04: พบใบเบิกผิดหรือตกหล่น ส่งกลับงานเบิก–จ่ายพร้อมอ้างใบเบิก รอผลแก้แล้วต้องนับใหม่
     */
    public function returnToDisbursement(StockCount $count, int $userId, string $reason, ?int $requisitionId): StockCount
    {
        return DB::transaction(function () use ($count, $userId, $reason, $requisitionId) {
            $requisition = $requisitionId
                ? StockRequisition::where('parent_id', $count->parent_id)
                    ->whereHas('items', fn ($q) => $q->whereIn('stock_item_id', $count->varianceItems()->pluck('stock_item_id')))
                    ->find($requisitionId)
                : null;
            if ($requisitionId && !$requisition) {
                throw new InvalidArgumentException(__('ใบเบิกที่เลือกไม่มีสินค้าที่พบผลต่างในใบตรวจนับนี้'));
            }

            $held = $this->holdAdjustment($count, $userId, $reason);
            $held->update(['disbursement_issue' => true, 'faulty_requisition_id' => $requisition?->id]);
            $this->notifyPermission(
                $held,
                'disburse stock requisition',
                'ตรวจนับพบใบเบิกผิดหรือตกหล่น',
                ($requisition ? 'ใบเบิก ' . $requisition->requisition_no : 'จ่ายของโดยไม่มีใบเบิก') . ' กรุณาตรวจและแก้ไข เหตุผล: ' . trim($reason)
            );

            return $held;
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

            if ($locked->disbursement_issue && $targetStatus !== 'recount') {
                throw new InvalidArgumentException(__('ใบนี้ส่งกลับไปแก้งานเบิก–จ่าย เมื่อแก้แล้วต้องนับใหม่'));
            }

            $this->logHistory($locked, 'resumed', $userId, $trimmedNote ?: null, $targetStatus === 'recount');
            if ($targetStatus === 'verified_pending_approval') {
                if ($locked->counted_by !== null && (int) $locked->counted_by === $userId) {
                    throw new InvalidArgumentException(__('ผู้ตรวจนับไม่สามารถปลดพักเพื่อส่งอนุมัติปรับยอดของตนเองได้'));
                }
                // พักไว้ก่อนทวนสอบ ให้กลับไปทวนสอบ ไม่ข้ามไปขั้นอนุมัติ
                if ($locked->verified_by === null) {
                    $targetStatus = 'counted';
                }
            } else {
                // ระหว่างแก้ใบเบิกคลังรับ–จ่ายได้ จึงตัดยอดใหม่ตอนเริ่มนับอีกครั้ง
                if ($locked->disbursement_issue) {
                    $locked->cutoff_at = now();
                }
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
