<?php

namespace Tests\Feature\Warehouse;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\UniformReturn;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\GoodsReceiptService;
use App\Services\StockCountService;
use App\Services\StockMovementService;
use App\Services\StockRequisitionE2eService;
use App\Services\UniformReturnService;
use App\Services\Warehouse\FinanceThreeWayMatchService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class WarehouseRound1GapFixTest extends TestCase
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
            'name' => 'R1 User ' . uniqid(),
            'email' => 'r1_' . uniqid() . '@example.test',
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

    public function test_round1_new_routes_registered(): void
    {
        $this->assertTrue(Route::has('stock-count.resume-hold'));
        $this->assertTrue(Route::has('uniform-return.warehouse-discrepancy'));
    }

    public function test_flow01_exec_reject_unified_open_discrepancy_and_disburser_sod(): void
    {
        DB::beginTransaction();
        try {
            $warehouse = Warehouse::create([
                'code' => 'WH-R1-F1-' . uniqid(),
                'name' => 'R1 Flow 01 WH',
                'parent_id' => 1,
            ]);

            $item = StockItem::create([
                'equipment_code' => 'EQ-R1-F1-' . uniqid(),
                'name' => 'R1 Tactical Boots',
                'quantity' => 30,
                'unit_price' => 1000,
                'selling_price' => 2000,
                'warehouse_id' => $warehouse->id,
                'parent_id' => 1,
            ]);

            $requester = $this->createUserWithPermissions([], 'security guard');
            $head = $this->createUserWithPermissions(['approve stock requisition']);
            $exec = $this->createUserWithPermissions(['executive approve stock requisition']);
            $disburser = $this->createUserWithPermissions(['disburse stock requisition', 'manage stock requisition']);

            $req = StockRequisition::create([
                'requisition_no' => 'REQ-R1-' . uniqid(),
                'requester_id' => $requester->id,
                'requester_name' => $requester->name,
                'purpose' => 'operational',
                'warehouse_id' => $warehouse->id,
                'requisition_date' => now()->toDateString(),
                'status' => 'submitted',
                'billing_type' => 'chargeable',
                'parent_id' => 1,
                'created_by' => $requester->id,
            ]);
            $reqItem = StockRequisitionItem::create([
                'stock_requisition_id' => $req->id,
                'stock_item_id' => $item->id,
                'quantity' => 4,
                'unit' => 'คู่',
                'unit_price' => 2000,
            ]);

            $service = app(StockRequisitionE2eService::class);

            // Head approves > 5000 -> pending_executive_approval
            $service->staffApprove($req, 902);
            $pendingExec = $service->headApprove($req, $head->id, 'head-sig', 5000.0);
            $this->assertSame('pending_executive_approval', $pendingExec->status);

            // Executive rejects via web route at pending_executive_approval
            $this->actingAs($exec)
                ->post(route('stock-requisition.reject', $pendingExec->id), [
                    'rejection_reason' => 'Adjust quantity before executive sign-off',
                ])
                ->assertRedirect();

            $pendingExec->refresh();
            $this->assertSame('rejected', $pendingExec->status);
            $this->assertSame($exec->id, (int) $pendingExec->rejected_by);

            // Re-approve & disburse to test unified 'open' discrepancy + disburser SoD
            $pendingExec->status = 'approved';
            $pendingExec->save();

            $disbursed = $service->disburse($pendingExec, $disburser->id, null, 'courier');
            $this->assertSame('disbursed', $disbursed->status);
            $this->assertSame('pending_deduction', $disbursed->payroll_deduction_status);

            // Disburser cannot confirm receipt or report discrepancy on behalf of recipient (SoD)
            $this->actingAs($disburser)
                ->post(route('stock-requisition.confirm-receipt', $disbursed->id))
                ->assertRedirect()
                ->assertSessionHas('error');
            $this->assertSame('disbursed', $disbursed->fresh()->status);

            // Requester reports discrepancy -> unified status 'open'
            $reported = $service->reportDiscrepancy($disbursed, $requester->id, 'short', [$reqItem->id => 3], 'Missing 1 pair');
            $this->assertSame('open', $reported->discrepancy_status);
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow02_vat_aware_three_way_match_and_po_tier_sod(): void
    {
        DB::beginTransaction();
        try {
            $item = StockItem::create([
                'equipment_code' => 'EQ-R1-F2-' . uniqid(),
                'name' => 'R1 Patrol Radio',
                'quantity' => 0,
                'unit_price' => 1000,
                'selling_price' => 1500,
                'parent_id' => 1,
            ]);

            $maker = $this->createUserWithPermissions(['create purchase order']);
            $headAndExec = $this->createUserWithPermissions(['approve purchase order', 'executive approve purchase order']);

            // VAT-applicable PO: 5 * 1000 = 5000 pre-VAT + 7% VAT (350) = 5350
            $poVat = PurchaseOrder::create([
                'document_no' => 'FM-R1-VAT-' . uniqid(),
                'reference_no' => 'PO-R1-VAT-' . uniqid(),
                'to' => 'VAT Vendor',
                'order_date' => now()->toDateString(),
                'is_vat_applicable' => true,
                'payment_term_type' => 'credit',
                'credit_days' => 30,
                'status' => 'pending',
                'parent_id' => 1,
                'created_by' => $maker->id,
            ]);
            PurchaseOrderItem::create([
                'purchase_order_id' => $poVat->id,
                'stock_item_id' => $item->id,
                'item_name' => $item->name,
                'unit' => 'เครื่อง',
                'quantity' => 5,
                'unit_price' => 1000,
            ]);

            // Tier 1 Head approves
            $this->actingAs($headAndExec)
                ->post(route('purchase-order.head-approve', $poVat->id), ['head_approver_signature' => 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1a\n")])
                ->assertRedirect();
            $poVat->refresh();
            $this->assertSame('pending_executive_approval', $poVat->status);

            // Tier 1 != Tier 2 SoD: same Head approver cannot also Executive-approve
            $this->actingAs($headAndExec)
                ->post(route('purchase-order.executive-approve', $poVat->id))
                ->assertRedirect()
                ->assertSessionHas('error');
            $this->assertSame('pending_executive_approval', $poVat->fresh()->status);

            // Mark submitted and receive GR
            $poVat->status = 'submitted';
            $poVat->save();

            $gr = app(GoodsReceiptService::class)->confirmFromPurchaseOrder($poVat, $maker->id);
            $threeWay = app(FinanceThreeWayMatchService::class);
            $breakdown = $threeWay->calculateAcceptedBreakdown($gr);

            $this->assertTrue($breakdown['is_vat_applicable']);
            $this->assertSame(5000.0, $breakdown['subtotal']);
            $this->assertSame(350.0, $breakdown['vat_amount']);
            $this->assertSame(5350.0, $breakdown['grand_total']);
            $this->assertSame(5350.0, $threeWay->calculateAcceptedAmount($gr));

            // Matching against VAT-inclusive invoice (5350) succeeds
            $matched = $threeWay->verifyMatch($gr, [
                'invoice_no' => 'INV-VAT-5350',
                'invoice_amount' => 5350.00,
                'action' => 'match',
                'items_checked' => true,
            ], $maker->id);
            $this->assertSame('matched', $matched->three_way_match_status);
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow03_stage4_sole_second_hand_intake_discrepancy_reversal_and_payout_exclusion(): void
    {
        DB::beginTransaction();
        try {
            $source = StockItem::create([
                'equipment_code' => 'EQ-R1-F3-' . uniqid(),
                'name' => 'R1 Guard Jacket',
                'quantity' => 10,
                'unit_price' => 400,
                'selling_price' => 600,
                'guard_deduct_price' => 500,
                'parent_id' => 1,
            ]);

            $svc = app(UniformReturnService::class);
            $empReq = \App\Models\UniformReturn::create([
                'parent_id' => 1, 'return_no' => \App\Models\UniformReturn::generateReturnNo(1),
                'guard_user_id' => 1, 'stock_item_id' => $source->id, 'quantity' => 2,
                'condition_status' => 'usable', 'months_worked' => 0, 'original_price' => 500,
                'refund_rate' => 0.5, 'refund_amount' => 0, 'credit_amount' => 0, 'resale_price' => 0,
                'accounting_status' => 'pending_accounting', 'approval_status' => 'requested',
                'returned_at' => now()->toDateString(), 'created_by' => 1,
            ]);
            $ret = $svc->submitBuybackRequest([
                'guard_user_id' => 1,
                'stock_item_id' => $source->id,
                'quantity' => 2,
                'months_worked' => 6,
                'returned_at' => now()->toDateString(),
                'condition_status' => 'usable',
                'refund_amount' => 500,
                'resale_price' => 250,
            ], 1, 10, $empReq);

            // Stage 3 blocked before Stage 2 employee agreement
            try {
                $svc->approveBuyback($ret, 20);
                $this->fail('Expected Stage 3 approval to fail before Stage 2 agreement');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('pending', $ret->fresh()->approval_status);
            }

            // Stage 2 -> Stage 3 (no -2ND stock yet)
            $agreed = $svc->recordEmployeeAgreement($ret, true, 'Agreed', 1);
            $approved = $svc->approveBuyback($agreed, 20);
            $this->assertSame('approved', $approved->approval_status);
            $this->assertNull($approved->second_hand_stock_item_id);

            // Stage 5 Finance payout blocked before Stage 4 Warehouse intake
            try {
                $svc->processFinancePayout($approved, 'paid', 'Too early', null, 40);
                $this->fail('Expected Stage 5 payout to fail before Stage 4 intake');
            } catch (InvalidArgumentException $e) {
                $this->assertNotSame('paid', $approved->fresh()->finance_review_status);
            }

            // Stage 4 Warehouse intake receives -2ND (+2)
            $intaken = $svc->warehouseIntake($approved, 30, 2, 'usable');
            $this->assertSame('received', $intaken->warehouse_intake_status);
            $secondHandId = $intaken->second_hand_stock_item_id;
            $this->assertSame(2, (int) StockItem::findOrFail($secondHandId)->quantity);

            // Stage 4 Discrepancy reverses -2ND stock back to 0 and returns to sent_back
            $discrepancy = $svc->reportWarehouseIntakeDiscrepancy($intaken, 30, 'Found tear on sleeve', true);
            $this->assertSame('discrepancy', $discrepancy->warehouse_intake_status);
            $this->assertSame('sent_back', $discrepancy->approval_status);
            $this->assertSame(0, (int) StockItem::findOrFail($secondHandId)->quantity);

            // ข้อ 16: Employee resubmits -> requested -> Warehouse re-inspects with 0.4 rate -> Employee re-agrees -> Approve -> Re-intake -> Finance payout
            $resubmitted = $svc->resubmitBuyback($discrepancy, ['quantity' => 2], 1);
            $this->assertSame('requested', $resubmitted->approval_status);
            $this->assertNull($resubmitted->employee_agreed);
            $reinspected = $svc->submitBuybackRequest([
                'guard_user_id' => 1,
                'stock_item_id' => $source->id,
                'quantity' => 2,
                'months_worked' => 6,
                'returned_at' => now()->toDateString(),
                'condition_status' => 'usable',
                'refund_amount' => 400,
                'resale_price' => 200,
            ], 1, 10, $resubmitted);
            $reagreed = $svc->recordEmployeeAgreement($reinspected, true, 'Employee agreed to revised 40% rate', 1);
            $reapproved = $svc->approveBuyback($reagreed, 20);
            $reintaken = $svc->warehouseIntake($reapproved, 30, 2, 'usable');
            $this->assertSame(2, (int) StockItem::findOrFail($reintaken->second_hand_stock_item_id)->quantity);

            // รายการเก่าที่เคยกดหักกลบ ต้องระบุรายละเอียดก่อนจ่าย และจ่ายซ้ำไม่ได้
            $reintaken->credit_applied_to_payroll = true;
            $reintaken->save();
            try {
                $svc->processFinancePayout($reintaken, 'paid', null, null, 40);
                $blocked = false;
            } catch (InvalidArgumentException $e) {
                $blocked = true;
            }
            $this->assertTrue($blocked);

            $paid = $svc->processFinancePayout($reintaken, 'paid', 'ตรวจแล้วยังไม่ได้รับเงิน', UploadedFile::fake()->create('slip.pdf', 10), 40, false, (float) $reintaken->credit_amount);
            $this->assertSame('paid', $paid->finance_review_status);
            try {
                $svc->processFinancePayout($paid, 'paid', 'Duplicate payout', null, 40);
                $blocked = false;
            } catch (InvalidArgumentException $e) {
                $blocked = true;
            }
            $this->assertTrue($blocked);
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow04_freeze_stock_guard_resume_from_hold_and_approve_permission(): void
    {
        DB::beginTransaction();
        try {
            $warehouse = Warehouse::create([
                'code' => 'WH-R1-F4-' . uniqid(),
                'name' => 'R1 Flow 04 WH',
                'parent_id' => 1,
            ]);

            $item = StockItem::create([
                'equipment_code' => 'EQ-R1-F4-' . uniqid(),
                'name' => 'R1 Whistle',
                'quantity' => 20,
                'unit_price' => 50,
                'selling_price' => 80,
                'warehouse_id' => $warehouse->id,
                'parent_id' => 1,
            ]);

            $countService = app(StockCountService::class);
            $movementService = app(StockMovementService::class);

            // Active frozen StockCount blocks receive() and issue() on this warehouse
            $count = $countService->createCount($warehouse->id, now()->toDateString(), 10, 1, 10, true);
            $this->assertTrue((bool) $count->freeze_stock_movements);

            try {
                $movementService->receive($item->id, 5, 'Blocked receive', 1, 10);
                $this->fail('Expected receive() to be blocked while warehouse is frozen');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(20, (int) StockItem::findOrFail($item->id)->quantity);
            }

            try {
                $movementService->issue($item->id, 2, 'Blocked issue', 1, 10);
                $this->fail('Expected issue() to be blocked while warehouse is frozen');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(20, (int) StockItem::findOrFail($item->id)->quantity);
            }

            // Record variance -> Step 2 -> Hold -> Resume to verified_pending_approval
            $countItem = $count->items->firstWhere('stock_item_id', $item->id);
            $counted = $countService->recordCount($count, [
                $countItem->id => ['counted_qty' => 18, 'adjustment_reason' => '2 missing'],
            ], 20);
            $step2 = $countService->verifyStep2($this->explain($counted, 20), 30);
            $held = $countService->holdAdjustment($step2, 40, 'Checking recent requisitions');
            $this->assertSame('on_hold', $held->status);

            $resumed = $countService->resumeFromHold($held, 30, 'verified_pending_approval', 'Checked OK');
            $this->assertSame('verified_pending_approval', $resumed->status);

            // Step 3 web route blocks user with only 'verify stock count' and allows user with 'approve stock count'
            $verifierOnly = $this->createUserWithPermissions(['verify stock count']);
            $finalApprover = $this->createUserWithPermissions(['approve stock count']);

            $this->actingAs($verifierOnly)
                ->post(route('stock-count.approve-adjustment', $resumed->id))
                ->assertRedirect()
                ->assertSessionHas('error');
            $this->assertSame('verified_pending_approval', $resumed->fresh()->status);

            $this->actingAs($finalApprover)
                ->post(route('stock-count.approve-adjustment', $resumed->id))
                ->assertRedirect()
                ->assertSessionHas('success');

            $resumed->refresh();
            $this->assertSame('verified', $resumed->status);
            $this->assertSame(18, (int) StockItem::findOrFail($item->id)->quantity);

            // After verification completes, receive() is unblocked again
            $movementService->receive($item->id, 2, 'Post-count receive', 1, 10);
            $this->assertSame(20, (int) StockItem::findOrFail($item->id)->quantity);
        } finally {
            DB::rollBack();
        }
    }

    public function test_round2_po_auto_close_on_full_gr_and_credit_ap_required_before_payment(): void
    {
        Storage::fake('public');

        DB::beginTransaction();
        try {
            $item = StockItem::create([
                'equipment_code' => 'EQ-R2-PO-' . uniqid(),
                'name' => 'R2 Security Helmet',
                'quantity' => 0,
                'unit_price' => 600,
                'selling_price' => 800,
                'parent_id' => 1,
            ]);

            $actorId = (int) (\App\Models\User::query()->value('id') ?? 1);
            $po = PurchaseOrder::create([
                'document_no' => 'FM-R2-PO-' . uniqid(),
                'reference_no' => 'PO-R2-' . uniqid(),
                'to' => 'R2 Credit Vendor',
                'order_date' => now()->toDateString(),
                'is_vat_applicable' => false,
                'payment_term_type' => 'credit',
                'credit_days' => 30,
                'status' => 'submitted',
                'parent_id' => 1,
                'created_by' => $actorId,
            ]);
            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'stock_item_id' => $item->id,
                'item_name' => $item->name,
                'unit' => 'ใบ',
                'quantity' => 5,
                'unit_price' => 600,
            ]);

            // Full GR confirmation auto-closes linked PO
            $gr = app(GoodsReceiptService::class)->confirmFromPurchaseOrder($po, $actorId);
            $po->refresh();
            $this->assertSame('closed', $po->status);
            $this->assertNotNull($po->closed_at);

            $threeWay = app(FinanceThreeWayMatchService::class);
            $matched = $threeWay->verifyMatch($gr, [
                'invoice_no' => 'INV-R2-3000',
                'invoice_amount' => 3000.00,
                'action' => 'match',
                'items_checked' => true,
            ], $actorId);
            $this->assertSame('matched', $matched->three_way_match_status);

            // Credit GR cannot confirmPayment() directly before recordAp()
            try {
                $threeWay->confirmPayment($matched, null, 'Attempt skip AP', $actorId);
                $this->fail('Expected Credit GR confirmPayment() to require recordAp() first');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('unpaid', $matched->fresh()->payment_status);
            }

            // Record AP -> Confirm Payment succeeds
            $apRecorded = $threeWay->recordAp($matched, now()->addDays(30)->toDateString(), 'AP recorded', $actorId);
            $this->assertSame('ap_recorded', $apRecorded->payment_status);

            $proof = UploadedFile::fake()->create('r2_slip.pdf', 50, 'application/pdf');
            $paid = $threeWay->confirmPayment($apRecorded, $proof, 'Paid after AP', 20);
            $this->assertSame('paid', $paid->payment_status);
        } finally {
            DB::rollBack();
        }
    }

    public function test_round2_stock_movement_adjustment_locked_and_buyback_resubmit_resets_agreement(): void
    {
        DB::beginTransaction();
        try {
            // StockMovement 'adjustment' is never manually editable
            $adjustmentMovement = new StockMovement([
                'type' => 'adjustment',
                'quantity' => -2,
            ]);
            $this->assertFalse($adjustmentMovement->isManualEditable());
            $this->assertFalse($adjustmentMovement->is_standalone_manual);
            $this->assertFalse(app(StockMovementService::class)->isManualEditable($adjustmentMovement));

            // Uniform buyback: resubmitBuyback() with changed refund_rate resets employee_agreed and blocks approval until re-agreed
            $source = StockItem::create([
                'equipment_code' => 'EQ-R2-UB-' . uniqid(),
                'name' => 'R2 Guard Shirt',
                'quantity' => 5,
                'unit_price' => 300,
                'selling_price' => 500,
                'guard_deduct_price' => 400,
                'parent_id' => 1,
            ]);

            $svc = app(UniformReturnService::class);
            $empReq2 = \App\Models\UniformReturn::create([
                'parent_id' => 1, 'return_no' => \App\Models\UniformReturn::generateReturnNo(1),
                'guard_user_id' => 55, 'stock_item_id' => $source->id, 'quantity' => 2,
                'condition_status' => 'usable', 'months_worked' => 0, 'original_price' => 400,
                'refund_rate' => 0.5, 'refund_amount' => 0, 'credit_amount' => 0, 'resale_price' => 0,
                'accounting_status' => 'pending_accounting', 'approval_status' => 'requested',
                'returned_at' => now()->toDateString(), 'created_by' => 55,
            ]);
            $ret = $svc->submitBuybackRequest([
                'guard_user_id' => 55,
                'stock_item_id' => $source->id,
                'quantity' => 2,
                'months_worked' => 6,
                'returned_at' => now()->toDateString(),
                'condition_status' => 'usable',
                'refund_amount' => 400,
                'resale_price' => 200,
            ], 1, 10, $empReq2);

            $agreed = $svc->recordEmployeeAgreement($ret, true, 'Initial agreement', 55);
            $this->assertTrue((bool) $agreed->employee_agreed);

            // Guard (guard_user_id = 55) cannot approve/send-back own buyback (SoD)
            try {
                $svc->approveBuyback($agreed, 55);
                $this->fail('Expected guard_user_id to be blocked from approving own buyback');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('pending', $agreed->fresh()->approval_status);
            }

            $sentBack = $svc->sendBackBuyback($agreed, 20, 'Lower refund rate to 0.4');
            $resubmitted = $svc->resubmitBuyback($sentBack, ['quantity' => 2], 55);
            $this->assertSame('requested', $resubmitted->approval_status);
            $this->assertNull($resubmitted->employee_agreed);
            $this->assertNull($resubmitted->employee_agreed_at);

            $reinspected = $svc->submitBuybackRequest([
                'guard_user_id' => 55,
                'stock_item_id' => $source->id,
                'quantity' => 2,
                'months_worked' => 6,
                'returned_at' => now()->toDateString(),
                'condition_status' => 'usable',
                'refund_amount' => 320,
                'resale_price' => 180,
            ], 1, 10, $resubmitted);

            // Approval blocked until employee re-confirms revised buyback amount
            try {
                $svc->approveBuyback($reinspected, 20);
                $this->fail('Expected approveBuyback() to fail after re-inspection resets employee_agreed');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('pending', $reinspected->fresh()->approval_status);
            }

            $reagreed = $svc->recordEmployeeAgreement($reinspected, true, 'Re-confirmed at 40%', 55);
            $approved = $svc->approveBuyback($reagreed, 20);
            $this->assertSame('approved', $approved->approval_status);
        } finally {
            DB::rollBack();
        }
    }
}
