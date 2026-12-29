<?php

namespace Tests\Feature\Warehouse;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\UniformReturn;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Warehouse;
use App\Services\GoodsReceiptService;
use App\Services\StockCountService;
use App\Services\StockMovementService;
use App\Services\StockRequisitionE2eService;
use App\Services\UniformReturnService;
use App\Services\Warehouse\FinanceThreeWayMatchService;
use Database\Seeders\WarehousePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * รอบที่ 1 ตามคำตอบเจ้าของผัง (2026-12-29): ข้อ 3, 6, 11, 14, 16, 18, 19, 20
 */
class WarehouseOwnerAnswersRound1Test extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(array $permissions = [], string $type = 'employee', int $parentId = 1): User
    {
        $user = User::create([
            'name' => 'R1 User ' . uniqid(),
            'email' => 'r1_' . uniqid() . '@test.local',
            'password' => Hash::make('secret123'),
            'type' => $type,
            'parent_id' => $parentId,
            'is_active' => 1,
        ]);

        if ($permissions !== []) {
            $role = Role::firstOrCreate(
                ['name' => 'r1_role_' . uniqid(), 'guard_name' => 'web'],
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

    private function makeWarehouse(int $parentId = 1): Warehouse
    {
        return Warehouse::create([
            'name' => 'WH-R1-' . uniqid(),
            'code' => 'W' . random_int(1000, 9999),
            'parent_id' => $parentId,
            'is_active' => true,
        ]);
    }

    private function makeItem(int $qty = 10, ?int $warehouseId = null, int $parentId = 1): StockItem
    {
        return StockItem::create([
            'equipment_code' => 'EQ-R1-' . uniqid(),
            'name' => 'Item-' . uniqid(),
            'quantity' => $qty,
            'unit' => 'ตัว',
            'unit_price' => 100,
            'selling_price' => 200,
            'guard_deduct_price' => 250,
            'warehouse_id' => $warehouseId ?? $this->makeWarehouse($parentId)->id,
            'parent_id' => $parentId,
        ]);
    }

    private function assertBlocked(callable $fn, ?string $contains = null): void
    {
        try {
            $fn();
            $this->fail('Expected InvalidArgumentException to be thrown');
        } catch (InvalidArgumentException $e) {
            if ($contains !== null) {
                $this->assertStringContainsString($contains, $e->getMessage());
            }
            $this->assertTrue(true);
        }
    }

    // ==================== ข้อ 3 & ข้อ 14 ====================

    public function test_item03_and_14_payment_requires_closed_po_and_items_checked_checkbox(): void
    {
        Storage::fake('public');

        $finance = $this->makeUser(['verify 3way match']);
        $item = $this->makeItem(0);
        $po = PurchaseOrder::create([
            'document_no' => 'DOC-R1-03-' . uniqid(),
            'reference_no' => 'PO-R1-03-' . uniqid(),
            'to' => 'Vendor R1',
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
            'stock_item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => 'ตัว',
            'quantity' => 10,
            'unit_price' => 100,
        ]);

        $grSvc = app(GoodsReceiptService::class);
        $threeWay = app(FinanceThreeWayMatchService::class);

        // รับรอบแรก 6 จาก 10 -> PO ยังไม่ปิด
        $gr1 = GoodsReceipt::create([
            'reference_no' => 'GR-R1-1-' . uniqid(),
            'purchase_order_id' => $po->id,
            'receipt_date' => now()->toDateString(),
            'received_by' => 1,
            'status' => 'draft',
            'parent_id' => 1,
            'created_by' => 1,
        ]);
        GoodsReceiptItem::create([
            'goods_receipt_id' => $gr1->id,
            'purchase_order_item_id' => $poItem->id,
            'stock_item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => 'ตัว',
            'order_quantity' => 10,
            'received_quantity' => 6,
            'unit_price' => 100,
        ]);
        $gr1 = $grSvc->confirmReceipt($gr1, 1);
        $this->assertSame('submitted', $po->fresh()->status);

        // ข้อ 14: ยอดตรงแต่ไม่ติ๊ก items_checked -> ไม่ผ่าน
        $this->assertBlocked(
            fn () => $threeWay->verifyMatch($gr1, ['invoice_no' => 'INV-1', 'invoice_amount' => 600, 'action' => 'match'], $finance->id),
            'กรุณาตรวจรายการและจำนวน'
        );

        // พักจ่ายไม่ต้องติ๊ก
        $held = $threeWay->verifyMatch($gr1, ['invoice_no' => 'INV-1', 'invoice_amount' => 600, 'action' => 'hold', 'hold_reason' => 'ตรวจเพิ่ม'], $finance->id);
        $this->assertSame('on_hold', $held->three_way_match_status);
        $this->assertNull($held->items_checked_by);

        // ส่งใบแจ้งหนี้ใหม่ล้าง items_checked และต้องติ๊กใหม่
        $resub = $threeWay->resubmitInvoice($held, ['invoice_no' => 'INV-1B', 'invoice_amount' => 600], 2);
        $this->assertNull($resub->items_checked_by);
        $this->assertBlocked(
            fn () => $threeWay->verifyMatch($resub, ['invoice_no' => 'INV-1B', 'invoice_amount' => 600, 'action' => 'match'], $finance->id)
        );

        // ติ๊กยืนยัน -> matched ได้และบันทึกชื่อผู้ตรวจ
        $gr1 = $threeWay->verifyMatch($resub, ['invoice_no' => 'INV-1B', 'invoice_amount' => 600, 'action' => 'match', 'items_checked' => true], $finance->id);
        $this->assertSame('matched', $gr1->three_way_match_status);
        $this->assertSame($finance->id, (int) $gr1->items_checked_by);

        // ข้อ 3: PO ยังไม่ปิด -> ตั้งหนี้ไม่ได้ จ่ายไม่ได้
        $this->assertBlocked(
            fn () => $threeWay->recordAp($gr1, now()->addDays(30)->toDateString(), null, $finance->id),
            'ต้องรับของครบและปิดใบสั่งซื้อก่อนตั้งหนี้หรือจ่ายเงิน'
        );
        $proof = UploadedFile::fake()->create('slip.pdf', 10);
        $this->assertBlocked(
            fn () => $threeWay->confirmPayment($gr1, $proof, null, $finance->id),
            'ต้องรับของครบและปิดใบสั่งซื้อก่อนตั้งหนี้หรือจ่ายเงิน'
        );

        // รับอีก 4 -> PO ปิดเอง + แจ้งการเงินว่าจ่ายได้แล้ว
        $beforeNotif = (int) UserNotification::max('id');
        $gr2 = $grSvc->confirmFromPurchaseOrder($po, 1);
        $this->assertSame('closed', $po->fresh()->status);
        $this->assertTrue(
            UserNotification::where('id', '>', $beforeNotif)
                ->where('user_id', $finance->id)
                ->where('title', 'like', '%ใบสั่งซื้อปิดแล้ว จ่ายเงินได้%')
                ->exists()
        );

        $gr2 = $threeWay->verifyMatch($gr2, ['invoice_no' => 'INV-2', 'invoice_amount' => 400, 'action' => 'match', 'items_checked' => true], $finance->id);

        // ทั้งสองใบรับตั้งหนี้และจ่ายได้แล้ว
        foreach ([$gr1->fresh(), $gr2->fresh()] as $gr) {
            $ap = $threeWay->recordAp($gr, now()->addDays(30)->toDateString(), null, $finance->id);
            $paid = $threeWay->confirmPayment($ap, $proof, null, $finance->id);
            $this->assertSame('paid', $paid->payment_status);
        }
    }

    public function test_item03_cod_partial_receipt_cannot_be_paid_until_po_closed(): void
    {
        Storage::fake('public');

        $item = $this->makeItem(0);
        $po = PurchaseOrder::create([
            'document_no' => 'DOC-R1-COD-' . uniqid(),
            'reference_no' => 'PO-R1-COD-' . uniqid(),
            'to' => 'COD Vendor',
            'order_date' => now()->toDateString(),
            'is_vat_applicable' => false,
            'payment_term_type' => 'cod',
            'status' => 'submitted',
            'parent_id' => 1,
            'created_by' => 1,
        ]);
        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'stock_item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => 'ตัว',
            'quantity' => 5,
            'unit_price' => 100,
        ]);
        $gr = GoodsReceipt::create([
            'reference_no' => 'GR-R1-COD-' . uniqid(),
            'purchase_order_id' => $po->id,
            'receipt_date' => now()->toDateString(),
            'received_by' => 1,
            'status' => 'draft',
            'parent_id' => 1,
            'created_by' => 1,
        ]);
        GoodsReceiptItem::create([
            'goods_receipt_id' => $gr->id,
            'purchase_order_item_id' => $poItem->id,
            'stock_item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => 'ตัว',
            'order_quantity' => 5,
            'received_quantity' => 2,
            'unit_price' => 100,
        ]);
        $gr = app(GoodsReceiptService::class)->confirmReceipt($gr, 1);
        $threeWay = app(FinanceThreeWayMatchService::class);
        $matched = $threeWay->verifyMatch($gr, ['invoice_no' => 'COD-1', 'invoice_amount' => 200, 'items_checked' => true], 1);
        $this->assertBlocked(
            fn () => $threeWay->confirmPayment($matched, UploadedFile::fake()->create('c.pdf', 10), null, 1),
            'ต้องรับของครบและปิดใบสั่งซื้อก่อนตั้งหนี้หรือจ่ายเงิน'
        );
    }

    // ==================== ข้อ 6 ====================

    public function test_item06_only_warehouse_head_gets_approve_uniform_buyback_permission(): void
    {
        $ownerRole = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web'], ['parent_id' => 1]);
        $ownerRole->revokePermissionTo(Permission::where('name', 'approve uniform buyback')->first() ?: Permission::firstOrCreate(['name' => 'approve uniform buyback', 'guard_name' => 'web']));

        (new WarehousePermissionSeeder())->run();

        $this->assertFalse($ownerRole->fresh()->hasPermissionTo('approve uniform buyback'));
        $whHeadRole = Role::where('name', 'Warehouse Head')->firstOrFail();
        $this->assertTrue($whHeadRole->hasPermissionTo('approve uniform buyback'));

        $exec = $this->makeUser(['executive approve purchase order']);
        $guard = $this->makeUser();
        $item = $this->makeItem();
        $svc = app(UniformReturnService::class);
        $makeReq = fn (int $uid) => UniformReturn::create([
            'parent_id' => 1, 'return_no' => UniformReturn::generateReturnNo(1),
            'guard_user_id' => $uid, 'stock_item_id' => $item->id, 'quantity' => 1,
            'condition_status' => 'usable', 'months_worked' => 0, 'original_price' => 250,
            'refund_rate' => 0.5, 'refund_amount' => 0, 'credit_amount' => 0, 'resale_price' => 0,
            'accounting_status' => 'pending_accounting', 'approval_status' => 'requested',
            'returned_at' => now()->toDateString(), 'created_by' => $uid,
        ]);
        $ret = $svc->submitBuybackRequest([
            'guard_user_id' => $guard->id,
            'stock_item_id' => $item->id,
            'quantity' => 1,
            'condition_status' => 'usable',
            'refund_amount' => 125,
        ], 1, 10, $makeReq($guard->id));
        $svc->recordEmployeeAgreement($ret, true, null, $guard->id);

        // ผู้บริหารที่ไม่มีสิทธิ์ approve uniform buyback กดไม่ได้
        $this->actingAs($exec)
            ->post(route('uniform-return.approve-buyback', $ret->id))
            ->assertSessionHas('error');

        // หัวหน้าคลังที่ขายคืนเองอนุมัติของตนเองไม่ได้
        $whHead = $this->makeUser(['approve uniform buyback']);
        $own = $svc->submitBuybackRequest([
            'guard_user_id' => $whHead->id,
            'stock_item_id' => $item->id,
            'quantity' => 1,
            'condition_status' => 'usable',
            'refund_amount' => 125,
        ], 1, 10, $makeReq($whHead->id));
        $svc->recordEmployeeAgreement($own, true, null, $whHead->id);
        $this->assertBlocked(fn () => $svc->approveBuyback($own->fresh(), $whHead->id));
    }

    // ==================== ข้อ 11 ====================

    public function test_item11_stock_arrival_notifies_warehouse_head_once_for_previously_short_requisition(): void
    {
        $head = $this->makeUser(['approve stock requisition']);
        $otherCompanyHead = $this->makeUser(['approve stock requisition'], 'employee', 999);
        $item = $this->makeItem(2);

        $req = StockRequisition::create([
            'requisition_no' => 'REQ-R1-11-' . uniqid(),
            'requester_id' => 1,
            'requester_name' => 'Guard',
            'purpose' => 'operational',
            'delivery_method' => 'office',
            'warehouse_id' => $item->warehouse_id,
            'requisition_date' => now()->toDateString(),
            'status' => 'submitted',
            'parent_id' => 1,
            'created_by' => 1,
        ]);
        StockRequisitionItem::create([
            'stock_requisition_id' => $req->id,
            'stock_item_id' => $item->id,
            'quantity' => 5,
            'unit' => 'ตัว',
            'unit_price' => 250,
        ]);

        $po = PurchaseOrder::create([
            'document_no' => 'DOC-R1-11-' . uniqid(),
            'reference_no' => 'PO-R1-11-' . uniqid(),
            'to' => 'Supplier 11',
            'order_date' => now()->toDateString(),
            'status' => 'submitted',
            'parent_id' => 1,
            'created_by' => 1,
        ]);
        $poItem = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'stock_item_id' => $item->id,
            'item_name' => $item->name,
            'unit' => 'ตัว',
            'quantity' => 5,
            'unit_price' => 100,
        ]);

        $grSvc = app(GoodsReceiptService::class);
        $receive = function (int $qty) use ($po, $poItem, $item, $grSvc) {
            $gr = GoodsReceipt::create([
                'reference_no' => 'GR-R1-11-' . uniqid(),
                'purchase_order_id' => $po->id,
                'receipt_date' => now()->toDateString(),
                'received_by' => 1,
                'status' => 'draft',
                'parent_id' => 1,
                'created_by' => 1,
            ]);
            GoodsReceiptItem::create([
                'goods_receipt_id' => $gr->id,
                'purchase_order_item_id' => $poItem->id,
                'stock_item_id' => $item->id,
                'item_name' => $item->name,
                'unit' => 'ตัว',
                'order_quantity' => 5,
                'received_quantity' => $qty,
                'unit_price' => 100,
            ]);
            return $grSvc->confirmReceipt($gr, 1);
        };

        $countNotif = fn (int $uid) => UserNotification::where('user_id', $uid)
            ->where('related_id', $req->id)
            ->where('title', 'like', '%ของเข้าครบแล้ว%')
            ->count();

        app(\App\Services\StockRequisitionE2eService::class)->staffApprove($req, 902);
        // มี 2 ขอ 5 รับเข้า 1 (รวม 3) -> ยังขาด ไม่แจ้ง
        $receive(1);
        $this->assertSame(0, $countNotif($head->id));
        $this->assertNull($req->fresh()->stock_ready_notified_at);

        // รับเข้าอีก 2 (รวม 5) -> แจ้งหัวหน้าคลัง 1 ครั้ง และไม่แจ้งบริษัทอื่น
        $receive(2);
        $this->assertSame(1, $countNotif($head->id));
        $this->assertSame(0, $countNotif($otherCompanyHead->id));
        $this->assertNotNull($req->fresh()->stock_ready_notified_at);

        // รับเพิ่มอีก 2 -> ไม่แจ้งซ้ำ
        $receive(2);
        $this->assertSame(1, $countNotif($head->id));

        // ใบเบิกยังอยู่เลขเดิม และไม่ได้อนุมัติให้อัตโนมัติ
        $this->assertSame('submitted', $req->fresh()->status);
    }

    // ==================== ข้อ 16 & ข้อ 18 ====================

    public function test_item16_and_18_resubmit_requires_employee_and_supports_optional_photos(): void
    {
        Storage::fake('public');

        $guard = $this->makeUser(['create stock requisition']);
        $store = $this->makeUser(['manage stock']);
        $head = $this->makeUser(['approve uniform buyback']);
        $item = $this->makeItem(10);

        $req = app(StockRequisitionE2eService::class)->disburse(
            tap(StockRequisition::create([
                'requisition_no' => 'REQ-R1-16-' . uniqid(),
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
                    'quantity' => 3,
                    'unit' => 'ตัว',
                    'unit_price' => 250,
                ]);
            }),
            900
        );

        $svc = app(UniformReturnService::class);

        // ข้อ 18: ไม่แนบรูปก็ส่งคำขอได้
        $noPhoto = $svc->requestBuyback([
            'source_requisition_id' => $req->id,
            'stock_item_id' => $item->id,
            'quantity' => 1,
        ], 1, $guard->id);
        $this->assertNull($noPhoto->photo_paths);

        // แนบ 2 รูปได้
        $p1 = UploadedFile::fake()->image('u1.jpg');
        $p2 = UploadedFile::fake()->image('u2.png');
        $withPhotos = $svc->requestBuyback([
            'source_requisition_id' => $req->id,
            'stock_item_id' => $item->id,
            'quantity' => 1,
        ], 1, $guard->id, [$p1, $p2]);
        $this->assertCount(2, $withPhotos->photo_paths ?? []);

        // ไฟล์ pdf หรือเกิน 5 รูปถูกปฏิเสธ
        $this->assertBlocked(
            fn () => $svc->requestBuyback(
                ['source_requisition_id' => $req->id, 'stock_item_id' => $item->id, 'quantity' => 1],
                1,
                $guard->id,
                [UploadedFile::fake()->create('bad.pdf', 10)]
            )
        );
        $six = array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 6));
        $this->assertBlocked(
            fn () => $svc->requestBuyback(
                ['source_requisition_id' => $req->id, 'stock_item_id' => $item->id, 'quantity' => 1],
                1,
                $guard->id,
                $six
            )
        );

        // ข้อ 16: คลังตรวจ → พนักงานตกลง → หัวหน้าส่งกลับ → พนักงานส่งใหม่ (แม้ไม่เปลี่ยนจำนวน) ต้องกลับไป requested และไม่รับราคาจากพนักงาน
        $inspected = $svc->submitBuybackRequest([
            'stock_item_id' => $item->id,
            'quantity' => 1,
            'original_price' => 250,
            'refund_amount' => 125,
            'condition_status' => 'usable',
        ], 1, $store->id, $withPhotos);
        $agreed = $svc->recordEmployeeAgreement($inspected, true, null, $guard->id);
        $sentBack = $svc->sendBackBuyback($agreed, $head->id, 'ขอให้แนบรูปเพิ่ม');

        // คลังส่งแทนไม่ได้
        $this->assertBlocked(fn () => $svc->resubmitBuyback($sentBack, ['quantity' => 1], $store->id));

        // พนักงานส่งใหม่พร้อมพยายามส่งราคาเอง -> ราคาไม่เปลี่ยน และสถานะกลับเป็น requested
        $p3 = UploadedFile::fake()->image('u3.webp');
        $resub = $svc->resubmitBuyback($sentBack, [
            'quantity' => 1,
            'original_price' => 9999,
            'refund_rate' => 1.0,
            'refund_amount' => 9999,
            'notes' => 'แนบรูปเพิ่มแล้ว',
        ], $guard->id, [$p3]);

        $this->assertSame('requested', $resub->approval_status);
        $this->assertNull($resub->employee_agreed);
        $this->assertSame(125.0, (float) $resub->refund_amount);
        $this->assertCount(3, $resub->photo_paths ?? []);
    }

    // ==================== ข้อ 19 & ข้อ 20 ====================

    public function test_item19_exact_count_closes_immediately_while_partial_or_variance_stays_counted(): void
    {
        $wh = $this->makeWarehouse();
        $itemA = $this->makeItem(10, $wh->id);
        $itemB = $this->makeItem(5, $wh->id);
        $counts = app(StockCountService::class);

        // นับตรงครบทุกบรรทัด -> จบทันที verified, verified_by = null
        $c1 = $counts->createCount($wh->id, null, null, 1, 100, true, [$itemA->id, $itemB->id]);
        $r1 = $counts->recordCount($c1, [
            $c1->items[0]->id => ['counted_qty' => 10],
            $c1->items[1]->id => ['counted_qty' => 5],
        ], 200);
        $this->assertSame('verified', $r1->status);
        $this->assertNull($r1->verified_by);
        $this->assertSame(10, (int) $itemA->fresh()->quantity);

        // ขาดนับ 1 บรรทัด -> ยังไม่จบ
        $c2 = $counts->createCount($wh->id, null, null, 1, 100, true, [$itemA->id, $itemB->id]);
        $r2 = $counts->recordCount($c2, [
            $c2->items[0]->id => ['counted_qty' => 10],
        ], 200);
        $this->assertSame('counted', $r2->status);
    }

    public function test_item20_freeze_only_counted_items_until_submitted_and_adjust_by_delta(): void
    {
        $wh = $this->makeWarehouse();
        $itemA = $this->makeItem(10, $wh->id);
        $itemB = $this->makeItem(10, $wh->id);
        $counts = app(StockCountService::class);
        $moves = app(StockMovementService::class);

        // นับเฉพาะ A ไม่นับ B -> B รับ–จ่ายได้ A ไม่ได้
        $c = $counts->createCount($wh->id, null, null, 1, 100, true, [$itemA->id]);
        $moves->issue($itemB->id, 2, null, 1, 100);
        $this->assertSame(8, (int) $itemB->fresh()->quantity);
        $this->assertBlocked(fn () => $moves->issue($itemA->id, 1, null, 1, 100), $itemA->name);

        // ส่งผลนับ A ได้ 8 (ต่าง -2) -> A ปลดล็อกรับ–จ่ายได้ทันที
        $counted = $counts->recordCount($c, [$c->items->first()->id => ['counted_qty' => 8]], 200);
        $this->assertSame('counted', $counted->status);

        // หลังส่งผลจ่าย A ไป 3 (เหลือ 7) แล้วอนุมัติปรับยอด (-2) -> ต้องได้ 5 ไม่ใช่ 8
        $moves->issue($itemA->id, 3, 'หลังส่งผลนับ', 1, 100);
        $this->assertSame(7, (int) $itemA->fresh()->quantity);

        $explained = $counts->explainVariance($counted, [$c->items->first()->id => ['adjustment_reason' => 'ชำรุด', 'proposed_adjust_qty' => -2]], 200);
        $verified = $counts->verifyStep2($explained, 300);
        $counts->approveAdjustment($verified, 400);
        $this->assertSame(5, (int) $itemA->fresh()->quantity);

        // ยอดหลังปรับติดลบถูกปฏิเสธ (ห้ามปัดเป็น 0 เงียบ ๆ)
        $itemC = $this->makeItem(5, $wh->id);
        $c2 = $counts->createCount($wh->id, null, null, 1, 100, true, [$itemC->id]);
        $counted2 = $counts->recordCount($c2, [$c2->items->first()->id => ['counted_qty' => 2]], 200); // diff -3
        $moves->issue($itemC->id, 4, 'เหลือ 1', 1, 100); // now 1, delta -3 => -2
        $explained2 = $counts->explainVariance($counted2, [$c2->items->first()->id => ['adjustment_reason' => 'หาย', 'proposed_adjust_qty' => -3]], 200);
        $verified2 = $counts->verifyStep2($explained2, 300);
        $this->assertBlocked(fn () => $counts->approveAdjustment($verified2, 400), 'ติดลบ');
        $this->assertSame(1, (int) $itemC->fresh()->quantity);
    }
}
