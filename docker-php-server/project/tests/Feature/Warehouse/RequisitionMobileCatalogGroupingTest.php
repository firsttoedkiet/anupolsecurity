<?php

namespace Tests\Feature\Warehouse;

use App\Models\StockItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\Support\BuildsRequisitionScenarios;
use Tests\TestCase;

/** Feedback #26 */
class RequisitionMobileCatalogGroupingTest extends TestCase
{
    use BuildsRequisitionScenarios;
    use DatabaseTransactions;

    private function groups(): array
    {
        Sanctum::actingAs($this->person('security guard'));

        return $this->getJson('/api/stock-requisition/form-data')->assertOk()->json('data.catalog_groups');
    }

    public function test_sizes_of_one_model_become_one_card_in_size_order(): void
    {
        foreach (['XXL' => 400, 'M' => 350, 'XL' => 350] as $size => $price) {
            $this->item("เสื้อซาฟารี ({$size})", 'personal', ['size' => $size, 'item_group_code' => 'SHIRT-A', 'guard_deduct_price' => $price, 'image' => $size === 'XL' ? 'shirt.jpg' : null, 'quantity' => $size === 'XXL' ? 0 : 5]);
        }
        $groups = $this->groups();

        $this->assertCount(1, $groups);
        $this->assertSame('เสื้อซาฟารี', $groups[0]['title']);
        $this->assertSame(['M', 'XL', 'XXL'], array_column($groups[0]['variants'], 'size'));
        $this->assertSame([true, true, false], array_column($groups[0]['variants'], 'in_stock'));
        $this->assertStringContainsString('upload/stock/shirt.jpg', $groups[0]['image_url']);
        $this->assertEquals([350, 400], [$groups[0]['price_min'], $groups[0]['price_max']]);
        $this->assertArrayNotHasKey('quantity', $groups[0]['variants'][0]);
    }

    public function test_new_and_second_hand_are_separate_cards(): void
    {
        $this->item('เสื้อซาฟารี (M)', 'personal', ['size' => 'M', 'item_group_code' => 'SHIRT-A']);
        $this->item('เสื้อซาฟารี (M)', 'personal', ['size' => 'M', 'item_group_code' => 'SHIRT-A', 'item_condition' => 'second_hand']);
        $groups = $this->groups();
        $this->assertCount(2, $groups);
        $this->assertEqualsCanonicalizing(['new', 'second_hand'], array_column($groups, 'item_condition'));
    }

    public function test_items_without_a_group_code_are_grouped_by_name(): void
    {
        $this->item('กางเกง ไซซ์ L', 'personal');
        $this->item('กางเกง (S)', 'personal');
        $this->item('นกหวีด', 'personal');
        $groups = collect($this->groups())->keyBy('title');
        $this->assertSame(['S', 'L'], array_column($groups['กางเกง']['variants'], 'size'));
        $this->assertSame([null], array_column($groups['นกหวีด']['variants'], 'size'));
    }

    public function test_two_sizes_become_two_lines(): void
    {
        $xl = $this->item('เสื้อ (XL)', 'personal', ['size' => 'XL']);
        $xxl = $this->item('เสื้อ (XXL)', 'personal', ['size' => 'XXL', 'image' => 'x.jpg']);
        $guard = $this->person('security guard');
        $id = $this->mobileSubmit($guard, [[$xl, 1], [$xxl, 2]])->assertOk()->json('data.id');
        $this->assertSame([[$xl->id, 1], [$xxl->id, 2]], $this->latestFor($guard)->items->map(fn ($line) => [(int) $line->stock_item_id, (int) $line->quantity])->all());
        $items = $this->getJson('/api/stock-requisition/' . $id)->assertOk()->json('data.items');
        $this->assertSame(['XL', 'XXL'], array_column($items, 'size'));
        $this->assertStringContainsString('x.jpg', $items[1]['image_url']);
    }

    public function test_backfill_gives_each_model_one_code_per_company(): void
    {
        $m = $this->item('เสื้อ (M)', 'personal', ['size' => 'M']);
        $l = $this->item('เสื้อ (L)', 'personal', ['size' => 'L']);
        $whistle = $this->item('นกหวีด', 'personal');
        $this->artisan('warehouse:backfill-item-groups', ['--dry-run' => true])->assertSuccessful();
        $this->assertNull($m->fresh()->item_group_code);
        $this->artisan('warehouse:backfill-item-groups')->assertSuccessful();
        $this->assertSame('GRP-0001', $m->fresh()->item_group_code);
        $this->assertSame('GRP-0001', $l->fresh()->item_group_code);
        $this->assertNull($whistle->fresh()->item_group_code);
        $xl = $this->item('เสื้อ (XL)', 'personal', ['size' => 'XL']);
        $this->artisan('warehouse:backfill-item-groups')->assertSuccessful();
        $this->assertSame('GRP-0001', StockItem::find($xl->id)->item_group_code);
    }
}
