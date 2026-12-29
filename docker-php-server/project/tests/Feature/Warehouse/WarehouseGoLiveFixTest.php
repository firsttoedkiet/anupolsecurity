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
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * กฎที่แก้ก่อน Go-Live ตามรายงานตรวจสอบระบบคลัง (C1, C3, C5, H1–H13, H15 และ Medium ที่เกี่ยวข้อง)
 */
class WarehouseGoLiveFixTest extends TestCase
{
    use ExplainsVariance;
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

    /** เจ้าหน้าที่คลังตรวจใบเบิกก่อนถึงหัวหน้า */
    private function staffChecked(StockRequisition $req): StockRequisition
    {
        return app(StockRequisitionE2eService::class)->staffApprove($req, $this->user(['disburse stock requisition'])->id);
    }

    /** คลังตรวจและยืนยันจำนวนตามที่ผู้เบิกแจ้ง */
    private function checkShortage(StockRequisitionE2eService $flow, StockRequisition $req, int $checker = 901): StockRequisition
    {
        return $flow->confirmDiscrepancyCheck($req, $checker, 'short', $req->items()->pluck('received_qty', 'id')->map(fn ($q) => (int) $q)->all(), 'ตรวจแล้วตามที่แจ้ง');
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
            'delivery_method' => 'office',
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
            'discrepancy_reason' => 'ตะเข็บขาด',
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
        // ข้อ 19: นับตรงทุกรายการ จบทันทีไม่ต้องรอตรวจรอบสอง
        $this->assertSame('verified', $counted->status);

        app(StockMovementService::class)->receive($item->id, 5, 'หลังนับ', 1, 100);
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
        // ข้อ 20: ระงับเฉพาะช่วงรอนับ (draft/recount) พอส่งผลนับแล้วปล่อยรับ–จ่ายได้; หากสั่งนับใหม่จะระงับอีกครั้งจนกว่าจะยกเลิก
        $service->requestRecount($resumed, 300, 'ให้นับใหม่');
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

        $this->checkShortage($flow, $reported);
        $prepared = $flow->resolveDiscrepancy($reported, 900, 'reissue');
        // Flow 01: ของทดแทนกลับไปขั้นเตรียมของ สต็อกตัดเมื่อบันทึกจัดส่งและต้องเลือกวิธีจัดส่งใหม่
        $this->assertSame([95, 'partially_disbursed', null], [$this->qty($item), $prepared->status, $prepared->delivery_method]);
        $this->assertBlocked(fn () => $flow->confirmReceipt($prepared, (int) $req->requester_id));
        $this->assertBlocked(fn () => $flow->disburse($prepared, 900));
        $fixed = $flow->disburse($prepared, 900, null, 'post');
        $this->assertSame(93, $this->qty($item));
        $this->assertSame('disbursed', $fixed->status);

        $done = $flow->confirmReceipt($fixed, (int) $req->requester_id);
        $this->assertSame('completed', $done->status);
        $this->assertSame(1250.0, $done->chargeableAmount());
    }

    public function test_r5_wrong_item_report_needs_a_quantity_so_it_can_be_reissued(): void
    {
        $flow = app(StockRequisitionE2eService::class);
        $req = $flow->disburse($this->requisition($this->item(), 5), 900);
        $line = $req->items->first()->id;
        $this->assertBlocked(fn () => $flow->reportDiscrepancy($req, (int) $req->requester_id, 'wrong_item', [], 'ผิดไซซ์'));
        $this->assertBlocked(fn () => $flow->reportDiscrepancy($req, (int) $req->requester_id, 'wrong_item', [$line => 5], 'ผิดไซซ์'));
        $reported = $flow->reportDiscrepancy($req, (int) $req->requester_id, 'wrong_item', [$line => 0], 'ผิดไซซ์');
        $this->checkShortage($flow, $reported);
        $this->assertSame('resolved', $flow->resolveDiscrepancy($reported, 900, 'reissue')->discrepancy_status);
    }

    public function test_h1_m6_shortage_pr_is_created_once_and_the_remainder_stays_issuable(): void
    {
        $item = $this->item(100);
        $flow = app(StockRequisitionE2eService::class);
        $req = $this->requisition($item, 5);
        $reported = $flow->reportDiscrepancy($flow->disburse($req, 900), (int) $req->requester_id, 'short', [$req->items->first()->id => 3], 'ขาด 2');
        $this->checkShortage($flow, $reported);
        $fixed = $flow->resolveDiscrepancy($reported, 900, 'shortage_pr');

        $this->assertSame('partially_disbursed', $fixed->status);
        $this->assertSame(1, PurchaseRequest::where('stock_requisition_id', $req->id)->count());
        $this->assertBlocked(fn () => $flow->createShortagePrFromRequisition($fixed, 900));

        $rest = $flow->disburse($fixed, 900, null, 'office');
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
        $matched = $finance->verifyMatch($gr, ['invoice_no' => 'INV-GL', 'invoice_amount' => $finance->calculateAcceptedAmount($gr), 'items_checked' => true], 1);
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
        $matched = $finance->verifyMatch($gr, ['invoice_no' => 'INV-REJ', 'invoice_amount' => $finance->calculateAcceptedAmount($gr), 'items_checked' => true], 1);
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
        $requester = User::find($req->requester_id);
        $before = app(\App\Services\Marketing\UserNotificationService::class)->unreadCountForUser($requester);
        app(StockRequisitionE2eService::class)->disburse($req, 900);
        $note = UserNotification::where('user_id', $req->requester_id)->where('type', 'warehouse')->sole();
        $this->assertSame((int) $req->id, $note->related_id);
        $this->actingAs(User::find($req->requester_id));
        $this->assertSame($before + 1, app(\App\Services\Marketing\UserNotificationService::class)->unreadCountForUser($requester));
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
        // Draw.io มีหัวหน้าคลังอนุมัติคนเดียว
        $this->assertSame('submitted', $pr->fresh()->status);
    }

    public function test_h7_m18_requisition_tiers_need_signatures_from_two_people(): void
    {
        $item = $this->item();
        $req = $this->requisition($item, 100, ['status' => 'submitted']);
        $head = $this->user(['approve stock requisition']);
        $both = $this->user(['approve stock requisition', 'executive approve stock requisition']);
        $sign = ['signature_head' => $this->png(), 'approval_note' => 'QA'];

        // ข้ามขั้นเจ้าหน้าที่คลังไม่ได้ และผู้บริหารอนุมัติแทนหัวหน้าไม่ได้
        $this->actingAs($head)->post(route('stock-requisition.head-approve', $req->id), $sign)->assertSessionHas('error');
        $this->staffChecked($req);
        session()->forget('error');
        $this->actingAs($both)->post(route('stock-requisition.head-approve', $req->id), $sign)->assertForbidden();
        $this->assertSame('submitted', $req->fresh()->status);
        $this->actingAs($head)->post(route('stock-requisition.head-approve', $req->id), $sign)->assertSessionHas('success');
        $this->assertSame('pending_executive_approval', $req->fresh()->status);
        Storage::disk('public')->assertExists($req->fresh()->head_signature);

        $this->actingAs($head)->post(route('stock-requisition.executive-approve', $req->id), ['signature_executive' => $this->png()])->assertForbidden();
        $this->assertSame('pending_executive_approval', $req->fresh()->status);
        $this->actingAs($this->user(['executive approve stock requisition']))
            ->post(route('stock-requisition.executive-approve', $req->id), ['signature_executive' => $this->png()])->assertSessionHas('success');
        $this->assertSame('approved', $req->fresh()->status);
    }

    public function test_flow01_head_records_a_reason_and_signature_then_prints_the_delivery_note(): void
    {
        $item = $this->item();
        $req = $this->requisition($item, 3, ['status' => 'submitted']);
        $head = $this->user(['approve stock requisition', 'manage stock requisition']);
        $note = route('stock-requisition.delivery-note', encrypt($req->id));

        $this->staffChecked($req);
        $this->actingAs($head)->get($note)->assertRedirect();
        $this->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->assertSee('name="approval_note"', false);

        $this->post(route('stock-requisition.head-approve', $req->id), ['signature_head' => $this->png(), 'approval_note' => 'ของเดิมชำรุด'])->assertSessionHas('success');
        $this->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->assertSee('ของเดิมชำรุด')->assertSee('/delivery-note"', false);
        $this->get(route('stock-requisition.print', encrypt($req->id)))->assertOk()->assertSee('ของเดิมชำรุด')->assertDontSee('ใบส่งมอบอุปกรณ์');

        $issued = $req->items()->first();
        $issued->forceFill(['disbursed_qty' => 2])->save();
        $req->fresh()->forceFill(['status' => 'partially_disbursed', 'disbursed_at' => now(), 'delivery_method' => 'post'])->save();
        $this->get($note)->assertOk()->assertSee('ใบส่งมอบอุปกรณ์')->assertSee('ส่งไปรษณีย์')->assertSee('<td class="sr-text-center">2</td>', false)
            ->assertSee($head->name)->assertSee($req->fresh()->head_signature);

        $this->actingAs($this->user([], 'security guard'))->get($note)->assertDontSee('ใบส่งมอบอุปกรณ์');

        $req = $req->fresh();
        $req->clearApprovals();
        $this->assertNull($req->head_approval_note);
    }

    public function test_flow01_app_approval_needs_the_staff_check_and_signing_is_optional(): void
    {
        $req = $this->requisition($this->item(), 1, ['status' => 'submitted']);
        \Laravel\Sanctum\Sanctum::actingAs($this->user(['approve stock requisition']));
        $url = "/api/stock-requisition/manager/{$req->id}/approve";

        $this->postJson($url, ['signature' => $this->png()])->assertStatus(403);
        $this->staffChecked($req);
        $this->postJson("/api/stock-requisition/manager/{$req->id}/upload-signed", ['signed_attachment' => \Illuminate\Http\UploadedFile::fake()->image('a.png')])->assertStatus(422);
        $this->assertSame('submitted', $req->fresh()->status);

        $this->postJson($url, ['signature' => $this->png(), 'approval_note' => 'QA'])->assertOk()->assertJsonPath('data.head_approval_note', 'QA');
        $this->assertSame('approved', $req->fresh()->status);
        Storage::disk('public')->assertExists($req->fresh()->head_signature);

        // ไม่ได้เซ็นและไม่มีลายเซ็นในโปรไฟล์: อนุมัติได้ เอกสารใช้ชื่อแทน
        $unsigned = $this->requisition($this->item(), 1, ['status' => 'submitted']);
        $this->staffChecked($unsigned);
        $this->postJson("/api/stock-requisition/manager/{$unsigned->id}/approve")->assertOk();
        $this->assertSame(['approved', null], [$unsigned->fresh()->status, $unsigned->fresh()->head_signature]);
    }

    public function test_wh03_3_requester_is_warned_without_seeing_the_balance(): void
    {
        $item = $this->item(2, $this->warehouse()->id);
        $payload = fn (User $u) => ['requester_id' => $u->id, 'purpose' => 'operational', 'warehouse_id' => $item->warehouse_id, 'requisition_date' => now()->toDateString(), 'delivery_method' => 'office', 'items' => [['stock_item_id' => $item->id, 'quantity' => 3, 'unit' => 'ตัว']]];
        $permissions = ['manage stock requisition', 'create stock requisition', 'edit stock requisition'];

        $op = $this->user($permissions);
        $this->actingAs($op)->post(route('stock-requisition.store'), $payload($op));
        $this->assertNull(session('error'));
        $this->assertStringContainsString($item->name, (string) session('warning'));
        $this->assertStringNotContainsString('มี 2', (string) session('warning'));

        $staff = $this->user([...$permissions, 'manage stock']);
        $this->actingAs($staff)->post(route('stock-requisition.store'), $payload($staff));
        $this->assertStringContainsString('มี 2', (string) session('warning'));
    }

    public function test_flow01_short_stock_goes_to_purchasing_before_approval(): void
    {
        $item = $this->item(2);
        $req = $this->requisition($item, 3, ['status' => 'submitted']);
        $head = $this->user(['approve stock requisition']);
        $this->staffChecked($req);
        $approve = fn (StockRequisition $r) => $this->actingAs($head)->post(route('stock-requisition.head-approve', $r->id), ['signature_head' => $this->png(), 'approval_note' => 'QA']);

        $viewer = $this->user(['approve stock requisition', 'manage stock requisition']);
        $this->actingAs($viewer)->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->assertSee('มี 2 / ขอเบิก 3');
        $approve($req)->assertSessionHas('error');
        $this->assertSame('submitted', $req->fresh()->status);

        session()->forget('error');
        $item->update(['quantity' => 3]);
        $this->actingAs($viewer)->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->assertDontSee('ของในคลังไม่พอ');
        $approve($req)->assertSessionHas('success');
        $this->assertSame('approved', $req->fresh()->status);

        $partial = $this->requisition($item, 5, ['status' => 'submitted', 'allow_partial_issue' => 1]);
        $this->staffChecked($partial);
        $approve($partial)->assertSessionHas('success');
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
        return \Illuminate\Support\Facades\DB::transaction(function () use ($item, $guard, $proposer, $quantity) {
            $reqRow = \App\Models\UniformReturn::create([
                'parent_id' => 1,
                'return_no' => \App\Models\UniformReturn::generateReturnNo(1),
                'guard_user_id' => $guard->id,
                'stock_item_id' => $item->id,
                'quantity' => $quantity,
                'condition_status' => 'usable',
                'months_worked' => 0,
                'original_price' => $item->guard_deduct_price ?: 250,
                'refund_rate' => 0.5,
                'refund_amount' => 0,
                'credit_amount' => 0,
                'resale_price' => 0,
                'accounting_status' => 'pending_accounting',
                'approval_status' => 'requested',
                'returned_at' => now()->toDateString(),
                'created_by' => $guard->id,
            ]);

            return app(UniformReturnService::class)->submitBuybackRequest([
                'guard_user_id' => $guard->id,
                'stock_item_id' => $item->id,
                'quantity' => $quantity,
                'refund_amount' => round((float) ($item->guard_deduct_price ?: 250) * $quantity * 0.5, 2),
                'condition_status' => 'usable',
            ], 1, $proposer, $reqRow);
        });
    }

    public function test_h15_agreement_needs_the_owner_or_evidence_from_someone_else(): void
    {
        $guard = $this->user();
        $service = app(UniformReturnService::class);
        $proof = UploadedFile::fake()->create('consent.pdf', 10);

        $own = $service->recordEmployeeAgreement($this->buyback($this->item(), $guard, 10), true, null, $guard->id);
        $this->assertSame($guard->id, (int) $own->employee_agreed_by);

        // ข้อ 15: ห้ามบุคคลอื่นตกลงแทนแม้มีหลักฐาน และห้ามส่ง actorId เป็น null
        $return = $this->buyback($this->item(), $guard, 10);
        $this->assertBlocked(fn () => $service->recordEmployeeAgreement($return, true, null, 10, $proof));
        $this->assertBlocked(fn () => $service->recordEmployeeAgreement($return, true, null, 11));
        $this->assertBlocked(fn () => $service->recordEmployeeAgreement($return, true, null, 11, $proof));
        $this->assertBlocked(fn () => $service->recordEmployeeAgreement($return, true, null, null));
    }

    public function test_h12_changed_price_goes_back_to_the_employee(): void
    {
        $guard = $this->user();
        $service = app(UniformReturnService::class);
        $agreed = $service->recordEmployeeAgreement($this->buyback($this->item(), $guard, 10), true, null, $guard->id);
        $changed = $service->approveBuyback($agreed, 20, 150.0);
        $this->assertSame('pending', $changed->approval_status);
        $this->assertNull($changed->employee_agreed);
        $this->assertSame(150.0, (float) $changed->refund_amount);
    }

    public function test_h11_m19_corrected_quantity_needs_new_agreement_and_payout_must_match(): void
    {
        $guard = $this->user();
        $item = $this->item();
        $service = app(UniformReturnService::class);
        $agreed = $service->recordEmployeeAgreement($this->buyback($item, $guard, 10), true, null, $guard->id);
        // ข้อ 16: พนักงานส่งคำขอใหม่ → requested → คลังตรวจและตีราคาใหม่
        $resubmitted = $service->resubmitBuyback($service->sendBackBuyback($agreed, 20, 'นับได้ 1'), ['quantity' => 1], $guard->id);
        $this->assertSame(['requested', 1], [$resubmitted->approval_status, (int) $resubmitted->quantity]);
        $this->assertNull($resubmitted->employee_agreed);
        $reinspected = $service->submitBuybackRequest([
            'stock_item_id' => $item->id,
            'quantity' => 1,
            'refund_amount' => 125,
            'condition_status' => 'usable',
        ], 1, 10, $resubmitted);
        $this->assertSame(125.0, (float) $reinspected->refund_amount);

        $approved = $service->approveBuyback($service->recordEmployeeAgreement($reinspected, true, null, $guard->id), 20);
        $this->assertBlocked(fn () => $service->warehouseIntake($approved, 30, 2, 'usable'));
        $this->assertBlocked(fn () => $service->warehouseIntake($approved, 30, 1, 'damaged'));
        $intaken = $service->warehouseIntake($approved, 30, 1, 'usable');
        $this->assertSame([1, 'usable'], [(int) $intaken->intake_counted_qty, $intaken->intake_condition]);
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
        $this->postJson("/api/stock-requisition/manager/{$req->id}/approve")->assertStatus(403);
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
        $this->getJson($url . $waiting->id)->assertOk()->assertJsonPath('data.can_approve', false);
        $this->staffChecked($waiting);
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
        $service->verifyStep2($this->explain($count), 300);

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
        // เมนูด้านข้างมีคำว่า "รออนุมัติ" จึงตรวจเฉพาะป้ายสถานะ
        $this->assertDoesNotMatchRegularExpression('/>\s*' . preg_quote(StockRequisition::$statuses['submitted'], '/') . '\s*</u', $page->getContent());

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
        // ข้อ 15: คลังเปิดหน้า create โดยไม่มี ?request= ไม่ได้ ต้องมีคำขอจากพนักงานก่อน
        $this->actingAs($warehouse)->get(route('uniform-return.create'))->assertSessionHas('error');
        $empReq = \App\Models\UniformReturn::create([
            'parent_id' => 1, 'return_no' => \App\Models\UniformReturn::generateReturnNo(1),
            'guard_user_id' => $requester->id, 'stock_item_id' => $this->item()->id, 'quantity' => 1,
            'condition_status' => 'usable', 'months_worked' => 0, 'original_price' => 250,
            'refund_rate' => 0.5, 'refund_amount' => 0, 'credit_amount' => 0, 'resale_price' => 0,
            'accounting_status' => 'pending_accounting', 'approval_status' => 'requested',
            'returned_at' => now()->toDateString(), 'created_by' => $requester->id,
        ]);
        $this->actingAs($warehouse)->get(route('uniform-return.create', ['request' => $empReq->id]))->assertOk();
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

    // ---- รอบ 9: ตรวจเทียบ Draw.io ทุกกล่อง (R1–R9) ----

    private function assertNotifies(User $target, callable $action, string $box): void
    {
        $before = (int) UserNotification::max('id');
        $action();
        $this->assertTrue(
            UserNotification::where('id', '>', $before)->where('user_id', $target->id)->exists(),
            $box . ' ไม่แจ้งเตือน ' . session('error')
        );
        session()->forget(['error', 'success', 'warning']);
    }

    private function draftRequest(User $maker, StockItem $item, string $status = 'draft'): PurchaseRequest
    {
        $pr = PurchaseRequest::create(['document_no' => 'PRD-' . uniqid(), 'reference_no' => 'PRR-' . uniqid(), 'department' => 'คลัง', 'requester_id' => $maker->id, 'requester_name' => 'GL', 'request_date' => now()->toDateString(), 'purchase_reason' => 'เติมสต็อก', 'status' => $status, 'parent_id' => 1, 'created_by' => $maker->id]);
        \App\Models\PurchaseRequestItem::create(['purchase_request_id' => $pr->id, 'stock_item_id' => $item->id, 'item_name' => 'Shirt', 'quantity' => 1, 'unit' => 'ตัว', 'unit_price' => 100]);

        return $pr;
    }

    public function test_r1_flow01_notifies_every_role_drawn(): void
    {
        $warehouse = $this->warehouse();
        $item = $this->item(3, $warehouse->id);
        $head = $this->user(['approve stock requisition', 'manage stock requisition']);
        $exec = $this->user(['executive approve stock requisition']);
        $buyer = $this->user(['create purchase request']);
        $op = $this->user(['edit stock requisition', 'manage stock requisition']);
        $mine = fn (int $qty, string $status) => $this->requisition($item, $qty, ['status' => $status, 'requester_id' => $op->id, 'created_by' => $op->id]);

        $short = $mine(10, 'draft');
        $this->assertNotifies($buyer, fn () => $this->actingAs($op)->post(route('stock-requisition.submit', encrypt($short->id))), 'ของไม่พอ');
        $this->actingAs($buyer)->get(route('stock-requisition.show', encrypt($short->id)))->assertOk()->assertSee(route('stock-requisition.shortage-pr', $short->id));

        $item->update(['quantity' => 30]);
        $large = $mine(30, 'submitted');
        $this->assertNotifies($head, fn () => $this->staffChecked($large), 'เจ้าหน้าที่ตรวจแล้ว');
        $this->assertNotifies($exec, fn () => $this->actingAs($head)->post(route('stock-requisition.head-approve', $large->id), ['signature_head' => $this->png(), 'approval_note' => 'QA']), 'เกินวงเงิน');

        $draft = $mine(1, 'draft');
        $this->actingAs($head)->post(route('stock-requisition.head-approve', $draft->id), ['signature_head' => $this->png(), 'approval_note' => 'QA'])->assertSessionHas('error');
        $this->assertSame('draft', $draft->fresh()->status);

        $guard = $this->user([], 'security guard');
        \Laravel\Sanctum\Sanctum::actingAs($guard);
        $staff = $this->user(['disburse stock requisition']);
        $this->assertNotifies($staff, fn () => $this->postJson('/api/stock-requisition/submit', [
            'purpose' => 'operational', 'warehouse_id' => $warehouse->id, 'items' => [['stock_item_id' => $item->id, 'quantity' => 1]],
        ])->assertOk(), 'ส่งจากแอป');
    }

    public function test_r1_r4_purchase_documents_notify_and_need_a_reason(): void
    {
        $item = $this->item();
        $head = $this->user(['approve purchase request', 'approve purchase order']);
        $exec = $this->user(['executive approve purchase order']);
        $buyer = $this->user(['create purchase request', 'edit purchase request', 'create purchase order', 'edit purchase order']);

        $pr = $this->draftRequest($buyer, $item);
        $this->assertNotifies($head, fn () => $this->actingAs($buyer)->post(route('purchase-request.submit', encrypt($pr->id))), 'ส่งใบขอซื้อ');
        $this->actingAs($head)->post(route('purchase-request.reject', encrypt($pr->id)), ['reject_reason' => ' '])->assertSessionHas('error');
        $this->assertSame('pending', $pr->fresh()->status);
        $this->assertNotifies($buyer, fn () => $this->actingAs($head)->post(route('purchase-request.reject', encrypt($pr->id)), ['reject_reason' => 'แพง']), 'ไม่อนุมัติใบขอซื้อ');
        $this->actingAs($buyer)->post(route('purchase-request.revise', $pr->id));
        $this->assertSame('draft', $pr->fresh()->status);
        $this->assertNotifies($head, fn () => $this->actingAs($buyer)->post(route('purchase-request.cancel', $pr->id), ['cancel_reason' => 'x']), 'ยกเลิกใบขอซื้อ');

        $po = $this->purchaseOrder($item, 5, ['status' => 'draft', 'created_by' => $buyer->id]);
        $approve = fn () => $this->actingAs($head)->post(route('purchase-order.head-approve', $po->id), ['head_approver_signature' => $this->png()]);
        $approve()->assertSessionHas('error');
        $this->assertSame('draft', $po->fresh()->status);
        $this->assertNotifies($head, fn () => $this->actingAs($buyer)->post(route('purchase-order.submit', encrypt($po->id))), 'ส่งใบสั่งซื้อ');
        $this->actingAs($head)->post(route('purchase-order.reject', $po->id))->assertSessionHas('error');
        $this->assertSame('pending', $po->fresh()->status);
        $this->assertNotifies($exec, $approve, 'หัวหน้าอนุมัติใบสั่งซื้อ');
        $this->assertNotifies($buyer, fn () => $this->actingAs($exec)->post(route('purchase-order.reject', $po->id), ['reject_reason' => 'x']), 'ผู้บริหารไม่อนุมัติ');
        $this->assertNotifies($head, fn () => $this->actingAs($buyer)->post(route('purchase-order.cancel', $po->id), ['cancel_reason' => 'x']), 'ยกเลิกใบสั่งซื้อ');
    }

    public function test_r1_r6_receipts_and_invoices_notify_buyer_finance_and_waiting_requester(): void
    {
        $item = $this->item(0);
        $buyer = $this->user(['create purchase order', 'edit purchase order', 'edit purchase request']);
        $finance = $this->user(['verify 3way match']);
        $req = $this->requisition($item, 5, ['status' => 'submitted']);
        $pr = app(StockRequisitionE2eService::class)->createShortagePrFromRequisition($req, $buyer->id);
        $po = $this->purchaseOrder($item, 5, ['purchase_request_id' => $pr->id]);
        $service = app(GoodsReceiptService::class);

        $gr = $this->receipt($po, [['received_quantity' => 2, 'claim_qty' => 1]]);
        $before = (int) UserNotification::max('id');
        $service->confirmReceipt($gr, 1);
        $notified = UserNotification::where('id', '>', $before)->pluck('user_id');
        foreach ([$buyer->id, $finance->id, $req->requester_id] as $userId) {
            $this->assertTrue($notified->contains($userId));
        }

        $match = app(FinanceThreeWayMatchService::class);
        $this->assertNotifies($buyer, fn () => $match->verifyMatch($gr->fresh(), ['invoice_no' => 'I1', 'invoice_amount' => 9999], $finance->id), 'พักจ่าย');
        $this->assertNotifies($finance, fn () => $match->resubmitInvoice($gr->fresh(), ['invoice_no' => 'I2', 'invoice_amount' => 200], $buyer->id), 'ส่งใบแจ้งหนี้ใหม่');
    }

    public function test_r1_flow03_employee_requests_and_every_result_is_notified(): void
    {
        $item = $this->item(10);
        $store = $this->user(['manage stock']);
        $approver = $this->user(['approve uniform buyback']);
        $finance = $this->user(['verify 3way match']);
        $employee = $this->user(['create stock requisition']);
        $flow = app(StockRequisitionE2eService::class);
        $req = $flow->disburse($this->requisition($item, 4, ['requester_id' => $employee->id]), 900);
        $service = app(UniformReturnService::class);
        $line = $req->id . ':' . $item->id;

        $this->actingAs($employee)->get(route('uniform-return.request'))->assertOk()->assertSee($line);
        $this->actingAs($employee)->post(route('uniform-return.request-submit'), ['line' => $line, 'quantity' => 5])->assertSessionHas('error');
        $this->actingAs($employee)->post(route('uniform-return.request-submit'), ['line' => '999999:' . $item->id, 'quantity' => 1])->assertSessionHas('error');
        $ask = function () use ($employee, $line) {
            $this->actingAs($employee)->post(route('uniform-return.request-submit'), ['line' => $line, 'quantity' => 1])->assertSessionHas('success');
        };
        $latest = fn () => \App\Models\UniformReturn::where('guard_user_id', $employee->id)->latest('id')->firstOrFail();
        $this->assertNotifies($store, $ask, 'ส่งคำขอขายคืน');
        $return = $latest();
        $this->assertSame('requested', $return->approval_status);
        $this->assertBlocked(fn () => $service->recordEmployeeAgreement($return, true, null, $employee->id));

        $this->actingAs($store)->get(route('uniform-return.create', ['request' => $return->id]))->assertOk()->assertSee($return->return_no);
        $inspect = fn ($r, string $condition) => $this->actingAs($store)->post(route('uniform-return.submit-buyback'), [
            'buyback_request_id' => $r->id, 'guard_user_id' => $store->id, 'stock_item_id' => $item->id, 'quantity' => 1, 'months_worked' => 12,
            'returned_at' => now()->toDateString(), 'condition_status' => $condition, 'refund_amount' => 125, 'rejection_reason' => 'ขาด',
        ]);
        $this->assertNotifies($employee, fn () => $inspect($return, 'usable'), 'แจ้งข้อเสนอ');
        $return->refresh();
        $this->assertSame([$employee->id, $store->id, 'pending'], [$return->guard_user_id, (int) $return->proposed_by, $return->approval_status]);
        $this->assertSame(125.0, (float) $return->refund_amount);
        $this->actingAs($employee)->get(route('uniform-return.show', $return->id))->assertOk();

        $this->assertNotifies($approver, fn () => $service->recordEmployeeAgreement($return, true, null, $employee->id), 'พนักงานตกลง');
        $this->assertNotifies($employee, fn () => $service->sendBackBuyback($return->fresh(), $approver->id, 'x'), 'ส่งกลับแก้ไข');
        $service->resubmitBuyback($return->fresh(), ['quantity' => 1], $employee->id);
        $inspect($return->fresh(), 'usable');
        $service->recordEmployeeAgreement($return->fresh(), true, null, $employee->id);
        $this->actingAs($approver);
        $this->assertNotifies($store, fn () => $service->approveBuyback($return->fresh(), $approver->id), 'อนุมัติ');
        $this->assertNotifies($finance, fn () => $service->warehouseIntake($return->fresh(), $store->id, 1, 'usable'), 'รับเข้าคลัง');
        $this->assertNotifies($employee, fn () => $service->processFinancePayout($return->fresh(), 'paid', 'โอน', UploadedFile::fake()->create('a.pdf', 5), $finance->id, false, 125.0), 'แจ้งผลจ่ายเงิน');

        $ask();
        $this->assertNotifies($employee, fn () => $inspect($latest(), 'rejected'), 'ไม่ผ่านการตรวจ');
        $ask();
        $inspect($latest(), 'usable');
        $third = $service->recordEmployeeAgreement($latest(), true, null, $employee->id);
        $this->assertNotifies($employee, fn () => $service->rejectBuyback($third, $approver->id, 'x'), 'ยุติคำขอ');

        // ไม่อนุมัติแล้วยังอยู่ในคิวจนกว่าจะคืนชุดและพนักงานรับทราบ
        $queued = fn () => app(WarehouseDashboardService::class)->getDashboardData($store, 1)['flow03_queues']->contains('id', $third->id);
        $this->assertTrue($queued());
        $service->acknowledgeItemReturn($service->returnItemToEmployee($third, $store->id), $employee->id);
        $this->assertFalse($queued());
    }

    public function test_r1_r3_r7_stock_count_freezes_notifies_and_reaches_finance(): void
    {
        $warehouse = $this->warehouse();
        $item = $this->item(10, $warehouse->id);
        $counter = $this->user(['count stock']);
        $head = $this->user(['verify stock count']);
        $exec = $this->user(['approve stock count']);
        $finance = $this->user(['verify 3way match']);

        $this->actingAs($counter)->post(route('stock-count.store'), ['warehouse_id' => $warehouse->id, 'count_date' => now()->toDateString(), 'freeze_stock_movements' => 0])->assertSessionHas('success');
        $count = StockCount::where('warehouse_id', $warehouse->id)->with('items')->firstOrFail();
        $this->assertTrue($count->freeze_stock_movements);
        $this->assertBlocked(fn () => app(StockRequisitionE2eService::class)->disburse($this->requisition($item, 1), 900));

        $service = app(StockCountService::class);
        $rows = [$count->items->first()->id => ['counted_qty' => 8]];
        $this->assertNotifies($this->user(['count stock']), fn () => $service->recordCount($count, $rows, $counter->id), 'พบผลต่าง');
        $this->assertNotifies($head, fn () => $this->explain($count, $counter->id), 'แจ้งสาเหตุ');
        $this->assertNotifies($counter, fn () => $service->requestRecount($count->fresh(), $head->id, 'x'), 'ให้นับอีกครั้ง');
        $service->recordCount($count->fresh(), $rows, $counter->id);
        $this->explain($count, $counter->id);
        $this->assertNotifies($exec, fn () => $service->verify($count->fresh(), $head->id), 'รออนุมัติปรับยอด');
        $this->assertNotifies($counter, fn () => $service->requestRecount($count->fresh(), $exec->id, 'x'), 'ไม่อนุมัติปรับยอด');
        $this->assertSame('rejected', $count->fresh()->status);
        $service->recordCount($count->fresh(), $rows, $counter->id);
        $this->explain($count, $counter->id);
        $service->verify($count->fresh(), $head->id);
        $this->assertNotifies($finance, fn () => $service->approveAdjustment($count->fresh(), $exec->id), 'ลงบัญชี');

        $queue = fn (User $user) => app(WarehouseDashboardService::class)->getDashboardData($user, 1)['flow04_queues']->contains('id', $count->id);
        $this->assertTrue($queue($finance));
        $this->assertFalse($queue($counter));
        $service->recordAccounting($count->fresh(), $finance->id, 'JV-1');
        $this->assertFalse($queue($finance));
    }

    public function test_r3_buyer_sees_approved_and_returned_documents_on_the_dashboard(): void
    {
        $item = $this->item();
        $buyer = $this->user(['manage purchase request', 'create purchase request', 'manage purchase order', 'create purchase order']);
        $approved = $this->draftRequest($buyer, $item, 'submitted');
        $rejected = $this->draftRequest($buyer, $item, 'rejected');
        $order = $this->purchaseOrder($item, 1, ['status' => 'rejected', 'created_by' => $buyer->id]);
        $queues = fn () => app(WarehouseDashboardService::class)->getDashboardData($buyer, 1)['flow02_queues'];

        $this->assertTrue($queues()['prs']->contains('id', $approved->id));
        $this->assertTrue($queues()['prs']->contains('id', $rejected->id));
        $this->assertTrue($queues()['pos']->contains('id', $order->id));
        $this->purchaseOrder($item, 1, ['purchase_request_id' => $approved->id]);
        $this->assertFalse($queues()['prs']->contains('id', $approved->id));
        $this->actingAs($buyer)->get(route('warehouse.dashboard'))->assertOk();
    }

    public function test_orders_need_an_approved_request_and_extra_features_can_be_switched_off(): void
    {
        config(['warehouse.emergency_po_enabled' => false, 'warehouse.asset_transfer_enabled' => false]);
        $item = $this->item();
        $buyer = $this->user(['create purchase order', 'manage purchase order', 'edit unit asset register']);
        $form = ['to' => 'V', 'order_date' => now()->toDateString(), 'items' => [['item_name' => 'Shirt', 'unit' => 'ตัว', 'quantity' => 1, 'unit_price' => 100, 'stock_item_id' => $item->id]]];
        $before = PurchaseOrder::count();
        $post = fn (array $extra) => $this->actingAs($buyer)->post(route('purchase-order.store'), $form + $extra);

        $post([])->assertSessionHas('error');
        $post(['is_emergency' => 1, 'emergency_reason' => 'ด่วน'])->assertSessionHas('error');
        $post(['purchase_request_id' => encrypt($this->draftRequest($buyer, $item, 'pending')->id)])->assertSessionHas('error');
        $this->assertSame($before, PurchaseOrder::count());
        $pr = $this->draftRequest($buyer, $item, 'submitted');
        $post(['purchase_request_id' => encrypt($pr->id)])->assertSessionHas('success');
        $this->assertSame(1, PurchaseOrder::where('purchase_request_id', $pr->id)->count());

        $this->actingAs($buyer)->get(route('purchase-order.create'))->assertRedirect(route('purchase-order.create-from-pr'));
        $this->actingAs($buyer)->get(route('purchase-order.create', ['from_pr' => encrypt($this->draftRequest($buyer, $item, 'submitted')->id)]))->assertOk()->assertDontSee('name="is_emergency"', false);
        $this->actingAs($buyer)->post(route('unit-asset-register.transfer-request', 1), ['destination_type' => 'warehouse'])->assertSessionHas('error');

        // เกณฑ์ตรวจรับ WH-01.2: เปิดฟอร์มโดยไม่มี PR ได้เฉพาะ PO ฉุกเฉินที่ระบุเหตุผล
        config(['warehouse.emergency_po_enabled' => true]);
        $this->actingAs($buyer)->get(route('purchase-order.create'))->assertOk()->assertSee('name="is_emergency" value="1"', false);
        $post([])->assertSessionHas('error');
        $post(['is_emergency' => 1])->assertSessionHas('error');
        $post(['is_emergency' => 1, 'emergency_reason' => 'ด่วน'])->assertSessionHas('success');
        $this->assertSame('emergency_pending_approval', PurchaseOrder::latest('id')->first()->status);
    }

    public function test_r8_cost_includes_replacement_units(): void
    {
        $flow = app(StockRequisitionE2eService::class);
        $item = $this->item(10);
        $req = $flow->disburse($this->requisition($item, 2), 900);
        $flow->reportDiscrepancy($req, 1, 'wrong_item', [$req->items->first()->id => 1], 'ผิดรุ่น 1');
        $this->checkShortage($flow, $req->fresh());
        $flow->resolveDiscrepancy($req->fresh(), 900, 'reissue');
        $flow->disburse($req->fresh(), 900, null, 'office');
        $done = $flow->confirmReceipt($req->fresh(), (int) $req->requester_id);
        $this->assertSame(7, $this->qty($item));
        $this->assertSame([300.0, 200.0], [(float) $done->total_cost_amount, (float) $done->total_profit_amount]);
    }

    public function test_wh08_only_role_managers_can_change_permissions(): void
    {
        $perm = fn (string $n) => Permission::firstOrCreate(['name' => $n, 'guard_name' => 'web']);
        $role = fn (string $n, array $p, int $tenant = 1) => tap(Role::create(['name' => $n . uniqid(), 'guard_name' => 'web', 'parent_id' => $tenant]), fn ($r) => $r->syncPermissions(array_map($perm, $p)));
        $target = $role('target', ['approve purchase order']);
        $has = fn (string $n) => $target->fresh()->permissions->contains('name', $n);
        $body = fn (array $names) => ['title' => $target->name, 'user_permission' => array_map(fn ($n) => $perm($n)->id, $names)];

        // ผู้ใช้ทั่วไปส่งคำขอตรงเพื่อเพิ่มสิทธิ์ไม่ได้
        $clerk = $this->user(['view stock requisition']);
        $url = route('role.update', encrypt($target->id));
        $this->actingAs($clerk)->put($url, $body(['manage stock']))->assertSessionHas('error');
        $this->actingAs($clerk)->delete(route('role.destroy', encrypt($target->id)))->assertSessionHas('error');
        $this->actingAs($clerk)->post(route('role.store'), ['title' => 'x' . uniqid(), 'user_permission' => [$perm('manage stock')->id]])->assertSessionHas('error');
        $this->actingAs($clerk)->get(route('role.edit', encrypt($target->id)))->assertSessionHas('error');
        $count = Permission::count();
        $this->actingAs($clerk)->post(route('permission.store'), ['title' => 'x' . uniqid(), 'user_roles' => [$target->id]])->assertSessionHas('error');
        $this->assertSame($count, Permission::count());
        $this->assertFalse($has('manage stock'));
        $this->assertTrue($has('approve purchase order'));

        // ผู้ดูแลบทบาทมอบได้เฉพาะสิทธิ์ที่ตนมี และไม่ลบสิทธิ์ที่ตนมองไม่เห็น
        $admin = $this->user();
        $admin->assignRole($role('admin', ['edit role', 'manage stock']));
        $this->actingAs($admin)->put($url, $body(['manage stock', 'approve stock requisition']))->assertSessionHas('success');
        $this->assertTrue($has('manage stock'));
        $this->assertFalse($has('approve stock requisition'));
        $this->assertTrue($has('approve purchase order'));

        // บทบาทของบริษัทอื่นแก้ไม่ได้
        $other = $role('other', ['approve purchase order'], 999999);
        $this->actingAs($admin)->put(route('role.update', encrypt($other->id)), $body(['manage stock']))->assertNotFound();
    }

    public function test_flow02_the_same_warehouse_person_prepares_and_records_the_receipt(): void
    {
        $item = $this->item(0, $this->warehouse()->id);
        $po = $this->purchaseOrder($item, 5);
        $clerk = $this->user(['edit goods receipt', 'manage goods receipt']);
        $gr = GoodsReceipt::create(['reference_no' => 'GR-GL-' . uniqid(), 'purchase_order_id' => $po->id, 'receipt_date' => now()->toDateString(), 'received_by' => $clerk->id, 'warehouse_id' => $item->warehouse_id, 'status' => 'draft', 'receiver_signature' => 'sig.png', 'parent_id' => 1, 'created_by' => $clerk->id]);
        GoodsReceiptItem::create(['goods_receipt_id' => $gr->id, 'purchase_order_item_id' => $po->items()->first()->id, 'stock_item_id' => $item->id, 'item_name' => $item->name, 'ordered_qty' => 5, 'received_quantity' => 5]);

        $this->actingAs($clerk)->post(route('goods-receipt.confirm', encrypt($gr->id)))->assertSessionHas('success');
        $this->assertSame(5, $this->qty($item));
    }

    // ---- ผัง Draw.io ฉบับปัจจุบัน ----

    public function test_dio_delivery_method_is_required_and_maker_cannot_issue_own_requisition(): void
    {
        $item = $this->item(10);
        $store = $this->user(['disburse stock requisition', 'manage stock requisition']);
        $req = $this->requisition($item, 1, ['delivery_method' => null]);
        $url = route('stock-requisition.disburse-partial', $req->id);
        $this->actingAs($store)->post($url, [])->assertSessionHas('error');
        $this->assertSame('approved', $req->fresh()->status);
        $this->actingAs($store)->post($url, ['delivery_method' => 'post'])->assertSessionHas('success');
        $this->assertSame('post', $req->fresh()->delivery_method);
        $this->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->assertSee('จัดส่งสินค้าแล้ว')->assertSee('ยังไม่หักเงินเดือน');

        $own = $this->requisition($item, 1, ['requester_id' => $store->id]);
        $this->post(route('stock-requisition.disburse-partial', $own->id), ['delivery_method' => 'post'])->assertSessionHas('error');
        $this->assertSame('approved', $own->fresh()->status);
    }

    public function test_dio_shortage_notifies_the_whole_warehouse_and_finance_verifies_again(): void
    {
        $flow = app(StockRequisitionE2eService::class);
        $colleague = $this->user(['disburse stock requisition']);
        $req = $flow->disburse($this->requisition($this->item(), 5), 900);
        $flow->confirmPayrollDeductionAndNotify($req, 901, now()->format('Y-m'));

        $line = $req->items->first();
        // การเงินตรวจแล้ว แจ้งได้ 3 จาก 5 -> หัก 3 ตัว (partially_deducted) และแจ้งคลังทั้งฝ่าย
        $this->assertNotifies($colleague, fn () => $flow->reportDiscrepancy($req->fresh(), (int) $req->requester_id, 'short', [$line->id => 3], 'ขาด'), 'แจ้งของขาด');
        $this->assertSame('partially_deducted', $req->fresh()->payroll_deduction_status);

        $this->checkShortage($flow, $req->fresh());
        $flow->resolveDiscrepancy($req->fresh(), 900, 'reissue');
        $message = UserNotification::where('user_id', $req->requester_id)->latest('id')->firstOrFail();
        $text = json_encode($message->getAttributes(), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('ได้รับ 3 ขาด 2', $text);
        $this->assertStringNotContainsString('reissue', $text);
        $flow->disburse($req->fresh(), 900, null, 'post');
        $this->assertSame('partially_deducted', $req->fresh()->payroll_deduction_status);
        $done = $flow->confirmReceipt($req->fresh(), (int) $req->requester_id);
        // ของที่จ่ายเพิ่มยังไม่หักจนกว่าการเงินจะตรวจอีกครั้ง
        $this->assertSame('partially_deducted', $done->payroll_deduction_status);
        $this->assertSame('deducted', $flow->confirmPayrollDeductionAndNotify($done, 901, now()->format('Y-m'))->payroll_deduction_status);
    }

    public function test_dio_only_the_executive_rejects_at_the_executive_stage(): void
    {
        $head = $this->user(['approve stock requisition', 'manage stock requisition']);
        $exec = $this->user(['executive approve stock requisition', 'manage stock requisition']);
        $req = $this->requisition($this->item(), 1, ['status' => 'pending_executive_approval']);
        $url = route('stock-requisition.reject', $req->id);
        $this->actingAs($head)->post($url, ['rejection_reason' => 'x'])->assertForbidden();
        $this->assertSame('pending_executive_approval', $req->fresh()->status);
        $this->actingAs($exec)->post($url, ['rejection_reason' => 'x'])->assertSessionHas('success');
        $this->assertSame('rejected', $req->fresh()->status);

        $first = $this->requisition($this->item(), 1, ['status' => 'submitted']);
        $this->actingAs($exec)->post(route('stock-requisition.reject', $first->id), ['rejection_reason' => 'x'])->assertForbidden();
    }

    public function test_dio_finance_cannot_release_a_held_invoice(): void
    {
        $service = app(FinanceThreeWayMatchService::class);
        $gr = app(GoodsReceiptService::class)->confirmReceipt($this->receipt($this->purchaseOrder($this->item(), 2), [['received_quantity' => 2]]), 1);
        $service->verifyMatch($gr, ['invoice_no' => 'H1', 'invoice_amount' => 999], 1);
        $right = ['invoice_no' => 'H1', 'invoice_amount' => $service->calculateAcceptedAmount($gr->fresh()), 'items_checked' => true];
        $this->assertBlocked(fn () => $service->verifyMatch($gr->fresh(), $right, 1));
        $service->resubmitInvoice($gr->fresh(), $right, 2);
        $this->assertSame('matched', $service->verifyMatch($gr->fresh(), $right, 1)->three_way_match_status);
    }

    public function test_dio_purchase_request_needs_a_reason(): void
    {
        $buyer = $this->user(['create purchase request', 'edit purchase request', 'manage purchase request']);
        $item = $this->item();
        $body = ['department' => 'คลัง', 'requester_id' => $buyer->id, 'request_date' => now()->toDateString(), 'items' => [
            ['stock_item_id' => $item->id, 'quantity' => 1, 'unit_price' => 100, 'required_date' => now()->toDateString()],
        ]];
        $this->actingAs($buyer)->post(route('purchase-request.store'), $body)->assertSessionHas('error');
        $this->post(route('purchase-request.store'), $body + ['purchase_reason' => 'ของหมดก่อนเปิดไซต์'])->assertSessionHas('success');
        $pr = PurchaseRequest::where('created_by', $buyer->id)->firstOrFail();
        $this->get(route('purchase-request.show', encrypt($pr->id)))->assertOk()->assertSee('ของหมดก่อนเปิดไซต์');
        $this->get(route('purchase-request.edit', encrypt($pr->id)))->assertOk()->assertSee('ของหมดก่อนเปิดไซต์');
        $this->get(route('purchase-request.create'))->assertOk()->assertSee('purchase_reason');

        $blank = $this->draftRequest($buyer, $item);
        $blank->update(['purchase_reason' => null]);
        $this->post(route('purchase-request.submit', encrypt($blank->id)))->assertSessionHas('error');
        $this->assertSame('draft', $blank->fresh()->status);
    }

    public function test_dio_failed_goods_need_a_reason_and_late_goods_are_followed_up(): void
    {
        $service = app(GoodsReceiptService::class);
        $buyer = $this->user(['create purchase order', 'manage goods receipt']);
        $store = $this->user(['create goods receipt', 'manage goods receipt']);
        $po = $this->purchaseOrder($this->item(), 10);

        $noReason = $this->receipt($po, [['received_quantity' => 6, 'quarantine_qty' => 2, 'backorder_qty' => 4]], ['discrepancy_reason' => null]);
        $this->assertBlocked(fn () => $service->confirmReceipt($noReason, 1));
        $noReason->update(['discrepancy_reason' => 'สีเพี้ยน']);
        $before = (int) UserNotification::max('id');
        $service->confirmReceipt($noReason->fresh(), 1);
        $texts = UserNotification::where('id', '>', $before)->where('user_id', $buyer->id)->get()
            ->map(fn ($n) => json_encode($n->getAttributes(), JSON_UNESCAPED_UNICODE))->implode(' ');
        $this->assertStringContainsString('สีเพี้ยน', $texts);
        $this->assertStringContainsString('ค้างส่ง: Shirt 2', $texts);

        $page = route('goods-receipt.show', encrypt($noReason->id));
        $this->actingAs($store)->get($page)->assertOk()->assertSee('ค้างส่ง')->assertSee('parent_gr_id=' . $noReason->id, false);
        $this->actingAs($buyer)->get($page)->assertOk()->assertDontSee('parent_gr_id=' . $noReason->id, false);

        $service->confirmReceipt($this->receipt($po, [['received_quantity' => 2, 'backorder_qty' => 2]], ['parent_gr_id' => $noReason->id]), 1);
        $this->assertNotSame('resolved', $noReason->fresh()->vendor_replacement_status);
        $service->confirmReceipt($this->receipt($po, [['received_quantity' => 2]]), 1);
        $this->assertSame('resolved', $noReason->fresh()->vendor_replacement_status);
    }

    public function test_dio_buyback_editor_cannot_approve_and_incomplete_request_is_sent_back(): void
    {
        $guard = $this->user();
        $head = $this->user(['approve uniform buyback', 'manage stock']);
        $item = $this->item();
        $service = app(UniformReturnService::class);
        $return = $service->recordEmployeeAgreement($this->buyback($item, $guard, 10), true, null, $guard->id);
        $service->sendBackBuyback($return, $head->id, 'แก้ราคา');
        // ข้อ 16: คลังกด resubmit แทนไม่ได้ ต้องให้พนักงานเจ้าของคำขอส่งใหม่ แล้วคลังตรวจตีราคาใหม่
        $this->actingAs($head)->post(route('uniform-return.resubmit', $return->id), ['quantity' => 2])->assertSessionHas('error');
        $this->actingAs($guard)->post(route('uniform-return.resubmit', $return->id), ['quantity' => 2])->assertSessionHas('success');
        $reinspected = $service->submitBuybackRequest([
            'stock_item_id' => $item->id,
            'quantity' => 2,
            'refund_amount' => 200,
            'condition_status' => 'usable',
        ], 1, $head->id, $return->fresh());
        $agreed = $service->recordEmployeeAgreement($reinspected, true, null, $guard->id);
        $this->assertBlocked(fn () => $service->approveBuyback($agreed, $head->id));
        $this->assertSame('approved', $service->approveBuyback($agreed, 20)->approval_status);

        $empty = $this->buyback($this->item(), $guard, 10);
        $empty->update(['original_price' => 0, 'refund_amount' => 0]);
        $sent = $service->recordEmployeeAgreement($empty, true, null, $guard->id);
        $this->assertSame('sent_back', $sent->approval_status);
        $this->assertStringContainsString('มูลค่า', $sent->sendback_reason);
        $this->assertBlocked(fn () => $service->resubmitBuyback($sent, [], 10));
        $this->assertSame('requested', $service->resubmitBuyback($sent, ['quantity' => 2], $guard->id)->approval_status);
    }

    public function test_dio_payout_can_wait_for_the_result_or_fail(): void
    {
        $guard = $this->user();
        $finance = $this->user(['verify 3way match', 'manage stock requisition']);
        $service = app(UniformReturnService::class);
        $agreed = $service->recordEmployeeAgreement($this->buyback($this->item(), $guard, 10), true, null, $guard->id);
        $return = $service->warehouseIntake($service->approveBuyback($agreed, 20), 30, 2, 'usable');
        $url = route('uniform-return.finance-payout', $return->id);

        $this->actingAs($finance)->get(route('uniform-return.show', $return->id))->assertOk()->assertSee('name="payee_checked"', false);
        $this->post($url, ['action' => 'payment_pending'])->assertSessionHas('error');
        $this->post($url, ['action' => 'payment_pending', 'payee_checked' => 1])->assertSessionHas('success');
        $this->assertSame('รอยืนยันผลการจ่าย', $return->fresh()->stageLabel());
        $this->assertBlocked(fn () => $service->processFinancePayout($return, 'fix_required', 'x', null, 40));
        $this->assertBlocked(fn () => $service->reportWarehouseIntakeDiscrepancy($return, 30, 'x'));
        $this->post($url, ['action' => 'failed'])->assertSessionHas('error');
        $this->post($url, ['action' => 'failed', 'finance_payment_info' => 'เลขบัญชีผิด'])->assertSessionHas('success');
        $this->assertSame('จ่ายไม่สำเร็จ', $return->fresh()->stageLabel());
        $paid = $service->processFinancePayout($return, 'paid', 'โอนใหม่', UploadedFile::fake()->create('a.pdf', 5), 40, false, 250.0);
        $this->assertSame('paid', $paid->finance_review_status);
    }

    public function test_dio_intake_form_records_the_real_count(): void
    {
        $guard = $this->user();
        $store = $this->user(['manage stock']);
        $service = app(UniformReturnService::class);
        $agreed = $service->recordEmployeeAgreement($this->buyback($this->item(), $guard, 10), true, null, $guard->id);
        $return = $service->approveBuyback($agreed, 20);
        $this->actingAs($store)->get(route('uniform-return.show', $return->id))->assertOk()->assertSee('name="counted_qty"', false);
        $this->post(route('uniform-return.warehouse-intake', $return->id), [])->assertSessionHasErrors(['counted_qty', 'intake_condition']);
        $this->post(route('uniform-return.warehouse-discrepancy', $return->id), ['counted_qty' => 1, 'intake_condition' => 'usable', 'discrepancy_reason' => 'หาย 1'])->assertSessionHas('success');
        $return->refresh();
        $this->assertSame(['sent_back', 1], [$return->approval_status, (int) $return->intake_counted_qty]);
        $this->get(route('uniform-return.show', $return->id))->assertOk()->assertSee('ผลตรวจนับ');
    }

    public function test_dio_count_starts_at_the_cutoff_time(): void
    {
        $warehouse = $this->warehouse();
        $item = $this->item(10, $warehouse->id);
        $counter = $this->user(['count stock']);
        $form = fn ($time) => ['warehouse_id' => $warehouse->id, 'count_date' => $time->toDateString(), 'count_time' => $time->format('H:i')];
        $this->actingAs($counter)->post(route('stock-count.store'), $form(now()->subDay()))->assertSessionHas('error');
        $this->post(route('stock-count.store'), $form(now()->addDay()))->assertSessionHas('success');
        $count = StockCount::where('warehouse_id', $warehouse->id)->with('items')->firstOrFail();
        $rows = [$count->items->first()->id => ['counted_qty' => 8]];

        // ก่อนเวลาตัดยอดยังจ่ายของได้ และยังนับไม่ได้
        app(StockMovementService::class)->issue($item->id, 2, null, 1, 100);
        $this->assertBlocked(fn () => app(StockCountService::class)->recordCount($count, $rows, $counter->id));

        $this->travelTo(now()->addDay()->addMinutes(5));
        $this->assertBlocked(fn () => app(StockMovementService::class)->issue($item->id, 1, null, 1, 100));
        $counted = app(StockCountService::class)->recordCount($count, $rows, $counter->id);
        $this->assertSame(0, (int) $counted->items->first()->diff_qty);
        $this->travelBack();
    }

    public function test_dio_warehouse_explains_variance_before_the_head_verifies(): void
    {
        $warehouse = $this->warehouse();
        $item = $this->item(10, $warehouse->id);
        $service = app(StockCountService::class);
        $counter = $this->user(['count stock']);
        $head = $this->user(['verify stock count']);
        $exec = $this->user(['approve stock count']);
        $count = $service->createCount($warehouse->id, null, null, 1, $counter->id, true);
        $line = $count->items->first()->id;
        $service->recordCount($count, [$line => ['counted_qty' => 6]], $counter->id);

        $page = route('stock-count.show', $count->id);
        $this->actingAs($head)->get($page)->assertOk()->assertDontSee('verify-step2');
        $this->post(route('stock-count.verify-step2', $count->id))->assertSessionHas('error');

        $url = route('stock-count.explain-variance', $count->id);
        $this->actingAs($counter)->get($page)->assertOk()->assertSee('explain-variance');
        $row = fn (int $qty, string $why = 'ชำรุดทิ้ง') => ['items' => [$line => ['adjustment_reason' => $why, 'proposed_adjust_qty' => $qty]]];
        $this->post($url, $row(-4, ''))->assertSessionHasErrors();
        $this->post($url, $row(-5))->assertSessionHas('error');
        $this->post($url, $row(1))->assertSessionHas('error');
        $this->post($url, $row(-3))->assertSessionHas('success');

        $this->actingAs($head)->post(route('stock-count.verify-step2', $count->id))->assertSessionHas('success');
        $this->post(route('stock-count.recount', $count->id), ['reject_reason' => 'x'])->assertSessionHas('error');
        $this->actingAs($exec)->get($page)->assertOk()->assertSee('ไม่อนุมัติ (ให้นับใหม่)');
        $this->post(route('stock-count.recount', $count->id), ['reject_reason' => 'เหตุผลไม่พอ'])->assertSessionHas('success');
        $this->assertSame(['rejected', $head->id], [$count->fresh()->status, (int) $count->fresh()->verified_by]);
        $this->actingAs($counter)->get($page)->assertOk()->assertSee('เหตุผลไม่พอ');

        $service->recordCount($count->fresh(), [$line => ['counted_qty' => 6]], $counter->id);
        $this->assertTrue($count->fresh('items')->needsVarianceExplanation());
        $this->post($url, $row(-3))->assertSessionHas('success');
        $service->verifyStep2($count->fresh(), $head->id);
        $service->approveAdjustment($count->fresh(), $exec->id);
        $this->assertSame(7, $this->qty($item));
    }

    public function test_dio_count_creator_cannot_verify_and_faulty_requisition_forces_a_recount(): void
    {
        $warehouse = $this->warehouse();
        $item = $this->item(10, $warehouse->id);
        $store = $this->user(['disburse stock requisition']);
        $counter = $this->user(['count stock']);
        $creator = $this->user(['verify stock count']);
        $req = $this->requisition($item, 1);
        $other = $this->requisition($this->item(), 1);
        $service = app(StockCountService::class);
        $count = $service->createCount($warehouse->id, null, null, 1, $creator->id, true);
        $service->recordCount($count, [$count->items->first()->id => ['counted_qty' => 9]], $counter->id);
        $this->assertBlocked(fn () => $service->verifyStep2($this->explain($count, $counter->id), $creator->id));

        $url = route('stock-count.hold-adjustment', $count->id);
        $this->actingAs($counter)->get(route('stock-count.show', $count->id))->assertOk()->assertSee($req->requisition_no)->assertDontSee($other->requisition_no);
        $body = ['hold_reason' => 'จ่ายแล้วไม่ลงระบบ', 'disbursement_issue' => 1];
        $this->post($url, ['hold_reason' => 'พักเฉย ๆ'])->assertSessionHas('error');
        $this->post($url, $body)->assertSessionHasErrors('faulty_requisition');
        $this->post($url, $body + ['faulty_requisition' => (string) $other->id])->assertSessionHas('error');
        $this->assertNotifies($store, fn () => $this->post($url, $body + ['faulty_requisition' => (string) $req->id]), 'ส่งกลับงานเบิก–จ่าย');

        $held = $count->fresh();
        $this->assertSame(['on_hold', $req->id], [$held->status, (int) $held->faulty_requisition_id]);
        $this->get(route('stock-count.show', $count->id))->assertOk()->assertSee('แก้แล้วต้องนับใหม่');
        $this->assertBlocked(fn () => $service->resumeFromHold($held, $creator->id, 'verified_pending_approval'));
        $this->assertSame('recount', $service->resumeFromHold($held, $creator->id, 'recount', 'แก้แล้ว')->status);
    }

    // ---- ผัง Draw.io ชุดที่สอง ----

    public function test_dio_warehouse_checks_the_problem_before_fixing_it(): void
    {
        $flow = app(StockRequisitionE2eService::class);
        $store = $this->user(['disburse stock requisition', 'manage stock requisition']);
        $item = $this->item(6);
        $requester = $this->user();
        $req = $flow->disburse($this->requisition($item, 5, ['requester_id' => $requester->id]), 900);
        $line = $req->items->first()->id;
        $flow->reportDiscrepancy($req, $requester->id, 'short', [$line => 2], 'ขาด 3');
        $this->assertBlocked(fn () => $flow->resolveDiscrepancy($req->fresh(), $store->id, 'reissue'));
        $this->assertBlocked(fn () => $flow->confirmDiscrepancyCheck($req->fresh(), $requester->id, 'short', [$line => 2], 'x'));
        $this->assertBlocked(fn () => $flow->confirmDiscrepancyCheck($req->fresh(), $store->id, 'short', [$line => 6], 'x'));

        $page = fn () => $this->actingAs($store)->get(route('stock-requisition.show', encrypt($req->id)))->assertOk();
        $page()->assertSee('checkDiscrepancyModal')->assertDontSee('name="resolution_action"', false);
        $url = route('stock-requisition.check-discrepancy', $req->id);
        $this->post($url, ['discrepancy_type' => 'wrong_item', 'received_qty' => [$line => 3]])->assertSessionHasErrors('discrepancy_check_note');
        $this->assertNotifies($requester, fn () => $this->post($url, ['discrepancy_type' => 'wrong_item', 'received_qty' => [$line => 3], 'discrepancy_check_note' => 'หยิบผิดรุ่น 2 ตัว'])
            ->assertSessionHas('success'), 'แจ้งผลตรวจผู้เบิก');
        $checked = $req->fresh('items');
        $this->assertSame(['wrong_item', 3, 2], [$checked->discrepancy_type, (int) $checked->items[0]->received_qty, (int) $checked->items[0]->shortage_qty]);
        $page()->assertSee('name="resolution_action"', false)->assertSee('หยิบผิดรุ่น 2 ตัว');

        // ในคลังเหลือ 1 แต่ต้องส่ง 2 จึงเลือกส่งใหม่ไม่ได้
        $this->assertBlocked(fn () => $flow->resolveDiscrepancy($checked, $store->id, 'reissue'));
        StockItem::whereKey($item->id)->update(['quantity' => 2]);
        $flow->resolveDiscrepancy($checked, $store->id, 'reissue');
        $page()->assertSee('partialDisburseModal');
        $this->get(route('stock-requisition.delivery-note', encrypt($req->id)))->assertOk()->assertSee('รอส่งเพิ่ม');
    }

    public function test_dio_everything_wrong_is_sent_again_and_charged_once(): void
    {
        $flow = app(StockRequisitionE2eService::class);
        $item = $this->item(10);
        $req = $flow->disburse($this->requisition($item, 2), 900);
        $line = $req->items->first()->id;
        $flow->reportDiscrepancy($req, (int) $req->requester_id, 'wrong_item', [$line => 0], 'ผิดทั้งหมด');
        $this->checkShortage($flow, $req->fresh());
        $prepared = $flow->resolveDiscrepancy($req->fresh(), 900, 'reissue')->fresh('items');
        $this->assertSame(0, $prepared->issuedQtyFor($prepared->items[0]));
        $flow->disburse($prepared, 900, null, 'post');
        $done = $flow->confirmReceipt($req->fresh(), (int) $req->requester_id);
        $this->assertSame([6, 'completed', 500.0], [$this->qty($item), $done->status, $done->chargeableAmount()]);
    }

    public function test_dio_purchasing_is_told_when_a_shortage_request_is_opened(): void
    {
        $buyer = $this->user(['create purchase order']);
        $flow = app(StockRequisitionE2eService::class);
        $req = $this->requisition($this->item(1), 5);
        $this->assertNotifies($buyer, fn () => $flow->createShortagePrFromRequisition($req, 900), 'เปิด PR จากของขาด');

        $low = $this->item(1);
        $low->update(['min_stock' => 5]);
        $service = app(WarehouseDashboardService::class);
        $service->scanLowStockItems(1);
        $alert = StockLowAlert::where('stock_item_id', $low->id)->firstOrFail();
        $this->assertNotifies($buyer, fn () => $service->createPrFromAlert($alert, 10, 'เติมสต็อก', 900), 'เปิด PR จากรายการเตือน');
    }

    public function test_dio_requester_edits_and_resubmits_a_rejected_requisition_from_the_app(): void
    {
        $guard = $this->user([], 'security guard');
        $other = $this->user([], 'security guard');
        $item = $this->item(10, $this->warehouse()->id);
        $req = $this->requisition($item, 5, ['requester_id' => $guard->id, 'created_by' => 900]);
        $req->update(['status' => 'rejected', 'rejection_reason' => 'มากไป', 'head_approved_by' => 901]);
        $body = ['purpose' => $req->purpose, 'warehouse_id' => $item->warehouse_id, 'items' => [['stock_item_id' => $item->id, 'quantity' => 2]]];
        if ($req->purpose === 'other') {
            $body['purpose_other'] = 'x';
        }

        \Laravel\Sanctum\Sanctum::actingAs($other);
        $this->postJson("/api/stock-requisition/{$req->id}/resubmit", $body)->assertNotFound();
        \Laravel\Sanctum\Sanctum::actingAs($guard);
        $this->getJson("/api/stock-requisition/{$req->id}")->assertOk()->assertJsonPath('data.can_resubmit', true)->assertJsonPath('data.items.0.stock_item_id', $item->id);
        $this->postJson("/api/stock-requisition/{$req->id}/resubmit", $body)->assertOk()->assertJsonPath('data.requisition_no', $req->requisition_no);
        $sent = $req->fresh('items');
        $this->assertSame(['submitted', 1, 2, null, 900], [$sent->status, $sent->items->count(), (int) $sent->items[0]->quantity, $sent->head_approved_by, (int) $sent->created_by]);
        $this->postJson("/api/stock-requisition/{$req->id}/resubmit", $body)->assertStatus(422);
        $this->assertTrue(app(\App\Services\StockRequisitionAccess::class)->canEdit($guard, tap($sent)->forceFill(['status' => 'rejected'])));
    }

    public function test_dio_uniform_is_returned_and_acknowledged_before_the_request_closes(): void
    {
        $guard = $this->user();
        $store = $this->user(['manage stock']);
        $service = app(UniformReturnService::class);
        $return = $service->recordEmployeeAgreement($this->buyback($this->item(), $guard, 10), false, null, $guard->id);
        $this->assertSame('รอคลังคืนชุดให้พนักงาน', $return->stageLabel());
        $queue = fn () => app(WarehouseDashboardService::class)->getDashboardData($store, 1)['flow03_queues']->pluck('id');
        $this->assertTrue($queue()->contains($return->id));

        $this->actingAs($guard)->post(route('uniform-return.acknowledge-return', $return->id))->assertSessionHas('error');
        $this->actingAs($store)->get(route('uniform-return.show', $return->id))->assertOk()->assertSee(route('uniform-return.return-item', $return->id));
        $this->assertNotifies($guard, fn () => $this->post(route('uniform-return.return-item', $return->id))->assertSessionHas('success'), 'คืนชุด');
        $this->post(route('uniform-return.acknowledge-return', $return->id))->assertSessionHas('error');
        $this->actingAs($guard)->get(route('uniform-return.show', $return->id))->assertOk()->assertSee(route('uniform-return.acknowledge-return', $return->id));
        $this->post(route('uniform-return.acknowledge-return', $return->id))->assertSessionHas('success');
        $this->assertSame('คืนชุดแล้ว ปิดคำขอ', $return->fresh()->stageLabel());
        $this->assertFalse($queue()->contains($return->id));

        $rejected = $service->recordEmployeeAgreement($this->buyback($this->item(), $guard, 10), true, null, $guard->id);
        $service->rejectBuyback($rejected, 20, 'สภาพไม่ผ่าน');
        $this->assertSame('pending', $rejected->fresh()->item_return_status);
    }

    public function test_dio_intake_difference_without_change_is_counted_again(): void
    {
        $guard = $this->user();
        $store = $this->user(['manage stock']);
        $service = app(UniformReturnService::class);
        $approved = $service->approveBuyback($service->recordEmployeeAgreement($this->buyback($this->item(), $guard, 10), true, null, $guard->id), 20);
        $url = route('uniform-return.warehouse-discrepancy', $approved->id);
        $this->actingAs($store)->post($url, ['discrepancy_reason' => 'หยิบตกไป 1 นับใหม่แล้วครบ', 'counted_qty' => 1, 'intake_condition' => 'usable', 'return_to_sent_back' => 0])->assertSessionHas('success');
        $this->assertSame(['approved', 'discrepancy'], [$approved->fresh()->approval_status, $approved->fresh()->warehouse_intake_status]);
        $received = $service->warehouseIntake($approved, $store->id, 2, 'usable');
        $this->assertSame(2, (int) StockItem::find($received->second_hand_stock_item_id)->quantity);

        // การเงินส่งกลับ แต่รายการไม่เปลี่ยน ยอดรับเข้าต้องไม่ถูกกลับหรือรับซ้ำ
        $service->processFinancePayout($received, 'fix_required', 'ตรวจจำนวนอีกครั้ง', null, 40);
        $this->post($url, ['discrepancy_reason' => 'นับแล้วครบ', 'counted_qty' => 2, 'intake_condition' => 'usable', 'return_to_sent_back' => 0])->assertSessionHas('success');
        $again = $service->warehouseIntake($received, $store->id, 2, 'usable');
        $this->assertSame([2, 'pending'], [(int) StockItem::find($again->second_hand_stock_item_id)->quantity, $again->finance_review_status]);
    }

    public function test_dio_warehouse_can_move_stock_while_the_requisition_is_being_fixed(): void
    {
        $counts = app(StockCountService::class);
        $movements = app(StockMovementService::class);
        $counter = $this->user(['count stock']);
        $creator = $this->user();
        $item = $this->item(10, $this->warehouse()->id);
        $count = null;
        $this->assertNotifies($counter, function () use (&$count, $counts, $item, $creator) {
            $count = $counts->createCount((int) $item->warehouse_id, null, null, 1, $creator->id, true, [$item->id]);
        }, 'เปิดใบนับ');
        $line = $count->items->first()->id;
        $counts->recordCount($count, [$line => ['counted_qty' => 8]], $counter->id);
        // ข้อ 20: หลังส่งผลนับแล้ว คลังรับ–จ่ายได้
        $this->assertNotifies($creator, fn () => $counts->returnToDisbursement($count, 300, 'ลงรายการตกหล่น', null), 'พักใบนับ');
        $movements->issue($item->id, 2, null, 1, 900);
        $this->assertSame(8, $this->qty($item));

        $counts->resumeFromHold($count, 300, 'recount', 'แก้แล้ว');
        $this->assertBlocked(fn () => $movements->issue($item->id, 1, null, 1, 900));
        // ข้อ 19: นับซ้ำแล้วตรงทุกบรรทัด จบทันทีเป็น verified
        $recounted = $counts->recordCount($count, [$line => ['counted_qty' => 8]], $counter->id);
        $this->assertSame([8, 0, 'verified'], [(int) $recounted->items[0]->system_qty, (int) $recounted->items[0]->diff_qty, $recounted->status]);
        $this->assertSame(__('นับตรง จบการตรวจนับ'), $recounted->statusLabel());
    }

    public function test_dio_requisition_queue_shows_only_the_step_each_role_must_do(): void
    {
        $flow = app(StockRequisitionE2eService::class);
        $make = fn (string $status) => tap($this->requisition($this->item(), 1))->update(['status' => $status]);
        $pending = $make('submitted');
        $executive = $make('pending_executive_approval');
        $approved = $make('approved');
        $payroll = $flow->disburse($this->requisition($this->item(), 1), 900);
        $ids = [$pending->id, $executive->id, $approved->id, $payroll->id];
        $see = fn (array $permissions) => array_values(array_intersect($ids, app(WarehouseDashboardService::class)
            ->getDashboardData($this->user($permissions), 1)['flow01_queues']->pluck('id')->all()));

        $this->assertSame([], $see(['approve stock requisition']));
        $this->assertEqualsCanonicalizing([$pending->id, $approved->id], $see(['disburse stock requisition']));
        $this->staffChecked($pending);
        $this->assertSame([$pending->id], $see(['approve stock requisition']));
        $this->assertSame([$executive->id], $see(['executive approve stock requisition']));
        $this->assertSame([$approved->id], $see(['disburse stock requisition']));
        // WPF-07: จ่ายของคิดเงินแล้วรอการเงินตรวจยอดหักเงินเดือน
        $this->assertSame([$payroll->id], $see(['verify 3way match']));
        $this->assertSame([], $see(['manage stock requisition']));
    }
}
