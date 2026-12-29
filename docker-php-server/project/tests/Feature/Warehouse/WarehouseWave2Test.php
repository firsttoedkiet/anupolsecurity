<?php

namespace Tests\Feature\Warehouse;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\Vendor;
use App\Models\VendorItemPrice;
use App\Services\GoodsReceiptService;
use App\Services\PurchaseOrderService;
use App\Services\StockRequisitionPayrollDeductionService;
use App\Services\StockRequisitionSignatureImageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class WarehouseWave2Test extends TestCase
{
    public function test_wh01_confirm_receipt_prevents_double_stock_in(): void
    {
        DB::beginTransaction();
        try {
            $item = StockItem::create([
                'equipment_code' => 'EQ-GR1-' . uniqid(),
                'name' => 'GR Double Check Item',
                'quantity' => 10,
                'unit_price' => 100,
                'selling_price' => 150,
                'parent_id' => 1,
            ]);

            $gr = new GoodsReceipt();
            $gr->reference_no = 'GR-TEST-' . uniqid();
            $gr->receipt_date = now()->toDateString();
            $gr->status = 'draft';
            $gr->parent_id = 1;
            $gr->created_by = 1;
            $gr->save();

            $gri = new GoodsReceiptItem();
            $gri->goods_receipt_id = $gr->id;
            $gri->stock_item_id = $item->id;
            $gri->item_name = $item->name;
            $gri->unit = 'ชิ้น';
            $gri->order_quantity = 5;
            $gri->received_quantity = 5;
            $gri->unit_price = 100;
            $gri->save();

            $service = app(GoodsReceiptService::class);
            $confirmed = $service->confirmReceipt($gr, 1);

            $this->assertSame('received', $confirmed->status);
            $this->assertSame(15, (int) StockItem::findOrFail($item->id)->quantity);

            try {
                $service->confirmReceipt($gr->fresh(), 1);
                $this->fail('Expected InvalidArgumentException on double confirm.');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(15, (int) StockItem::findOrFail($item->id)->quantity);
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh01_confirm_from_po_reuses_draft_and_blocks_double_stock_in(): void
    {
        DB::beginTransaction();
        try {
            $item = StockItem::create([
                'equipment_code' => 'EQ-POGR-' . uniqid(),
                'name' => 'PO GR Item',
                'quantity' => 0,
                'unit_price' => 200,
                'selling_price' => 300,
                'parent_id' => 1,
            ]);

            $po = new PurchaseOrder();
            $po->document_no = 'DOC-W2-' . uniqid();
            $po->reference_no = 'PO-W2-' . uniqid();
            $po->order_date = now()->toDateString();
            $po->status = 'submitted';
            $po->parent_id = 1;
            $po->created_by = 1;
            $po->save();

            $poItem = new PurchaseOrderItem();
            $poItem->purchase_order_id = $po->id;
            $poItem->stock_item_id = $item->id;
            $poItem->item_name = $item->name;
            $poItem->unit = 'ชิ้น';
            $poItem->quantity = 50;
            $poItem->unit_price = 200;
            $poItem->save();

            // Partial draft GR: 38 received out of 50 ordered (backorder_qty = 12)
            $gr = new GoodsReceipt();
            $gr->reference_no = 'GR-PART-' . uniqid();
            $gr->purchase_order_id = $po->id;
            $gr->receipt_date = now()->toDateString();
            $gr->status = 'draft';
            $gr->parent_id = 1;
            $gr->created_by = 1;
            $gr->save();

            $gri = new GoodsReceiptItem();
            $gri->goods_receipt_id = $gr->id;
            $gri->purchase_order_item_id = $poItem->id;
            $gri->stock_item_id = $item->id;
            $gri->item_name = $item->name;
            $gri->unit = 'ชิ้น';
            $gri->order_quantity = 50;
            $gri->received_quantity = 38;
            $gri->unit_price = 200;
            if (Schema::hasColumn('goods_receipt_items', 'ordered_qty')) {
                $gri->setAttribute('ordered_qty', 50);
            }
            if (Schema::hasColumn('goods_receipt_items', 'backorder_qty')) {
                $gri->setAttribute('backorder_qty', 12);
            }
            $gri->save();

            $service = app(GoodsReceiptService::class);
            $confirmed = $service->confirmFromPurchaseOrder($po, 1);

            $this->assertSame($gr->id, $confirmed->id);
            $this->assertSame('received', $confirmed->status);
            $this->assertSame(38, (int) StockItem::findOrFail($item->id)->quantity);
            // Original PO item quantity must NOT be mutated
            $this->assertSame(50.0, (float) PurchaseOrderItem::findOrFail($poItem->id)->quantity);
            if (Schema::hasColumn('goods_receipt_items', 'backorder_qty')) {
                $this->assertSame(12, (int) GoodsReceiptItem::findOrFail($gri->id)->backorder_qty);
            }

            // Confirming again receives only remaining 12 (total 50)
            $secondGr = $service->confirmFromPurchaseOrder($po, 1);
            $this->assertNotSame($gr->id, $secondGr->id);
            $this->assertSame(50, (int) StockItem::findOrFail($item->id)->quantity);

            // Confirming a third time throws because 0 remaining
            try {
                $service->confirmFromPurchaseOrder($po, 1);
                $this->fail('Expected InvalidArgumentException when PO is fully received.');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(50, (int) StockItem::findOrFail($item->id)->quantity);
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh01_emergency_po_skips_expense_until_approved_and_records_vendor_price(): void
    {
        DB::beginTransaction();
        try {
            $vendor = Vendor::create([
                'parent_id' => 1,
                'code' => 'VND-EM-' . uniqid(),
                'name' => 'Emergency Vendor',
                'is_active' => true,
            ]);

            $item = StockItem::create([
                'equipment_code' => 'EQ-EM-' . uniqid(),
                'name' => 'Emergency Item',
                'quantity' => 5,
                'unit_price' => 150,
                'selling_price' => 250,
                'parent_id' => 1,
            ]);

            $po = new PurchaseOrder();
            $po->document_no = 'DOC-EM-' . uniqid();
            $po->reference_no = 'PO-EM-' . uniqid();
            $po->order_date = now()->toDateString();
            $po->status = 'emergency_pending_approval';
            $po->vendor_id = $vendor->id;
            $po->is_emergency = true;
            $po->emergency_reason = 'Urgent site equipment replacement';
            $po->parent_id = 1;
            $po->created_by = 1;
            $po->save();

            $poItem = new PurchaseOrderItem();
            $poItem->purchase_order_id = $po->id;
            $poItem->stock_item_id = $item->id;
            $poItem->item_name = $item->name;
            $poItem->unit = 'ชิ้น';
            $poItem->quantity = 10;
            $poItem->unit_price = 145;
            $poItem->save();

            $poService = app(PurchaseOrderService::class);
            // Calling recordExpenseOnApproval while emergency_pending_approval must be a no-op
            $expenseCountBefore = DB::table('expenses')->count();
            $poService->recordExpenseOnApproval($po);
            $this->assertSame($expenseCountBefore, DB::table('expenses')->count());

            // Auto-recording vendor item price on approval is idempotent
            $po->status = 'submitted';
            $po->save();
            $poService->recordVendorItemPrices($po);
            $poService->recordVendorItemPrices($po);

            $this->assertSame(
                1,
                VendorItemPrice::where('purchase_order_id', $po->id)
                    ->where('vendor_id', $vendor->id)
                    ->where('stock_item_id', $item->id)
                    ->count()
            );
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh01_gr_requires_po_and_close_partial_requires_permission_and_reason(): void
    {
        $grController = file_get_contents(app_path('Http/Controllers/GoodsReceiptController.php'));
        $this->assertStringContainsString("'purchase_order_id' => 'required|string'", $grController);
        $this->assertStringContainsString('goodsReceiptService->confirmReceipt', $grController);

        $poController = file_get_contents(app_path('Http/Controllers/PurchaseOrderController.php'));
        $this->assertStringContainsString("can('approve emergency purchase order')", $poController);
        $this->assertStringContainsString("can('approve purchase order')", $poController);
        $this->assertStringContainsString("'closed_reason' => 'required|string|max:2000'", $poController);
        // รับของจากหน้า PO ต้องผ่านหน้าตรวจรับ ไม่รับเข้าสต็อกทันที
        $this->assertStringNotContainsString('goodsReceiptService->confirmFromPurchaseOrder', $poController);
    }

    public function test_wh03_three_slot_signature_map_and_blank_signature_disburse_allowed(): void
    {
        $this->assertSame(
            [
                'requester' => 'requester_signature',
                'recorder' => 'recorder_signature',
                'approver_disburse' => 'approver_disburse_signature',
            ],
            StockRequisitionSignatureImageService::ROLE_COLUMNS
        );

        $sigServiceSource = file_get_contents(app_path('Services/StockRequisitionSignatureImageService.php'));
        $this->assertStringContainsString('approver_issue_signature', $sigServiceSource);
        $this->assertStringContainsString('material_receiver_signature', $sigServiceSource);

        $reqControllerSource = file_get_contents(app_path('Http/Controllers/StockRequisitionController.php'));
        $this->assertStringNotContainsString('hasAllSignatures($req)', $reqControllerSource);
        $this->assertStringContainsString('effectiveGuardDeductPrice()', $reqControllerSource);
        $this->assertStringContainsString('assertCanSign(', $reqControllerSource);
    }

    public function test_wh04_payroll_deduction_excludes_non_deductible_requisitions(): void
    {
        $service = app(StockRequisitionPayrollDeductionService::class);

        $itemA = new StockRequisitionItem(['quantity' => 2, 'unit_price' => 300]);
        $itemB = new StockRequisitionItem(['quantity' => 1, 'unit_price' => 500]);

        $nonDeductible = new StockRequisition();
        $nonDeductible->status = 'disbursed';
        $nonDeductible->disbursed_at = now();
        $nonDeductible->payroll_deduction_mode = 'full';
        $nonDeductible->setAttribute('is_payroll_deductible', false);
        $nonDeductible->setRelation('items', collect([$itemA]));

        $deductible = new StockRequisition();
        $deductible->status = 'disbursed';
        $deductible->disbursed_at = now();
        $deductible->payroll_deduction_mode = 'full';
        $deductible->setAttribute('is_payroll_deductible', true);
        $deductible->setRelation('items', collect([$itemB]));

        $start = now()->startOfMonth()->toDateString();
        $end = now()->endOfMonth()->toDateString();

        $this->assertSame(0.0, $service->deductionAmountForPeriod($nonDeductible, $start, $end));
        $this->assertSame(500.0, $service->deductionAmountForPeriod($deductible, $start, $end));
    }

    public function test_wave2_routes_registered_before_resources(): void
    {
        $this->assertTrue(Route::has('purchase-order.approve-emergency'));
        $this->assertTrue(Route::has('purchase-order.confirm-received'));
        $this->assertTrue(Route::has('purchase-order.close-partial'));
        $this->assertTrue(Route::has('stock-requisition.new-site-check'));
        $this->assertTrue(Route::has('stock-requisition.create-shortage-pr'));

        $routes = file_get_contents(base_path('routes/web.php'));
        $this->assertLessThan(
            strpos($routes, "Route::resource('purchase-order'"),
            strpos($routes, "purchase-order/{id}/approve-emergency")
        );
        $this->assertLessThan(
            strpos($routes, "Route::resource('stock-requisition'"),
            strpos($routes, "stock-requisition/new-site-check")
        );
    }
}
