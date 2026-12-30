<?php

namespace Tests\Feature\Warehouse;

use App\Models\GeneralSetting;
use App\Models\GoodsReceipt;
use App\Models\StockCategory;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\GoodsReceiptService;
use App\Services\StockMovementService;
use App\Services\UniformReturnService;
use App\Support\WarehousePolicySettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Feedback #8: คลังมือหนึ่งและมือสองต้องแยกยอดกันทั้งรับเข้า โอน ขายออก ตัดจำหน่าย และหน้าสรุป
 */
class SecondHandWarehouseSeparationTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private Warehouse $new;
    private Warehouse $used;
    private StockMovementService $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::forceCreate([
            'name' => 'Owner', 'email' => uniqid('sh-') . '@example.test', 'password' => '!', 'type' => 'owner',
            'lang' => 'thai', 'parent_id' => 0, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
        foreach (['manage stock', 'create stock', 'edit stock', 'view stock cost price', 'manage warehouse', 'edit warehouse', 'create stock movement', 'manage stock movement', 'manage general settings'] as $name) {
            $this->owner->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }
        $this->new = $this->warehouse('คลังใหม่', 'new');
        $this->used = $this->warehouse('คลังมือสอง', 'second_hand');
        $this->stock = app(StockMovementService::class);
        $this->actingAs($this->owner);
    }

    private function warehouse(string $name, string $condition): Warehouse
    {
        return Warehouse::create(['name' => $name, 'code' => uniqid('W'), 'type' => 'center', 'stock_condition' => $condition, 'is_active' => true, 'parent_id' => $this->owner->id]);
    }

    private function item(Warehouse $warehouse, string $condition = 'new', int $quantity = 10): StockItem
    {
        return StockItem::create([
            'equipment_code' => uniqid('EQ-'), 'name' => 'เสื้อ ' . uniqid(), 'type' => 'reusable', 'size' => 'M', 'quantity' => $quantity, 'unit_price' => 100,
            'selling_price' => 300, 'guard_deduct_price' => 200, 'item_condition' => $condition, 'warehouse_id' => $warehouse->id, 'parent_id' => $this->owner->id,
        ]);
    }

    private function assertRejected(callable $action): void
    {
        try {
            $action();
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);

            return;
        }
        $this->fail('ต้องถูกปฏิเสธ');
    }

    private function returnUniform(StockItem $source): StockItem
    {
        $return = app(UniformReturnService::class)->processReturn([
            'guard_user_id' => $this->owner->id, 'stock_item_id' => $source->id, 'quantity' => 2, 'months_worked' => 6,
        ], $this->owner->id, $this->owner->id);

        return StockItem::findOrFail($return->second_hand_stock_item_id);
    }

    public function test_returned_uniform_goes_to_the_second_hand_warehouse(): void
    {
        $source = $this->item($this->new);
        $used = $this->returnUniform($source);

        $this->assertSame([$this->used->id, 'second_hand', 2], [(int) $used->warehouse_id, $used->item_condition, (int) $used->quantity]);
        $this->assertSame(10, (int) $source->fresh()->quantity);
        $this->assertSame($used->id, $this->returnUniform($source)->id);

        $main = $this->warehouse('มือสองสาขา', 'second_hand');
        GeneralSetting::updateOrCreate(['parent_id' => $this->owner->id], ['warehouse_default_second_hand_id' => $main->id]);
        $second = $this->returnUniform($source);
        $this->assertSame($main->id, (int) $second->warehouse_id);
        $this->assertNotSame($used->equipment_code, $second->equipment_code);
        $this->assertStringEndsWith('-2ND', $second->equipment_code);

        $main->update(['is_active' => false]);
        $this->assertSame($this->used->id, WarehousePolicySettings::defaultSecondHandWarehouseId($this->owner->id));
    }

    public function test_return_falls_back_to_source_warehouse_without_a_second_hand_one(): void
    {
        $this->used->delete();
        $this->assertSame($this->new->id, (int) $this->returnUniform($this->item($this->new))->warehouse_id);
    }

    public function test_transfer_never_mixes_conditions_unless_downgraded(): void
    {
        $pid = $this->owner->id;
        $new = $this->item($this->new);
        $used = $this->item($this->used, 'second_hand');
        $this->assertRejected(fn () => $this->stock->transfer($used->id, $this->new->id, 1, null, $pid));
        $this->assertRejected(fn () => $this->stock->transfer($new->id, $this->used->id, 1, null, $pid));
        $this->assertSame([10, 10], [(int) $new->fresh()->quantity, (int) $used->fresh()->quantity]);

        $movement = $this->stock->transfer($new->id, $this->used->id, 3, null, $pid, null, null, true);
        $target = $movement->toStockItem;
        $this->assertSame([7, 3, 'second_hand'], [(int) $new->fresh()->quantity, (int) $target->quantity, $target->item_condition]);
        $this->assertSame(100.0, (float) $target->guard_deduct_price);

        // ชื่อ ขนาด และประเภทเหมือนกันแต่คนละสภาพในคลังรวม ต้องไม่ถูกรวมเป็นรายการเดียว
        $mixed = $this->warehouse('คลังรวม', 'mixed');
        $twin = $this->item($mixed, 'second_hand', 5);
        $twin->update(['name' => $new->name]);
        $kept = $this->stock->transfer($new->id, $mixed->id, 2, null, $pid)->toStockItem;
        $this->assertNotSame($twin->id, $kept->id);
        $this->assertSame(['new', 200.0, 5], [$kept->item_condition, (float) $kept->guard_deduct_price, (int) $twin->fresh()->quantity]);
    }

    public function test_sell_and_dispose_reduce_only_the_chosen_stock(): void
    {
        $pid = $this->owner->id;
        $new = $this->item($this->new);
        $used = $this->item($this->used, 'second_hand');

        $sale = $this->stock->sell($used->id, 3, 80.5, 'ร้านรับซื้อ', null, $pid);
        $this->assertSame([241.5, 'ร้านรับซื้อ', 7], [(float) $sale->total_sale_amount, $sale->destinationLabel(), (int) $used->fresh()->quantity]);
        $this->stock->dispose($used->id, 2, 'ขาด', null, $pid);
        $this->assertSame([5, 10], [(int) $used->fresh()->quantity, (int) $new->fresh()->quantity]);
        $this->assertRejected(fn () => $this->stock->dispose($used->id, 1, ' ', null, $pid));
        $this->assertRejected(fn () => $this->stock->sell($used->id, 6, 10, null, null, $pid));

        // แก้จากขายออกเป็นจ่ายออก ยอดคืนก่อนแล้วตัดใหม่ และข้อมูลการขายถูกล้าง
        $this->stock->updateManualMovement($sale->id, $pid, 'issue', $used->id, 1, null, null, null);
        $this->assertSame([7, null, null], [(int) $used->fresh()->quantity, $sale->fresh()->total_sale_amount, $sale->fresh()->counterparty_name]);
        $this->stock->deleteManualMovement($sale->id, $pid);
        $this->assertSame(8, (int) $used->fresh()->quantity);
    }

    public function test_movement_form_saves_sales_and_blocks_wrong_receipts(): void
    {
        $used = $this->item($this->used, 'second_hand');
        $post = fn (array $data) => $this->post(route('stock-movement.store'), $data + ['stock_item_id' => $used->id, 'quantity' => 1]);

        $post(['type' => 'sell'])->assertSessionHas('error', 'กรุณาระบุราคาขายต่อหน่วย');
        $post(['type' => 'dispose'])->assertSessionHas('error', 'กรุณาระบุเหตุผลการตัดจำหน่าย');
        $post(['type' => 'adjustment'])->assertSessionHas('error');
        $post(['type' => 'sell', 'unit_sale_price' => '50', 'counterparty_name' => 'ผู้ซื้อ'])->assertSessionHas('success');
        $this->assertSame(9, (int) $used->fresh()->quantity);
        $sale = StockMovement::where('stock_item_id', $used->id)->firstOrFail();
        foreach (['stock-movement.show', 'stock-movement.edit'] as $route) {
            $this->get(route($route, $sale->id))->assertOk()->assertSee('ผู้ซื้อ');
        }
        $this->get(route('stock-movement.create'))->assertOk()->assertSee('downgrade_to_second_hand')->assertSee('id="note"', false)->assertDontSee('value="adjustment"', false);
        $this->get(route('stock-movement.index', ['stock_condition' => 'new']))->assertOk()->assertDontSee($used->name);
        $this->get(route('stock-movement.index', ['stock_condition' => 'second_hand']))->assertOk()->assertSee($used->name);
        $this->get(route('stock-control.index', ['stock_item_id' => $used->id]))->assertOk()->assertSee('ขายออก');

        $misplaced = $this->item($this->new, 'second_hand');
        $post(['type' => 'receive', 'stock_item_id' => $misplaced->id])->assertSessionHas('error');
        $this->assertSame(10, (int) $misplaced->fresh()->quantity);
    }

    public function test_vendor_goods_cannot_be_received_into_second_hand_warehouse(): void
    {
        foreach ([[$this->used->id, $this->item($this->new)], [null, $this->item($this->used, 'second_hand')]] as [$warehouseId, $item]) {
            $gr = GoodsReceipt::forceCreate(['reference_no' => uniqid('GR'), 'receipt_date' => now()->toDateString(), 'status' => 'draft', 'warehouse_id' => $warehouseId, 'parent_id' => $this->owner->id]);
            $gr->items()->forceCreate(['goods_receipt_id' => $gr->id, 'stock_item_id' => $item->id, 'item_name' => $item->name, 'order_quantity' => 1, 'received_quantity' => 1]);
            $this->assertRejected(fn () => app(GoodsReceiptService::class)->confirmReceipt($gr, $this->owner->id));
            $this->assertSame([10, 'draft'], [(int) $item->fresh()->quantity, $gr->fresh()->status]);
        }
    }

    public function test_stock_page_separates_items_and_totals(): void
    {
        $new = $this->item($this->new);
        $used = $this->item($this->used, 'second_hand', 4);

        $page = $this->get(route('stock.index', ['item_condition' => 'second_hand']))->assertOk()->assertSee($used->name)->assertDontSee($new->name);
        $this->assertSame([['quantity' => 10, 'value' => 1000.0], ['quantity' => 4, 'value' => 400.0]], array_values($page->viewData('conditionTotals')));
        $this->get(route('warehouse.dashboard'))->assertOk()->assertSee('คลังมือสอง');
        $this->get(route('warehouse.index'))->assertOk()->assertSee('คลังสินค้ามือสอง');
        $this->get(route('stock.create'))->assertOk()->assertSee('item_condition');
        $this->get(route('stock.edit', encrypt($used->id)))->assertOk();
    }

    public function test_item_condition_follows_the_warehouse(): void
    {
        $category = StockCategory::create(['name' => uniqid('หมวด'), 'parent_id' => $this->owner->id]);
        $data = ['category_id' => $category->id, 'type' => 'reusable', 'unit_price' => 1, 'quantity' => 1];
        $this->post(route('stock.store'), $data + ['name' => $name = uniqid('ชุด'), 'warehouse_id' => $this->used->id, 'item_condition' => 'new'])->assertSessionHas('success');
        $item = StockItem::where('name', $name)->firstOrFail();
        $this->assertSame('second_hand', $item->item_condition);

        $item->update(['warehouse_id' => $this->warehouse('รวม', 'mixed')->id]);
        $this->put(route('stock.update', encrypt($item->id)), $data + ['name' => $name, 'warehouse_id' => $item->warehouse_id, 'item_condition' => 'new'])->assertSessionHas('error');
        $this->assertSame('second_hand', $item->fresh()->item_condition);
    }

    public function test_warehouse_condition_cannot_change_while_holding_other_stock(): void
    {
        $this->item($this->new);
        $this->put(route('warehouse.update', encrypt($this->new->id)), ['name' => 'x', 'type' => 'center', 'stock_condition' => 'second_hand'])->assertSessionHas('error');
        $this->assertSame('new', $this->new->fresh()->stock_condition);
    }

    public function test_default_second_hand_warehouse_setting_accepts_only_second_hand(): void
    {
        $this->post(route('setting.warehouse'), ['warehouse_default_second_hand_id' => $this->new->id])->assertSessionHas('error');
        $this->post(route('setting.warehouse'), ['warehouse_default_second_hand_id' => $this->used->id])->assertSessionHas('success');
        $this->assertSame($this->used->id, (int) GeneralSetting::where('parent_id', $this->owner->id)->value('warehouse_default_second_hand_id'));
    }

    public function test_split_command_moves_old_second_hand_stock_and_keeps_history(): void
    {
        $mixed = $this->warehouse('คลังรวม', 'mixed');
        $new = $this->item($mixed);
        $used = $this->item($mixed, 'second_hand');
        $movement = $this->stock->issue($used->id, 1, null, $this->owner->id);
        $run = fn (array $options = []) => $this->artisan('warehouse:split-second-hand-stock', ['--parent_id' => $this->owner->id] + $options)->assertSuccessful()->run();

        $run(['--dry-run' => true]);
        $this->assertSame($mixed->id, (int) $used->fresh()->warehouse_id);

        $run();
        $this->assertSame([$this->used->id, 9], [(int) $used->fresh()->warehouse_id, (int) $used->fresh()->quantity]);
        $this->assertSame([$mixed->id, 'new'], [(int) $new->fresh()->warehouse_id, $mixed->fresh()->stock_condition]);
        $this->assertSame($used->id, (int) $movement->fresh()->stock_item_id);
    }
}
