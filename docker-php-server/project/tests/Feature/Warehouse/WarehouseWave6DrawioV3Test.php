<?php

namespace Tests\Feature\Warehouse;

use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\UniformReturn;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockCountService;
use App\Services\StockRequisitionE2eService;
use App\Services\UniformReturnService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class WarehouseWave6DrawioV3Test extends TestCase
{
    use ExplainsVariance;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Storage::fake('public');
    }

    private function createUserWithPermissions(array $permissions = [], string $type = 'manager'): User
    {
        $user = User::create([
            'name' => 'W6 User ' . uniqid(),
            'email' => 'w6_' . uniqid() . '@example.test',
            'password' => Hash::make('password123'),
            'type' => $type,
            'parent_id' => 1,
            'is_active' => 1,
        ]);

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            $user->givePermissionTo($perm);
        }

        return $user;
    }

    public function test_wave6_routes_and_permissions_registered(): void
    {
        $expectedRoutes = [
            'stock-requisition.head-approve',
            'stock-requisition.executive-approve',
            'stock-requisition.confirm-receipt',
            'purchase-order.head-approve',
            'purchase-order.executive-approve',
            'goods-receipt.vendor-replacement',
            'uniform-return.employee-agreement',
            'uniform-return.send-back',
            'uniform-return.resubmit',
            'uniform-return.warehouse-intake',
            'uniform-return.finance-payout',
            'stock-count.hold-adjustment',
        ];

        foreach ($expectedRoutes as $routeName) {
            $this->assertTrue(Route::has($routeName), "Missing route: {$routeName}");
        }

        $this->assertNotNull(Permission::where('name', 'executive approve stock requisition')->first());
        $this->assertNotNull(Permission::where('name', 'executive approve purchase order')->first());
    }

    public function test_flow01_two_tier_threshold_approval_and_payroll_on_confirm_receipt(): void
    {
        DB::beginTransaction();
        try {
            $warehouse = Warehouse::create([
                'code' => 'WH-W6-F1-' . uniqid(),
                'name' => 'Wave 6 F1 WH',
                'parent_id' => 1,
            ]);

            $item = StockItem::create([
                'equipment_code' => 'EQ-W6-F1-' . uniqid(),
                'name' => 'Tactical Vest',
                'quantity' => 50,
                'unit_price' => 1000,
                'selling_price' => 1500,
                'warehouse_id' => $warehouse->id,
                'parent_id' => 1,
            ]);

            $service = app(StockRequisitionE2eService::class);
            $requesterUser = $this->createUserWithPermissions([], 'security guard');
            $headUser = $this->createUserWithPermissions(['approve stock requisition']);
            $disburserUser = $this->createUserWithPermissions(['disburse stock requisition']);
            $execUser = $this->createUserWithPermissions(['executive approve stock requisition']);

            // Case A: Below threshold (2 * 1500 = 3000 <= 5000) -> approved directly by Head
            $reqLow = StockRequisition::create([
                'requisition_no' => 'REQ-W6-LOW-' . uniqid(),
                'requester_id' => $requesterUser->id,
                'requester_name' => 'Requester Low',
                'purpose' => 'operational',
                'warehouse_id' => $warehouse->id,
                'requisition_date' => now()->toDateString(),
                'status' => 'submitted',
                'billing_type' => 'no_charge',
                'parent_id' => 1,
                'created_by' => $requesterUser->id,
            ]);
            StockRequisitionItem::create([
                'stock_requisition_id' => $reqLow->id,
                'stock_item_id' => $item->id,
                'quantity' => 2,
                'unit' => 'ตัว',
                'unit_price' => 1500,
            ]);

            // SoD check: maker cannot head-approve own requisition
            try {
                $service->headApprove($reqLow, $requesterUser->id, 'sig-maker', 5000.0);
                $this->fail('Expected maker to be blocked from headApprove');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('submitted', $reqLow->fresh()->status);
            }

            $service->staffApprove($reqLow, 902);
            $approvedLow = $service->headApprove($reqLow, $headUser->id, 'sig-head', 5000.0);
            $this->assertSame('approved', $approvedLow->status);
            $this->assertFalse((bool) $approvedLow->requires_executive_approval);
            $this->assertSame($headUser->id, (int) $approvedLow->head_approved_by);

            // Disburse no_charge -> payroll_deduction_status = 'none'
            $disbursedLow = $service->disburse($approvedLow, $disburserUser->id, null, 'office');
            $this->assertSame('disbursed', $disbursedLow->status);
            $this->assertSame('none', $disbursedLow->payroll_deduction_status);

            // Confirm receipt on no_charge -> stays 'none', profit = 0
            $completedLow = $service->confirmReceipt($disbursedLow, $requesterUser->id);
            $this->assertSame('completed', $completedLow->status);
            $this->assertSame('none', $completedLow->payroll_deduction_status);
            $this->assertSame(0.0, (float) $completedLow->total_profit_amount);

            // Case B: Above threshold (5 * 1500 = 7500 > 5000) -> pending_executive_approval -> executiveApprove
            $reqHigh = StockRequisition::create([
                'requisition_no' => 'REQ-W6-HIGH-' . uniqid(),
                'requester_id' => $requesterUser->id,
                'requester_name' => 'Requester High',
                'purpose' => 'operational',
                'warehouse_id' => $warehouse->id,
                'requisition_date' => now()->toDateString(),
                'status' => 'submitted',
                'billing_type' => 'chargeable',
                'parent_id' => 1,
                'created_by' => $requesterUser->id,
            ]);
            StockRequisitionItem::create([
                'stock_requisition_id' => $reqHigh->id,
                'stock_item_id' => $item->id,
                'quantity' => 5,
                'unit' => 'ตัว',
                'unit_price' => 1500,
            ]);

            $service->staffApprove($reqHigh, 902);
            $pendingExec = $service->headApprove($reqHigh, $headUser->id, 'sig-head', 5000.0);
            $this->assertSame('pending_executive_approval', $pendingExec->status);
            $this->assertTrue((bool) $pendingExec->requires_executive_approval);
            $this->assertSame(5000.0, (float) $pendingExec->executive_threshold_amount);

            $approvedHigh = $service->executiveApprove($pendingExec, $execUser->id, 'sig-exec');
            $this->assertSame('approved', $approvedHigh->status);
            $this->assertSame($execUser->id, (int) $approvedHigh->executive_approved_by);

            // Disburse chargeable -> payroll_deduction_status = 'pending_deduction'
            $disbursedHigh = $service->disburse($approvedHigh, $disburserUser->id, null, 'courier');
            $this->assertSame('pending_deduction', $disbursedHigh->payroll_deduction_status);

            // การเงินตรวจยอดก่อน แล้วผู้เบิกยืนยันรับจึงหักเงินเดือน, profit = 5*(1500-1000) = 2500
            $service->confirmPayrollDeductionAndNotify($disbursedHigh, $disburserUser->id, now()->format('Y-m'));
            $completedHigh = $service->confirmReceipt($disbursedHigh, $requesterUser->id);
            $this->assertSame('completed', $completedHigh->status);
            $this->assertSame('deducted', $completedHigh->payroll_deduction_status);
            $this->assertSame(1, $completedHigh->receipts()->count());
            $this->assertSame(2500.0, (float) $completedHigh->total_profit_amount);
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow02_two_tier_po_approval_and_gr_vendor_replacement_loop(): void
    {
        DB::beginTransaction();
        try {
            $maker = $this->createUserWithPermissions(['create purchase order']);
            $head = $this->createUserWithPermissions(['approve purchase order']);
            $exec = $this->createUserWithPermissions(['executive approve purchase order']);
            $purchasing = $this->createUserWithPermissions(['manage purchase order']);

            $po = PurchaseOrder::create([
                'document_no' => 'FM-PC-W6-' . uniqid(),
                'reference_no' => 'POPC-W6-' . uniqid(),
                'to' => 'Wave 6 Vendor',
                'order_date' => now()->toDateString(),
                'status' => 'pending',
                'parent_id' => 1,
                'created_by' => $maker->id,
            ]);

            // Tier 1: Head approves -> pending_executive_approval
            $this->actingAs($head)
                ->post(route('purchase-order.head-approve', $po->id), ['head_approver_signature' => 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1a\n")])
                ->assertRedirect();

            $po->refresh();
            $this->assertSame('pending_executive_approval', $po->status);
            $this->assertSame($head->id, (int) $po->head_approved_by);
            $this->assertNotNull($po->head_approved_at);

            // Tier 2: Executive approves -> approved (รอคลังส่งผู้ขาย)
            $this->actingAs($exec)
                ->post(route('purchase-order.executive-approve', $po->id), ['executive_approver_signature' => 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1a\n")])
                ->assertRedirect();

            $po->refresh();
            $this->assertSame('approved', $po->status);
            $this->assertSame($exec->id, (int) $po->executive_approved_by);
            $this->assertNotNull($po->executive_approved_at);

            // คลังส่งใบสั่งซื้อให้ผู้ขาย -> submitted
            $warehouse = $this->createUserWithPermissions(['edit purchase order']);
            $this->actingAs($warehouse)->post(route('purchase-order.send-to-vendor', $po->id))->assertSessionHas('success');
            $po->refresh();
            $this->assertSame('submitted', $po->status);
            $this->assertSame($warehouse->id, (int) $po->sent_to_vendor_by);

            // GR Vendor Replacement Loop
            $gr = GoodsReceipt::create([
                'reference_no' => 'GRPC-W6-' . uniqid(),
                'purchase_order_id' => $po->id,
                'receipt_date' => now()->toDateString(),
                'status' => 'received',
                'parent_id' => 1,
                'created_by' => $maker->id,
            ]);

            $this->actingAs($purchasing)
                ->post(route('goods-receipt.vendor-replacement', $gr->id), [
                    'action' => 'contact_vendor',
                    'vendor_replacement_notes' => 'Requested replacement for 2 damaged items',
                ])
                ->assertRedirect();

            $gr->refresh();
            $this->assertSame('purchasing_contacted', $gr->vendor_replacement_status);
            $this->assertSame('Requested replacement for 2 damaged items', $gr->vendor_replacement_notes);

            $this->actingAs($purchasing)
                ->post(route('goods-receipt.vendor-replacement', $gr->id), [
                    'action' => 'mark_reshipped',
                    'vendor_replacement_notes' => 'Vendor shipped via Kerry Express',
                ])
                ->assertRedirect();

            $gr->refresh();
            $this->assertSame('vendor_reshipped', $gr->vendor_replacement_status);
            $this->assertNotNull($gr->vendor_reshipped_at);
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow03_uniform_buyback_full_five_stage_lifecycle(): void
    {
        Storage::fake('public');

        DB::beginTransaction();
        try {
            $source = StockItem::create([
                'equipment_code' => 'EQ-W6-UNI-' . uniqid(),
                'name' => 'Guard Trousers',
                'quantity' => 10,
                'unit_price' => 300,
                'selling_price' => 500,
                'guard_deduct_price' => 400,
                'parent_id' => 1,
            ]);

            $service = app(UniformReturnService::class);

            // Stage 1: Employee requests, then warehouse inspects
            $empReq = \App\Models\UniformReturn::create([
                'parent_id' => 1, 'return_no' => \App\Models\UniformReturn::generateReturnNo(1),
                'guard_user_id' => 1, 'stock_item_id' => $source->id, 'quantity' => 2,
                'condition_status' => 'usable', 'months_worked' => 0, 'original_price' => 400,
                'refund_rate' => 0.5, 'refund_amount' => 0, 'credit_amount' => 0, 'resale_price' => 0,
                'accounting_status' => 'pending_accounting', 'approval_status' => 'requested',
                'returned_at' => now()->toDateString(), 'created_by' => 1,
            ]);
            $return = $service->submitBuybackRequest([
                'guard_user_id' => 1,
                'stock_item_id' => $source->id,
                'quantity' => 2,
                'condition_status' => 'usable',
                'refund_amount' => 400,
                'resale_price' => 200,
            ], 1, 10, $empReq);

            // Stage 2: Employee agrees
            $agreed = $service->recordEmployeeAgreement($return, true, 'Employee signed agreement', 1);
            $this->assertTrue((bool) $agreed->employee_agreed);
            $this->assertNotNull($agreed->employee_agreed_at);
            $this->assertSame('pending', $agreed->approval_status);

            // Stage 3a: Approver sends back for revision
            $sentBack = $service->sendBackBuyback($agreed, 20, 'Adjust resale price to 220');
            $this->assertSame('sent_back', $sentBack->approval_status);
            $this->assertSame('Adjust resale price to 220', $sentBack->sendback_reason);

            // Stage 3b: ข้อ 16 — Employee resubmits -> requested -> Warehouse re-inspects & re-prices -> Employee re-agrees
            $resubmitted = $service->resubmitBuyback($sentBack, [
                'quantity' => 2,
                'notes' => 'Employee resubmitted for re-inspection',
            ], 1);
            $this->assertSame('requested', $resubmitted->approval_status);
            $this->assertNull($resubmitted->sendback_reason);

            $reinspected = $service->submitBuybackRequest([
                'guard_user_id' => 1,
                'stock_item_id' => $source->id,
                'quantity' => 2,
                'condition_status' => 'usable',
                'refund_amount' => 400,
                'resale_price' => 220,
                'notes' => 'Adjusted resale price',
            ], 1, 10, $resubmitted);
            $this->assertSame('pending', $reinspected->approval_status);
            $this->assertSame(220.0, (float) $reinspected->resale_price);
            $reagreed = $service->recordEmployeeAgreement($reinspected, true, 'Employee re-agreed after re-inspection', 1);

            // Stage 3c: Approver approves with signature (does NOT receive -2ND stock until Stage 4)
            $approved = $service->approveBuyback($reagreed, 20, 400.0, 220, 0, 'ApproverSig');
            $this->assertSame('approved', $approved->approval_status);
            $this->assertSame('ApproverSig', $approved->approval_signature);
            $this->assertNull($approved->second_hand_stock_item_id);

            // Stage 4: Warehouse Intake is the sole place creating & receiving -2ND stock, and blocks double intake
            $intaken = $service->warehouseIntake($approved, 30, (int) $approved->quantity, 'usable');
            $this->assertSame('received', $intaken->warehouse_intake_status);
            $this->assertSame(30, (int) $intaken->warehouse_verified_by);
            $this->assertNotNull($intaken->warehouse_verified_at);
            $this->assertNotNull($intaken->second_hand_stock_item_id);
            $this->assertSame(2, (int) StockItem::findOrFail($intaken->second_hand_stock_item_id)->quantity);

            try {
                $service->warehouseIntake($intaken, 30, (int) $intaken->quantity, 'usable');
                $this->fail('Expected duplicate warehouseIntake to be blocked');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('received', $intaken->fresh()->warehouse_intake_status);
                $this->assertSame(2, (int) StockItem::findOrFail($intaken->second_hand_stock_item_id)->quantity);
            }

            // Stage 5: Finance payout -> paid + duplicate guard
            $proof = UploadedFile::fake()->create('payout.pdf', 80, 'application/pdf');
            $paid = $service->processFinancePayout($intaken, 'paid', 'Transferred to employee KBank', $proof, 40, false, 400.0);
            $this->assertSame('paid', $paid->finance_review_status);
            $this->assertSame('settled', $paid->accounting_status);
            $this->assertSame(40, (int) $paid->finance_paid_by);
            $this->assertNotNull($paid->finance_paid_at);
            Storage::disk('public')->assertExists($paid->finance_payment_proof);

            try {
                $service->processFinancePayout($paid, 'paid', 'Double pay', null, 40);
                $this->fail('Expected duplicate finance payout to be blocked');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('paid', $paid->fresh()->finance_review_status);
            }

            // Employee declines -> cancelled + returned_to_employee
            $empReqDecline = \App\Models\UniformReturn::create([
                'parent_id' => 1, 'return_no' => \App\Models\UniformReturn::generateReturnNo(1),
                'guard_user_id' => 1, 'stock_item_id' => $source->id, 'quantity' => 1,
                'condition_status' => 'usable', 'months_worked' => 0, 'original_price' => 400,
                'refund_rate' => 0.5, 'refund_amount' => 0, 'credit_amount' => 0, 'resale_price' => 0,
                'accounting_status' => 'pending_accounting', 'approval_status' => 'requested',
                'returned_at' => now()->toDateString(), 'created_by' => 1,
            ]);
            $returnDecline = $service->submitBuybackRequest([
                'guard_user_id' => 1,
                'stock_item_id' => $source->id,
                'quantity' => 1,
                'condition_status' => 'usable',
                'refund_amount' => 200,
            ], 1, 10, $empReqDecline);
            $declined = $service->recordEmployeeAgreement($returnDecline, false, 'Employee declined price', 1);
            $this->assertFalse((bool) $declined->employee_agreed);
            $this->assertSame('cancelled', $declined->approval_status);
            $this->assertSame('pending', $declined->item_return_status);
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow04_stock_count_freeze_flag_and_on_hold_adjustment(): void
    {
        DB::beginTransaction();
        try {
            $warehouse = Warehouse::create([
                'code' => 'WH-W6-F4-' . uniqid(),
                'name' => 'Wave 6 F4 WH',
                'parent_id' => 1,
            ]);

            $item = StockItem::create([
                'equipment_code' => 'EQ-W6-F4-' . uniqid(),
                'name' => 'Baton',
                'quantity' => 20,
                'unit_price' => 150,
                'selling_price' => 250,
                'warehouse_id' => $warehouse->id,
                'parent_id' => 1,
            ]);

            $service = app(StockCountService::class);
            $count = $service->createCount($warehouse->id, now()->toDateString(), 10, 1, 10, true);
            $this->assertTrue((bool) $count->freeze_stock_movements);

            $countItem = $count->items->firstWhere('stock_item_id', $item->id);
            $counted = $service->recordCount($count, [
                $countItem->id => ['counted_qty' => 15, 'adjustment_reason' => '5 missing'],
            ], 20);
            $step2 = $service->verifyStep2($this->explain($counted, 20), 30);
            $this->assertSame('verified_pending_approval', $step2->status);

            // Put On Hold -> stock quantity MUST remain 20
            $held = $service->holdAdjustment($step2, 40, 'Investigating CCTV for missing 5 batons');
            $this->assertSame('on_hold', $held->status);
            $this->assertSame('Investigating CCTV for missing 5 batons', $held->hold_reason);
            $this->assertSame(40, (int) $held->held_by);
            $this->assertNotNull($held->held_at);
            $this->assertSame(20, (int) StockItem::findOrFail($item->id)->quantity);
        } finally {
            DB::rollBack();
        }
    }
}
