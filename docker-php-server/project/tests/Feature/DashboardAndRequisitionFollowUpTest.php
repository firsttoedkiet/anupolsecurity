<?php

namespace Tests\Feature;

use App\Models\SiteSurveyInfo;
use App\Models\StockCategory;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** จุดที่พบตอนทดสอบทั้งสายงานบน Dev วันที่ 29 ธันวาคม 2026 */
class DashboardAndRequisitionFollowUpTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->person('owner', [], 0);
        $this->owner->forceFill(['parent_id' => $this->owner->id])->save();
    }

    private function person(string $type, array $permissions = [], ?int $parentId = null): User
    {
        $user = User::forceCreate([
            'name' => $type . ' ' . uniqid(), 'email' => uniqid('fu') . '@example.test', 'password' => '!', 'type' => $type,
            'parent_id' => $parentId ?? $this->owner->id, 'lang' => 'thai', 'is_active' => 1, 'email_verified_at' => now(),
        ]);
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function stockItem(string $name, string $warehouseName): StockItem
    {
        $warehouse = Warehouse::firstOrCreate(['parent_id' => $this->owner->id, 'name' => $warehouseName], ['code' => uniqid('W'), 'is_active' => true]);
        $category = StockCategory::firstOrCreate(['parent_id' => $this->owner->id, 'name' => 'อุปกรณ์']);

        return StockItem::create([
            'equipment_code' => uniqid('EQ'), 'name' => $name, 'stock_category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'unit' => 'ชิ้น', 'quantity' => 50, 'purchase_price' => 100, 'selling_price' => 150, 'parent_id' => $this->owner->id,
        ]);
    }

    public function test_warehouse_and_purchasing_each_get_their_own_dashboard(): void
    {
        $both = ['manage stock', 'manage stock requisition', 'manage purchase request', 'manage purchase order'];

        $this->actingAs($this->person('Resource', [...$both, 'disburse stock requisition']))->get(route('dashboard'))
            ->assertOk()->assertSee('สรุปงานคลังและเบิกจ่ายอุปกรณ์');
        $this->actingAs($this->person('Purchasing', $both))->get(route('dashboard'))
            ->assertOk()->assertSee('สรุปงานจัดซื้อ — ใบขอซื้อ/ใบสั่งซื้อ')->assertSee('ใบขอซื้อแบบร่าง');
    }

    public function test_resubmitting_from_the_app_does_not_repeat_the_equipment_note(): void
    {
        $patrol = $this->person('Patrol', ['manage patrol site survey']);
        $radio = $this->stockItem('วิทยุสื่อสาร', 'คลัง ก');
        $survey = SiteSurveyInfo::create([
            'parent_id' => $this->owner->id, 'survey_no' => uniqid('SV'), 'establishment_name' => 'โรงงาน', 'location' => 'ขอนแก่น',
            'status' => 'in_progress', 'patrol_user_id' => $patrol->id, 'patrol_accepted_at' => now(),
        ]);
        Sanctum::actingAs($patrol);
        $submit = function (int $quantity, ?string $note) use ($survey, $radio) {
            $this->postJson("/api/patrol-surveys/{$survey->id}/submit", [
                'guard_headcount' => 4, 'shift_info' => 'กลางวัน 2 นาย', 'equipment_notes' => $note,
                'equipment_items' => [['stock_item_id' => $radio->id, 'quantity' => $quantity, 'unit' => 'เครื่อง']],
            ])->assertOk();

            return $survey->fresh()->equipment_notes;
        };

        $first = $submit(4, 'ไฟฉายสำรอง');
        $this->assertSame('วิทยุสื่อสาร 4 เครื่อง, ไฟฉายสำรอง', $first);

        // แอปส่งข้อความเดิมกลับมา ทั้งตอนจำนวนเท่าเดิมและตอนแก้จำนวน
        $survey->fresh()->update(['status' => 'in_progress']);
        $this->assertSame($first, $submit(4, $first));
        $survey->fresh()->update(['status' => 'in_progress']);
        $this->assertSame('วิทยุสื่อสาร 6 เครื่อง, ไฟฉายสำรอง', $submit(6, $first));
    }

    public function test_requisition_with_items_from_two_warehouses_can_be_edited(): void
    {
        $here = $this->stockItem('กรอบบัตร', 'คลัง ก');
        $there = $this->stockItem('กระดาษ A4', 'คลัง ข');
        $foreign = $this->stockItem('ปากกา', 'คลัง ข');
        $user = $this->person('Resource', ['manage stock', 'manage stock requisition', 'edit stock requisition', 'show stock requisition']);
        $requisition = StockRequisition::forceCreate([
            'parent_id' => $this->owner->id, 'requisition_no' => uniqid('REQ'), 'requester_id' => $user->id, 'requester_name' => 'OP',
            'purpose' => 'new_unit', 'warehouse_id' => $here->warehouse_id, 'requisition_date' => now()->toDateString(), 'status' => 'submitted',
        ]);
        foreach ([$here, $there] as $item) {
            StockRequisitionItem::create(['stock_requisition_id' => $requisition->id, 'stock_item_id' => $item->id, 'quantity' => 20, 'unit' => 'ชิ้น']);
        }
        $save = fn (int $warehouseId, array $ids) => $this->actingAs($user)->put(route('stock-requisition.update', encrypt($requisition->id)), [
            'requester_id' => $user->id, 'purpose' => 'new_unit', 'warehouse_id' => $warehouseId, 'requisition_date' => now()->toDateString(),
            'items' => array_map(fn ($id) => ['stock_item_id' => $id, 'quantity' => 10, 'unit' => 'ชิ้น'], $ids),
        ]);

        $this->actingAs($user)->get(route('stock-requisition.edit', encrypt($requisition->id)))->assertOk()
            ->assertSee('data-saved="1" selected', false);
        $save($here->warehouse_id, [$here->id, $there->id])->assertSessionMissing('error');
        $this->assertSame([10, 10], $requisition->items()->pluck('quantity')->map(fn ($q) => (int) $q)->all());

        // ของใหม่ต้องอยู่ในคลังที่เลือก และเมื่อเปลี่ยนคลังรายการเดิมก็ต้องตรงคลังใหม่
        $save($here->warehouse_id, [$here->id, $foreign->id])->assertSessionHas('error');
        $save($there->warehouse_id, [$here->id])->assertSessionHas('error');
    }
}
