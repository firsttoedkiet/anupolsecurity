<?php

namespace Tests\Feature\Warehouse;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\UniformReturn;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Warehouse;
use App\Services\StockCountService;
use App\Services\StockRequisitionAccess;
use App\Services\StockRequisitionE2eService;
use App\Services\StockRequisitionPayrollDeductionService;
use App\Services\UniformReturnService;
use App\Services\Warehouse\WarehouseDashboardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * WPF-01 ถึง WPF-07 ตาม WAREHOUSE_PROCUREMENT_FIX_SPEC_2026-12-29
 */
class WarehouseProcurementFixSpecTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function user(array $permissions = []): User
    {
        $user = User::create([
            'name' => 'WPF ' . uniqid(),
            'email' => 'wpf_' . uniqid() . '@example.test',
            'password' => Hash::make('password123'),
            'type' => 'manager',
            'parent_id' => 1,
            'is_active' => 1,
        ]);
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    private function warehouse(int $parentId = 1): Warehouse
    {
        return Warehouse::create(['code' => 'WPF-' . uniqid(), 'name' => 'WPF ' . uniqid(), 'parent_id' => $parentId]);
    }

    private function item(int $quantity = 10, ?int $warehouseId = null): StockItem
    {
        return StockItem::create([
            'equipment_code' => 'EQ-WPF-' . uniqid(),
            'name' => 'Shirt ' . uniqid(),
            'quantity' => $quantity,
            'unit_price' => 100,
            'selling_price' => 250,
            'guard_deduct_price' => 250,
            'warehouse_id' => $warehouseId,
            'parent_id' => 1,
        ]);
    }

    private function purchaseOrder(StockItem $item, array $attributes = []): PurchaseOrder
    {
        $po = PurchaseOrder::create(array_merge([
            'document_no' => 'FM-WPF-' . uniqid(),
            'reference_no' => 'PO-WPF-' . uniqid(),
            'to' => 'WPF Vendor',
            'order_date' => now()->toDateString(),
            'payment_term_type' => 'cod',
            'status' => 'submitted',
            'parent_id' => 1,
            'created_by' => 1,
        ], $attributes));
        PurchaseOrderItem::create(['purchase_order_id' => $po->id, 'stock_item_id' => $item->id, 'item_name' => $item->name, 'quantity' => 10, 'unit' => 'ตัว', 'unit_price' => 100]);

        return $po->fresh('items');
    }

    private function receiptForm(PurchaseOrder $po, string $action, array $extra = []): array
    {
        $line = $po->items->first();

        return array_merge([
            'purchase_order_id' => encrypt($po->id),
            'receipt_date' => now()->toDateString(),
            'submit_action' => $action,
            'items' => [[
                'purchase_order_item_id' => $line->id, 'item_name' => $line->item_name, 'unit' => 'ตัว',
                'order_quantity' => 10, 'received_quantity' => 10, 'unit_price' => 100,
            ]],
        ], $extra);
    }

    private function receiptOf(PurchaseOrder $po): GoodsReceipt
    {
        return GoodsReceipt::where('purchase_order_id', $po->id)->latest('id')->firstOrFail();
    }

    private function withSignature(User $user): User
    {
        $path = 'e-signatures/user-' . $user->id . '.png';
        Storage::disk('local')->put($path, 'png');
        $user->forceFill(['e_signature_path' => $path])->save();

        return $user;
    }

    private function noticesFor(User $user, string $title)
    {
        return UserNotification::where('user_id', $user->id)->where('title', 'like', $title . '%')->get();
    }

    // ==================== WPF-01 ====================

    public function test_wpf01_purchase_request_draft_and_submit_on_create_and_edit(): void
    {
        $maker = $this->user(['create purchase request', 'edit purchase request', 'manage purchase request']);
        $head = $this->user(['approve purchase request']);
        $item = $this->item(10, $this->warehouse()->id);
        $form = fn (string $action) => [
            'department' => 'คลัง', 'requester_id' => $maker->id, 'request_date' => now()->toDateString(),
            'purchase_reason' => 'เติมสต็อก', 'submit_action' => $action,
            'items' => [['stock_item_id' => $item->id, 'quantity' => 2, 'unit_price' => 100, 'required_date' => now()->toDateString()]],
        ];
        $latest = fn () => PurchaseRequest::where('created_by', $maker->id)->latest('id')->firstOrFail();

        $this->actingAs($maker)->get(route('purchase-request.create'))->assertOk()
            ->assertSee('บันทึกแบบร่าง')->assertSee('บันทึกและส่งใบขอสั่งซื้อ');
        $this->post(route('purchase-request.store'), $form('draft'))->assertSessionHas('success');
        $draft = $latest();
        $this->assertSame('draft', $draft->status);
        $this->assertCount(0, $this->noticesFor($head, 'ใบขอซื้อ'));

        $this->get(route('purchase-request.edit', encrypt($draft->id)))->assertOk()->assertSee('บันทึกและส่งใบขอสั่งซื้อ');
        $before = UserNotification::where('user_id', $head->id)->count();
        $this->put(route('purchase-request.update', encrypt($draft->id)), $form('draft'));
        $this->assertSame('draft', $draft->fresh()->status);
        $this->put(route('purchase-request.update', encrypt($draft->id)), $form('submit'))->assertSessionHas('success');
        $this->assertSame('pending', $draft->fresh()->status);
        $this->assertSame($before + 1, UserNotification::where('user_id', $head->id)->count());

        $this->post(route('purchase-request.store'), $form('submit'))->assertSessionHas('success');
        $this->assertSame('pending', $latest()->status);
        $this->assertSame(1, $latest()->items()->count());
        $this->assertSame($before + 2, UserNotification::where('user_id', $head->id)->count());
    }

    public function test_wpf01_user_without_edit_permission_only_gets_the_draft_button(): void
    {
        $maker = $this->user(['create purchase request']);
        $this->actingAs($maker)->get(route('purchase-request.create'))->assertOk()
            ->assertSee('บันทึกแบบร่าง')->assertDontSee('บันทึกและส่งใบขอสั่งซื้อ');
        $this->post(route('purchase-request.store'), ['submit_action' => 'submit'])->assertSessionHas('error');
        $this->assertSame(0, PurchaseRequest::where('created_by', $maker->id)->count());
    }

    public function test_wpf01_purchase_order_draft_and_submit_on_create_and_edit(): void
    {
        config(['warehouse.emergency_po_enabled' => true]);
        $buyer = $this->user(['create purchase order', 'edit purchase order', 'manage purchase order']);
        $head = $this->user(['approve purchase order']);
        $exec = $this->user(['approve emergency purchase order']);
        $item = $this->item();
        $approvedPr = function () use ($buyer, $item) {
            $pr = PurchaseRequest::create(['document_no' => 'PRD-' . uniqid(), 'reference_no' => 'PRR-' . uniqid(), 'department' => 'คลัง', 'requester_id' => $buyer->id, 'requester_name' => 'WPF', 'request_date' => now()->toDateString(), 'purchase_reason' => 'x', 'status' => 'submitted', 'parent_id' => 1, 'created_by' => 1]);
            PurchaseRequestItem::create(['purchase_request_id' => $pr->id, 'stock_item_id' => $item->id, 'item_name' => 'Shirt', 'quantity' => 1, 'unit' => 'ตัว', 'unit_price' => 100]);

            return $pr;
        };
        $form = fn (string $action, array $extra = []) => array_merge([
            'to' => 'Vendor', 'order_date' => now()->toDateString(), 'submit_action' => $action,
            'items' => [['item_name' => 'Shirt', 'unit' => 'ตัว', 'quantity' => 1, 'unit_price' => 100, 'stock_item_id' => $item->id]],
        ], $extra);
        $latest = fn () => PurchaseOrder::where('created_by', $buyer->id)->latest('id')->firstOrFail();
        $notices = fn (User $user) => UserNotification::where('user_id', $user->id)->count();

        $pr = $approvedPr();
        $this->actingAs($buyer)->get(route('purchase-order.create', ['from_pr' => encrypt($pr->id)]))->assertOk()
            ->assertSee('บันทึกแบบร่าง')->assertSee('บันทึกและส่งใบสั่งซื้อ');
        $this->post(route('purchase-order.store'), $form('draft', ['purchase_request_id' => encrypt($pr->id)]))->assertSessionHas('success');
        $draft = $latest();
        $this->assertSame(['draft', 0], [$draft->status, $notices($head)]);

        $this->get(route('purchase-order.edit', encrypt($draft->id)))->assertOk()->assertSee('บันทึกและส่งใบสั่งซื้อ');
        $this->put(route('purchase-order.update', encrypt($draft->id)), $form('submit'))->assertSessionHas('success');
        $this->assertSame(['pending', 1], [$draft->fresh()->status, $notices($head)]);

        $this->post(route('purchase-order.store'), $form('submit', ['purchase_request_id' => encrypt($approvedPr()->id)]))->assertSessionHas('success');
        $this->assertSame(['pending', 2], [$latest()->status, $notices($head)]);

        // PO ฉุกเฉิน: แบบร่างยังไม่แจ้งใคร กดส่งจากหน้าแก้ไขจึงไปรออนุมัติย้อนหลัง
        $emergency = ['is_emergency' => 1, 'emergency_reason' => 'ด่วน'];
        $this->post(route('purchase-order.store'), $form('draft', $emergency))->assertSessionHas('success');
        $draft = $latest();
        $this->assertSame(['draft', 0], [$draft->status, $notices($exec)]);
        $this->put(route('purchase-order.update', encrypt($draft->id)), $form('submit'))->assertSessionHas('success');
        $this->assertSame(['emergency_pending_approval', 1], [$draft->fresh()->status, $notices($exec)]);
        $this->post(route('purchase-order.store'), $form('submit', $emergency))->assertSessionHas('success');
        $this->assertSame(['emergency_pending_approval', 2], [$latest()->status, $notices($exec)]);
    }

    public function test_purchase_request_cannot_be_ordered_twice(): void
    {
        $buyer = $this->user(['manage purchase order', 'create purchase order', 'edit purchase order']);
        $item = $this->item(0);
        $pr = PurchaseRequest::create(['document_no' => 'PR-' . uniqid(), 'reference_no' => 'PR-DUP-' . uniqid(), 'department' => 'WH', 'request_date' => now()->toDateString(), 'status' => 'submitted', 'parent_id' => 1, 'created_by' => $buyer->id]);
        PurchaseRequestItem::create(['purchase_request_id' => $pr->id, 'stock_item_id' => $item->id, 'item_name' => 'Shirt', 'quantity' => 10, 'unit' => 'ตัว', 'unit_price' => 100]);
        $order = fn (float $qty) => $this->post(route('purchase-order.store'), [
            'to' => 'Vendor', 'order_date' => now()->toDateString(), 'submit_action' => 'draft', 'purchase_request_id' => encrypt($pr->id),
            'items' => [['item_name' => 'Shirt', 'unit' => 'ตัว', 'quantity' => $qty, 'unit_price' => 100, 'stock_item_id' => $item->id]],
        ]);
        $orders = fn () => PurchaseOrder::where('purchase_request_id', $pr->id)->orderBy('id')->get();
        $form = fn () => $this->get(route('purchase-order.create', ['from_pr' => encrypt($pr->id)]));
        $list = fn () => $this->get(route('purchase-order.create-from-pr'))->assertOk();

        $this->actingAs($buyer);
        $order(6)->assertSessionHas('success');
        $form()->assertOk()->assertSee('value="4"', false);
        $order(5)->assertSessionHas('error');
        $order(4)->assertSessionHas('success');
        $this->assertCount(2, $orders());

        // สั่งครบแล้ว: ไม่อยู่ในรายการ เปิดฟอร์มหรือส่งตรงก็ไม่ได้
        $list()->assertDontSee($pr->reference_no);
        $form()->assertRedirect(route('purchase-order.create-from-pr'));
        $order(1)->assertSessionHas('error');
        $this->put(route('purchase-order.update', encrypt($orders()[1]->id)), [
            'to' => 'Vendor', 'order_date' => now()->toDateString(), 'submit_action' => 'draft',
            'items' => [['item_name' => 'Shirt', 'unit' => 'ตัว', 'quantity' => 5, 'unit_price' => 100, 'stock_item_id' => $item->id]],
        ])->assertSessionHas('error');
        $this->assertSame([6.0, 4.0], $orders()->map(fn ($po) => (float) $po->items()->sum('quantity'))->all());

        // ยกเลิกใบหนึ่ง จำนวนกลับมาสั่งได้
        $orders()[1]->forceFill(['status' => 'cancelled'])->save();
        $list()->assertSee($pr->reference_no);

        // ใบที่ปิดนับเท่าที่รับจริง: รับ 6 จาก 6 เหลือสั่งได้ 4
        $first = $orders()[0];
        $first->forceFill(['status' => 'closed'])->save();
        $receipt = GoodsReceipt::create(['reference_no' => 'GR-' . uniqid(), 'purchase_order_id' => $first->id, 'receipt_date' => now()->toDateString(), 'status' => 'received', 'parent_id' => 1, 'created_by' => $buyer->id]);
        GoodsReceiptItem::create(['goods_receipt_id' => $receipt->id, 'stock_item_id' => $item->id, 'purchase_order_item_id' => $first->items()->value('id'), 'item_name' => 'Shirt', 'unit' => 'ตัว', 'order_quantity' => 6, 'received_quantity' => 6, 'unit_price' => 100]);
        $order(5)->assertSessionHas('error');
        $order(4)->assertSessionHas('success');
        $form()->assertRedirect(route('purchase-order.create-from-pr'));
    }

    public function test_wpf01_goods_receipt_draft_and_confirm_on_create_and_edit(): void
    {
        $store = $this->user(['create goods receipt', 'edit goods receipt', 'manage goods receipt']);
        $item = $this->item(0);
        $po = $this->purchaseOrder($item);

        $this->actingAs($store)->get(route('goods-receipt.create', ['from_po' => encrypt($po->id)]))->assertOk()
            ->assertSee('บันทึกแบบร่าง')->assertSee('บันทึกและยืนยันรับของ')->assertSee('multipart/form-data');
        $this->post(route('goods-receipt.store'), $this->receiptForm($po, 'draft'))->assertSessionHas('success');
        $gr = $this->receiptOf($po);
        $this->assertSame(['draft', 0], [$gr->status, (int) $item->fresh()->quantity]);

        // ยืนยันไม่ผ่าน (ใบสั่งซื้อไม่พร้อมรับของ) ข้อมูลต้องยังอยู่เป็นแบบร่าง
        $this->get(route('goods-receipt.edit', encrypt($gr->id)))->assertOk()->assertSee('บันทึกและยืนยันรับของ');
        $po->forceFill(['status' => 'pending'])->save();
        $this->put(route('goods-receipt.update', encrypt($gr->id)), $this->receiptForm($po, 'confirm', ['notes' => 'เก็บไว้']))
            ->assertSessionHas('error')->assertRedirectContains('/edit');
        $gr->refresh();
        $this->assertSame(['draft', 'เก็บไว้', 0], [$gr->status, $gr->notes, (int) $item->fresh()->quantity]);

        $po->forceFill(['status' => 'submitted'])->save();
        $this->withSignature($store);
        $this->put(route('goods-receipt.update', encrypt($gr->id)), $this->receiptForm($po, 'confirm'))->assertSessionHas('success');
        $gr->refresh();
        $this->assertSame(['received', 10], [$gr->status, (int) $item->fresh()->quantity]);
        Storage::disk('public')->assertExists($gr->receiver_signature);

        $second = $this->purchaseOrder($item);
        $this->post(route('goods-receipt.store'), $this->receiptForm($second, 'confirm'))->assertSessionHas('success');
        $this->assertSame(['received', 20], [$this->receiptOf($second)->status, (int) $item->fresh()->quantity]);
    }

    public function test_wpf01_requisition_buttons_match_the_other_documents(): void
    {
        $this->actingAs($this->user(['create stock requisition']))->get(route('stock-requisition.create'))->assertOk()
            ->assertSee('บันทึกแบบร่าง')->assertSee('btn-outline-secondary', false)->assertDontSee('>บันทึกร่าง<', false);
    }

    // ==================== WPF-02 ====================

    public function test_wpf02_confirmed_receipt_notifies_head_and_ceo_who_can_only_view(): void
    {
        $store = $this->withSignature($this->user(['create goods receipt', 'edit goods receipt', 'manage goods receipt']));
        $head = $this->user(['approve purchase order', 'approve stock requisition']);
        $exec = $this->user(['executive approve purchase order']);
        $ceo = $this->user();
        $ceo->assignRole(Role::firstOrCreate(['name' => 'CEO', 'guard_name' => 'web', 'parent_id' => 1]));
        $other = $this->user(['manage stock']);
        $po = $this->purchaseOrder($this->item(0));

        $this->actingAs($store)->post(route('goods-receipt.store'), $this->receiptForm($po, 'confirm'))->assertSessionHas('success');
        $gr = $this->receiptOf($po);
        $title = 'ยืนยันรับของเข้าคลังแล้ว: ' . $gr->reference_no;
        foreach ([$head, $exec, $ceo] as $receiver) {
            $notices = $this->noticesFor($receiver, $title);
            $this->assertCount(1, $notices);
            $this->assertStringContainsString($po->reference_no, $notices->first()->body);
            $this->assertStringContainsString('รวม 10 หน่วย', $notices->first()->body);
        }
        $this->assertCount(0, $this->noticesFor($other, $title));

        $draft = GoodsReceipt::create(['reference_no' => 'GR-WPF-' . uniqid(), 'receipt_date' => now()->toDateString(), 'status' => 'draft', 'receiver_signature' => 'x.png', 'parent_id' => 1, 'created_by' => 1]);
        foreach ([$head, $ceo] as $viewer) {
            $this->actingAs($viewer)->get(route('goods-receipt.show', encrypt($gr->id)))->assertOk()
                ->assertSee('ดูตัวอย่างใบรับของ (Preview)')->assertSee('grPreviewModal', false);
            $this->get(route('goods-receipt.print', ['id' => encrypt($gr->id), 'embed' => 1]))->assertOk()
                ->assertSee($gr->reference_no)->assertSee('.pc-sidebar', false);
            $this->get(route('goods-receipt.edit', encrypt($draft->id)))->assertSessionHas('error');
            $this->post(route('goods-receipt.confirm', encrypt($draft->id)))->assertSessionHas('error');
            $this->assertSame('draft', $draft->fresh()->status);
        }
        $this->actingAs($other)->get(route('goods-receipt.show', encrypt($gr->id)))->assertRedirect();
        $this->get(route('goods-receipt.print', encrypt($gr->id)))->assertRedirect();
    }

    public function test_wpf02_receipt_without_purchase_order_still_notifies(): void
    {
        $head = $this->user(['approve stock requisition']);
        $gr = GoodsReceipt::create(['reference_no' => 'GR-WPF-' . uniqid(), 'receipt_date' => now()->toDateString(), 'status' => 'draft', 'parent_id' => 1, 'created_by' => 1]);
        GoodsReceiptItem::create(['goods_receipt_id' => $gr->id, 'stock_item_id' => $this->item()->id, 'item_name' => 'Shirt', 'unit' => 'ตัว', 'order_quantity' => 3, 'received_quantity' => 3, 'unit_price' => 100]);
        app(\App\Services\GoodsReceiptService::class)->confirmReceipt($gr, 1);
        $this->assertCount(1, $this->noticesFor($head, 'ยืนยันรับของเข้าคลังแล้ว: ' . $gr->reference_no));
    }

    // ==================== WPF-03 ====================

    public function test_wpf03_vendor_invoice_travels_from_receipt_to_finance_and_back(): void
    {
        $store = $this->withSignature($this->user(['create goods receipt', 'edit goods receipt', 'manage goods receipt']));
        $finance = $this->user(['verify 3way match']);
        $buyer = $this->user(['create purchase order', 'manage goods receipt']);
        $po = $this->purchaseOrder($this->item(0));
        $pdf = fn (string $name) => UploadedFile::fake()->create($name, 20, 'application/pdf');

        $this->actingAs($store)->post(route('goods-receipt.store'), $this->receiptForm($po, 'draft', ['vendor_invoice_attachment' => UploadedFile::fake()->create('x.exe', 5)]))->assertSessionHas('error');
        $this->assertSame(0, GoodsReceipt::where('purchase_order_id', $po->id)->count());

        $this->post(route('goods-receipt.store'), $this->receiptForm($po, 'draft', ['invoice_no' => 'INV-WPF-1', 'vendor_invoice_attachment' => $pdf('a.pdf')]))->assertSessionHas('success');
        $gr = $this->receiptOf($po);
        $first = $gr->vendor_invoice_attachment;
        $this->assertStringStartsWith('warehouse/vendor_invoices/', $first);
        Storage::disk('public')->assertExists($first);

        // แก้ไขพร้อมไฟล์ใหม่ต้องแทนไฟล์เดิม และแก้โดยไม่แนบต้องไม่ทำไฟล์หาย
        $this->put(route('goods-receipt.update', encrypt($gr->id)), $this->receiptForm($po, 'draft', ['invoice_no' => 'INV-WPF-2', 'vendor_invoice_attachment' => $pdf('b.pdf')]))->assertSessionHas('success');
        $second = $gr->fresh()->vendor_invoice_attachment;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        $this->put(route('goods-receipt.update', encrypt($gr->id)), $this->receiptForm($po, 'confirm', ['invoice_no' => 'INV-WPF-2']))->assertSessionHas('success');
        $gr->refresh();
        $this->assertSame([$second, 'INV-WPF-2', 'received'], [$gr->vendor_invoice_attachment, $gr->invoice_no, $gr->status]);
        $notice = $this->noticesFor($finance, 'ใบรับของรอตรวจเอกสารจ่ายเงิน')->first();
        $this->assertStringContainsString('INV-WPF-2', $notice->body);

        $this->actingAs($finance)->get(route('goods-receipt.show', encrypt($gr->id)))->assertOk()
            ->assertSee('ดูไฟล์ใบแจ้งหนี้')->assertSee($second, false)->assertSee('value="INV-WPF-2"', false);

        $this->post(route('goods-receipt.3way-match', $gr->id), ['invoice_no' => 'INV-WPF-2', 'invoice_amount' => 1, 'action' => 'hold', 'discrepancy_type' => 'wrong_amount', 'hold_reason' => 'ยอดไม่ตรง', 'vendor_invoice_attachment' => $pdf('c.pdf')])->assertSessionHas('success');
        $third = $gr->fresh()->vendor_invoice_attachment;
        $this->assertNotSame($second, $third);
        // ส่งให้การเงินแล้ว ไฟล์เดิมต้องอยู่เป็นหลักฐาน (Feedback #6)
        Storage::disk('public')->assertExists($second);

        $this->actingAs($buyer)->post(route('goods-receipt.3way-resubmit', $gr->id), ['invoice_no' => 'INV-WPF-3', 'invoice_amount' => 1000, 'vendor_invoice_attachment' => $pdf('d.pdf')])->assertSessionHas('success');
        $fourth = $gr->fresh()->vendor_invoice_attachment;
        $this->assertNotSame($third, $fourth);
        Storage::disk('public')->assertExists($fourth);
        $this->get(route('goods-receipt.show', encrypt($gr->id)))->assertOk()->assertSee($fourth, false);
    }

    // ==================== WPF-04 ====================

    private function buybackRequest(User $employee, StockItem $item): UniformReturn
    {
        return UniformReturn::create([
            'parent_id' => 1, 'return_no' => UniformReturn::generateReturnNo(1), 'guard_user_id' => $employee->id,
            'stock_item_id' => $item->id, 'quantity' => 2, 'condition_status' => 'usable', 'months_worked' => 0,
            'original_price' => 500, 'refund_rate' => null, 'refund_amount' => 0, 'credit_amount' => 0, 'resale_price' => 0,
            'accounting_status' => 'pending_accounting', 'approval_status' => 'requested',
            'returned_at' => now()->toDateString(), 'created_by' => $employee->id,
        ]);
    }

    public function test_wpf04_warehouse_types_the_buyback_price_and_no_percentage_is_shown(): void
    {
        $store = $this->user(['manage stock']);
        $approver = $this->user(['approve uniform buyback', 'manage stock']);
        $employee = $this->user();
        $item = $this->item();
        $return = $this->buybackRequest($employee, $item);
        $form = ['buyback_request_id' => $return->id, 'stock_item_id' => $item->id, 'quantity' => 2, 'months_worked' => 6, 'returned_at' => now()->toDateString(), 'condition_status' => 'usable', 'original_price' => 500];

        $this->actingAs($store)->get(route('uniform-return.create', ['request' => $return->id]))->assertOk()
            ->assertSee('ราคาที่เสนอรับซื้อคืน (บาท)')->assertSee('name="refund_amount"', false)->assertDontSee('อัตราคืนเงิน');
        $this->post(route('uniform-return.submit-buyback'), $form)->assertSessionHasErrors('refund_amount');
        $this->post(route('uniform-return.submit-buyback'), $form + ['refund_amount' => '320.00', 'refund_rate' => 0.5])->assertSessionHas('success');
        $return->refresh();
        $this->assertSame([320.0, null, 250.0], [(float) $return->refund_amount, $return->refund_rate, (float) $return->resale_price]);

        $this->get(route('uniform-return.show', $return->id))->assertOk()->assertSee('320.00')->assertSee('ราคาเต็มตั้งต้น (อ้างอิง)')->assertDontSee('อัตราคืนเงิน');
        $this->get(route('uniform-return.index'))->assertOk()->assertSee('320.00')->assertDontSee('อัตราคืนเงิน')->assertDontSee('(50%)');

        // ผู้อนุมัติเปลี่ยนราคา ต้องให้พนักงานตกลงใหม่ก่อน
        $service = app(UniformReturnService::class);
        $service->recordEmployeeAgreement($return, true, null, $employee->id);
        $this->actingAs($approver)->get(route('uniform-return.show', $return->id))->assertOk()->assertDontSee('อัตราคืนเงิน');
        $this->post(route('uniform-return.approve-buyback', $return->id), ['refund_amount' => 300])
            ->assertSessionHas('warning', 'เปลี่ยนราคารับซื้อคืนแล้ว ต้องให้พนักงานตกลงใหม่ก่อนอนุมัติ');
        $return->refresh();
        $this->assertSame([300.0, null, 'pending'], [(float) $return->refund_amount, $return->employee_agreed, $return->approval_status]);
        $service->recordEmployeeAgreement($return, true, null, $employee->id);
        $this->post(route('uniform-return.approve-buyback', $return->id), ['refund_amount' => 300])->assertSessionHas('success');
        $return->refresh();
        $this->assertSame(['approved', 300.0], [$return->approval_status, (float) $return->credit_amount]);
    }

    public function test_wpf04_rejected_uniform_needs_no_price(): void
    {
        $item = $this->item();
        $return = $this->buybackRequest($this->user(), $item);
        $this->actingAs($this->user(['manage stock']))->post(route('uniform-return.submit-buyback'), [
            'buyback_request_id' => $return->id, 'stock_item_id' => $item->id, 'quantity' => 2, 'months_worked' => 6,
            'returned_at' => now()->toDateString(), 'condition_status' => 'rejected', 'rejection_reason' => 'ขาด',
        ])->assertSessionHas('success');
        $this->assertSame(['rejected', 0.0], [$return->fresh()->approval_status, (float) $return->fresh()->refund_amount]);
    }

    // ==================== WPF-05 ====================

    public function test_wpf05_count_selected_items_whole_warehouse_or_every_warehouse(): void
    {
        $counter = $this->user(['manage stock', 'count stock']);
        $first = $this->warehouse();
        $second = $this->warehouse();
        $empty = $this->warehouse();
        $a = $this->item(5, $first->id);
        $b = $this->item(6, $first->id);
        $c = $this->item(7, $second->id);
        $form = fn (array $data) => $data + ['count_date' => now()->toDateString(), 'count_time' => now()->format('H:i')];
        $latest = fn () => StockCount::where('created_by', $counter->id)->latest('id')->firstOrFail();
        $ids = fn (StockCount $count) => $count->items()->pluck('stock_item_id')->sort()->values()->all();

        $this->actingAs($counter)->get(route('stock-count.create'))->assertOk()
            ->assertSee('นับทุกรายการในคลัง (ทั้งหมด)')->assertSee('ล้างที่เลือก')->assertSee('value="all"', false)
            ->assertSee('type="checkbox"', false)->assertDontSee('multiple size', false);

        $this->post(route('stock-count.store'), $form(['warehouse_id' => $first->id, 'count_scope' => 'selected', 'stock_item_ids' => [$a->id]]))->assertSessionHas('success');
        $this->assertSame([$a->id], $ids($latest()));
        app(StockCountService::class)->cancel($latest(), $counter->id, 'จบรอบ');
        $this->post(route('stock-count.store'), $form(['warehouse_id' => $first->id, 'count_scope' => 'all']))->assertSessionHas('success');
        $this->assertSame([$a->id, $b->id], $ids($latest()));
        app(StockCountService::class)->cancel($latest(), $counter->id, 'จบรอบ');
        $made = StockCount::where('created_by', $counter->id)->count();
        $this->post(route('stock-count.store'), $form(['warehouse_id' => $first->id, 'count_scope' => 'selected']))->assertSessionHas('error');
        $this->assertSame($made, StockCount::where('created_by', $counter->id)->count());

        $this->post(route('stock-count.store'), $form(['warehouse_id' => 'all', 'stock_item_ids' => [$a->id]]))
            ->assertRedirect(route('stock-count.index'))->assertSessionHas('success');
        $new = StockCount::where('created_by', $counter->id)->orderBy('id')->skip($made)->take(1000)->get()->keyBy('warehouse_id');
        $expected = StockItem::where('parent_id', 1)->whereIn('warehouse_id', Warehouse::where('parent_id', 1)->pluck('id'))->distinct()->count('warehouse_id');
        $this->assertCount($expected, $new);
        $this->assertSame([$a->id, $b->id], $ids($new[$first->id]));
        $this->assertSame([$c->id], $ids($new[$second->id]));
        $this->assertFalse($new->has($empty->id));
        $this->assertSame(7, (int) $new[$second->id]->items()->first()->system_qty);
    }

    // ==================== WPF-06 ====================

    public function test_an_item_can_only_be_in_one_open_count(): void
    {
        $warehouse = $this->warehouse();
        $a = $this->item(10, $warehouse->id);
        $b = $this->item(10, $warehouse->id);
        $counter = $this->user(['manage stock', 'count stock']);
        $open = fn (array $ids) => $this->actingAs($counter)->post(route('stock-count.store'), [
            'warehouse_id' => $warehouse->id, 'count_date' => now()->toDateString(),
            'count_scope' => $ids ? 'selected' : 'all', 'stock_item_ids' => $ids,
        ]);
        $counts = fn () => StockCount::where('warehouse_id', $warehouse->id)->orderBy('id')->get();

        $open([$a->id])->assertSessionHas('success');
        $first = $counts()[0];
        // ซ้ำทั้งแบบเลือกรายการและทั้งคลัง ไม่ว่าใบเดิมอยู่ขั้นใดที่ยังไม่ปิด และต้องไม่มีใบค้างจากการสร้างไม่สำเร็จ
        foreach (['draft', 'recount', 'rejected', 'counted', 'verified_pending_approval', 'on_hold'] as $status) {
            $first->forceFill(['status' => $status])->save();
            $open([$a->id])->assertSessionHas('error');
            $this->assertStringContainsString($first->count_no, session('error'));
            $open([])->assertSessionHas('error');
            $this->assertCount(1, $counts());
        }

        $open([$b->id])->assertSessionHas('success');
        foreach ($counts() as $count) {
            app(StockCountService::class)->cancel($count, $counter->id, 'เปิดผิด');
        }
        $open([])->assertSessionHas('success');
        $this->assertCount(3, $counts());
        $this->assertSame(2, $counts()[2]->items()->count());
    }

    public function test_wpf06_count_pages_stay_compact_and_bulk_causes_can_be_sent(): void
    {
        $maker = $this->user(['manage stock', 'count stock']);
        $warehouse = $this->warehouse();
        $items = [$this->item(5, $warehouse->id), $this->item(6, $warehouse->id), $this->item(7, $warehouse->id)];
        $service = app(StockCountService::class);
        $count = $service->createCount($warehouse->id, now()->toDateString(), null, 1, 1);

        // ก่อนส่งผลนับ หน้าจอต้องไม่บอกผลต่าง
        $this->actingAs($maker)->get(route('stock-count.count-form', $count->id))->assertOk()
            ->assertSee('count-entry-search', false)->assertSee('max-height: 520px', false)->assertSee('wh-scroll-table', false);
        $this->get(route('stock-count.show', $count->id))->assertOk()->assertSee('ทั้งหมด (3)')
            ->assertDontSee('data-count-filter="variance"', false)->assertDontSee('data-state=', false);

        $qty = fn (array $counted) => ['items' => $count->items()->orderBy('id')->pluck('id')->mapWithKeys(fn ($id, $i) => [$id => ['counted_qty' => $counted[$i], 'item_condition' => 'new']])->all()];
        $this->post(route('stock-count.count', $count->id), $qty([4, 6, 9]))->assertSessionMissing('error');
        $this->get(route('stock-count.show', $count->id))->assertOk()
            ->assertSee('มีผลต่าง (2)')->assertSee('ตรงตามระบบ (1)')->assertSee('ยังไม่ระบุสาเหตุ (2)')
            ->assertSee('max-height: 460px', false)->assertSee('max-height: 360px', false)->assertSee('max-height: 320px', false)
            ->assertSee('ใช้กับรายการที่ยังว่างทั้งหมด')->assertSee('ใช้กับทุกรายการ')->assertSee('count-table-size', false);

        $causes = $count->fresh('items')->varianceItems()->mapWithKeys(fn ($it) => [$it->id => ['adjustment_reason' => 'นับผิดรอบก่อน', 'proposed_adjust_qty' => $it->diff_qty]])->all();
        $this->post(route('stock-count.explain-variance', $count->id), ['items' => $causes])->assertSessionHas('success');
        $this->assertNotNull($count->fresh()->variance_explained_at);
        $this->get(route('stock-count.show', $count->id))->assertOk()->assertSee('ยังไม่ระบุสาเหตุ (0)')->assertSee('นับผิดรอบก่อน');
        $this->assertStringContainsString('position: sticky', file_get_contents(public_path('css/warehouse-ui.css')));
    }

    public function test_wpf06_count_without_variance_renders(): void
    {
        $warehouse = $this->warehouse();
        $this->item(5, $warehouse->id);
        $count = app(StockCountService::class)->createCount($warehouse->id, now()->toDateString(), null, 1, 1);
        $count->items()->update(['counted_qty' => 5, 'diff_qty' => 0]);
        $count->update(['status' => 'counted']);
        $this->actingAs($this->user(['manage stock', 'count stock']))->get(route('stock-count.show', $count->id))->assertOk()
            ->assertSee('มีผลต่าง (0)')->assertSee('ตรงตามระบบ (1)')->assertDontSee('id="bulk-cause"', false);
    }

    // ==================== WPF-07 ====================

    private function approvedRequisition(array $attributes = [], bool $chargeable = true): StockRequisition
    {
        $requester = $this->user();
        $req = StockRequisition::create(array_merge([
            'requisition_no' => 'REQ-WPF-' . uniqid(), 'requester_id' => $requester->id, 'requester_name' => $requester->name,
            'purpose' => 'operational', 'requisition_date' => now()->toDateString(), 'status' => 'approved',
            'billing_type' => $chargeable ? 'chargeable' : 'no_charge', 'payroll_deduction_mode' => 'full',
            'parent_id' => 1, 'created_by' => $requester->id,
        ], $attributes));
        StockRequisitionItem::create([
            'stock_requisition_id' => $req->id, 'stock_item_id' => $this->item(20)->id, 'quantity' => 2,
            'unit' => 'ตัว', 'unit_price' => 250, 'is_chargeable' => $chargeable,
        ]);

        return $req;
    }

    private function december(User $user): float
    {
        return app(StockRequisitionPayrollDeductionService::class)->totalForUserInPeriod($user->id, 1, now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString());
    }

    public function test_wpf07_disbursing_a_charged_requisition_notifies_finance_only_when_charged(): void
    {
        $finance = $this->user(['verify 3way match']);
        $flow = app(StockRequisitionE2eService::class);

        $flow->disburse($this->approvedRequisition([], false), 900, null, 'office');
        $this->assertCount(0, $this->noticesFor($finance, 'รอตรวจสอบยอดหักเงินเดือน'));

        $req = $flow->disburse($this->approvedRequisition(), 900, null, 'office');
        $notices = $this->noticesFor($finance, 'รอตรวจสอบยอดหักเงินเดือน: ' . $req->requisition_no);
        $this->assertCount(1, $notices);
        $this->assertTrue($req->canFinanceVerifyPayroll());
    }

    public function test_wpf07_finance_first_then_requester_deducts(): void
    {
        $finance = $this->user(['verify 3way match']);
        $req = app(StockRequisitionE2eService::class)->disburse($this->approvedRequisition(), 900, null, 'office');
        $requester = User::find($req->requester_id);
        $show = route('stock-requisition.show', encrypt($req->id));

        $this->actingAs($finance)->get($show)->assertOk()
            ->assertSee('ฝ่ายการเงิน: ตรวจสอบและยืนยันยอดหักเงินเดือน')->assertSee('ยืนยันผลหักเงินเดือนส่งกลับระบบ')
            ->assertSeeInOrder(['ต้นทุนต่อหน่วย', 'ราคาที่คิดกับพนักงาน', priceFormat(100), priceFormat(250), 'กำไรโดยประมาณ', priceFormat(300)])
            ->assertSee('value="' . now()->format('Y-m') . '"', false);
        $this->get(route('stock-requisition.index', ['status' => 'awaiting_finance']))->assertOk()->assertSee($req->requisition_no);
        $this->assertTrue(app(WarehouseDashboardService::class)->getDashboardData($finance, 1)['flow01_queues']->contains('id', $req->id));

        $this->post(route('stock-requisition.confirm-payroll', $req->id), ['payroll_period' => 'x'])->assertSessionHasErrors('payroll_period');
        $this->post(route('stock-requisition.confirm-payroll', $req->id), ['payroll_period' => now()->format('Y-m')])->assertSessionHas('success');

        $checked = $req->fresh();
        $this->assertSame('pending_deduction', $checked->payroll_deduction_status);
        $this->assertSame($finance->id, (int) $checked->payroll_verified_by);
        $this->assertSame(0.0, $this->december($requester));
        $this->assertCount(1, $this->noticesFor($requester, 'การเงินตรวจสอบยอดเบิกอุปกรณ์แล้ว'));
        $this->get($show)->assertOk()->assertSee('การเงินตรวจยอดหักเงินเดือนแล้ว')->assertSee($finance->name)->assertDontSee('ยืนยันผลหักเงินเดือนส่งกลับระบบ');
        $this->get(route('stock-requisition.index', ['status' => 'awaiting_finance']))->assertOk()
            ->assertViewHas('requisitions', fn ($rows) => !$rows->contains('id', $req->id));
        $this->post(route('stock-requisition.confirm-payroll', $req->id), ['payroll_period' => now()->format('Y-m')])->assertSessionHas('error');

        $this->actingAs($requester)->post(route('stock-requisition.confirm-receipt', $req->id))->assertSessionHas('success');
        $this->assertSame('deducted', $req->fresh()->payroll_deduction_status);
        $this->assertSame(300.0, (float) $req->fresh()->total_profit_amount);
        $this->assertSame(500.0, $this->december($requester));
        $this->assertCount(1, $this->noticesFor($finance, 'บันทึกหักเงินเดือนแล้ว'));
        $this->assertCount(1, $this->noticesFor($requester, 'แจ้งผลการหักเงินเดือนค่าเบิกอุปกรณ์'));
    }

    public function test_only_the_requester_can_confirm_receipt_or_report_a_shortage(): void
    {
        $req = app(StockRequisitionE2eService::class)->disburse($this->approvedRequisition(), 900, null, 'office');
        $line = $req->items->first()->id;
        $show = route('stock-requisition.show', encrypt($req->id));
        $report = ['discrepancy_type' => 'short', 'discrepancy_notes' => 'ขาด', 'items' => [$line => ['received_qty' => 1]]];
        $buttons = ['data-bs-target="#uploadReceivedModal"', 'ยืนยันได้รับสินค้าครบถ้วน', 'แจ้งรับของไม่ครบ/ผิดรายการ'];

        foreach ([['verify 3way match', 'manage stock requisition'], ['manage stock requisition', 'disburse stock requisition', 'manage stock']] as $permissions) {
            $page = $this->actingAs($this->user($permissions))->get($show)->assertOk();
            foreach ($buttons as $button) {
                $page->assertDontSee($button, false);
            }
            $this->post(route('stock-requisition.confirm-receipt', $req->id))->assertSessionHas('error');
            $this->post(route('stock-requisition.report-discrepancy', $req->id), $report)->assertSessionHas('error');
            $this->post(route('stock-requisition.receive', encrypt($req->id)))->assertSessionHas('error');
            $this->post(route('stock-requisition.upload-received', encrypt($req->id)), ['received_attachment' => UploadedFile::fake()->image('x.jpg')])->assertSessionHas('error');
        }
        $this->assertSame('disbursed', $req->fresh()->status);
        $this->assertNull($req->fresh()->received_attachment);

        $page = $this->actingAs(User::find($req->requester_id))->get($show)->assertOk();
        foreach ($buttons as $button) {
            $page->assertSee($button, false);
        }
    }

    public function test_wpf07_requester_first_then_finance_deducts(): void
    {
        $finance = $this->user(['verify 3way match']);
        $notified = $this->user(['verify 3way match']);
        $req = app(StockRequisitionE2eService::class)->disburse($this->approvedRequisition(), 900, null, 'office');
        $requester = User::find($req->requester_id);

        $this->actingAs($requester)->post(route('stock-requisition.confirm-receipt', $req->id))->assertSessionHas('success');
        $this->assertSame('completed', $req->fresh()->status);
        $this->assertSame('pending_deduction', $req->fresh()->payroll_deduction_status);
        $this->assertSame(0.0, $this->december($requester));
        $this->assertCount(2, $this->noticesFor($notified, 'รอตรวจสอบยอดหักเงินเดือน'));

        $this->actingAs($finance)->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->assertSee('ยืนยันผลหักเงินเดือนส่งกลับระบบ');
        $this->post(route('stock-requisition.confirm-payroll', $req->id), ['payroll_period' => now()->format('Y-m')])->assertSessionHas('success');
        $this->assertSame('deducted', $req->fresh()->payroll_deduction_status);
        $this->assertSame(500.0, $this->december($requester));
        $this->assertCount(1, $this->noticesFor($requester, 'แจ้งผลการหักเงินเดือนค่าเบิกอุปกรณ์'));
    }

    public function test_wpf07_items_issued_later_need_another_finance_check_and_never_deduct_twice(): void
    {
        $flow = app(StockRequisitionE2eService::class);
        $req = $this->approvedRequisition(['allow_partial_issue' => true]);
        $line = $req->items()->first();
        $requester = User::find($req->requester_id);
        $period = now()->format('Y-m');

        $flow->confirmPayrollDeductionAndNotify($flow->disburse($req, 900, [$line->id => 1], 'office'), 901, $period);
        $first = $flow->confirmReceipt($req->fresh(), $requester->id);
        $this->assertSame('partially_deducted', $first->payroll_deduction_status);
        $this->assertFalse($first->canFinanceVerifyPayroll());

        $flow->disburse($first, 900, null, 'office');
        $second = $flow->confirmReceipt($req->fresh(), $requester->id);
        $this->assertSame('partially_deducted', $second->payroll_deduction_status);
        $this->assertSame(250.0, $this->december($requester));
        $this->assertTrue($second->canFinanceVerifyPayroll());

        $this->assertSame('deducted', $flow->confirmPayrollDeductionAndNotify($second, 901, $period)->payroll_deduction_status);
        $this->assertSame(500.0, $this->december($requester));
    }

    public function test_wpf07_others_cannot_check_payroll(): void
    {
        $req = app(StockRequisitionE2eService::class)->disburse($this->approvedRequisition(), 900, null, 'office');
        // manage payroll มีในหลายบทบาทที่ไม่ใช่ฝ่ายการเงิน
        $hr = $this->user(['manage payroll']);
        $guard = $this->user(['manage payroll']);
        $guard->forceFill(['type' => 'security guard'])->save();
        $store = $this->user(['manage stock requisition', 'disburse stock requisition']);

        foreach ([$guard, $store, $hr] as $user) {
            $this->actingAs($user->fresh())->post(route('stock-requisition.confirm-payroll', $req->id), ['payroll_period' => now()->format('Y-m')])->assertSessionHas('error');
            $this->assertNull($req->fresh()->payroll_notified_at);
        }
        $this->actingAs($store)->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->assertDontSee('ยืนยันผลหักเงินเดือนส่งกลับระบบ');
        $this->assertFalse(app(StockRequisitionAccess::class)->canView($guard->fresh(), $req));
    }
}
