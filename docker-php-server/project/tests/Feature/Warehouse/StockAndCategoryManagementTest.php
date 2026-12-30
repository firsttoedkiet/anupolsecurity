<?php

namespace Tests\Feature\Warehouse;

use App\Models\StockCategory;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\WarehousePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Feedback #1: เพิ่มสินค้าและหมวดหมู่ได้เฉพาะผู้มีสิทธิ์ ไม่ซ้ำ และยอดตั้งต้นมีประวัติรับเข้า
 */
class StockAndCategoryManagementTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private Warehouse $warehouse;
    private StockCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->user('owner', ['manage stock', 'create stock', 'edit stock', 'view stock cost price', 'manage stock category', 'create stock category', 'edit stock category'], 0);
        $this->warehouse = Warehouse::create(['name' => 'คลัง', 'code' => uniqid('W'), 'type' => 'center', 'stock_condition' => 'new', 'is_active' => true, 'parent_id' => $this->owner->id]);
        $this->category = StockCategory::create(['name' => uniqid('หมวด'), 'show_size' => true, 'parent_id' => $this->owner->id]);
        $this->actingAs($this->owner);
    }

    private function user(string $type, array $permissions, int $parentId): User
    {
        $user = User::forceCreate([
            'name' => $type, 'email' => uniqid('st-') . '@example.test', 'password' => '!', 'type' => $type,
            'lang' => 'thai', 'parent_id' => $parentId, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
        foreach ($permissions as $name) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function itemData(array $override = []): array
    {
        return $override + ['name' => 'เสื้อ', 'category_id' => $this->category->id, 'type' => 'reusable', 'size' => 'M', 'warehouse_id' => $this->warehouse->id, 'unit_price' => 100, 'quantity' => 10];
    }

    private function items()
    {
        return StockItem::where('parent_id', $this->owner->id);
    }

    public function test_category_names_are_unique_within_the_company(): void
    {
        $store = fn (string $name) => $this->post(route('stock-category.store'), ['name' => $name]);
        $store('รองเท้า Boot')->assertSessionHas('success');
        $store(' รองเท้า BOOT ')->assertSessionHas('error', 'ชื่อหมวดหมู่นี้มีอยู่แล้ว');
        // วรรณยุกต์ต่างกันคือคนละชื่อ
        $store('เสือ')->assertSessionHas('success');
        $store('เสื้อ')->assertSessionHas('success');

        StockCategory::create(['name' => $system = uniqid('กลาง'), 'parent_id' => 0]);
        $store($system)->assertSessionHas('error');
        StockCategory::create(['name' => $other = uniqid('อื่น'), 'parent_id' => $this->owner->id + 999999]);
        $store($other)->assertSessionHas('success');

        $this->put(route('stock-category.update', encrypt($this->category->id)), ['name' => 'รองเท้า boot'])->assertSessionHas('error');
        // ชื่อที่ซ้ำอยู่ก่อนแล้วยังแก้ช่องอื่นได้
        $twin = StockCategory::create(['name' => $this->category->name, 'parent_id' => $this->owner->id]);
        $this->put(route('stock-category.update', encrypt($twin->id)), ['name' => $twin->name, 'description' => 'แก้'])->assertSessionHas('success');
    }

    public function test_quick_category_returns_the_new_category(): void
    {
        app(WarehousePermissionSeeder::class)->run();
        $head = $this->user('Warehouse Head', [], $this->owner->id);
        $head->assignRole(Role::findByName('Warehouse Head', 'web'));

        $this->actingAs($head)->postJson(route('stock-category.quick-store'), ['name' => $name = uniqid('ใหม่'), 'show_size' => 1])
            ->assertOk()->assertJsonPath('category.name', $name)->assertJsonPath('category.show_size', true);
        $this->postJson(route('stock-category.quick-store'), ['name' => $name])->assertStatus(422)->assertJsonPath('message', 'ชื่อหมวดหมู่นี้มีอยู่แล้ว');
        $this->postJson(route('stock-category.quick-store'), [])->assertStatus(422);
        $this->assertSame($this->owner->id, (int) StockCategory::where('name', $name)->sole()->parent_id);
    }

    public function test_opening_balance_is_recorded_as_a_receipt(): void
    {
        $this->post(route('stock.store'), $this->itemData())->assertSessionHas('success');
        $item = $this->items()->sole();
        $movement = StockMovement::where('stock_item_id', $item->id)->sole();
        $this->assertSame([10, 'receive', 10, 'INIT-' . $item->equipment_code], [(int) $item->quantity, $movement->type, $movement->quantity, $movement->reference]);

        $this->post(route('stock.store'), $this->itemData(['size' => 'L', 'quantity' => 0]))->assertSessionHas('success');
        $this->assertSame(1, StockMovement::where('parent_id', $this->owner->id)->count());
    }

    public function test_same_item_cannot_be_added_twice(): void
    {
        $this->post(route('stock.store'), $this->itemData())->assertSessionHas('success');
        $first = $this->items()->sole();
        $response = $this->post(route('stock.store'), $this->itemData(['name' => ' เสื้อ ', 'size' => 'm']));
        $this->assertStringContainsString($first->equipment_code, (string) $response->getSession()->get('error'));
        $this->postJson(route('stock.quick-store'), $this->itemData())->assertStatus(422);
        $this->assertSame(1, $this->items()->count());

        $this->post(route('stock.store'), $this->itemData(['size' => 'L', 'quantity' => 0]))->assertSessionHas('success');
        $second = $this->items()->where('size', 'L')->sole();
        $this->put(route('stock.update', encrypt($second->id)), $this->itemData())->assertSessionHas('error');
        $this->put(route('stock.update', encrypt($second->id)), $this->itemData(['size' => 'L', 'brand_model' => 'X']))->assertSessionHas('success');
        $this->assertSame(['L', 'X'], [$second->fresh()->size, $second->fresh()->brand_model]);
    }

    public function test_code_of_a_cancelled_item_is_not_reused(): void
    {
        $this->post(route('stock.store'), $this->itemData(['quantity' => 0]))->assertSessionHas('success');
        $old = $this->items()->sole();
        $old->void('ทดสอบ', $this->owner->id);
        $this->post(route('stock.store'), $this->itemData(['quantity' => 0]))->assertSessionHas('success');
        $this->assertNotSame($old->equipment_code, $this->items()->sole()->equipment_code);
    }

    public function test_only_authorised_users_can_add_items_and_categories(): void
    {
        $this->actingAs($this->user('Operations', ['create purchase request', 'manage stock'], $this->owner->id));
        $this->postJson(route('stock.quick-store'), $this->itemData())->assertForbidden();
        $this->postJson(route('stock-category.quick-store'), ['name' => 'x'])->assertForbidden();
        $this->post(route('stock.store'), $this->itemData())->assertSessionHas('error');
        $this->post(route('stock-category.store'), ['name' => 'x'])->assertSessionHas('error');
        $this->assertSame(0, $this->items()->count());
    }

    public function test_other_companies_warehouse_and_category_are_rejected(): void
    {
        $foreign = StockCategory::create(['name' => 'อื่น', 'parent_id' => $this->owner->id + 999999]);
        $this->post(route('stock.store'), $this->itemData(['category_id' => $foreign->id]))->assertSessionHas('error');
        $this->warehouse->update(['parent_id' => $this->owner->id + 999999]);
        $this->post(route('stock.store'), $this->itemData())->assertSessionHas('error');
        $this->assertSame(0, $this->items()->count());
    }

    public function test_stock_page_filters_by_text_and_category(): void
    {
        $this->post(route('stock.store'), $this->itemData(['name' => 'กระบองยาว', 'brand_model' => 'Alpha100%']));
        $other = StockCategory::create(['name' => 'อีกหมวด', 'parent_id' => $this->owner->id]);
        $this->post(route('stock.store'), $this->itemData(['name' => 'ไฟฉาย', 'category_id' => $other->id]));

        $this->get(route('stock.index', ['search' => 'กระบอง']))->assertOk()->assertSee('กระบองยาว')->assertDontSee('ไฟฉาย')->assertSee(route('stock-category.index'));
        $this->get(route('stock.index', ['search' => '0%']))->assertSee('กระบองยาว')->assertDontSee('ไฟฉาย');
        $this->get(route('stock.index', ['category_id' => $other->id]))->assertSee('ไฟฉาย')->assertDontSee('กระบองยาว');
        $this->get(route('stock.create'))->assertOk()->assertSee('js-quick-category');
        $this->get(route('stock.edit', encrypt($this->items()->first()->id)))->assertOk()->assertSee('js-quick-category');
    }
}
