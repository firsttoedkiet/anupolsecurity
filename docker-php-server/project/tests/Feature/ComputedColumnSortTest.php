<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** EXP-12/14/15: หัวคอลัมน์ทุกตัวที่กดเรียงได้ต้องเรียงตามค่าที่แสดง ไม่ใช่ขึ้น Error 500 */
class ComputedColumnSortTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ', ['manage attendance', 'manage purchase order', 'manage purchase request']);
    }

    /** กดทุกหัวคอลัมน์ที่หน้านั้นแสดงว่าเรียงได้ */
    private function assertEverySortableHeaderWorks(string $route): void
    {
        $html = $this->actingAs($this->owner)->get(route($route))->assertOk()->getContent();
        preg_match_all('/[?&;]sort=([\w.%]+)/', $html, $found);
        $columns = array_unique(array_map('urldecode', $found[1]));
        $this->assertNotEmpty($columns);
        foreach ($columns as $column) {
            foreach (['asc', 'desc'] as $dir) {
                $this->assertSame(200, $this->get(route($route, ['sort' => $column, 'dir' => $dir]))->status(), "{$route} {$column} {$dir}");
            }
        }
    }

    public function test_attendance_sorts_by_start_and_end_time(): void
    {
        $ids = [];
        foreach (['09:00:00' => '17:00:00', '07:00:00' => '20:00:00', '08:00:00' => '16:00:00'] as $start => $end) {
            $ids[$start] = Attendance::forceCreate(['parent_id' => $this->owner->id, 'date' => '2026-12-01', 'start_time' => $start, 'end_time' => $end])->id;
        }
        $this->assertEverySortableHeaderWorks('attendance.index');

        $sorted = fn (string $col): array => collect($this->get(route('attendance.index', ['sort' => $col, 'dir' => 'asc']))->viewData('attendances')->items())->pluck('id')->all();
        $this->assertSame([$ids['07:00:00'], $ids['08:00:00'], $ids['09:00:00']], $sorted('attendances.start_time'));
        $this->assertSame([$ids['08:00:00'], $ids['09:00:00'], $ids['07:00:00']], $sorted('attendances.end_time'));
    }

    /** @return array<string, array{class-string, string, string, string, string}> */
    public function documents(): array
    {
        return [
            'ใบขอสั่งซื้อ' => [PurchaseRequest::class, 'purchase-request.index', 'purchaseRequests', 'total_amount', 'grand_total'],
            'ใบสั่งซื้อ' => [PurchaseOrder::class, 'purchase-order.index', 'purchaseOrders', 'sub_total', 'net_amount'],
        ];
    }

    /** @dataProvider documents */
    public function test_purchase_lists_sort_by_the_displayed_total_including_vat(string $model, string $route, string $viewKey, string $column, string $shown): void
    {
        // 102 ไม่มี VAT อยู่ระหว่าง 100 (ไม่มี VAT) กับ 100 + VAT 7% และมีใบที่ไม่มีรายการ
        foreach ([[100, true], [102, false], [100, false], [null, false]] as $i => [$price, $vat]) {
            $doc = $model::forceCreate([
                'document_no' => 'T-' . uniqid(), 'parent_id' => $this->owner->id, 'status' => 'draft', 'is_vat_applicable' => $vat,
            ]);
            if ($price !== null) {
                $doc->items()->forceCreate([$doc->items()->getForeignKeyName() => $doc->id, 'item_name' => 'ของ', 'unit' => 'ชิ้น', 'quantity' => 2, 'unit_price' => $price / 2]);
            }
        }
        $this->assertEverySortableHeaderWorks($route);

        $totals = fn (string $dir): array => collect($this->get(route($route, ['sort' => $column, 'dir' => $dir]))->viewData($viewKey)->items())
            ->map(fn ($doc) => (float) $doc->{$shown})->all();
        $this->assertSame([0.0, 100.0, 102.0, 107.0], $totals('asc'));
        $this->assertSame([107.0, 102.0, 100.0, 0.0], $totals('desc'));
    }
}
