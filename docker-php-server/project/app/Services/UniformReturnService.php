<?php

namespace App\Services;

use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\UniformReturn;
use Illuminate\Http\UploadedFile;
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

    /**
     * Flow 03: Fetch employee's past uniform requisitions & original selling prices.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public function getEmployeeRequisitionHistory(int $guardUserId, int $parentId)
    {
        return \App\Models\StockRequisitionItem::query()
            ->with(['stockRequisition', 'stockItem'])
            ->whereHas('stockRequisition', function ($q) use ($guardUserId, $parentId) {
                $q->where('parent_id', $parentId)
                    ->where('requester_id', $guardUserId)
                    ->whereIn('status', ['disbursed', 'partially_disbursed', 'completed']);
            })
            ->orderByDesc('id')
            ->get()
            ->map(function ($item) {
                return [
                    'requisition_id' => $item->stock_requisition_id,
                    'requisition_no' => $item->stockRequisition?->requisition_no,
                    'requisition_date' => $item->stockRequisition?->requisition_date?->format('Y-m-d'),
                    'stock_item_id' => $item->stock_item_id,
                    'item_name' => $item->stockItem?->name,
                    'quantity' => (int) ($item->disbursed_qty ?: $item->quantity),
                    'original_price' => (float) $item->unit_price,
                ];
            });
    }

    /**
     * Flow 03: Submit buyback inspection (usable -> pending approval, or rejected -> closed with no credit).
     *
     * @param array<string, mixed> $data
     */
    public function submitBuybackRequest(array $data, int $parentId, int $proposedBy): UniformReturn
    {
        $quantity = (int) ($data['quantity'] ?? 0);
        if ($quantity <= 0) {
            throw new InvalidArgumentException('จำนวนที่รับคืนต้องมากกว่า 0');
        }

        $conditionStatus = (string) ($data['condition_status'] ?? 'usable');
        if (!in_array($conditionStatus, ['usable', 'rejected'], true)) {
            throw new InvalidArgumentException('สถานะสภาพชุดไม่ถูกต้อง');
        }

        return DB::transaction(function () use ($data, $parentId, $proposedBy, $quantity, $conditionStatus) {
            $sourceItem = StockItem::where('parent_id', $parentId)->findOrFail((int) $data['stock_item_id']);
            $originalPrice = isset($data['original_price']) && $data['original_price'] !== '' && $data['original_price'] !== null
                ? (float) $data['original_price']
                : ($sourceItem->effectiveGuardDeductPrice() > 0 ? $sourceItem->effectiveGuardDeductPrice() : (float) $sourceItem->unit_price);

            $refundRate = isset($data['refund_rate']) && $data['refund_rate'] !== '' && $data['refund_rate'] !== null
                ? (float) $data['refund_rate']
                : (float) config('warehouse.uniform_refund_rate', 0.5);

            $refundAmount = $conditionStatus === 'usable' ? round($originalPrice * $quantity * $refundRate, 2) : 0.0;
            $resalePrice = isset($data['resale_price']) && $data['resale_price'] !== ''
                ? (float) $data['resale_price']
                : round($originalPrice * (float) config('warehouse.second_hand_price_rate', 0.5), 2);

            return UniformReturn::create([
                'parent_id' => $parentId,
                'return_no' => UniformReturn::generateReturnNo($parentId),
                'guard_user_id' => (int) $data['guard_user_id'],
                'source_requisition_id' => !empty($data['source_requisition_id']) ? (int) $data['source_requisition_id'] : null,
                'stock_item_id' => $sourceItem->id,
                'second_hand_stock_item_id' => null,
                'quantity' => $quantity,
                'condition_status' => $conditionStatus,
                'rejection_reason' => $conditionStatus === 'rejected' ? ($data['rejection_reason'] ?? null) : null,
                'disposition_notes' => $data['disposition_notes'] ?? null,
                'months_worked' => (int) ($data['months_worked'] ?? 0),
                'original_price' => $originalPrice,
                'refund_rate' => $refundRate,
                'refund_amount' => $refundAmount,
                'credit_amount' => 0,
                'resale_price' => $resalePrice,
                'repair_cost' => (float) ($data['repair_cost'] ?? 0),
                'accounting_status' => 'pending_accounting',
                'approval_status' => $conditionStatus === 'usable' ? 'pending' : 'rejected',
                'proposed_by' => $proposedBy,
                'returned_at' => $data['returned_at'] ?? now()->toDateString(),
                'created_by' => $proposedBy,
                'notes' => $data['notes'] ?? null,
            ]);
        }, 3);
    }

    /**
     * Flow 03: Approve buyback rate & credit (Maker != Approver), create employee credit,
     * and receive usable items into -2ND stock with unit cost = credit per unit.
     */
    public function approveBuyback(
        UniformReturn $return,
        int $approverId,
        ?float $overrideRate = null,
        ?float $resalePrice = null,
        ?float $repairCost = null,
        ?string $approvalSignature = null
    ): UniformReturn {
        return DB::transaction(function () use ($return, $approverId, $overrideRate, $resalePrice, $repairCost, $approvalSignature) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->approval_status !== 'pending' || $locked->condition_status !== 'usable') {
                throw new InvalidArgumentException('รายการคืนชุดนี้ไม่ได้อยู่ในสถานะรออนุมัติรับซื้อคืน');
            }

            if ($locked->proposed_by !== null && (int) $locked->proposed_by === $approverId) {
                throw new InvalidArgumentException('ผู้เสนออัตราซื้อคืนไม่สามารถอนุมัติรายการของตนเองได้ (Maker ≠ Approver)');
            }

            $rate = $overrideRate !== null ? $overrideRate : (float) $locked->refund_rate;
            $creditAmount = round((float) $locked->original_price * (int) $locked->quantity * $rate, 2);
            $unitCreditCost = $locked->quantity > 0 ? round($creditAmount / (int) $locked->quantity, 2) : 0.0;
            $finalResale = $resalePrice !== null ? $resalePrice : (float) $locked->resale_price;
            $finalRepair = $repairCost !== null ? $repairCost : (float) ($locked->repair_cost ?? 0);

            $sourceItem = StockItem::where('parent_id', $locked->parent_id)->lockForUpdate()->findOrFail($locked->stock_item_id);
            $secondHandItem = $this->findOrCreateSecondHandItem($sourceItem, $finalResale, (int) $locked->parent_id);
            // Set second-hand unit cost = credit per unit (+ repair cost per unit if any)
            $secondHandItem->unit_price = round($unitCreditCost + ($locked->quantity > 0 ? $finalRepair / $locked->quantity : 0), 2);
            $secondHandItem->selling_price = $finalResale;
            $secondHandItem->save();

            $locked->refund_rate = $rate;
            $locked->refund_amount = $creditAmount;
            $locked->credit_amount = $creditAmount;
            $locked->resale_price = $finalResale;
            $locked->repair_cost = $finalRepair;
            $locked->second_hand_stock_item_id = $secondHandItem->id;
            $locked->approval_status = 'approved';
            $locked->approved_by = $approverId;
            $locked->approved_at = now();
            if ($approvalSignature !== null && Schema::hasColumn('uniform_returns', 'approval_signature')) {
                $locked->approval_signature = $approvalSignature;
            }
            $locked->save();

            $movement = $this->stockMovementService->receive(
                $secondHandItem->id,
                (int) $locked->quantity,
                'รับซื้อคืนชุดมือสอง (อนุมัติเครดิต) ' . $locked->return_no,
                (int) $locked->parent_id,
                $approverId,
                null,
                'URN ' . $locked->return_no
            );

            if (Schema::hasColumn('stock_movements', 'reference_type')) {
                $movement->setAttribute('reference_type', 'uniform_return');
                $movement->setAttribute('reference_id', $locked->id);
                $movement->save();
            }

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    /**
     * Flow 03 Wave 6 Stage 2: Employee agrees or declines the buyback valuation.
     */
    public function recordEmployeeAgreement(UniformReturn $return, bool $agreed, ?string $notes = null): UniformReturn
    {
        return DB::transaction(function () use ($return, $agreed, $notes) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->condition_status !== 'usable') {
                throw new InvalidArgumentException('รายการที่ไม่ผ่านเกณฑ์สภาพชุดไม่สามารถบันทึกการตกลงได้');
            }

            $locked->employee_agreed = $agreed;
            $locked->employee_agreed_at = now();
            if ($agreed) {
                $locked->approval_status = 'pending';
            } else {
                $locked->approval_status = 'cancelled';
                if (Schema::hasColumn('uniform_returns', 'warehouse_intake_status')) {
                    $locked->warehouse_intake_status = 'returned_to_employee';
                }
            }
            if ($notes !== null && trim($notes) !== '') {
                $locked->notes = trim(($locked->notes ? $locked->notes . "\n" : '') . trim($notes));
            }
            $locked->save();

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    /**
     * Flow 03 Wave 6 Stage 3: Approver sends buyback back to Warehouse for revision (SoD).
     */
    public function sendBackBuyback(UniformReturn $return, int $approverId, string $reason): UniformReturn
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException('กรุณาระบุเหตุผลการส่งกลับแก้ไข');
        }

        return DB::transaction(function () use ($return, $approverId, $trimmed) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->approval_status !== 'pending') {
                throw new InvalidArgumentException('สามารถส่งกลับแก้ไขได้เฉพาะรายการที่รออนุมัติเท่านั้น');
            }

            if (
                ($locked->proposed_by !== null && (int) $locked->proposed_by === $approverId)
                || ($locked->created_by !== null && (int) $locked->created_by === $approverId)
            ) {
                throw new InvalidArgumentException('ผู้จัดทำรายการไม่สามารถส่งกลับหรืออนุมัติรายการของตนเองได้ (Maker ≠ Approver)');
            }

            $locked->approval_status = 'sent_back';
            $locked->sendback_reason = $trimmed;
            $locked->save();

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    /**
     * Flow 03 Wave 6 Stage 3b: Warehouse updates valuation and resubmits a sent_back buyback.
     */
    public function resubmitBuyback(UniformReturn $return, array $data): UniformReturn
    {
        return DB::transaction(function () use ($return, $data) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->approval_status !== 'sent_back') {
                throw new InvalidArgumentException('สามารถส่งอนุมัติใหม่ได้เฉพาะรายการที่ถูกส่งกลับแก้ไขเท่านั้น');
            }

            if (isset($data['refund_rate']) && $data['refund_rate'] !== '' && $data['refund_rate'] !== null) {
                $locked->refund_rate = (float) $data['refund_rate'];
                $locked->refund_amount = round((float) $locked->original_price * (int) $locked->quantity * (float) $locked->refund_rate, 2);
            }
            if (isset($data['resale_price']) && $data['resale_price'] !== '' && $data['resale_price'] !== null) {
                $locked->resale_price = (float) $data['resale_price'];
            }
            if (array_key_exists('notes', $data) && $data['notes'] !== null) {
                $locked->notes = trim((string) $data['notes']);
            }

            $locked->approval_status = 'pending';
            $locked->sendback_reason = null;
            $locked->save();

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    /**
     * Flow 03 Wave 6 Stage 4: Warehouse verifies & receives approved uniform into -2ND stock (duplicate-guarded).
     */
    public function warehouseIntake(UniformReturn $return, int $userId): UniformReturn
    {
        return DB::transaction(function () use ($return, $userId) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->approval_status !== 'approved') {
                throw new InvalidArgumentException('รายการต้องได้รับการอนุมัติเครดิตซื้อคืนก่อนรับเข้าสต็อกมือสอง');
            }

            if ($locked->warehouse_intake_status === 'received') {
                throw new InvalidArgumentException('รายการนี้รับเข้าสต็อกมือสองเรียบร้อยแล้ว (ป้องกันการรับซ้ำ)');
            }

            $alreadyReceivedMovement = Schema::hasColumn('stock_movements', 'reference_type')
                && StockMovement::where('reference_type', 'uniform_return')
                    ->where('reference_id', $locked->id)
                    ->exists();

            if (!$alreadyReceivedMovement) {
                $sourceItem = StockItem::where('parent_id', $locked->parent_id)->lockForUpdate()->findOrFail($locked->stock_item_id);
                $secondHandItem = $this->findOrCreateSecondHandItem($sourceItem, (float) $locked->resale_price, (int) $locked->parent_id);
                $locked->second_hand_stock_item_id = $secondHandItem->id;

                $movement = $this->stockMovementService->receive(
                    $secondHandItem->id,
                    (int) $locked->quantity,
                    'คลังรับเข้าชุดมือสอง (ตรวจนับตรงตามอนุมัติ) ' . $locked->return_no,
                    (int) $locked->parent_id,
                    $userId,
                    null,
                    'URN ' . $locked->return_no
                );

                if (Schema::hasColumn('stock_movements', 'reference_type')) {
                    $movement->setAttribute('reference_type', 'uniform_return');
                    $movement->setAttribute('reference_id', $locked->id);
                    $movement->save();
                }
            }

            $locked->warehouse_intake_status = 'received';
            $locked->warehouse_verified_by = $userId;
            $locked->warehouse_verified_at = now();
            $locked->save();

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    /**
     * Flow 03 Wave 6 Stage 5: Finance review & payout settlement (duplicate-guarded when paid).
     */
    public function processFinancePayout(
        UniformReturn $return,
        string $action,
        ?string $paymentInfo,
        ?UploadedFile $proof,
        int $userId
    ): UniformReturn {
        if (!in_array($action, ['fix_required', 'payment_pending', 'paid'], true)) {
            throw new InvalidArgumentException('สถานะการจ่ายเงินไม่ถูกต้อง');
        }

        return DB::transaction(function () use ($return, $action, $paymentInfo, $proof, $userId) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);

            if ($locked->approval_status !== 'approved') {
                throw new InvalidArgumentException('รายการต้องได้รับการอนุมัติก่อนดำเนินการจ่ายเงิน');
            }

            if ($locked->finance_review_status === 'paid') {
                throw new InvalidArgumentException('รายการนี้บันทึกการจ่ายเงินเรียบร้อยแล้ว (ป้องกันการจ่ายซ้ำ)');
            }

            $locked->finance_review_status = $action;
            if ($paymentInfo !== null && trim($paymentInfo) !== '') {
                $locked->finance_payment_info = trim($paymentInfo);
            }
            if ($proof instanceof UploadedFile) {
                $locked->finance_payment_proof = $proof->store('warehouse/uniform_payouts', 'public');
            }
            if ($action === 'paid') {
                $locked->finance_paid_at = now();
                $locked->finance_paid_by = $userId;
                $locked->accounting_status = 'settled';
            }

            $locked->save();

            return $locked->fresh(['guardUser', 'stockItem', 'secondHandStockItem']);
        }, 3);
    }

    public function rejectBuyback(UniformReturn $return, int $approverId, string $reason): UniformReturn
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new InvalidArgumentException('กรุณาระบุเหตุผลการไม่อนุมัติรับซื้อคืน');
        }

        return DB::transaction(function () use ($return, $approverId, $trimmed) {
            $locked = UniformReturn::lockForUpdate()->findOrFail($return->id);
            if ($locked->approval_status !== 'pending') {
                throw new InvalidArgumentException('รายการคืนชุดนี้ไม่ได้อยู่ในสถานะรออนุมัติ');
            }

            $locked->approval_status = 'rejected';
            $locked->approved_by = $approverId;
            $locked->approved_at = now();
            $locked->rejection_reason = $trimmed;
            $locked->credit_amount = 0;
            $locked->save();

            return $locked;
        }, 3);
    }

    public function applyCreditToPayroll(UniformReturn $return): UniformReturn
    {
        if ($return->approval_status !== 'approved' || (float) $return->credit_amount <= 0) {
            throw new InvalidArgumentException('รายการนี้ยังไม่มีเครดิตซื้อคืนที่อนุมัติแล้ว');
        }
        $return->credit_applied_to_payroll = true;
        $return->accounting_status = 'settled';
        $return->save();

        return $return;
    }
}
