<?php

namespace Tests\Feature\Warehouse;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\StockItem;
use App\Models\StockLowAlert;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\GoodsReceiptService;
use App\Services\Warehouse\FinanceThreeWayMatchService;
use App\Services\Warehouse\WarehouseDashboardService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class WarehouseWave5DashboardAnd3WayMatchTest extends TestCase
{
    public function test_flow00_routes_registered_and_dashboard_data_structure(): void
    {
        $this->assertTrue(Route::has('warehouse.dashboard'));
        $this->assertTrue(Route::has('warehouse.dashboard.check-low-stock'));
        $this->assertTrue(Route::has('warehouse.dashboard.low-stock.create-pr'));
        $this->assertTrue(Route::has('warehouse.dashboard.low-stock.mark-reviewed'));
        $this->assertTrue(Route::has('goods-receipt.3way-match'));
        $this->assertTrue(Route::has('goods-receipt.3way-resubmit'));
        $this->assertTrue(Route::has('goods-receipt.record-ap'));
        $this->assertTrue(Route::has('goods-receipt.confirm-payment'));

        DB::beginTransaction();
        try {
            $user = User::first() ?? User::factory()->create();
            $service = app(WarehouseDashboardService::class);
            $data = $service->getDashboardData($user, 1);

            $this->assertArrayHasKey('kpis', $data);
            $this->assertArrayHasKey('pending_requisitions', $data['kpis']);
            $this->assertArrayHasKey('pending_procurement', $data['kpis']);
            $this->assertArrayHasKey('pending_uniform_returns', $data['kpis']);
            $this->assertArrayHasKey('pending_stock_counts', $data['kpis']);
            $this->assertArrayHasKey('open_low_stock_alerts', $data['kpis']);
            $this->assertArrayHasKey('pending_3way_match', $data['kpis']);

            $this->assertArrayHasKey('flow01_queues', $data);
            $this->assertArrayHasKey('flow02_queues', $data);
            $this->assertArrayHasKey('prs', $data['flow02_queues']);
            $this->assertArrayHasKey('pos', $data['flow02_queues']);
            $this->assertArrayHasKey('grs_3way', $data['flow02_queues']);
            $this->assertArrayHasKey('flow03_queues', $data);
            $this->assertArrayHasKey('flow04_queues', $data);
            $this->assertArrayHasKey('low_stock_alerts', $data);
            $this->assertArrayHasKey('role_flags', $data);
            $this->assertArrayHasKey('can_approve', $data['role_flags']);
            $this->assertArrayHasKey('is_warehouse', $data['role_flags']);
            $this->assertArrayHasKey('is_finance', $data['role_flags']);
            $this->assertArrayHasKey('is_purchasing', $data['role_flags']);
            $this->assertArrayHasKey('is_requester', $data['role_flags']);
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow00_1_low_stock_scan_upsert_create_pr_and_mark_reviewed(): void
    {
        DB::beginTransaction();
        try {
            $warehouse = Warehouse::create([
                'code' => 'WH-W5-' . uniqid(),
                'name' => 'Wave 5 Test WH',
                'parent_id' => 1,
            ]);

            $lowItemA = StockItem::create([
                'equipment_code' => 'EQ-LOW-A-' . uniqid(),
                'name' => 'Guard Flashlight',
                'quantity' => 3,
                'min_stock' => 10,
                'unit_price' => 250,
                'selling_price' => 350,
                'warehouse_id' => $warehouse->id,
                'parent_id' => 1,
            ]);

            $lowItemB = StockItem::create([
                'equipment_code' => 'EQ-LOW-B-' . uniqid(),
                'name' => 'Guard Whistle',
                'quantity' => 5,
                'min_stock' => 5,
                'unit_price' => 50,
                'selling_price' => 80,
                'warehouse_id' => $warehouse->id,
                'parent_id' => 1,
            ]);

            $healthyItem = StockItem::create([
                'equipment_code' => 'EQ-OK-' . uniqid(),
                'name' => 'Guard Belt',
                'quantity' => 25,
                'min_stock' => 10,
                'unit_price' => 150,
                'selling_price' => 200,
                'warehouse_id' => $warehouse->id,
                'parent_id' => 1,
            ]);

            $service = app(WarehouseDashboardService::class);
            $firstScan = $service->scanLowStockItems(1);
            $this->assertGreaterThanOrEqual(2, $firstScan['checked']);
            $this->assertGreaterThanOrEqual(2, $firstScan['created']);

            $alertA = StockLowAlert::where('stock_item_id', $lowItemA->id)
                ->where('status', StockLowAlert::STATUS_OPEN)
                ->first();
            $alertB = StockLowAlert::where('stock_item_id', $lowItemB->id)
                ->where('status', StockLowAlert::STATUS_OPEN)
                ->first();
            $alertHealthy = StockLowAlert::where('stock_item_id', $healthyItem->id)->first();

            $this->assertNotNull($alertA);
            $this->assertSame(3, $alertA->current_qty);
            $this->assertSame(10, $alertA->min_stock);
            $this->assertNotNull($alertB);
            $this->assertNull($alertHealthy);

            // Second scan updates existing open alerts without duplicating
            $lowItemA->quantity = 2;
            $lowItemA->save();
            $secondScan = $service->scanLowStockItems(1);
            $this->assertGreaterThanOrEqual(2, $secondScan['updated']);
            $this->assertSame(1, StockLowAlert::where('stock_item_id', $lowItemA->id)->where('status', 'open')->count());
            $this->assertSame(2, $alertA->fresh()->current_qty);

            // Action 1: Create PR from alertA
            $pr = $service->createPrFromAlert($alertA, 20, 'Urgent replenishment', 1);
            $this->assertInstanceOf(PurchaseRequest::class, $pr);
            $this->assertSame('draft', $pr->status);
            $this->assertCount(1, $pr->items);
            $this->assertSame($lowItemA->id, (int) $pr->items->first()->stock_item_id);
            $this->assertSame(20.0, (float) $pr->items->first()->quantity);

            $alertA->refresh();
            $this->assertSame(StockLowAlert::STATUS_PR_CREATED, $alertA->status);
            $this->assertSame($pr->id, $alertA->purchase_request_id);
            $this->assertSame(1, $alertA->reviewed_by);
            $this->assertNotNull($alertA->reviewed_at);

            // Action 2: Mark alertB reviewed without ordering
            $reviewed = $service->markAlertReviewed($alertB, 'Sufficient stock at branch office', 1);
            $this->assertSame(StockLowAlert::STATUS_REVIEWED_NO_ORDER, $reviewed->status);
            $this->assertSame('Sufficient stock at branch office', $reviewed->review_notes);
            $this->assertSame(1, $reviewed->reviewed_by);
            $this->assertNotNull($reviewed->reviewed_at);

            // Artisan command runs cleanly
            $exitCode = Artisan::call('warehouse:check-low-stock', ['--parent_id' => 1]);
            $this->assertSame(0, $exitCode);
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow02_credit_3way_match_on_hold_resubmit_record_ap_and_confirm_payment(): void
    {
        Storage::fake('public');

        DB::beginTransaction();
        try {
            $stockItem = StockItem::create([
                'equipment_code' => 'EQ-3WAY-CR-' . uniqid(),
                'name' => 'Radio Battery',
                'quantity' => 0,
                'unit_price' => 500,
                'selling_price' => 700,
                'parent_id' => 1,
            ]);

            $po = PurchaseOrder::create([
                'document_no' => 'FM-PC-W5-CR-' . uniqid(),
                'reference_no' => 'POPC-W5-CR-' . uniqid(),
                'to' => 'Test Credit Vendor',
                'order_date' => now()->toDateString(),
                'is_vat_applicable' => false,
                'payment_term_type' => 'credit',
                'credit_days' => 30,
                'status' => 'submitted',
                'parent_id' => 1,
                'created_by' => 1,
            ]);

            $poItem = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'stock_item_id' => $stockItem->id,
                'item_name' => $stockItem->name,
                'unit' => 'ชิ้น',
                'quantity' => 10,
                'unit_price' => 500,
            ]);

            // Confirm receipt via GoodsReceiptService (should inherit payment_term_type = 'credit')
            $grService = app(GoodsReceiptService::class);
            $gr = $grService->confirmFromPurchaseOrder($po, 1);

            $this->assertSame('received', $gr->status);
            $this->assertSame('credit', $gr->payment_term_type);
            $this->assertSame('pending', $gr->three_way_match_status);
            $this->assertSame('unpaid', $gr->payment_status);

            $threeWay = app(FinanceThreeWayMatchService::class);
            $accepted = $threeWay->calculateAcceptedAmount($gr);
            $this->assertSame(5000.0, $accepted);

            // Step 1: Mismatched invoice (5500 vs 5000) -> automatically puts On Hold
            $held = $threeWay->verifyMatch($gr, [
                'invoice_no' => 'INV-ERR-001',
                'invoice_amount' => 5500.00,
                'action' => 'match',
                'hold_reason' => 'Invoice overbilled by 500',
                'finance_notes' => 'Returned to purchasing',
            ], 1);

            $this->assertSame('on_hold', $held->three_way_match_status);
            $this->assertSame('Invoice overbilled by 500', $held->hold_reason);
            $this->assertSame('INV-ERR-001', $held->invoice_no);

            // Cannot record AP while On Hold
            try {
                $threeWay->recordAp($held, now()->addDays(30)->toDateString(), null, 1);
                $this->fail('Expected recordAp to fail while on_hold');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('unpaid', $held->fresh()->payment_status);
            }

            // Step 2: Purchasing resubmits revised invoice -> resets to pending
            $resubmitted = $threeWay->resubmitInvoice($held, [
                'invoice_no' => 'INV-REV-001',
                'invoice_amount' => 5000.00,
                'finance_notes' => 'Vendor issued credit note',
            ], 2);

            $this->assertSame('pending', $resubmitted->three_way_match_status);
            $this->assertNull($resubmitted->hold_reason);
            $this->assertSame('INV-REV-001', $resubmitted->invoice_no);
            $this->assertSame(5000.0, (float) $resubmitted->invoice_amount);

            // Step 3: Finance verifies matching invoice -> matched
            $matched = $threeWay->verifyMatch($resubmitted, [
                'invoice_no' => 'INV-REV-001',
                'invoice_amount' => 5000.00,
                'action' => 'match',
                'items_checked' => true,
                'finance_notes' => '3-Way Match passed',
            ], 1);

            $this->assertSame('matched', $matched->three_way_match_status);
            $this->assertNull($matched->hold_reason);
            $this->assertSame(1, $matched->verified_by);
            $this->assertNotNull($matched->verified_at);

            // Step 4: Record AP (Credit)
            $dueDate = now()->addDays(30)->toDateString();
            $apRecorded = $threeWay->recordAp($matched, $dueDate, 'AP posted', 1);
            $this->assertSame('ap_recorded', $apRecorded->payment_status);
            $this->assertSame($dueDate, $apRecorded->ap_due_date->toDateString());

            // Step 5: Confirm Payment with proof file
            $proof = UploadedFile::fake()->create('slip.pdf', 100, 'application/pdf');
            $paid = $threeWay->confirmPayment($apRecorded, $proof, 'Paid via bank transfer', 1);

            $this->assertSame('paid', $paid->payment_status);
            $this->assertNotNull($paid->paid_at);
            $this->assertNotNull($paid->payment_proof);
            Storage::disk('public')->assertExists($paid->payment_proof);
        } finally {
            DB::rollBack();
        }
    }

    public function test_flow02_cod_3way_match_blocks_ap_and_allows_direct_payment(): void
    {
        Storage::fake('public');

        DB::beginTransaction();
        try {
            $stockItem = StockItem::create([
                'equipment_code' => 'EQ-3WAY-COD-' . uniqid(),
                'name' => 'Reflective Vest',
                'quantity' => 0,
                'unit_price' => 200,
                'selling_price' => 300,
                'parent_id' => 1,
            ]);

            $po = PurchaseOrder::create([
                'document_no' => 'FM-PC-W5-COD-' . uniqid(),
                'reference_no' => 'POPC-W5-COD-' . uniqid(),
                'to' => 'Test COD Vendor',
                'order_date' => now()->toDateString(),
                'is_vat_applicable' => false,
                'payment_term_type' => 'cod',
                'credit_days' => null,
                'status' => 'closed',
                'parent_id' => 1,
                'created_by' => 1,
            ]);

            $poItem = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'stock_item_id' => $stockItem->id,
                'item_name' => $stockItem->name,
                'unit' => 'ตัว',
                'quantity' => 10,
                'unit_price' => 200,
            ]);

            // Partial/claimed GR: received 10, claim 2 => accepted = 8 * 200 = 1600
            $gr = GoodsReceipt::create([
                'reference_no' => 'GRPC-W5-COD-' . uniqid(),
                'purchase_order_id' => $po->id,
                'receipt_date' => now()->toDateString(),
                'status' => 'received',
                'payment_term_type' => 'cod',
                'parent_id' => 1,
                'created_by' => 1,
            ]);

            $grItem = new GoodsReceiptItem([
                'goods_receipt_id' => $gr->id,
                'purchase_order_item_id' => $poItem->id,
                'stock_item_id' => $stockItem->id,
                'item_name' => $stockItem->name,
                'unit' => 'ตัว',
                'order_quantity' => 10,
                'received_quantity' => 10,
                'unit_price' => 200,
            ]);
            $grItem->setAttribute('claim_qty', 2);
            $grItem->save();

            $threeWay = app(FinanceThreeWayMatchService::class);
            $accepted = $threeWay->calculateAcceptedAmount($gr);
            $this->assertSame(1600.0, $accepted);

            // Match for accepted amount 1600
            $matched = $threeWay->verifyMatch($gr, [
                'invoice_no' => 'COD-INV-009',
                'invoice_amount' => 1600.00,
                'action' => 'match',
                'items_checked' => true,
                'finance_notes' => 'Matched net of 2 claimed vests',
            ], 1);
            $this->assertSame('matched', $matched->three_way_match_status);

            // Record AP must be blocked for COD
            try {
                $threeWay->recordAp($matched, now()->addDays(15)->toDateString(), null, 1);
                $this->fail('Expected recordAp to be rejected for COD terms');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('unpaid', $matched->fresh()->payment_status);
            }

            // Direct COD payment succeeds
            $proof = UploadedFile::fake()->create('cod_receipt.jpg', 50, 'image/jpeg');
            $paid = $threeWay->confirmPayment($matched, $proof, 'Paid COD on delivery', 1);
            $this->assertSame('paid', $paid->payment_status);
            $this->assertNotNull($paid->paid_at);
            $this->assertNotNull($paid->payment_proof);
            Storage::disk('public')->assertExists($paid->payment_proof);
        } finally {
            DB::rollBack();
        }
    }

    public function test_swimlane_rbac_and_sod_strict_enforcement(): void
    {
        DB::beginTransaction();
        try {
            $controller = app(\App\Http\Controllers\WarehouseE2eController::class);
            $canVerify = new \ReflectionMethod($controller, 'canVerifyFinance');
            $canVerify->setAccessible(true);
            $canResubmit = new \ReflectionMethod($controller, 'canResubmitInvoice');
            $canResubmit->setAccessible(true);

            $whRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'e2e_test_wh_only', 'guard_name' => 'web']);
            $whRole->syncPermissions(['manage goods receipt', 'edit goods receipt', 'manage stock']);
            $whUser = User::create([
                'name' => 'Test WH Only',
                'email' => 'e2e_wh_' . uniqid() . '@test.local',
                'password' => bcrypt('Password@123'),
                'parent_id' => 1,
                'type' => 'e2e_test_wh_only',
            ]);
            $whUser->assignRole($whRole);

            $finRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'e2e_test_fin_only', 'guard_name' => 'web']);
            $finRole->syncPermissions(['verify 3way match', 'manage expense']);
            $finUser = User::create([
                'name' => 'Test Fin Only',
                'email' => 'e2e_fin_' . uniqid() . '@test.local',
                'password' => bcrypt('Password@123'),
                'parent_id' => 1,
                'type' => 'e2e_test_fin_only',
            ]);
            $finUser->assignRole($finRole);

            $purRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'e2e_test_pur_only', 'guard_name' => 'web']);
            $purRole->syncPermissions(['manage purchase order', 'edit purchase order']);
            $purUser = User::create([
                'name' => 'Test Pur Only',
                'email' => 'e2e_pur_' . uniqid() . '@test.local',
                'password' => bcrypt('Password@123'),
                'parent_id' => 1,
                'type' => 'e2e_test_pur_only',
            ]);
            $purUser->assignRole($purRole);

            // Warehouse cannot verify Finance 3-Way Match or resubmit Purchasing invoice
            $this->assertFalse($canVerify->invoke($controller, $whUser));
            $this->assertFalse($canResubmit->invoke($controller, $whUser));

            // Finance can verify 3-Way Match, cannot resubmit Purchasing invoice
            $this->assertTrue($canVerify->invoke($controller, $finUser));
            $this->assertFalse($canResubmit->invoke($controller, $finUser));

            // Purchasing can resubmit revised invoice, cannot verify Finance 3-Way Match
            $this->assertFalse($canVerify->invoke($controller, $purUser));
            $this->assertTrue($canResubmit->invoke($controller, $purUser));
        } finally {
            DB::rollBack();
        }
    }
}
