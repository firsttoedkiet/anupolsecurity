<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MarketingClientAndContractTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::where('type', 'owner')->first()
            ?? User::factory()->create([
                'type' => 'owner',
                'parent_id' => 0,
            ]);

        foreach ([
            'manage client',
            'create client',
            'edit client',
            'show client',
            'manage quotation',
            'create quotation',
            'edit quotation',
            'manage security employment contract',
            'create security employment contract',
            'edit security employment contract',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            if (!$this->owner->can($perm)) {
                $this->owner->givePermissionTo($perm);
            }
        }

        Role::firstOrCreate([
            'name' => 'client',
            'guard_name' => 'web',
            'parent_id' => $this->owner->id,
        ]);

        $this->actingAs($this->owner);
    }

    public function test_create_client_without_email_and_with_marketing_fields(): void
    {
        $response = $this->post(route('client.store'), [
            'name' => 'Test NoEmail Corp ' . Str::random(6),
            'email' => '',
            'phone_number' => '0812345678',
            'address' => '99 Test Road, Bangkok',
            'tax_id' => '0105559999999',
            'contact_person' => 'Somchai Tester',
            'contact_phone' => '0899998888',
            'authorized_signatory_name' => 'Somsak Boss',
            'authorized_signatory_title' => 'Managing Director',
            'billing_day' => 25,
            'billing_cycle' => 'monthly',
            'billing_condition' => 'วางบิลทุกวันที่ 25 เครดิต 30 วัน',
            'contract_start_date' => '2026-01-01',
            'contract_end_date' => '2026-12-31',
            'contract_status' => 'Runing',
            'contract_notes' => 'Test MK-01',
        ]);

        $response->assertRedirect(route('client.index'));

        $user = User::where('phone_number', '0812345678')->latest('id')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email);
        $this->assertSame('thai', $user->lang);
        $this->assertFalse(Hash::check('123456', $user->password));

        $client = Client::where('user_id', $user->id)->first();
        $this->assertNotNull($client);
        $this->assertSame('Somchai Tester', $client->contact_person);
        $this->assertSame('0899998888', $client->contact_phone);
        $this->assertSame('Somsak Boss', $client->authorized_signatory_name);
        $this->assertSame('Managing Director', $client->authorized_signatory_title);
        $this->assertSame(25, $client->billing_day);
        $this->assertSame('monthly', $client->billing_cycle);
        $this->assertSame('วางบิลทุกวันที่ 25 เครดิต 30 วัน', $client->billing_condition);
    }

    public function test_summary_json_returns_client_id_and_user_id(): void
    {
        [$user, $client] = $this->makeTestClient();

        ClientLocation::create([
            'client_id' => $client->id,
            'parent_id' => $this->owner->id,
            'site_name' => 'HQ Site',
            'location' => '99 Test Road - HQ Site',
        ]);

        $res = $this->getJson(route('marketing.clients.summary-json', $client->id));
        $res->assertOk()
            ->assertJsonPath('client_id', $client->id)
            ->assertJsonPath('user_id', $user->id)
            ->assertJsonPath('name', $user->name)
            ->assertJsonPath('contact_person', 'Jane Contact')
            ->assertJsonCount(1, 'locations');
    }

    public function test_quotation_stores_real_client_user_id(): void
    {
        [$user, $client] = $this->makeTestClient();

        $res = $this->post(route('quotation.store'), [
            'client_id' => $user->id,
            'quotation_date' => '2026-12-21',
            'customer_name' => $user->name,
            'vat_included' => 1,
        ]);

        $quotation = Quotation::where('parent_id', $this->owner->id)->latest('id')->first();
        $this->assertNotNull($quotation);
        // store() redirects to the v24 show page when marketing routes are loaded
        $res->assertRedirect(route('marketing.v24.quotation.show', $quotation->id));
        $this->assertSame($user->id, (int) $quotation->client_id);
        $this->assertNotSame(0, (int) $quotation->client_id);
    }

    public function test_contract_rejects_create_without_client_and_allows_null_witness(): void
    {
        $failRes = $this->post(route('security-employment-contract.store'), [
            'contract_no' => 'TEST-NO-CLIENT',
            'contract_date' => '2026-12-21',
            'contractor_company_name' => 'Anupol',
            'contractor_address' => 'Khon Kaen',
            'contractor_rep_name' => 'Rep A',
            'employer_company_name' => 'No Client Corp',
            'employer_address' => 'Bangkok',
            'site_location_detail' => 'Site A',
            'contract_start_date' => '2026-01-01',
            'contract_end_date' => '2026-12-31',
            'renewal_period_months' => 12,
            'position' => ['Guard'],
            'working_hours' => ['07.00-19.00'],
            'day_shift_count' => [1],
            'night_shift_count' => [1],
            'price_per_person' => [15000],
            'vat_rate' => 7,
            'status' => 'draft',
        ]);
        $failRes->assertSessionHas('error');

        [$user, $client] = $this->makeTestClient();

        $okRes = $this->post(route('security-employment-contract.store'), [
            'client_id' => $client->id,
            'contract_no' => 'TEST-OPT-WITNESS-' . Str::random(4),
            'contract_date' => '2026-12-21',
            'contractor_company_name' => 'Anupol',
            'contractor_address' => 'Khon Kaen',
            'contractor_rep_name' => 'Rep A',
            'employer_company_name' => $user->name,
            'employer_address' => $client->address,
            'employer_witness_name' => null,
            'site_location_detail' => 'Site A',
            'contract_start_date' => '2026-01-01',
            'contract_end_date' => '2026-12-31',
            'renewal_period_months' => 12,
            'position' => ['Guard'],
            'working_hours' => ['07.00-19.00'],
            'day_shift_count' => [1],
            'night_shift_count' => [1],
            'price_per_person' => [15000],
            'vat_rate' => 7,
            'status' => 'draft',
        ]);

        $okRes->assertSessionHas('success');
        $created = SecurityEmploymentContract::where('client_id', $client->id)->latest('id')->first();
        $this->assertNotNull($created);
        $this->assertNull($created->employer_witness_name);
    }

    public function test_copy_master_and_one_click_renew_do_not_mutate_source(): void
    {
        [$userA, $clientA] = $this->makeTestClient('Client A');
        [$userB, $clientB] = $this->makeTestClient('Client B');

        $master = SecurityEmploymentContract::create([
            'parent_id' => $this->owner->id,
            'client_id' => $clientA->id,
            'contract_no' => 'MASTER-' . Str::random(6),
            'contract_date' => '2026-01-01',
            'contractor_company_name' => 'Anupol',
            'contractor_address' => 'Khon Kaen',
            'contractor_rep_name' => 'Rep A',
            'employer_company_name' => $userA->name,
            'employer_address' => $clientA->address,
            'employer_rep_name' => 'Boss A',
            'site_location_detail' => 'Master Site',
            'contract_start_date' => '2026-01-01',
            'contract_end_date' => '2026-12-31',
            'renewal_period_months' => 12,
            'vat_rate' => 7,
            'status' => SecurityEmploymentContract::STATUS_PUBLISHED,
            'is_master_copy' => true,
        ]);
        $master->items()->create([
            'working_hours' => '07.00-19.00',
            'position' => 'Guard',
            'day_shift_count' => 2,
            'night_shift_count' => 2,
            'total_count' => 4,
            'price_per_person' => 15000,
            'price_per_month' => 60000,
            'sort_order' => 0,
        ]);

        // Copy Master -> Client B
        $copyRes = $this->post(route('security-employment-contract.copy-master', $master->id), [
            'client_id' => $clientB->id,
        ]);
        $copyRes->assertSessionHas('success');

        $clone = SecurityEmploymentContract::where('parent_contract_id', $master->id)
            ->where('client_id', $clientB->id)
            ->first();
        $this->assertNotNull($clone);
        $this->assertNotSame($master->contract_no, $clone->contract_no);
        $this->assertFalse((bool) $clone->is_master_copy);
        $this->assertCount(1, $clone->items);

        $master->refresh();
        $this->assertSame($clientA->id, (int) $master->client_id);
        $this->assertTrue((bool) $master->is_master_copy);

        // 1-Click Renew
        $renewRes = $this->post(route('security-employment-contract.renew', $master->id));
        $renewRes->assertSessionHas('success');

        $renewed = SecurityEmploymentContract::where('parent_contract_id', $master->id)
            ->where('id', '!=', $clone->id)
            ->first();
        $this->assertNotNull($renewed);
        $this->assertNotSame($master->contract_no, $renewed->contract_no);
        $this->assertSame('2027-01-01', $renewed->contract_start_date->format('Y-m-d'));
        $this->assertSame('2027-12-31', $renewed->contract_end_date->format('Y-m-d'));
    }

    public function test_upload_draft_pdf_and_save_postal_tracking(): void
    {
        Storage::fake('public');
        [$user, $client] = $this->makeTestClient();

        $contract = SecurityEmploymentContract::create([
            'parent_id' => $this->owner->id,
            'client_id' => $client->id,
            'contract_no' => 'TRK-' . Str::random(6),
            'contract_date' => '2026-01-01',
            'contractor_company_name' => 'Anupol',
            'contractor_address' => 'Khon Kaen',
            'contractor_rep_name' => 'Rep A',
            'employer_company_name' => $user->name,
            'employer_address' => $client->address,
            'employer_rep_name' => 'Boss TRK',
            'site_location_detail' => 'Site TRK',
            'contract_start_date' => '2026-01-01',
            'contract_end_date' => '2026-12-31',
            'renewal_period_months' => 12,
            'vat_rate' => 7,
            'status' => SecurityEmploymentContract::STATUS_DRAFT,
        ]);

        $draftPdf = UploadedFile::fake()->create('client_draft.pdf', 50, 'application/pdf');
        $signedPdf = UploadedFile::fake()->create('signed_final.pdf', 50, 'application/pdf');

        $this->post(route('security-employment-contract.attachments', $contract->id), [
            'client_draft_pdf' => $draftPdf,
            'signed_attachment' => $signedPdf,
        ])->assertSessionHas('success');

        $this->post(route('security-employment-contract.tracking', $contract->id), [
            'postal_carrier' => 'EMS Thailand',
            'postal_tracking_no' => 'EF123456789TH',
            'sent_date' => '2026-12-21',
            'signed_received_date' => '2026-12-24',
        ])->assertSessionHas('success');

        $contract->refresh();
        $this->assertNotEmpty($contract->client_draft_pdf_path);
        $this->assertNotEmpty($contract->signed_attachment);
        Storage::disk('public')->assertExists($contract->client_draft_pdf_path);
        Storage::disk('public')->assertExists($contract->signed_attachment);
        $this->assertSame('EMS Thailand', $contract->postal_carrier);
        $this->assertSame('EF123456789TH', $contract->postal_tracking_no);
        $this->assertSame('2026-12-21', $contract->sent_date->format('Y-m-d'));
        $this->assertSame('2026-12-24', $contract->signed_received_date->format('Y-m-d'));
    }

    /**
     * @return array{0: User, 1: Client}
     */
    private function makeTestClient(string $prefix = 'MKT Client'): array
    {
        $user = User::create([
            'name' => $prefix . ' ' . Str::random(5),
            'email' => null,
            'phone_number' => '0800000001',
            'password' => Hash::make(Str::random(32)),
            'type' => 'client',
            'lang' => 'thai',
            'parent_id' => $this->owner->id,
        ]);

        $client = Client::create([
            'user_id' => $user->id,
            'client_id' => random_int(100000, 999999),
            'parent_id' => $this->owner->id,
            'address' => '123 Test St',
            'tax_id' => '0105551234567',
            'contact_person' => 'Jane Contact',
            'contact_phone' => '0811112222',
            'authorized_signatory_name' => 'Boss Sign',
            'authorized_signatory_title' => 'Director',
            'billing_day' => 25,
            'billing_cycle' => 'monthly',
            'billing_condition' => 'Net 30',
        ]);

        return [$user, $client];
    }
}
