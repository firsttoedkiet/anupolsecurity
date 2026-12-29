<?php

namespace Tests\Feature\Warehouse;

use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * พนักงานทุกคนเบิกของให้ตัวเองบนเว็บได้จนถึงขั้นส่งใบเบิก และไม่เห็นใบของคนอื่น
 */
class SelfServiceRequisitionTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private Warehouse $warehouse;
    private StockItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->user('owner', 0);
        $this->warehouse = Warehouse::forceCreate(['name' => 'Self Service WH', 'code' => uniqid('W'), 'parent_id' => $this->owner->id, 'is_active' => 1]);
        $this->item = StockItem::forceCreate([
            'equipment_code' => uniqid('EQ-'), 'name' => 'Self Service Shirt', 'quantity' => 50, 'unit_price' => 100, 'selling_price' => 150,
            'parent_id' => $this->owner->id, 'warehouse_id' => $this->warehouse->id,
        ]);
    }

    private function user(string $type, ?int $parentId = null, array $permissions = []): User
    {
        $user = User::forceCreate([
            'name' => 'Self ' . $type . ' ' . uniqid(), 'email' => uniqid('self-') . '@example.test', 'password' => '!', 'type' => $type,
            'lang' => 'thai', 'parent_id' => $parentId ?? $this->owner->id, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function form(int $requesterId, array $extra = []): array
    {
        return $extra + [
            'requester_id' => $requesterId, 'purpose' => 'operational', 'warehouse_id' => $this->warehouse->id,
            'requisition_date' => now()->toDateString(), 'items' => [['stock_item_id' => $this->item->id, 'quantity' => 2]],
        ];
    }

    public function staff(): array
    {
        return [
            'รปภ. สิทธิ์ตามจริง' => ['security guard', ['manage stock requisition', 'create stock requisition']],
            'รปภ. ไม่มีบทบาท' => ['security guard', []],
            'สายตรวจ' => ['Patrol', []],
            'พนักงานออฟฟิศ' => ['employee', []],
            'การเงิน' => ['Finance', []],
            'การตลาด' => ['Marketing', []],
            'แม่บ้าน' => ['Maid', []],
            'หัวหน้าชุด' => ['team leader', []],
        ];
    }

    /** @dataProvider staff */
    public function test_staff_request_for_themselves_and_submit(string $type, array $permissions): void
    {
        $user = $this->user($type, null, $permissions);
        $other = $this->user('employee');
        $this->actingAs($user)->get(route('stock-requisition.create'))->assertOk()
            ->assertDontSee($other->name)->assertDontSee('name="is_payroll_deductible"', false);

        // แก้ฟอร์มให้เป็นชื่อคนอื่นหรือไม่หักเงินไม่ได้
        $this->post(route('stock-requisition.store'), $this->form($other->id, ['is_payroll_deductible' => 0, 'billing_type' => 'no_charge']))
            ->assertSessionMissing('error');
        $mine = StockRequisition::where('created_by', $user->id)->sole();
        $this->assertSame($user->id, (int) $mine->requester_id);
        $this->assertSame('chargeable', $mine->billing_type);

        $submit = route('stock-requisition.submit', encrypt($mine->id));
        $this->get(route('stock-requisition.show', encrypt($mine->id)))->assertOk()->assertSee('/submit"', false);
        $this->get(route('stock-requisition.edit', encrypt($mine->id)))->assertOk()->assertDontSee($other->name);
        $this->post($submit)->assertSessionMissing('error');
        $this->assertSame('submitted', $mine->fresh()->status);

        // ส่งแล้วแก้เองไม่ได้
        $this->put(route('stock-requisition.update', encrypt($mine->id)), $this->form($user->id, ['purpose' => 'new_unit']))->assertSessionHas('error');
        $this->assertSame('operational', $mine->fresh()->purpose);
        $this->get(route('stock-requisition.print', encrypt($mine->id)))->assertOk();
    }

    /** @dataProvider staff */
    public function test_staff_do_not_reach_requests_of_others(string $type, array $permissions): void
    {
        $other = $this->user('employee');
        $theirs = StockRequisition::forceCreate([
            'parent_id' => $this->owner->id, 'requisition_no' => uniqid('OTHER-'), 'requester_id' => $other->id, 'requester_name' => $other->name,
            'created_by' => $other->id, 'purpose' => 'operational', 'requisition_date' => now()->toDateString(), 'status' => 'draft',
        ]);
        $this->actingAs($this->user($type, null, $permissions));
        $this->get(route('stock-requisition.index'))->assertOk()->assertDontSee($theirs->requisition_no)->assertSee(route('stock-requisition.create'), false);
        foreach (['show', 'edit', 'print'] as $page) {
            $this->get(route("stock-requisition.$page", encrypt($theirs->id)))->assertRedirect()->assertSessionHas('error');
        }
        $this->post(route('stock-requisition.submit', encrypt($theirs->id)))->assertSessionHas('error');
        $this->assertSame('draft', $theirs->fresh()->status);
    }

    public function test_hr_still_requests_for_others_and_can_now_submit(): void
    {
        $hr = $this->user('HR', null, ['manage stock requisition', 'create stock requisition']);
        $guard = $this->user('security guard');
        $this->actingAs($hr)->post(route('stock-requisition.store'), $this->form($guard->id, ['is_payroll_deductible' => 0]));
        $made = StockRequisition::where('created_by', $hr->id)->sole();
        $this->assertSame($guard->id, (int) $made->requester_id);
        $this->assertSame('no_charge', $made->billing_type);
        $this->post(route('stock-requisition.submit', encrypt($made->id)));
        $this->assertSame('submitted', $made->fresh()->status);
    }

    public function test_client_cannot_request(): void
    {
        $this->actingAs($this->user('client'));
        $this->get(route('stock-requisition.index'))->assertRedirect()->assertSessionHas('error');
        $this->post(route('stock-requisition.store'), $this->form($this->owner->id))->assertSessionHas('error');
        $this->assertSame(0, StockRequisition::where('parent_id', $this->owner->id)->count());
    }

    public function test_menu_shows_the_requisition_link_to_staff_without_any_permission(): void
    {
        $this->actingAs($this->user('employee'))->get(route('stock-requisition.index'))->assertOk()
            ->assertSee('ใบเบิกพัสดุ');
    }
}
