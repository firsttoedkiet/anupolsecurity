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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;

class WarehouseDashboardService
{
    public function getDashboardData(User $user, int $parentId): array
    {
        $flow01Statuses = ['draft', 'pending', 'submitted', 'pending_executive_approval', 'approved', 'partially_disbursed', 'disbursed', 'rejected'];

        $isRequesterOnly = $user->can('create stock requisition')
            && !$user->can('manage stock')
            && !$user->can('manage warehouse')
            && !$user->can('manage stock requisition')
            && !$user->can('approve stock requisition')
            && !$user->can('executive approve stock requisition')
            && !$user->can('disburse stock requisition')
            && !$user->can('verify 3way match')
            && !$user->can('manage expense')
            && !$user->can('manage purchase tax report')
            && !in_array(strtolower(trim((string) ($user->type ?? ''))), ['super admin', 'owner'], true);

        $flow01Query = StockRequisition::with(['requester', 'items', 'warehouse'])
            ->where('parent_id', $parentId)
            ->when($isRequesterOnly, function ($q) use ($user) {
                $q->where('requester_id', (int) $user->id);
            })
            ->where(function ($q) use ($flow01Statuses) {
                $q->whereIn('status', $flow01Statuses);
                if (Schema::hasColumn('stock_requisitions', 'discrepancy_status')) {
                    $q->orWhereIn('discrepancy_status', ['open', 'reported']);
                }
            });

        $pendingRequisitionsCount = (clone $flow01Query)->count();
        $flow01Queues = (clone $flow01Query)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $pendingPrsQuery = PurchaseRequest::with(['items', 'requester'])
            ->where('parent_id', $parentId)
            ->whereIn('status', ['draft', 'pending']);

        $activePosQuery = PurchaseOrder::with(['items', 'purchaseRequest'])
            ->where('parent_id', $parentId)
            ->whereIn('status', ['draft', 'pending', 'pending_executive_approval', 'emergency_pending_approval', 'submitted']);

        $has3WayCols = Schema::hasColumn('goods_receipts', 'three_way_match_status')
            && Schema::hasColumn('goods_receipts', 'payment_status');

        $grs3WayQuery = GoodsReceipt::with(['purchaseOrder', 'items.purchaseOrderItem', 'verifier'])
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
                ->where('accounting_status', 'pending_accounting');
            $pendingUniformReturnsCount = (clone $uniformQuery)->count();
            $flow03Queues = (clone $uniformQuery)->orderByDesc('created_at')->limit(10)->get();
        }

        $pendingStockCountsCount = 0;
        $flow04Queues = collect();
        if (Schema::hasTable('stock_counts')) {
            $countQuery = StockCount::with(['warehouse', 'items'])
                ->where('parent_id', $parentId)
                ->whereIn('status', ['draft', 'recount', 'counted', 'verified_pending_approval', 'on_hold', 'rejected']);
            $pendingStockCountsCount = (clone $countQuery)->count();
            $flow04Queues = (clone $countQuery)->orderByDesc('created_at')->limit(10)->get();
        }

        $openLowStockCount = 0;
        $lowStockAlerts = collect();
        if (Schema::hasTable('stock_low_alerts')) {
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
        ];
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
            } else {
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

        $useLaravelNotificationsTable = Schema::hasTable('notifications')
            && Schema::hasColumn('notifications', 'notifiable_type')
            && Schema::hasColumn('notifications', 'notifiable_id')
            && Schema::hasColumn('notifications', 'data');

        $notified = 0;
        foreach ($recipients as $user) {
            try {
                if ($useLaravelNotificationsTable) {
                    DB::table('notifications')->insert([
                        'id' => (string) Str::uuid(),
                        'type' => 'App\\Notifications\\WarehouseLowStockNotification',
                        'notifiable_type' => User::class,
                        'notifiable_id' => (int) $user->id,
                        'data' => json_encode([
                            'title' => $title,
                            'message' => $message,
                            'count' => count($lowStockItems),
                            'stock_item_ids' => array_map(static fn (StockItem $i): int => (int) $i->id, $lowStockItems),
                        ], JSON_UNESCAPED_UNICODE),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    Log::info('warehouse.low_stock_notification', [
                        'parent_id' => $parentId,
                        'user_id' => (int) $user->id,
                        'title' => $title,
                        'message' => $message,
                        'count' => count($lowStockItems),
                    ]);
                }
                $notified++;
            } catch (\Throwable $e) {
                Log::warning('warehouse.low_stock_notification.failed', [
                    'parent_id' => $parentId,
                    'user_id' => (int) $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($notified === 0) {
            Log::info('warehouse.low_stock_notification', [
                'parent_id' => $parentId,
                'title' => $title,
                'message' => $message,
                'count' => count($lowStockItems),
            ]);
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
