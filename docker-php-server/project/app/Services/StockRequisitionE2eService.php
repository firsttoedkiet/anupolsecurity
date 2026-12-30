<?php

namespace App\Services;

use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\StockRequisition;
use App\Models\StockRequisitionReceipt;
use App\Models\StockRequisitionReceiptItem;
use App\Models\User;
use App\Services\Marketing\ApproverSignatureService;
use App\Models\StockRequisitionDeductionSchedule;
use App\Services\Warehouse\ProcurementNotifier;
use App\Services\Warehouse\StockRequisitionDeductionCapService;
use App\Services\Warehouse\WarehouseNotifier;
use App\Support\WarehousePolicySettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Flow 01 & Flow 02 E2E Service (Unified Web & Mobile):
 * - 3-Tier Approval (Warehouse staff / Head / Executive > threshold) with Maker != Approver SoD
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
        protected StockMovementService $stockMovementService,
        protected StockRequisitionAccess $access,
        protected StockRequisitionDeductionCapService $deductionCap
    ) {
    }

    /**
     * ส่งใบเบิกเข้าคิวขั้นที่ 1 (เจ้าหน้าที่คลัง) พร้อมบันทึกผู้บันทึกและลายเซ็นจากโปรไฟล์ของคนที่กดส่ง
     */
    public function submit(StockRequisition $requisition, User $user): StockRequisition
    {
        $requisition->clearApprovals();
        $requisition->status = 'submitted';
        $this->stampActor($requisition, 'recorder', $user->id);
        $requisition->save();
        $this->notifySubmitted($requisition);

        return $requisition;
    }

    /**
     * ขั้นที่ 1: เจ้าหน้าที่คลังตรวจแล้วส่งต่อหัวหน้าคลัง
     */
    public function staffApprove(StockRequisition $requisition, int $userId, ?string $signature = null, ?string $note = null): StockRequisition
    {
        return DB::transaction(function () use ($requisition, $userId, $signature, $note) {
            $locked = StockRequisition::lockForUpdate()->findOrFail($requisition->id);
            if ($locked->approvalStage() !== StockRequisitionAccess::TIER_STAFF) {
                throw new InvalidArgumentException(__('ใบเบิกนี้ไม่ได้รอเจ้าหน้าที่คลังตรวจ'));
            }
            if ((int) $locked->created_by === $userId || (int) $locked->requester_id === $userId) {
                throw new InvalidArgumentException(__('ผู้ขอเบิกไม่สามารถอนุมัติคำขอเบิกของตนเองได้'));
            }

            $locked->warehouse_checked_by = $userId;
            $locked->warehouse_checked_at = now();
            $locked->warehouse_check_signature = $signature;
            $locked->warehouse_check_note = $note;
            $locked->save();

            $this->notifyTier(
                $locked,
                StockRequisitionAccess::TIER_HEAD,
                'ใบเบิกรอหัวหน้าคลังอนุมัติ: ' . $locked->requisition_no,
                'เจ้าหน้าที่คลังตรวจใบเบิก ' . $locked->requisition_no . ' แล้ว รอหัวหน้าคลังอนุมัติ'
            );

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /** บันทึกผู้ทำรายการจริงลงช่องลายเซ็น พร้อมสำเนาลายเซ็นจากโปรไฟล์ (ไม่มีลายเซ็นจะแสดงเฉพาะชื่อ) */
    private function stampActor(StockRequisition $requisition, string $slot, int $userId): void
    {
        $requisition->setAttribute($slot . '_signature', app(ApproverSignatureService::class)
            ->copyToDocument(User::find($userId), 'upload/stock-requisition/pads'));
        $requisition->setAttribute($slot . '_signed_by', $userId);
        $requisition->setAttribute($slot . '_signed_at', now());
    }

    /**
     * Flow 01 Wave 6: Tier 1 Head Approval with configurable executive threshold (default 5,000 THB).
     * ข้อ 10: หัวหน้าคลังปรับคิดเงิน/ไม่คิดเงินรายบรรทัดได้ตอนอนุมัติ
     *
     * @param  array<int, bool|int|string>  $itemChargeable  map of stock_requisition_item_id => bool
     */
    public function headApprove(
        StockRequisition $requisition,
        int $userId,
        ?string $signature = null,
        ?float $overrideThreshold = null,
        ?string $note = null,
        array $itemChargeable = []
    ): StockRequisition {
        return DB::transaction(function () use ($requisition, $userId, $signature, $overrideThreshold, $note, $itemChargeable) {
            $locked = StockRequisition::with('items.stockItem')->lockForUpdate()->findOrFail($requisition->id);

            if (!in_array($locked->status, ['pending', 'submitted'], true)) {
                throw new InvalidArgumentException(__('ใบเบิกต้องอยู่ในสถานะรออนุมัติก่อนให้หัวหน้าคลังอนุมัติ'));
            }

            if ($locked->warehouse_checked_at === null) {
                throw new InvalidArgumentException(__('ต้องให้เจ้าหน้าที่คลังตรวจใบเบิกก่อน หัวหน้าคลังจึงจะอนุมัติได้'));
            }

            if ((int) $locked->warehouse_checked_by === $userId) {
                throw new InvalidArgumentException(__('ผู้ตรวจขั้นเจ้าหน้าที่คลังไม่สามารถอนุมัติขั้นหัวหน้าคลังในใบเดียวกันได้'));
            }

            if ((int) $locked->created_by === $userId || (int) $locked->requester_id === $userId) {
                throw new InvalidArgumentException(__('ผู้ขอเบิกไม่สามารถอนุมัติคำขอเบิกของตนเองได้'));
            }

            $this->assertEnoughStockToApprove($locked);

            // ข้อ 10: ปรับสถานะคิดเงินรายบรรทัดตอนอนุมัติ (พร้อมบันทึกประวัติการเปลี่ยน)
            $billingChanges = [];
            if ($itemChargeable !== [] && Schema::hasColumn('stock_requisition_items', 'is_chargeable')) {
                foreach ($locked->items as $line) {
                    if (!array_key_exists($line->id, $itemChargeable)) {
                        continue;
                    }
                    $oldVal = $locked->isLineChargeable($line);
                    $newVal = filter_var($itemChargeable[$line->id], FILTER_VALIDATE_BOOLEAN);
                    if ($oldVal !== $newVal) {
                        $billingChanges[] = sprintf(
                            '%s: %s -> %s',
                            $line->stockItem?->name ?? ('#' . $line->id),
                            $oldVal ? 'คิดเงิน' : 'ไม่คิดเงิน',
                            $newVal ? 'คิดเงิน' : 'ไม่คิดเงิน'
                        );
                    }
                    $line->is_chargeable = $newVal;
                    $line->save();
                }
                $locked->load('items.stockItem');
                $locked->syncBillingFromItems();
            }
            $this->applyPaymentTerms($locked);

            if ($billingChanges !== []) {
                $changeLog = '[หัวหน้าคลังปรับคิดเงิน #' . $userId . ': ' . implode(', ', $billingChanges) . ']';
                $note = trim(($note ? $note . ' ' : '') . $changeLog);
            }

            $threshold = $overrideThreshold ?? self::executiveThreshold();

            $totalAmount = (float) $locked->items->sum(fn ($i) => (float) $i->quantity * (float) $i->unit_price);
            // วงเงิน 0 = ส่งผู้บริหารทุกใบ รวมใบที่ไม่มียอดเงิน
            // เบิกเกินสัญญาต้องผ่านผู้บริหารเสมอ ไม่ว่ายอดเท่าไร (Q9)
            $requiresExec = $threshold <= 0 || $totalAmount > $threshold || $locked->is_out_of_contract;

            if (Schema::hasColumn('stock_requisitions', 'head_approved_by')) {
                $locked->head_approved_by = $userId;
            }
            if (Schema::hasColumn('stock_requisitions', 'head_approved_at')) {
                $locked->head_approved_at = now();
            }
            if ($signature !== null && Schema::hasColumn('stock_requisitions', 'head_signature')) {
                $locked->head_signature = $signature;
            }
            $locked->head_approval_note = $note;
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
                $this->openCashPayment($locked);
            }

            $locked->save();

            if ($requiresExec) {
                $this->notifyTier(
                    $locked,
                    StockRequisitionAccess::TIER_EXECUTIVE,
                    'ใบเบิกรอผู้บริหารอนุมัติ: ' . $locked->requisition_no,
                    $threshold <= 0 || $totalAmount <= $threshold
                        ? sprintf('ใบเบิก %s ยอด %s บาท รอผู้บริหารอนุมัติ', $locked->requisition_no, number_format($totalAmount, 2)) . ($locked->is_out_of_contract ? ' เบิกเกินสัญญา: ' . $locked->over_contract_reason : '')
                        : sprintf('ใบเบิก %s ยอด %s บาท เกินวงเงิน %s บาท รอผู้บริหารอนุมัติ', $locked->requisition_no, number_format($totalAmount, 2), number_format($threshold, 2))
                );
                app(ExecutiveLineAlertService::class)->notifyRequisition($locked, $totalAmount, $threshold);
            } else {
                $this->notifyReadyToDisburse($locked);
            }

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    public const DEFAULT_EXECUTIVE_THRESHOLD = 5000.0;

    /** วงเงินที่ต้องส่งผู้บริหาร จากหน้าตั้งค่าระบบ (เว้นว่าง = ค่าเริ่มต้น) */
    public static function executiveThreshold(): float
    {
        $value = settings()['warehouse_requisition_executive_threshold'] ?? null;

        return is_numeric($value) ? max(0.0, (float) $value) : self::DEFAULT_EXECUTIVE_THRESHOLD;
    }

    /**
     * Flow 01 Wave 6: Tier 2 Executive Approval when requisition exceeds threshold.
     */
    public function executiveApprove(
        StockRequisition $requisition,
        int $userId,
        ?string $signature = null,
        ?string $note = null
    ): StockRequisition {
        return DB::transaction(function () use ($requisition, $userId, $signature, $note) {
            $locked = StockRequisition::lockForUpdate()->findOrFail($requisition->id);

            if ($locked->status !== 'pending_executive_approval') {
                throw new InvalidArgumentException(__('ใบเบิกต้องอยู่ในสถานะรอผู้บริหารอนุมัติเท่านั้น'));
            }

            if ((int) $locked->created_by === $userId || (int) $locked->requester_id === $userId) {
                throw new InvalidArgumentException(__('ผู้ขอเบิกไม่สามารถอนุมัติคำขอเบิกของตนเองได้'));
            }

            if ($locked->head_approved_by !== null && (int) $locked->head_approved_by === $userId) {
                throw new InvalidArgumentException(__('ผู้อนุมัติชั้นหัวหน้าคลังไม่สามารถอนุมัติชั้นผู้บริหารในใบเดียวกันได้'));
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
            $locked->executive_approval_note = $note;

            $locked->status = 'approved';
            $locked->approved_by = $userId;
            $locked->approved_at = now();
            $this->openCashPayment($locked);
            $locked->save();
            $this->notifyReadyToDisburse($locked);

            return $locked->fresh('items.stockItem');
        }, 3);
    }

    /**
     * Flow 01: ผู้เบิกยืนยันรับสินค้า -> บันทึกรอบการรับ ยอดจะหักเงินเดือนเมื่อการเงินตรวจแล้วด้วย (WPF-07)
     */
    public function confirmReceipt(StockRequisition $requisition, int $userId, ?string $attachment = null): StockRequisition
    {
        return DB::transaction(function () use ($requisition, $userId, $attachment) {
            $locked = StockRequisition::with('items.stockItem')->lockForUpdate()->findOrFail($requisition->id);

            if ($locked->status === 'completed') {
                throw new InvalidArgumentException(__('ใบเบิกนี้ได้รับการยืนยันรับสินค้าเรียบร้อยแล้ว'));
            }

            if (!in_array($locked->status, ['disbursed', 'partially_disbursed'], true)) {
                throw new InvalidArgumentException(__('สามารถยืนยันรับสินค้าได้เฉพาะใบเบิกที่จ่ายสินค้าแล้วเท่านั้น'));
            }

            if (in_array($locked->discrepancy_status, ['open', 'reported'], true)) {
                throw new InvalidArgumentException(__('ใบเบิกนี้มีรายการแจ้งปัญหาสินค้าค้างอยู่ กรุณารอคลังสินค้าดำเนินการแก้ไขก่อนยืนยันรับ'));
            }

            if ($locked->status === 'partially_disbursed' && $locked->isIssuedStockReceived()) {
                throw new InvalidArgumentException(__('ยืนยันรับของที่จ่ายมาแล้วครบถ้วน กรุณารอคลังจ่ายส่วนที่เหลือ'));
            }

            // บันทึกว่าได้รับของที่จ่ายมาแล้ว ส่วนที่แจ้งขาดและปิดเรื่องโดยไม่จ่ายทดแทนจะไม่นับว่าได้รับ
            foreach ($locked->items as $item) {
                $item->received_qty = max(0, $locked->issuedQtyFor($item) - (int) $item->shortage_qty);
                $item->save();
            }

            $now = now();
            $isLegacyIssueCharged = $this->isChargedByIssueDate($locked);
            // สร้างรอบการรับสำหรับของที่รับเพิ่มในรอบนี้ (ยกเว้นใบเก่ามากที่คิดตามวันที่จ่ายของแล้ว)
            if (!$isLegacyIssueCharged) {
                $this->recordReceiptRound($locked, $userId, $attachment ?? $locked->received_attachment);
            }

            // จ่ายบางส่วน: รับของรอบนี้แล้ว แต่ยังไม่ปิดใบเพื่อให้คลังจ่ายส่วนที่เหลือต่อได้
            if ($locked->status === 'partially_disbursed') {
                $locked->received_by = $userId;
                $locked->received_at = $now;
                if (!$isLegacyIssueCharged) {
                    $this->syncPayrollDeductionStatus($locked);
                }
                $locked->save();
                $this->notifyFinanceAfterReceipt($locked);

                return $locked->fresh(['warehouse', 'items.stockItem', 'disburser', 'receiver', 'receipts.items']);
            }

            [$totalRevenue, $totalCost, $chargeableCost] = $this->chargeTotalsDetailed($locked);

            $locked->status = 'completed';
            $locked->received_by = $userId;
            $locked->received_at = $now;
            $locked->recorded_by = $userId;
            $locked->recorded_at = $now;

            if (Schema::hasColumn('stock_requisitions', 'total_cost_amount')) {
                $locked->total_cost_amount = round($totalCost, 2);
            }

            $hasChargeable = $locked->items->contains(fn ($i) => $locked->isLineChargeable($i));
            if (Schema::hasColumn('stock_requisitions', 'total_profit_amount')) {
                $locked->total_profit_amount = $hasChargeable ? round($totalRevenue - $chargeableCost, 2) : 0.0;
            }

            if (!$isLegacyIssueCharged) {
                $this->syncPayrollDeductionStatus($locked);
            }
            $locked->save();
            $this->notifyFinanceAfterReceipt($locked);

            return $locked->fresh(['warehouse', 'items.stockItem', 'disburser', 'receiver', 'receipts.items']);
        }, 3);
    }

    /**
     * Reject a requisition with reason so requester can edit & resubmit (X loop).
     */
    public function reject(StockRequisition $requisition, int $userId, string $reason): StockRequisition
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException(__('กรุณาระบุเหตุผลการไม่อนุมัติ'));
        }

        return DB::transaction(function () use ($requisition, $userId, $trimmed) {
            $locked = StockRequisition::lockForUpdate()->findOrFail($requisition->id);
            if ($locked->approvalStage() === null) {
                throw new InvalidArgumentException(__('สามารถปฏิเสธได้เฉพาะใบเบิกที่ยังไม่ได้อนุมัติหรือจ่ายสินค้า'));
            }

            if ((int) $locked->created_by === $userId || (int) $locked->requester_id === $userId) {
                throw new InvalidArgumentException(__('ผู้ขอเบิกไม่สามารถอนุมัติหรือปฏิเสธคำขอเบิกของตนเองได้'));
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
                throw new InvalidArgumentException(__('ใบเบิกต้องอยู่ในสถานะอนุมัติแล้วหรือจ่ายบางส่วนก่อนทำรายการจ่ายสินค้า'));
            }

            $method = $deliveryMethod ?: $locked->delivery_method;
            if (!array_key_exists((string) $method, StockRequisition::$deliveryMethods)) {
                throw new InvalidArgumentException(__('กรุณาเลือกช่องทางจัดส่งก่อนจ่ายสินค้า'));
            }

            $totalIssuedNow = 0;
            $allFullyIssued = true;
            $totalRevenue = 0.0;

            $sortedItems = $locked->items->sortBy('stock_item_id')->values();
            foreach ($sortedItems as $item) {
                $alreadyIssued = (int) ($item->disbursed_qty ?? 0);
                $remaining = max(0, (int) $item->quantity - $alreadyIssued);

                $issueNow = $qtyByItemId === null
                    ? $remaining
                    : (int) ($qtyByItemId[$item->id] ?? 0);

                if ($issueNow < 0 || $issueNow > $remaining) {
                    throw new InvalidArgumentException(__('จำนวนจ่ายออกเกินกว่าจำนวนคงค้างตามใบเบิก'));
                }

                if ($issueNow < $remaining && !$locked->allow_partial_issue) {
                    throw new InvalidArgumentException(__('ใบเบิกนี้ไม่อนุญาตให้จ่ายสินค้าบางส่วน'));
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

                $totalRevenue += $finalIssued * (float) $item->unit_price;
            }

            if ($totalIssuedNow <= 0) {
                throw new InvalidArgumentException(__('กรุณาระบุจำนวนสินค้าที่ต้องการจ่ายออกอย่างน้อย 1 รายการ'));
            }

            $locked->delivery_method = $method;
            $locked->status = $allFullyIssued ? 'disbursed' : 'partially_disbursed';
            $locked->disbursed_by = $userId;
            $locked->disbursed_at = now();
            $this->stampActor($locked, 'approver_disburse', $userId);

            [$chargeRevenue, $totalCost, $chargeableCost] = $this->chargeTotalsDetailed($locked);
            $hasChargeable = $locked->items->contains(fn ($i) => $locked->isLineChargeable($i));
            if (Schema::hasColumn('stock_requisitions', 'total_cost_amount')) {
                $locked->total_cost_amount = $totalCost;
            }
            if (Schema::hasColumn('stock_requisitions', 'total_profit_amount')) {
                $locked->total_profit_amount = $hasChargeable ? round($chargeRevenue - $chargeableCost, 2) : 0.0;
            }
            // ของที่จ่ายเพิ่มทำให้ยอดเปลี่ยน การเงินต้องตรวจรอบใหม่ ส่วนรอบที่หักไปแล้วคงเดิม
            $needsFinance = !$locked->isCash() && $this->resolveBillingType($locked) !== 'no_charge' && $hasChargeable;
            if ($needsFinance) {
                $locked->payroll_notified_at = null;
                $locked->payroll_verified_by = null;
            }
            $this->syncPayrollDeductionStatus($locked);
            $locked->save();

            if ($needsFinance && $locked->canFinanceVerifyPayroll()) {
                $this->notifyFinanceToVerify($locked, 'คลังจัดส่งสินค้าแล้ว กรุณาตรวจสอบและยืนยันยอดหักเงินเดือน');
            }
            $this->notifyUser(
                $locked->requester_id,
                'คลังจ่ายสินค้าแล้ว',
                'ใบเบิก ' . $locked->requisition_no . ' คลังจ่ายสินค้าแล้ว กรุณาตรวจนับและยืนยันรับของ',
                ['stock_requisition_id' => $locked->id]
            );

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
            throw new InvalidArgumentException(__('ประเภทปัญหาที่แจ้งไม่ถูกต้อง'));
        }
        $trimmed = trim($notes);
        if ($trimmed === '') {
            throw new InvalidArgumentException(__('กรุณาระบุรายละเอียดรายการที่ได้รับไม่ครบหรือไม่ตรง'));
        }

        return DB::transaction(function () use ($requisition, $userId, $discrepancyType, $receivedQtyByItemId, $trimmed, $discrepancyReceivedItems) {
            $locked = StockRequisition::with('items')->lockForUpdate()->findOrFail($requisition->id);

            if (!in_array($locked->status, ['disbursed', 'partially_disbursed', 'completed'], true)) {
                throw new InvalidArgumentException(__('สามารถแจ้งรับของไม่ครบ/ไม่ถูกต้องได้เฉพาะใบเบิกที่จัดส่งแล้ว'));
            }

            if (in_array($locked->discrepancy_status, ['open', 'reported'], true)) {
                throw new InvalidArgumentException(__('ใบเบิกนี้มีการแจ้งปัญหาค้างดำเนินการอยู่แล้ว'));
            }

            // ข้อ 1 & 2: ปฏิเสธเมื่อปิดใบแล้ว หรือเมื่อเคยยืนยันรับครบตามที่จ่ายแล้ว
            $hasAnyReceipt = Schema::hasTable('stock_requisition_receipts') && $locked->receipts()->exists();
            $hasUnconfirmedIssued = $locked->items->contains(fn ($item) => $locked->issuedQtyFor($item) > $locked->confirmedReceiptQtyFor((int) $item->id));
            if ($locked->status === 'completed' || ($hasAnyReceipt && !$hasUnconfirmedIssued)) {
                throw new InvalidArgumentException(__('ใบเบิกนี้ยืนยันรับครบตามที่จ่ายแล้ว กรุณาติดต่อฝ่ายคลังและการเงินโดยตรง'));
            }

            $hasProblemQty = false;
            foreach ($locked->items as $item) {
                $disbursed = (int) ($item->disbursed_qty ?: $item->quantity);
                if (array_key_exists($item->id, $receivedQtyByItemId)) {
                    $received = max(0, (int) $receivedQtyByItemId[$item->id]);
                    $alreadyConfirmed = $locked->confirmedReceiptQtyFor((int) $item->id);
                    if ($received < $alreadyConfirmed) {
                        throw new InvalidArgumentException(__('จำนวนที่ได้รับของ :item ต้องไม่น้อยกว่าที่ยืนยันรับและหักเงินเดือนไปแล้ว (:qty)', [
                            'item' => $item->stockItem?->name ?? '-',
                            'qty' => $alreadyConfirmed,
                        ]));
                    }
                    $item->received_qty = $received;
                    $item->shortage_qty = max(0, $disbursed - $received);
                    $hasProblemQty = $hasProblemQty || $item->shortage_qty > 0;
                    $item->save();
                }
            }
            // ไม่มีจำนวนที่ขาดหรือผิด คลังจะจ่ายทดแทนหรือขอซื้อต่อไม่ได้
            if (!$hasProblemQty) {
                throw new InvalidArgumentException(__('กรุณากรอกจำนวนที่ได้รับถูกต้องให้น้อยกว่าที่จ่ายอย่างน้อย 1 รายการ ถ้าได้ของผิดรุ่นทั้งหมดให้กรอก 0'));
            }

            // ข้อ 1: การกรอกจำนวนที่ได้รับถูกต้องถือเป็นการยืนยันรับส่วนนั้น -> สร้างรอบการรับ
            $this->recordReceiptRound($locked, $userId);
            $this->syncPayrollDeductionStatus($locked);

            $locked->discrepancy_status = 'open';
            $locked->discrepancy_type = $discrepancyType;
            $locked->discrepancy_notes = $trimmed;
            $locked->discrepancy_reported_by = $userId;
            $locked->discrepancy_reported_at = now();
            $locked->discrepancy_checked_by = null;
            $locked->discrepancy_checked_at = null;
            $locked->discrepancy_check_note = null;
            if ($discrepancyReceivedItems !== null && Schema::hasColumn('stock_requisitions', 'discrepancy_received_items')) {
                $locked->discrepancy_received_items = is_array($discrepancyReceivedItems)
                    ? $discrepancyReceivedItems
                    : ['summary' => trim((string) $discrepancyReceivedItems)];
            }
            if (Schema::hasColumn('stock_requisitions', 'discrepancy_notified_at')) {
                $locked->discrepancy_notified_at = now();
            }
            $locked->save();

            $this->notifyPermissions(
                $locked,
                ['disburse stock requisition'],
                'แจ้งรับสินค้าไม่ครบ/ไม่ถูกต้อง: ' . $locked->requisition_no,
                'ใบเบิก ' . $locked->requisition_no . ' ' . match ($discrepancyType) {
                    'wrong_item' => 'ได้รับผิดรายการหรือผิดรุ่น',
                    'both' => 'ได้รับไม่ครบและผิดรายการ',
                    default => 'ได้รับไม่ครบ',
                } . ': ' . $this->shortageSummary($locked) . ' หมายเหตุ: ' . $trimmed
            );
            $this->notifyHrOnRequisition($locked, 'discrepancy');

            return $locked->fresh(['warehouse', 'items.stockItem', 'disburser', 'receiver']);
        }, 3);
    }

    /**
     * Flow 01: คลังตรวจรายการที่ผู้เบิกแจ้ง ยืนยันว่าขาดหรือผิดรายการและจำนวนที่ได้รับจริง แล้วแจ้งผลผู้เบิก
     *
     * @param array<int, int> $receivedQtyByItemId จำนวนที่ได้รับถูกต้องแยกตามรายการ
     */
    public function confirmDiscrepancyCheck(StockRequisition $requisition, int $userId, string $type, array $receivedQtyByItemId, string $note): StockRequisition
    {
        if (!in_array($type, ['short', 'wrong_item', 'both'], true)) {
            throw new InvalidArgumentException(__('ประเภทปัญหาที่แจ้งไม่ถูกต้อง'));
        }
        $trimmed = trim($note);
        if ($trimmed === '') {
            throw new InvalidArgumentException(__('กรุณาระบุผลที่คลังตรวจพบ'));
        }

        return DB::transaction(function () use ($requisition, $userId, $type, $receivedQtyByItemId, $trimmed) {
            $locked = StockRequisition::with('items.stockItem')->lockForUpdate()->findOrFail($requisition->id);
            if (!$locked->needsDiscrepancyCheck()) {
                throw new InvalidArgumentException(__('ไม่มีรายการแจ้งปัญหาที่รอคลังตรวจ'));
            }
            if (in_array($userId, [(int) $locked->requester_id, (int) $locked->discrepancy_reported_by], true)) {
                throw new InvalidArgumentException(__('ผู้แจ้งปัญหายืนยันผลตรวจของตนเองไม่ได้'));
            }

            foreach ($locked->items as $item) {
                if (!array_key_exists($item->id, $receivedQtyByItemId)) {
                    continue;
                }
                $issued = $locked->issuedQtyFor($item);
                $received = (int) $receivedQtyByItemId[$item->id];
                $alreadyConfirmed = $locked->confirmedReceiptQtyFor((int) $item->id);
                if ($received < $alreadyConfirmed) {
                    throw new InvalidArgumentException(__('จำนวนที่ได้รับของ :item ต้องไม่น้อยกว่าที่พนักงานยืนยันและหักเงินเดือนไปแล้ว (:qty)', [
                        'item' => $item->stockItem?->name ?? '-',
                        'qty' => $alreadyConfirmed,
                    ]));
                }
                if ($received < 0 || $received > $issued) {
                    throw new InvalidArgumentException(__('จำนวนที่ได้รับของ :item ต้องไม่เกินจำนวนที่จ่าย :qty', ['item' => $item->stockItem?->name ?? '-', 'qty' => $issued]));
                }
                $item->update(['received_qty' => $received, 'shortage_qty' => $issued - $received]);
            }

            $locked->discrepancy_type = $type;
            $locked->discrepancy_checked_by = $userId;
            $locked->discrepancy_checked_at = now();
            $locked->discrepancy_check_note = $trimmed;
            $locked->save();

            $this->notifyUser(
                $locked->requester_id,
                'คลังตรวจรายการที่แจ้งแล้ว',
                'ใบเบิก ' . $locked->requisition_no . ' ' . __(self::$discrepancyTypeLabels[$type]) . ': '
                    . ($this->shortageSummary($locked) ?: 'คลังตรวจแล้วไม่พบจำนวนที่ขาด') . ' ผลตรวจ: ' . $trimmed,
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
                throw new InvalidArgumentException(__('ไม่มีรายการแจ้งความไม่ถูกต้องที่รอตรวจสอบ'));
            }
            if ($locked->needsDiscrepancyCheck()) {
                throw new InvalidArgumentException(__('คลังต้องตรวจและยืนยันรายการที่ผิดก่อนเลือกวิธีแก้'));
            }

            // สรุปก่อนแก้ เพราะการจ่ายทดแทนล้างจำนวนที่ขาด
            $summary = $this->shortageSummary($locked->load('items.stockItem'));

            if ($resolutionAction === 'reissue') {
                $this->reissueShortage($locked, $userId);
            } elseif ($resolutionAction === 'shortage_pr') {
                $this->backorderShortage($locked, $userId);
            }

            $locked->discrepancy_status = 'resolved';
            $locked->discrepancy_resolved_by = $userId;
            $locked->discrepancy_resolved_at = now();
            if ($notes) {
                $locked->discrepancy_notes = trim(($locked->discrepancy_notes ?? '') . "\n[Resolution: {$resolutionAction}] " . $notes);
            }
            if ($resolutionAction === 'reissue') {
                [$chargeRevenue, $totalCost, $chargeableCost] = $this->chargeTotalsDetailed($locked);
                $hasChargeable = $locked->items->contains(fn ($i) => $locked->isLineChargeable($i));
                $locked->total_cost_amount = $totalCost;
                if (Schema::hasColumn('stock_requisitions', 'total_profit_amount')) {
                    $locked->total_profit_amount = $hasChargeable ? round($chargeRevenue - $chargeableCost, 2) : 0.0;
                }
            }
            $this->syncPayrollDeductionStatus($locked);
            $locked->save();

            $this->notifyUser(
                $locked->requester_id,
                'ผลตรวจรับสินค้าที่แจ้งไม่ครบ/ไม่ถูกต้อง',
                'ใบเบิก ' . $locked->requisition_no . ' ' . $summary . ' ผล: ' . match ($resolutionAction) {
                    'reissue' => $locked->status === 'partially_disbursed'
                        ? 'คลังกำลังเตรียมของที่ถูกต้องให้ จะแจ้งอีกครั้งเมื่อจัดส่ง'
                        : 'คลังจ่ายของที่ขาดให้แล้ว กรุณาตรวจรับอีกครั้ง',
                    'shortage_pr' => 'ของไม่พอ คลังเปิดใบขอซื้อส่วนที่ขาดแล้ว',
                    default => 'คลังปิดเรื่องแล้ว' . ($notes ? ' (' . $notes . ')' : ''),
                },
                ['stock_requisition_id' => $locked->id]
            );
            if ($locked->canFinanceVerifyPayroll()) {
                $this->notifyFinanceToVerify($locked, 'คลังแก้รายการที่ขาดแล้ว กรุณาตรวจยอดและเลือกงวดอีกครั้ง');
            }

            return $locked->fresh(['warehouse', 'items.stockItem', 'disburser', 'receiver']);
        }, 3);
    }

    /** รายการที่แจ้งขาดหรือผิด พร้อมจำนวนที่ได้รับจริงและจำนวนที่ยังขาด */
    protected function shortageSummary(StockRequisition $requisition): string
    {
        $requisition->loadMissing('items.stockItem');

        return $requisition->items
            ->filter(fn ($item) => (int) $item->shortage_qty > 0)
            ->map(fn ($item) => sprintf(
                '%s ได้รับ %d ขาด %d %s',
                $item->stockItem?->name ?? '-',
                (int) $item->received_qty,
                (int) $item->shortage_qty,
                $item->unit ?: 'ชิ้น'
            ))
            ->implode(', ');
    }

    /** ผู้เบิกรับของแล้ว: ถ้าการเงินยังไม่ตรวจให้เตือนการเงิน ถ้าตรวจไว้แล้วให้แจ้งผู้ตรวจว่าหักเงินเดือนแล้ว */
    protected function notifyFinanceAfterReceipt(StockRequisition $requisition): void
    {
        if ($requisition->canFinanceVerifyPayroll()) {
            $this->notifyFinanceToVerify($requisition, 'ผู้เบิกยืนยันรับของแล้ว กรุณาตรวจสอบและยืนยันยอดหักเงินเดือน');
        } elseif ($requisition->payroll_deduction_status === 'deducted' && $requisition->payroll_verified_by) {
            $this->notifyUser(
                (int) $requisition->payroll_verified_by,
                'บันทึกหักเงินเดือนแล้ว: ' . $requisition->requisition_no,
                sprintf('ผู้เบิกยืนยันรับของแล้ว ใบเบิก %s บันทึกหักเงินเดือน %s บาท', $requisition->requisition_no, number_format($requisition->chargeableAmount(), 2)),
                ['stock_requisition_id' => $requisition->id]
            );
        }
    }

    /** ส่งเฉพาะฝ่ายการเงิน เพราะสิทธิ์ manage payroll มีในหลายบทบาทที่ไม่ได้ตรวจยอด รวมถึง รปภ. */
    protected function notifyFinanceToVerify(StockRequisition $requisition, string $text): void
    {
        $this->notifyPermissions(
            $requisition,
            ['verify 3way match'],
            'รอตรวจสอบยอดหักเงินเดือน: ' . $requisition->requisition_no,
            'ใบเบิก ' . $requisition->requisition_no . ' ' . $text
        );
    }

    /** ใบเก่าที่คิดยอดหักตามวันที่จ่ายไปแล้ว กลับไปขั้นจ่ายไม่ได้ เพราะจะถูกคิดหักซ้ำ */
    protected function isChargedByIssueDate(StockRequisition $requisition): bool
    {
        return $requisition->payroll_deduction_status === 'none'
            && $this->resolveBillingType($requisition) !== 'no_charge'
            && $requisition->status !== 'partially_disbursed';
    }

    /** คืนจำนวนที่ขาดเป็นยอดค้างจ่าย เพื่อให้กลับไปเตรียมของ พิมพ์ใบส่งมอบ และเลือกวิธีจัดส่งอีกรอบ */
    protected function reopenShortageForIssue(StockRequisition $locked): void
    {
        // คำนวณครบทุกบรรทัดก่อนบันทึก เพราะใบเก่าอ้างจำนวนที่จ่ายจากทั้งใบ
        $issued = $locked->items->mapWithKeys(fn ($item) => [$item->id => $locked->issuedQtyFor($item)]);
        foreach ($locked->items as $item) {
            $item->disbursed_qty = max(0, $issued[$item->id] - (int) $item->shortage_qty);
            $item->shortage_qty = 0;
            $item->save();
        }
        $locked->status = 'partially_disbursed';
        $locked->delivery_method = null;
    }

    /**
     * Flow 01: มีของที่ถูกต้อง ให้กลับไปขั้นเตรียมและส่งมอบ สต็อกตัดเมื่อคลังบันทึกจัดส่ง
     */
    protected function reissueShortage(StockRequisition $locked, int $userId): void
    {
        $short = $this->shortItems($locked);
        foreach ($short->groupBy('stock_item_id') as $stockItemId => $lines) {
            $need = (int) $lines->sum('shortage_qty');
            $stock = StockItem::where('parent_id', $locked->parent_id)->lockForUpdate()->findOrFail($stockItemId);
            if ((int) $stock->quantity < $need) {
                throw new InvalidArgumentException(__('ของในคลังไม่พอ: :item (มี :have ต้องการ :need) กรุณาเลือกขอซื้อของที่ขาด', ['item' => $stock->name, 'have' => (int) $stock->quantity, 'need' => $need]));
            }
        }
        if (!$this->isChargedByIssueDate($locked)) {
            $this->reopenShortageForIssue($locked);
            $this->notifyPermissions(
                $locked,
                ['disburse stock requisition'],
                'รอเตรียมและส่งของทดแทน: ' . $locked->requisition_no,
                'ใบเบิก ' . $locked->requisition_no . ' กรุณาเตรียมของที่ถูกต้อง พิมพ์ใบส่งมอบ และบันทึกจัดส่ง'
            );

            return;
        }

        foreach ($short->sortBy('stock_item_id') as $item) {
            $this->stockMovementService->issue(
                (int) $item->stock_item_id,
                (int) $item->shortage_qty,
                'จ่ายทดแทนตามใบเบิก ' . $locked->requisition_no,
                (int) $locked->parent_id,
                $userId,
                (int) $locked->id,
                'REQ-RE ' . $locked->requisition_no
            );
            $item->shortage_qty = 0;
            $item->received_qty = null;
            $item->save();
        }

        if ($locked->status === 'completed') {
            $locked->status = 'disbursed';
        }
        $locked->disbursed_by = $userId;
    }

    /**
     * เปิดใบขอซื้อส่วนที่ขาด และคืนจำนวนนั้นเป็นยอดค้างจ่าย เพื่อให้จ่ายต่อได้เมื่อของเข้า
     */
    protected function backorderShortage(StockRequisition $locked, int $userId): void
    {
        if ($this->isChargedByIssueDate($locked)) {
            throw new InvalidArgumentException(__('ใบเบิกเก่านี้คิดยอดหักเงินเดือนไปแล้ว กรุณาจ่ายทดแทน หรือเปิดใบเบิกใหม่สำหรับส่วนที่ขาด'));
        }

        $this->shortItems($locked);
        if (!$this->openShortagePr($locked)) {
            $this->createShortagePrFromRequisition($locked, $userId);
        }
        $this->reopenShortageForIssue($locked);
    }

    protected function shortItems(StockRequisition $locked)
    {
        $short = $locked->items->filter(fn ($i) => (int) $i->shortage_qty > 0 && $i->stock_item_id);
        if ($short->isEmpty()) {
            throw new InvalidArgumentException(__('ยังไม่มีจำนวนที่ขาด กรุณาให้ผู้เบิกระบุจำนวนที่ได้รับถูกต้องก่อน'));
        }

        return $short;
    }

    protected function openShortagePr(StockRequisition $requisition): ?PurchaseRequest
    {
        return PurchaseRequest::where('stock_requisition_id', $requisition->id)
            ->whereNotIn('status', ['rejected', 'cancelled'])
            ->whereDoesntHave('purchaseOrders', fn ($q) => $q->where('status', 'closed'))
            ->first();
    }

    /**
     * Flow 01 -> Flow 02 (A): Create a Purchase Request directly from any requisition's shortage items.
     */
    public function createShortagePrFromRequisition(StockRequisition $requisition, int $userId): PurchaseRequest
    {
        return DB::transaction(function () use ($requisition, $userId) {
            $locked = StockRequisition::with('items.stockItem')->lockForUpdate()->findOrFail($requisition->id);
            $openPr = $this->openShortagePr($locked);
            if ($openPr) {
                throw new InvalidArgumentException(__('ใบเบิกนี้มีใบขอซื้อที่ยังดำเนินการอยู่แล้ว: :no', ['no' => $openPr->reference_no ?: $openPr->document_no]));
            }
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
                throw new InvalidArgumentException(__('สินค้าในคลังเพียงพอครบทุกรายการ ไม่มีส่วนขาดสำหรับเปิดใบขอซื้อ'));
            }

            $pr = PurchaseRequest::create([
                'document_no' => PurchaseRequest::generateDocumentNo((int) $locked->parent_id),
                'reference_no' => PurchaseRequest::generateReferenceNo((int) $locked->parent_id),
                'department' => 'คลังสินค้า (อ้างอิงใบเบิก ' . $locked->requisition_no . ')',
                'requester_id' => $userId,
                'stock_requisition_id' => $locked->id,
                'requester_name' => optional(User::find($userId))->name ?? 'เจ้าหน้าที่คลัง',
                'purchase_reason' => 'ของในคลังไม่พอจ่ายตามใบเบิก ' . $locked->requisition_no,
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

            app(ProcurementNotifier::class)->requestDrafted($pr);

            return $pr->fresh('items');
        }, 3);
    }

    /**
     * Flow 01: การเงินตรวจยอดและเลือกงวดเงินเดือน ขั้นนี้ไม่ปิดใบเบิก
     * สถานะเป็นหักเงินเดือนเมื่อทำครบทั้งการเงินตรวจแล้วและผู้เบิกยืนยันรับแล้ว ไม่ว่าทำขั้นใดก่อน
     */
    public function confirmPayrollDeductionAndNotify(
        StockRequisition $requisition,
        int $userId,
        string $payrollPeriod
    ): StockRequisition {
        $trimmedPeriod = trim($payrollPeriod);
        if ($trimmedPeriod === '') {
            throw new InvalidArgumentException(__('กรุณาระบุรอบเงินเดือนที่หักค่าใช้จ่าย'));
        }
        $month = StockRequisitionPayrollDeductionService::parsePayrollMonth($trimmedPeriod);
        if ($month === null) {
            throw new InvalidArgumentException(__('รอบเงินเดือนต้องเป็นปีและเดือน เช่น 2026-12'));
        }
        $trimmedPeriod = $month->format('Y-m');

        return DB::transaction(function () use ($requisition, $userId, $trimmedPeriod) {
            $locked = StockRequisition::with('items.stockItem')->lockForUpdate()->findOrFail($requisition->id);

            if (!in_array($locked->status, ['disbursed', 'partially_disbursed', 'completed'], true)) {
                throw new InvalidArgumentException(__('ตรวจสอบยอดหักเงินเดือนได้เฉพาะใบเบิกที่จ่ายสินค้าแล้ว'));
            }

            if (in_array($locked->discrepancy_status, ['open', 'reported'], true)) {
                throw new InvalidArgumentException(__('ใบเบิกนี้มีรายการแจ้งปัญหาค้างอยู่ กรุณารอคลังแก้ไขก่อนตรวจสอบยอดหักเงินเดือน'));
            }

            if ($locked->isCash()) {
                throw new InvalidArgumentException(__('ใบเบิกนี้ชำระเงินสด ไม่ต้องหักเงินเดือน'));
            }

            $billingType = $this->resolveBillingType($locked);
            if ($billingType === 'no_charge') {
                throw new InvalidArgumentException(__('ใบเบิกประเภทไม่คิดค่าใช้จ่ายไม่สามารถยืนยันหักเงินเดือนได้'));
            }

            if ($locked->payroll_deduction_status === 'deducted') {
                throw new InvalidArgumentException(__('ใบเบิกนี้หักเงินเดือนแล้ว'));
            }
            if (!in_array($locked->payroll_deduction_status, ['pending_deduction', 'partially_deducted'], true)) {
                throw new InvalidArgumentException(__('ใบเบิกนี้จ่ายก่อนเริ่มใช้ขั้นตอนตรวจสอบของการเงิน ระบบคิดยอดหักตามวันที่จ่ายของแล้ว'));
            }

            if (!$locked->canFinanceVerifyPayroll()) {
                throw new InvalidArgumentException(__('การเงินตรวจยอดของใบเบิกนี้แล้ว'));
            }

            [$totalRevenue, $totalCost, $chargeableCost] = $this->chargeTotalsDetailed($locked);

            $locked->payroll_period = $trimmedPeriod;
            $locked->payroll_notified_at = now();
            $locked->payroll_verified_by = $userId;

            // รอบที่ผู้เบิกยืนยันรับไว้ก่อนแล้ว ทำครบทั้งสองฝ่ายตอนนี้จึงเริ่มหัก
            $waitingRounds = $locked->receipts()->where('amount', '>', 0)->whereNull('charge_date')->get();
            $waitingRounds->each(fn (StockRequisitionReceipt $receipt) => $this->chargeReceiptRound($locked, $receipt));
            $hasRounds = $locked->receipts()->exists();
            if ($hasRounds) {
                $this->syncPayrollDeductionStatus($locked);
            } elseif ($locked->status === 'completed') {
                // ใบเดิมที่รับครบก่อนมีรอบการรับ คิดยอดจากงวดที่เลือก
                $this->markDeducted($locked);
            }
            if (Schema::hasColumn('stock_requisitions', 'total_cost_amount')) {
                $locked->total_cost_amount = round($totalCost, 2);
            }
            if (Schema::hasColumn('stock_requisitions', 'total_profit_amount')) {
                $locked->total_profit_amount = round($totalRevenue - $chargeableCost, 2);
            }
            $locked->save();

            if ($waitingRounds->isEmpty() && $locked->payroll_deduction_status === 'deducted') {
                $this->notifyDeducted($locked, $totalRevenue);
            } elseif ($locked->status !== 'completed' && $locked->awaitsReceiptConfirmation()) {
                $this->notifyUser(
                    $locked->requester_id,
                    'การเงินตรวจสอบยอดเบิกอุปกรณ์แล้ว',
                    sprintf(
                        'ใบเบิก %s ยอด %.2f บาท จะหักในรอบเงินเดือน %s หลังจากคุณยืนยันรับของครบแล้ว',
                        $locked->requisition_no,
                        $totalRevenue,
                        $locked->payroll_period
                    ),
                    ['stock_requisition_id' => $locked->id, 'payroll_period' => $locked->payroll_period]
                );
            }

            return $locked;
        }, 3);
    }

    /**
     * ข้อ 1 & 2: สร้างรอบการรับ (stock_requisition_receipts) จากจำนวนที่รับเพิ่มในรอบนี้
     * ของหนึ่งชิ้นถูกหักได้ครั้งเดียวเสมอ แม้กดซ้ำหรือแจ้งปัญหาหลายรอบ
     */
    protected function recordReceiptRound(StockRequisition $locked, int $actorId, ?string $attachment = null): ?StockRequisitionReceipt
    {
        if (!Schema::hasTable('stock_requisition_receipts') || !Schema::hasTable('stock_requisition_receipt_items')) {
            return null;
        }

        $prevByItem = StockRequisitionReceiptItem::whereHas('receipt', fn ($q) => $q->where('stock_requisition_id', $locked->id))
            ->selectRaw('stock_requisition_item_id, SUM(quantity) as qty')
            ->groupBy('stock_requisition_item_id')
            ->pluck('qty', 'stock_requisition_item_id');

        $lines = [];
        $roundAmount = 0.0;

        foreach ($locked->items as $item) {
            $cumGood = max(0, $locked->issuedQtyFor($item) - (int) $item->shortage_qty);
            $prev = (int) ($prevByItem[$item->id] ?? 0);
            $delta = max(0, $cumGood - $prev);
            if ($delta <= 0) {
                continue;
            }
            $isChargeable = $locked->isLineChargeable($item);
            $lineAmount = $isChargeable ? round($delta * (float) $item->unit_price, 2) : 0.0;
            $lines[] = [
                'stock_requisition_item_id' => $item->id,
                'quantity' => $delta,
                'unit_price' => (float) $item->unit_price,
                'is_chargeable' => $isChargeable,
                'amount' => $lineAmount,
            ];
            $roundAmount += $lineAmount;
        }

        if ($lines === []) {
            return null;
        }

        $roundAmount = round($roundAmount, 2);
        $now = now();
        $roundNo = ((int) StockRequisitionReceipt::where('stock_requisition_id', $locked->id)->max('round_no')) + 1;
        $receipt = StockRequisitionReceipt::create([
            'parent_id' => $locked->parent_id,
            'stock_requisition_id' => $locked->id,
            'round_no' => $roundNo,
            'guard_user_id' => $locked->requester_id,
            'received_by' => $actorId,
            'received_at' => $now,
            'charge_date' => null,
            'amount' => $roundAmount,
            'deduction_mode' => $locked->payroll_deduction_mode ?: StockRequisitionPayrollDeductionService::MODE_FULL,
            'installments' => max(1, (int) ($locked->payroll_deduction_installments ?? 1)),
            'received_attachment' => $attachment,
        ]);

        foreach ($lines as $line) {
            StockRequisitionReceiptItem::create([
                'receipt_id' => $receipt->id,
                'stock_requisition_item_id' => $line['stock_requisition_item_id'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'is_chargeable' => $line['is_chargeable'],
                'amount' => $line['amount'],
            ]);
        }

        if ($roundAmount > 0 && $locked->isPayrollVerifiedByFinance()) {
            $this->chargeReceiptRound($locked, $receipt);
        }

        return $receipt;
    }

    /**
     * WPF-07: เริ่มหักเงินเดือนของรอบรับ เรียกเมื่อครบทั้งการเงินตรวจยอดและผู้เบิกยืนยันรับแล้วเท่านั้น
     * รอบที่ charge_date ว่างและมียอด = รอการเงินตรวจ ระบบเงินเดือนยังไม่นำไปหัก
     */
    protected function chargeReceiptRound(StockRequisition $locked, StockRequisitionReceipt $receipt): void
    {
        $chargeDate = app(StockRequisitionPayrollDeductionService::class)->resolveChargeDate(
            (int) $locked->requester_id,
            (int) $locked->parent_id,
            $receipt->received_at ?? now(),
            $locked->payroll_period
        );
        $receipt->charge_date = $chargeDate->toDateString();
        $receipt->save();
        $schedule = $this->deductionCap->scheduleForReceipt($locked, $receipt, $chargeDate);

        $this->notifyUser(
            $locked->requester_id,
            'แจ้งผลการหักเงินเดือนค่าเบิกอุปกรณ์',
            sprintf(
                'หักเงินเดือน %s บาท จากของที่รับ %d ชิ้น แบ่ง %d งวด เริ่มวันที่ %s (ใบเบิก %s รอบที่ %d)',
                number_format((float) $receipt->amount, 2),
                (int) $receipt->items()->sum('quantity'),
                max(1, $schedule->count()),
                ($schedule->first()?->scheduled_date ?? $chargeDate)->format('d/m/Y'),
                $locked->requisition_no,
                (int) $receipt->round_no
            ),
            ['stock_requisition_id' => $locked->id]
        );
    }

    /**
     * ข้อ 1 & 2: คำนวณ payroll_deduction_status จากรอบการรับและสถานะใบเบิก (ฟังก์ชันเดียว)
     */
    protected function syncPayrollDeductionStatus(StockRequisition $locked): void
    {
        if (!Schema::hasColumn('stock_requisitions', 'payroll_deduction_status')) {
            return;
        }

        if ($locked->isCash()) {
            $locked->payroll_deduction_status = 'not_charged';
            return;
        }

        $hasChargeable = $locked->items->contains(fn ($i) => $locked->isLineChargeable($i));
        if (!$hasChargeable) {
            $locked->payroll_deduction_status = 'none';
            return;
        }

        $rounds = fn () => StockRequisitionReceipt::where('stock_requisition_id', $locked->id)->where('amount', '>', 0);
        $hasTable = Schema::hasTable('stock_requisition_receipts');
        $chargedSum = $hasTable ? (float) $rounds()->whereNotNull('charge_date')->sum('amount') : 0.0;
        $waitingFinance = $hasTable && $rounds()->whereNull('charge_date')->exists();

        if ($locked->status === 'completed' && !$waitingFinance) {
            // ห้ามใช้ 'none' เมื่อเป็นใบคิดเงินแต่รับ 0 ชิ้น เพราะระบบจะคิดแบบใบเก่า
            $locked->payroll_deduction_status = $chargedSum > 0 ? 'deducted' : 'not_charged';
        } elseif ($chargedSum > 0) {
            $locked->payroll_deduction_status = 'partially_deducted';
        } else {
            $locked->payroll_deduction_status = 'pending_deduction';
        }
    }

    /**
     * ยอดเรียกเก็บคิดจากรายการที่คิดเงินที่ได้รับจริง ต้นทุนรวมคิดทุกบรรทัด ส่วนต้นทุนเฉพาะบรรทัดคิดเงินใช้หากำไร
     *
     * @return array{0: float, 1: float, 2: float}
     */
    protected function chargeTotalsDetailed(StockRequisition $requisition): array
    {
        $revenue = $requisition->chargeableAmount();
        $totalCost = $this->issuedCost($requisition);

        $moved = StockMovement::where('stock_requisition_id', $requisition->id)
            ->where('type', 'issue')
            ->selectRaw('stock_item_id, SUM(quantity) as qty')
            ->groupBy('stock_item_id')
            ->pluck('qty', 'stock_item_id');

        $chargeableCost = 0.0;
        foreach ($requisition->items->groupBy('stock_item_id') as $stockItemId => $lines) {
            $issuedAll = $lines->sum(fn ($line) => $requisition->issuedQtyFor($line));
            $extra = max(0, (int) ($moved[$stockItemId] ?? 0) - $issuedAll);
            $firstChargeableAssigned = false;
            foreach ($lines->values() as $line) {
                if (!$requisition->isLineChargeable($line)) {
                    continue;
                }
                $unitCost = (float) ($line->unit_cost_snapshot ?: ($line->stockItem->unit_price ?? 0));
                $extraForLine = !$firstChargeableAssigned ? $extra : 0;
                $firstChargeableAssigned = true;
                $chargeableCost += ($requisition->issuedQtyFor($line) + $extraForLine) * $unitCost;
            }
        }

        return [$revenue, $totalCost, round($chargeableCost, 2)];
    }

    /**
     * WPF-07: ยอดที่การเงินต้องตรวจก่อนยืนยันหักเงินเดือน
     *
     * @return array{amount: float, deducted: float, cost: float, profit: float}
     */
    public function payrollReview(StockRequisition $requisition): array
    {
        [$amount, , $cost] = $this->chargeTotalsDetailed($requisition);

        return [
            'amount' => $amount,
            'deducted' => (float) $requisition->receipts->whereNotNull('charge_date')->sum('amount'),
            'cost' => $cost,
            'profit' => round($amount - $cost, 2),
        ];
    }

    protected function issuedCost(StockRequisition $requisition): float
    {
        $moved = StockMovement::where('stock_requisition_id', $requisition->id)
            ->where('type', 'issue')
            ->selectRaw('stock_item_id, SUM(quantity) as qty')
            ->groupBy('stock_item_id')
            ->pluck('qty', 'stock_item_id');

        $cost = 0.0;
        foreach ($requisition->items->groupBy('stock_item_id') as $stockItemId => $lines) {
            $issued = $lines->sum(fn ($line) => $requisition->issuedQtyFor($line));
            $extra = max(0, (int) ($moved[$stockItemId] ?? 0) - $issued);
            foreach ($lines->values() as $index => $line) {
                $unitCost = (float) ($line->unit_cost_snapshot ?: ($line->stockItem->unit_price ?? 0));
                $cost += ($requisition->issuedQtyFor($line) + ($index === 0 ? $extra : 0)) * $unitCost;
            }
        }

        return round($cost, 2);
    }

    /**
     * ถ้าผู้เบิกยืนยันรับหลังเดือนของงวดที่การเงินเลือก ให้เลื่อนไปงวดของเดือนปัจจุบัน เพื่อไม่ให้ยอดตกในงวดที่ผ่านไปแล้ว
     */
    protected function markDeducted(StockRequisition $requisition): void
    {
        $month = StockRequisitionPayrollDeductionService::parsePayrollMonth((string) $requisition->payroll_period);
        $receivedMonth = ($requisition->received_at ?? now())->copy()->startOfMonth();
        if ($month !== null && $month->lt($receivedMonth)) {
            $requisition->payroll_period = $receivedMonth->format('Y-m');
        }
        $requisition->payroll_deduction_status = 'deducted';
    }

    protected function notifyDeducted(StockRequisition $requisition, float $amount): void
    {
        $this->notifyUser(
            $requisition->requester_id,
            'แจ้งผลการหักเงินเดือนค่าเบิกอุปกรณ์',
            sprintf(
                'ใบเบิก %s บันทึกหักเงินเดือนแล้ว ยอด %.2f บาท เริ่มรอบเงินเดือน %s',
                $requisition->requisition_no,
                $amount,
                $requisition->payroll_period
            ),
            [
                'stock_requisition_id' => $requisition->id,
                'deducted_amount' => round($amount, 2),
                'payroll_period' => $requisition->payroll_period,
            ]
        );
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

    /** แจ้งเจ้าหน้าที่คลังว่ามีใบเบิกรอตรวจ และส่งรายการที่ของไม่พอให้จัดซื้อ */
    public function notifySubmitted(StockRequisition $requisition): void
    {
        $this->notifyTier(
            $requisition,
            StockRequisitionAccess::TIER_STAFF,
            'ใบเบิกรอเจ้าหน้าที่คลังตรวจ: ' . $requisition->requisition_no,
            'มีใบเบิก ' . $requisition->requisition_no . ' รอเจ้าหน้าที่คลังตรวจ'
        );
        $this->notifyHrOnRequisition($requisition, 'submitted');

        $short = $requisition->items()->with('stockItem')->get()->groupBy('stock_item_id')
            ->map(function ($lines) {
                $missing = (int) $lines->sum('quantity') - (int) ($lines->first()->stockItem?->quantity ?? 0);

                return $missing > 0 ? ($lines->first()->stockItem?->name ?? '-') . ' ขาด ' . $missing : null;
            })
            ->filter();
        if ($short->isNotEmpty()) {
            $this->notifyPermissions(
                $requisition,
                ['create purchase request'],
                'สินค้าไม่พอจ่าย รอจัดซื้อ: ' . $requisition->requisition_no,
                'ใบเบิก ' . $requisition->requisition_no . ' มีของไม่พอ: ' . $short->implode(', ')
            );
        }
    }

    /**
     * Feedback #28: แจ้ง HR ทุกครั้งที่ส่งใบเบิก และเมื่อผู้เบิกแจ้งปัญหาตอนรับของ
     *
     * @param  string  $event  submitted | discrepancy
     */
    public function notifyHrOnRequisition(StockRequisition $requisition, string $event): void
    {
        if ($requisition->isSiteScope() && !WarehousePolicySettings::notifyHrOnSiteRequisition((int) $requisition->parent_id)) {
            return;
        }

        $requisition->load('items');
        $no = $requisition->requisition_no;
        $isDiscrepancy = $event === 'discrepancy';
        $title = match (true) {
            $isDiscrepancy => 'พนักงานแจ้งปัญหารับของตามใบเบิก: ' . $no,
            $requisition->rejected_at !== null => 'ส่งใบเบิกพนักงานแก้ไขใหม่: ' . $no,
            $requisition->isSiteScope() => 'ใบเบิกอุปกรณ์หน้างานใหม่: ' . $no,
            default => 'ใบเบิกพนักงานใหม่: ' . $no,
        };
        $message = sprintf(
            '%s (%s) เบิก %d รายการ ยอด %s บาท (%s)',
            $requisition->requester_name ?: '-',
            $requisition->requester_affiliation ?: '-',
            $requisition->items->count(),
            number_format($requisition->total_amount, 2),
            $requisition->paymentMethodLabel()
        ) . ($isDiscrepancy ? ' หมายเหตุ: ' . $requisition->discrepancy_notes : '');
        $url = route('stock-requisition.show', encrypt($requisition->id));

        foreach ($this->officeUsers((int) $requisition->parent_id, fn (User $user) => $this->access->isHrStaff($user)) as $user) {
            // เจ้าหน้าที่คลังได้แจ้งเตือนรอตรวจของใบเดียวกันไปแล้ว
            if ((int) $user->id === (int) \Illuminate\Support\Facades\Auth::id()
                || (!$isDiscrepancy && $this->access->approvalTier($user) === StockRequisitionAccess::TIER_STAFF)) {
                continue;
            }
            app(WarehouseNotifier::class)->send((int) $user->id, $title, $message, $url, 'stock_requisition', (int) $requisition->id, $isDiscrepancy ? 'warn' : 'info');
        }
    }

    /** @return \Illuminate\Support\Collection<int, User> */
    private function officeUsers(int $parentId, callable $only): \Illuminate\Support\Collection
    {
        return User::with(['roles.permissions', 'permissions'])
            ->where(fn ($q) => $q->where('parent_id', $parentId)->orWhere('id', $parentId))
            ->whereNotIn('type', ['client', 'security guard', 'security_guard'])
            ->get()
            ->filter($only);
    }

    public function recordHrReview(StockRequisition $requisition, int $userId, string $status, ?string $note = null): StockRequisition
    {
        if (!array_key_exists($status, StockRequisition::$hrReviewStatuses)) {
            throw new InvalidArgumentException(__('ผลตรวจของ HR ไม่ถูกต้อง'));
        }
        $note = trim((string) $note);
        if ($status === 'flagged' && $note === '') {
            throw new InvalidArgumentException(__('กรุณาระบุปัญหาที่พบ'));
        }
        $requisition->update([
            'hr_reviewed_by' => $userId,
            'hr_reviewed_at' => now(),
            'hr_review_status' => $status,
            'hr_review_note' => $note !== '' ? $note : null,
        ]);

        return $requisition;
    }

    /** ใบเงินสดไม่เข้าขั้นตรวจหักเงินเดือน ถ้าหัวหน้าคลังปรับทั้งใบเป็นไม่คิดเงินก็ไม่ต้องรับเงิน */
    private function applyPaymentTerms(StockRequisition $locked): void
    {
        if ($locked->isCash() && $locked->billing_type !== 'no_charge') {
            $locked->is_payroll_deductible = false;
            $locked->payroll_deduction_status = 'not_charged';
        }
    }

    private function openCashPayment(StockRequisition $locked): void
    {
        $this->applyPaymentTerms($locked);
        if ($locked->isCash() && $locked->billing_type !== 'no_charge' && $locked->cash_payment_status !== 'paid') {
            $locked->cash_payment_status = 'unpaid';
        }
    }

    /**
     * Feedback #27: บันทึกรับเงินสดของใบที่เลือกชำระเงินสด
     *
     * @param  array{amount: float|string, paid_at: string, receipt_no?: ?string, attachment?: ?string}  $payment
     */
    public function confirmCashPayment(StockRequisition $requisition, int $userId, array $payment): StockRequisition
    {
        return DB::transaction(function () use ($requisition, $userId, $payment) {
            $locked = StockRequisition::with('items')->lockForUpdate()->findOrFail($requisition->id);
            if (!$locked->isCash()) {
                throw new InvalidArgumentException(__('ใบเบิกนี้ไม่ได้เลือกชำระเงินสด'));
            }
            if ($locked->cash_payment_status === 'paid') {
                throw new InvalidArgumentException(__('ใบเบิกนี้บันทึกรับเงินสดแล้ว'));
            }
            if (!$locked->awaitsCashPayment()) {
                throw new InvalidArgumentException(__('บันทึกรับเงินสดได้หลังใบเบิกอนุมัติแล้ว'));
            }
            if ($locked->hasOpenDiscrepancy()) {
                throw new InvalidArgumentException(__('ใบเบิกนี้มีรายการแจ้งปัญหาค้างอยู่ กรุณารอคลังแก้ไขก่อนรับเงิน'));
            }
            $this->fillCashPayment($locked, $userId, $payment, $locked->cashDueAmount());

            return $locked;
        }, 3);
    }

    /**
     * Feedback #27 (Q11.2): ปิดงวดที่ยังไม่หักด้วยเงินสดที่ชำระแยกต่างหาก งวดที่หักในสลิปแล้วคงเดิม
     *
     * @param  array{amount: float|string, paid_at: string, receipt_no?: ?string, attachment?: ?string}  $payment
     */
    public function settleRemainingBalanceByCash(StockRequisition $requisition, int $userId, array $payment): StockRequisition
    {
        return DB::transaction(function () use ($requisition, $userId, $payment) {
            $locked = StockRequisition::with('items')->lockForUpdate()->findOrFail($requisition->id);
            $rows = $locked->deductionSchedules()->where('status', StockRequisitionDeductionSchedule::SCHEDULED)->lockForUpdate()->get();
            if ($rows->isEmpty()) {
                throw new InvalidArgumentException(__('ใบเบิกนี้ไม่มียอดค้างหัก'));
            }
            $this->fillCashPayment($locked, $userId, $payment, round((float) $rows->sum('planned_amount'), 2));
            StockRequisitionDeductionSchedule::whereKey($rows->modelKeys())
                ->update(['status' => StockRequisitionDeductionSchedule::SETTLED_CASH]);

            return $locked;
        }, 3);
    }

    /** ยอดที่รับต้องเท่ากับยอดที่ค้าง เพื่อไม่ให้ใบขึ้นว่าชำระแล้วทั้งที่ยังขาดหรือเกิน */
    private function fillCashPayment(StockRequisition $locked, int $userId, array $payment, float $due): void
    {
        $amount = round((float) $payment['amount'], 2);
        if ($due <= 0 || abs($amount - $due) >= 0.01) {
            throw new InvalidArgumentException(__('จำนวนเงินที่รับต้องเท่ากับยอดที่ต้องชำระ :amount บาท', ['amount' => number_format($due, 2)]));
        }
        $locked->cash_payment_status = 'paid';
        // ใบที่ปิดยอดค้างหลายครั้งเก็บยอดสะสม
        $locked->cash_paid_amount = round((float) $locked->cash_paid_amount + $amount, 2);
        $locked->cash_paid_at = $payment['paid_at'];
        $locked->cash_received_by = $userId;
        $locked->cash_receipt_no = $payment['receipt_no'] ?? null;
        $locked->cash_receipt_attachment = $payment['attachment'] ?? $locked->cash_receipt_attachment;
        $locked->save();
    }

    /**
     * Feedback #27 (Q11.2): พนักงานลาออกแล้วยังมียอดค้างหัก แจ้ง HR และการเงินให้ตกลงเป็นหนังสือและรับเงินสดแยก
     * ห้ามรวบหักในเงินเดือนงวดสุดท้าย (พ.ร.บ. คุ้มครองแรงงาน มาตรา 76–77) งวดเดิมและเพดานจึงไม่เปลี่ยน
     */
    public function flagOutstandingBalanceOnResignation(int $userId, int $parentId): float
    {
        $rows = StockRequisitionDeductionSchedule::where('parent_id', $parentId)
            ->where('guard_user_id', $userId)
            ->where('status', StockRequisitionDeductionSchedule::SCHEDULED)
            ->with('requisition')
            ->get()
            ->filter(fn ($row) => $row->requisition !== null);
        $total = round((float) $rows->sum('planned_amount'), 2);
        if ($total <= 0) {
            return 0.0;
        }

        $requisitions = $rows->pluck('requisition')->unique('id')->values();
        StockRequisition::whereKey($requisitions->pluck('id')->all())->update(['resignation_balance_flagged_at' => now()]);

        $title = 'พนักงานลาออกมียอดค้างค่าเบิกอุปกรณ์';
        $message = sprintf(
            '%s มียอดค้างหัก %s บาท ใบเบิก %s กรุณาตรวจข้อตกลงเป็นหนังสือและรับชำระเงินสดแยก ระบบจะไม่รวบหักในเงินเดือนงวดสุดท้าย',
            User::whereKey($userId)->value('name') ?? '-',
            number_format($total, 2),
            $requisitions->pluck('requisition_no')->implode(', ')
        );
        $first = $requisitions->first();
        $recipients = $this->officeUsers($parentId, fn (User $user) => $this->access->isHrStaff($user) || $this->access->canVerifyPayroll($user));
        foreach ($recipients as $user) {
            app(WarehouseNotifier::class)->send((int) $user->id, $title, $message, route('stock-requisition.show', encrypt($first->id)), 'stock_requisition', (int) $first->id, 'warn');
        }

        return $total;
    }

    protected function notifyReadyToDisburse(StockRequisition $requisition): void
    {
        $this->notifyPermissions(
            $requisition,
            ['disburse stock requisition', 'manage stock'],
            'ใบเบิกอนุมัติแล้ว รอจ่ายของ: ' . $requisition->requisition_no,
            'ใบเบิก ' . $requisition->requisition_no . ' อนุมัติแล้ว กรุณาเตรียมและจ่ายของ',
            fn (User $user) => $this->access->canDisburse($user)
        );
    }

    /** แจ้งเฉพาะผู้ที่ตัดสินใบเบิกในขั้นนั้นได้ */
    private function notifyTier(StockRequisition $requisition, string $tier, string $title, string $message): void
    {
        $permissions = match ($tier) {
            StockRequisitionAccess::TIER_EXECUTIVE => ['executive approve stock requisition'],
            StockRequisitionAccess::TIER_HEAD => ['approve stock requisition'],
            default => ['disburse stock requisition', 'manage stock'],
        };
        $this->notifyPermissions($requisition, $permissions, $title, $message, fn (User $user) => $this->access->approvalTier($user) === $tier, $tier === StockRequisitionAccess::TIER_EXECUTIVE ? 'critical' : 'info');
    }

    /** @param list<string> $permissions */
    protected function notifyPermissions(StockRequisition $requisition, array $permissions, string $title, string $message, ?callable $only = null, string $severity = 'info'): void
    {
        app(WarehouseNotifier::class)->sendToPermissions(
            (int) $requisition->parent_id,
            $permissions,
            $title,
            $message,
            route('stock-requisition.show', encrypt($requisition->id)),
            'stock_requisition',
            (int) $requisition->id,
            $only,
            [],
            $severity
        );
    }

    protected function notifyUser(?int $userId, string $title, string $message, array $extra = []): void
    {
        $requisitionId = isset($extra['stock_requisition_id']) ? (int) $extra['stock_requisition_id'] : null;
        app(WarehouseNotifier::class)->send(
            $userId,
            $title,
            $message,
            $requisitionId ? route('stock-requisition.show', encrypt($requisitionId)) : null,
            'stock_requisition',
            $requisitionId
        );
    }

    /**
     * Flow 01 (A/B): ของไม่พอต้องไปจัดซื้อก่อน แล้วค่อยกลับมาอนุมัติ ยกเว้นใบที่ขอให้จ่ายบางส่วนได้
     */
    private function assertEnoughStockToApprove(StockRequisition $requisition): void
    {
        if ($requisition->allow_partial_issue) {
            return;
        }

        $short = $this->stockShortages($requisition);
        if ($short !== []) {
            throw new InvalidArgumentException(__('ของในคลังไม่พอ ยังอนุมัติไม่ได้: :items กรุณาขอซื้อของที่ขาดก่อน แล้วอนุมัติเมื่อของเข้าคลัง', ['items' => implode(', ', $short)]));
        }
    }

    /**
     * ข้อ 11: เมื่อรับสินค้าเข้าคลัง ให้ตรวจใบเบิกที่ค้างรอของ (submitted/pending)
     * ถ้าของครบแล้วและเคยขาดมาก่อน ให้แจ้งหัวหน้าคลังพิจารณาใบเบิกเดิม (ไม่สร้างใบใหม่ ไม่อนุมัติอัตโนมัติ)
     *
     * @param  array<int, int>  $stockItemIds
     * @param  array<int, int>  $previousQuantities  stock_item_id => quantity ก่อนรับรอบนี้
     */
    public function notifyReadyToReview(int $parentId, array $stockItemIds, array $previousQuantities = []): void
    {
        $itemIds = array_values(array_unique(array_filter(array_map('intval', $stockItemIds))));
        if ($itemIds === []) {
            return;
        }

        $requisitions = StockRequisition::with('items.stockItem')
            ->where('parent_id', $parentId)
            ->whereIn('status', ['submitted', 'pending'])
            ->whereHas('items', fn ($q) => $q->whereIn('stock_item_id', $itemIds))
            ->get();

        if ($requisitions->isEmpty()) {
            return;
        }

        $hasPrIds = \App\Models\PurchaseRequest::where('parent_id', $parentId)
            ->whereIn('stock_requisition_id', $requisitions->pluck('id')->all())
            ->pluck('stock_requisition_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $hasCol = Schema::hasColumn('stock_requisitions', 'stock_ready_notified_at');

        foreach ($requisitions as $req) {
            $shortages = $this->stockShortages($req);
            if ($shortages !== []) {
                if ($hasCol && $req->stock_ready_notified_at !== null) {
                    $req->forceFill(['stock_ready_notified_at' => null])->save();
                }
                continue;
            }

            if ($hasCol && $req->stock_ready_notified_at !== null) {
                continue;
            }

            $wasPreviouslyShort = in_array((int) $req->id, $hasPrIds, true);
            if (!$wasPreviouslyShort) {
                foreach ($req->items->groupBy('stock_item_id') as $sid => $rows) {
                    $sidInt = (int) $sid;
                    if (array_key_exists($sidInt, $previousQuantities) && (int) $previousQuantities[$sidInt] < (int) $rows->sum('quantity')) {
                        $wasPreviouslyShort = true;
                        break;
                    }
                }
            }

            if (!$wasPreviouslyShort) {
                continue;
            }

            if ($hasCol) {
                $req->forceFill(['stock_ready_notified_at' => now()])->save();
            }

            $this->notifyTier(
                $req,
                $req->approvalStage(),
                __('ของเข้าครบแล้ว รอพิจารณาใบเบิก') . ': ' . $req->requisition_no,
                __('ของเข้าครบแล้ว กรุณาพิจารณาใบเบิก :no', ['no' => $req->requisition_no])
            );
        }
    }

    /**
     * รายการที่คลังมีไม่พอตามใบเบิก
     *
     * @return array<int, string>
     */
    public function stockShortages(StockRequisition $requisition): array
    {
        $requisition->loadMissing('items.stockItem');

        return $requisition->items
            ->filter(fn ($item) => $item->stockItem !== null)
            ->groupBy('stock_item_id')
            ->filter(fn ($rows) => (int) $rows->sum('quantity') > (int) $rows->first()->stockItem->quantity)
            ->map(fn ($rows) => sprintf('%s (มี %d / ขอเบิก %d)', $rows->first()->stockItem->name, (int) $rows->first()->stockItem->quantity, (int) $rows->sum('quantity')))
            ->values()
            ->all();
    }
}
