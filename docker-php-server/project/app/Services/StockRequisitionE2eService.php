<?php

namespace App\Services;

use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Flow 01 & Flow 02 E2E Service (Unified Web & Mobile):
 * - 2-Tier Approval (Head / Executive > threshold) with Maker != Approver SoD
 * - Reject & return to requester for revision (X loop, including pending_executive_approval)
 * - Partial or full disbursement with delivery method & cost/profit snapshot
 * - Recipient discrepancy reporting (standardized status = 'open') & warehouse resolution (Z / A loop)
 * - Direct Shortage PR creation from any requisition (Flow 01 -> Flow 02)
 * - Payroll deduction confirmation + requester notification + profit calculation
 */
class StockRequisitionE2eService
{
    public const DISCREPANCY_SHORT = 'short';
    public const DISCREPANCY_SHORTAGE = 'shortage';
    public const DISCREPANCY_WRONG_ITEM = 'wrong_item';
    public const DISCREPANCY_BOTH = 'both';

    public static array $discrepancyTypeLabels = [
        self::DISCREPANCY_SHORT => 'ได้รับสินค้าไม่ครบตามใบเบิก',
        self::DISCREPANCY_SHORTAGE => 'ได้รับสินค้าไม่ครบตามใบเบิก',
        self::DISCREPANCY_WRONG_ITEM => 'ได้รับสินค้าผิดรายการ',
        self::DISCREPANCY_BOTH => 'ได้รับไม่ครบและไม่ตรงรายการ',
    ];

    public function __construct(
        protected StockMovementService $stockMovementService
    ) {
    }

    /**
     * Flow 01 Wave 6: Tier 1 Head Approval with configurable executive threshold (default 5,000 THB).
     */
    public function headApprove(
        StockRequisition $requisition,
        int $userId,
        ?string $signature = null,
        ?float $overrideThreshold = null
    ): StockRequisition {
        return DB::transaction(function () use ($requisition, $userId, $signature, $overrideThreshold) {
            $locked = StockRequisition::with('items')->lockForUpdate()->findOrFail($requisition->id);

            if (!in_array($locked->status, ['draft', 'pending', 'submitted'], true)) {
                throw new InvalidArgumentException('ใบเบิกต้องอยู่ในสถานะรออนุมัติก่อนให้หัวหน้าคลังอนุมัติ');
            }

            if ((int) $locked->created_by === $userId || (int) $locked->requester_id === $userId) {
                throw new InvalidArgumentException('ผู้ขอเบิกไม่สามารถอนุมัติคำขอเบิกของตนเองได้ (Maker ≠ Approver)');
            }

            $threshold = $overrideThreshold;
            if ($threshold === null) {
                $appSettings = function_exists('settings') ? settings() : [];
                $threshold = (float) ($appSettings['warehouse_requisition_executive_threshold'] ?? 5000);
            }

            $totalAmount = (float) $locked->items->sum(fn ($i) => (float) $i->quantity * (float) $i->unit_price);
            $requiresExec = $totalAmount > $threshold;

            if (Schema::hasColumn('stock_requisitions', 'head_approved_by')) {
                $locked->head_approved_by = $userId;
            }
            if (Schema::hasColumn('stock_requisitions', 'head_approved_at')) {
                $locked->head_approved_at = now();
            }
            if ($signature !== null && Schema::hasColumn('stock_requisitions', 'head_signature')) {
                $locked->head_signature = $signature;
            }
            if (Schema::hasColumn('stock_requisitions', 'requires_executive_approval')) {
                $locked->requires_executive_approval = $requiresExec;
            }
            if (Schema::hasColumn('stock_requisitions', 'executive_threshold_amount')) {
                $locked->executive_threshold_amount = round($threshold, 2);
            }

            if ($requiresExec) {
                $locked->status = 'pending_executive_approval';
            } else {
                $locked->status = 'approved';
                $locked->approved_by = $userId;
                $locked->approved_at = now();
            }

            $locked->save();

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Flow 01 Wave 6: Tier 2 Executive Approval when requisition exceeds threshold.
     */
    public function executiveApprove(
        StockRequisition $requisition,
        int $userId,
        ?string $signature = null
    ): StockRequisition {
        return DB::transaction(function () use ($requisition, $userId, $signature) {
            $locked = StockRequisition::lockForUpdate()->findOrFail($requisition->id);

            if ($locked->status !== 'pending_executive_approval') {
                throw new InvalidArgumentException('ใบเบิกต้องอยู่ในสถานะรอผู้บริหารอนุมัติเท่านั้น');
            }

            if ((int) $locked->created_by === $userId || (int) $locked->requester_id === $userId) {
                throw new InvalidArgumentException('ผู้ขอเบิกไม่สามารถอนุมัติคำขอเบิกของตนเองได้ (Maker ≠ Approver)');
            }

            if (Schema::hasColumn('stock_requisitions', 'executive_approved_by')) {
                $locked->executive_approved_by = $userId;
            }
            if (Schema::hasColumn('stock_requisitions', 'executive_approved_at')) {
                $locked->executive_approved_at = now();
            }
            if ($signature !== null && Schema::hasColumn('stock_requisitions', 'executive_signature')) {
                $locked->executive_signature = $signature;
            }

            $locked->status = 'approved';
            $locked->approved_by = $userId;
            $locked->approved_at = now();
            $locked->save();

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Flow 01 Wave 6: Confirm Receipt + trigger Payroll Deduction & Profit Calculation when chargeable.
     */
    public function confirmReceipt(StockRequisition $requisition, int $userId): StockRequisition
    {
        return DB::transaction(function () use ($requisition, $userId) {
            $locked = StockRequisition::with('items.stockItem')->lockForUpdate()->findOrFail($requisition->id);

            if ($locked->status === 'completed') {
                throw new InvalidArgumentException('ใบเบิกนี้ได้รับการยืนยันรับสินค้าเรียบร้อยแล้ว');
            }

            if (!in_array($locked->status, ['disbursed', 'partially_disbursed'], true)) {
                throw new InvalidArgumentException('สามารถยืนยันรับสินค้าได้เฉพาะใบเบิกที่จ่ายสินค้าแล้วเท่านั้น');
            }

            if (in_array($locked->discrepancy_status, ['open', 'reported'], true)) {
                throw new InvalidArgumentException('ใบเบิกนี้มีรายการแจ้งปัญหาสินค้าค้างอยู่ กรุณารอคลังสินค้าดำเนินการแก้ไขก่อนยืนยันรับ');
            }

            $totalRevenue = 0.0;
            $totalCost = 0.0;
            foreach ($locked->items as $item) {
                $qty = (int) ($item->disbursed_qty ?: $item->quantity);
                $cost = (float) ($item->unit_cost_snapshot ?: ($item->stockItem->unit_price ?? 0));
                $totalRevenue += $qty * (float) $item->unit_price;
                $totalCost += $qty * $cost;
            }

            $now = now();
            $locked->status = 'completed';
            $locked->received_by = $userId;
            $locked->received_at = $now;
            $locked->recorded_by = $userId;
            $locked->recorded_at = $now;

            $billingType = $this->resolveBillingType($locked);

            if (Schema::hasColumn('stock_requisitions', 'total_cost_amount')) {
                $locked->total_cost_amount = round($totalCost, 2);
            }

            if ($billingType !== 'no_charge') {
                if (Schema::hasColumn('stock_requisitions', 'payroll_deduction_status')) {
                    // Keep pending_deduction until Finance explicitly confirms payroll deduction
                    if ($locked->payroll_deduction_status !== 'deducted') {
                        $locked->payroll_deduction_status = 'pending_deduction';
                    }
                }
                if (Schema::hasColumn('stock_requisitions', 'total_profit_amount')) {
                    $locked->total_profit_amount = round($totalRevenue - $totalCost, 2);
                }
            } else {
                if (Schema::hasColumn('stock_requisitions', 'payroll_deduction_status')) {
                    $locked->payroll_deduction_status = 'none';
                }
                if (Schema::hasColumn('stock_requisitions', 'total_profit_amount')) {
                    $locked->total_profit_amount = 0.0;
                }
            }

            $locked->save();

            return $locked->fresh(['warehouse', 'items.stockItem', 'disburser', 'receiver']);
        }, 3);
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
            if (!in_array($locked->status, ['draft', 'submitted', 'pending', 'pending_executive_approval'], true)) {
                throw new InvalidArgumentException('สามารถปฏิเสธได้เฉพาะใบเบิกที่ยังไม่ได้อนุมัติหรือจ่ายสินค้า');
            }

            if ((int) $locked->created_by === $userId || (int) $locked->requester_id === $userId) {
                throw new InvalidArgumentException('ผู้ขอเบิกไม่สามารถอนุมัติหรือปฏิเสธคำขอเบิกของตนเองได้');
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

            $billingType = $this->resolveBillingType($locked);
            if (Schema::hasColumn('stock_requisitions', 'total_cost_amount')) {
                $locked->total_cost_amount = round($totalCost, 2);
            }
            if (Schema::hasColumn('stock_requisitions', 'total_profit_amount')) {
                $locked->total_profit_amount = $billingType !== 'no_charge' ? round($totalRevenue - $totalCost, 2) : 0.0;
            }
            if (Schema::hasColumn('stock_requisitions', 'payroll_deduction_status')) {
                $locked->payroll_deduction_status = $billingType === 'no_charge' ? 'none' : 'pending_deduction';
            }
            $locked->save();

            return $locked->fresh(['warehouse', 'items.stockItem', 'disburser', 'receiver']);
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
        string $notes,
        $discrepancyReceivedItems = null
    ): StockRequisition {
        if (!in_array($discrepancyType, ['short', 'shortage', 'wrong_item', 'both'], true)) {
            throw new InvalidArgumentException('ประเภทความไม่ถูกต้องไม่ถูกต้อง');
        }
        $trimmed = trim($notes);
        if ($trimmed === '') {
            throw new InvalidArgumentException('กรุณาระบุรายละเอียดรายการที่ได้รับไม่ครบหรือไม่ตรง');
        }

        return DB::transaction(function () use ($requisition, $userId, $discrepancyType, $receivedQtyByItemId, $trimmed, $discrepancyReceivedItems) {
            $locked = StockRequisition::with('items')->lockForUpdate()->findOrFail($requisition->id);

            if (!in_array($locked->status, ['disbursed', 'partially_disbursed', 'completed'], true)) {
                throw new InvalidArgumentException('สามารถแจ้งรับของไม่ครบ/ไม่ถูกต้องได้เฉพาะใบเบิกที่จัดส่งแล้ว');
            }

            if (in_array($locked->discrepancy_status, ['open', 'reported'], true)) {
                throw new InvalidArgumentException('ใบเบิกนี้มีการแจ้งปัญหาค้างดำเนินการอยู่แล้ว');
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

            $locked->discrepancy_status = 'open';
            $locked->discrepancy_type = $discrepancyType;
            $locked->discrepancy_notes = $trimmed;
            $locked->discrepancy_reported_by = $userId;
            $locked->discrepancy_reported_at = now();
            if ($discrepancyReceivedItems !== null && Schema::hasColumn('stock_requisitions', 'discrepancy_received_items')) {
                $locked->discrepancy_received_items = is_array($discrepancyReceivedItems)
                    ? $discrepancyReceivedItems
                    : ['summary' => trim((string) $discrepancyReceivedItems)];
            }
            if (Schema::hasColumn('stock_requisitions', 'discrepancy_notified_at')) {
                $locked->discrepancy_notified_at = now();
            }
            $locked->save();

            $this->notifyUser(
                $locked->disbursed_by ?: $locked->created_by,
                'แจ้งรับสินค้าไม่ครบ/ไม่ถูกต้อง',
                'ใบเบิก ' . $locked->requisition_no . ' มีการแจ้งความไม่ถูกต้อง (' . $discrepancyType . '): ' . $trimmed,
                ['stock_requisition_id' => $locked->id]
            );

            return $locked->fresh(['warehouse', 'items.stockItem', 'disburser', 'receiver']);
        }, 3);
    }

    /**
     * Warehouse resolves a reported/open discrepancy (reissue from stock or open shortage PR).
     */
    public function resolveDiscrepancy(
        StockRequisition $requisition,
        int $userId,
        string $resolutionAction,
        ?string $notes = null
    ): StockRequisition {
        return DB::transaction(function () use ($requisition, $userId, $resolutionAction, $notes) {
            $locked = StockRequisition::with('items')->lockForUpdate()->findOrFail($requisition->id);
            if (!in_array($locked->discrepancy_status, ['open', 'reported'], true)) {
                throw new InvalidArgumentException('ไม่มีรายการแจ้งความไม่ถูกต้องที่รอตรวจสอบ');
            }

            $locked->discrepancy_status = 'resolved';
            $locked->discrepancy_resolved_by = $userId;
            $locked->discrepancy_resolved_at = now();
            if ($notes) {
                $locked->discrepancy_notes = trim(($locked->discrepancy_notes ?? '') . "\n[Resolution: {$resolutionAction}] " . $notes);
            }
            $locked->save();

            $this->notifyUser(
                $locked->requester_id,
                'แก้ไขปัญหาการรับสินค้าเรียบร้อยแล้ว',
                'ใบเบิก ' . $locked->requisition_no . ' ฝ่ายคลังได้ดำเนินการแก้ไขปัญหาการรับสินค้าแล้ว (' . $resolutionAction . ')',
                ['stock_requisition_id' => $locked->id, 'resolution_action' => $resolutionAction]
            );

            return $locked->fresh(['warehouse', 'items.stockItem', 'disburser', 'receiver']);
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
        $trimmedPeriod = trim($payrollPeriod);
        if ($trimmedPeriod === '') {
            throw new InvalidArgumentException('กรุณาระบุรอบเงินเดือนที่หักค่าใช้จ่าย');
        }

        return DB::transaction(function () use ($requisition, $trimmedPeriod) {
            $locked = StockRequisition::with('items.stockItem')->lockForUpdate()->findOrFail($requisition->id);

            if (!in_array($locked->status, ['disbursed', 'partially_disbursed', 'completed'], true)) {
                throw new InvalidArgumentException('สามารถยืนยันหักเงินเดือนได้เฉพาะใบเบิกที่จ่ายสินค้าแล้วเท่านั้น');
            }

            $billingType = $this->resolveBillingType($locked);
            if ($billingType === 'no_charge') {
                throw new InvalidArgumentException('ใบเบิกประเภทไม่คิดค่าใช้จ่าย (No Charge) ไม่สามารถยืนยันหักเงินเดือนได้');
            }

            $totalRevenue = 0.0;
            $totalCost = 0.0;
            foreach ($locked->items as $item) {
                $qty = (int) ($item->disbursed_qty ?: $item->quantity);
                $cost = (float) ($item->unit_cost_snapshot ?: ($item->stockItem->unit_price ?? 0));
                $totalRevenue += $qty * (float) $item->unit_price;
                $totalCost += $qty * $cost;
            }

            $locked->payroll_period = $trimmedPeriod;
            $locked->payroll_notified_at = now();
            if (Schema::hasColumn('stock_requisitions', 'payroll_deduction_status')) {
                $locked->payroll_deduction_status = 'deducted';
            }
            if (Schema::hasColumn('stock_requisitions', 'total_cost_amount')) {
                $locked->total_cost_amount = round($totalCost, 2);
            }
            if (Schema::hasColumn('stock_requisitions', 'total_profit_amount')) {
                $locked->total_profit_amount = round($totalRevenue - $totalCost, 2);
            }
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

    public function resolveBillingType(StockRequisition $requisition): string
    {
        if (Schema::hasColumn('stock_requisitions', 'billing_type') && !empty($requisition->billing_type)) {
            return (string) $requisition->billing_type;
        }
        if (Schema::hasColumn('stock_requisitions', 'is_payroll_deductible') && $requisition->is_payroll_deductible !== null) {
            return $requisition->is_payroll_deductible ? 'chargeable' : 'no_charge';
        }

        return $requisition->purpose === 'new_unit' ? 'no_charge' : 'chargeable';
    }

    protected function notifyUser(?int $userId, string $title, string $message, array $extra = []): void
    {
        if (!$userId) {
            return;
        }

        try {
            if (
                Schema::hasTable('notifications')
                && Schema::hasColumn('notifications', 'notifiable_type')
                && Schema::hasColumn('notifications', 'notifiable_id')
                && Schema::hasColumn('notifications', 'data')
            ) {
                DB::table('notifications')->insert([
                    'id' => (string) Str::uuid(),
                    'type' => 'App\\Notifications\\WarehouseWorkflowNotification',
                    'notifiable_type' => User::class,
                    'notifiable_id' => $userId,
                    'data' => json_encode(array_merge(['title' => $title, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                return;
            }

            Log::info('warehouse.notification', [
                'user_id' => $userId,
                'title' => $title,
                'message' => $message,
                'extra' => $extra,
            ]);
        } catch (\Throwable $e) {
            Log::warning('warehouse.notification.failed', [
                'user_id' => $userId,
                'title' => $title,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
