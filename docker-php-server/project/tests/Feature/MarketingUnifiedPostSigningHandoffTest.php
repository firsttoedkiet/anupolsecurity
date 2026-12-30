<?php

namespace Tests\Feature;

use App\Models\PersonnelRequest;
use App\Models\StockRequisition;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\BuildsMarketingDocuments;
use Tests\TestCase;

/** ข้อ #21: ปุ่มเดียวส่งงานหลังลงนาม */
class MarketingUnifiedPostSigningHandoffTest extends TestCase
{
    use BuildsMarketingDocuments, DatabaseTransactions;

    private function handoff($contract)
    {
        return $this->post(route('marketing.workflow.contract.handoff-all', $contract->id));
    }

    public function test_one_button_notifies_finance_and_operations_once(): void
    {
        $radio = $this->stockItem('วิทยุสื่อสาร', 700, 1500);
        $uniform = $this->stockItem('ชุดพนักงาน', 300, 500);
        $mk = $this->person('Marketing');
        $op = $this->person('Operations');
        $quotation = $this->quotation(50000, ['approval_status' => 'approved', 'customer_status' => 'accepted']);
        $quotation->equipmentItems()->createMany([
            ['item_name' => 'วิทยุสื่อสาร', 'stock_item_id' => $radio->id, 'equipment_type' => 'site', 'quantity' => 4, 'unit' => 'เครื่อง'],
            ['item_name' => 'ชุดพนักงาน', 'stock_item_id' => $uniform->id, 'equipment_type' => 'personal', 'quantity' => 2, 'unit' => 'ชุด'],
            ['item_name' => 'กรวยจราจร', 'equipment_type' => 'site', 'quantity' => 0, 'unit' => 'ตาม TOR กำหนด'],
        ]);
        $contract = $this->contractFor($quotation, ['billing_cycle' => 'monthly', 'billing_day' => 25, 'billing_condition' => 'เครดิต 30 วัน']);

        $this->actingAs($mk);
        $this->handoff($contract)->assertSessionHas('error');
        $this->sign($mk, $contract);
        $page = route('marketing.v24.contract.show', $contract->id);
        $this->get($page)->assertOk()->assertSee(route('marketing.workflow.contract.handoff-all', $contract->id))
            ->assertDontSee(route('marketing.workflow.contract.handoff-billing', $contract->id))->assertDontSee(route('marketing.workflow.contract.handoff-equipment-draft', $contract->id));
        $this->actingAs($op);
        $this->handoff($contract)->assertForbidden();

        $this->actingAs($mk);
        $this->handoff($contract)->assertSessionHas('success');
        $this->handoff($contract)->assertSessionHas('info');
        $draft = StockRequisition::where('security_employment_contract_id', $contract->id)->sole();
        $this->assertSame(['draft', [[$radio->id, 4]]], [$draft->status, $draft->items->map(fn ($i) => [(int) $i->stock_item_id, (int) $i->quantity])->all()]);
        $actions = array_count_values($this->logged('contract', $contract->id));
        foreach (['handoff_billing', 'handoff_op_manpower', 'handoff_equipment_draft', 'handoff_all_dispatched'] as $action) {
            $this->assertSame(1, $actions[$action] ?? 0, $action);
        }
        $this->assertStringContainsString('รายเดือน · วางบิลวันที่ 25 · เครดิต 30 วัน', $this->notified('Finance', 'marketing_billing_handoff', $contract->id)->sole()->body);
        $manpower = $this->notified('Operations', 'mk_manpower_handoff_op', $contract->id)->sole();
        $this->assertStringContainsString('กำลังพล 2 นาย', $manpower->body);
        $this->assertStringContainsString('01/01/2570', $manpower->body);
        $this->assertTrue($this->notified('Operations', 'mk_equipment_draft_op', $draft->id)->exists());
        $this->assertSame(0, PersonnelRequest::where('parent_id', $this->owner->id)->count());
        $this->get($page)->assertOk()->assertSee('ส่งเอกสารให้ทุกฝ่ายแล้ว')->assertDontSee(route('marketing.workflow.contract.handoff-all', $contract->id));
        $this->actingAs($op)->get($page)->assertOk()->assertSee('การตลาดส่งเรื่องมาแล้ว');
        $this->get(route('operations.v24.contract.work.equipment', $contract->id))->assertOk()->assertSee('วิทยุสื่อสาร');
    }

    public function test_only_missing_parts_are_sent_and_no_empty_requisition_is_made(): void
    {
        $mk = $this->person('Marketing');
        $contract = $this->contractFor($this->quotation(50000, ['approval_status' => 'approved', 'customer_status' => 'accepted']));
        $this->sign($mk, $contract);
        $this->post(route('marketing.workflow.contract.handoff-billing', $contract->id))->assertSessionHas('success');
        $this->handoff($contract)->assertSessionHas('success');
        $this->assertSame(0, StockRequisition::where('security_employment_contract_id', $contract->id)->count());
        $this->assertSame(1, $this->notified('Finance', 'marketing_billing_handoff', $contract->id)->count());
        $this->get(route('marketing.v24.contract.show', $contract->id))->assertOk()->assertSee('ส่งเอกสารให้ทุกฝ่ายแล้ว');
    }
}
