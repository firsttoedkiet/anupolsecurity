<?php

namespace Tests\Feature;

use App\Models\GeneralSetting;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\User;
use App\Support\PaymentMethodCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** TOR SYS-17: "วิธีชำระเงิน" เป็นรายการกลางที่แก้จากหน้าจอได้ ฟอร์มใบชำระหนี้ใช้ค่าใหม่ทันที */
class PaymentMethodCatalogTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = \Spatie\Permission\Models\Role::findByName('owner', 'web');
        foreach (['manage general settings page', 'invoice payment'] as $permissionName) {
            $ownerRole->givePermissionTo(
                \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web'])
            );
        }
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->owner = User::find(1);

        $this->invoice = Invoice::forceCreate([
            'invoice_prefix_id' => 9100, 'client_id' => $this->owner->id,
            'invoice_date' => '2026-12-01', 'due_date' => '2026-12-31', 'parent_id' => $this->owner->id,
        ]);
        InvoiceItem::forceCreate([
            'invoice_id' => $this->invoice->id, 'site_id' => 0, 'description' => 'ค่ารักษาความปลอดภัย', 'amount' => 900,
        ]);
    }

    private function saveRows(array $rows): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), ['payment_methods_rows' => $rows])
            ->assertRedirect();
    }

    private function pay(string $method): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->owner)->post(route('invoice.payment.store', $this->invoice->id), [
            'payment_date' => '2026-12-20',
            'amount' => '5',
            'payment_type' => $method,
        ]);
    }

    public function test_defaults_apply_when_nothing_saved(): void
    {
        GeneralSetting::query()->where('parent_id', $this->owner->id)->update(['payment_methods' => null]);

        $options = PaymentMethodCatalog::options((int) $this->owner->id);
        $this->assertSame(['bank', 'cash', 'upi', 'cheque'], array_keys($options));
        $this->assertSame('เงินสด', $options['cash']);
    }

    public function test_admin_rows_drive_the_payment_form_options(): void
    {
        $this->saveRows([
            ['value' => 'promptpay', 'label' => 'พร้อมเพย์'],
            ['value' => 'BAD VALUE!', 'label' => 'ต้องถูกข้าม'],
        ]);

        $options = PaymentMethodCatalog::options((int) $this->owner->id);
        $this->assertSame(['promptpay' => 'พร้อมเพย์'], $options);
    }

    public function test_payment_form_accepts_catalog_value_and_gateway_values(): void
    {
        $this->saveRows([['value' => 'promptpay', 'label' => 'พร้อมเพย์']]);

        $this->pay('promptpay')->assertRedirect();
        $this->pay('Stripe')->assertRedirect();

        $count = InvoicePayment::query()->where('invoice_id', $this->invoice->id)->count();
        $this->assertSame(2, $count);
    }

    public function test_payment_outside_the_list_is_rejected(): void
    {
        $this->saveRows([['value' => 'promptpay', 'label' => 'พร้อมเพย์']]);

        $this->pay('bitcoin')->assertSessionHas('error');
        $this->assertDatabaseMissing('invoice_payments', ['invoice_id' => $this->invoice->id, 'payment_type' => 'bitcoin']);
    }

    public function test_saved_payment_keeps_displaying_after_its_option_is_removed(): void
    {
        $this->pay('cash');
        $payment = InvoicePayment::query()->where('invoice_id', $this->invoice->id)->latest('id')->firstOrFail();

        // ผู้ดูแลล้างรายการเดิมแล้วตั้งใหม่ทั้งหมด — ของเก่าต้องยังแสดงได้
        $this->saveRows([['value' => 'transfer', 'label' => 'โอนธนาคาร']]);

        $this->assertSame('cash', $payment->payment_type);
        $this->assertSame('cash', PaymentMethodCatalog::displayLabel('cash', (int) $this->owner->id));
        $this->assertSame('โอนผ่านบัญชี (ออนไลน์)', PaymentMethodCatalog::displayLabel('Bank Transfer', (int) $this->owner->id));
    }

    public function test_clearing_all_rows_restores_defaults(): void
    {
        $this->saveRows([['value' => 'promptpay', 'label' => 'พร้อมเพย์']]);
        $this->saveRows([]);

        $stored = GeneralSetting::query()->where('parent_id', $this->owner->id)->value('payment_methods');
        $this->assertNull($stored);
        $this->assertArrayHasKey('bank', PaymentMethodCatalog::options((int) $this->owner->id));
    }

    public function test_json_column_cannot_be_set_directly_from_the_form(): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), ['payment_methods' => '[{"value":"hacked","label":"แฮ็ก"}]'])
            ->assertRedirect();

        $stored = GeneralSetting::query()->where('parent_id', $this->owner->id)->value('payment_methods');
        $this->assertNotSame('[{"value":"hacked","label":"แฮ็ก"}]', $stored);
    }
}
