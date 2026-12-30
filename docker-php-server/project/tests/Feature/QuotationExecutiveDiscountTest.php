<?php

namespace Tests\Feature;

use App\Models\InvoiceNew;
use App\Models\SecurityEmploymentContract;
use App\Services\SecurityEmploymentContractService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsMarketingDocuments;
use Tests\TestCase;

/** ข้อ #19: ผู้บริหารให้ส่วนลดหลังอนุมัติ */
class QuotationExecutiveDiscountTest extends TestCase
{
    use BuildsMarketingDocuments, DatabaseTransactions;

    private function discount($quotation, string $type, $value, string $reason = 'ลูกค้าประจำ')
    {
        return $this->post(route('marketing.workflow.quotation.executive-discount', $quotation->id), ['discount_type' => $type, 'discount_value' => $value, 'discount_reason' => $reason]);
    }

    public function test_discount_is_taken_before_vat_and_shown_on_documents(): void
    {
        $mk = $this->person('Marketing', ['show quotation']);
        $ceo = $this->person('CEO', ['show quotation']);
        $quotation = $this->quotation(100000, ['approval_status' => 'approved']);

        foreach ([$mk, $this->person('Marketing Manager')] as $user) {
            $this->actingAs($user);
            $this->discount($quotation, 'percent', 10)->assertForbidden();
        }
        $this->actingAs($ceo);
        $this->discount($quotation, 'percent', 10)->assertSessionHas('success');
        $quotation->refresh();
        $this->assertSame([10000.0, 90000.0, 6300.0, 96300.0], [$quotation->resolved_discount_amount, $quotation->net_subtotal, $quotation->vat_amount, $quotation->grand_total]);
        $this->assertSame(['10000.00', (int) $ceo->id], [$quotation->discount_amount, (int) $quotation->discount_applied_by]);
        $this->assertSame(['executive_discount_applied'], $this->logged('quotation', $quotation->id));
        $this->assertTrue($this->notified('Marketing', 'quotation_executive_discount', $quotation->id)->exists());
        $this->assertSame(107000, json_decode(DB::table('document_revisions')->where('document_id', $quotation->id)->where('document_type', 'quotation')->value('snapshot'), true)['grand_total']);
        $pages = [$this->pdfHtml($quotation), $this->get(route('marketing.v24.quotation.show', $quotation->id))->assertOk()->getContent()];
        foreach ($pages as $html) {
            foreach (['100,000.00', '-10,000.00', '90,000.00', '6,300.00', '96,300.00'] as $amount) {
                $this->assertStringContainsString($amount, $html);
            }
        }

        // อัตราภาษีของใบนี้คงเดิมแม้อัตรากลางเปลี่ยนภายหลัง
        config(['vat.rate' => 0.10]);
        $this->assertSame([6300.0, '7%'], [$quotation->fresh()->vat_amount, $quotation->fresh()->vat_percent_label]);
        config(['vat.rate' => 0.07]);
        $this->discount($quotation, 'none', null, 'ยกเลิกตามตกลง')->assertSessionHas('success');
        $this->assertSame([0.0, 107000.0], [$quotation->fresh()->resolved_discount_amount, $quotation->fresh()->grand_total]);
    }

    public function test_invalid_discounts_are_rejected(): void
    {
        $this->actingAs($this->person('CEO'));
        $quotation = $this->quotation(1000, ['approval_status' => 'approved']);
        foreach ([['percent', 101], ['fixed', 1000.01], ['fixed', 0], ['percent', -5], ['percent', null], ['other', 5]] as [$type, $value]) {
            $this->discount($quotation, $type, $value)->assertSessionHasErrors();
        }
        $this->discount($quotation, 'fixed', 100, '  ')->assertSessionHasErrors('discount_reason');
        $this->discount($this->quotation(1000), 'fixed', 100)->assertSessionHas('error');
        $this->assertSame('1070.00', number_format($quotation->fresh()->grand_total, 2, '.', ''));
    }

    public function test_draft_contract_follows_and_signed_contract_does_not(): void
    {
        $this->actingAs($this->person('CEO'));
        $quotation = $this->quotation(100000, ['approval_status' => 'approved', 'customer_status' => 'accepted']);
        $contract = $this->contractFor($quotation);
        $this->discount($quotation, 'fixed', 5000)->assertSessionHas('success')->assertSessionMissing('warning');
        $contract->refresh();
        $this->assertSame(['100000.00', '5000.00', '95000.00', '6650.00', '101650.00'], [$contract->subtotal_before_discount, $contract->discount_amount, $contract->subtotal_amount, $contract->vat_amount, $contract->total_amount]);

        // แก้รายการในร่างสัญญาแล้วส่วนลดต้องยังอยู่
        app(SecurityEmploymentContractService::class)->syncItems($contract, [['position' => 'รปภ.', 'total_count' => 2, 'day_shift_count' => 2, 'night_shift_count' => 0, 'price_per_person' => 40000, 'price_per_month' => 80000, 'working_hours' => '-', 'sort_order' => 1]]);
        $this->assertSame(['75000.00', '80250.00'], [$contract->fresh()->subtotal_amount, $contract->fresh()->total_amount]);

        $contract->forceFill(['customer_sign_status' => 'signed', 'executive_approval_status' => 'approved'])->save();
        $this->discount($quotation, 'fixed', 20000)->assertSessionHas('success')->assertSessionHas('warning');
        $this->assertSame('80250.00', $contract->fresh()->total_amount);
        $this->assertSame(85600.0, $quotation->fresh()->grand_total);
        $this->assertTrue($this->notified('Finance', 'quotation_discount_contract_unchanged', $contract->id)->exists());
    }

    public function test_new_contract_and_its_invoice_use_the_discounted_price(): void
    {
        $quotation = $this->quotation(100000, ['approval_status' => 'approved', 'customer_status' => 'accepted']);
        $this->actingAs($this->person('CEO'));
        $this->discount($quotation, 'percent', 10);
        $this->actingAs($this->person('Marketing', ['create security employment contract']))->post(route('marketing.workflow.quotation.create-contract', $quotation->id))->assertSessionHasNoErrors();
        $contract = SecurityEmploymentContract::where('quotation_id', $quotation->id)->sole();
        $this->assertSame(['90000.00', '96300.00'], [$contract->subtotal_amount, $contract->total_amount]);
        $contract->forceFill(['status' => 'published'])->save();

        $this->actingAs($this->person('Finance', ['create invoice-new']));
        foreach ([2 => 96300.0, 1 => 48150.0] as $headcount => $expected) {
            $this->post(route('invoice-new.batch-store'), ['invoice_date' => '2027-01-25', 'vat_included' => 1, 'contract_ids' => [$contract->id], 'confirmed_headcount' => [$contract->id => $headcount]])->assertSessionHas('success');
            $invoice = InvoiceNew::where('security_employment_contract_id', $contract->id)->latest('id')->first();
            $this->assertEqualsWithDelta($expected, $invoice->getTotals()['total_amount'], 0.001);
        }
    }

    public function test_revising_a_rejected_quotation_drops_the_discount(): void
    {
        $quotation = $this->quotation(100000, ['approval_status' => 'approved', 'customer_status' => 'rejected', 'discount_type' => 'percent', 'discount_value' => 50]);
        $this->actingAs($this->person('Marketing'))->post(route('marketing.workflow.quotation.customer-response', $quotation->id), ['decision' => 'revise'])->assertSessionHasNoErrors();
        $this->assertSame(['draft', 107000.0], [$quotation->fresh()->approval_status, $quotation->fresh()->grand_total]);
    }
}
