<?php

namespace App\Console\Commands;

use App\Models\PayRoll;
use App\Models\StockRequisition;
use App\Models\StockRequisitionReceipt;
use App\Services\Warehouse\StockRequisitionDeductionCapService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Feedback #27: สร้างตารางงวดหักตามเพดานให้ยอดเดิมที่ยังไม่เริ่มหักในสลิปใด
 * ยอดที่หักไปแล้วแม้บางส่วนคงสูตรเดิม เพื่อไม่ให้สลิปเก่าเปลี่ยน
 */
class GenerateCappedDeductionSchedulesCommand extends Command
{
    protected $signature = 'warehouse:generate-capped-schedules {--pending-only : ต้องระบุเสมอ ทำเฉพาะยอดที่ยังไม่เริ่มหัก} {--dry-run : แสดงผลโดยไม่บันทึก}';

    protected $description = 'ปรับยอดค่าเบิกอุปกรณ์เดิมที่ยังไม่หักให้เข้าเพดานรายสัปดาห์และรายเดือน';

    public function handle(StockRequisitionDeductionCapService $cap): int
    {
        if (!$this->option('pending-only')) {
            $this->error('ต้องระบุ --pending-only คำสั่งนี้ไม่แก้ยอดที่เริ่มหักแล้ว');

            return self::FAILURE;
        }

        $done = 0;
        StockRequisitionReceipt::whereNotNull('charge_date')->where('amount', '>', 0)
            ->whereNotIn('id', \App\Models\StockRequisitionDeductionSchedule::whereNotNull('receipt_id')->select('receipt_id'))
            ->orderBy('charge_date')->orderBy('id')
            ->get()
            ->each(function (StockRequisitionReceipt $receipt) use ($cap, &$done) {
                $requisition = StockRequisition::find($receipt->stock_requisition_id);
                if (!$requisition || $requisition->isCash()) {
                    return;
                }
                $chargeDate = Carbon::parse($receipt->charge_date);
                $started = PayRoll::where('parent_id', $receipt->parent_id)
                    ->where('guard_id', $receipt->guard_user_id)
                    ->whereDate('end_date', '>=', $chargeDate->toDateString())
                    ->exists();
                if ($started) {
                    return;
                }
                $done++;
                $this->line("{$requisition->requisition_no} รอบ {$receipt->round_no} ยอด " . number_format((float) $receipt->amount, 2));
                if (!$this->option('dry-run')) {
                    $cap->scheduleForReceipt($requisition, $receipt, $chargeDate);
                }
            });
        $this->info(($this->option('dry-run') ? 'จะสร้างตารางงวดหัก ' : 'สร้างตารางงวดหักแล้ว ') . $done . ' รอบรับ');

        return self::SUCCESS;
    }
}
