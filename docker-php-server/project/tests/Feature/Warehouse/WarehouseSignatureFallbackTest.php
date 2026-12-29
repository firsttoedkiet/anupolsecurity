<?php

namespace Tests\Feature\Warehouse;

use App\Models\AssetInspection;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\UniformReturn;
use App\Models\User;
use App\Services\Marketing\ApproverSignatureService;
use App\Services\SiteSurveyInfoSignatureImageService;
use App\Services\Warehouse\RequisitionSigners;
use App\Services\Warehouse\UniformReturnSigners;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** กติกาลายเซ็น: ตั้งไว้ในโปรไฟล์ใช้ลายเซ็น ไม่ได้ตั้งใช้ชื่อแทน และไม่ใช้ลายเซ็นของคนที่ไม่ได้กดเอง */
class WarehouseSignatureFallbackTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
    }

    private function user(array $permissions = [], bool $signed = false): User
    {
        $user = User::create([
            'name' => 'SIG ' . uniqid(), 'email' => 'sig_' . uniqid() . '@example.test', 'password' => Hash::make('password123'),
            'type' => 'manager', 'parent_id' => 1, 'is_active' => 1,
        ]);
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            $user->givePermissionTo($permission);
        }
        if ($signed) {
            $path = 'e-signatures/user-' . $user->id . '.png';
            Storage::disk('local')->put($path, 'png');
            $user->forceFill(['e_signature_path' => $path])->save();
        }

        return $user;
    }

    private function item(): StockItem
    {
        return StockItem::create([
            'equipment_code' => 'EQ-SIG-' . uniqid(), 'name' => 'Shirt ' . uniqid(), 'quantity' => 0,
            'unit_price' => 100, 'selling_price' => 250, 'guard_deduct_price' => 250, 'parent_id' => 1,
        ]);
    }

    private function receipt(User $maker, ?int $receivedBy): GoodsReceipt
    {
        $gr = GoodsReceipt::create([
            'reference_no' => 'GR-SIG-' . uniqid(), 'receipt_date' => now()->toDateString(), 'received_by' => $receivedBy,
            'status' => 'draft', 'parent_id' => 1, 'created_by' => $maker->id,
        ]);
        GoodsReceiptItem::create(['goods_receipt_id' => $gr->id, 'stock_item_id' => $this->item()->id, 'item_name' => 'Shirt', 'unit' => 'ตัว', 'order_quantity' => 2, 'received_quantity' => 2, 'unit_price' => 100]);

        return $gr;
    }

    public function test_goods_receipt_uses_the_receivers_own_signature_or_name(): void
    {
        $permissions = ['manage goods receipt', 'edit goods receipt'];
        $signed = $this->user($permissions, true);
        $unsigned = $this->user($permissions);

        $gr = $this->receipt($signed, $signed->id);
        $this->actingAs($signed)->post(route('goods-receipt.confirm', encrypt($gr->id)))->assertSessionHas('success')->assertSessionMissing('warning');
        Storage::disk('public')->assertExists($gr->fresh()->receiver_signature);
        session()->flush();

        // ไม่ได้ตั้งลายเซ็นก็รับของได้ เอกสารแสดงชื่อ และเตือนให้ไปตั้ง
        $gr = $this->receipt($unsigned, null);
        $this->actingAs($unsigned)->get(route('goods-receipt.show', encrypt($gr->id)))->assertOk()->assertSee('/confirm"', false);
        $this->post(route('goods-receipt.confirm', encrypt($gr->id)))->assertSessionHas('success')->assertSessionHas('warning', ApproverSignatureService::missingNotice());
        $gr->refresh();
        $this->assertSame(['received', null, $unsigned->id], [$gr->status, $gr->receiver_signature, (int) $gr->received_by]);
        $this->get(route('goods-receipt.show', encrypt($gr->id)))->assertOk()->assertSee('receiver-name-instead', false);
        $this->get(route('goods-receipt.print', encrypt($gr->id)))->assertOk()
            ->assertSee('<span class="paper-input" style="min-width: 150px;">' . $unsigned->name . '</span>', false);

        // กดแทนผู้รับของ ต้องไม่ได้ลายเซ็นของใครเลย
        $gr = $this->receipt($signed, $unsigned->id);
        $this->actingAs($signed)->post(route('goods-receipt.confirm', encrypt($gr->id)))->assertSessionHas('success');
        $this->assertNull($gr->fresh()->receiver_signature);
        $gr = $this->receipt($unsigned, $signed->id);
        $this->actingAs($unsigned)->post(route('goods-receipt.confirm', encrypt($gr->id)))->assertSessionHas('success');
        $this->assertNull($gr->fresh()->receiver_signature);
    }

    public function test_asset_inspection_stamps_own_slot_and_names_the_other(): void
    {
        $permissions = ['manage asset inspection', 'edit asset inspection', 'create asset inspection'];
        $inspector = $this->user($permissions, true);
        $purchaser = $this->user($permissions, true);
        $form = fn (?int $purchaserId, int $inspectorId) => [
            'requester_affiliation' => 'SIG', 'inspected_at' => now()->toDateString(), 'inspector_id' => $inspectorId, 'purchaser_id' => $purchaserId,
            'items' => [['stock_item_id' => $this->item()->id, 'quantity_normal' => 1, 'quantity_damaged' => 0, 'quantity_repair' => 0, 'quantity_disposed' => 0]],
        ];
        $this->actingAs($inspector)->post(route('asset-inspection.store'), $form(null, $inspector->id))->assertSessionHas('success');
        $ins = AssetInspection::where('inspector_id', $inspector->id)->firstOrFail();
        Storage::disk('public')->assertExists($ins->inspector_signature);
        $this->post(route('asset-inspection.complete', encrypt($ins->id)))->assertSessionHas('error');

        // เปลี่ยนผู้ตรวจ ลายเซ็นของคนเดิมต้องหายไป
        $this->put(route('asset-inspection.update', encrypt($ins->id)), $form($inspector->id, $purchaser->id))->assertSessionHas('success');
        $ins->refresh();
        $this->assertNull($ins->inspector_signature);
        $this->assertNotNull($ins->purchaser_signature);

        $this->post(route('asset-inspection.complete', encrypt($ins->id)))->assertSessionHas('success');
        $this->assertSame('completed', $ins->fresh()->status);
        $this->assertNull($ins->fresh()->inspector_signature);
        $this->get(route('asset-inspection.print', encrypt($ins->id)))->assertOk()->assertSee('<span class="sig-line">' . $purchaser->name . '</span>', false);
    }

    public function test_buyback_and_delivery_note_slots(): void
    {
        $signed = $this->user([], true);
        $unsigned = $this->user();
        $signers = app(UniformReturnSigners::class);
        $slot = fn (User $user, ?string $stored) => $signers->for((new UniformReturn(['approval_signature' => $stored]))->setRelation('approver', $user))['approver'];
        $this->assertStringStartsWith('data:image/png', $slot($signed, null)['src']);
        $this->assertSame([null, $unsigned->name], [$slot($unsigned, null)['src'], $slot($unsigned, 'ชื่อที่พิมพ์ไว้เดิม')['text']]);

        $receiver = fn (User $user, $at) => app(RequisitionSigners::class)->receiver((new StockRequisition())->forceFill(['received_at' => $at])->setRelation('receiver', $user));
        $this->assertNotNull($receiver($signed, now())['src']);
        $this->assertSame($unsigned->name, $receiver($unsigned, now())['text']);
        $this->assertNull($receiver($signed, null));
    }

    public function test_requester_slot_uses_the_signature_only_when_they_submit_it_themselves(): void
    {
        $signed = $this->user([], true);
        $unsigned = $this->user();
        $slot = function (User $requester, User $recorder) {
            $req = (new StockRequisition())->forceFill(['requester_id' => $requester->id, 'requester_name' => $requester->name]);
            $req->setRelation('requester', $requester)->setRelation('recorderSigner', $recorder);

            return app(RequisitionSigners::class)->for($req)['requester'];
        };
        $this->assertNotNull($slot($signed, $signed)['src']);
        $this->assertSame([null, $signed->name], [$slot($signed, $unsigned)['src'], $slot($signed, $unsigned)['text']]);
        $this->assertSame([null, $unsigned->name], [$slot($unsigned, $signed)['src'], $slot($unsigned, $signed)['text']]);
        $this->assertSame([null, $unsigned->name], [$slot($unsigned, $unsigned)['src'], $slot($unsigned, $unsigned)['text']]);
    }

    public function test_fully_returned_uniforms_are_not_offered_again(): void
    {
        $employee = $this->user();
        $item = $this->item();
        $req = StockRequisition::create([
            'parent_id' => 1, 'requisition_no' => uniqid('REQ-SIG-'), 'requester_id' => $employee->id, 'requester_name' => $employee->name,
            'purpose' => 'operational', 'requisition_date' => now()->toDateString(), 'status' => 'completed', 'created_by' => $employee->id,
        ]);
        foreach ([2, 1] as $quantity) {
            $req->items()->create(['stock_item_id' => $item->id, 'quantity' => $quantity, 'unit' => 'ตัว', 'unit_price' => 250]);
        }
        $service = app(\App\Services\UniformReturnService::class);
        $left = fn () => $service->getReturnableLines($employee->id, 1)->pluck('returnable_qty')->all();
        $ask = fn (int $quantity) => $service->requestBuyback(['source_requisition_id' => $req->id, 'stock_item_id' => $item->id, 'quantity' => $quantity], 1, $employee->id);
        $this->assertSame([3], $left());
        $ask(1);
        $this->assertSame([2], $left());
        $last = $ask(2);
        $this->assertSame([], $left());
        // ใบที่ไม่อนุมัติไม่นับว่าคืนแล้ว
        $last->forceFill(['approval_status' => 'rejected'])->save();
        $this->assertSame([2], $left());
    }

    public function test_site_survey_takes_the_surveyors_signature_only(): void
    {
        $service = app(SiteSurveyInfoSignatureImageService::class);
        $signed = $this->user([], true);
        $unsigned = $this->user();

        $survey = new SiteSurveyInfo(['surveyor_name' => $signed->name]);
        $service->stampSurveyor($survey, $signed);
        $first = $survey->surveyor_signature_image;
        Storage::disk('public')->assertExists($first);
        $service->stampSurveyor($survey, $unsigned);
        $this->assertSame($first, $survey->surveyor_signature_image);

        // มอบหมายคนใหม่ที่ไม่มีลายเซ็น รูปเดิมต้องไม่ค้าง
        $survey->surveyor_name = $unsigned->name;
        $service->stampSurveyor($survey, $unsigned);
        $this->assertNull($survey->surveyor_signature_image);
        Storage::disk('public')->assertMissing($first);
    }
}
