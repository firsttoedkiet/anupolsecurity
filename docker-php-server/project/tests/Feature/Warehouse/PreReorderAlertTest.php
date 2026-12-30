<?php

namespace Tests\Feature\Warehouse;

use App\Models\GeneralSetting;
use App\Models\PurchaseRequest;
use App\Models\StockCategory;
use App\Models\StockItem;
use App\Models\StockLowAlert;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Warehouse;
use App\Services\StockMovementService;
use App\Services\Warehouse\WarehouseDashboardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Feedback #2: เตือนก่อนถึงจุดสั่งซื้อ เตือนครั้งเดียวต่อระดับ และรวมเปิดใบขอซื้อใบเดียวได้
 */
class PreReorderAlertTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private Warehouse $warehouse;
    private StockMovementService $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::forceCreate([
            'name' => 'Owner', 'email' => uniqid('pr-') . '@example.test', 'password' => '!', 'type' => 'owner',
            'lang' => 'thai', 'parent_id' => 0, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
        foreach (['manage stock', 'create stock', 'edit stock', 'create purchase request', 'manage general settings'] as $name) {
            $this->owner->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }
        $this->warehouse = Warehouse::create(['name' => 'คลังกลาง', 'code' => uniqid('W'), 'type' => 'center', 'stock_condition' => 'new', 'is_active' => true, 'parent_id' => $this->owner->id]);
        $this->stock = app(StockMovementService::class);
        $this->actingAs($this->owner);
    }

    private function item(int $quantity, int $min = 5, int $pre = 10, string $condition = 'new'): StockItem
    {
        return StockItem::create([
            'equipment_code' => uniqid('EQ-'), 'name' => uniqid('เสื้อ'), 'type' => 'reusable', 'quantity' => $quantity, 'min_stock' => $min,
            'pre_reorder_qty' => $pre, 'item_condition' => $condition, 'warehouse_id' => $this->warehouse->id, 'parent_id' => $this->owner->id,
        ]);
    }

    private function bells(): int
    {
        return UserNotification::where('user_id', $this->owner->id)->count();
    }

    private function alert(StockItem $item): ?StockLowAlert
    {
        return StockLowAlert::where('stock_item_id', $item->id)->latest('id')->first();
    }

    public function test_each_level_rings_once_and_restock_closes_the_alert(): void
    {
        $item = $this->item(12);
        // [จ่ายออก, ระดับ, จำนวนกระดิ่งสะสม]
        foreach ([[1, null, 0], [1, 'pre_reorder', 1], [1, 'pre_reorder', 1], [4, 'low_stock', 2], [5, 'out_of_stock', 3]] as [$out, $level, $bells]) {
            $this->stock->issue($item->id, $out, null, $this->owner->id);
            $alert = $this->alert($item);
            $this->assertSame([$level, $bells], [$alert?->alert_level, $this->bells()]);
            $this->assertSame($alert ? (int) $item->fresh()->quantity : null, $alert?->current_qty);
        }
        $this->assertSame(1, StockLowAlert::where('stock_item_id', $item->id)->count());

        $this->stock->receive($item->id, 3, null, $this->owner->id);
        $this->assertSame(['open', 'low_stock'], [$this->alert($item)->status, $this->alert($item)->alert_level]);
        $this->stock->receive($item->id, 12, null, $this->owner->id);
        $this->assertSame(['restocked', 3], [$this->alert($item)->status, $this->bells()]);
    }

    public function test_receiving_goods_never_opens_an_alert(): void
    {
        $item = $this->item(0);
        $this->stock->receive($item->id, 8, null, $this->owner->id);
        $this->assertNull($this->alert($item));
        $this->assertSame(0, $this->bells());
    }

    public function test_company_multiplier_is_off_by_default_and_applies_to_items_without_their_own_point(): void
    {
        $item = $this->item(10, 5, 0);
        $this->assertSame(0, $item->effectivePreReorderQty());

        $save = fn ($value) => $this->post(route('setting.warehouse'), ['warehouse_pre_reorder_multiplier' => $value]);
        $save('9')->assertSessionHas('error');
        $save('2')->assertSessionHas('success');
        $this->assertSame([10, 7, 0], [$item->effectivePreReorderQty(), $this->item(1, 5, 7)->effectivePreReorderQty(), $this->item(1, 0, 0)->effectivePreReorderQty()]);
        app(WarehouseDashboardService::class)->scanLowStockItems($this->owner->id);
        $this->assertSame(['pre_reorder', 10], [$this->alert($item)->alert_level, $this->alert($item)->pre_reorder_qty]);

        $save('')->assertSessionHas('success');
        $this->assertNull(GeneralSetting::where('parent_id', $this->owner->id)->value('warehouse_pre_reorder_multiplier'));
    }

    public function test_scan_finds_all_levels_and_rings_once_for_the_whole_list(): void
    {
        $out = $this->item(0, 0, 0);
        $low = $this->item(5);
        $pre = $this->item(9);
        $fine = $this->item(11);
        $service = app(WarehouseDashboardService::class);

        $result = $service->scanLowStockItems($this->owner->id);
        $this->assertSame([3, 3, 1], [$result['checked'], $result['created'], $this->bells()]);
        $this->assertSame(['out_of_stock', 'low_stock', 'pre_reorder', null], array_map(fn ($i) => $this->alert($i)?->alert_level, [$out, $low, $pre, $fine]));
        $this->assertSame('critical', UserNotification::where('user_id', $this->owner->id)->sole()->severity);
        $this->assertSame([0, 1], [$service->scanLowStockItems($this->owner->id)['created'], $this->bells()]);

        $data = $service->getDashboardData($this->owner, $this->owner->id);
        $this->assertSame(['out_of_stock', 'low_stock', 'pre_reorder'], $data['low_stock_alerts']->pluck('alert_level')->all());
        $this->assertSame([1, 1, 1], [$data['kpis']['out_of_stock_count'], $data['kpis']['low_stock_count'], $data['kpis']['pre_reorder_count']]);
        $this->get(route('warehouse.dashboard'))->assertOk()->assertSee('id="low-stock-alerts"', false)->assertSee('ใกล้ถึงจุดสั่งซื้อ');
    }

    public function test_reviewed_item_without_a_reorder_point_is_not_raised_again_by_the_daily_scan(): void
    {
        $service = app(WarehouseDashboardService::class);
        $unused = $this->item(0, 0, 0);
        $needed = $this->item(3);
        $service->scanLowStockItems($this->owner->id);
        foreach ([$unused, $needed] as $item) {
            $service->markAlertReviewed($this->alert($item), 'ยังไม่สั่ง', $this->owner->id);
        }
        $service->scanLowStockItems($this->owner->id);
        // สินค้าที่ตั้งจุดสั่งซื้อไว้ยังเตือนรอบถัดไปเหมือนเดิม
        $this->assertSame(['reviewed_no_order', 'open'], [$this->alert($unused)->status, $this->alert($needed)->status]);
    }

    public function test_several_levels_go_into_one_purchase_request(): void
    {
        $low = $this->item(5);
        $pre = $this->item(9);
        $service = app(WarehouseDashboardService::class);
        $service->scanLowStockItems($this->owner->id);
        $alerts = [$this->alert($low), $this->alert($pre)];
        $this->assertSame([5, 1], array_map(fn ($a) => $a->suggestedOrderQty(), $alerts));

        $this->post(route('warehouse.dashboard.low-stock.create-pr-batch'), [
            'alert_ids' => array_map(fn ($a) => $a->id, $alerts), 'order_qtys' => [$alerts[0]->id => 20, $alerts[1]->id => 15],
        ])->assertSessionHas('success');
        $pr = PurchaseRequest::where('parent_id', $this->owner->id)->sole();
        $this->assertSame([20, 15], $pr->items()->orderBy('id')->pluck('quantity')->map(fn ($q) => (int) $q)->all());
        $this->assertSame(['pr_created', 'pr_created'], [$alerts[0]->fresh()->status, $alerts[1]->fresh()->status]);

        // สั่งไปแล้ว ไม่เตือนซ้ำจนกว่าของจะหมดจริง และสแกนวันถัดไปไม่เปิดซ้ำ
        $bells = $this->bells();
        $this->stock->issue($low->id, 1, null, $this->owner->id);
        $this->assertSame([$alerts[0]->id, $bells], [$this->alert($low)->id, $this->bells()]);
        $this->stock->issue($low->id, 4, null, $this->owner->id);
        $this->assertSame(['open', 'out_of_stock', $bells + 1], [$this->alert($low)->status, $this->alert($low)->alert_level, $this->bells()]);
    }

    public function test_second_hand_items_cannot_be_ordered(): void
    {
        $this->warehouse->update(['stock_condition' => 'second_hand']);
        $item = $this->item(0, 0, 0, 'second_hand');
        app(WarehouseDashboardService::class)->scanLowStockItems($this->owner->id);
        $this->post(route('warehouse.dashboard.low-stock.create-pr', $this->alert($item)->id), ['order_qty' => 1, 'qty' => 1])->assertSessionHas('error');
        $this->assertSame(0, PurchaseRequest::where('parent_id', $this->owner->id)->count());
        $this->get(route('warehouse.dashboard'))->assertOk()->assertDontSee('data-alert-id="' . $this->alert($item)->id . '"', false);
    }

    public function test_item_form_saves_the_point_and_rejects_one_below_minimum(): void
    {
        $category = StockCategory::create(['name' => uniqid('หมวด'), 'parent_id' => $this->owner->id]);
        $data = ['name' => 'หมวก', 'category_id' => $category->id, 'type' => 'reusable', 'warehouse_id' => $this->warehouse->id, 'quantity' => 0, 'min_stock' => 5];
        $this->post(route('stock.store'), $data + ['pre_reorder_qty' => 3])->assertSessionHas('error', 'จุดแจ้งเตือนล่วงหน้าต้องไม่น้อยกว่าจำนวนขั้นต่ำ');
        $this->post(route('stock.store'), $data + ['pre_reorder_qty' => 10])->assertSessionHas('success');
        $item = StockItem::where('parent_id', $this->owner->id)->sole();
        $this->assertSame(10, $item->pre_reorder_qty);
        $this->put(route('stock.update', encrypt($item->id)), $data + ['pre_reorder_qty' => 4])->assertSessionHas('error');
        $this->put(route('stock.update', encrypt($item->id)), $data + ['pre_reorder_qty' => 0])->assertSessionHas('success');
        $this->assertSame(0, $item->fresh()->pre_reorder_qty);
        $this->get(route('stock.index'))->assertOk()->assertSee('เตือนล่วงหน้า');
    }
}
