<?php

namespace App\Console\Commands;

use App\Models\PurchaseOrder;
use App\Services\Warehouse\ProcurementNotifier;
use App\Support\WarehousePolicySettings;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * ข้อ 8: แจ้งเตือนผู้บริหารเมื่อใบสั่งซื้อฉุกเฉินยังไม่ได้รับอนุมัติย้อนหลังเกินกำหนด (วันละ 1 ครั้ง)
 */
class CheckEmergencyPoCommand extends Command
{
    protected $signature = 'warehouse:check-emergency-po {--parent_id= : ตรวจเฉพาะบริษัทนี้}';

    protected $description = 'แจ้งเตือนผู้บริหารสำหรับใบสั่งซื้อฉุกเฉินที่รออนุมัติย้อนหลังเกินกำหนด';

    public function handle(ProcurementNotifier $notifier): int
    {
        $parentOpt = $this->option('parent_id');
        $query = PurchaseOrder::with('creator')
            ->where('status', 'emergency_pending_approval')
            ->where('is_emergency', true)
            ->whereNull('emergency_approved_by');

        if ($parentOpt !== null && $parentOpt !== '') {
            $query->where('parent_id', (int) $parentOpt);
        }

        $orders = $query->get();
        $now = now()->timezone('Asia/Bangkok');
        $hasNotifiedCol = Schema::hasColumn('purchase_orders', 'emergency_overdue_notified_at');
        $sent = 0;

        foreach ($orders as $po) {
            $limitDays = WarehousePolicySettings::emergencyPoApprovalDays((int) $po->parent_id);
            $requestedAt = ($po->emergency_requested_at ?? $po->created_at);
            if (!$requestedAt) {
                continue;
            }
            $requested = Carbon::parse($requestedAt)->timezone('Asia/Bangkok');
            $elapsedDays = (int) $requested->startOfDay()->diffInDays($now->copy()->startOfDay(), false);

            // ครบ 3 วันยังไม่เตือน เกิน 3 วันจึงเตือน
            if ($elapsedDays <= $limitDays) {
                continue;
            }

            // เตือนซ้ำวันละครั้งเท่านั้น
            if ($hasNotifiedCol && $po->emergency_overdue_notified_at) {
                $lastNotified = Carbon::parse($po->emergency_overdue_notified_at)->timezone('Asia/Bangkok');
                if ($lastNotified->isSameDay($now)) {
                    continue;
                }
            }

            $overdueDays = $elapsedDays - $limitDays;
            $notifier->emergencyOrderOverdue($po, $overdueDays);

            if ($hasNotifiedCol) {
                $po->forceFill(['emergency_overdue_notified_at' => $now])->save();
            }
            $sent++;
        }

        $this->info("แจ้งเตือน PO ฉุกเฉินเกินกำหนดแล้ว {$sent} รายการ");

        return self::SUCCESS;
    }
}
