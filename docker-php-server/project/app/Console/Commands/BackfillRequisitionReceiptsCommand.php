<?php

namespace App\Console\Commands;

use App\Models\StockRequisition;
use App\Models\StockRequisitionReceipt;
use App\Models\StockRequisitionReceiptItem;
use App\Services\StockRequisitionPayrollDeductionService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillRequisitionReceiptsCommand extends Command
{
    protected $signature = 'warehouse:backfill-requisition-receipts {--dry-run : แสดงรายการโดยไม่เขียนฐานข้อมูล} {--parent_id= : ระบุบริษัทเฉพาะราย}';

    protected $description = 'สร้างรอบการรับย้อนหลังสำหรับใบเบิกที่รับครบแล้วแต่ยังค้างรอการเงิน (pending_deduction + completed)';

    public function handle(StockRequisitionPayrollDeductionService $payrollService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $parentId = $this->option('parent_id');

        $query = StockRequisition::with('items')
            ->where('status', 'completed')
            ->where('payroll_deduction_status', 'pending_deduction')
            ->whereDoesntHave('receipts')
            ->orderBy('id');

        if ($parentId !== null && $parentId !== '') {
            $query->where('parent_id', (int) $parentId);
        }

        $requisitions = $query->get();
        if ($requisitions->isEmpty()) {
            $this->info('ไม่พบใบเบิกค้างที่ต้องสร้างรอบการรับย้อนหลัง');
            return self::SUCCESS;
        }

        $rows = [];
        $created = 0;

        foreach ($requisitions as $req) {
            $receivedAt = $req->received_at ? Carbon::parse($req->received_at) : ($req->disbursed_at ? Carbon::parse($req->disbursed_at) : now());
            $lines = [];
            $amount = 0.0;

            foreach ($req->items as $item) {
                $qty = $req->chargeableQtyFor($item);
                if ($qty <= 0) {
                    continue;
                }
                $chargeable = $req->isLineChargeable($item);
                $lineAmount = $chargeable ? round($qty * (float) $item->unit_price, 2) : 0.0;
                $lines[] = [
                    'item_id' => $item->id,
                    'qty' => $qty,
                    'unit_price' => (float) $item->unit_price,
                    'is_chargeable' => $chargeable,
                    'amount' => $lineAmount,
                ];
                $amount += $lineAmount;
            }
            $amount = round($amount, 2);

            $chargeDate = $amount > 0
                ? $payrollService->resolveChargeDate((int) $req->requester_id, (int) $req->parent_id, $receivedAt, $req->payroll_period)
                : null;

            $rows[] = [
                $req->id,
                $req->requisition_no,
                $req->parent_id,
                number_format($amount, 2),
                $chargeDate ? $chargeDate->toDateString() : '-',
                $amount > 0 ? 'deducted' : 'not_charged',
            ];

            if ($dryRun) {
                continue;
            }

            DB::transaction(function () use ($req, $lines, $amount, $chargeDate, $receivedAt, &$created) {
                $locked = StockRequisition::lockForUpdate()->find($req->id);
                if (!$locked || $locked->receipts()->exists()) {
                    return;
                }

                if ($lines !== []) {
                    $receipt = StockRequisitionReceipt::create([
                        'parent_id' => $locked->parent_id,
                        'stock_requisition_id' => $locked->id,
                        'round_no' => 1,
                        'guard_user_id' => $locked->requester_id,
                        'received_by' => $locked->received_by,
                        'received_at' => $receivedAt,
                        'charge_date' => $chargeDate?->toDateString(),
                        'amount' => $amount,
                        'deduction_mode' => $locked->payroll_deduction_mode ?: StockRequisitionPayrollDeductionService::MODE_FULL,
                        'installments' => max(1, (int) ($locked->payroll_deduction_installments ?? 1)),
                        'received_attachment' => $locked->received_attachment,
                    ]);

                    foreach ($lines as $line) {
                        StockRequisitionReceiptItem::create([
                            'receipt_id' => $receipt->id,
                            'stock_requisition_item_id' => $line['item_id'],
                            'quantity' => $line['qty'],
                            'unit_price' => $line['unit_price'],
                            'is_chargeable' => $line['is_chargeable'],
                            'amount' => $line['amount'],
                        ]);
                    }
                }

                $locked->payroll_deduction_status = $amount > 0 ? 'deducted' : 'not_charged';
                $locked->save();
                $created++;
            }, 3);
        }

        $this->table(['ID', 'เลขใบเบิก', 'บริษัท', 'ยอดหัก', 'วันที่จับคู่งวด', 'สถานะใหม่'], $rows);
        $this->info($dryRun
            ? sprintf('[DRY-RUN] พบทั้งหมด %d ใบ (ยังไม่ได้เขียนฐานข้อมูล)', count($rows))
            : sprintf('สร้างรอบการรับย้อนหลังเรียบร้อย %d ใบ', $created)
        );

        return self::SUCCESS;
    }
}
