<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateVersion;
use App\Models\InvoiceNew;
use App\Models\Quotation;
use App\Models\Receipt;
use App\Models\SecurityEmploymentContract;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MarketingAccountingControlsAndAutofillTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::where('type', 'owner')->first()
            ?? User::create([
                'name' => 'Owner ' . Str::random(5),
                'email' => 'owner-' . Str::random(8) . '@example.test',
                'password' => Hash::make('password'),
                'type' => 'owner',
                'parent_id' => 0,
            ]);

        foreach ([
            'manage invoice-new',
            'create invoice-new',
            'edit invoice-new',
            'show invoice-new',
            'manage receipt',
            'create receipt',
            'edit receipt',
            'show receipt',
            'manage quotation',
            'create quotation',
            'show quotation',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            if (!$this->owner->can($perm)) {
                $this->owner->givePermissionTo($perm);
            }
        }

        $this->actingAs($this->owner);
    }

    private function makeClient(string $label): Client
    {
        $user = User::create([
            'name' => 'Client ' . $label . ' ' . Str::random(4),
            'email' => 'client-' . Str::random(8) . '@example.test',
            'password' => Hash::make('password'),
            'type' => 'client',
            'parent_id' => $this->owner->id,
        ]);

        return Client::create([
            'user_id' => $user->id,
            'client_id' => random_int(100000, 999999),
            'address' => '123 Test Rd, Bangkok',
            'tax_id' => '0105559999999',
            'parent_id' => $this->owner->id,
        ]);
    }

    private function makeContract(Client $client, int $headCount, int $guardCount, float $subtotal): SecurityEmploymentContract
    {
        return SecurityEmploymentContract::create([
            'parent_id' => $this->owner->id,
            'client_id' => $client->id,
            'contract_no' => 'TST-' . Str::upper(Str::random(6)),
            'contract_date' => now()->toDateString(),
            'contractor_company_name' => 'Anupol Security Test Co., Ltd.',
            'contractor_address' => '999 Contractor Rd, Bangkok',
            'contractor_rep_name' => 'Contractor Rep',
            'employer_company_name' => $client->users?->name ?? 'Test Company',
            'employer_address' => $client->address,
            'employer_rep_name' => 'Employer Rep',
            'site_location_detail' => 'Main Test Site',
            'contract_start_date' => now()->startOfMonth()->toDateString(),
            'contract_end_date' => now()->addYear()->toDateString(),
            'head_count' => $headCount,
            'guard_count' => $guardCount,
            'head_team_monthly_fee' => 0,
            'guard_team_monthly_fee' => $subtotal,
            'subtotal_amount' => $subtotal,
            'vat_rate' => 7.00,
            'vat_amount' => round($subtotal * 0.07, 2),
            'total_amount' => round($subtotal * 1.07, 2),
            'status' => SecurityEmploymentContract::STATUS_PUBLISHED,
            'created_by' => $this->owner->id,
        ]);
    }

    public function test_batch_create_invoice_with_two_clients_and_adjusted_headcount(): void
    {
        $clientA = $this->makeClient('A');
        $clientB = $this->makeClient('B');

        // Contract A: 10 guards, 200,000 THB/month -> confirmed 8 -> 160,000 THB
        $contractA = $this->makeContract($clientA, 0, 10, 200000.00);
        // Contract B: 4 guards, 80,000 THB/month -> confirmed 4 -> 80,000 THB
        $contractB = $this->makeContract($clientB, 1, 3, 80000.00);

        $response = $this->postJson(route('invoice-new.batch-store'), [
            'invoice_date' => now()->toDateString(),
            'period_start_date' => now()->startOfMonth()->toDateString(),
            'period_end_date' => now()->endOfMonth()->toDateString(),
            'book_no' => '001',
            'vat_included' => 1,
            'contract_ids' => [$contractA->id, $contractB->id],
            'confirmed_headcount' => [
                $contractA->id => 8,
                $contractB->id => 4,
            ],
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('count', 2);

        $invA = InvoiceNew::where('security_employment_contract_id', $contractA->id)->latest('id')->first();
        $invB = InvoiceNew::where('security_employment_contract_id', $contractB->id)->latest('id')->first();

        $this->assertNotNull($invA);
        $this->assertNotNull($invB);

        // invoice_new.client_id stores users.id (clients.user_id)
        $this->assertSame((int) $clientA->user_id, (int) $invA->client_id);
        $this->assertSame((int) $clientB->user_id, (int) $invB->client_id);
        $this->assertSame(8, (int) $invA->confirmed_headcount);
        $this->assertSame(4, (int) $invB->confirmed_headcount);
        $this->assertSame(InvoiceNew::STATUS_PENDING, $invA->status);
        $this->assertSame(InvoiceNew::STATUS_PENDING, $invB->status);

        $this->assertEqualsWithDelta(160000.00, (float) $invA->getTotals()['sub_total'], 0.01);
        $this->assertEqualsWithDelta(80000.00, (float) $invB->getTotals()['sub_total'], 0.01);
    }

    public function test_receipt_approve_and_complete_block_null_or_zero_actual_received_amount(): void
    {
        Storage::fake('public');
        $client = $this->makeClient('R');

        $receiptNull = Receipt::create([
            'receipt_prefix_id' => random_int(100000, 999999),
            'parent_id' => $this->owner->id,
            'client_id' => $client->user_id,
            'customer_name' => $client->users?->name,
            'receipt_date' => now()->toDateString(),
            'payment_received_date' => null,
            'actual_received_amount' => null,
            'status' => Receipt::STATUS_PENDING,
            'vat_included' => true,
        ]);

        $receiptZero = Receipt::create([
            'receipt_prefix_id' => random_int(100000, 999999),
            'parent_id' => $this->owner->id,
            'client_id' => $client->user_id,
            'customer_name' => $client->users?->name,
            'receipt_date' => now()->toDateString(),
            'payment_received_date' => now()->toDateString(),
            'actual_received_amount' => 0.00,
            'status' => Receipt::STATUS_PENDING,
            'vat_included' => true,
        ]);

        $this->putJson(route('receipt.approve', Crypt::encrypt($receiptNull->id)))
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->putJson(route('receipt.approve', Crypt::encrypt($receiptZero->id)))
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->postJson(route('receipt.complete', Crypt::encrypt($receiptNull->id)), [
            'attachment' => UploadedFile::fake()->create('slip.pdf', 50, 'application/pdf'),
        ])->assertStatus(422);

        $this->assertSame(Receipt::STATUS_PENDING, $receiptNull->fresh()->status);
        $this->assertSame(Receipt::STATUS_PENDING, $receiptZero->fresh()->status);

        // Now provide valid actual_received_amount > 0 and payment_received_date
        $receiptValid = Receipt::create([
            'receipt_prefix_id' => random_int(100000, 999999),
            'parent_id' => $this->owner->id,
            'client_id' => $client->user_id,
            'customer_name' => $client->users?->name,
            'receipt_date' => now()->toDateString(),
            'payment_received_date' => now()->toDateString(),
            'actual_received_amount' => 50000.00,
            'status' => Receipt::STATUS_PENDING,
            'vat_included' => true,
        ]);

        $receiptValid->forceFill(['sign_authorized_signatory' => 'upload/receipt/pads/ceo.png'])->save();
        $this->putJson(route('receipt.approve', Crypt::encrypt($receiptValid->id)))
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertSame(Receipt::STATUS_COMPLETED, $receiptValid->fresh()->status);
    }

    public function test_historical_receipts_index_still_returns_200(): void
    {
        $client = $this->makeClient('H');

        Receipt::create([
            'receipt_prefix_id' => random_int(100000, 999999),
            'parent_id' => $this->owner->id,
            'client_id' => $client->user_id,
            'customer_name' => $client->users?->name,
            'receipt_date' => now()->toDateString(),
            'payment_received_date' => null,
            'actual_received_amount' => null,
            'status' => Receipt::STATUS_COMPLETED,
            'vat_included' => true,
        ]);

        $this->get(route('receipt.index'))->assertStatus(200);
    }

    public function test_quotation_saves_company_profile_version_id(): void
    {
        if (!Schema::hasColumn('quotations', 'company_profile_version_id')) {
            $this->markTestSkipped('quotations.company_profile_version_id column missing');
        }

        $client = $this->makeClient('Q');

        $template = DocumentTemplate::create([
            'parent_id' => $this->owner->id,
            'doc_type' => DocumentTemplate::DOC_TYPE_COMPANY_PROFILE,
            'name' => 'Company Profile Test',
            'is_active' => true,
            'created_by' => $this->owner->id,
        ]);

        $version = DocumentTemplateVersion::create([
            'document_template_id' => $template->id,
            'version_no' => 1,
            'file_path' => 'upload/templates/company-profile-test.pdf',
            'change_note' => 'Initial test version',
            'created_by' => $this->owner->id,
        ]);

        $template->update(['current_version_id' => $version->id]);

        $res = $this->post(route('quotation.store'), [
            'quotation_date' => now()->toDateString(),
            'client_id' => $client->user_id,
            'customer_name' => 'Quotation Test Co.',
            'company_profile_version_id' => $version->id,
            'vat_included' => 1,
        ]);
        $res->assertSessionHas('success');

        $quotation = Quotation::where('customer_name', 'Quotation Test Co.')->latest('id')->first();
        $this->assertNotNull($quotation);
        // store() redirects to the v24 show page when marketing routes are loaded
        $res->assertRedirect(route('marketing.v24.quotation.show', $quotation->id));
        $this->assertSame((int) $version->id, (int) $quotation->company_profile_version_id);

        $this->get(route('quotation.show', Crypt::encrypt($quotation->id)))
            ->assertStatus(200)
            ->assertSee(route('marketing.templates.versions.download', $version->id), false);
    }

    private function handOffToFinance(SecurityEmploymentContract $contract): void
    {
        Permission::firstOrCreate(['name' => 'manage marketing workspace', 'guard_name' => 'web']);
        $this->owner->givePermissionTo('manage marketing workspace');
        $this->post(route('marketing.workflow.contract.handoff-billing', $contract->id))->assertRedirect();
    }

    public function test_handed_off_contract_is_first_and_preselected_until_it_is_billed(): void
    {
        $other = $this->makeContract($this->makeClient('Other'), 0, 3, 60000.00);
        $sent = $this->makeContract($this->makeClient('Sent'), 0, 6, 114400.00);
        $sent->forceFill(['customer_sign_status' => 'signed'])->save();
        $this->handOffToFinance($sent);

        $this->assertDatabaseHas('user_notifications', [
            'type' => 'marketing_billing_handoff',
            'related_id' => $sent->id,
            'action_url' => route('invoice-new.batch-create', ['contract' => $sent->id]),
        ]);

        $checkbox = '/value="' . $sent->id . '"\s+checked/';
        $url = route('invoice-new.batch-create', ['contract' => $sent->id]);

        $page = $this->get($url)->assertOk();
        $this->assertSame($sent->id, $page->viewData('contracts')->first()->id);
        $this->assertMatchesRegularExpression($checkbox, $page->getContent());
        $this->get(route('marketing.v24.contract.show', $sent->id))->assertOk()
            ->assertSee('ส่งข้อมูลแล้ว รอฝ่ายการเงินออกใบวางบิล');

        // ไม่ได้เปิดจากลิงก์: ยังอยู่ก่อนสัญญาที่ไม่ได้ถูกส่งมา แต่ไม่ถูกติ๊กให้
        $plain = $this->get(route('invoice-new.batch-create'))->assertOk();
        $ids = $plain->viewData('contracts')->pluck('id');
        $this->assertLessThan($ids->search($other->id), $ids->search($sent->id));
        $this->assertDoesNotMatchRegularExpression($checkbox, $plain->getContent());

        $this->postJson(route('invoice-new.batch-store'), [
            'invoice_date' => now()->toDateString(),
            'contract_ids' => [$sent->id],
        ])->assertStatus(201);
        $invoice = InvoiceNew::where('security_employment_contract_id', $sent->id)->firstOrFail();

        $billed = $this->get($url)->assertOk()->assertSee($invoice->ref_no);
        $this->assertDoesNotMatchRegularExpression($checkbox, $billed->getContent());
        $this->assertFalse($billed->viewData('contracts')->firstWhere('id', $sent->id)->awaiting_first_invoice);
        $this->get(route('marketing.v24.contract.show', $sent->id))->assertOk()
            ->assertSee('ออกใบวางบิลแล้ว')->assertSee($invoice->ref_no);
    }

    public function test_batch_create_does_not_expose_contract_of_another_tenant(): void
    {
        $foreign = $this->makeContract($this->makeClient('Foreign'), 0, 2, 40000.00);
        $foreign->forceFill(['parent_id' => $this->owner->id + 999999])->save();

        $page = $this->get(route('invoice-new.batch-create', ['contract' => $foreign->id]))->assertOk();
        $this->assertNull($page->viewData('focusContract'));
        $page->assertDontSee($foreign->contract_no);
    }

    public function test_contracted_headcount_counts_every_position(): void
    {
        $contract = $this->makeContract($this->makeClient('HC'), 0, 4, 114400.00);
        $this->assertSame(4, $contract->contractedHeadcount());

        foreach ([['security guard', 2, 2, 4], ['security chief', 1, 1, 0]] as $i => [$position, $day, $night, $total]) {
            \App\Models\SecurityEmploymentContractItem::create([
                'contract_id' => $contract->id,
                'position' => $position,
                'day_shift_count' => $day,
                'night_shift_count' => $night,
                'total_count' => $total,
                'sort_order' => $i + 1,
            ]);
        }

        $contract = $contract->fresh();
        $this->assertSame(6, $contract->contractedHeadcount());
        $this->assertSame('security guard 4, security chief 2', $contract->headcountBreakdown());
    }

    /**
     * @dataProvider personnelRequestHeadcountProvider
     */
    public function test_personnel_request_follows_contract_headcount(int $surveyCount, int $chiefs, int $expected, string $expectedShift): void
    {
        foreach (['manage marketing workspace', 'create personnel request'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            $this->owner->givePermissionTo($perm);
        }

        $client = $this->makeClient('PR');
        $contract = $this->makeContract($client, 0, 0, 114400.00);
        $contract->forceFill(['customer_sign_status' => 'signed'])->save();
        \App\Models\SiteSurveyInfo::create([
            'parent_id' => $this->owner->id,
            'client_id' => $client->id,
            'establishment_name' => 'PR site',
            'guard_headcount' => $surveyCount,
            'shift_info' => 'ข้อความกะจากใบสำรวจ',
        ]);
        foreach (['security guard' => 4, 'security chief' => $chiefs] as $position => $count) {
            if ($count > 0) {
                $contract->items()->create([
                    'position' => $position,
                    'day_shift_count' => $count / 2,
                    'night_shift_count' => $count / 2,
                    'total_count' => $count,
                ]);
            }
        }

        $form = $this->get(route('personnel-request.create', ['contract_id' => $contract->id]))->assertOk();
        $prefill = $form->viewData('prefill');
        $this->assertSame($expected, $prefill->qty_security_guard_male);
        $this->assertSame($expectedShift, $prefill->shift_info);
        $form->assertSee('name="shift_info" value="' . $expectedShift . '"', false);

        $this->post(route('marketing.workflow.contract.handoff-hr', $contract->id))->assertRedirect();
        $pr = \App\Models\PersonnelRequest::where('security_employment_contract_id', $contract->id)->firstOrFail();
        $this->assertSame($expected, $pr->qty_security_guard_male);
        $this->assertSame($expectedShift, $pr->shift_info);
        $this->assertStringContainsString('security guard 4', implode(' ', $pr->purposes));
    }

    public function personnelRequestHeadcountProvider(): array
    {
        return [
            'contract adds chiefs' => [4, 2, 6, 'กลางวัน 3 นาย / กลางคืน 3 นาย'],
            'same as survey' => [4, 0, 4, 'ข้อความกะจากใบสำรวจ'],
        ];
    }

    private function makeQuotation(string $approval, string $customer): Quotation
    {
        return Quotation::create([
            'parent_id' => $this->owner->id,
            'quotation_prefix_id' => 'QT-CMK-' . uniqid(),
            'client_id' => 0,
            'quotation_date' => now()->toDateString(),
            'customer_name' => 'CMK Guard Co.',
            'approval_status' => $approval,
            'customer_status' => $customer,
            'revision_no' => 1,
        ]);
    }

    public function test_contract_requires_customer_acceptance(): void
    {
        $quotation = $this->makeQuotation('approved', 'pending');
        $url = route('marketing.workflow.quotation.create-contract', $quotation->id);

        $this->post($url)->assertSessionHas('error');
        $this->assertFalse(SecurityEmploymentContract::where('quotation_id', $quotation->id)->exists());
        $this->get(route('marketing.v24.quotation.show', $quotation->id))->assertOk()->assertDontSee($url);

        $quotation->update(['customer_status' => 'accepted']);
        $this->get(route('marketing.v24.quotation.show', $quotation->id))->assertOk()->assertSee($url);
        $this->post($url)->assertRedirect();
        $this->assertTrue(SecurityEmploymentContract::where('quotation_id', $quotation->id)->exists());
    }

    public function test_quotation_revision_requires_customer_rejection(): void
    {
        $quotation = $this->makeQuotation('approved', 'accepted');
        $url = route('marketing.workflow.quotation.customer-response', $quotation->id);

        $this->post($url, ['decision' => 'revise'])->assertSessionHas('error');
        $this->assertSame('approved', $quotation->fresh()->approval_status);
        $this->assertSame(1, (int) $quotation->fresh()->revision_no);

        $quotation->update(['customer_status' => 'rejected']);
        $this->post($url, ['decision' => 'revise'])->assertSessionHas('success');
        $this->assertSame('draft', $quotation->fresh()->approval_status);
        $this->assertSame(2, (int) $quotation->fresh()->revision_no);

        $this->post($url, ['decision' => 'accepted'])->assertSessionHas('error');
        $this->assertSame('pending', $quotation->fresh()->customer_status);
    }

    public function test_only_marketing_can_create_or_edit_contract(): void
    {
        $quotation = $this->makeQuotation('approved', 'accepted');
        $contract = $this->makeContract($this->makeClient('CEO'), 0, 1, 1000.00);

        $this->actingAs(User::where('type', 'CEO')->where('parent_id', $this->owner->id)->firstOrFail());
        $this->post(route('marketing.workflow.quotation.create-contract', $quotation->id))->assertForbidden();
        $this->get(route('security-employment-contract.create'))->assertForbidden();
        $this->post(route('security-employment-contract.store'))->assertForbidden();
        $this->get(route('security-employment-contract.edit', encrypt($contract->id)))->assertForbidden();
        $this->put(route('security-employment-contract.update', encrypt($contract->id)))->assertForbidden();
        $this->post(route('security-employment-contract.renew', encrypt($contract->id)))->assertForbidden();

        $this->actingAs(User::where('type', 'Patrol')->where('parent_id', $this->owner->id)->firstOrFail());
        $this->post(route('marketing.workflow.quotation.create-contract', $quotation->id))->assertForbidden();
        $this->assertFalse(SecurityEmploymentContract::where('quotation_id', $quotation->id)->exists());
    }

    public function test_approved_contract_is_locked_but_its_renewal_starts_a_new_approval(): void
    {
        foreach (['create', 'edit', 'delete', 'show', 'manage'] as $verb) {
            Permission::firstOrCreate(['name' => $verb . ' security employment contract', 'guard_name' => 'web']);
            $this->owner->givePermissionTo($verb . ' security employment contract');
        }
        $contract = $this->makeContract($this->makeClient('LOCK'), 0, 1, 1000.00);
        $contract->forceFill(['executive_approval_status' => 'approved', 'customer_sign_status' => 'signed', 'revision_no' => 3])->save();
        $editUrl = fn ($c) => route('security-employment-contract.edit', encrypt($c->id));

        $this->get($editUrl($contract))->assertRedirect()->assertSessionHas('error');
        $this->put(route('security-employment-contract.update', encrypt($contract->id)), [])->assertSessionHas('error');
        $this->get(route('security-employment-contract.show', encrypt($contract->id)))->assertOk()->assertDontSee('/edit"', false);

        $this->post(route('security-employment-contract.renew', encrypt($contract->id)))->assertRedirect();
        $renewed = SecurityEmploymentContract::where('parent_contract_id', $contract->id)->firstOrFail();
        $this->assertSame('draft', $renewed->executive_approval_status);
        $this->assertSame('pending', $renewed->customer_sign_status);
        $this->assertSame(1, (int) $renewed->revision_no);
        $this->get($editUrl($renewed))->assertOk();

        // ลูกค้าขอแก้ไข: แก้ได้เฉพาะตอนสัญญากลับเป็นร่างแล้ว
        $contract->forceFill(['customer_sign_status' => 'revision_requested'])->save();
        $this->get($editUrl($contract))->assertRedirect()->assertSessionHas('error');
        $contract->forceFill(['executive_approval_status' => 'draft'])->save();
        $this->get($editUrl($contract))->assertOk();
    }
}
