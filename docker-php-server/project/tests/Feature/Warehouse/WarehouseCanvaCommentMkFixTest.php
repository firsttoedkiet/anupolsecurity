<?php

namespace Tests\Feature\Warehouse;

use App\Http\Controllers\HomeController;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\StockItem;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Vendor;
use App\Models\VendorItemPrice;
use App\Services\ApprovalService;
use App\Services\GoodsReceiptService;
use App\Services\Warehouse\WarehouseDashboardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Canva "Comment MK" หน้า 33-41 หมวดคลังสินค้า
 */
class WarehouseCanvaCommentMkFixTest extends TestCase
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
            'name' => 'MK ' . uniqid(),
            'email' => 'mk_' . uniqid() . '@example.test',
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

    /** เจ้าหน้าที่คลัง ผู้จัดทำใบขอซื้อและใบสั่งซื้อ */
    private function staff(): User
    {
        return $this->user([
            'manage purchase request', 'create purchase request', 'edit purchase request',
            'manage purchase order', 'create purchase order', 'edit purchase order',
        ]);
    }

    /** หัวหน้าคลังไม่มีสิทธิ์แก้ไขใบขอซื้อ ตาม WarehousePermissionSeeder */
    private function approver(): User
    {
        return $this->user(['manage purchase request', 'approve purchase request', 'manage purchase order', 'approve purchase order']);
    }

    private function item(): StockItem
    {
        return StockItem::create([
            'equipment_code' => 'EQ-MK-' . uniqid(), 'name' => 'Shirt ' . uniqid(), 'quantity' => 0,
            'unit_price' => 100, 'selling_price' => 250, 'guard_deduct_price' => 250, 'parent_id' => 1,
        ]);
    }

    private function purchaseRequest(User $maker, string $status = 'pending', float $quantity = 7): PurchaseRequest
    {
        $pr = PurchaseRequest::create([
            'document_no' => 'PRD-MK-' . uniqid(), 'reference_no' => 'PR-MK-' . uniqid(), 'department' => 'คลัง',
            'requester_id' => $maker->id, 'requester_name' => $maker->name, 'request_date' => now()->toDateString(),
            'purchase_reason' => 'ของใกล้หมด', 'status' => $status, 'parent_id' => 1, 'created_by' => $maker->id,
        ]);
        PurchaseRequestItem::create(['purchase_request_id' => $pr->id, 'stock_item_id' => $this->item()->id, 'item_name' => 'Shirt', 'quantity' => $quantity, 'unit' => 'ตัว', 'unit_price' => 100, 'required_date' => now()->toDateString()]);

        return $pr->fresh('items');
    }

    private function purchaseOrder(User $maker, string $status = 'pending', array $attributes = []): PurchaseOrder
    {
        $po = PurchaseOrder::create(array_merge([
            'document_no' => 'FM-MK-' . uniqid(), 'reference_no' => 'PO-MK-' . uniqid(), 'to' => 'MK Vendor',
            'order_date' => now()->toDateString(), 'payment_term_type' => 'cod', 'status' => $status, 'parent_id' => 1, 'created_by' => $maker->id,
        ], $attributes));
        PurchaseOrderItem::create(['purchase_order_id' => $po->id, 'stock_item_id' => $this->item()->id, 'item_name' => 'Shirt', 'quantity' => 7, 'unit' => 'ตัว', 'unit_price' => 100]);

        return $po->fresh('items');
    }

    // ==================== หน้า 33, 35, 37 ====================

    public function test_only_the_approver_can_return_a_request_and_must_give_a_reason(): void
    {
        $staff = $this->staff();
        $head = $this->approver();
        $pr = $this->purchaseRequest($staff);
        $url = route('purchase-request.reject', encrypt($pr->id));
        $reason = ['reject_reason' => 'จำนวนมากเกินไป'];

        $this->actingAs($staff)->post($url, $reason)->assertSessionHas('error');
        $draft = $this->purchaseRequest($staff, 'draft');
        $this->post(route('purchase-request.reject', encrypt($draft->id)), $reason)->assertSessionHas('error');
        $this->assertSame(['pending', 'draft'], [$pr->fresh()->status, $draft->fresh()->status]);

        // ผู้จัดทำหรือผู้ขอซื้อที่มีสิทธิ์อนุมัติด้วย ก็ส่งกลับใบของตนเองไม่ได้
        $both = $this->user(['approve purchase request', 'edit purchase request']);
        foreach ([['created_by' => $both->id], ['requester_id' => $both->id]] as $attributes) {
            $own = $this->purchaseRequest($staff);
            $own->forceFill($attributes)->save();
            $this->actingAs($both)->post(route('purchase-request.reject', encrypt($own->id)), $reason)
                ->assertSessionHas('error', __('ผู้จัดทำเอกสารไม่สามารถส่งกลับแก้ไขรายการของตนเองได้'));
            $this->assertSame('pending', $own->fresh()->status);
        }

        $this->actingAs($head)->post($url, ['reject_reason' => '  '])->assertSessionHas('error', __('กรุณาระบุหมายเหตุ / เหตุผลที่ส่งกลับแก้ไข'));
        $this->assertSame('pending', $pr->fresh()->status);
        $this->post($url, $reason)->assertSessionHas('success');
        $this->assertSame(['rejected', 'จำนวนมากเกินไป'], [$pr->fresh()->status, $pr->fresh()->reject_reason]);

        $this->actingAs($staff)->get(route('purchase-request.show', encrypt($pr->id)))->assertOk()
            ->assertSee(__('เหตุผลที่ส่งกลับแก้ไข'))->assertSee('จำนวนมากเกินไป');
        $this->post(route('purchase-request.revise', $pr->id))->assertSessionHas('success');
        $this->assertSame('draft', $pr->fresh()->status);
        $this->post(route('purchase-request.submit', encrypt($pr->id)))->assertSessionHas('success');
        $this->assertSame('pending', $pr->fresh()->status);
    }

    public function test_request_page_shows_cancel_to_staff_and_return_to_the_approver(): void
    {
        $staff = $this->staff();
        $pr = $this->purchaseRequest($staff);
        $show = fn () => $this->get(route('purchase-request.show', encrypt($pr->id)))->assertOk();

        $this->actingAs($staff);
        $show()->assertDontSee('id="rejectModal"', false)->assertSee('id="cancelPrModal"', false);
        $this->actingAs($this->approver());
        // ตารางสินค้า > ลายเซ็น > แถบปุ่ม
        $show()->assertSee('id="rejectModal"', false)->assertDontSee('id="cancelPrModal"', false)
            ->assertSeeInOrder([__('รายการสินค้า'), 'id="purchase-request-signers"', 'class="wh-action-dock"', __('อนุมัติใบขอสั่งซื้อ')], false);

        $this->actingAs($staff)->post(route('purchase-request.cancel', $pr->id), ['cancel_reason' => 'เลิกใช้แล้ว'])->assertSessionHas('success');
        $show()->assertSee('เลิกใช้แล้ว')->assertDontSee('id="cancelPrModal"', false);
    }

    public function test_only_an_approver_who_is_not_the_maker_can_reject_an_order(): void
    {
        $staff = $this->staff();
        $reason = ['reject_reason' => 'ราคาสูง'];
        $po = $this->purchaseOrder($staff);
        $draft = $this->purchaseOrder($staff, 'draft');

        $this->actingAs($staff)->post(route('purchase-order.reject', $po->id), $reason)->assertSessionHas('error');
        $this->post(route('purchase-order.reject', $draft->id), $reason)->assertSessionHas('error');
        $this->assertSame(['pending', 'draft'], [$po->fresh()->status, $draft->fresh()->status]);
        $this->actingAs($this->approver())->post(route('purchase-order.reject', $po->id), $reason)->assertSessionHas('success');
        $this->assertSame('rejected', $po->fresh()->status);
    }

    // ==================== หน้า 33, 38, 39, 40 ลายเซ็นจากโปรไฟล์ ====================

    private function withSignature(User $user): User
    {
        $path = 'e-signatures/user-' . $user->id . '.png';
        Storage::disk('local')->put($path, 'png-' . $user->id);
        $user->forceFill(['e_signature_path' => $path])->save();

        return $user;
    }

    private function image(string $path): string
    {
        Storage::disk('public')->assertExists($path);

        return 'src="' . asset('storage/' . $path) . '"';
    }

    public function test_request_signatures_come_from_the_profile_and_the_approver_sees_them(): void
    {
        $staff = $this->withSignature($this->staff());
        $head = $this->withSignature($this->approver());
        $pr = $this->purchaseRequest($staff, 'draft');
        $show = route('purchase-request.show', encrypt($pr->id));
        $print = route('purchase-request.print', encrypt($pr->id));

        $this->actingAs($staff)->post(route('purchase-request.submit', encrypt($pr->id)))->assertSessionHas('success');
        $this->assertNull(session('warning'));
        $pr->refresh();
        $this->assertSame('png-' . $staff->id, Storage::disk('public')->get($pr->preparer_signature));
        $this->assertSame($staff->id, (int) $pr->preparer_signed_by);
        $this->assertNotNull($pr->preparer_signed_at);

        $this->actingAs($head)->get($show)->assertOk()->assertSee($this->image($pr->preparer_signature), false)
            ->assertSee('id="my-signature-bar"', false)->assertDontSee('<canvas', false);
        $this->get($print)->assertOk()->assertSee($this->image($pr->preparer_signature), false);

        // แก้ไขแล้วส่งใหม่ ลายเซ็นเดิมต้องหายและลงใหม่ตามคนที่ส่ง
        $this->post(route('purchase-request.reject', encrypt($pr->id)), ['reject_reason' => 'แก้จำนวน'])->assertSessionHas('success');
        $other = $this->staff();
        $this->actingAs($other)->post(route('purchase-request.revise', $pr->id))->assertSessionHas('success');
        $this->assertNull($pr->fresh()->preparer_signature);
        $this->post(route('purchase-request.submit', encrypt($pr->id)))->assertSessionHas('warning');
        $pr->refresh();
        $this->assertSame([null, $other->id, null], [$pr->preparer_signature, (int) $pr->preparer_signed_by, $pr->reject_reason]);
        $this->get($show)->assertOk()->assertSee($other->name);

        // หัวหน้าคลังกดอนุมัติครั้งเดียว ลงชื่อช่องอื่นแทนไม่ได้
        $this->actingAs($head)->post(route('purchase-request.signatures', encrypt($pr->id)), ['signature_reviewer' => 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1a\nx")])->assertSessionHas('success');
        $pr->refresh();
        $this->assertSame(['submitted', $head->id, null], [$pr->status, (int) $pr->approver_signed_by, $pr->reviewer_signature]);
        $this->assertSame('png-' . $head->id, Storage::disk('public')->get($pr->approver_signature));
        $this->get($print)->assertOk()->assertSee($this->image($pr->approver_signature), false)->assertSee($other->name);
    }

    public function test_requester_cannot_approve_and_an_approver_without_signature_is_shown_by_name(): void
    {
        $staff = $this->staff();
        $head = $this->approver();
        $pr = $this->purchaseRequest($staff);
        $url = route('purchase-request.signatures', encrypt($pr->id));
        $this->actingAs($staff)->post($url)->assertSessionHas('error');
        $pr->forceFill(['requester_id' => $head->id])->save();
        $this->actingAs($head)->post($url)->assertSessionHas('error');
        $this->assertSame('pending', $pr->fresh()->status);

        $pr->forceFill(['requester_id' => $staff->id])->save();
        $this->post($url)->assertSessionHas('success')->assertSessionHas('warning', \App\Services\Marketing\ApproverSignatureService::missingNotice());
        $this->assertSame(['submitted', null], [$pr->fresh()->status, $pr->fresh()->approver_signature]);
        $viewer = $this->user(['manage purchase request']);
        foreach (['show', 'print'] as $page) {
            $this->actingAs($viewer)->get(route('purchase-request.' . $page, encrypt($pr->id)))->assertOk()->assertSee($head->name);
        }
    }

    public function test_order_signatures_come_from_the_profile_in_both_routes(): void
    {
        $staff = $this->staff();
        $head = $this->withSignature($this->approver());
        $exec = $this->withSignature($this->user(['manage purchase order', 'executive approve purchase order']));
        $viewer = $this->user(['manage purchase order']);
        $routes = [
            [fn ($po) => route('purchase-order.signatures', encrypt($po->id)), fn ($po) => route('purchase-order.signatures', encrypt($po->id))],
            [fn ($po) => route('purchase-order.head-approve', $po->id), fn ($po) => route('purchase-order.executive-approve', $po->id)],
        ];
        foreach ($routes as [$headUrl, $execUrl]) {
            $po = $this->purchaseOrder($staff);
            $this->actingAs($head)->get(route('purchase-order.show', encrypt($po->id)))->assertOk()
                ->assertSee('id="my-signature-bar"', false)->assertDontSee('<canvas', false);
            $this->post($headUrl($po))->assertSessionHas('success');
            $po->refresh();
            $this->assertSame('pending_executive_approval', $po->status);
            $this->assertSame('png-' . $head->id, Storage::disk('public')->get($po->head_approver_signature));

            $this->actingAs($exec)->post($execUrl($po))->assertSessionHas('success');
            $po->refresh();
            $this->assertSame('png-' . $exec->id, Storage::disk('public')->get($po->executive_approver_signature));
            foreach (['show', 'print'] as $page) {
                $this->actingAs($viewer)->get(route('purchase-order.' . $page, encrypt($po->id)))->assertOk()
                    ->assertSee($this->image($po->head_approver_signature), false)->assertSee($this->image($po->executive_approver_signature), false);
            }
        }
    }

    public function test_order_approved_without_signature_shows_names_and_revising_clears_the_head_approval(): void
    {
        $staff = $this->staff();
        $first = $this->withSignature($this->approver());
        $second = $this->approver();
        $exec = $this->user(['manage purchase order', 'executive approve purchase order']);
        $po = $this->purchaseOrder($staff);
        $sign = fn (User $user) => $this->actingAs($user)->post(route('purchase-order.signatures', encrypt($po->id)));

        $sign($first)->assertSessionHas('success');
        $this->actingAs($exec)->post(route('purchase-order.reject', $po->id), ['reject_reason' => 'x'])->assertSessionHas('success');
        $this->actingAs($staff)->post(route('purchase-order.revise', $po->id))->assertSessionHas('success');
        $this->assertSame([null, null], [$po->fresh()->head_approved_by, $po->fresh()->head_approver_signature]);
        $this->post(route('purchase-order.submit', encrypt($po->id)))->assertSessionHas('success');

        $sign($second)->assertSessionHas('success')->assertSessionHas('warning');
        $sign($exec)->assertSessionHas('success')->assertSessionHas('warning');
        $po->refresh();
        $this->assertSame([null, null, null], [$po->head_approver_signature, $po->executive_approver_signature, $po->order_approver_signature]);
        foreach (['show', 'print'] as $page) {
            $this->get(route('purchase-order.' . $page, encrypt($po->id)))->assertOk()->assertSee($second->name)->assertSee($exec->name)->assertDontSee($first->name);
        }
    }

    public function test_emergency_order_approval_uses_the_profile_signature(): void
    {
        $exec = $this->withSignature($this->user(['manage purchase order', 'approve emergency purchase order']));
        $po = $this->purchaseOrder($this->staff(), 'emergency_pending_approval');
        $po->forceFill(['is_emergency' => true])->save();
        $this->actingAs($exec)->post(route('purchase-order.approve-emergency', encrypt($po->id)))->assertSessionHas('success');
        $po->refresh();
        $this->assertSame('submitted', $po->status);
        $this->get(route('purchase-order.show', encrypt($po->id)))->assertOk()->assertSee($this->image($po->order_approver_signature), false)->assertSee($exec->name);
    }

    // ==================== หน้า 41 ====================

    public function test_approved_order_waits_for_the_warehouse_to_send_it_to_the_vendor(): void
    {
        $staff = $this->staff();
        $colleague = $this->staff();
        $head = $this->approver();
        $exec = $this->user(['manage purchase order', 'executive approve purchase order']);
        $vendor = Vendor::create(['code' => 'V-' . uniqid(), 'name' => 'MK Vendor ' . uniqid(), 'parent_id' => 1]);
        $approvals = [
            'signatures' => fn ($po) => $this->actingAs($exec)->post(route('purchase-order.signatures', encrypt($po->id)))->assertSessionHas('success'),
            'executive-approve' => fn ($po) => $this->actingAs($exec)->post(route('purchase-order.executive-approve', $po->id))->assertSessionHas('success'),
            'inbox' => function ($po) use ($exec) {
                $this->actingAs($exec);
                $this->assertTrue(ApprovalService::decide($exec, 'purchase-order', (string) $po->id, 'approve', null)['ok']);
            },
        ];
        $expense = fn () => (float) DB::table('expenses')->where('parent_id', 1)->sum('amount');
        $prices = fn ($po) => VendorItemPrice::where('vendor_id', $vendor->id)->where('stock_item_id', $po->items->first()->stock_item_id)->count();
        $decisions = fn ($po) => DB::table('approval_decisions')->where('module', 'purchase-order')->where('record_id', $po->id)->where('action', 'approved')->pluck('decided_by')->map(fn ($id) => (int) $id)->all();

        foreach ($approvals as $approve) {
            $po = $this->purchaseOrder($staff, 'pending_executive_approval', ['is_vat_applicable' => false, 'head_approved_by' => $head->id, 'head_approved_at' => now()]);
            $po->forceFill(['vendor_id' => $vendor->id])->save();
            $before = $expense();
            $approve($po);
            $this->assertSame('approved', $po->fresh()->status);
            $this->assertSame([$before, 0], [$expense(), $prices($po)]);
            foreach ([$staff, $colleague] as $receiver) {
                $this->assertSame(1, UserNotification::where('user_id', $receiver->id)->where('related_id', $po->id)->where('title', 'like', 'ใบสั่งซื้ออนุมัติแล้ว%')->count());
            }

            // ยังไม่ส่งผู้ขาย จึงรับของไม่ได้
            try {
                app(GoodsReceiptService::class)->confirmFromPurchaseOrder($po->fresh(), $staff->id);
                $this->fail('รับของได้ทั้งที่ยังไม่ส่งผู้ขาย');
            } catch (\InvalidArgumentException) {
            }
            $send = route('purchase-order.send-to-vendor', encrypt($po->id));
            $this->get(route('purchase-order.show', encrypt($po->id)))->assertOk()->assertDontSee('/send-to-vendor"', false);
            $this->post($send)->assertSessionHas('error');
            $this->assertSame('approved', $po->fresh()->status);

            $this->actingAs($colleague)->get(route('purchase-order.show', encrypt($po->id)))->assertOk()
                ->assertSee('/send-to-vendor"', false)->assertSee(__('อนุมัติแล้ว (รอคลังส่งผู้ขาย)'))->assertDontSee(__('ตรวจและรับของ'));
            $this->post($send)->assertSessionHas('success');
            $po->refresh();
            $this->assertSame(['submitted', $colleague->id], [$po->status, (int) $po->sent_to_vendor_by]);
            $this->assertNotNull($po->sent_to_vendor_at);
            $this->assertSame([$before + 700.0, 1], [$expense(), $prices($po)]);
            // การส่งผู้ขายไม่ใช่การอนุมัติ และกดซ้ำแล้วค่าใช้จ่ายไม่เพิ่ม
            $this->assertSame([$exec->id], $decisions($po));
            session()->forget('success');
            $this->post($send)->assertSessionHas('error');
            $this->assertSame($before + 700.0, $expense());
            $this->get(route('purchase-order.show', encrypt($po->id)))->assertOk()->assertSee($colleague->name)->assertSee(__('ตรวจและรับของ'));
            $this->assertSame('received', app(GoodsReceiptService::class)->confirmFromPurchaseOrder($po->fresh(), $colleague->id)->status);
        }
    }

    public function test_approved_order_can_be_cancelled_without_touching_expenses(): void
    {
        $staff = $this->staff();
        $exec = $this->user(['executive approve purchase order']);
        $po = $this->purchaseOrder($staff, 'approved', ['executive_approved_by' => $exec->id]);
        $before = (float) DB::table('expenses')->where('parent_id', 1)->sum('amount');
        $this->actingAs($staff)->get(route('purchase-order.show', encrypt($po->id)))->assertOk()->assertSee('id="cancelPoModal"', false);
        $this->post(route('purchase-order.cancel', $po->id), ['cancel_reason' => 'เลิกซื้อ'])->assertSessionHas('success');
        $this->assertSame('cancelled', $po->fresh()->status);
        $this->assertSame($before, (float) DB::table('expenses')->where('parent_id', 1)->sum('amount'));
        $this->assertSame(1, UserNotification::where('user_id', $exec->id)->where('related_id', $po->id)->count());
        $this->post(route('purchase-order.send-to-vendor', $po->id))->assertSessionHas('error');
    }

    public function test_dashboards_show_orders_waiting_to_be_sent(): void
    {
        $staff = $this->staff();
        $po = $this->purchaseOrder($staff, 'approved');
        $this->actingAs($staff);
        $queue = app(WarehouseDashboardService::class)->getDashboardData($staff, 1)['flow02_queues']['pos'];
        $this->assertTrue($queue->contains('id', $po->id));
        $method = new \ReflectionMethod(HomeController::class, 'procurementDashboard');
        $method->setAccessible(true);
        $cards = collect($method->invoke(app(HomeController::class), $staff, 1)['cards']);
        $this->assertGreaterThanOrEqual(1, $cards->firstWhere('label', __('ใบสั่งซื้อรอส่งผู้ขาย'))['value']);
    }

    public function test_new_order_is_dated_today_and_pending_order_names_the_head(): void
    {
        $staff = $this->staff();
        $pr = $this->purchaseRequest($staff, 'submitted');
        $pr->forceFill(['request_date' => now()->subDays(9)->toDateString()])->save();
        $html = $this->actingAs($staff)->get(route('purchase-order.create', ['from_pr' => encrypt($pr->id)]))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<input[^>]*name="order_date"[^>]*>/', $html, $input));
        $this->assertStringContainsString('value="' . date('Y-m-d') . '"', $input[0]);

        $po = $this->purchaseOrder($staff, 'pending');
        $this->get(route('purchase-order.show', encrypt($po->id)))->assertOk()
            ->assertSee(__('รอหัวหน้าคลังอนุมัติ'))->assertDontSee(__('รอเอกสารที่เซ็นแล้ว'));
    }

    // ==================== หน้า 34 ====================

    public function test_quantities_are_shown_and_accepted_as_whole_numbers(): void
    {
        $staff = $this->staff();
        $pr = $this->purchaseRequest($staff, 'submitted');
        $po = $this->purchaseOrder($staff);
        $this->actingAs($staff);
        foreach ([route('purchase-request.show', encrypt($pr->id)), route('purchase-request.print', encrypt($pr->id)), route('purchase-order.show', encrypt($po->id)), route('purchase-order.print', encrypt($po->id))] as $url) {
            $this->get($url)->assertOk()->assertSee('<td class="text-center">7</td>', false)->assertDontSee('>7.00<', false);
        }
        $this->get(route('purchase-order.create', ['from_pr' => encrypt($pr->id)]))->assertOk()
            ->assertSee('min="1" step="1" value="7"', false);

        $before = [PurchaseRequest::count(), PurchaseOrder::count()];
        $line = $pr->items->first();
        $request = fn ($quantity) => [
            'department' => 'คลัง', 'requester_id' => $staff->id, 'request_date' => now()->toDateString(), 'purchase_reason' => 'x',
            'items' => [['stock_item_id' => $line->stock_item_id, 'quantity' => $quantity, 'unit_price' => 100, 'required_date' => now()->toDateString()]],
        ];
        $order = fn ($quantity) => [
            'to' => 'Vendor', 'order_date' => now()->toDateString(), 'purchase_request_id' => encrypt($pr->id),
            'items' => [['item_name' => 'Shirt', 'unit' => 'ตัว', 'quantity' => $quantity, 'unit_price' => 100, 'stock_item_id' => $line->stock_item_id]],
        ];
        $whole = __('จำนวนสินค้าต้องเป็นจำนวนเต็ม');
        $this->post(route('purchase-request.store'), $request('1.5'))->assertSessionHas('error', $whole);
        $this->post(route('purchase-order.store'), $order('1.5'))->assertSessionHas('error', $whole);
        $this->post(route('purchase-request.store'), $request(0))->assertSessionHas('error', __('จำนวนสินค้าต้องไม่น้อยกว่า 1'));
        $this->assertSame($before, [PurchaseRequest::count(), PurchaseOrder::count()]);

        $this->post(route('purchase-request.store'), $request(2))->assertSessionHas('success');
        $this->post(route('purchase-order.store'), $order(2))->assertSessionHas('success');
    }

    // ==================== หน้า 36, 40 ====================

    public function test_request_picker_and_preview_open_inside_the_order_page(): void
    {
        $pr = $this->purchaseRequest($this->staff(), 'submitted');
        $buyer = $this->user(['manage purchase order', 'create purchase order']);
        $this->actingAs($buyer)->get(route('purchase-order.index'))->assertOk()
            ->assertSee('id="createPoFromPrModal"', false)->assertSee('id="prPreviewModal"', false);

        $this->get(route('purchase-order.create-from-pr', ['modal' => 1]))->assertOk()
            ->assertSee($pr->reference_no)->assertSee('data-preview-url', false)->assertDontSee('<html', false);
        $this->get(route('purchase-order.create-from-pr'))->assertOk()->assertSee($pr->reference_no)->assertSee('<html', false);
        $this->get(route('purchase-order.create', ['from_pr' => encrypt($pr->id)]))->assertOk()->assertSee('id="prPreviewModal"', false);

        $po = $this->purchaseOrder($buyer, 'draft', ['purchase_request_id' => $pr->id]);
        $this->get(route('purchase-order.show', encrypt($po->id)))->assertOk()->assertSee('id="prPreviewModal"', false);

        // ผู้ทำใบสั่งซื้อไม่มีสิทธิ์จัดการใบขอซื้อ แต่เปิดดูใบที่อ้างอิงได้
        $print = route('purchase-request.print', ['id' => encrypt($pr->id), 'embed' => 1]);
        $this->get($print)->assertOk()->assertSee($pr->reference_no)->assertSee('.pc-sidebar, .pc-header', false);
        $this->actingAs($this->user(['manage stock']))->get($print)->assertRedirect();
    }
}
