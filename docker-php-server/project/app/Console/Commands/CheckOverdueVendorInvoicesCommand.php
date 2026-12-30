<?php

namespace App\Console\Commands;

use App\Models\GoodsReceipt;
use App\Services\Warehouse\WarehouseNotifier;
use Illuminate\Console\Command;

/**
 * Feedback #6: เตือนจัดซื้อทุกวันเมื่อผู้ขายยังไม่ส่งใบวางบิลฉบับแก้ไขภายในวันนัด
 * หยุดเองเมื่อรับฉบับแก้ไข ผ่านการตรวจ หรือยกเลิกใบรับของ
 */
class CheckOverdueVendorInvoicesCommand extends Command
{
    protected $signature = 'warehouse:check-overdue-vendor-invoices {--parent_id= : ตรวจเฉพาะบริษัทนี้}';

    protected $description = 'แจ้งเตือนจัดซื้อเมื่อผู้ขายส่งใบวางบิลฉบับแก้ไขเกินวันนัด';

    public function handle(WarehouseNotifier $notifier): int
    {
        $receipts = GoodsReceipt::with('purchaseOrder')
            ->where('three_way_match_status', 'on_hold')
            ->where('vendor_return_status', 'sent_to_vendor')
            ->whereDate('vendor_response_due_at', '<', today())
            ->when($this->option('parent_id'), fn ($q, $parentId) => $q->where('parent_id', (int) $parentId))
            ->get();

        foreach ($receipts as $gr) {
            $notifier->sendToPermissions(
                (int) $gr->parent_id,
                ['create purchase order', 'edit purchase order', 'manage purchase order'],
                'ผู้ขายส่งใบวางบิลแก้ไขเกินกำหนด: ' . $gr->reference_no,
                $gr->reference_no . ' ' . ($gr->purchaseOrder?->to ?? '') . ' เกินวันนัดรับเอกสารแล้ว ' . $gr->vendor_response_due_at->diffInDays(today()) . ' วัน กรุณาติดตามผู้ขาย',
                route('goods-receipt.show', encrypt($gr->id)),
                'goods_receipt',
                (int) $gr->id,
                severity: 'warning'
            );
        }

        $this->info("ใบวางบิลเกินวันนัด {$receipts->count()} รายการ");

        return self::SUCCESS;
    }
}
