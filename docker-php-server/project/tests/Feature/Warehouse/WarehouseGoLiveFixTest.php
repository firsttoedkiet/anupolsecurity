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
use App\Models\StockLowAlert;
use App\Models\StockMovement;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\UnitAssetRegister;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Warehouse;
use App\Services\GoodsReceiptService;
use App\Services\StockCountService;
use App\Services\StockMovementService;
use App\Services\StockRequisitionE2eService;
use App\Services\UniformReturnService;
use App\Services\Warehouse\FinanceThreeWayMatchService;
use App\Services\Warehouse\WarehouseDashboardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * กฎที่แก้ก่อน Go-Live ตามรายงานตรวจสอบระบบคลัง (C1, C3, C5, H1–H13, H15 และ Medium ที่เกี่ยวข้อง)
 */
class WarehouseGoLiveFixTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function user(array $permissions = [], string $type = 'manager'): User
    {
        $user = User::create([
            'name' => 'Go Live ' . uniqid(),
            'email' => 'gl_' . uniqid() . '@example.test',
            'password' => Hash::make('password123'),
            'type' => $type,
            'parent_id' => 1,
            'is_active' => 1,
        ]);
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    private function warehouse(): Warehouse
    {
        return Warehouse::create(['code' => 'GL-' . uniqid(), 'name' => 'GL ' . uniqid(), 'parent_id' => 1]);
    }

    private function item(int $quantity = 100, ?int $warehouseId = null): StockItem
    {
        return StockItem::create([
            'equipment_code' => 'EQ-GL-' . uniqid(),
            'name' => 'Shirt',
            'quantity' => $quantity,
            'unit_price' => 100,
            'selling_price' => 250,
            'guard_deduct_price' => 250,
            'warehouse_id' => $warehouseId,
            'parent_id' => 1,
        ]);
    }

    private function qty(StockItem $item): int
    {
        return (int) StockItem::findOrFail($item->id)->quantity;
    }

    private function requisition(StockItem $item, int $quantity = 5, array $attributes = []): StockRequisition
    {
        $requester = $this->user();
        $req = StockRequisition::create(array_merge([
            'requisition_no' => 'REQ-GL-' . uniqid(),
            'requester_id' => $requester->id,
            'requester_name' => $requester->name,
            'purpose' => 'operational',
            'warehouse_id' => $item->warehouse_id,
            'requisition_date' => now()->toDateString(),
            'status' => 'approved',
            'billing_type' => 'chargeable',
            'payroll_deduction_mode' => 'full',
            'parent_id' => 1,
            'created_by' => $requester->id,
        ], $attributes));
        StockRequisitionItem::create([
            'stock_requisition_id' => $req->id,
            'stock_item_id' => $item->id,
            'quantity' => $quantity,
            'unit' => 'ตัว',
            'unit_price' => 250,
        ]);

        return $req->fresh('items');
    }

    private function purchaseOrder(StockItem $item, int $quantity = 10, array $attributes = []): PurchaseOrder
    {
        $po = PurchaseOrder::create(array_merge([
            'document_no' => 'FM-GL-' . uniqid(),
            'reference_no' => 'PO-GL-' . uniqid(),
            'to' => 'GL Vendor',
            'order_date' => now()->toDateString(),
            'payment_term_type' => 'cod',
            'status' => 'submitted',
            'parent_id' => 1,
            'created_by' => 1,
        ], $attributes));
        PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'stock_item_id' => $item->id,
            'item_name' => $item->name,
            'quantity' => $quantity,
            'unit' => 'ตัว',
            'unit_price' => 100,
        ]);

        return $po->fresh('items');
    }

    private function receipt(PurchaseOrder $po, array $rows, array $attributes = []): GoodsReceipt
    {
        $gr = GoodsReceipt::create(array_merge([
            'reference_no' => 'GR-GL-' . uniqid(),
            'purchase_order_id' => $po->id,
            'receipt_date' => now()->toDateString(),
            'status' => 'draft',
            'parent_id' => 1,
            'created_by' => 1,
        ], $attributes));
        foreach ($rows as $row) {
            GoodsReceiptItem::forceCreate(array_merge([
                'goods_receipt_id' => $gr->id,
                'purchase_order_item_id' => $po->items->first()->id,
                'stock_item_id' => $po->items->first()->stock_item_id,
                'item_name' => 'Shirt',
                'unit' => 'ตัว',
                'order_quantity' => $po->items->first()->quantity,
                'unit_price' => 100,
            ], $row));
        }

        return $gr->fresh('items');
    }

    private function assertBlocked(callable $action): void
    {
        try {
            $action();
        } catch (InvalidArgumentException $e) {
            $this->addToAssertionCount(1);

            return;
        }
        $this->fail('Expected the action to be blocked');
    }

    private function png(): string
    {
        return 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1a\n" . uniqid());
    }

    // ---- C1 ----

    public function test_c1_editing_an_approved_requisition_requires_new_approval_and_it_cannot_be_deleted(): void
    {
        $item = $this->item(100, $this->warehouse()->id);
        $req = $this->requisition($item, 2, [
            'head_approved_by' => 1, 'head_approved_at' => now(), 'head_signature' => 'x.png',
            'approved_by' => 1, 'approved_at' => now(),
        ]);
        $editor = $this->user(['edit stock requisition', 'delete stock requisition', 'manage stock requisition']);

        $this->actingAs($editor)->delete(route('stock-requisition.destroy', encrypt($req->id)));
        $this->assertNotNull(StockRequisition::find($req->id));

        $response = $this->actingAs($editor)->put(route('stock-requisition.update', encrypt($req->id)), [
            'requester_id' => $req->requester_id,
            'requester_name' => 'GL',
            'purpose' => 'operational',
            'warehouse_id' => $item->warehouse_id,
            'requisition_date' => now()->toDateString(),
            'items' => [['stock_item_id' => $item->id, 'quantity' => 50]],
        ]);
        $response->assertSessionMissing('error');

        $req->refresh();
        $this->assertSame(50, (int) $req->items()->sum('quantity'));
        $this->assertSame('submitted', $req->status);
        $this->assertNull($req->head_approved_by);
        $this->assertNull($req->head_signature);
        $this->assertNull($req->approved_by);
        $this->assertBlocked(fn () => app(StockRequisitionE2eService::class)->disburse($req, $editor->id));
    }

    // ---- C3, M13, M14 ----

    public function test_c3_receipts_cannot_exceed_the_purchase_order(): void
    {
        $item = $this->item(0);
        $po = $this->purchaseOrder($item, 10);
        $service = app(GoodsReceiptService::class);

        $first = $this->receipt($po, [['received_quantity' => 6]]);
        $second = $this->receipt($po, [['received_quantity' => 6]]);
        $service->confirmReceipt($first, 1);
        $this->assertBlocked(fn () => $service->confirmReceipt($second, 1));

        $this->assertBlocked(fn () => $service->confirmReceipt($this->receipt($po, [['received_quantity' => 3], ['received_quantity' => 3]]), 1));
        $this->assertBlocked(fn () => $service->confirmReceipt($this->receipt($po, [['received_quantity' => 1, 'purchase_order_item_id' => null]]), 1));
        $this->assertBlocked(fn () => $service->confirmReceipt($this->receipt($po, [['received_quantity' => 1, 'stock_item_id' => $this->item(0)->id]]), 1));
        $this->assertBlocked(fn () => $service->confirmReceipt($this->receipt($po, [['received_quantity' => 3, 'quarantine_qty' => 2]]), 1));
        $this->assertSame(6, $this->qty($item));

        $service->confirmReceipt($this->receipt($po, [['received_quantity' => 4]]), 1);
        $this->assertSame('closed', $po->fresh()->status);
        $this->assertBlocked(fn () => $service->confirmReceipt($this->receipt($po, [['received_quantity' => 1]]), 1));
    }

    public function test_m14_claim_is_resolved_only_when_every_claimed_unit_is_replaced(): void
    {
        $po = $this->purchaseOrder($this->item(0), 10);
        $service = app(GoodsReceiptService::class);
        $parent = $service->confirmReceipt($this->receipt($po, [['received_quantity' => 6, 'claim_qty' => 4]]), 1);
        $parent->forceFill(['vendor_replacement_status' => 'vendor_reshipped'])->save();

        $service->confirmReceipt($this->receipt($po, [['received_quantity' => 1]], ['parent_gr_id' => $parent->id]), 1);
        $this->assertSame('vendor_reshipped', $parent->fresh()->vendor_replacement_status);
        $service->confirmReceipt($this->receipt($po, [['received_quantity' => 3]], ['parent_gr_id' => $parent->id]), 1);
        $this->assertSame('resolved', $parent->fresh()->vendor_replacement_status);
    }

    // ---- C5, M10, M11, M20 ----

    public function test_c5_movements_before_counting_are_not_treated_as_variance(): void
    {
        $warehouse = $this->warehouse();
        $item = $this->item(10, $warehouse->id);
        $service = app(StockCountService::class);
        $count = $service->createCount($warehouse->id, null, 100, 1, 100);

        app(StockMovementService::class)->issue($item->id, 3, 'ระหว่างรอนับ', 1, 100);
        $counted = $service->recordCount($count, [$count->items->first()->id => ['counted_qty' => 7]], 200);
        $this->assertSame(0, (int) $counted->items->first()->diff_qty);

        app(StockMovementService::class)->receive($item->id, 5, 'หลังนับ', 1, 100);
        $this->assertSame('verified', $service->verify($counted, 300)->status);
        $this->assertSame(12, $this->qty($item));
    }

    public function test_m10_m11_m20_hold_returns_to_verification_cancel_unfreezes_and_items_can_be_selected(): void
    {
        $warehouse = $this->warehouse();
        $item = $this->item(10, $warehouse->id);
        $this->item(5, $warehouse->id);
        $service = app(StockCountService::class);
        $count = $service->createCount($warehouse->id, null, 100, 1, 100, true, [$item->id]);
        $this->assertSame([$item->id], $count->items->pluck('stock_item_id')->all());

        $counted = $service->recordCount($count, [$count->items->first()->id => ['counted_qty' => 8]], 200);
        $resumed = $service->resumeFromHold($service->holdAdjustment($counted, 300, 'ตรวจเพิ่ม'), 300, 'verified_pending_approval');
        $this->assertSame('counted', $resumed->status);

        $movements = app(StockMovementService::class);
        $this->assertBlocked(fn () => $movements->issue($item->id, 1, null, 1, 100));
        $this->actingAs($this->user(['verify stock count']))
            ->post(route('stock-count.cancel', $count->id), ['cancel_reason' => 'เปิดผิดคลัง'])
            ->assertSessionHas('success');
        $this->assertSame('cancelled', StockCount::find($count->id)->status);
        $movements->issue($item->id, 1, null, 1, 100);
        $this->assertSame(9, $this->qty($item));
    }

    // ---- H1, H2, M6 ----

    public function test_h1_reissue_moves_stock_and_restores_the_charge(): void
    {
        $item = $this->item(100);
        $flow = app(StockRequisitionE2eService::class);
        $req = $this->requisition($item, 5);
        $issued = $flow->disburse($req, 900);
        $reported = $flow->reportDiscrepancy($issued, (int) $req->requester_id, 'short', [$req->items->first()->id => 3], 'ขาด 2');
        $this->assertSame(750.0, $reported->chargeableAmount());

        $fixed = $flow->resolveDiscrepancy($reported, 900, 'reissue');
        $this->assertSame(93, $this->qty($item));
        $this->assertSame('disbursed', $fixed->status);

        $done = $flow->confirmReceipt($fixed, (int) $req->requester_id);
        $this->assertSame('completed', $done->status);
        $this->assertSame(1250.0, $done->chargeableAmount());
    }

    public function test_h1_reissue_without_a_shortage_quantity_is_blocked(): void
    {
        $flow = app(StockRequisitionE2eService::class);
        $req = $this->requisition($this->item(), 5);
        $reported = $flow->reportDiscrepancy($flow->disburse($req, 900), (int) $req->requester_id, 'wrong_item', [], 'ผิดไซซ์');
        $this->assertBlocked(fn () => $flow->resolveDiscrepancy($reported, 900, 'reissue'));
    }

    public function test_h1_m6_shortage_pr_is_created_once_and_the_remainder_stays_issuable(): void
    {
        $item = $this->item(100);
        $flow = app(StockRequisitionE2eService::class);
        $req = $this->requisition($item, 5);
        $reported = $flow->reportDiscrepancy($flow->disburse($req, 900), (int) $req->requester_id, 'short', [$req->items->first()->id => 3], 'ขาด 2');
        $fixed = $flow->resolveDiscrepancy($reported, 900, 'shortage_pr');

        $this->assertSame('partially_disbursed', $fixed->status);
        $this->assertSame(1, PurchaseRequest::where('stock_requisition_id', $req->id)->count());
        $this->assertBlocked(fn () => $flow->createShortagePrFromRequisition($fixed, 900));

        $rest = $flow->disburse($fixed, 900);
        $this->assertSame(93, $this->qty($item));
        $this->assertSame('completed', $flow->confirmReceipt($rest, (int) $req->requester_id)->status);
    }

    public function test_h2_partial_receipt_keeps_the_requisition_open(): void
    {
        $item = $this->item(100);
        $flow = app(StockRequisitionE2eService::class);
        $req = $this->requisition($item, 5, ['allow_partial_issue' => true]);
        $lineId = $req->items->first()->id;

        $received = $flow->confirmReceipt($flow->disburse($req, 900, [$lineId => 2]), (int) $req->requester_id);
        $this->assertSame('partially_disbursed', $received->status);
        $this->assertFalse($received->awaitsReceiptConfirmation());
        $this->assertBlocked(fn () => $flow->confirmReceipt($received, (int) $req->requester_id));

        $rest = $flow->disburse($received, 900);
        $this->assertTrue($rest->awaitsReceiptConfirmation());
        $done = $flow->confirmReceipt($rest, (int) $req->requester_id);
        $this->assertSame('completed', $done->status);
        $this->assertSame(1250.0, $done->chargeableAmount());
    }

    public function test_h2_partial_issue_needs_the_option_even_when_a_line_is_zero(): void
    {
        $flow = app(StockRequisitionE2eService::class);
        $req = $this->requisition($this->item(), 5);
        $second = $this->item();
        $line = StockRequisitionItem::create(['stock_requisition_id' => $req->id, 'stock_item_id' => $second->id, 'quantity' => 1, 'unit' => 'ตัว', 'unit_price' => 250]);
        $this->assertBlocked(fn () => $flow->disburse($req->fresh('items'), 900, [$req->items->first()->id => 5, $line->id => 0]));
        $this->assertSame(100, $this->qty($second));
    }

    // ---- H3, M15 ----

    public function test_h3_emergency_order_stays_open_and_unpaid_until_approved(): void
    {
        $item = $this->item(0);
        $po = $this->purchaseOrder($item, 4, ['status' => 'emergency_pending_approval']);
        $po->forceFill(['is_emergency' => true])->save();
        $gr = app(GoodsReceiptService::class)->confirmReceipt($this->receipt($po, [['received_quantity' => 4]]), 1);
        $this->assertSame('emergency_pending_approval', $po->fresh()->status);

        $finance = app(FinanceThreeWayMatchService::class);
        $matched = $finance->verifyMatch($gr, ['invoice_no' => 'INV-GL', 'invoice_amount' => $finance->calculateAcceptedAmount($gr)], 1);
        $proof = UploadedFile::fake()->create('slip.pdf', 10);
        $this->assertBlocked(fn () => $finance->confirmPayment($matched, $proof, null, 1));

        $this->actingAs($this->user(['approve emergency purchase order']))
            ->post(route('purchase-order.approve-emergency', encrypt($po->id)))
            ->assertSessionHas('success');
        $this->assertSame('closed', $po->fresh()->status);

        $this->assertBlocked(fn () => $finance->confirmPayment($matched->fresh(), null, null, 1));
        $this->assertSame('paid', $finance->confirmPayment($matched->fresh(), $proof, null, 1)->payment_status);
    }

    public function test_emergency_order_can_be_rejected_edited_and_resubmitted(): void
    {
        $maker = $this->user(['edit purchase order', 'approve emergency purchase order']);
        $po = $this->purchaseOrder($this->item(0), 4, ['status' => 'emergency_pending_approval', 'created_by' => $maker->id]);
        $po->forceFill(['is_emergency' => true])->save();
        $url = route('purchase-order.reject', encrypt($po->id));

        $this->actingAs($this->user(['edit purchase order']))->post($url, ['reject_reason' => 'x'])->assertSessionHas('error');
        $this->actingAs($maker)->post($url, ['reject_reason' => 'x'])->assertSessionHas('error');
        $approver = $this->user(['approve emergency purchase order']);
        $this->actingAs($approver)->post($url)->assertSessionHas('error');
        $this->assertSame('emergency_pending_approval', $po->fresh()->status);

        $this->actingAs($approver)->post($url, ['reject_reason' => 'ราคาสูง'])->assertSessionHas('success');
        $this->assertSame('rejected', $po->fresh()->status);
        $this->assertSame('ราคาสูง', $po->fresh()->reject_reason);
        $this->assertSame((int) $po->id, UserNotification::where('user_id', $maker->id)->where('type', 'warehouse')->sole()->related_id);
        $this->actingAs($approver)->post(route('purchase-order.approve-emergency', encrypt($po->id)))->assertSessionHas('error');
        $this->assertBlocked(fn () => app(GoodsReceiptService::class)->confirmFromPurchaseOrder($po, 1));

        $this->actingAs($maker)->post(route('purchase-order.revise', $po->id))->assertSessionHas('success');
        $this->assertSame('draft', $po->fresh()->status);
        $this->actingAs($maker)->post(route('purchase-order.submit', encrypt($po->id)))->assertSessionHas('success');
        $this->assertSame('emergency_pending_approval', $po->fresh()->status);
    }

    public function test_rejected_emergency_order_with_receipt_stays_unpaid_and_unedited_until_approved(): void
    {
        $po = $this->purchaseOrder($this->item(0), 4, ['status' => 'emergency_pending_approval']);
        $po->forceFill(['is_emergency' => true])->save();
        $gr = app(GoodsReceiptService::class)->confirmReceipt($this->receipt($po, [['received_quantity' => 4]]), 1);
        $finance = app(FinanceThreeWayMatchService::class);
        $matched = $finance->verifyMatch($gr, ['invoice_no' => 'INV-REJ', 'invoice_amount' => $finance->calculateAcceptedAmount($gr)], 1);
        $proof = UploadedFile::fake()->create('slip.pdf', 10);

        $approver = $this->user(['approve emergency purchase order']);
        $this->actingAs($approver)->post(route('purchase-order.reject', encrypt($po->id)), ['reject_reason' => 'x'])->assertSessionHas('success');
        $this->assertBlocked(fn () => $finance->confirmPayment($matched, $proof, null, 1));

        $this->actingAs($this->user(['edit purchase order']))->post(route('purchase-order.revise', $po->id))->assertSessionHas('success');
        $this->assertSame('emergency_pending_approval', $po->fresh()->status);

        $this->actingAs($approver)->post(route('purchase-order.approve-emergency', encrypt($po->id)))->assertSessionHas('success');
        $this->assertSame('closed', $po->fresh()->status);
        $this->assertSame('paid', $finance->confirmPayment($matched->fresh(), $proof, null, 1)->payment_status);
    }

    public function test_m15_reused_invoice_number_of_the_same_vendor_is_reported(): void
    {
        $finance = app(FinanceThreeWayMatchService::class);
        $first = $this->receipt($this->purchaseOrder($this->item(0)), [['received_quantity' => 1]], ['invoice_no' => 'INV-DUP', 'status' => 'received']);
        $second = $this->receipt($this->purchaseOrder($this->item(0)), [['received_quantity' => 1]], ['invoice_no' => 'INV-DUP', 'status' => 'received']);
        $this->assertSame([$first->reference_no], $finance->duplicateInvoiceReceipts($second));
    }

    // ---- H4, L8 ----

    public function test_h4_requester_receives_an_in_app_notification(): void
    {
        $req = $this->requisition($this->item(), 1);
        app(StockRequisitionE2eService::class)->disburse($req, 900);
        $note = UserNotification::where('user_id', $req->requester_id)->where('type', 'warehouse')->sole();
        $this->assertSame((int) $req->id, $note->related_id);
        $this->actingAs(User::find($req->requester_id));
        $this->assertSame(1, app(\App\Services\Marketing\UserNotificationService::class)->unreadCountForUser(User::find($req->requester_id)));
    }

    public function test_l8_low_stock_alert_closes_after_restock(): void
    {
        $item = $this->item(1);
        $item->forceFill(['min_stock' => 5])->save();
        $service = app(WarehouseDashboardService::class);
        $service->scanLowStockItems(1);
        $this->assertSame('open', StockLowAlert::where('stock_item_id', $item->id)->sole()->status);
        $item->forceFill(['quantity' => 20])->save();
        $service->scanLowStockItems(1);
        $this->assertSame('restocked', StockLowAlert::where('stock_item_id', $item->id)->sole()->status);
    }

    // ---- H5 ----

    public function test_h5_asset_transfer_checks_permission_and_separates_sender_and_receiver(): void
    {
        $register = UnitAssetRegister::query()->create(['parent_id' => 1, 'company_name' => 'GL', 'unit_name' => 'GL', 'check_date' => now()]);
        $sender = $this->user(['edit unit asset register', 'manage stock']);
        $data = ['destination_type' => 'warehouse', 'scheduled_date' => now()->toDateString()];

        $this->actingAs($this->user())->post(route('unit-asset-register.transfer-request', $register->id), $data)->assertSessionHas('error');
        $this->assertSame(0, AssetTransfer::where('unit_asset_register_id', $register->id)->count());

        $this->actingAs($sender)->post(route('unit-asset-register.transfer-request', $register->id), ['destination_type' => 'site', 'to_client_location_id' => 999999999])->assertSessionHasErrors('to_client_location_id');
        $this->actingAs($sender)->post(route('unit-asset-register.transfer-request', $register->id), $data)->assertSessionHas('success');
        $transfer = AssetTransfer::where('unit_asset_register_id', $register->id)->sole();
        $this->actingAs($sender)->post(route('asset-transfer.handover', $transfer->id), ['serial_numbers' => 'SN1', 'condition_notes' => 'ดี'])->assertSessionHas('success');

        $receive = ['is_matched' => 1, 'warehouse_condition' => 'available'];
        $this->actingAs($sender)->post(route('asset-transfer.verify-receive', $transfer->id), $receive)->assertSessionHas('error');
        $this->actingAs($this->user())->post(route('asset-transfer.verify-receive', $transfer->id), $receive)->assertSessionHas('error');
        $this->assertSame('handed_over', $transfer->fresh()->status);
        $this->actingAs($this->user(['manage stock']))->post(route('asset-transfer.verify-receive', $transfer->id), $receive)->assertSessionHas('success');
        $this->assertSame('completed', $transfer->fresh()->status);
    }

    // ---- H6, H7, H8, M18 ----

    public function test_h6_only_an_approver_can_sign_the_purchase_request_approval(): void
    {
        $maker = $this->user();
        $pr = new PurchaseRequest();
        $pr->forceFill(['document_no' => 'PR-GL-' . uniqid(), 'reference_no' => 'PR-GL-' . uniqid(), 'department' => 'คลัง', 'requester_id' => $maker->id, 'requester_name' => 'GL', 'request_date' => now(), 'status' => 'pending', 'parent_id' => 1, 'created_by' => $maker->id])->save();
        $url = route('purchase-request.signatures', encrypt($pr->id));

        $this->actingAs($this->user(['edit purchase request']))->post($url, ['signature_approver' => $this->png()])->assertSessionHas('error');
        $this->assertNull($pr->fresh()->approver_signature);
        $this->actingAs($this->user(['approve purchase request']))->post($url, ['signature_approver' => $this->png()])->assertSessionHas('success');
        $this->assertNotNull($pr->fresh()->approver_signature);
        $this->assertSame('pending', $pr->fresh()->status);
    }

    public function test_h7_m18_requisition_tiers_need_signatures_from_two_people(): void
    {
        $item = $this->item();
        $req = $this->requisition($item, 100, ['status' => 'submitted']);
        $both = $this->user(['approve stock requisition', 'executive approve stock requisition']);

        $this->actingAs($both)->post(route('stock-requisition.head-approve', $req->id))->assertSessionHas('error');
        $this->actingAs($both)->post(route('stock-requisition.head-approve', $req->id), ['signature_head' => $this->png()])->assertSessionHas('success');
        $this->assertSame('pending_executive_approval', $req->fresh()->status);
        Storage::disk('public')->assertExists($req->fresh()->head_signature);

        $this->actingAs($both)->post(route('stock-requisition.executive-approve', $req->id), ['signature_executive' => $this->png()])->assertSessionHas('error');
        $this->assertSame('pending_executive_approval', $req->fresh()->status);
        $this->actingAs($this->user(['executive approve stock requisition']))
            ->post(route('stock-requisition.executive-approve', $req->id), ['signature_executive' => $this->png()])->assertSessionHas('success');
        $this->assertSame('approved', $req->fresh()->status);
    }

    public function test_h8_executive_signature_is_separate_from_the_head_signature(): void
    {
        $po = $this->purchaseOrder($this->item(), 1, ['status' => 'pending']);
        $url = route('purchase-order.signatures', encrypt($po->id));
        $this->actingAs($this->user(['approve purchase order']))->post($url, ['signature_order_approver' => $this->png()])->assertSessionHas('success');
        $head = $po->fresh();
        $this->assertSame('pending_executive_approval', $head->status);

        $executive = $this->user(['executive approve purchase order']);
        $this->actingAs($executive)->post($url, [])->assertSessionHas('error');
        $this->actingAs($executive)->post(route('purchase-order.executive-approve', $po->id))->assertSessionHas('error');
        $this->assertSame('pending_executive_approval', $po->fresh()->status);

        $this->actingAs($executive)->post($url, ['signature_order_approver' => $this->png()])->assertSessionHas('success');
        $done = $po->fresh();
        $this->assertSame('submitted', $done->status);
        $this->assertNotSame($done->head_approver_signature, $done->executive_approver_signature);
        Storage::disk('public')->assertExists($done->head_approver_signature);
        Storage::disk('public')->assertExists($done->executive_approver_signature);
    }

    // ---- H9, H10 ----

    public function test_h9_stock_edit_ignores_quantity(): void
    {
        $item = $this->item(10, $this->warehouse()->id);
        $data = [
            'name' => 'Renamed',
            'category_id' => \App\Models\StockCategory::forceCreate(['name' => 'GL', 'parent_id' => 1])->id,
            'type' => 'consumable',
            'warehouse_id' => $item->warehouse_id,
            'quantity' => 999,
            'unit_price' => 100,
        ];
        $editor = $this->user(['edit stock', 'view stock cost price']);
        $this->actingAs($editor)->put(route('stock.update', encrypt($item->id)), ['warehouse_id' => $this->warehouse()->id] + $data)->assertSessionHas('error');
        $this->actingAs($editor)->put(route('stock.update', encrypt($item->id)), $data)->assertSessionMissing('error');
        $this->assertSame('Renamed', $item->fresh()->name);
        $this->assertSame(10, $this->qty($item));
    }

    public function test_h10_frozen_or_buyback_movements_cannot_be_changed(): void
    {
        $warehouse = $this->warehouse();
        $item = $this->item(10, $warehouse->id);
        $service = app(StockMovementService::class);
        $service->receive($item->id, 5, 'รับเอง', 1, 1);
        $movement = StockMovement::where('stock_item_id', $item->id)->latest('id')->first();
        app(StockCountService::class)->createCount($warehouse->id, null, 100, 1, 100, true);

        $this->assertBlocked(fn () => $service->deleteManualMovement($movement->id, 1));
        $this->assertSame(15, $this->qty($item));
        $movement->reference_type = 'uniform_return';
        $this->assertFalse($service->isManualEditable($movement));
    }

    // ---- H11, H12, H15, M17, M19 ----

    private function buyback(StockItem $item, User $guard, int $proposer, int $quantity = 2)
    {
        return app(UniformReturnService::class)->submitBuybackRequest([
            'guard_user_id' => $guard->id,
            'stock_item_id' => $item->id,
            'quantity' => $quantity,
            'refund_rate' => 0.5,
            'condition_status' => 'usable',
        ], 1, $proposer);
    }

    public function test_h15_agreement_needs_the_owner_or_evidence_from_someone_else(): void
    {
        $guard = $this->user();
        $service = app(UniformReturnService::class);
        $proof = UploadedFile::fake()->create('consent.pdf', 10);

        $own = $service->recordEmployeeAgreement($this->buyback($this->item(), $guard, 10), true, null, $guard->id);
        $this->assertSame($guard->id, (int) $own->employee_agreed_by);

        $return = $this->buyback($this->item(), $guard, 10);
        $this->assertBlocked(fn () => $service->recordEmployeeAgreement($return, true, null, 10, $proof));
        $this->assertBlocked(fn () => $service->recordEmployeeAgreement($return, true, null, 11));
        $proxy = $service->recordEmployeeAgreement($return, true, null, 11, $proof);
        $this->assertSame(11, (int) $proxy->employee_agreed_by);
        Storage::disk('public')->assertExists($proxy->employee_agreement_proof);
    }

    public function test_h12_changed_rate_goes_back_to_the_employee(): void
    {
        $guard = $this->user();
        $service = app(UniformReturnService::class);
        $agreed = $service->recordEmployeeAgreement($this->buyback($this->item(), $guard, 10), true, null, $guard->id);
        $changed = $service->approveBuyback($agreed, 20, 0.3);
        $this->assertSame('pending', $changed->approval_status);
        $this->assertNull($changed->employee_agreed);
        $this->assertSame(150.0, (float) $changed->refund_amount);
    }

    public function test_h11_m19_corrected_quantity_needs_new_agreement_and_payout_must_match(): void
    {
        $guard = $this->user();
        $service = app(UniformReturnService::class);
        $agreed = $service->recordEmployeeAgreement($this->buyback($this->item(), $guard, 10), true, null, $guard->id);
        $resubmitted = $service->resubmitBuyback($service->sendBackBuyback($agreed, 20, 'นับได้ 1'), ['quantity' => 1]);
        $this->assertSame(1, (int) $resubmitted->quantity);
        $this->assertSame(125.0, (float) $resubmitted->refund_amount);
        $this->assertNull($resubmitted->employee_agreed);

        $approved = $service->approveBuyback($service->recordEmployeeAgreement($resubmitted, true, null, $guard->id), 20);
        $intaken = $service->warehouseIntake($approved, 30);
        $proof = UploadedFile::fake()->create('slip.pdf', 10);
        $this->assertBlocked(fn () => $service->processFinancePayout($intaken, 'paid', 'โอน', null, 40, false, 125.0));
        $this->assertBlocked(fn () => $service->processFinancePayout($intaken, 'paid', 'โอน', $proof, 40, false, 100.0));
        $paid = $service->processFinancePayout($intaken, 'paid', 'โอน', $proof, 40, false, 125.0);
        $this->assertSame(125.0, (float) $paid->finance_paid_amount);
    }

    public function test_m17_buyback_cannot_exceed_what_the_employee_was_issued(): void
    {
        $item = $this->item();
        $req = app(StockRequisitionE2eService::class)->disburse($this->requisition($item, 3), 900);
        $owner = User::find($req->requester_id);

        $this->buyback($item, $owner, 10, 2);
        $this->assertBlocked(fn () => $this->buyback($item, $owner, 10, 2));
        $this->buyback($item, $owner, 10, 1);
        $this->assertBlocked(fn () => app(UniformReturnService::class)->submitBuybackRequest([
            'guard_user_id' => $this->user()->id, 'stock_item_id' => $item->id, 'quantity' => 1, 'source_requisition_id' => $req->id,
        ], 1, 10));
    }

    // ---- H13, M4 ----

    public function test_h13_manager_api_uses_permissions_not_user_type(): void
    {
        $req = $this->requisition($this->item(), 1);
        \Laravel\Sanctum\Sanctum::actingAs($this->user([], 'manager'));
        $this->postJson("/api/stock-requisition/manager/{$req->id}/disburse")->assertStatus(403);
        $this->postJson("/api/stock-requisition/manager/{$req->id}/upload-signed")->assertStatus(403);
        $this->assertSame('approved', $req->fresh()->status);
    }

    // ---- M23 ----

    public function test_m23_mobile_uses_the_same_permissions_as_the_web(): void
    {
        $as = fn (User $user) => \Laravel\Sanctum\Sanctum::actingAs($user);
        $item = $this->item();
        $waiting = $this->requisition($item, 1, ['status' => 'submitted']);
        $approved = $this->requisition($item, 1);
        $url = '/api/stock-requisition/manager/';

        $as($this->user([], 'manager'));
        $this->getJson($url . 'list')->assertStatus(403);
        $this->getJson($url . $waiting->id)->assertStatus(403);

        $as($this->user(['manage stock requisition'], 'Operations'));
        $this->getJson($url . 'list')->assertOk();
        $this->getJson($url . $waiting->id)->assertOk()->assertJsonPath('data.can_approve', false);
        $this->getJson($url . $approved->id)->assertOk()->assertJsonPath('data.can_disburse', false);
        $this->postJson($url . $approved->id . '/disburse')->assertStatus(403);

        $head = $this->user(['manage stock requisition', 'approve stock requisition'], 'Warehouse Head');
        $as($head);
        $this->getJson($url . $waiting->id)->assertOk()->assertJsonPath('data.can_approve', true);
        $own = $this->requisition($item, 1, ['status' => 'submitted', 'requester_id' => $head->id]);
        $this->getJson($url . $own->id)->assertOk()->assertJsonPath('data.can_approve', false);

        $as($this->user(['manage stock requisition', 'disburse stock requisition'], 'Resource'));
        $this->getJson($url . $approved->id)->assertOk()->assertJsonPath('data.can_disburse', true);
        $this->postJson($url . $approved->id . '/disburse')->assertOk()
            ->assertJsonPath('data.can_confirm_receipt', false);
        $this->postJson($url . $approved->id . '/confirm-receipt')->assertStatus(403);

        $outsider = $this->user(['manage stock requisition'], 'Operations');
        $outsider->forceFill(['parent_id' => 987654])->save();
        $as($outsider);
        $this->getJson($url . $approved->id)->assertStatus(404);
        $this->postJson($url . $approved->id . '/confirm-receipt')->assertStatus(403);
    }

    public function test_m23_guard_only_reaches_own_requisitions_on_the_manager_api(): void
    {
        $guard = $this->user(['manage stock requisition'], 'security guard');
        $item = $this->item();
        $other = $this->requisition($item, 1, ['status' => 'disbursed']);
        $own = $this->requisition($item, 1, ['requester_id' => $guard->id]);
        \Laravel\Sanctum\Sanctum::actingAs($guard);

        $list = $this->getJson('/api/stock-requisition/manager/list?per_page=100')->assertOk();
        $this->assertSame([$own->id], array_column($list->json('data'), 'id'));
        $this->getJson("/api/stock-requisition/manager/{$other->id}")->assertStatus(404);
        $this->postJson("/api/stock-requisition/{$other->id}/confirm-receipt")->assertStatus(403);
    }

    // ---- M7, M8, M16 ----

    public function test_m7_m8_dashboard_shows_only_queues_the_user_can_work_on(): void
    {
        $warehouse = $this->warehouse();
        $this->item(1, $warehouse->id);
        app(StockCountService::class)->createCount($warehouse->id, null, null, 1, 100);
        $this->purchaseOrder($this->item());
        $service = app(WarehouseDashboardService::class);

        $requester = $service->getDashboardData($this->user(['create stock requisition'], 'security guard'), 1);
        $this->assertSame(0, $requester['kpis']['pending_procurement']);
        $this->assertSame(0, $requester['kpis']['pending_stock_counts']);

        $approver = $this->user(['approve stock count']);
        $this->assertGreaterThan(0, $service->getDashboardData($approver, 1)['kpis']['pending_stock_counts']);
        $this->actingAs($approver)->get(route('warehouse.dashboard'))->assertOk();
    }

    public function test_m16_running_number_does_not_repeat_after_a_deletion(): void
    {
        $first = PurchaseOrder::generateReferenceNo(1);
        $po = $this->purchaseOrder($this->item(), 1, ['reference_no' => $first]);
        $second = PurchaseOrder::generateReferenceNo(1);
        $this->purchaseOrder($this->item(), 1, ['reference_no' => $second]);
        $po->items()->delete();
        $po->delete();
        $this->assertNotContains(PurchaseOrder::generateReferenceNo(1), [$first, $second]);
    }

    // ---- M1, M3, M4, M9 ----

    public function test_m3_mobile_report_stores_received_quantities(): void
    {
        $req = app(StockRequisitionE2eService::class)->disburse($this->requisition($this->item(), 5), 900);
        $line = $req->items->first();
        \Laravel\Sanctum\Sanctum::actingAs(User::find($req->requester_id));
        $this->postJson("/api/stock-requisition/{$req->id}/report-discrepancy", [
            'discrepancy_type' => 'shortage',
            'discrepancy_notes' => 'ขาด 2',
            'received_qty' => [$line->id => 3],
        ])->assertOk()->assertJsonPath('data.items.0.received_qty', 3);
        $this->assertSame(2, (int) $line->fresh()->shortage_qty);
    }

    public function test_m4_mobile_requester_cannot_choose_no_charge(): void
    {
        $item = $this->item(10, $this->warehouse()->id);
        $requester = $this->user(['create stock requisition'], 'security guard');
        \Laravel\Sanctum\Sanctum::actingAs($requester);
        $this->postJson('/api/stock-requisition/submit', [
            'purpose' => 'operational',
            'warehouse_id' => $item->warehouse_id,
            'requisition_date' => now()->toDateString(),
            'billing_type' => 'no_charge',
            'is_payroll_deductible' => false,
            'items' => [['stock_item_id' => $item->id, 'quantity' => 20]],
        ])->assertSuccessful();
        $this->assertSame('chargeable', StockRequisition::where('requester_id', $requester->id)->sole()->billing_type);
    }

    public function test_m1_l7_count_page_links_open_the_related_requisition(): void
    {
        $warehouse = $this->warehouse();
        $item = $this->item(10, $warehouse->id);
        $req = app(StockRequisitionE2eService::class)->disburse($this->requisition($item, 2), 900);
        $service = app(StockCountService::class);
        $count = $service->createCount($warehouse->id, null, 100, 1, 100);
        $service->recordCount($count, [$count->items->first()->id => ['counted_qty' => 5]], 200);

        $viewer = $this->user(['manage stock', 'manage stock requisition', 'verify stock count']);
        $html = $this->actingAs($viewer)->get(route('stock-count.show', $count->id))->assertOk()->getContent();
        $this->assertSame(1, preg_match('#href="([^"]+/stock-requisition/[^"]{40,})"[^>]*>\s*' . preg_quote($req->requisition_no, '#') . '#', $html, $m));
        $this->get(html_entity_decode($m[1]))->assertOk()->assertSee($req->requisition_no);
    }

    public function test_m9_seeder_gives_each_role_its_warehouse_permissions(): void
    {
        $this->seed(\Database\Seeders\WarehousePermissionSeeder::class);
        $role = fn (string $name) => \Spatie\Permission\Models\Role::where('name', $name)->firstOrFail();
        $this->assertTrue($role('Warehouse Head')->hasPermissionTo('approve uniform buyback'));
        $this->assertTrue($role('Finance')->hasPermissionTo('verify 3way match'));
        $this->assertTrue($role('Purchasing')->hasPermissionTo('create purchase order'));
        $this->assertTrue($role('CEO')->hasPermissionTo('executive approve purchase order'));
        $this->app->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_m16_duplicate_running_number_gets_the_next_number(): void
    {
        $first = StockCount::create(['parent_id' => 1, 'count_no' => StockCount::generateCountNo(1), 'warehouse_id' => 1, 'count_date' => now(), 'status' => 'draft']);
        $second = StockCount::create(['parent_id' => 1, 'count_no' => $first->count_no, 'warehouse_id' => 1, 'count_date' => now(), 'status' => 'draft']);
        $this->assertSame((int) substr($first->count_no, -4) + 1, (int) substr($second->count_no, -4));

        // คนละองค์กรใช้เลขเดียวกันได้
        $other = StockCount::create(['parent_id' => 999999, 'count_no' => $first->count_no, 'warehouse_id' => 1, 'count_date' => now(), 'status' => 'draft']);
        $this->assertSame($first->count_no, $other->count_no);

        $this->expectException(\Illuminate\Database\QueryException::class);
        \DB::table('stock_counts')->insert(['parent_id' => 1, 'count_no' => $first->count_no, 'warehouse_id' => 1, 'count_date' => now()]);
    }

    public function test_m21_adjustment_keeps_variance_value_and_finance_records_the_reference(): void
    {
        $warehouse = $this->warehouse();
        $short = $this->item(10, $warehouse->id);
        $over = $this->item(5, $warehouse->id);
        $service = app(StockCountService::class);
        $count = $service->createCount($warehouse->id, null, null, 1, 100);
        $lines = $count->items->keyBy('stock_item_id');
        $this->actingAs($this->user(['count stock']))->post(route('stock-count.count', $count->id), ['items' => [
            $lines[$short->id]->id => ['counted_qty' => 7, 'lot_no' => 'LOT-A'],
            $lines[$over->id]->id => ['counted_qty' => 6],
        ]])->assertSessionHas('success');
        $service->verifyStep2($count->fresh(), 300);

        $finance = $this->user(['verify 3way match']);
        $url = route('stock-count.accounting', $count->id);
        $this->actingAs($finance)->post($url, ['accounting_ref' => 'JV-1'])->assertSessionHas('error');

        $service->approveAdjustment($count->fresh(), 400);
        $short->fresh()->update(['unit_price' => 999]);
        $lines = $count->fresh('items')->items->keyBy('stock_item_id');
        $this->assertSame('-300.00', $lines[$short->id]->variance_value);
        $this->assertSame('100.00', $lines[$over->id]->variance_value);
        $this->assertSame('LOT-A', $lines[$short->id]->lot_no);

        $counter = $this->user(['count stock']);
        $this->actingAs($counter)->get(route('stock-count.show', $count->id))->assertOk()->assertDontSee('-200.00');
        $this->actingAs($counter)->post($url, ['accounting_ref' => 'JV-1'])->assertSessionHas('error');
        $this->actingAs($finance)->get(route('stock-count.index'))->assertOk()->assertSee('รอบันทึกบัญชี');
        $this->actingAs($finance)->get(route('stock-count.show', $count->id))->assertOk()->assertSee('-200.00')->assertSee('LOT-A');
        $this->actingAs($finance)->post($url, [])->assertSessionHasErrors('accounting_ref');
        $this->actingAs($finance)->post($url, ['accounting_ref' => 'JV-1'])->assertSessionHas('success');
        $this->actingAs($finance)->post($url, ['accounting_ref' => 'JV-2'])->assertSessionHas('error');
        $this->assertSame('JV-1', $count->fresh()->accounting_ref);
        $this->assertSame((int) $finance->id, (int) $count->fresh()->accounting_recorded_by);
    }

    public function test_l3_l4_messages_and_labels_follow_the_selected_language(): void
    {
        $req = $this->requisition($this->item(), 1, ['status' => 'submitted']);
        $english = $this->user(['approve stock requisition', 'manage stock requisition']);
        $english->forceFill(['lang' => 'english'])->save();
        $page = $this->actingAs($english)->get(route('stock-requisition.show', encrypt($req->id)))->assertOk();
        $page->assertDontSee(StockRequisition::$statuses['submitted']);

        \Laravel\Sanctum\Sanctum::actingAs(User::find($req->requester_id));
        $path = "/api/stock-requisition/{$req->id}/confirm-receipt";
        $this->postJson($path, [], ['X-App-Lang' => 'en'])
            ->assertJsonPath('message', 'You can confirm receipt only after the items have been issued.');
        $this->postJson($path, [], ['X-App-Lang' => 'th'])
            ->assertJsonPath('message', 'สามารถยืนยันรับสินค้าได้เฉพาะใบเบิกที่จ่ายสินค้าแล้วเท่านั้น');
    }

    public function test_buyback_records_stay_private_to_the_employee_and_authorised_staff(): void
    {
        $requester = $this->user(['manage stock requisition', 'create stock requisition']);
        $other = $this->user(['manage stock requisition']);
        $warehouse = $this->user(['manage stock']);
        $own = $this->buyback($this->item(), $requester, (int) $warehouse->id);
        $foreign = $this->buyback($this->item(), $other, (int) $warehouse->id);

        $this->actingAs($requester)->get(route('uniform-return.index'))->assertOk()
            ->assertSee(route('uniform-return.show', $own->id))
            ->assertDontSee(route('uniform-return.show', $foreign->id));
        $this->actingAs($requester)->get(route('uniform-return.show', $own->id))->assertOk();
        $this->actingAs($requester)->get(route('uniform-return.show', $foreign->id))->assertSessionHas('error');
        $this->actingAs($requester)->get(route('uniform-return.create'))->assertSessionHas('error');
        $this->actingAs($this->user(['verify 3way match']))->get(route('uniform-return.create'))->assertSessionHas('error');
        $this->actingAs($warehouse)->get(route('uniform-return.create'))->assertOk();
        $this->actingAs($warehouse)->get(route('uniform-return.show', $foreign->id))->assertOk();
    }

    public function test_guard_dashboard_lists_only_their_own_requisitions(): void
    {
        $guard = $this->user(['manage stock requisition', 'create stock requisition'], 'security guard');
        $own = $this->requisition($this->item(), 1, ['status' => 'submitted', 'requester_id' => $guard->id]);
        $foreign = $this->requisition($this->item(), 1, ['status' => 'submitted']);

        $this->actingAs($guard)->get(route('warehouse.dashboard'))->assertOk()
            ->assertSee($own->requisition_no)
            ->assertDontSee($foreign->requisition_no);
    }
}
