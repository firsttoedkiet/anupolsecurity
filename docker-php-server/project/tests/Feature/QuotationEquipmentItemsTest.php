<?php

namespace Tests\Feature;

use App\Models\Quotation;
use App\Models\SiteSurveyInfo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\BuildsMarketingDocuments;
use Tests\TestCase;

/** ข้อ #16: รายการอุปกรณ์ในใบเสนอราคา */
class QuotationEquipmentItemsTest extends TestCase
{
    use BuildsMarketingDocuments, DatabaseTransactions;

    private const PERMISSIONS = ['create quotation', 'edit quotation', 'show quotation', 'manage quotation'];

    private function form(array $data = []): array
    {
        return $data + ['quotation_date' => '2026-12-30', 'customer_name' => 'บริษัท ลูกค้าทดสอบ จำกัด', 'vat_included' => 1];
    }

    public function test_totals_and_cost_are_calculated_on_the_server(): void
    {
        $radio = $this->stockItem('วิทยุสื่อสาร', 777.25, 1500);
        $foreign = $this->stockItem('ของบริษัทอื่น', 1, 2);
        $foreign->forceFill(['parent_id' => 999999])->save();
        $mk = $this->person('Marketing', self::PERMISSIONS);
        $this->actingAs($mk)->post(route('quotation.store'), $this->form([
            'equipment_stock_item_id' => [$radio->id, '', $foreign->id],
            'equipment_item' => ['วิทยุสื่อสาร', 'กรวยจราจร', 'ของบริษัทอื่น'],
            'equipment_type' => ['site', 'site', 'personal'],
            'equipment_qty_num' => [4, 3, 1],
            'equipment_unit' => ['เครื่อง', 'อัน', ''],
            'equipment_unit_price' => ['1500', '99.99', '10'],
            'equipment_remarks' => ['', 'สีส้ม', ''],
            'cost_unit_price' => [1, 1, 1],
        ]))->assertSessionHas('success');

        $quotation = Quotation::where('parent_id', $this->owner->id)->sole();
        $rows = $quotation->equipmentItems->map(fn ($i) => [$i->stock_item_id, $i->equipment_type, $i->quantity, $i->unit, $i->total_price, $i->cost_total_price])->all();
        $this->assertSame([
            [$radio->id, 'site', 4, 'เครื่อง', '6000.00', '3109.00'],
            [null, 'site', 3, 'อัน', '299.97', '0.00'],
            [null, 'personal', 1, 'ชิ้น', '10.00', '0.00'],
        ], $rows);
        $this->assertSame([6309.97, 3109.0, 0.0], [$quotation->equipment_total_selling, $quotation->equipment_total_cost, $quotation->grand_total]);
        $this->assertSame('4 เครื่อง', $quotation->equipment_list[0]['qty']);

        $this->put(route('quotation.update', encrypt($quotation->id)), $this->form(['equipment_item' => ['บัตร visitor'], 'equipment_qty_num' => [''], 'equipment_unit' => ['ตาม TOR กำหนด']]))->assertSessionHas('success');
        $row = $quotation->fresh()->equipmentItems->sole();
        $this->assertSame([0, 'ตาม TOR กำหนด'], [$row->quantity, $row->quantityText()]);
        $this->get(route('quotation.edit', encrypt($quotation->id)))->assertOk()->assertSee('ตาม TOR กำหนด')->assertDontSee('777.25');
        $this->put(route('quotation.update', encrypt($quotation->id)), $this->form(['equipment_item' => ['ก'], 'equipment_qty_num' => ['-1']]))->assertSessionHas('error');
        $this->assertSame('บัตร visitor', $quotation->fresh()->equipmentItems->sole()->item_name);
    }

    public function test_survey_prefills_name_quantity_and_selling_price(): void
    {
        $radio = $this->stockItem('วิทยุสื่อสาร', 777.25, 1500);
        $survey = SiteSurveyInfo::create([
            'parent_id' => $this->owner->id, 'survey_no' => uniqid('SV'), 'status' => 'returned', 'establishment_name' => 'โรงงาน', 'location' => 'ระยอง',
            'equipment_items' => [['stock_item_id' => $radio->id, 'name' => 'วิทยุสื่อสาร', 'quantity' => 4, 'unit' => 'เครื่อง']],
        ]);
        $response = $this->actingAs($this->person('Marketing', self::PERMISSIONS))->get(route('quotation.create', ['survey' => $survey->id]))->assertOk();
        $row = $response->viewData('surveyPrefill')['equipment_rows'][0];
        $this->assertSame([$radio->id, 4, 'เครื่อง', 1500.0], [$row['stock_item_id'], $row['quantity'], $row['unit'], $row['unit_price']]);
        $response->assertSee('name="equipment_unit_price[]" value="1500"', false)->assertDontSee('777.25');
    }

    public function test_customer_documents_never_show_internal_cost(): void
    {
        $quotation = $this->quotation(50000);
        $quotation->equipmentItems()->create(['item_name' => 'วิทยุสื่อสาร', 'quantity' => 4, 'unit' => 'เครื่อง', 'unit_price' => 1500, 'total_price' => 6000, 'cost_unit_price' => 777.25, 'cost_total_price' => 3109]);
        $this->actingAs($this->person('Marketing Manager', self::PERMISSIONS));
        $this->assertSame(53500.0, $quotation->grand_total);

        foreach ([true, false] as $showPrice) {
            $quotation->update(['show_equipment_price_on_pdf' => $showPrice]);
            $internal = [
                $this->get(route('marketing.v24.quotation.show', $quotation->id))->assertOk()->getContent(),
                $this->get(route('quotation.show', encrypt($quotation->id)))->assertOk()->getContent(),
            ];
            foreach ($internal as $html) {
                foreach (['วิทยุสื่อสาร', '1,500.00', '6,000.00', '777.25', '3,109.00'] as $text) {
                    $this->assertStringContainsString($text, $html);
                }
            }
            $customer = [$this->get(route('quotation.document', encrypt($quotation->id)))->assertOk()->getContent(), $this->pdfHtml($quotation)];
            foreach ($customer as $html) {
                $this->assertStringContainsString('วิทยุสื่อสาร', $html);
                $this->assertStringNotContainsString('777.25', $html);
                $this->assertStringNotContainsString('3,109.00', $html);
                $this->assertSame($showPrice, str_contains($html, '6,000.00'));
            }
            $this->assertStringStartsWith('%PDF', $this->get(route('quotation.pdf', encrypt($quotation->id)))->assertOk()->getContent());
        }
    }

    public function test_old_quotations_still_show_their_free_text_list(): void
    {
        $quotation = $this->quotation(50000, ['equipment_list' => [['item' => 'กรวยจราจร', 'qty' => '4 อัน', 'remarks' => ''], ['item' => 'แผงกั้น', 'qty' => 'ตาม TOR กำหนด', 'remarks' => '']]]);
        $this->actingAs($this->owner);
        $html = $this->pdfHtml($quotation);
        $this->assertStringContainsString('กรวยจราจร', $html);
        $this->assertStringContainsString('ตาม TOR กำหนด', $html);
        $this->assertStringNotContainsString('รวมมูลค่าอุปกรณ์ทั้งหมด', $html);
    }
}
