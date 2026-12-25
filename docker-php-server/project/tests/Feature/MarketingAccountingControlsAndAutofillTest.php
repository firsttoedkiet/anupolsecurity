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

        $quotation = Quotation::where('customer_name', 'Quotation Test Co.')->latest('id')->first();
        $this->assertNotNull($quotation);
        // store() redirects to the v24 show page when marketing routes are loaded
        $res->assertRedirect(route('marketing.v24.quotation.show', $quotation->id));
        $this->assertSame((int) $version->id, (int) $quotation->company_profile_version_id);

        $this->get(route('quotation.show', Crypt::encrypt($quotation->id)))
            ->assertStatus(200)
            ->assertSee(route('marketing.templates.versions.download', $version->id), false);
    }
}
