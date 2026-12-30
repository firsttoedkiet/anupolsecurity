<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\InvoiceNew;
use App\Models\LeadFollowUpLog;
use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\WebsiteQuoteRequest;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\BuildsMarketingDocuments;
use Tests\TestCase;

/** ข้อ #18: เงื่อนไขวางบิลไหลต่อถึงฝ่ายการเงิน และบังคับเหตุผลเมื่อไม่สำเร็จ */
class MarketingBillingCarryForwardAndLostReasonTest extends TestCase
{
    use BuildsMarketingDocuments, DatabaseTransactions;

    private function lead(array $data = []): WebsiteQuoteRequest
    {
        return WebsiteQuoteRequest::forceCreate($data + ['name' => 'คุณติดต่อ', 'phone' => '0811111111', 'company_name' => 'ลูกค้าเป้าหมาย', 'subject' => 'ขอราคา', 'message' => '-', 'place_type' => 'โรงงาน', 'status' => 'new']);
    }

    public function test_billing_terms_reach_the_contract_client_and_finance(): void
    {
        $mk = $this->person('Marketing', ['create quotation', 'create security employment contract']);
        $this->actingAs($mk)->post(route('quotation.store'), [
            'quotation_date' => '2026-12-30', 'customer_name' => 'บริษัท ลูกค้าทดสอบ จำกัด', 'vat_included' => 1,
            'billing_cycle' => 'monthly', 'billing_day' => 25, 'billing_condition' => 'เครดิต 30 วัน', 'operational_notes' => 'เข้าทางประตูหลัง',
            'event_start_date' => '2027-02-01', 'event_end_date' => '2027-02-05', 'is_annual_event' => 1,
        ])->assertSessionHas('success');
        $quotation = Quotation::where('parent_id', $this->owner->id)->sole();
        $quotation->items()->create(['position' => 'รปภ.', 'total_count' => 2, 'day_shift_count' => 2, 'price_per_person' => 1000, 'price_per_month' => 2000]);
        $quotation->update(['approval_status' => 'approved', 'customer_status' => 'accepted']);

        $this->post(route('marketing.workflow.quotation.create-contract', $quotation->id))->assertSessionHasNoErrors();
        $contract = SecurityEmploymentContract::where('quotation_id', $quotation->id)->sole();
        $this->assertSame(['monthly', 25, 'เครดิต 30 วัน', 'เข้าทางประตูหลัง', 'เครดิต 30 วัน', '2027-02-01', '2140.00'], [
            $contract->billing_cycle, $contract->billing_day, $contract->billing_condition, $contract->operational_notes, $contract->invoice_note,
            $contract->event_start_date->toDateString(), $contract->total_amount,
        ]);

        $this->sign($mk, $contract);
        $client = Client::where('parent_id', $this->owner->id)->sole();
        $this->assertSame(['monthly', 25, 'เครดิต 30 วัน'], [$client->billing_cycle, (int) $client->billing_day, $client->billing_condition]);

        $contract->fresh()->forceFill(['status' => 'published'])->save();
        $finance = $this->person('Finance', ['create invoice-new']);
        $this->actingAs($finance)->get(route('invoice-new.batch-create'))->assertOk()->assertSee('วันที่ 25')->assertSee('รายเดือน')->assertSee('เครดิต 30 วัน');
        $this->post(route('invoice-new.batch-store'), ['invoice_date' => '2027-01-25', 'vat_included' => 1, 'contract_ids' => [$contract->id]])->assertSessionHas('success');
        $invoice = InvoiceNew::where('security_employment_contract_id', $contract->id)->latest('id')->first();
        $this->assertStringContainsString('เครดิต 30 วัน', (string) $invoice->items()->whereNull('parent_id')->first()->notes);
    }

    public function test_bad_billing_values_are_rejected(): void
    {
        $this->actingAs($this->person('Marketing', ['create quotation']));
        foreach ([['billing_day' => 32], ['billing_cycle' => 'weekly?'], ['event_start_date' => '2027-02-05', 'event_end_date' => '2027-02-01']] as $bad) {
            $this->post(route('quotation.store'), $bad + ['quotation_date' => '2026-12-30', 'customer_name' => 'ก'])->assertSessionHas('error');
        }
        $this->assertSame(0, Quotation::where('parent_id', $this->owner->id)->count());
    }

    public function test_losing_a_lead_needs_a_reason(): void
    {
        $mk = $this->person('Marketing', ['edit website quote request', 'manage website quote request', 'manage marketing pipeline']);
        $lead = $this->lead();
        $url = route('marketing.pipeline.update-stage', $lead->id);
        foreach ([['status' => 'lost'], ['status' => 'lost', 'lost_reason' => '   '], ['status' => 'lost', 'lost_reason' => 'แพง'], ['deal_stage' => 'lost']] as $bad) {
            $this->actingAs($mk)->post($url, $bad)->assertStatus(302)->assertSessionHasErrors('lost_reason');
            $this->assertSame('new', $lead->fresh()->status);
        }
        $good = ['status' => 'lost', 'lost_reason' => 'ราคาสูงกว่าคู่แข่ง'];
        $this->post($url, $good)->assertSessionHas('success');
        $this->assertSame(['lost', 'ราคาสูงกว่าคู่แข่ง'], [$lead->fresh()->status, $lead->fresh()->lost_reason]);
        $log = LeadFollowUpLog::where('website_quote_request_id', $lead->id)->sole();
        $this->assertSame(['system', 'ปิดการขายไม่สำเร็จ: ราคาสูงกว่าคู่แข่ง'], [$log->channel, $log->outcome]);
        // บันทึกหน้าเดิมซ้ำต้องไม่เพิ่มประวัติ
        $this->post($url, $good)->assertSessionHas('success');
        $this->assertSame(1, LeadFollowUpLog::where('website_quote_request_id', $lead->id)->count());
    }

    public function test_customer_rejection_needs_a_reason_and_reaches_the_lead(): void
    {
        $quotation = $this->quotation(50000, ['approval_status' => 'approved']);
        $lead = $this->lead(['converted_quotation_id' => $quotation->id]);
        $url = route('marketing.workflow.quotation.customer-response', $quotation->id);
        $this->actingAs($this->person('Marketing'))->post($url, ['decision' => 'rejected', 'customer_rejection_reason' => '    '])->assertSessionHasErrors('customer_rejection_reason');
        $this->post($url, ['decision' => 'rejected', 'customer_rejection_reason' => 'งบประมาณไม่พอ'])->assertSessionHasNoErrors();
        $this->assertSame(['งบประมาณไม่พอ', 'new'], [$lead->fresh()->lost_reason, $lead->fresh()->status]);
    }
}
