<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ContractAddendum;
use App\Models\InvoiceNew;
use App\Models\InvoiceNewItem;
use App\Models\SecurityEmploymentContract;
use App\Models\User;
use App\Models\WageRateAgreement;
use App\Services\Marketing\ContractAddendumService;
use App\Services\Marketing\DocumentRevisionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MarketingWageAddendumAndRevisionTest extends TestCase
{
    use DatabaseTransactions;

    private function createUser(string $prefix, string $type = 'owner', int $parentId = 0): User
    {
        $unique = uniqid($prefix . '_', true);

        return User::create([
            'name' => 'Test ' . $prefix,
            'email' => $unique . '@example.test',
            'password' => Hash::make('secret123'),
            'type' => $type,
            'parent_id' => $parentId,
            'lang' => 'thai',
            'is_active' => 1,
        ]);
    }

    private function createClientFixture(User $owner): array
    {
        $clientUser = $this->createUser('client_user', 'client', $owner->id);

        $client = Client::create([
            'user_id' => $clientUser->id,
            'client_id' => rand(10000, 99999),
            'address' => '123 Test Rd, Khon Kaen',
            'tax_id' => '0123456789012',
            'contact_person' => 'Khun Test',
            'contact_phone' => '0810000000',
            'parent_id' => $owner->id,
        ]);

        return [$clientUser, $client];
    }

    private function createContractFixture(User $owner, Client $client, float $subtotal = 100000.00): SecurityEmploymentContract
    {
        return SecurityEmploymentContract::create([
            'parent_id' => $owner->id,
            'client_id' => $client->id,
            'contract_no' => SecurityEmploymentContract::generateContractNo($owner->id),
            'contract_date' => '2026-04-01',
            'contractor_company_name' => 'Anupol Security Test Co., Ltd.',
            'contractor_address' => '137/2 Moo 15 Khon Kaen 40000',
            'contractor_rep_name' => 'Mr. Contractor Rep',
            'employer_company_name' => 'Test Employer Co., Ltd.',
            'employer_address' => '99/9 Employer Road Bangkok',
            'employer_rep_name' => 'Ms. Employer Rep',
            'site_location_detail' => 'Main Gate Building A, Khon Kaen',
            'contract_start_date' => '2026-04-01',
            'contract_end_date' => '2027-03-31',
            'head_count' => 1,
            'guard_count' => 4,
            'subtotal_amount' => $subtotal,
            'vat_rate' => 7.00,
            'vat_amount' => round($subtotal * 0.07, 2),
            'total_amount' => round($subtotal * 1.07, 2),
            'status' => SecurityEmploymentContract::STATUS_PUBLISHED,
            'created_by' => $owner->id,
        ]);
    }

    private function createAddendum(SecurityEmploymentContract $contract, int $delta): ContractAddendum
    {
        $this->post(route('marketing.addendums.store'), [
            'security_employment_contract_id' => $contract->id,
            'effective_date' => '2026-06-01',
            'headcount_delta' => $delta,
            'monthly_rate_delta' => 30000,
            'reason' => 'เพิ่มกำลังพล',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        return ContractAddendum::where('security_employment_contract_id', $contract->id)->latest('id')->firstOrFail();
    }

    public function test_addendum_uses_contract_headcount_after_contract_is_saved_through_the_edit_form(): void
    {
        $owner = $this->createUser('owner');
        [, $client] = $this->createClientFixture($owner);
        $contract = $this->createContractFixture($owner, $client);
        $contract->forceFill(['status' => SecurityEmploymentContract::STATUS_DRAFT, 'executive_approval_status' => 'draft'])->save();
        $this->actingAs($owner);
        \Illuminate\Support\Facades\Gate::before(fn () => true);

        $this->put(route('security-employment-contract.update', encrypt($contract->id)), [
            'client_id' => $client->id,
            'contract_no' => $contract->contract_no,
            'contract_date' => '2026-04-01',
            'contractor_company_name' => $contract->contractor_company_name,
            'contractor_address' => $contract->contractor_address,
            'contractor_rep_name' => $contract->contractor_rep_name,
            'employer_company_name' => $contract->employer_company_name,
            'employer_address' => $contract->employer_address,
            'employer_rep_name' => $contract->employer_rep_name,
            'site_location_detail' => $contract->site_location_detail,
            'contract_start_date' => '2026-04-01',
            'contract_end_date' => '2027-03-31',
            'renewal_period_months' => 12,
            'position' => ['หัวหน้าชุด', 'รปภ.'],
            'working_hours' => ['', ''],
            'day_shift_count' => [1, 3],
            'night_shift_count' => [0, 2],
            'price_per_person' => [20000, 18000],
            'vat_rate' => 7,
            'status' => 'draft',
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');

        // ฟอร์มเก็บจำนวนคนไว้ในรายการ และตั้งสองช่องเดิมเป็น 0
        $contract->refresh();
        $this->assertSame(0, (int) $contract->head_count + (int) $contract->guard_count);
        $this->assertSame(6, $contract->contractedHeadcount());

        $addendum = $this->createAddendum($contract, 2);
        $this->assertSame(6, (int) $addendum->old_headcount);
        $this->assertSame(8, (int) $addendum->new_headcount);

        $reduced = $this->createAddendum($contract, -1);
        $this->assertSame(5, (int) $reduced->new_headcount);
    }

    public function test_addendum_falls_back_to_legacy_headcount_when_contract_has_no_items(): void
    {
        $owner = $this->createUser('owner');
        [, $client] = $this->createClientFixture($owner);
        $contract = $this->createContractFixture($owner, $client);
        $this->actingAs($owner);

        $addendum = $this->createAddendum($contract, 2);
        $this->assertSame(5, (int) $addendum->old_headcount);
        $this->assertSame(7, (int) $addendum->new_headcount);
    }

    public function test_wage_rate_agreement_create_and_approve(): void
    {
        $owner = $this->createUser('owner');
        [, $client] = $this->createClientFixture($owner);

        $this->actingAs($owner);

        $response = $this->post(route('marketing.wage-rates.store'), [
            'client_id' => $client->id,
            'headcount' => 5,
            'monthly_rate_per_guard' => 18500.50,
            'shift_info' => 'กลางวัน 12 ชม. / กลางคืน 12 ชม.',
            'effective_date' => '2026-05-01',
            'notes' => 'Pre-contract agreement test',
        ]);

        $agreement = WageRateAgreement::where('parent_id', $owner->id)->latest('id')->firstOrFail();
        $response->assertRedirect(route('marketing.wage-rates.show', $agreement->id));

        $this->assertSame($client->id, (int) $agreement->client_id);
        $this->assertSame('pre_contract_draft', $agreement->status);
        $this->assertEqualsWithDelta(92502.50, (float) $agreement->total_monthly_amount, 0.01);

        // TOR SYS-02: the creator ($owner) must not approve their own document;
        // approval is done by a different user in the same tenant.
        $approver = $this->createUser('wage_approver', 'staff', $owner->id);
        $this->actingAs($approver);

        $approveResponse = $this->post(route('marketing.wage-rates.approve', $agreement->id));
        $approveResponse->assertRedirect(route('marketing.wage-rates.show', $agreement->id));

        $agreement->refresh();
        $this->assertSame(WageRateAgreement::STATUS_APPROVED, $agreement->status);
        $this->assertSame($approver->id, (int) $agreement->approved_by);
        $this->assertNotNull($agreement->approved_at);
    }

    public function test_contract_addendum_full_next_month_and_pro_rate_billing(): void
    {
        $owner = $this->createUser('owner');
        [$clientUser, $client] = $this->createClientFixture($owner);
        $contract = $this->createContractFixture($owner, $client, 100000.00);
        $service = app(ContractAddendumService::class);

        // Full next month test
        $addendumFull = ContractAddendum::create([
            'parent_id' => $owner->id,
            'security_employment_contract_id' => $contract->id,
            'addendum_no' => 'ADD-TEST-FULL-01',
            'effective_date' => '2026-04-16',
            'headcount_delta' => 2,
            'old_headcount' => 5,
            'new_headcount' => 7,
            'monthly_rate_delta' => 30000.00,
            'new_monthly_total' => 130000.00,
            'reason' => 'เพิ่มกำลังพล 2 คน',
            'status' => ContractAddendum::STATUS_APPROVED,
            'approved_by' => $owner->id,
            'approved_at' => now(),
        ]);

        $fullCalc = $service->calculateAdjustment($addendumFull, ContractAddendumService::MODE_FULL_NEXT_MONTH);
        $this->assertSame('full_next_month', $fullCalc['mode']);
        $this->assertEqualsWithDelta(30000.00, $fullCalc['adjustment_amount'], 0.01);

        $invoiceFull = $service->applyToNextBilling($addendumFull, ContractAddendumService::MODE_FULL_NEXT_MONTH);
        $this->assertInstanceOf(InvoiceNew::class, $invoiceFull);
        $this->assertSame(InvoiceNew::STATUS_PENDING, $invoiceFull->status);
        // Bridged clients.id -> users.id
        $this->assertSame($clientUser->id, (int) $invoiceFull->client_id);

        $addendumFull->refresh();
        $this->assertSame(ContractAddendum::STATUS_APPLIED_TO_BILLING, $addendumFull->status);
        $this->assertSame($invoiceFull->id, (int) $addendumFull->invoice_new_id);

        $itemFull = InvoiceNewItem::where('invoice_new_id', $invoiceFull->id)->latest('id')->firstOrFail();
        $this->assertEqualsWithDelta(30000.00, (float) $itemFull->amount, 0.01);
        $this->assertFalse((bool) $itemFull->is_deduction);

        // Pro-rate test: April has 30 days; effective 2026-04-16 => active 15 days (16..30 inclusive)
        $addendumPro = ContractAddendum::create([
            'parent_id' => $owner->id,
            'security_employment_contract_id' => $contract->id,
            'addendum_no' => 'ADD-TEST-PRO-01',
            'effective_date' => '2026-04-16',
            'headcount_delta' => 1,
            'old_headcount' => 7,
            'new_headcount' => 8,
            'monthly_rate_delta' => 18000.00,
            'new_monthly_total' => 148000.00,
            'reason' => 'เพิ่มกำลังพลกลางเดือน',
            'status' => ContractAddendum::STATUS_APPROVED,
            'approved_by' => $owner->id,
            'approved_at' => now(),
        ]);

        $expectedProRate = round(18000.00 * (15 / 30), 2); // 9000.00
        $proCalc = $service->calculateAdjustment($addendumPro, ContractAddendumService::MODE_PRO_RATE);
        $this->assertSame('pro_rate', $proCalc['mode']);
        $this->assertSame(30, $proCalc['days_in_month']);
        $this->assertSame(15, $proCalc['active_days']);
        $this->assertEqualsWithDelta($expectedProRate, $proCalc['adjustment_amount'], 0.01);

        $invoicePro = $service->applyToNextBilling($addendumPro, ContractAddendumService::MODE_PRO_RATE);
        $itemPro = InvoiceNewItem::where('invoice_new_id', $invoicePro->id)->latest('id')->firstOrFail();
        $this->assertEqualsWithDelta($expectedProRate, (float) $itemPro->amount, 0.01);
    }

    public function test_document_sequences_via_quotation_prefix_and_contract_no(): void
    {
        $owner = $this->createUser('owner');
        $this->actingAs($owner);

        $beYear = (int) date('Y') + 543;

        $q1 = getQuotationPrefix();
        $q2 = getQuotationPrefix();
        $this->assertMatchesRegularExpression('/^' . $beYear . '\/\d{5}$/', $q1);
        $this->assertMatchesRegularExpression('/^' . $beYear . '\/\d{5}$/', $q2);
        $this->assertNotSame($q1, $q2);

        $c1 = SecurityEmploymentContract::generateContractNo($owner->id);
        $c2 = SecurityEmploymentContract::generateContractNo($owner->id);
        $this->assertMatchesRegularExpression('/^A\.N\.P\. ' . $beYear . ' \/ \d{5}$/', $c1);
        $this->assertMatchesRegularExpression('/^A\.N\.P\. ' . $beYear . ' \/ \d{5}$/', $c2);
        $this->assertNotSame($c1, $c2);

        $this->assertDatabaseHas('document_sequences', [
            'parent_id' => $owner->id,
            'doc_type' => 'quotation',
            'period_key' => (string) $beYear,
        ]);
        $this->assertDatabaseHas('document_sequences', [
            'parent_id' => $owner->id,
            'doc_type' => 'security_employment_contract',
            'period_key' => (string) $beYear,
        ]);
    }

    public function test_document_revision_service_revise_and_void_history(): void
    {
        $owner = $this->createUser('owner');
        [, $client] = $this->createClientFixture($owner);

        $agreement = WageRateAgreement::create([
            'parent_id' => $owner->id,
            'agreement_no' => 'WRA-2569-0999',
            'client_id' => $client->id,
            'headcount' => 3,
            'monthly_rate_per_guard' => 15000,
            'total_monthly_amount' => 45000,
            'status' => WageRateAgreement::STATUS_APPROVED,
            'created_by' => $owner->id,
        ]);

        $revisionService = app(DocumentRevisionService::class);
        $reviseResult = $revisionService->revise('wage_rate_agreement', $agreement, $owner->id, 'ปรับอัตราค่าจ้าง');

        $this->assertSame('revise', $reviseResult['action']);
        $this->assertSame(1, $reviseResult['revision_no']);
        $this->assertSame($agreement->id, $reviseResult['original_document_id']);
        $this->assertNotSame($agreement->id, $reviseResult['document_id']);

        $agreement->refresh();
        $this->assertSame(WageRateAgreement::STATUS_SUPERSEDED, $agreement->status);

        $revisedAgreement = $reviseResult['document'];
        $this->assertSame('draft', $revisedAgreement->status);

        $voidResult = $revisionService->void('wage_rate_agreement', $revisedAgreement, $owner->id, 'ลูกค้ายกเลิก');
        $this->assertSame('void', $voidResult['action']);

        $revisedAgreement->refresh();
        $this->assertTrue($revisedAgreement->isVoided());
        $this->assertSame('draft', $revisedAgreement->status);

        $this->assertDatabaseHas('document_revisions', [
            'document_type' => 'wage_rate_agreement',
            'original_document_id' => $agreement->id,
            'action' => 'revise',
            'reason' => 'ปรับอัตราค่าจ้าง',
            'acted_by' => $owner->id,
        ]);
        $this->assertDatabaseHas('document_revisions', [
            'document_type' => 'wage_rate_agreement',
            'original_document_id' => $revisedAgreement->id,
            'action' => 'void',
            'reason' => 'ลูกค้ายกเลิก',
            'acted_by' => $owner->id,
        ]);
    }
}
