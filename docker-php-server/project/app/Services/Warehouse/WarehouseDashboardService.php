<?php

namespace App\Services\Warehouse;

use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockLowAlert;
use App\Models\StockRequisition;
use App\Models\UniformReturn;
use App\Models\User;
use App\Services\StockRequisitionAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WarehouseDashboardService
{
    public function getDashboardData(User $user, int $parentId): array
    {
        $isFullAccess = in_array(strtolower(trim((string) ($user->type ?? ''))), ['super admin', 'owner'], true);
        $canAny = fn (array $permissions): bool => $isFullAccess || $user->canAny($permissions);
        $finance = ['verify 3way match', 'manage expense', 'manage purchase tax report'];

        $flow01Query = StockRequisition::with(['requester', 'items', 'warehouse'])
            ->where('parent_id', $parentId)
            ->where(fn ($q) => $this->scopeRequisitionsAwaiting($q, $user, $canAny, $finance));

        $pendingRequisitionsCount = (clone $flow01Query)->count();
        $flow01Queues = (clone $flow01Query)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // แต่ละคิวแสดงเฉพาะผู้ที่ทำงานในขั้นนั้นได้
        $hideUnless = fn (bool $allowed) => fn ($q) => $allowed ? $q : $q->whereRaw('1 = 0');
        $canSeeAllPrs = $canAny(['manage purchase request', 'edit purchase request', 'approve purchase request', 'manage purchase order', 'create purchase order']);
        $canSeePos = $canAny(['manage purchase order', 'create purchase order', 'approve purchase order', 'executive approve purchase order', 'approve emergency purchase order', 'manage goods receipt']);
        $canSeeGrs = $canAny(array_merge(['manage goods receipt', 'manage purchase order'], $finance));
        $canSeeReturns = $canAny(array_merge(['manage stock', 'approve uniform buyback'], $finance));
        $canSeeCounts = $canAny(['manage stock', 'count stock', 'verify stock count', 'approve stock count']);
        $canAccountCounts = $canAny($finance);
        $canSeeLowStock = $canAny(['manage stock', 'manage warehouse', 'manage purchase request', 'create purchase request', 'manage purchase order', 'manage goods receipt']);

        $pendingPrsQuery = PurchaseRequest::with(['items', 'requester'])
            ->when(!$canSeeAllPrs, fn ($q) => $q->where('requester_id', (int) $user->id))
            ->where('parent_id', $parentId)
            // submitted = อนุมัติแล้ว รอออกใบสั่งซื้อ / rejected = รอแก้ไขหรือยกเลิก
            ->where(fn ($q) => $q
                ->whereIn('status', ['draft', 'pending', 'rejected'])
                ->orWhere(fn ($approved) => $approved
                    ->where('status', 'submitted')
                    ->whereDoesntHave('purchaseOrders', fn ($po) => $po->where('status', '!=', 'cancelled'))));

        $activePosQuery = PurchaseOrder::with(['items', 'purchaseRequest'])
            ->tap($hideUnless($canSeePos))
            ->where('parent_id', $parentId)
            ->whereIn('status', ['draft', 'pending', 'pending_executive_approval', 'approved', 'emergency_pending_approval', 'submitted', 'rejected']);

        $has3WayCols = Schema::hasColumn('goods_receipts', 'three_way_match_status')
            && Schema::hasColumn('goods_receipts', 'payment_status');

        $grs3WayQuery = GoodsReceipt::with(['purchaseOrder', 'items.purchaseOrderItem', 'verifier'])
            ->tap($hideUnless($canSeeGrs))
            ->where('parent_id', $parentId)
            ->where('status', 'received')
            ->when($has3WayCols, function ($q) {
                $q->where(function ($sub) {
                    $sub->whereIn('three_way_match_status', ['pending', 'on_hold'])
                        ->orWhereNull('three_way_match_status')
                        ->orWhere('payment_status', '!=', 'paid')
                        ->orWhereNull('payment_status');
                });
            });

        $pendingProcurementCount = (clone $pendingPrsQuery)->count() + (clone $activePosQuery)->count();
        $pending3WayMatchCount = (clone $grs3WayQuery)->count();

        $flow02Queues = [
            'prs' => (clone $pendingPrsQuery)->orderByDesc('created_at')->limit(10)->get(),
            'pos' => (clone $activePosQuery)->orderByDesc('created_at')->limit(10)->get(),
            'grs_3way' => (clone $grs3WayQuery)->orderByDesc('created_at')->limit(10)->get(),
        ];

        $pendingUniformReturnsCount = 0;
        $flow03Queues = collect();
        if (Schema::hasTable('uniform_returns')) {
            $uniformQuery = UniformReturn::with(['guardUser', 'stockItem'])
                ->where('parent_id', $parentId)
                ->when(!$canSeeReturns, fn ($q) => $q->where('guard_user_id', (int) $user->id))
                ->where(fn ($q) => $q
                    ->where(fn ($open) => $open
                        ->where('accounting_status', 'pending_accounting')
                        ->whereNotIn('approval_status', ['rejected', 'cancelled']))
                    // ไม่ผ่านหรือไม่ตกลง ยังต้องคืนชุดและให้พนักงานรับทราบ
                    ->orWhereIn('item_return_status', ['pending', 'returned']));
            $pendingUniformReturnsCount = (clone $uniformQuery)->count();
            $flow03Queues = (clone $uniformQuery)->orderByDesc('created_at')->limit(10)->get();
        }

        $pendingStockCountsCount = 0;
        $flow04Queues = collect();
        if (($canSeeCounts || $canAccountCounts) && Schema::hasTable('stock_counts')) {
            $countQuery = StockCount::with(['warehouse', 'items'])
                ->where('parent_id', $parentId)
                ->where(fn ($q) => $q
                    ->when($canSeeCounts, fn ($open) => $open->whereIn('status', ['draft', 'recount', 'counted', 'verified_pending_approval', 'on_hold', 'rejected']))
                    // ปรับยอดแล้ว รอการเงินบันทึกบัญชีส่วนต่าง
                    ->when($canAccountCounts, fn ($done) => $done->orWhere(fn ($v) => $v
                        ->where('status', 'verified')
                        ->where(fn ($ref) => $ref->whereNull('accounting_ref')->orWhere('accounting_ref', ''))
                        ->whereHas('items', fn ($i) => $i->whereNotNull('variance_value')))));
            $pendingStockCountsCount = (clone $countQuery)->count();
            $flow04Queues = (clone $countQuery)->orderByDesc('created_at')->limit(10)->get();
        }

        $openLowStockCount = 0;
        $lowStockAlerts = collect();
        if ($canSeeLowStock && Schema::hasTable('stock_low_alerts')) {
            $openAlerts = StockLowAlert::with(['stockItem', 'warehouse', 'purchaseRequest', 'reviewer'])
                ->where('parent_id', $parentId)
                ->where('status', StockLowAlert::STATUS_OPEN)
                ->orderBy('current_qty')
                ->orderByDesc('created_at')
                ->get();

            $openLowStockCount = $openAlerts->count();

            $recentResolved = StockLowAlert::with(['stockItem', 'warehouse', 'purchaseRequest', 'reviewer'])
                ->where('parent_id', $parentId)
                ->whereIn('status', [StockLowAlert::STATUS_PR_CREATED, StockLowAlert::STATUS_REVIEWED_NO_ORDER])
                ->orderByDesc('reviewed_at')
                ->orderByDesc('updated_at')
                ->limit(10)
                ->get();

            $lowStockAlerts = $openAlerts->concat($recentResolved)->values();
        }

        $roleFlags = [
            'can_approve' => $user->can('approve purchase order')
                || $user->can('approve emergency purchase order')
                || $user->can('verify stock count')
                || $user->can('edit purchase request'),
            'is_warehouse' => $user->can('manage warehouse')
                || $user->can('manage stock')
                || $user->can('manage goods receipt')
                || $user->can('disburse stock requisition'),
            'is_finance' => $user->can('verify 3way match')
                || $user->can('manage expense')
                || $user->can('manage purchase tax report'),
            'is_purchasing' => $user->can('manage purchase order')
                || $user->can('create purchase order')
                || $user->can('manage purchase request')
                || $user->can('create purchase request'),
            'is_requester' => $user->can('create stock requisition')
                || $user->can('manage stock requisition'),
        ];

        return [
            'kpis' => [
                'pending_requisitions' => $pendingRequisitionsCount,
                'pending_procurement' => $pendingProcurementCount,
                'pending_uniform_returns' => $pendingUniformReturnsCount,
                'pending_stock_counts' => $pendingStockCountsCount,
                'open_low_stock_alerts' => $openLowStockCount,
                'pending_3way_match' => $pending3WayMatchCount,
            ],
            'flow01_queues' => $flow01Queues,
            'flow02_queues' => $flow02Queues,
            'flow03_queues' => $flow03Queues,
            'flow04_queues' => $flow04Queues,
            'low_stock_alerts' => $lowStockAlerts,
            'role_flags' => $roleFlags,
            'conditionTotals' => $canAny(['manage stock']) ? StockItem::conditionTotals(StockItem::where('parent_id', $parentId)) : null,
            'canViewCost' => $canAny(['view stock cost price']),
        ];
    }

    /** ใบเบิกที่ผู้ใช้คนนี้ต้องทำต่อ แยกตามขั้นใน Flow 01 และใบของตัวเองที่ยังไม่จบ */
    private function scopeRequisitionsAwaiting($query, User $user, callable $canAny, array $finance): void
    {
        $noOpenIssue = fn ($q) => $q->whereNull('discrepancy_status')->orWhereNotIn('discrepancy_status', ['open', 'reported']);

        $query->where(fn ($own) => $own
            ->where(fn ($q) => $q->where('requester_id', (int) $user->id)->orWhere('created_by', (int) $user->id))
            ->whereNotIn('status', ['completed']));
        if ($user->type === 'security guard') {
            return;
        }
        $access = app(StockRequisitionAccess::class);
        match ($access->approvalTier($user)) {
            StockRequisitionAccess::TIER_STAFF => $query->orWhere(fn ($q) => $q->whereIn('status', ['pending', 'submitted'])->whereNull('warehouse_checked_at')),
            StockRequisitionAccess::TIER_HEAD => $query->orWhere(fn ($q) => $q->whereIn('status', ['pending', 'submitted'])->whereNotNull('warehouse_checked_at')),
            StockRequisitionAccess::TIER_EXECUTIVE => $query->orWhere('status', 'pending_executive_approval'),
            default => null,
        };
        if ($access->canDisburse($user)) {
            $query->orWhere('status', 'approved')
                ->orWhereIn('discrepancy_status', ['open', 'reported'])
                ->orWhere(fn ($q) => $q->where('status', 'partially_disbursed')
                    ->whereHas('items', fn ($i) => $i->whereRaw('COALESCE(disbursed_qty, 0) < quantity')));
        }
        if ($access->canVerifyPayroll($user)) {
            $query->orWhere(fn ($q) => $q->awaitingFinancePayroll());
        }
        // ของไม่พอ ต้องไปขอซื้อก่อน (Flow 01 → Flow 02)
        if ($canAny(['create purchase request'])) {
            $query->orWhere(fn ($q) => $q->whereIn('status', ['pending', 'submitted'])
                ->whereHas('items.stockItem', fn ($i) => $i->whereColumn('stock_items.quantity', '<', 'stock_requisition_items.quantity')));
        }
    }

    /**
     * Scan StockItem rows where min_stock > 0 and quantity <= min_stock,
     * upserting open alerts in stock_low_alerts.
     *
     * @return array{checked: int, created: int, updated: int}
     */
    public function scanLowStockItems(int $parentId): array
    {
        $items = StockItem::where('parent_id', $parentId)
            ->where('min_stock', '>', 0)
            ->whereColumn('quantity', '<=', 'min_stock')
            ->get();

        // ปิดแจ้งเตือนของสินค้าที่เติมจนเกินจุดต่ำสุดแล้ว
        StockLowAlert::where('parent_id', $parentId)
            ->where('status', StockLowAlert::STATUS_OPEN)
            ->whereNotIn('stock_item_id', $items->pluck('id'))
            ->update(['status' => StockLowAlert::STATUS_RESTOCKED, 'last_checked_at' => now()]);

        // สินค้าที่มีใบขอซื้อจากแจ้งเตือนเดิมค้างอยู่ ไม่ต้องแจ้งซ้ำ
        $alreadyOrdered = StockLowAlert::where('parent_id', $parentId)
            ->where('status', StockLowAlert::STATUS_PR_CREATED)
            ->whereHas('purchaseRequest', fn ($q) => $q
                ->whereNotIn('status', ['rejected', 'cancelled'])
                ->whereDoesntHave('purchaseOrders', fn ($po) => $po->where('status', 'closed')))
            ->pluck('stock_item_id')
            ->all();

        $checked = $items->count();
        $created = 0;
        $updated = 0;
        $newlyAlertedItems = [];
        $now = now();

        foreach ($items as $item) {
            $existing = StockLowAlert::where('parent_id', $parentId)
                ->where('stock_item_id', $item->id)
                ->where('status', StockLowAlert::STATUS_OPEN)
                ->first();

            if ($existing) {
                $existing->warehouse_id = $item->warehouse_id;
                $existing->current_qty = (int) $item->quantity;
                $existing->min_stock = (int) $item->min_stock;
                $existing->last_checked_at = $now;
                $existing->save();
                $updated++;
            } elseif (!in_array($item->id, $alreadyOrdered)) {
                StockLowAlert::create([
                    'parent_id' => $parentId,
                    'stock_item_id' => $item->id,
                    'warehouse_id' => $item->warehouse_id,
                    'current_qty' => (int) $item->quantity,
                    'min_stock' => (int) $item->min_stock,
                    'status' => StockLowAlert::STATUS_OPEN,
                    'last_checked_at' => $now,
                ]);
                $created++;
                $newlyAlertedItems[] = $item;
            }
        }

        $notified = 0;
        if ($newlyAlertedItems !== []) {
            $notified = $this->notifyLowStockItems($parentId, $newlyAlertedItems);
        }

        return [
            'checked' => $checked,
            'created' => $created,
            'updated' => $updated,
            'notified' => $notified,
        ];
    }

    /**
     * Notify warehouse & purchasing staff when newly detected low-stock alerts are created.
     *
     * @param array<int, StockItem> $lowStockItems
     */
    protected function notifyLowStockItems(int $parentId, array $lowStockItems): int
    {
        if ($lowStockItems === []) {
            return 0;
        }

        $summaryParts = array_map(
            static fn (StockItem $item): string => sprintf(
                '%s %s (คงเหลือ %d / ขั้นต่ำ %d)',
                $item->equipment_code ?? ('#' . $item->id),
                $item->name,
                (int) $item->quantity,
                (int) $item->min_stock
            ),
            array_slice($lowStockItems, 0, 5)
        );
        $extraCount = count($lowStockItems) - count($summaryParts);
        $summary = implode(', ', $summaryParts) . ($extraCount > 0 ? " และอีก {$extraCount} รายการ" : '');

        $title = sprintf('แจ้งเตือนสต็อกต่ำกว่าจุดสั่งซื้อ (%d รายการ)', count($lowStockItems));
        $message = 'พบสินค้าคงเหลือต่ำกว่าจุดสั่งซื้อ: ' . $summary;

        $recipients = User::query()
            ->where(function ($q) use ($parentId) {
                $q->where('parent_id', $parentId)->orWhere('id', $parentId);
            })
            ->get()
            ->filter(static fn (User $u): bool => $u->can('manage stock') || $u->can('create purchase request'));

        $notifier = app(WarehouseNotifier::class);
        $notified = 0;
        foreach ($recipients as $user) {
            if ($notifier->send((int) $user->id, $title, $message, route('warehouse.dashboard'))) {
                $notified++;
            }
        }

        return $notified;
    }

    /**
     * Create a draft PurchaseRequest + PurchaseRequestItem for a low-stock alert
     * and transition the alert to pr_created.
     */
    public function createPrFromAlert(StockLowAlert $alert, int $qty, ?string $notes, int $userId): PurchaseRequest
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException(__('จำนวนที่ขอสั่งซื้อต้องมากกว่า 0'));
        }

        return DB::transaction(function () use ($alert, $qty, $notes, $userId) {
            $lockedAlert = StockLowAlert::lockForUpdate()->findOrFail($alert->id);
            if ($lockedAlert->status !== StockLowAlert::STATUS_OPEN) {
                throw new InvalidArgumentException(__('รายการแจ้งเตือนนี้ถูกดำเนินการไปแล้ว'));
            }

            $stockItem = StockItem::findOrFail($lockedAlert->stock_item_id);
            $user = User::find($userId);

            $pr = new PurchaseRequest();
            $pr->document_no = PurchaseRequest::generateDocumentNo((int) $lockedAlert->parent_id);
            $pr->reference_no = PurchaseRequest::generateReferenceNo((int) $lockedAlert->parent_id);
            $pr->department = __('คลังสินค้า');
            $pr->requester_id = $userId;
            $pr->requester_name = $user?->name ?? 'System';
            $pr->request_date = now()->toDateString();
            $pr->purchase_reason = trim((string) $notes) ?: __('สต็อกถึงระดับแจ้งเตือน คงเหลือ :qty ขั้นต่ำ :min', ['qty' => (int) $stockItem->quantity, 'min' => (int) $stockItem->min_stock]);
            $pr->is_vat_applicable = false;
            $pr->status = 'draft';
            $pr->parent_id = (int) $lockedAlert->parent_id;
            $pr->created_by = $userId;
            $pr->save();

            $prItem = new PurchaseRequestItem();
            $prItem->purchase_request_id = $pr->id;
            $prItem->stock_item_id = $stockItem->id;
            $prItem->item_name = $stockItem->name;
            $prItem->unit = 'ชิ้น';
            $prItem->quantity = $qty;
            $prItem->unit_price = (float) $stockItem->unit_price;
            $prItem->required_date = now()->addDays(7)->toDateString();
            $prItem->save();

            $lockedAlert->status = StockLowAlert::STATUS_PR_CREATED;
            $lockedAlert->purchase_request_id = $pr->id;
            $lockedAlert->reviewed_by = $userId;
            $lockedAlert->reviewed_at = now();
            $lockedAlert->review_notes = $notes;
            $lockedAlert->save();
            app(ProcurementNotifier::class)->requestDrafted($pr);

            return $pr->load('items');
        });
    }

    /**
     * Create a single Purchase Request (PR) from multiple open low-stock alerts at once.
     *
     * @param  array<int, int>  $alertQtyMap  Map of [alert_id => order_qty]
     */
    public function createPrFromAlertsBatch(array $alertQtyMap, ?string $notes, int $parentId, int $userId): PurchaseRequest
    {
        if ($alertQtyMap === []) {
            throw new InvalidArgumentException(__('กรุณาเลือกรายการสินค้าอย่างน้อย 1 รายการ'));
        }

        foreach ($alertQtyMap as $qty) {
            if ((int) $qty <= 0) {
                throw new InvalidArgumentException(__('จำนวนที่ขอสั่งซื้อต้องมากกว่า 0'));
            }
        }

        return DB::transaction(function () use ($alertQtyMap, $notes, $parentId, $userId) {
            $alertIds = array_map('intval', array_keys($alertQtyMap));
            $lockedAlerts = StockLowAlert::where('parent_id', $parentId)
                ->whereIn('id', $alertIds)
                ->where('status', StockLowAlert::STATUS_OPEN)
                ->lockForUpdate()
                ->get();

            if ($lockedAlerts->isEmpty()) {
                throw new InvalidArgumentException(__('ไม่พบรายการแจ้งเตือนที่ยังรอดำเนินการ'));
            }

            $stockItems = StockItem::whereIn('id', $lockedAlerts->pluck('stock_item_id')->unique()->all())
                ->get()
                ->keyBy('id');

            $user = User::find($userId);

            $pr = new PurchaseRequest();
            $pr->document_no = PurchaseRequest::generateDocumentNo($parentId);
            $pr->reference_no = PurchaseRequest::generateReferenceNo($parentId);
            $pr->department = __('คลังสินค้า');
            $pr->requester_id = $userId;
            $pr->requester_name = $user?->name ?? 'System';
            $pr->request_date = now()->toDateString();
            $pr->purchase_reason = trim((string) $notes) ?: __('เติมสต็อกสินค้ารวม :count รายการจากแจ้งเตือนสต็อกต่ำ', ['count' => $lockedAlerts->count()]);
            $pr->is_vat_applicable = false;
            $pr->status = 'draft';
            $pr->parent_id = $parentId;
            $pr->created_by = $userId;
            $pr->save();

            foreach ($lockedAlerts as $lockedAlert) {
                $stockItem = $stockItems->get($lockedAlert->stock_item_id);
                if (!$stockItem) {
                    continue;
                }
                $qty = (int) ($alertQtyMap[$lockedAlert->id] ?? 1);

                $prItem = new PurchaseRequestItem();
                $prItem->purchase_request_id = $pr->id;
                $prItem->stock_item_id = $stockItem->id;
                $prItem->item_name = $stockItem->name;
                $prItem->unit = 'ชิ้น';
                $prItem->quantity = max(1, $qty);
                $prItem->unit_price = (float) $stockItem->unit_price;
                $prItem->required_date = now()->addDays(7)->toDateString();
                $prItem->save();

                $lockedAlert->status = StockLowAlert::STATUS_PR_CREATED;
                $lockedAlert->purchase_request_id = $pr->id;
                $lockedAlert->reviewed_by = $userId;
                $lockedAlert->reviewed_at = now();
                $lockedAlert->review_notes = $notes;
                $lockedAlert->save();
            }

            app(ProcurementNotifier::class)->requestDrafted($pr);

            return $pr->load('items');
        });
    }

    /**
     * Mark an open low-stock alert as reviewed without ordering.
     */
    public function markAlertReviewed(StockLowAlert $alert, string $notes, int $userId): StockLowAlert
    {
        $cleanNotes = trim($notes);
        if ($cleanNotes === '') {
            throw new InvalidArgumentException(__('กรุณาระบุหมายเหตุผลการตรวจสอบ'));
        }

        return DB::transaction(function () use ($alert, $cleanNotes, $userId) {
            $lockedAlert = StockLowAlert::lockForUpdate()->findOrFail($alert->id);
            if ($lockedAlert->status !== StockLowAlert::STATUS_OPEN) {
                throw new InvalidArgumentException(__('รายการแจ้งเตือนนี้ถูกดำเนินการไปแล้ว'));
            }

            $lockedAlert->status = StockLowAlert::STATUS_REVIEWED_NO_ORDER;
            $lockedAlert->reviewed_by = $userId;
            $lockedAlert->reviewed_at = now();
            $lockedAlert->review_notes = $cleanNotes;
            $lockedAlert->save();

            return $lockedAlert->fresh();
        });
    }
}
