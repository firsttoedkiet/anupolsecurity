<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceNew;
use App\Models\Quotation;
use App\Models\User;
use App\Services\ReceiptService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** แบบฟอร์มเอกสารต้องรับเฉพาะรายการของบริษัทตัวเอง — อ้างถึงข้ามบริษัทต้องไม่บันทึก */
class FormReferenceValidationTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private User $ownClientUser;
    private Client $ownClient;
    private ClientLocation $ownSite;
    private int $foreignParent;
    private User $foreignClientUser;
    private Client $foreignClient;
    private ClientLocation $foreignSite;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = \Spatie\Permission\Models\Role::findByName('owner', 'web');
        foreach ([
            'create invoice', 'show invoice', 'edit invoice', 'delete invoice',
            'create quotation', 'edit quotation',
        ] as $permissionName) {
            $ownerRole->givePermissionTo(
                \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web'])
            );
        }
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->owner = User::find(1);

        $this->foreignParent = $this->owner->id + 88001;

        $this->ownClientUser = User::forceCreate([
            'name' => 'ลูกค้าของเรา', 'email' => 'own-client-' . uniqid() . '@example.com',
            'password' => bcrypt('secret'), 'type' => 'client', 'parent_id' => $this->owner->id,
        ]);
        $this->ownClient = Client::forceCreate([
            'user_id' => $this->ownClientUser->id, 'parent_id' => $this->owner->id, 'address' => 'กรุงเทพฯ',
        ]);
        $this->ownSite = ClientLocation::forceCreate([
            'client_id' => $this->ownClient->id, 'parent_id' => $this->owner->id, 'site_name' => 'ไซต์ของเรา',
        ]);

        $this->foreignClientUser = User::forceCreate([
            'name' => 'ลูกค้าบริษัทอื่น', 'email' => 'foreign-client-' . uniqid() . '@example.com',
            'password' => bcrypt('secret'), 'type' => 'client', 'parent_id' => $this->foreignParent,
        ]);
        $this->foreignClient = Client::forceCreate([
            'user_id' => $this->foreignClientUser->id, 'parent_id' => $this->foreignParent, 'address' => 'เชียงใหม่',
        ]);
        $this->foreignSite = ClientLocation::forceCreate([
            'client_id' => $this->foreignClient->id, 'parent_id' => $this->foreignParent, 'site_name' => 'ไซต์ของบริษัทอื่น',
        ]);
    }

    /** ฟอร์มใบแจ้งหนี้ต้องไม่รับลูกค้าของบริษัทอื่น และไม่บันทึกอะไรเลย */
    public function test_invoice_store_rejects_client_of_another_company(): void
    {
        $before = Invoice::query()->count();

        $response = $this->actingAs($this->owner)->post(route('invoice.store'), [
            'client' => $this->foreignClientUser->id,
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'location' => [$this->ownSite->id],
            'amount' => [1000],
        ]);

        $error = (string) $response->getSession()->get('error');
        $this->assertStringContainsString('ไม่พบลูกค้ารายนี้ในรายชื่อของบริษัท', $error);
        $this->assertSame($before, Invoice::query()->count());
    }

    /** ไซต์ที่เลือกต้องเป็นของลูกค้าที่ระบุ ไม่ใช่ id สุ่มจากที่อื่น */
    public function test_invoice_store_rejects_site_not_owned_by_the_client(): void
    {
        $before = Invoice::query()->count();

        $response = $this->actingAs($this->owner)->post(route('invoice.store'), [
            'client' => $this->ownClientUser->id,
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'location' => [$this->foreignSite->id],
            'amount' => [1000],
        ]);

        $error = (string) $response->getSession()->get('error');
        $this->assertStringContainsString('ไซต์ที่เลือกไม่มีในรายชื่อไซต์ของลูกค้า', $error);
        $this->assertSame($before, Invoice::query()->count());
    }

    /** ของตัวเองต้องบันทึกได้ตามเดิม */
    public function test_invoice_store_accepts_own_client_and_site(): void
    {
        $this->actingAs($this->owner)->post(route('invoice.store'), [
            'client' => $this->ownClientUser->id,
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'location' => [$this->ownSite->id],
            'amount' => [1000],
        ])->assertRedirect(route('invoice.index'));

        $invoice = Invoice::query()
            ->where('parent_id', $this->owner->id)
            ->where('client_id', $this->ownClientUser->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame($this->ownSite->id, (int) $invoice->InvoiceItems()->first()->site_id);
    }

    /** เปิด/แก้/ลบ ใบแจ้งหนี้ของบริษัทอื่นด้วย id ที่รู้มา — ไม่สำเร็จและข้อมูลเดิมอยู่ครบ */
    public function test_foreign_invoice_cannot_be_opened_edited_or_deleted(): void
    {
        $foreignInvoice = Invoice::forceCreate([
            'invoice_prefix_id' => 9000, 'client_id' => $this->foreignClientUser->id,
            'invoice_date' => '2026-12-01', 'due_date' => '2026-12-31', 'parent_id' => $this->foreignParent,
        ]);
        InvoiceItem::forceCreate([
            'invoice_id' => $foreignInvoice->id, 'site_id' => $this->foreignSite->id,
            'description' => 'งานรักษาความปลอดภัย', 'amount' => 5000,
        ]);

        $this->actingAs($this->owner)->get(route('invoice.show', encrypt($foreignInvoice->id)))
            ->assertRedirect(route('invoice.index'));
        $this->assertStringContainsString(__('Invoice not found.'), (string) session('error'));

        $this->actingAs($this->owner)->get(route('invoice.edit', encrypt($foreignInvoice->id)))
            ->assertRedirect(route('invoice.index'));

        $this->actingAs($this->owner)->put(route('invoice.update', encrypt($foreignInvoice->id)), [
            'client' => $this->ownClientUser->id,
            'invoice_date' => '2026-12-02',
            'due_date' => '2026-12-30',
            'location' => [$this->ownSite->id],
            'amount' => [1],
        ])->assertRedirect(route('invoice.index'));

        $this->actingAs($this->owner)->delete(route('invoice.destroy', encrypt($foreignInvoice->id)))
            ->assertRedirect();

        $this->assertDatabaseHas('invoices', ['id' => $foreignInvoice->id, 'client_id' => $this->foreignClientUser->id]);
        $this->assertDatabaseHas('invoice_items', ['id' => $foreignInvoice->InvoiceItems()->first()->id]);
    }

    /** ใบเสร็จรับเงิน: id ลูกค้า/ใบแจ้งหนี้ข้ามบริษัทต้องถูกปฏิเสธตั้งแต่ขั้นตรวจข้อมูล */
    public function test_receipt_service_rejects_foreign_references(): void
    {
        $foreignInvoiceNew = InvoiceNew::forceCreate([
            'invoice_prefix_id' => 9002, 'parent_id' => $this->foreignParent,
            'customer_name' => 'ลูกค้าบริษัทอื่น', 'status' => InvoiceNew::STATUS_PENDING,
        ]);

        $data = [
            'receipt_date' => '2026-12-05',
            'client_id' => $this->foreignClientUser->id,
            'invoice_new_id' => $foreignInvoiceNew->id,
            'groups' => [[
                'description' => 'ค่ารักษาความปลอดภัย',
                'invoice_new_id' => $foreignInvoiceNew->id,
                'children' => [['description' => 'เวรดึก', 'quantity' => 1, 'unit_price' => 500]],
            ]],
        ];

        try {
            app(ReceiptService::class)->validateStore($data, (int) $this->owner->id);
            $this->fail('ควรมีข้อผิดพลาดการตรวจข้อมูล');
        } catch (ValidationException $e) {
            $keys = array_keys($e->errors());
            $this->assertContains('client_id', $keys);
            $this->assertContains('invoice_new_id', $keys);
            $this->assertContains('groups.0.invoice_new_id', $keys);
        }
    }

    /** อ้างถึงของลูกค้าตัวเองยังผ่านตามปกติ */
    public function test_receipt_service_accepts_own_references(): void
    {
        $ownInvoiceNew = InvoiceNew::forceCreate([
            'invoice_prefix_id' => 9001, 'parent_id' => $this->owner->id,
            'customer_name' => 'ลูกค้าของเรา', 'status' => InvoiceNew::STATUS_PENDING,
        ]);

        app(ReceiptService::class)->validateStore([
            'receipt_date' => '2026-12-05',
            'client_id' => $this->ownClientUser->id,
            'invoice_new_id' => $ownInvoiceNew->id,
            'groups' => [[
                'description' => 'ค่ารักษาความปลอดภัย',
                'invoice_new_id' => $ownInvoiceNew->id,
                'children' => [['description' => 'เวรเช้า', 'quantity' => 1, 'unit_price' => 500]],
            ]],
        ], (int) $this->owner->id);

        $this->assertTrue(true);
    }

    /** ใบเสนอราคาไม่ผูกกับลูกค้าของบริษัทอื่น — เก็บเป็น 0 (ไม่อ้างถึง) แทน */
    public function test_quotation_store_does_not_link_foreign_client(): void
    {
        $this->actingAs($this->owner)->post(route('quotation.store'), [
            'quotation_date' => '2026-12-01',
            'customer_name' => 'บริษัทเป้าหมาย',
            'client_id' => $this->foreignClientUser->id,
        ])->assertRedirect();

        $quotation = Quotation::query()->where('parent_id', $this->owner->id)
            ->where('customer_name', 'บริษัทเป้าหมาย')->latest('id')->firstOrFail();
        $this->assertSame(0, (int) $quotation->client_id);
    }
}
