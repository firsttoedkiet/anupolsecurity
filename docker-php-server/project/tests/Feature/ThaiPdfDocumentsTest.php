<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ContractSetting;
use App\Models\ContractUser;
use App\Models\InvoiceNew;
use App\Models\InvoiceNewItem;
use App\Models\JobDescription;
use App\Models\JobDescriptionSignature;
use App\Models\Receipt;
use App\Models\ReceiptItem;
use App\Models\SecurityEmploymentContract;
use App\Models\User;
use App\Models\WageRateAgreement;
use App\Services\ContractUserAutoSignedPdfService;
use App\Services\JobDescriptionAutoSignedPdfService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** PDF ภาษาไทยทุกใบต้องสร้างได้แม้เครื่องยังไม่มี storage/fonts และต้องฝังฟอนต์ไทย */
class ThaiPdfDocumentsTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private string $originalStorage;
    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $owner = User::where('type', 'owner')->first();
        if (!$owner) {
            $this->markTestSkipped('Needs an owner account in the local database.');
        }
        $this->owner = $owner;
        Storage::fake('public');

        // เครื่องติดตั้งจริงได้สิทธิ์จาก NewPermission() ผ่าน seeder แต่ฐานข้อมูลทดสอบเปล่ามีเฉพาะสิทธิ์การตลาด
        // จึงเพิ่มเฉพาะสิทธิ์ที่คลาสนี้ต้องใช้ (pdf ตรวจสอบสิทธิ์ก่อนส่งเอกสาร)
        $ownerRole = \Spatie\Permission\Models\Role::findByName('owner', 'web');
        foreach (['show invoice-new', 'show receipt'] as $permissionName) {
            $ownerRole->givePermissionTo(
                \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web'])
            );
        }
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $this->owner = User::find($this->owner->id);

        // ย้ายที่เก็บไฟล์ไปโฟลเดอร์ว่าง จึงไม่มี storage/fonts เหมือนเครื่องที่เพิ่งติดตั้ง
        $this->originalStorage = $this->app->storagePath();
        // dompdf จำพาธฟอนต์ไว้ตลอดโปรเซส ทุกเทสต์จึงใช้พาธเดียวกันแต่เริ่มจากโฟลเดอร์ว่าง
        $this->storage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'anupol-pdf-test-' . getmypid();
        File::deleteDirectory($this->storage);
        File::makeDirectory($this->storage);
        $this->app->useStoragePath($this->storage);
        $this->assertDirectoryDoesNotExist(storage_path('fonts'));
    }

    protected function tearDown(): void
    {
        if (isset($this->storage)) {
            $this->app->useStoragePath($this->originalStorage);
            File::deleteDirectory($this->storage);
        }
        parent::tearDown();
    }

    private function assertThaiPdf(string $content): void
    {
        $this->assertStringStartsWith('%PDF', $content);
        $this->assertStringContainsString('THSarabunNew', $content);
        $this->assertStringNotContainsString('AngsanaNew', str_replace([' ', '#20'], '', $content));
        $this->assertDirectoryExists(storage_path('fonts'));
    }

    private function signature(string $path): string
    {
        $image = imagecreatetruecolor(60, 20);
        ob_start();
        imagepng($image);
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return $path;
    }

    private function client(): Client
    {
        $user = User::forceCreate([
            'name' => 'ลูกค้า ทดสอบ', 'type' => 'client', 'parent_id' => $this->owner->id,
            'lang' => 'thai', 'email' => 'client-pdf-' . Str::random(8) . '@example.test', 'password' => 'x',
        ]);

        return Client::create(['user_id' => $user->id, 'parent_id' => $this->owner->id, 'address' => 'ขอนแก่น', 'tax_id' => '0000000000000']);
    }

    private function invoice(Client $client): InvoiceNew
    {
        $invoice = InvoiceNew::forceCreate([
            'invoice_prefix_id' => random_int(900000, 999999), 'ref_no' => '2569/001', 'parent_id' => $this->owner->id,
            'client_id' => $client->user_id, 'customer_name' => 'บริษัท ทดสอบเอกสาร จำกัด', 'invoice_date' => '2026-12-28',
            'status' => 'pending', 'vat_included' => true,
            'sign_invoice_submitter' => $this->signature('upload/invoice/submitter.png'),
        ]);
        $group = InvoiceNewItem::create(['invoice_new_id' => $invoice->id, 'description' => 'ค่าบริการรักษาความปลอดภัย', 'quantity' => 1, 'unit_price' => 0, 'amount' => 0]);
        InvoiceNewItem::create(['invoice_new_id' => $invoice->id, 'parent_id' => $group->id, 'description' => 'พนักงานรักษาความปลอดภัย', 'quantity' => 2, 'unit_price' => 18000, 'amount' => 36000]);

        return $invoice;
    }

    public function test_marketing_report_pdfs(): void
    {
        SecurityEmploymentContract::forceCreate([
            'parent_id' => $this->owner->id, 'contract_no' => 'CT-PDF-' . Str::random(6), 'contract_date' => now()->toDateString(),
            'contractor_company_name' => 'อนุพล', 'contractor_address' => 'ขอนแก่น', 'contractor_rep_name' => 'ผู้แทน',
            'employer_company_name' => 'บริษัท ทดสอบเอกสารชื่อยาวมาก จำกัด', 'employer_address' => 'ขอนแก่น', 'employer_rep_name' => 'ผู้แทน',
            'site_location_detail' => 'ขอนแก่น', 'contract_start_date' => now()->subYear()->toDateString(),
            'contract_end_date' => now()->addDays(30)->toDateString(), 'renewal_period_months' => 12,
            'subtotal_amount' => 36000, 'vat_rate' => 7, 'vat_amount' => 2520, 'total_amount' => 38520, 'status' => 'published',
        ]);

        foreach (['contract-billing', 'expiring-contracts'] as $report) {
            $response = $this->actingAs($this->owner)->get(route("marketing.reports.{$report}.export-pdf"))->assertOk();
            $this->assertThaiPdf($response->getContent());
            $this->assertMatchesRegularExpression('/MediaBox \[0\.000 0\.000 841\.\d+ 595\.\d+\]/', $response->getContent(), 'รายงานต้องเป็นแนวนอน');
        }
    }

    public function test_wage_rate_agreement_pdf(): void
    {
        $agreement = WageRateAgreement::create([
            'parent_id' => $this->owner->id, 'agreement_no' => 'WR-' . Str::random(8), 'client_id' => $this->client()->id,
            'headcount' => 2, 'shift_info' => 'ผลัดละ 12 ชั่วโมง', 'monthly_rate_per_guard' => 18000, 'total_monthly_amount' => 36000,
            'effective_date' => '2027-01-01', 'notes' => 'ที่นี่มีวรรณยุกต์ซ้อนสระ', 'status' => 'draft',
        ]);

        $response = $this->actingAs($this->owner)->get(route('marketing.wage-rates.print', $agreement->id))->assertOk();
        $this->assertThaiPdf($response->getContent());
    }

    public function test_invoice_and_receipt_pdfs_contain_the_document_only(): void
    {
        $client = $this->client();
        $invoice = $this->invoice($client);
        $receipt = Receipt::forceCreate([
            'receipt_prefix_id' => random_int(900000, 999999), 'ref_no' => 'R2569/001', 'parent_id' => $this->owner->id,
            'client_id' => $client->user_id, 'invoice_new_id' => $invoice->id, 'customer_name' => 'บริษัท ทดสอบเอกสาร จำกัด',
            'receipt_date' => '2026-12-28', 'status' => 'pending', 'vat_included' => true,
            'sign_recipient' => $this->signature('upload/receipt/recipient.png'),
        ]);
        ReceiptItem::create(['receipt_id' => $receipt->id, 'invoice_new_id' => $invoice->id, 'description' => 'ค่าบริการ', 'quantity' => 1, 'unit_price' => 36000, 'amount' => 36000]);

        foreach (['invoice-new' => ['invoice', $invoice], 'receipt' => ['receipt', $receipt]] as $module => [$name, $document]) {
            $response = $this->actingAs($this->owner)->get(route("{$module}.pdf", encrypt($document->id)))->assertOk();
            $this->assertThaiPdf($response->getContent());
            // เลขที่มี / ต้องดาวน์โหลดได้
            $this->assertStringContainsString("{$name}-" . str_replace('/', '-', $document->ref_no) . '.pdf', $response->headers->get('content-disposition'));

            $html = view("{$module}.document-pdf", [$name => $document->fresh()])->render();
            $this->assertStringNotContainsString('<script', $html);
            $this->assertStringNotContainsString('fonts.googleapis.com', $html);
            $this->assertStringContainsString($document->ref_no, $html);
            $this->assertSame(1, substr_count($html, 'class="std-sig-img"'));
        }
    }

    /** ข้อความที่ยาวจนตัดบรรทัดเคยดันช่องลายเซ็นไปหน้า 2 */
    public function test_receipt_with_wrapped_text_fits_on_one_page(): void
    {
        $client = $this->client();
        $invoice = $this->invoice($client);
        foreach ([1, 2, 3] as $count) {
            $receipt = Receipt::forceCreate([
                'receipt_prefix_id' => random_int(900000, 999999), 'ref_no' => "R2569/W{$count}", 'parent_id' => $this->owner->id,
                'client_id' => $client->user_id, 'invoice_new_id' => $invoice->id, 'customer_name' => 'บริษัท ทดสอบเอกสาร จำกัด',
                'customer_address' => str_repeat('99/9 หมู่ 15 ถนนตัวอย่าง ', 4),
                'receipt_date' => '2026-12-28', 'status' => 'pending', 'vat_included' => true,
            ]);
            foreach (range(1, $count) as $i) {
                ReceiptItem::create(['receipt_id' => $receipt->id, 'invoice_new_id' => $invoice->id, 'description' => 'ค่าบริการรักษาความปลอดภัยตามสัญญาเลขที่ A.N.P. 2569 / 83328 ไซต์หลัก', 'quantity' => 1, 'unit_price' => 100, 'amount' => 100]);
            }
            $pdf = app(\App\Services\ThaiPdfService::class)->fromView('receipt.document-pdf', ['receipt' => $receipt->fresh()]);
            $pdf->output();
            $this->assertSame(1, $pdf->getDomPDF()->getCanvas()->get_page_count(), "{$count} รายการ");
        }
    }

    public function test_quotation_with_five_items_and_a_note_fits_on_one_page(): void
    {
        $quotation = new \App\Models\Quotation([
            'quotation_prefix_id' => 'TEST', 'quotation_date' => '2026-12-28', 'customer_name' => 'บริษัท ตัวอย่าง จำกัด',
            'office_address' => '99/9 ถนนตัวอย่าง', 'work_location' => '99/9 ถนนตัวอย่าง', 'location_type' => 'head_office',
            'vat_included' => 1, 'notes' => implode("\n", array_fill(0, 5, 'หมายเหตุตัวอย่าง')),
        ]);
        $quotation->setRelation('items', collect(range(1, 5))->map(fn () => new \App\Models\QuotationItem([
            'working_day' => 'จันทร์ - อาทิตย์', 'position' => 'security guard', 'working_hours' => '07.00-19.00 น. และ 19.00-07.00 น.',
            'day_shift_count' => 12, 'night_shift_count' => 12, 'total_count' => 24, 'price_per_person' => 19000, 'price_per_month' => 456000,
        ])));

        $pdf = app(\App\Services\ThaiPdfService::class)->fromView('quotation.document-pdf', ['quotation' => $quotation, 'settings' => settings()]);
        $this->assertThaiPdf($pdf->output());
        $this->assertSame(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    public function test_employee_contract_pdf_is_attached_after_signing(): void
    {
        ContractSetting::where('parent_id', $this->owner->id)->update(['is_default' => false]);
        ContractSetting::create([
            'parent_id' => $this->owner->id, 'name' => 'ทดสอบ', 'is_default' => true, 'contract_clause_2_1' => 'ทำงานวันละ 8 ชั่วโมง',
            'contract' => '<p style="font-family: Sarabun">เงื่อนไขเพิ่มเติม</p>',
        ]);
        $contract = ContractUser::create([
            'contract_number' => 'CU-' . Str::random(8), 'user_id' => $this->client()->user_id, 'title_prefix' => 'นาย',
            'position_type' => 'security_guard', 'unit_name' => 'ขอนแก่น', 'start_date' => '2027-01-01', 'end_date' => '2027-12-31',
            'hourly_rate' => 400, 'parent_id' => $this->owner->id,
            'employer_signature' => $this->signature('upload/contract/employer.png'),
        ]);

        $this->assertTrue(app(ContractUserAutoSignedPdfService::class)->generateAndAttachSignedPdf($contract, $this->owner->id));
        $this->assertThaiPdf(Storage::disk('public')->get($contract->fresh()->signed_attachment));
    }

    public function test_job_description_pdf_is_attached_after_signing(): void
    {
        $job = JobDescription::create([
            'position' => 'พนักงานรักษาความปลอดภัย', 'superior' => 'หัวหน้าชุด', 'responsibilities' => ['ดูแลพื้นที่ที่รับผิดชอบ'],
            'qualifications' => ['อายุ 18 ปีขึ้นไป'], 'essential_abilities' => ['การดับเพลิงขั้นต้น'], 'prepared_by_name' => 'ผู้จัดทำ',
            'parent_id' => $this->owner->id, 'prepared_signature' => $this->signature('upload/jd/prepared.png'),
        ]);

        $this->assertTrue(app(JobDescriptionAutoSignedPdfService::class)->generateAndAttachSignedSnapshot($job, $this->owner->id, $this->owner->id));
        $snapshot = JobDescriptionSignature::where('job_description_id', $job->id)->firstOrFail();
        $this->assertThaiPdf(Storage::disk('public')->get('upload/job-description/' . $snapshot->signed_attachment));
    }

    /** เอกสารใหม่ที่เรียก dompdf ตรงจะได้ภาษาไทยเป็นกล่อง */
    public function test_every_pdf_is_created_through_the_thai_pdf_service(): void
    {
        foreach (File::allFiles(app_path()) as $file) {
            if ($file->getExtension() === 'php') {
                $this->assertStringNotContainsString('DomPDF\\Facade', $file->getContents(), $file->getRelativePathname());
            }
        }
    }
}
