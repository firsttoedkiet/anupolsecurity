<?php

namespace Tests\Feature\Warehouse;

use App\Models\ContractEquipmentItem;
use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\StockRequisition;
use App\Services\StockRequisitionE2eService;
use App\Services\Warehouse\ContractEquipmentResolverService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\Support\BuildsRequisitionScenarios;
use Tests\TestCase;

/** Feedback #24 และ #25 */
class RequisitionScopeAndContractTest extends TestCase
{
    use BuildsRequisitionScenarios;
    use DatabaseTransactions;

    public function test_guard_sees_only_personal_items_and_cannot_open_a_new_unit(): void
    {
        $shirt = $this->item('เสื้อ', 'personal');
        $torch = $this->item('ไฟฉาย', 'both');
        $cone = $this->item('กรวยจราจร', 'site');
        // ค่าที่ตั้งบนสินค้ามาก่อนหมวดหมู่
        $radio = $this->item('วิทยุ', 'personal', ['equipment_scope' => 'site']);
        Sanctum::actingAs($this->person('security guard'));

        $data = $this->getJson('/api/stock-requisition/form-data')->assertOk()->json('data');

        $this->assertEqualsCanonicalizing([$shirt->id, $torch->id], array_column($data['stock_items'], 'id'));
        $this->assertArrayNotHasKey('new_unit', $data['purposes']);
        $this->assertArrayNotHasKey('quantity', $data['stock_items'][0]);
        $this->assertStringNotContainsString('"' . $cone->equipment_code . '"', json_encode($data['catalog_groups']));
        $this->assertStringNotContainsString('"' . $radio->equipment_code . '"', json_encode($data['catalog_groups']));
    }

    public function test_guard_cannot_submit_site_items_from_mobile(): void
    {
        $guard = $this->person('Patrol', [], null, 'Patrol');
        $this->mobileSubmit($guard, [[$this->item('กรวยจราจร', 'site'), 1]])->assertStatus(422);
        $this->mobileSubmit($guard, [[$this->item('เสื้อ', 'personal'), 1]], ['purpose' => 'new_unit'])->assertStatus(422);
        $this->assertSame(0, StockRequisition::where('requester_id', $guard->id)->count());
    }

    public function test_guard_cannot_create_a_site_requisition_on_the_web(): void
    {
        $guard = $this->person('security guard', ['create stock requisition', 'manage stock requisition']);
        $contract = $this->contract();
        $this->actingAs($guard)->post(route('stock-requisition.store'), $this->webForm($guard, [[$this->item('กรวย', 'site'), 1]], [
            'requisition_scope' => 'site', 'security_employment_contract_id' => $contract->id,
        ]))->assertForbidden();
        $this->actingAs($guard)->getJson(route('stock-requisition.contract-equipment-summary', $contract->id))->assertForbidden();
        $this->actingAs($guard)->get(route('stock-requisition.create'))->assertOk()->assertDontSee('id="scope_site"', false);
    }

    public function test_site_requisition_needs_a_contract_and_is_never_charged(): void
    {
        $op = $this->person('Operations', ['create stock requisition']);
        $cone = $this->item('กรวย', 'site');
        $post = fn (array $extra) => $this->actingAs($op)->post(route('stock-requisition.store'), $this->webForm($op, [[$cone, 2]], $extra + [
            'requisition_scope' => 'site', 'purpose' => 'new_unit', 'payment_method' => 'cash', 'is_payroll_deductible' => 1,
        ]));

        $post([])->assertSessionHasErrors('security_employment_contract_id');
        $contract = $this->contract();
        $post(['security_employment_contract_id' => $contract->id])->assertSessionHasNoErrors();

        $req = $this->latestFor($op);
        $this->assertSame(['site', 'no_charge', 'no_charge', false, $contract->id], [$req->requisition_scope, $req->billing_type, $req->payment_method, (bool) $req->is_payroll_deductible, (int) $req->security_employment_contract_id]);
        $this->assertFalse($req->isLineChargeable($req->items->first()));
        $this->actingAs($op)->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->assertSee($contract->contract_no);

        // ใบเสนอราคาที่ยังไม่มีสัญญาใช้อ้างอิงได้ ของบริษัทอื่นไม่ได้
        $quotation = Quotation::create(['parent_id' => $this->owner->id, 'quotation_prefix_id' => uniqid('QT'), 'client_id' => 0, 'quotation_date' => now()->toDateString(), 'customer_name' => 'ลูกค้า', 'customer_status' => 'accepted']);
        $post(['quotation_id' => $quotation->id])->assertSessionHasNoErrors();
        $this->assertSame($quotation->id, (int) $this->latestFor($op)->quotation_id);
        $quotation->forceFill(['parent_id' => $this->owner->id + 1])->save();
        $post(['quotation_id' => $quotation->id])->assertSessionHasErrors('security_employment_contract_id');
    }

    public function test_items_must_match_the_requisition_type(): void
    {
        $op = $this->person('Operations', ['create stock requisition']);
        $shirt = $this->item('เสื้อ', 'personal');
        $contract = $this->contract();
        $this->actingAs($op)->post(route('stock-requisition.store'), $this->webForm($op, [[$shirt, 1]], ['requisition_scope' => 'site', 'security_employment_contract_id' => $contract->id]))
            ->assertSessionHasErrors('items');
        $this->actingAs($op)->post(route('stock-requisition.store'), $this->webForm($op, [[$this->item('กรวย', 'site'), 1]]))
            ->assertSessionHasErrors('items');
    }

    public function test_contract_equipment_is_copied_from_the_quotation(): void
    {
        $quotation = Quotation::create(['parent_id' => $this->owner->id, 'quotation_prefix_id' => uniqid('QT'), 'client_id' => 0, 'quotation_date' => now()->toDateString(), 'customer_name' => 'ลูกค้า']);
        $radio = $this->item('วิทยุ', 'site');
        $quotation->equipmentItems()->createMany([
            ['parent_id' => $this->owner->id, 'stock_item_id' => $radio->id, 'item_name' => 'วิทยุ', 'equipment_type' => 'site', 'quantity' => 4, 'unit' => 'เครื่อง'],
            ['parent_id' => $this->owner->id, 'item_name' => 'เสื้อซาฟารี', 'equipment_type' => 'personal', 'quantity' => 2, 'unit' => 'ตัว'],
        ]);
        $contract = $this->contract([], ['quotation_id' => $quotation->id]);
        $service = app(ContractEquipmentResolverService::class);

        $this->assertSame(2, $service->syncFromQuotationAndSurvey($contract->fresh()));
        $this->assertSame([['วิทยุ', 'site', 4], ['เสื้อซาฟารี', 'personal', 2]], $contract->fresh()->equipmentItems->map(fn ($row) => [$row->item_name, $row->equipment_scope, $row->quantity])->all());
        // เรียกซ้ำต้องไม่ทับรายการที่แก้ไว้
        $this->assertSame(0, $service->syncFromQuotationAndSurvey($contract->fresh()));
    }

    public function test_guard_sees_the_uniform_of_their_contract_and_the_contract_is_saved(): void
    {
        $navy = $this->item('เสื้อซาฟารีกรมท่า (M)', 'personal', ['size' => 'M']);
        $navyXl = $this->item('เสื้อซาฟารีกรมท่า (XL)', 'personal', ['size' => 'XL']);
        $this->item('เสื้อซาฟารีสีขาว (M)', 'personal', ['size' => 'M']);
        $contract = $this->contract([['personal', $navy, 2]]);
        $guard = $this->person('security guard');
        $this->schedule($guard, $contract);
        Sanctum::actingAs($guard);

        $data = $this->getJson('/api/stock-requisition/form-data')->assertOk()->json('data');
        $this->assertEqualsCanonicalizing([$navy->id, $navyXl->id], array_column($data['stock_items'], 'id'));
        $this->assertSame($contract->contract_no, $data['active_contract']['contract_no']);
        $this->assertTrue($data['active_contract']['has_personal_equipment_rules']);
        $this->assertNull($data['contract_notice']);

        $this->mobileSubmit($guard, [[$navyXl, 1]])->assertOk();
        $req = $this->latestFor($guard);
        $this->assertSame([$contract->id, 'personal'], [(int) $req->security_employment_contract_id, $req->requisition_scope]);
        $this->assertSame((int) $contract->equipmentItems()->value('id'), (int) $req->items->first()->contract_equipment_item_id);
        // ใบของ รปภ. ต้องไม่ถูกมองเป็นใบเบิกเปิดหน่วยงานของสัญญา
        $this->assertFalse($req->isContractDraft());

        $group = $this->getJson('/api/stock-requisition/form-data')->json('data.catalog_groups.0');
        $this->assertSame([true, 2, 1, 1], [$group['is_contract_recommended'], $group['contract_allowance_qty'], $group['already_requested_qty'], $group['remaining_allowance_qty']]);
        $this->mobileSubmit($guard, [[$navy, 2]])->assertStatus(422);
        $this->mobileSubmit($guard, [[$this->item('รองเท้า', 'personal'), 1]])->assertStatus(422);
        $this->mobileSubmit($guard, [[$navy, 1]])->assertOk();
    }

    public function test_guard_can_switch_between_contracts_of_the_same_month_without_a_second_allowance(): void
    {
        $this->travelTo('2026-12-15 09:00:00');
        $shirt = $this->item('เสื้อซาฟารี', 'personal');
        $boots = $this->item('รองเท้า', 'personal');
        $today = $this->contract([['personal', $shirt, 1]]);
        $earlier = $this->contract([['personal', $shirt, 1], ['personal', $boots, 1]]);
        $stranger = $this->contract();
        $guard = $this->person('security guard');
        $this->schedule($guard, $earlier, '2026-12-01', '2026-12-05');
        $this->schedule($guard, $today, '2026-12-14', '2026-12-16');
        Sanctum::actingAs($guard);

        $data = $this->getJson('/api/stock-requisition/form-data')->json('data');
        $this->assertSame($today->id, $data['active_contract']['id']);
        $this->assertEqualsCanonicalizing([$today->id, $earlier->id], array_column($data['eligible_contracts'], 'id'));

        $this->mobileSubmit($guard, [[$shirt, 1]])->assertOk();
        $switched = $this->getJson('/api/stock-requisition/form-data?contract_id=' . $earlier->id)->assertOk()->json('data');
        $this->assertSame($earlier->id, $switched['active_contract']['id']);
        $this->assertSame(0, collect($switched['catalog_groups'])->firstWhere('title', 'เสื้อซาฟารี')['remaining_allowance_qty']);
        $this->mobileSubmit($guard, [[$shirt, 1]], ['contract_id' => $earlier->id])->assertStatus(422);
        $this->mobileSubmit($guard, [[$boots, 1]], ['contract_id' => $earlier->id])->assertOk();

        $this->getJson('/api/stock-requisition/form-data?contract_id=' . $stranger->id)->assertForbidden();
        $this->mobileSubmit($guard, [[$boots, 1]], ['contract_id' => $stranger->id])->assertForbidden();
    }

    public function test_site_request_over_the_contract_needs_a_reason_and_an_executive(): void
    {
        $op = $this->person('Operations', ['create stock requisition']);
        $cone = $this->item('กรวย', 'site');
        $contract = $this->contract([['site', $cone, 5]]);
        $post = fn (int $quantity, array $extra = []) => $this->actingAs($op)->postJson(route('stock-requisition.store'), $this->webForm($op, [[$cone, $quantity]], $extra + [
            'requisition_scope' => 'site', 'security_employment_contract_id' => $contract->id,
        ]));

        $post(3);
        $this->assertFalse((bool) $this->latestFor($op)->is_out_of_contract);
        $summary = $this->actingAs($op)->getJson(route('stock-requisition.contract-equipment-summary', $contract->id))->assertOk()->json('items.0');
        $this->assertSame([5, 3, 2], [$summary['contracted_qty'], $summary['requisitioned_qty'], $summary['remaining_qty']]);

        $post(3)->assertStatus(422)->assertJsonValidationErrors('over_contract_reason');
        $post(3, ['over_contract_reason' => 'ลูกค้าขอเพิ่มจุดด่วน']);
        $req = $this->latestFor($op);
        $this->assertTrue($req->is_out_of_contract);
        $this->assertTrue($req->requires_executive_approval);

        $flow = app(StockRequisitionE2eService::class);
        $flow->staffApprove($req, $this->staff('staff')->id);
        $this->assertSame('pending_executive_approval', $flow->headApprove($req->fresh(), $this->staff('head')->id)->status);
    }

    public function test_guard_without_a_schedule_sees_the_company_standard_list(): void
    {
        $shirt = $this->item('เสื้อ', 'personal');
        $guard = $this->person('security guard');
        Sanctum::actingAs($guard);
        $data = $this->getJson('/api/stock-requisition/form-data')->assertOk()->json('data');
        $this->assertNull($data['active_contract']);
        $this->assertSame([$shirt->id], array_column($data['stock_items'], 'id'));
        $this->assertNotEmpty($data['contract_notice']);
        $this->mobileSubmit($guard, [[$shirt, 1]])->assertOk();
        $this->assertNull($this->latestFor($guard)->security_employment_contract_id);
    }

    public function test_contract_form_saves_equipment_and_renewal_copies_it(): void
    {
        $shirt = $this->item('เสื้อ', 'personal');
        $contract = $this->contract([['personal', $shirt, 2], ['site', $this->item('กรวย', 'site'), 5]]);
        $service = app(ContractEquipmentResolverService::class);
        $kept = $contract->equipmentItems()->where('equipment_scope', 'personal')->first();
        $service->replace($contract, [['id' => $kept->id, 'equipment_scope' => 'personal', 'stock_item_id' => $shirt->id, 'item_name' => 'เสื้อ', 'quantity' => 3, 'is_chargeable_to_guard' => '0']]);
        $this->assertSame([[$kept->id, 3, false]], ContractEquipmentItem::where('security_employment_contract_id', $contract->id)->get()->map(fn ($row) => [$row->id, $row->quantity, $row->is_chargeable_to_guard])->all());

        // ของที่สัญญาระบุว่าไม่คิดเงิน รปภ. ต้องไม่ถูกหัก
        $guard = $this->person('security guard');
        $this->schedule($guard, $contract);
        $this->mobileSubmit($guard, [[$shirt, 1]])->assertOk();
        $this->assertSame('no_charge', $this->latestFor($guard)->payment_method);

        $marketing = $this->person('Marketing', ['create security employment contract', 'edit security employment contract', 'renew security contract', 'manage security employment contract']);
        $this->actingAs($marketing)->get(route('security-employment-contract.create'))->assertOk()->assertSee('contract-equipment', false);
        $this->actingAs($marketing)->post(route('security-employment-contract.renew', $contract->id));
        $renewed = SecurityEmploymentContract::where('parent_contract_id', $contract->id)->firstOrFail();
        $this->assertSame([3], $renewed->equipmentItems->pluck('quantity')->all());
        $this->actingAs($marketing)->get(route('security-employment-contract.edit', encrypt($renewed->id)))->assertOk()->assertSee('equipment_items_present', false);
        $this->actingAs($marketing)->get(route('security-employment-contract.show', encrypt($renewed->id)))->assertOk()->assertSee('อุปกรณ์ตามสัญญา');
    }
}
