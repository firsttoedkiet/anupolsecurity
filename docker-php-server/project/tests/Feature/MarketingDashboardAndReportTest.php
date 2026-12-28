<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\InvoiceNewItem;
use App\Models\Receipt;
use App\Models\SecurityEmploymentContract;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarketingDashboardAndReportTest extends TestCase
{
    use DatabaseTransactions;

    private function createOwner(): User
    {
        return User::where('type', 'owner')->first()
            ?? User::create([
                'first_name' => 'Owner',
                'last_name' => 'MKT',
                'type' => 'owner',
                'parent_id' => 0,
                'lang' => 'thai',
                'email' => 'owner-mkt-' . Str::random(8) . '@example.test',
                'password' => Hash::make('secret123'),
            ]);
    }

    private function createClientWithUser(int $parentId, int $billingDay = 25): array
    {
        $clientUser = User::create([
            'first_name' => 'Client',
            'last_name' => 'MKT',
            'type' => 'client',
            'parent_id' => $parentId,
            'lang' => 'thai',
            'email' => 'client-mkt-' . Str::random(8) . '@example.test',
            'password' => Hash::make('secret123'),
        ]);

        $clientData = [
            'user_id' => $clientUser->id,
            'parent_id' => $parentId,
            'address' => '123 Test Rd',
            'tax_id' => '0105551234567',
        ];
        if (Schema::hasColumn('clients', 'billing_day')) {
            $clientData['billing_day'] = $billingDay;
        }
        if (Schema::hasColumn('clients', 'billing_cycle')) {
            $clientData['billing_cycle'] = 'monthly';
        }

        $client = Client::create($clientData);

        return [$clientUser, $client];
    }

    private function createContract(int $parentId, int $clientId, array $overrides = []): SecurityEmploymentContract
    {
        return SecurityEmploymentContract::create(array_merge([
            'parent_id' => $parentId,
            'client_id' => $clientId,
            'contract_no' => 'CT-TEST-' . Str::random(6),
            'contract_date' => Carbon::today()->toDateString(),
            'contractor_company_name' => 'Anupol Security Co., Ltd.',
            'contractor_address' => '99 HQ Rd, Bangkok',
            'contractor_rep_name' => 'Director Rep',
            'employer_company_name' => 'Test Company',
            'employer_address' => '123 Client Rd, Bangkok',
            'employer_rep_name' => 'Client Rep',
            'site_location_detail' => 'Main Gate',
            'contract_start_date' => Carbon::today()->subMonths(6)->toDateString(),
            'contract_end_date' => Carbon::today()->addDays(45)->toDateString(),
            'renewal_period_months' => 12,
            'subtotal_amount' => 100000.00,
            'vat_rate' => 7.00,
            'vat_amount' => 7000.00,
            'total_amount' => 107000.00,
            'status' => 'published',
        ], $overrides));
    }

    public function test_marketing_dashboard_returns_all_five_sections(): void
    {
        $owner = $this->createOwner();
        [, $client] = $this->createClientWithUser($owner->id, 15);

        $this->createContract($owner->id, $client->id, [
            'contract_no' => 'CT-DASH-' . Str::random(5),
            'employer_company_name' => 'Test Dashboard Co.',
            'contract_end_date' => Carbon::today()->addDays(45)->toDateString(),
            'total_amount' => 107000.00,
        ]);

        $response = $this->actingAs($owner)->get(route('marketing.dashboard', [
            'billing_day' => 15,
            'expiry_days' => 90,
        ]));

        $response->assertStatus(200);
        $response->assertViewIs('marketing.dashboard.index');
        $response->assertViewHasAll([
            'billingDueContracts',
            'pendingPersonnelRequests',
            'pendingQuotations',
            'expiringContracts',
            'handoffSummary',
        ]);
        $response->assertSee('Test Dashboard Co.');
    }

    public function test_contract_billing_report_reconciles_totals_and_handles_null_receipts(): void
    {
        $owner = $this->createOwner();
        [$clientUser, $client] = $this->createClientWithUser($owner->id, 18);

        $contract = $this->createContract($owner->id, $client->id, [
            'contract_no' => 'CT-REC-' . Str::random(5),
            'employer_company_name' => 'Reconcile Corp',
            'contract_start_date' => Carbon::today()->subMonths(3)->toDateString(),
            'contract_end_date' => Carbon::today()->addMonths(9)->toDateString(),
            'total_amount' => 107000.00,
        ]);

        $invoiceData = [
            'invoice_prefix_id' => 90001,
            'parent_id' => $owner->id,
            'client_id' => $clientUser->id,
            'customer_name' => 'Reconcile Corp',
            'invoice_date' => Carbon::today()->toDateString(),
            'status' => 'pending',
            'vat_included' => true,
        ];
        if (Schema::hasColumn('invoice_new', 'security_employment_contract_id')) {
            $invoiceData['security_employment_contract_id'] = $contract->id;
        }
        $invoiceId = DB::table('invoice_new')->insertGetId(array_merge($invoiceData, [
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        InvoiceNewItem::create([
            'invoice_new_id' => $invoiceId,
            'description' => 'Security Service',
            'quantity' => 1,
            'unit_price' => 50000,
            'amount' => 50000,
            'is_deduction' => false,
        ]);

        // Receipt with NULL actual_received_amount (must NOT crash)
        Receipt::create([
            'receipt_prefix_id' => 90001,
            'parent_id' => $owner->id,
            'client_id' => $clientUser->id,
            'invoice_new_id' => $invoiceId,
            'customer_name' => 'Reconcile Corp',
            'receipt_date' => Carbon::today()->toDateString(),
            'actual_received_amount' => null,
            'status' => 'pending',
            'vat_included' => true,
        ]);

        // Receipt with actual_received_amount = 30000
        Receipt::create([
            'receipt_prefix_id' => 90002,
            'parent_id' => $owner->id,
            'client_id' => $clientUser->id,
            'invoice_new_id' => $invoiceId,
            'customer_name' => 'Reconcile Corp',
            'receipt_date' => Carbon::today()->toDateString(),
            'actual_received_amount' => 30000.00,
            'status' => 'completed',
            'vat_included' => true,
        ]);

        $response = $this->actingAs($owner)->get(route('marketing.reports.contract-billing'));

        $response->assertStatus(200);
        $response->assertViewIs('marketing.reports.contract-billing');

        $rows = $response->viewData('rows');
        $row = $rows->firstWhere('id', $contract->id);
        $this->assertNotNull($row);
        $this->assertEquals(107000.00, (float) $row->contract_total);
        // 50,000 + 7% VAT = 53,500.00
        $this->assertEquals(53500.00, (float) $row->billed_total);
        // NULL + 30,000 = 30,000.00
        $this->assertEquals(30000.00, (float) $row->received_total);
        $this->assertEquals(23500.00, (float) $row->outstanding_total);
    }

    public function test_expiring_contracts_report_filters_by_days(): void
    {
        $owner = $this->createOwner();
        [, $client] = $this->createClientWithUser($owner->id, 1);

        $expiringSoon = $this->createContract($owner->id, $client->id, [
            'contract_no' => 'CT-EXP-SOON-' . Str::random(4),
            'employer_company_name' => 'Expiring Soon Co.',
            'contract_start_date' => Carbon::today()->subYear()->toDateString(),
            'contract_end_date' => Carbon::today()->addDays(45)->toDateString(),
            'total_amount' => 50000.00,
        ]);

        $expiringLater = $this->createContract($owner->id, $client->id, [
            'contract_no' => 'CT-EXP-LATE-' . Str::random(4),
            'employer_company_name' => 'Expiring Later Co.',
            'contract_start_date' => Carbon::today()->subMonths(2)->toDateString(),
            'contract_end_date' => Carbon::today()->addDays(180)->toDateString(),
            'total_amount' => 80000.00,
        ]);

        $response = $this->actingAs($owner)->get(route('marketing.reports.expiring-contracts', ['days' => 90]));

        $response->assertStatus(200);
        $response->assertViewIs('marketing.reports.expiring-contracts');
        $contracts = $response->viewData('contracts');
        $ids = $contracts->pluck('id')->all();

        $this->assertContains($expiringSoon->id, $ids);
        $this->assertNotContains($expiringLater->id, $ids);
    }
}
