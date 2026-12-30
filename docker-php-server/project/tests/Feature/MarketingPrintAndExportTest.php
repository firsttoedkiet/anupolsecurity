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

class MarketingPrintAndExportTest extends TestCase
{
    use DatabaseTransactions;

    private function createOwner(): User
    {
        return User::where('type', 'owner')->first()
            ?? User::create([
                'first_name' => 'Owner',
                'last_name' => 'PrintExport',
                'type' => 'owner',
                'parent_id' => 0,
                'lang' => 'thai',
                'email' => 'owner-pe-' . Str::random(8) . '@example.test',
                'password' => Hash::make('secret123'),
            ]);
    }

    private function createClientWithUser(int $parentId, int $billingDay = 20): array
    {
        $clientUser = User::create([
            'first_name' => 'Client',
            'last_name' => 'PrintExport',
            'type' => 'client',
            'parent_id' => $parentId,
            'lang' => 'thai',
            'email' => 'client-pe-' . Str::random(8) . '@example.test',
            'password' => Hash::make('secret123'),
        ]);

        $clientData = [
            'user_id' => $clientUser->id,
            'parent_id' => $parentId,
            'address' => '456 Print Rd',
            'tax_id' => '0105559876543',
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

    public function test_contract_billing_falls_back_to_legacy_contract_invoice_new_id(): void
    {
        if (! Schema::hasColumn('security_employment_contracts', 'invoice_new_id')) {
            $this->markTestSkipped('security_employment_contracts.invoice_new_id column not present.');
        }

        $owner = $this->createOwner();
        [$clientUser, $client] = $this->createClientWithUser($owner->id, 20);

        // Create legacy invoice with NULL security_employment_contract_id and different client_id
        // so ONLY security_employment_contracts.invoice_new_id can match it.
        $otherUser = User::create([
            'first_name' => 'Legacy',
            'last_name' => 'InvoiceOwner',
            'type' => 'client',
            'parent_id' => $owner->id,
            'lang' => 'thai',
            'email' => 'legacy-inv-' . Str::random(8) . '@example.test',
            'password' => Hash::make('secret123'),
        ]);

        $invoiceData = [
            'invoice_prefix_id' => 98001,
            'parent_id' => $owner->id,
            'client_id' => $otherUser->id,
            'customer_name' => 'Legacy Fallback Co.',
            'invoice_date' => Carbon::today()->toDateString(),
            'status' => 'pending',
            'vat_included' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('invoice_new', 'security_employment_contract_id')) {
            $invoiceData['security_employment_contract_id'] = null;
        }
        $invoiceId = DB::table('invoice_new')->insertGetId($invoiceData);

        InvoiceNewItem::create([
            'invoice_new_id' => $invoiceId,
            'description' => 'Guard Service (Legacy)',
            'quantity' => 1,
            'unit_price' => 40000,
            'amount' => 40000,
            'is_deduction' => false,
        ]);

        Receipt::create([
            'receipt_prefix_id' => 98001,
            'parent_id' => $owner->id,
            'client_id' => $otherUser->id,
            'invoice_new_id' => $invoiceId,
            'customer_name' => 'Legacy Fallback Co.',
            'receipt_date' => Carbon::today()->toDateString(),
            'actual_received_amount' => 15000.00,
            'status' => 'completed',
            'vat_included' => true,
        ]);

        $contract = SecurityEmploymentContract::create([
            'parent_id' => $owner->id,
            'client_id' => $client->id,
            'invoice_new_id' => $invoiceId,
            'contract_no' => 'CT-LEG-' . Str::random(6),
            'contract_date' => Carbon::today()->toDateString(),
            'contractor_company_name' => 'Anupol Security Co., Ltd.',
            'contractor_address' => '99 HQ Rd, Bangkok',
            'contractor_rep_name' => 'Director Rep',
            'employer_company_name' => 'Legacy Fallback Co.',
            'employer_address' => '456 Print Rd',
            'employer_rep_name' => 'Client Rep',
            'site_location_detail' => 'Gate B',
            'contract_start_date' => Carbon::today()->subMonths(2)->toDateString(),
            'contract_end_date' => Carbon::today()->addDays(40)->toDateString(),
            'renewal_period_months' => 12,
            'subtotal_amount' => 40000.00,
            'vat_rate' => 7.00,
            'vat_amount' => 2800.00,
            'total_amount' => 42800.00,
            'status' => 'published',
        ]);

        $response = $this->actingAs($owner)->get(route('marketing.reports.contract-billing'));

        $response->assertStatus(200);
        $rows = $response->viewData('rows');
        $row = $rows->firstWhere('id', $contract->id);
        $this->assertNotNull($row);
        $this->assertTrue((bool) $row->used_fallback);
        $this->assertEquals(42800.00, (float) $row->billed_total);
        $this->assertEquals(15000.00, (float) $row->received_total);
        $this->assertEquals(27800.00, (float) $row->outstanding_total);
    }

    public function test_report_pdf_and_excel_exports_return_expected_content_types(): void
    {
        $owner = $this->createOwner();

        $billingPdf = $this->actingAs($owner)->get(route('marketing.reports.contract-billing.export-pdf'));
        $billingPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $billingPdf->headers->get('content-type'));

        $billingExcel = $this->actingAs($owner)->get(route('marketing.reports.contract-billing.export-excel'));
        $billingExcel->assertStatus(200);
        $this->assertStringContainsString(
            'spreadsheetml.sheet',
            (string) $billingExcel->headers->get('content-type')
        );

        $expiringPdf = $this->actingAs($owner)->get(route('marketing.reports.expiring-contracts.export-pdf', ['days' => 90]));
        $expiringPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $expiringPdf->headers->get('content-type'));

        $expiringExcel = $this->actingAs($owner)->get(route('marketing.reports.expiring-contracts.export-excel', ['days' => 90]));
        $expiringExcel->assertStatus(200);
        $this->assertStringContainsString(
            'spreadsheetml.sheet',
            (string) $expiringExcel->headers->get('content-type')
        );
    }

    public function test_print_style_partial_renders_th_sarabun_new_16pt_and_config_defaults(): void
    {
        $html = view('marketing.partials.print-style')->render();

        $this->assertStringContainsString('TH Sarabun New', $html);
        $this->assertStringContainsString('16pt', $html);
        $this->assertStringContainsString('.num-right', $html);
        $this->assertStringContainsString('size: A4', $html);

        $this->assertSame('TH Sarabun New', config('marketing.print_font_family'));
        $this->assertSame(16, (int) config('marketing.print_font_size_pt'));
        $this->assertSame('full_next_month', config('marketing.addendum_billing_mode'));
        $this->assertSame(['pdf', 'excel'], config('marketing.export_formats'));
    }
}
