<?php

namespace Tests\Feature;

use App\Models\InvoiceNew;
use App\Models\StockRequisition;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * ลิงก์รายการล่าสุดในหน้าแรกต้องเปิดเอกสารได้จริง หน้าปลายทางถอดรหัส id จึงส่ง id ดิบไม่ได้
 */
class DashboardListLinkTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->user('owner', 0);
    }

    private function user(string $type, int $parentId, array $permissions = []): User
    {
        $user = User::forceCreate([
            'name' => 'Dash ' . $type, 'email' => uniqid('dash-') . '@example.test', 'password' => '!',
            'type' => $type, 'lang' => 'thai', 'parent_id' => $parentId, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function assertDashboardLinkOpens(User $user, string $path, string $expected): void
    {
        $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertSame(1, preg_match('#href="([^"]*/' . $path . '/(?!create|batch-create|new-site-check)[^"/]+)"#', $html, $match), 'ไม่พบลิงก์รายการในหน้าแรก');
        $this->get(html_entity_decode($match[1]))->assertOk()->assertSee($expected);
    }

    public function test_finance_opens_an_invoice_from_the_dashboard(): void
    {
        InvoiceNew::forceCreate([
            'parent_id' => $this->owner->id, 'invoice_prefix_id' => 1, 'customer_name' => 'Dashboard Invoice Co.',
            'invoice_date' => now()->toDateString(), 'status' => InvoiceNew::STATUS_PENDING,
        ]);
        $finance = $this->user('Finance', $this->owner->id, ['manage invoice-new', 'show invoice-new']);

        $this->assertDashboardLinkOpens($finance, 'invoice-new', 'Dashboard Invoice Co.');
    }

    public function test_warehouse_opens_a_requisition_from_the_dashboard(): void
    {
        $number = 'REQ-DASH-' . uniqid();
        $warehouse = $this->user('warehouse', $this->owner->id, ['manage stock requisition', 'show stock requisition']);
        StockRequisition::forceCreate([
            'parent_id' => $this->owner->id, 'requisition_no' => $number, 'requester_id' => $warehouse->id,
            'requester_name' => 'Dash', 'purpose' => 'operational', 'requisition_date' => now()->toDateString(), 'status' => 'submitted',
        ]);

        $this->assertDashboardLinkOpens($warehouse, 'stock-requisition', $number);
    }
}
