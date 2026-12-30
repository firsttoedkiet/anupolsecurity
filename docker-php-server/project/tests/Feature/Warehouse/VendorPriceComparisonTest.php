<?php

namespace Tests\Feature\Warehouse;

use App\Models\PurchaseOrder;
use App\Models\StockItem;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorItemPrice;
use App\Models\Warehouse;
use App\Services\PurchaseOrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Feedback #3: เทียบราคาผู้ขายในหน้าเดียว พร้อมแนวโน้มราคา
 */
class VendorPriceComparisonTest extends TestCase
{
    use DatabaseTransactions;

    private User $buyer;
    private int $pid;
    private StockItem $item;
    private Vendor $a;
    private Vendor $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pid = $this->user('owner', 1)->id;
        $this->buyer = $this->user('Purchasing', $this->pid);
        foreach (['manage purchase order', 'create purchase order', 'manage stock'] as $name) {
            $this->buyer->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }
        $warehouse = Warehouse::create(['name' => 'คลัง', 'code' => uniqid('W'), 'type' => 'center', 'stock_condition' => 'new', 'is_active' => true, 'parent_id' => $this->pid]);
        $this->item = StockItem::create(['equipment_code' => uniqid('EQ-'), 'name' => 'เสื้อ', 'type' => 'reusable', 'quantity' => 1, 'unit_price' => 95, 'item_condition' => 'new', 'warehouse_id' => $warehouse->id, 'parent_id' => $this->pid]);
        $this->a = $this->vendor('ร้าน ก');
        $this->b = $this->vendor('ร้าน ข');
        $this->actingAs($this->buyer);
    }

    private function user(string $type, int $parentId): User
    {
        return User::forceCreate(['name' => $type, 'email' => uniqid('vp-') . '@example.test', 'password' => '!', 'type' => $type, 'lang' => 'thai', 'parent_id' => $parentId, 'is_active' => 1, 'email_verified_at' => now()]);
    }

    private function vendor(string $name, ?int $parentId = null): Vendor
    {
        return Vendor::create(['parent_id' => $parentId ?? $this->pid, 'code' => uniqid('V'), 'name' => $name, 'credit_terms' => '30 วัน', 'is_active' => true]);
    }

    private function order(Vendor $vendor, float $price, string $status, int $daysAgo): PurchaseOrder
    {
        $po = PurchaseOrder::create(['reference_no' => uniqid('PO-'), 'document_no' => uniqid('D-'), 'to' => $vendor->name, 'order_date' => today()->subDays($daysAgo), 'status' => $status, 'parent_id' => $this->pid, 'created_by' => $this->buyer->id]);
        $po->forceFill(['vendor_id' => $vendor->id])->save();
        $po->items()->create(['stock_item_id' => $this->item->id, 'item_name' => 'เสื้อ', 'unit' => 'ชิ้น', 'quantity' => 1, 'unit_price' => $price, 'total' => $price, 'total_price' => $price]);

        return $po->fresh('items');
    }

    private function quote(array $data = [])
    {
        return $this->post(route('vendor.item-price.store'), $data + ['vendor_id' => $this->a->id, 'stock_item_id' => $this->item->id, 'unit_price' => 90, 'effective_date' => today()->toDateString(), 'note' => 'QT-001']);
    }

    public function test_combines_orders_and_quotes_without_counting_an_order_twice(): void
    {
        app(PurchaseOrderService::class)->recordVendorItemPrices($this->order($this->a, 100, 'submitted', 30));
        $this->order($this->b, 80, 'closed', 20);
        $this->order($this->b, 1, 'cancelled', 1);
        $this->quote()->assertSessionHas('success');

        $data = $this->getJson(route('vendor.price-comparison.data', $this->item->id))->assertOk()->json();
        $this->assertEquals([80, 'ร้าน ข', 85, 2], [$data['summary']['lowest_price'], $data['summary']['best_vendor'], $data['summary']['avg_price'], $data['summary']['vendor_count']]);
        [$b, $a] = $data['summary']['vendors'];
        $this->assertEquals([90, 100, -10.0, 90, 100, 95, 1, false], [$a['latest_price'], $a['previous_price'], $a['change_pct'], $a['lowest_price'], $a['highest_price'], $a['avg_price'], $a['order_count'], $a['is_best']]);
        $this->assertEquals([80, null, 1, true], [$b['latest_price'], $b['change_pct'], $b['order_count'], $b['is_best']]);
        $this->assertEquals(['ร้าน ก' => [100, 90], 'ร้าน ข' => [80]], collect($data['series'])->mapWithKeys(fn ($s) => [$s['name'] => array_column($s['data'], 'y')])->all());
        $this->assertSame('QT-001', $data['series'][0]['data'][1]['meta']);

        // หน้าต่างเทียบราคาในใบสั่งซื้อเห็นใบที่ปิดแล้วด้วย
        $old = $this->getJson(route('purchase-order.compare-prices', $this->item->id))->assertOk()->json();
        $this->assertEquals([80, ['ร้าน ข', 'ร้าน ก'], [0, 2], [1, 1]], [$old['lowest_price'], array_column($old['vendors'], 'vendor_name'), array_column($old['vendors'], 'price_record_count'), array_column($old['vendors'], 'order_count')]);

        $this->get(route('vendor.price-comparison', ['stock_item_id' => $this->item->id]))->assertOk()
            ->assertSee('vendorPriceTrendChart')->assertSee('ถูกที่สุด')->assertSee('-10.0%');
        $this->get(route('vendor.show', $this->a->id))->assertOk()->assertSee('เพิ่มราคาสินค้า');
        $this->get(route('vendor.price-comparison'))->assertOk()->assertSee('เลือกสินค้าเพื่อดูราคา');
    }

    public function test_period_filter(): void
    {
        $this->order($this->a, 100, 'closed', 150);
        $this->order($this->b, 110, 'closed', 500);
        $count = fn ($range) => count($this->getJson(route('vendor.price-comparison.data', ['stockItem' => $this->item->id, 'range' => $range]))->json('summary.vendors'));
        $this->assertSame([0, 1, 1, 2, 1], array_map($count, ['3m', '6m', '1y', 'all', 'ผิด']));
    }

    public function test_inactive_vendor_is_shown_but_not_recommended(): void
    {
        $this->order($this->a, 50, 'closed', 5);
        $this->order($this->b, 80, 'closed', 5);
        $this->a->update(['is_active' => false]);
        $summary = $this->getJson(route('vendor.price-comparison.data', $this->item->id))->json('summary');
        $this->assertEquals([80, [false, true]], [$summary['lowest_price'], array_column($summary['vendors'], 'is_best')]);
    }

    public function test_quote_validation_and_delete_rules(): void
    {
        $outsider = $this->vendor('นอกบริษัท', $this->user('owner', 1)->id);
        foreach ([['vendor_id' => $outsider->id], ['unit_price' => 0], ['effective_date' => today()->addDay()->toDateString()]] as $bad) {
            $this->quote($bad)->assertSessionHas('error');
        }
        $this->quote()->assertSessionHas('success');
        $quote = VendorItemPrice::where('parent_id', $this->pid)->sole();
        $this->delete(route('vendor.item-price.destroy', $quote->id))->assertSessionHas('success');

        app(PurchaseOrderService::class)->recordVendorItemPrices($this->order($this->a, 100, 'submitted', 3));
        $fromOrder = VendorItemPrice::where('parent_id', $this->pid)->sole();
        $this->delete(route('vendor.item-price.destroy', $fromOrder->id))->assertStatus(422);
        $this->assertNotNull($fromOrder->fresh());
    }

    public function test_prices_need_permission(): void
    {
        $this->actingAs($this->user('Warehouse', $this->pid));
        $this->getJson(route('vendor.price-comparison.data', $this->item->id))->assertForbidden();
        $this->get(route('vendor.price-comparison'))->assertSessionHas('error');
        $this->quote()->assertSessionHas('error');
        $this->assertSame(0, VendorItemPrice::where('parent_id', $this->pid)->count());
    }
}
