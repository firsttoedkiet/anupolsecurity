<?php

namespace App\Services;

use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Flow 01 & Flow 02 E2E Service:
 * - Reject & return to requester for revision (X loop)
 * - Partial or full disbursement with delivery method & cost/profit snapshot
 * - Recipient discrepancy reporting (short / wrong item) & warehouse resolution (Z / A loop)
 * - Direct Shortage PR creation from any requisition (Flow 01 -> Flow 02)
 * - Payroll deduction confirmation + requester notification + profit calculation
 */
class StockRequisitionE2eService
{
    public function __construct(
        protected StockMovementService $stockMovementService
    ) {
    }

    /**
     * Reject a requisition with reason so requester can edit & resubmit (X loop).
     */
    public function reject(StockRequisition $requisition, int $userId, string $reason): StockRequisition
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException('กรุณาระบุเหตุผลการไม่อนุมัติ');
        }

        return DB::transaction(function () use ($requisition, $userId, $trimmed) {
            $locked = StockRequisition::lockForUpdate()->findOrFail($requisition->id);
            if (!in_array($locked->status, ['draft', 'submitted'], true)) {
                throw new InvalidArgumentException('สามารถปฏิเสธได้เฉพาะใบเบิกที่ยังไม่ได้อนุมัติหรือจ่ายสินค้า');
            }

            $locked->status = 'rejected';
            $locked->rejected_by = $userId;
            $locked->rejected_at = now();
            $locked->rejection_reason = $trimmed;
            $locked->save();

            $this->notifyUser(
                $locked->requester_id,
                'ใบเบิกไม่ผ่านการอนุมัติ',
                'ใบเบิก ' . $locked->requisition_no . ' ไม่ผ่านการอนุมัติ: ' . $trimmed . ' (สามารถแก้ไขและส่งใหม่ได้)',
                ['stock_requisition_id' => $locked->id]
            );

            return $locked;
        }, 3);
    }

    /**
     * Disburse full or partial quantities, snapshot unit cost, compute profit, and record delivery method.
     *
     * @param array<int, int>|null $qtyByItemId Map of stock_requisition_item_id => qty to issue now (null = issue all remaining)
     */
    public function disburse(
        StockRequisition $requisition,
        int $userId,
        ?array $qtyByItemId = null,
        ?string $deliveryMethod = null
    ): StockRequisition {
        return DB::transaction(function () use ($requisition, $userId, $qtyByItemId, $deliveryMethod) {
            $locked = StockRequisition::with('items.stockItem')->lockForUpdate()->findOrFail($requisition->id);

            if (!in_array($locked->status, ['approved', 'partially_disbursed'], true)) {
                throw new InvalidArgumentException('ใบเบิกต้องอยู่ในสถานะอนุมัติแล้วหรือจ่ายบางส่วนก่อนทำรายการจ่ายสินค้า');
            }

            $totalIssuedNow = 0;
            $allFullyIssued = true;
            $totalCost = 0.0;
            $totalRevenue = 0.0;

            $sortedItems = $locked->items->sortBy('stock_item_id')->values();
            foreach ($sortedItems as $item) {
                $alreadyIssued = (int) ($item->disbursed_qty ?? 0);
                $remaining = max(0, (int) $item->quantity - $alreadyIssued);

                $issueNow = $qtyByItemId === null
                    ? $remaining
                    : (int) ($qtyByItemId[$item->id] ?? 0);

                if ($issueNow < 0 || $issueNow > $remaining) {
                    throw new InvalidArgumentException('จำนวนจ่ายออกเกินกว่าจำนวนคงค้างตามใบเบิก');
                }

                if ($issueNow > 0 && $issueNow < $remaining && !$locked->allow_partial_issue) {
                    throw new InvalidArgumentException('ใบเบิกนี้ไม่อนุญาตให้จ่ายสินค้าบางส่วน');
                }

                if ($issueNow > 0 && $item->stock_item_id) {
                    $stockItem = StockItem::where('parent_id', $locked->parent_id)
                        ->lockForUpdate()
                        ->findOrFail($item->stock_item_id);

                    $this->stockMovementService->issue(
                        (int) $stockItem->id,
                        $issueNow,
                        'จ่ายตามใบเบิก ' . $locked->requisition_no,
                        (int) $locked->parent_id,
                        $userId,
                        (int) $locked->id,
                        'REQ ' . $locked->requisition_no
                    );

                    $item->disbursed_qty = $alreadyIssued + $issueNow;
                    if (Schema::hasColumn('stock_requisition_items', 'unit_cost_snapshot')) {
                        $item->unit_cost_snapshot = (float) ($stockItem->unit_price ?? 0);
                    }
                    $item->save();
                    $totalIssuedNow += $issueNow;
                }

                $finalIssued = (int) ($item->disbursed_qty ?? 0);
                if ($finalIssued < (int) $item->quantity) {
                    $allFullyIssued = false;
                }

                $costPerUnit = (float) ($item->unit_cost_snapshot ?: ($item->stockItem->unit_price ?? 0));
                $totalCost += $finalIssued * $costPerUnit;
                $totalRevenue += $finalIssued * (float) $item->unit_price;
            }

            if ($totalIssuedNow <= 0) {
                throw new InvalidArgumentException('กรุณาระบุจำนวนสินค้าที่ต้องการจ่ายออกอย่างน้อย 1 รายการ');
            }

            if ($deliveryMethod !== null && Schema::hasColumn('stock_requisitions', 'delivery_method')) {
                $locked->delivery_method = $deliveryMethod;
            }
            $locked->status = $allFullyIssued ? 'disbursed' : 'partially_disbursed';
            $locked->disbursed_by = $userId;
            $locked->disbursed_at = now();

            if (Schema::hasColumn('stock_requisitions', 'total_cost_amount')) {
                $locked->total_cost_amount = round($totalCost, 2);
            }
            if (Schema::hasColumn('stock_requisitions', 'total_profit_amount')) {
                $isBillable = ($locked->payroll_deduction_mode ?? 'none') !== 'none' || $totalRevenue > 0;
                $locked->total_profit_amount = $isBillable ? round($totalRevenue - $totalCost, 2) : 0.0;
            }
            $locked->save();

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Recipient reports discrepancy (shortage or wrong item) after delivery.
     *
     * @param array<int, int> $receivedQtyByItemId Map of stock_requisition_item_id => actual received qty
     */
    public function reportDiscrepancy(
        StockRequisition $requisition,
        int $userId,
        string $discrepancyType,
        array $receivedQtyByItemId,
        string $notes
    ): StockRequisition {
        if (!in_array($discrepancyType, ['short', 'wrong_item', 'both'], true)) {
            throw new InvalidArgumentException('ประเภทความไม่ถูกต้องไม่ถูกต้อง');
        }
        $trimmed = trim($notes);
        if ($trimmed === '') {
            throw new InvalidArgumentException('กรุณาระบุรายละเอียดรายการที่ได้รับไม่ครบหรือไม่ตรง');
        }

        return DB::transaction(function () use ($requisition, $userId, $discrepancyType, $receivedQtyByItemId, $trimmed) {
            $locked = StockRequisition::with('items')->lockForUpdate()->findOrFail($requisition->id);

            if (!in_array($locked->status, ['disbursed', 'partially_disbursed', 'completed'], true)) {
                throw new InvalidArgumentException('สามารถแจ้งรับของไม่ครบ/ไม่ถูกต้องได้เฉพาะใบเบิกที่จัดส่งแล้ว');
            }

            foreach ($locked->items as $item) {
                $disbursed = (int) ($item->disbursed_qty ?: $item->quantity);
                if (array_key_exists($item->id, $receivedQtyByItemId)) {
                    $received = max(0, (int) $receivedQtyByItemId[$item->id]);
                    $item->received_qty = $received;
                    $item->shortage_qty = max(0, $disbursed - $received);
                    $item->save();
                }
            }

            $locked->discrepancy_status = 'reported';
            $locked->discrepancy_type = $discrepancyType;
            $locked->discrepancy_notes = $trimmed;
            $locked->discrepancy_reported_by = $userId;
            $locked->discrepancy_reported_at = now();
            $locked->save();

            $this->notifyUser(
                $locked->disbursed_by ?: $locked->created_by,
                'แจ้งรับสินค้าไม่ครบ/ไม่ถูกต้อง',
                'ใบเบิก ' . $locked->requisition_no . ' มีการแจ้งความไม่ถูกต้อง (' . $discrepancyType . '): ' . $trimmed,
                ['stock_requisition_id' => $locked->id]
            );

            return $locked->fresh('items');
        }, 3);
    }

    /**
     * Warehouse resolves a reported discrepancy (reissue from stock or open shortage PR).
     */
    public function resolveDiscrepancy(
        StockRequisition $requisition,
        int $userId,
        string $resolutionAction,
        ?string $notes = null
    ): StockRequisition {
        return DB::transaction(function () use ($requisition, $userId, $resolutionAction, $notes) {
            $locked = StockRequisition::with('items')->lockForUpdate()->findOrFail($requisition->id);
            if ($locked->discrepancy_status !== 'reported') {
                throw new InvalidArgumentException('ไม่มีรายการแจ้งความไม่ถูกต้องที่รอตรวจสอบ');
            }

            $locked->discrepancy_status = 'resolved';
            $locked->discrepancy_resolved_by = $userId;
            $locked->discrepancy_resolved_at = now();
            if ($notes) {
                $locked->discrepancy_notes = trim(($locked->discrepancy_notes ?? '') . "\n[Resolution: {$resolutionAction}] " . $notes);
            }
            $locked->save();

            return $locked;
        }, 3);
    }

    /**
     * Flow 01 -> Flow 02 (A): Create a Purchase Request directly from any requisition's shortage items.
     */
    public function createShortagePrFromRequisition(StockRequisition $requisition, int $userId): PurchaseRequest
    {
        return DB::transaction(function () use ($requisition, $userId) {
            $locked = StockRequisition::with('items.stockItem')->lockForUpdate()->findOrFail($requisition->id);
            $shortageLines = [];

            foreach ($locked->items as $item) {
                $stockQty = $item->stockItem ? (int) $item->stockItem->quantity : 0;
                $needed = $item->shortage_qty > 0
                    ? (int) $item->shortage_qty
                    : max(0, (int) $item->quantity - (int) ($item->disbursed_qty ?? 0) - $stockQty);

                if ($needed > 0) {
                    $shortageLines[] = [
                        'item' => $item,
                        'qty' => $needed,
                    ];
                }
            }

            if ($shortageLines === []) {
                throw new InvalidArgumentException('สินค้าในคลังเพียงพอครบทุกรายการ ไม่มีส่วนขาดสำหรับเปิดใบขอซื้อ');
            }

            $pr = PurchaseRequest::create([
                'document_no' => PurchaseRequest::generateDocumentNo((int) $locked->parent_id),
                'reference_no' => PurchaseRequest::generateReferenceNo((int) $locked->parent_id),
                'department' => 'คลังสินค้า (อ้างอิงใบเบิก ' . $locked->requisition_no . ')',
                'requester_id' => $userId,
                'stock_requisition_id' => $locked->id,
                'requester_name' => optional(User::find($userId))->name ?? 'เจ้าหน้าที่คลัง',
                'request_date' => now()->toDateString(),
                'is_vat_applicable' => false,
                'status' => 'draft',
                'parent_id' => $locked->parent_id,
                'created_by' => $userId,
            ]);

            foreach ($shortageLines as $line) {
                $reqItem = $line['item'];
                $stockItem = $reqItem->stockItem;
                PurchaseRequestItem::create([
                    'purchase_request_id' => $pr->id,
                    'stock_item_id' => $reqItem->stock_item_id,
                    'item_name' => $stockItem ? $stockItem->name : ('รายการ #' . $reqItem->stock_item_id),
                    'quantity' => $line['qty'],
                    'unit' => $reqItem->unit ?: 'ชิ้น',
                    'unit_price' => (float) ($stockItem->unit_price ?? $reqItem->unit_price ?? 0),
                    'notes' => 'ส่วนขาดจากใบเบิก ' . $locked->requisition_no,
                ]);
            }

            return $pr->fresh('items');
        }, 3);
    }

    /**
     * Confirm payroll deduction, notify requester with deducted amount & period, and compute profit.
     */
    public function confirmPayrollDeductionAndNotify(
        StockRequisition $requisition,
        int $userId,
        string $payrollPeriod
    ): StockRequisition {
        return DB::transaction(function () use ($requisition, $payrollPeriod) {
            $locked = StockRequisition::with('items.stockItem')->lockForUpdate()->findOrFail($requisition->id);

            $totalRevenue = 0.0;
            $totalCost = 0.0;
            foreach ($locked->items as $item) {
                $qty = (int) ($item->disbursed_qty ?: $item->quantity);
                $cost = (float) ($item->unit_cost_snapshot ?: ($item->stockItem->unit_price ?? 0));
                $totalRevenue += $qty * (float) $item->unit_price;
                $totalCost += $qty * $cost;
            }

            $locked->payroll_period = trim($payrollPeriod);
            $locked->payroll_notified_at = now();
            $locked->total_cost_amount = round($totalCost, 2);
            $locked->total_profit_amount = round($totalRevenue - $totalCost, 2);
            if ($locked->status === 'disbursed') {
                $locked->status = 'completed';
            }
            $locked->save();

            $this->notifyUser(
                $locked->requester_id,
                'แจ้งผลการหักเงินเดือนค่าเบิกอุปกรณ์',
                sprintf(
                    'ใบเบิก %s หักเงินเดือนเรียบร้อยแล้ว ยอด %.2f บาท รอบเงินเดือน %s',
                    $locked->requisition_no,
                    $totalRevenue,
                    $locked->payroll_period
                ),
                [
                    'stock_requisition_id' => $locked->id,
                    'deducted_amount' => round($totalRevenue, 2),
                    'payroll_period' => $locked->payroll_period,
                ]
            );

            return $locked;
        }, 3);
    }

    protected function notifyUser(?int $userId, string $title, string $message, array $extra = []): void
    {
        if (!$userId || !Schema::hasTable('notifications')) {
            return;
        }
        try {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\WarehouseWorkflowNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $userId,
                'data' => json_encode(array_merge(['title' => $title, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Non-blocking
        }
    }
}
