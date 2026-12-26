<?php

namespace App\Services\Warehouse;

use App\Models\StockRequisition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class StockRequisitionE2eService
{
    public const DISCREPANCY_SHORTAGE = 'shortage';
    public const DISCREPANCY_WRONG_ITEM = 'wrong_item';

    public static array $discrepancyTypeLabels = [
        self::DISCREPANCY_SHORTAGE => 'ได้รับสินค้าไม่ครบตามใบเบิก',
        self::DISCREPANCY_WRONG_ITEM => 'ได้รับสินค้าผิดรายการ',
    ];

    /**
     * Confirm that the requester received the dispatched items completely.
     *
     * @throws InvalidArgumentException
     */
    public function confirmReceipt(StockRequisition $requisition, int $userId): StockRequisition
    {
        return DB::transaction(function () use ($requisition, $userId) {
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

            $billingType = Schema::hasColumn('stock_requisitions', 'billing_type')
                ? ($locked->billing_type ?: 'chargeable')
                : 'chargeable';

            if (Schema::hasColumn('stock_requisitions', 'total_cost_amount')) {
                $locked->total_cost_amount = round($totalCost, 2);
            }

            if ($billingType !== 'no_charge') {
                if (Schema::hasColumn('stock_requisitions', 'payroll_deduction_status')) {
                    $locked->payroll_deduction_status = 'deducted';
                }
                if (Schema::hasColumn('stock_requisitions', 'payroll_notified_at')) {
                    $locked->payroll_notified_at = $now;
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
        });
    }

    /**
     * Report a discrepancy (shortage or wrong_item) on a dispatched requisition.
     *
     * @throws InvalidArgumentException
     */
    public function reportDiscrepancy(
        StockRequisition $requisition,
        string $discrepancyType,
        string $discrepancyNotes,
        int $userId,
        $discrepancyReceivedItems = null
    ): StockRequisition {
        if (!in_array($discrepancyType, [self::DISCREPANCY_SHORTAGE, self::DISCREPANCY_WRONG_ITEM], true)) {
            throw new InvalidArgumentException(__('ประเภทปัญหาไม่ถูกต้อง (ต้องเป็น shortage หรือ wrong_item)'));
        }

        $notes = trim($discrepancyNotes);
        if ($notes === '') {
            throw new InvalidArgumentException(__('กรุณาระบุรายละเอียดปัญหาที่พบ'));
        }

        return DB::transaction(function () use ($requisition, $discrepancyType, $notes, $userId, $discrepancyReceivedItems) {
            $locked = StockRequisition::lockForUpdate()->findOrFail($requisition->id);

            if (!in_array($locked->status, ['disbursed', 'partially_disbursed'], true)) {
                throw new InvalidArgumentException(__('สามารถแจ้งปัญหาได้เฉพาะใบเบิกที่จ่ายสินค้าแล้วเท่านั้น'));
            }

            if (in_array($locked->discrepancy_status, ['open', 'reported'], true)) {
                throw new InvalidArgumentException(__('ใบเบิกนี้มีการแจ้งปัญหาค้างดำเนินการอยู่แล้ว'));
            }

            $locked->discrepancy_status = 'open';
            $locked->discrepancy_type = $discrepancyType;
            $locked->discrepancy_notes = $notes;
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

            return $locked->fresh(['warehouse', 'items.stockItem', 'disburser', 'receiver']);
        });
    }
}
