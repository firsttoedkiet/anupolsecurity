<?php

namespace Tests\Feature\Warehouse;

use App\Models\AssetTransfer;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\UnitAssetRegister;
use App\Models\Warehouse;
use App\Services\AssetTransferWorkflowService;
use App\Services\GoodsReceiptService;
use App\Services\StockCountService;
use App\Services\StockRequisitionE2eService;
use App\Services\UniformReturnService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Tests\TestCase;

class WarehouseWave4E2eFlowTest extends TestCase
{
    use ExplainsVariance;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Storage::fake('public');
    }

    public function test_flow01_reject_loop_partial_disburse_discrepancy_shortage_pr_and_payroll_profit(): void
    {
        DB::beginTransaction();
        try {
            $item = StockItem::create([
                'equipment_code' => 'EQ-F01-' . uniqid(),
                'name' => 'Uniform Shirt F01',
                'quantity' => 5,
                'unit_price' => 200,
                'selling_price' => 350,
                'guard_deduct_price' => 350,
                'parent_id' => 1,
            ]);

            $req = StockRequisition::create([
                'requisition_no' => 'REQ-F01-' . uniqid(),
                'requester_id' => 1,
                'requester_name' => 'Guard A',
                'purpose' => 'operational',
                'requisition_date' => now()->toDateString(),
                'status' => 'submitted',
                'allow_partial_issue' => true,
                'payroll_deduction_mode' => 'single',
                'parent_id' => 1,
                'created_by' => 1,
            ]);

            $reqItem = StockRequisitionItem::create([
                'stock_requisition_id' => $req->id,
                'stock_item_id' => $item->id,
                'quantity' => 10,
                'unit' => 'ชิ้น',
                'unit_price' => 350,
            ]);

            $svc = app(StockRequisitionE2eService::class);

            // 1. Reject loop (X) -> editable again
            $rejected = $svc->reject($req, 2, 'ระบุไซส์ไม่ครบ');
            $this->assertSame('rejected', $rejected->status);
            $this->assertTrue($rejected->canEdit());

            // 2. Re-approve and partial disburse (3 of 10 via post)
            $rejected->status = 'approved';
            $rejected->save();

            $partial = $svc->disburse($rejected, 2, [$reqItem->id => 3], 'post');
            $this->assertSame('partially_disbursed', $partial->status);
            $this->assertSame('post', $partial->delivery_method);
            $this->assertSame(2, (int) StockItem::findOrFail($item->id)->quantity); // 5 - 3
            $this->assertSame(600.0, (float) $partial->total_cost_amount);   // 3 * 200
            $this->assertSame(450.0, (float) $partial->total_profit_amount); // 3 * (350 - 200)

            // 3. Recipient reports discrepancy (received 2 instead of 3)
            $reported = $svc->reportDiscrepancy($partial, 1, 'short', [$reqItem->id => 2], 'ได้รับเพียง 2 ตัว ขาด 1 ตัว');
            $this->assertSame('open', $reported->discrepancy_status);
            $this->assertSame(1, (int) $reported->items->first()->shortage_qty);

            // 4. แก้ปัญหาด้วยการขอซื้อของที่ขาด ระบบสร้าง PR และคืนเป็นยอดค้างจ่าย
            $svc->confirmDiscrepancyCheck($reported, 2, 'short', [$reqItem->id => 2], 'ขาด 1 ตัวจริง');
            $resolved = $svc->resolveDiscrepancy($reported, 2, 'shortage_pr', 'เปิด PR แล้ว');
            $this->assertSame('resolved', $resolved->discrepancy_status);
            $this->assertSame('partially_disbursed', $resolved->status);
            $this->assertSame(2, (int) $resolved->items->first()->disbursed_qty);
            $pr = PurchaseRequest::where('stock_requisition_id', $reported->id)->sole();
            $this->assertSame($reported->id, (int) $pr->stock_requisition_id);
            $this->assertSame(1, (int) $pr->items->first()->quantity);

            // 5. ของเข้าแล้วจ่ายส่วนที่เหลือ 8 ตัว จากนั้นยืนยันรับและหักเงินเดือน
            StockItem::whereKey($item->id)->update(['quantity' => 8]);
            $full = $svc->disburse($resolved, 2, null, 'post');
            $this->assertSame('disbursed', $full->status);
            $received = $svc->confirmReceipt($full, 1);
            $this->assertSame('completed', $received->status);
            // ผู้เบิกยืนยันรับแล้ว หักเงินเดือนเมื่อการเงินตรวจยอดด้วย
            $this->assertSame('pending_deduction', $received->payroll_deduction_status);
            $received = $svc->confirmPayrollDeductionAndNotify($received, 2, now()->format('Y-m'));
            $this->assertSame('deducted', $received->payroll_deduction_status);
            $this->assertSame(2, $received->receipts()->count());
            // เรียกเก็บ 10 ชิ้น แต่จ่ายออกจากคลังจริง 11 ชิ้นรวมของทดแทน
            $this->assertSame(1300.0, (float) $received->total_profit_amount); // 10 * 350 - 11 * 200
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow02_quarantine_does_not_enter_stock_and_full_po_notifies_requisition(): void
    {
        DB::beginTransaction();
        try {
            $item = StockItem::create([
                'equipment_code' => 'EQ-F02-' . uniqid(),
                'name' => 'Boots F02',
                'quantity' => 10,
                'unit_price' => 400,
                'parent_id' => 1,
            ]);

            $req = StockRequisition::create([
                'requisition_no' => 'REQ-F02-' . uniqid(),
                'requester_id' => 1,
                'requester_name' => 'Guard B',
                'purpose' => 'operational',
                'requisition_date' => now()->toDateString(),
                'status' => 'approved',
                'parent_id' => 1,
                'created_by' => 1,
            ]);

            $pr = PurchaseRequest::create([
                'document_no' => 'FM-F02-' . uniqid(),
                'reference_no' => 'PR-F02-' . uniqid(),
                'department' => 'คลังสินค้า',
                'requester_id' => 1,
                'stock_requisition_id' => $req->id,
                'requester_name' => 'Warehouse',
                'request_date' => now()->toDateString(),
                'status' => 'submitted',
                'parent_id' => 1,
                'created_by' => 1,
            ]);

            $po = PurchaseOrder::create([
                'document_no' => 'FM-PO-' . uniqid(),
                'reference_no' => 'PO-F02-' . uniqid(),
                'to' => 'Vendor X',
                'order_date' => now()->toDateString(),
                'status' => 'submitted',
                'purchase_request_id' => $pr->id,
                'parent_id' => 1,
                'created_by' => 1,
            ]);

            $poItem = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'stock_item_id' => $item->id,
                'item_name' => $item->name,
                'quantity' => 7,
                'unit' => 'คู่',
                'unit_price' => 400,
            ]);

            $gr = GoodsReceipt::create([
                'reference_no' => 'GR-F02-' . uniqid(),
                'purchase_order_id' => $po->id,
                'receipt_date' => now()->toDateString(),
                'received_by' => 1,
                'status' => 'draft',
                'discrepancy_reason' => 'พื้นรองเท้าหลุด',
                'parent_id' => 1,
                'created_by' => 1,
            ]);

            GoodsReceiptItem::create([
                'goods_receipt_id' => $gr->id,
                'purchase_order_item_id' => $poItem->id,
                'stock_item_id' => $item->id,
                'item_name' => $item->name,
                'unit' => 'คู่',
                'order_quantity' => 7,
                'received_quantity' => 5,
                'quarantine_qty' => 2,
                'inspection_status' => 'partial',
                'unit_price' => 400,
            ]);

            app(GoodsReceiptService::class)->confirmReceipt($gr, 1);

            // Only received_quantity (5) added to stock, NOT quarantine_qty (2)
            $this->assertSame(15, (int) StockItem::findOrFail($item->id)->quantity);
            $this->assertFalse($po->fresh('items')->isFullyReceived());

            // ของทดแทน 2 คู่มาถึง จึงครบ PO
            app(GoodsReceiptService::class)->confirmFromPurchaseOrder($po->fresh('items'), 1);
            $this->assertSame(17, (int) StockItem::findOrFail($item->id)->quantity);
            $this->assertTrue($po->fresh('items')->isFullyReceived());
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow03_uniform_buyback_inspection_approval_maker_ne_approver_and_credit(): void
    {
        DB::beginTransaction();
        try {
            $item = StockItem::create([
                'equipment_code' => 'EQ-F03-' . uniqid(),
                'name' => 'Uniform Pants F03',
                'quantity' => 10,
                'unit_price' => 300,
                'selling_price' => 500,
                'guard_deduct_price' => 500,
                'parent_id' => 1,
            ]);

            $svc = app(UniformReturnService::class);
            $makeReq = fn (int $qty) => \App\Models\UniformReturn::create([
                'parent_id' => 1, 'return_no' => \App\Models\UniformReturn::generateReturnNo(1),
                'guard_user_id' => 1, 'stock_item_id' => $item->id, 'quantity' => $qty,
                'condition_status' => 'usable', 'months_worked' => 0, 'original_price' => 500,
                'refund_rate' => 0.5, 'refund_amount' => 0, 'credit_amount' => 0, 'resale_price' => 0,
                'accounting_status' => 'pending_accounting', 'approval_status' => 'requested',
                'returned_at' => now()->toDateString(), 'created_by' => 1,
            ]);

            // 1. Condition rejected -> no credit, no -2ND stock
            $rejectedCond = $svc->submitBuybackRequest([
                'guard_user_id' => 1,
                'stock_item_id' => $item->id,
                'quantity' => 1,
                'condition_status' => 'rejected',
                'rejection_reason' => 'ขาดชำรุดไม่สามารถใช้งานต่อได้',
                'disposition_notes' => 'ส่งคืนพนักงาน',
            ], 1, 10, $makeReq(1));
            $this->assertSame('rejected', $rejectedCond->approval_status);
            $this->assertSame(0.0, (float) $rejectedCond->credit_amount);
            $this->assertNull($rejectedCond->second_hand_stock_item_id);

            // 2. Usable -> pending approval
            $pending = $svc->submitBuybackRequest([
                'guard_user_id' => 1,
                'stock_item_id' => $item->id,
                'quantity' => 2,
                'condition_status' => 'usable',
                'original_price' => 500,
                'refund_amount' => 500,
                'resale_price' => 300,
            ], 1, 10, $makeReq(2));
            $this->assertSame('pending', $pending->approval_status);

            // Stage 2: Employee agrees before Stage 3 approval
            $agreed = $svc->recordEmployeeAgreement($pending, true, 'Employee agreed', 1);
            $this->assertTrue((bool) $agreed->employee_agreed);

            // Same proposer cannot approve (Maker != Approver)
            $blocked = false;
            try {
                $svc->approveBuyback($agreed, 10);
            } catch (InvalidArgumentException $e) {
                $blocked = true;
            }
            $this->assertTrue($blocked);

            // Stage 3: Different approver approves -> credit 500, NO -2ND stock intake yet (deferred to Stage 4)
            $approved = $svc->approveBuyback($agreed, 20);
            $this->assertSame('approved', $approved->approval_status);
            $this->assertSame(500.0, (float) $approved->credit_amount);
            $this->assertNull($approved->second_hand_stock_item_id);

            // Stage 4: Warehouse Intake creates -2ND stock (+2 with unit cost = 250)
            $intaken = $svc->warehouseIntake($approved, 30, (int) $approved->quantity, 'usable');
            $this->assertSame('received', $intaken->warehouse_intake_status);
            $secondHand = StockItem::findOrFail($intaken->second_hand_stock_item_id);
            $this->assertSame(2, (int) $secondHand->quantity);
            $this->assertSame(250.0, (float) $secondHand->unit_price);
            $this->assertSame(300.0, (float) $secondHand->selling_price);

            // Stage 5: Finance pays the employee, never through payroll
            $paid = $svc->processFinancePayout($intaken, 'paid', 'โอนเงินแล้ว', \Illuminate\Http\UploadedFile::fake()->create('slip.pdf', 10), 40, false, (float) $intaken->credit_amount);
            $this->assertSame('paid', $paid->finance_review_status);
            $this->assertFalse((bool) $paid->credit_applied_to_payroll);
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow04_asset_transfer_op_workflow_exception_and_warehouse_repair(): void
    {
        DB::beginTransaction();
        try {
            $reg = UnitAssetRegister::create([
                'parent_id' => 1,
                'company_name' => 'Client Co.',
                'unit_name' => 'Site A',
                'check_date' => now()->toDateString(),
            ]);

            $svc = app(AssetTransferWorkflowService::class);

            $req = $svc->createRequest($reg, [
                'destination_type' => 'warehouse',
                'transfer_type' => AssetTransfer::TYPE_WITHDRAW,
                'scheduled_date' => now()->addDay()->toDateString(),
                'reason' => 'ปิดหน่วยงาน Site A',
            ], 1, 10);
            $this->assertSame('requested', $req->status);
            $this->assertStringStartsWith('ATR-', $req->request_no);

            $handed = $svc->handOver($req, [
                'serial_numbers' => 'SN-001, SN-002',
                'condition_notes' => 'วิทยุ 2 เครื่อง หน้าจอร้าว 1 เครื่อง',
            ], 11);
            $this->assertSame('handed_over', $handed->status);

            // Warehouse reports mismatch -> exception
            $exc = $svc->receiveAndVerify($handed, [
                'is_matched' => false,
                'exception_notes' => 'พบวิทยุชำรุด 1 เครื่อง ต้องส่งซ่อม',
            ], 12);
            $this->assertSame('exception', $exc->status);

            // Management resolves -> enters warehouse as 'repair'
            $done = $svc->resolveException($exc, 'รับเข้าคลังสถานะรอซ่อม', 'repair', 13);
            $this->assertSame('completed', $done->status);
            $this->assertSame('repair', $done->warehouse_condition);
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow05_stock_count_3stage_roles_recount_loop_and_stock_adjustment(): void
    {
        DB::beginTransaction();
        try {
            $wh = Warehouse::create([
                'name' => 'WH-F05-' . uniqid(),
                'code' => 'WF5-' . substr(uniqid(), -4),
                'parent_id' => 1,
            ]);

            $item = StockItem::create([
                'equipment_code' => 'EQ-F05-' . uniqid(),
                'name' => 'Flashlight F05',
                'quantity' => 20,
                'unit_price' => 150,
                'warehouse_id' => $wh->id,
                'parent_id' => 1,
            ]);

            $svc = app(StockCountService::class);
            $count = $svc->createCount($wh->id, now()->toDateString(), 100, 1, 100);
            $countItem = $count->items->first();

            // Counter (200) counts 18 (diff -2) with condition 'repair'
            $counted = $svc->recordCount($count, [
                $countItem->id => [
                    'counted_qty' => 18,
                    'item_condition' => 'repair',
                    'adjustment_reason' => 'ชำรุด 2 ชิ้น',
                ],
            ], 200);
            $this->assertSame('counted', $counted->status);
            $this->assertSame('repair', $counted->items->first()->item_condition);

            // Verifier (300) requests recount -> status 'recount', recount_count = 1
            $recount = $svc->requestRecount($counted, 300, 'ขอนับซ้ำชั้น B');
            $this->assertSame('recount', $recount->status);
            $this->assertSame(1, (int) $recount->recount_count);

            // Counter (200) recounts 19 (diff -1)
            $recounted = $svc->recordCount($recount, [
                $countItem->id => ['counted_qty' => 19, 'adjustment_reason' => 'พบเพิ่ม 1 ชิ้น หาย 1 ชิ้น'],
            ], 200);
            $this->assertSame('counted', $recounted->status);

            // Step 2: Verifier (300) confirms -> moves to verified_pending_approval (stock still 20!)
            $step2 = $svc->verifyStep2($this->explain($recounted), 300);
            $this->assertSame('verified_pending_approval', $step2->status);
            $this->assertSame(20, (int) StockItem::findOrFail($item->id)->quantity);

            // Verifier (300) cannot be Final Approver
            $sameBlocked = false;
            try {
                $svc->approveAdjustment($step2, 300);
            } catch (InvalidArgumentException $e) {
                $sameBlocked = true;
            }
            $this->assertTrue($sameBlocked);

            // Step 3: Final Approver (400) approves -> stock adjusted to 19
            $final = $svc->approveAdjustment($step2, 400);
            $this->assertSame('verified', $final->status);
            $this->assertSame(400, (int) $final->approved_by);
            $this->assertSame(19, (int) StockItem::findOrFail($item->id)->quantity);
        } finally {
            DB::rollBack();
        }
    }

    public function test_wave4_routes_are_registered(): void
    {
        $routes = [
            'stock-requisition.reject',
            'stock-requisition.disburse-partial',
            'stock-requisition.report-discrepancy',
            'stock-requisition.check-discrepancy',
            'stock-requisition.resolve-discrepancy',
            'stock-requisition.shortage-pr',
            'purchase-request.revise',
            'purchase-request.cancel',
            'purchase-order.revise',
            'purchase-order.cancel',
            'uniform-return.employee-history',
            'uniform-return.submit-buyback',
            'uniform-return.approve-buyback',
            'uniform-return.reject-buyback',
            'unit-asset-register.transfer-request',
            'asset-transfer.handover',
            'asset-transfer.verify-receive',
            'asset-transfer.resolve-exception',
            'stock-count.verify-step2',
            'stock-count.approve-adjustment',
            'stock-count.recount',
        ];

        foreach ($routes as $name) {
            $this->assertTrue(Route::has($name), "Route {$name} should be registered.");
        }
    }
}
