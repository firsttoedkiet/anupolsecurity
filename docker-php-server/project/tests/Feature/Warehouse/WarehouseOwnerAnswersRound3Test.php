<?php

namespace Tests\Feature\Warehouse;

use App\Models\GeneralSetting;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderCloseRequest;
use App\Models\PurchaseOrderItem;
use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\UniformReturn;
use App\Models\UniformReturnPayoutCorrection;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Warehouse;
use App\Services\GoodsReceiptService;
use App\Services\StockRequisitionE2eService;
use App\Services\UniformReturnService;
use App\Services\Warehouse\FinanceThreeWayMatchService;
use App\Services\Warehouse\PurchaseOrderCloseService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * รอบที่ 3 ตามคำตอบเจ้าของผัง (2026-12-29): ข้อ 4, 8, 15, 17, 21
 */
class WarehouseOwnerAnswersRound3Test extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(array $permissions = [], string $type = 'employee', int $parentId = 1): User
    {
        $user = User::create([
            'name' => 'R3 User ' . uniqid(),
            'email' => 'r3_' . uniqid() . '@test.local',
            'password' => Hash::make('secret123'),
            'type' => $type,
            'parent_id' => $parentId,
            'is_active' => 1,
        ]);

        if ($permissions !== []) {
            $role = Role::firstOrCreate(
                ['name' => 'r3_role_' . uniqid(), 'guard_name' => 'web'],
                ['parent_id' => $parentId]
            );
            foreach ($permissions as $perm) {
                Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            }
            $role->syncPermissions($permissions);
            $user->assignRole($role);
        }

        return $user;
    }

    private function makeItem(int $qty = 10, ?int $whId = null, int $parentId = 1): StockItem
    {
        $whId = $whId ?? Warehouse::create([
            'name' => 'WH-R3-' . uniqid(),
            'code' => 'W3' . random_int(100, 999),
            'parent_id' => $parentId,
            'is_active' => true,
        ])->id;

        return StockItem::create([
            'equipment_code' => 'EQ-R3-' . uniqid(),
            'name' => 'Item-R3-' . uniqid(),
            'quantity' => $qty,
            'unit' => 'ตัว',
            'unit_price' => 100,
            'selling_price' => 200,
            'guard_deduct_price' => 250,
            'warehouse_id' => $whId,
            'parent_id' => $parentId,
        ]);
    }

    private function assertBlocked(callable $fn): void
    {
        try {
            $fn();
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }
    }

    // ==================== ข้อ 4: ปิด PO รับไม่ครบ 3 ขั้น ====================

    public function test_item04_partial_po_close_three_step_approval_sod_reject_and_auto_cancel(): void
    {
        Storage::fake('public');

        $store = $this->makeUser(['manage stock', 'edit purchase order', 'manage purchase order']);
        $head = $this->makeUser(['approve purchase order']);
        $exec = $this->makeUser(['executive approve purchase order']);
        $finance = $this->makeUser(['verify 3way match', 'manage goods receipt']);
        $item = $this->makeItem(0);

        $po = PurchaseOrder::create([
            'document_no' => 'DOC-R3-04-' . uniqid(),
            'reference_no' => 'PO-R3-04-' . uniqid(),
            'to' => 'Vendor Partial',
            'order_date' => now()->toDateString(),
            'payment_term_type' => 'cod',
            'is_vat_applicable' => false,
            'status' => 'submitted',
            'parent_id' => 1,
            'created_by' => $store->id,
        ]);
        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'stock_item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => 'ตัว',
            'quantity' => 10,
            'unit_price' => 100,
        ]);

        $closeSvc = app(PurchaseOrderCloseService::class);
        // ยังไม่เคยรับของ -> ขอปิดไม่ครบไม่ได้
        $this->assertBlocked(fn () => $closeSvc->requestClose($po, $store->id, 'ผู้ขายไม่ส่ง'));

        // รับ 6 จาก 10
        $gr = GoodsReceipt::create([
            'reference_no' => 'GR-R3-04-' . uniqid(),
            'purchase_order_id' => $po->id,
            'receipt_date' => now()->toDateString(),
            'received_by' => $store->id,
            'status' => 'draft',
            'parent_id' => 1,
            'created_by' => $store->id,
        ]);
        GoodsReceiptItem::create([
            'goods_receipt_id' => $gr->id,
            'purchase_order_item_id' => $poItem->id,
            'stock_item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => 'ตัว',
            'order_quantity' => 10,
            'received_quantity' => 6,
            'unit_price' => 100,
        ]);
        $gr = app(GoodsReceiptService::class)->confirmReceipt($gr, $store->id);

        // การเงินขอปิดไม่ได้
        $this->actingAs($finance)
            ->post(route('purchase-order.close-partial', encrypt($po->id)), ['closed_reason' => 'x'])
            ->assertSessionHas('error');

        // ปุ่มขอปิดต้องมีหน้าต่างกรอกเหตุผลคู่กัน สำหรับคลังที่ไม่มีสิทธิ์อนุมัติ PO
        $this->actingAs($store)->get(route('purchase-order.show', encrypt($po->id)))->assertOk()
            ->assertSee('data-bs-target="#closePartialModal"', false)
            ->assertSee('id="closePartialModal"', false);

        // 1. คลังขอปิด → 2. หัวหน้าไม่อนุมัติ → PO ยังเปิดและขอใหม่ได้
        $req1 = $closeSvc->requestClose($po, $store->id, 'ผู้ขายเลิกผลิต');
        $this->assertSame('pending_head', $req1->status);
        // คนขออนุมัติเองไม่ได้
        $this->assertBlocked(fn () => $closeSvc->approveClose($req1, $store->id, 'head'));
        $rejected = $closeSvc->rejectClose($req1, $head->id, 'ลองตามผู้ขายอีกครั้ง');
        $this->assertSame('rejected', $rejected->status);
        $this->assertSame('submitted', $po->fresh()->status);

        // ขอปิดใหม่ → หัวหน้าอนุมัติ → หัวหน้าคนเดิมอนุมัติขั้นผู้บริหารไม่ได้ → ผู้บริหารอนุมัติ → ปิด PO
        $req2 = $closeSvc->requestClose($po, $store->id, 'ยืนยันผู้ขายไม่มีของ');
        $headApproved = $closeSvc->approveClose($req2, $head->id, 'head', 'เห็นชอบ');
        $this->assertSame('pending_executive', $headApproved->status);
        $this->assertBlocked(fn () => $closeSvc->approveClose($headApproved, $head->id, 'executive'));

        $threeWay = app(FinanceThreeWayMatchService::class);
        $matched = $threeWay->verifyMatch($gr, ['invoice_no' => 'INV-P6', 'invoice_amount' => 600, 'items_checked' => true], $finance->id);
        // ก่อนปิดจ่ายไม่ได้
        $proof = UploadedFile::fake()->create('pay.pdf', 10);
        $this->assertBlocked(fn () => $threeWay->confirmPayment($matched, $proof, null, $finance->id));

        // ผู้บริหารอนุมัติปิด -> PO closed -> จ่ายเฉพาะ 600 ที่รับได้
        $final = $closeSvc->approveClose($headApproved, $exec->id, 'executive', 'อนุมัติปิด');
        $this->assertSame('approved', $final->status);
        $this->assertSame('closed', $po->fresh()->status);
        $paid = $threeWay->confirmPayment($matched->fresh(), $proof, null, $finance->id);
        $this->assertSame('paid', $paid->payment_status);

        // กรณีรับครบระหว่างมีคำขอปิดค้างอยู่ -> คำขอปิดถูกยกเลิกอัตโนมัติ
        $po2 = PurchaseOrder::create([
            'document_no' => 'DOC-R3-04B-' . uniqid(),
            'reference_no' => 'PO-R3-04B-' . uniqid(),
            'to' => 'Vendor Full',
            'order_date' => now()->toDateString(),
            'status' => 'submitted',
            'parent_id' => 1,
            'created_by' => $store->id,
        ]);
        $po2Item = PurchaseOrderItem::create([
            'purchase_order_id' => $po2->id,
            'stock_item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => 'ตัว',
            'quantity' => 5,
            'unit_price' => 100,
        ]);
        $gr2a = GoodsReceipt::create([
            'reference_no' => 'GR-R3-2A-' . uniqid(),
            'purchase_order_id' => $po2->id,
            'receipt_date' => now()->toDateString(),
            'received_by' => $store->id,
            'status' => 'draft',
            'parent_id' => 1,
            'created_by' => $store->id,
        ]);
        GoodsReceiptItem::create([
            'goods_receipt_id' => $gr2a->id,
            'purchase_order_item_id' => $po2Item->id,
            'stock_item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => 'ตัว',
            'order_quantity' => 5,
            'received_quantity' => 2,
            'unit_price' => 100,
        ]);
        app(GoodsReceiptService::class)->confirmReceipt($gr2a, $store->id);
        $pending = $closeSvc->requestClose($po2, $store->id, 'คิดว่าจะไม่มาส่ง');
        app(GoodsReceiptService::class)->confirmFromPurchaseOrder($po2, $store->id);
        $this->assertSame('closed', $po2->fresh()->status);
        $this->assertSame('cancelled', $pending->fresh()->status);
    }

    // ==================== ข้อ 8: PO ฉุกเฉินแจ้งผู้บริหาร + เตือนเกินกำหนด ====================

    public function test_item08_emergency_po_notifies_executive_and_warns_when_overdue(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 8, 0, 0, 'Asia/Bangkok'));
        try {
            $exec = $this->makeUser(['approve emergency purchase order']);
            $otherExec = $this->makeUser(['approve emergency purchase order'], 'employee', 999);
            $buyer = $this->makeUser(['create purchase order', 'edit purchase order', 'manage purchase order']);
            $item = $this->makeItem(0);

            GeneralSetting::updateOrCreate(['parent_id' => 1], ['warehouse_emergency_po_approval_days' => 3]);
            GeneralSetting::updateOrCreate(['parent_id' => 999], ['warehouse_emergency_po_approval_days' => 10]);

            $before = (int) UserNotification::max('id');
            $this->actingAs($buyer)->post(route('purchase-order.store'), [
                'to' => 'Urgent Vendor',
                'order_date' => '2026-12-10',
                'is_emergency' => 1,
                'emergency_reason' => 'หน้างานใหม่ขาดอุปกรณ์ด่วน',
                'payment_term_type' => 'credit',
                'items' => [[
                    'stock_item_id' => $item->id,
                    'item_name' => $item->name,
                    'unit' => 'ตัว',
                    'quantity' => 2,
                    'unit_price' => 500,
                ]],
            ])->assertRedirect();

            $po = PurchaseOrder::where('created_by', $buyer->id)->latest('id')->firstOrFail();
            $submitNotif = UserNotification::where('id', '>', $before)->where('user_id', $exec->id)->latest('id')->first();
            $this->assertNotNull($submitNotif);
            $this->assertStringContainsString($po->reference_no, (string) $submitNotif->body);
            $this->assertStringContainsString('หน้างานใหม่ขาดอุปกรณ์ด่วน', (string) $submitNotif->body);
            $this->assertStringContainsString($buyer->name, (string) $submitNotif->body);

            // ครบ 3 วัน (13 ธ.ค.) ยังไม่เตือน
            Carbon::setTestNow(Carbon::create(2026, 12, 13, 8, 0, 0, 'Asia/Bangkok'));
            $beforeDay3 = (int) UserNotification::max('id');
            Artisan::call('warehouse:check-emergency-po', ['--parent_id' => 1]);
            $this->assertSame(0, UserNotification::where('id', '>', $beforeDay3)->where('user_id', $exec->id)->count());

            // เกิน 3 วัน (14 ธ.ค.) -> เตือน 1 ครั้ง และรันซ้ำในวันเดียวกันไม่เตือนซ้ำ
            Carbon::setTestNow(Carbon::create(2026, 12, 14, 8, 0, 0, 'Asia/Bangkok'));
            $beforeDay4 = (int) UserNotification::max('id');
            Artisan::call('warehouse:check-emergency-po', ['--parent_id' => 1]);
            $this->assertSame(1, UserNotification::where('id', '>', $beforeDay4)->where('user_id', $exec->id)->count());
            $this->assertSame(0, UserNotification::where('id', '>', $beforeDay4)->where('user_id', $otherExec->id)->count());

            Artisan::call('warehouse:check-emergency-po', ['--parent_id' => 1]);
            $this->assertSame(1, UserNotification::where('id', '>', $beforeDay4)->where('user_id', $exec->id)->count());
        } finally {
            Carbon::setTestNow();
        }
    }

    // ==================== ข้อ 15 & ข้อ 17 ====================

    public function test_item15_and_17_employee_only_buyback_api_and_payout_correction(): void
    {
        Storage::fake('public');

        $guard = $this->makeUser(['create stock requisition'], 'security guard');
        $otherGuard = $this->makeUser(['create stock requisition'], 'security guard');
        $store = $this->makeUser(['manage stock']);
        $head = $this->makeUser(['approve uniform buyback']);
        $finance = $this->makeUser(['verify 3way match']);
        $item = $this->makeItem(10);

        $req = app(StockRequisitionE2eService::class)->disburse(
            tap(StockRequisition::create([
                'requisition_no' => 'REQ-R3-15-' . uniqid(),
                'requester_id' => $guard->id,
                'requester_name' => $guard->name,
                'purpose' => 'operational',
                'delivery_method' => 'office',
                'warehouse_id' => $item->warehouse_id,
                'requisition_date' => now()->toDateString(),
                'status' => 'approved',
                'parent_id' => 1,
                'created_by' => 1,
            ]), function ($r) use ($item) {
                StockRequisitionItem::create([
                    'stock_requisition_id' => $r->id,
                    'stock_item_id' => $item->id,
                    'quantity' => 2,
                    'unit' => 'ตัว',
                    'unit_price' => 250,
                ]);
            }),
            900
        );

        $svc = app(UniformReturnService::class);
        // ข้อ 15: คลังสร้างคำขอแทนไม่ได้
        $this->assertBlocked(fn () => $svc->submitBuybackRequest([
            'guard_user_id' => $guard->id,
            'stock_item_id' => $item->id,
            'quantity' => 1,
            'condition_status' => 'usable',
        ], 1, $store->id, null));

        // พนักงานส่งคำขอผ่าน Mobile API พร้อมรูป
        Sanctum::actingAs($guard);
        $this->getJson('/api/uniform-return/eligible-items')->assertOk()->assertJsonPath('success', true);
        $created = $this->post('/api/uniform-return', [
            'source_requisition_id' => $req->id,
            'stock_item_id' => $item->id,
            'quantity' => 2,
            'notes' => 'ลาออก',
            'photos' => [UploadedFile::fake()->image('shirt.jpg')],
        ], ['Accept' => 'application/json'])->assertStatus(201);
        $returnId = (int) $created->json('data.id');

        // คนอื่นเปิดดูได้ 404
        Sanctum::actingAs($otherGuard);
        $this->getJson("/api/uniform-return/{$returnId}")->assertStatus(404);

        // คลังตรวจสภาพ
        $return = UniformReturn::findOrFail($returnId);
        $inspected = $svc->submitBuybackRequest([
            'stock_item_id' => $item->id,
            'quantity' => 2,
            'original_price' => 250,
            'refund_amount' => 250,
            'condition_status' => 'usable',
        ], 1, $store->id, $return);

        // คนอื่นหรือ null กดตกลงแทนไม่ได้แม้มีหลักฐาน
        $proof = UploadedFile::fake()->create('p.pdf', 10);
        $this->assertBlocked(fn () => $svc->recordEmployeeAgreement($inspected, true, null, null, $proof));
        $this->assertBlocked(fn () => $svc->recordEmployeeAgreement($inspected, true, null, $store->id, $proof));

        // พนักงานกดตกลงในแอป -> หัวหน้าคลังอนุมัติ -> คลังรับเข้า
        Sanctum::actingAs($guard);
        $this->postJson("/api/uniform-return/{$returnId}/agreement", ['agreed' => true])->assertOk();
        $approved = $svc->approveBuyback($return->fresh(), $head->id);
        $intaken = $svc->warehouseIntake($approved, $store->id, 2, 'usable');
        $pendingPay = $svc->processFinancePayout($intaken, 'payment_pending', 'ส่งโอน', null, $finance->id);

        // ข้อ 17: จ่ายผิดยอด 300 แทน 250 -> ขาดหลักฐานไม่ผ่าน, ผิดคนต้องมีชื่อ, บันทึกครบแล้วปิด
        $this->assertBlocked(fn () => $svc->recordPayoutCorrection($pendingPay, [
            'error_type' => 'wrong_amount',
            'actual_paid_amount' => 300,
            'remedy' => 'เรียกคืนส่วนต่าง 50 บาทแล้ว',
        ], null, $finance->id));

        $this->assertBlocked(fn () => $svc->recordPayoutCorrection($pendingPay, [
            'error_type' => 'wrong_person',
            'actual_paid_amount' => 250,
            'actual_payee' => '',
            'remedy' => 'โอนใหม่',
        ], $proof, $finance->id));

        $corr = $svc->recordPayoutCorrection($pendingPay, [
            'error_type' => 'wrong_amount',
            'actual_paid_amount' => 300,
            'remedy' => 'พนักงานโอนคืนส่วนต่าง 50 บาทแล้ว',
        ], $proof, $finance->id);

        $this->assertInstanceOf(UniformReturnPayoutCorrection::class, $corr);
        $this->assertSame('paid', $return->fresh()->finance_review_status);
        $this->assertSame('settled', $return->fresh()->accounting_status);
        $this->assertSame('ปิดแล้ว (มีการแก้ไขการจ่าย)', $return->fresh()->stageLabel());
    }

    // ==================== ข้อ 21: เตือนตรวจนับทุกเดือน ====================

    public function test_item21_monthly_stock_count_reminder_respects_day_feb_end_and_idempotency(): void
    {
        $counter = $this->makeUser(['count stock']);
        $wh = Warehouse::create([
            'name' => 'WH-REMIND-' . uniqid(),
            'code' => 'WR' . random_int(100, 999),
            'parent_id' => 1,
            'is_active' => true,
        ]);

        // ตั้งวันที่ 31 -> เดือน ก.พ. 2026 (มี 28 วัน)
        GeneralSetting::updateOrCreate(['parent_id' => 1], [
            'warehouse_count_reminder_day' => 31,
            'warehouse_count_reminder_last_month' => null,
        ]);

        // วันที่ 27 ก.พ. -> ไม่เตือน
        Carbon::setTestNow(Carbon::create(2026, 2, 27, 8, 0, 0, 'Asia/Bangkok'));
        try {
            $before = (int) UserNotification::max('id');
            Artisan::call('warehouse:remind-stock-count', ['--parent_id' => 1]);
            $this->assertSame(0, UserNotification::where('id', '>', $before)->where('user_id', $counter->id)->count());

            // วันที่ 28 ก.พ. -> เตือน 1 ครั้ง พร้อมชื่อคลัง และรันซ้ำไม่เตือนอีก
            Carbon::setTestNow(Carbon::create(2026, 2, 28, 8, 0, 0, 'Asia/Bangkok'));
            $before28 = (int) UserNotification::max('id');
            Artisan::call('warehouse:remind-stock-count', ['--parent_id' => 1]);
            $notifs = UserNotification::where('id', '>', $before28)->where('user_id', $counter->id)->get();
            $this->assertCount(1, $notifs);
            $this->assertStringContainsString($wh->name, (string) $notifs->first()->body);

            // รันซ้ำเดือนเดิม -> ไม่แจ้งซ้ำ
            Artisan::call('warehouse:remind-stock-count', ['--parent_id' => 1]);
            $this->assertSame(1, UserNotification::where('id', '>', $before28)->where('user_id', $counter->id)->count());
        } finally {
            Carbon::setTestNow();
        }
    }
}
