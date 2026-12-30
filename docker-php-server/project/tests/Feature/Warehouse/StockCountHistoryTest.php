<?php

namespace Tests\Feature\Warehouse;

use App\Exports\StockCountHistoryExport;
use App\Models\StockCount;
use App\Models\StockCountHistory;
use App\Models\StockItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockCountService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use LogicException;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Feedback #23: ผู้ร่วมตรวจนับ รอบการตรวจนับ และผลนับทุกรอบที่ไม่ถูกเขียนทับ
 */
class StockCountHistoryTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private User $keeper;
    private User $counter;
    private User $helper;
    private User $head;
    private User $approver;
    private Warehouse $warehouse;
    private StockCountService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->user('owner', 1);
        [$this->keeper, $this->counter, $this->helper, $this->head, $this->approver] = array_map(
            fn ($permissions) => $this->user('Warehouse', $this->owner->id, $permissions),
            [['manage stock'], ['manage stock', 'count stock'], [], ['verify stock count'], ['approve stock count']]
        );
        $this->warehouse = Warehouse::create(['name' => 'คลังกลาง', 'code' => uniqid('W'), 'type' => 'center', 'stock_condition' => 'new', 'is_active' => true, 'parent_id' => $this->owner->id]);
        $this->service = app(StockCountService::class);
        $this->actingAs($this->counter);
    }

    private function user(string $type, int $parentId, array $permissions = []): User
    {
        $user = User::forceCreate([
            'name' => uniqid('คน'), 'email' => uniqid('sc-') . '@example.test', 'password' => '!', 'type' => $type,
            'lang' => 'thai', 'parent_id' => $parentId, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
        foreach ($permissions as $name) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function item(): StockItem
    {
        return StockItem::create([
            'equipment_code' => uniqid('EQ-'), 'name' => 'เสื้อ', 'type' => 'reusable', 'quantity' => 10,
            'item_condition' => 'new', 'warehouse_id' => $this->warehouse->id, 'parent_id' => $this->owner->id,
        ]);
    }

    private function sheet(array $coCounters = [], string $type = 'monthly', ?string $label = null): StockCount
    {
        return $this->service->createCount($this->warehouse->id, '2026-12-30', $this->keeper->id, $this->owner->id, $this->counter->id, true, [$this->item()->id], null, $type, $label, $coCounters);
    }

    private function record(StockCount $count, int $quantity, ?array $coCounters = null, ?User $by = null): StockCount
    {
        $count = $count->fresh('items');

        return $this->service->recordCount($count, [$count->items->first()->id => ['counted_qty' => $quantity]], ($by ?? $this->counter)->id, $coCounters);
    }

    public function test_create_form_stores_cycle_and_co_counters(): void
    {
        $item = $this->item();
        $data = ['warehouse_id' => $this->warehouse->id, 'count_date' => now()->toDateString(), 'warehouse_keeper_id' => $this->keeper->id, 'count_scope' => 'selected', 'stock_item_ids' => [$item->id]];
        $this->get(route('stock-count.create'))->assertOk()->assertSee('co_counter_ids[]', false);
        $this->post(route('stock-count.store'), $data + ['cycle_type' => 'quarterly', 'cycle_label' => 'ไตรมาส 4/2569', 'co_counter_ids' => [$this->keeper->id]])->assertSessionHas('error');
        $this->assertSame(0, StockCount::where('parent_id', $this->owner->id)->count());

        $this->post(route('stock-count.store'), $data + ['cycle_type' => 'quarterly', 'cycle_label' => 'ไตรมาส 4/2569', 'co_counter_ids' => [$this->helper->id]])->assertSessionHas('success');
        $count = StockCount::where('parent_id', $this->owner->id)->sole();
        $this->assertSame(['quarterly', 'ไตรมาส 4/2569', [$this->helper->id]], [$count->cycle_type, $count->cycle_label, $count->coCounters->modelKeys()]);
        $history = $count->histories()->sole();
        $this->assertSame(['created', 1, [$this->helper->id], [$this->helper->name]], [$history->action, $history->round_no, $history->co_counter_ids, $history->co_counter_names]);
    }

    public function test_cycle_name_is_generated_when_left_blank(): void
    {
        $names = ['monthly' => 'ประจำเดือน 12/2569', 'quarterly' => 'ไตรมาส 4/2569', 'annual' => 'ประจำปี 2569', 'spot_check' => 'สุ่มตรวจ 30/12/2569', 'ad_hoc' => 'ตรวจนับพิเศษ 30/12/2569'];
        foreach ($names as $type => $name) {
            $this->assertSame($name, $this->sheet([], $type)->cycle_label);
        }
    }

    public function test_keeper_counter_and_outsiders_cannot_be_co_counters(): void
    {
        $count = $this->sheet();
        $outsider = $this->user('Warehouse', $this->user('owner', 1)->id);
        foreach ([$this->keeper, $this->counter, $outsider] as $person) {
            try {
                $this->record($count, 10, [$person->id]);
                $this->fail('ต้องถูกปฏิเสธ');
            } catch (InvalidArgumentException) {
                $this->assertSame('draft', $count->fresh()->status);
            }
        }
        $this->assertSame('verified', $this->record($count, 10, [])->status, 'ไม่ระบุผู้ร่วมนับก็บันทึกได้');
    }

    public function test_recount_keeps_the_first_round(): void
    {
        $count = $this->sheet([$this->helper->id]);
        $this->record($count, 8);
        $this->service->requestRecount($count, $this->head->id, 'นับขาด');
        $this->record($count, 9, []);

        $rounds = $count->histories()->where('action', 'counted')->reorder('id')->get();
        $this->assertSame([[1, 8, -2, [$this->helper->id]], [2, 9, -1, []]], $rounds->map(fn ($h) => [$h->round_no, $h->items_snapshot[0]['counted_qty'], $h->items_snapshot[0]['diff_qty'], $h->co_counter_ids])->all());
        $this->assertSame([1, 'นับขาด'], [($sent = $count->histories()->where('action', 'recount_requested')->sole())->round_no, $sent->notes]);

        $this->get(route('stock-count.show', $count->id))->assertOk()->assertSee('ประวัติการตรวจนับทุกรอบ')->assertSee('count-history-' . $rounds[0]->id, false);
        $this->expectException(LogicException::class);
        $rounds[0]->update(['notes' => 'แก้']);
    }

    public function test_previous_result_stays_hidden_while_recounting(): void
    {
        $count = $this->sheet();
        $this->record($count, 8);
        $this->service->reject($count, $this->head->id, 'นับใหม่');
        $first = $count->histories()->where('action', 'counted')->sole();
        $this->get(route('stock-count.show', $count->id))->assertOk()->assertDontSee('count-history-' . $first->id, false)->assertSee('ดูได้หลังส่งผลนับรอบใหม่');
        $this->record($count, 9);
        $this->assertSame([1, 2], $count->histories()->where('action', 'counted')->reorder('id')->pluck('round_no')->all());
    }

    public function test_every_step_is_logged(): void
    {
        $count = $this->sheet();
        $line = $count->items->first()->id;
        $this->record($count, 8);
        $this->service->explainVariance($count, [$line => ['adjustment_reason' => 'ชำรุด', 'proposed_adjust_qty' => -2]], $this->counter->id);
        $this->service->holdAdjustment($count, $this->head->id, 'รอเอกสาร');
        $this->service->resumeFromHold($count, $this->head->id, 'verified_pending_approval');
        $this->service->verifyStep2($count, $this->head->id);
        $this->service->approveAdjustment($count, $this->approver->id);
        $this->assertSame(['created', 'counted', 'variance_explained', 'held', 'resumed', 'verified_step2', 'approved'], $count->histories()->reorder('id')->pluck('action')->all());
        $this->assertSame('ชำรุด', $count->histories()->where('action', 'approved')->sole()->items_snapshot[0]['adjustment_reason']);

        $cancelled = $this->sheet();
        $this->service->cancel($cancelled, $this->head->id, 'เปิดผิด');
        $this->assertSame('เปิดผิด', $cancelled->histories()->where('action', 'cancelled')->sole()->notes);
    }

    public function test_filter_and_export(): void
    {
        $match = $this->sheet([$this->helper->id], 'quarterly');
        $this->record($match, 7);
        $this->service->requestRecount($match, $this->head->id, 'นับใหม่');
        $this->record($match, 8, []);
        $exact = $this->sheet([$this->helper->id]);
        $this->record($exact, 10);
        $other = $this->sheet();
        $this->record($other, 8);

        $ids = fn (array $filters) => $this->get(route('stock-count.index', $filters))->assertOk()->viewData('counts')->pluck('id')->sort()->values()->all();
        // รอบแรกมีผู้ร่วมนับ แม้รอบหลังเอาออกแล้วก็ยังค้นเจอ
        $this->assertSame([$match->id], $ids(['user_id' => $this->helper->id, 'has_variance' => 1]));
        $this->assertSame([$match->id, $exact->id], $ids(['user_id' => $this->helper->id]));
        $this->assertSame([$match->id], $ids(['cycle_type' => 'quarterly']));
        $this->assertSame([$exact->id], $ids(['status' => 'verified']));
        $this->assertSame([], $ids(['date_from' => '2027-01-01']));

        $this->freezeTime();
        Excel::fake();
        $this->get(route('stock-count.export-history', ['user_id' => $this->helper->id, 'has_variance' => 1]))->assertOk();
        Excel::assertDownloaded('stock_count_history_' . now()->format('Ymd_His') . '.xlsx', function (StockCountHistoryExport $export) {
            $rows = $export->collection()->map(fn ($row) => array_combine($export->headings(), $row));

            return $rows->pluck('นับครั้งที่')->all() === [1, 2]
                && $rows->pluck('ผู้ร่วมตรวจนับ')->all() === [$this->helper->name, '']
                && $rows[0]['ผู้ตรวจนับ'] === $this->counter->name
                && $rows[0]['รอบการตรวจนับ'] === 'รายไตรมาส'
                && $rows[0]['วันเวลาที่นับ'] !== null;
        });

        $this->actingAs($this->helper);
        $this->get(route('stock-count.export-history'))->assertSessionHas('error');
    }

    public function test_count_form_preselects_and_can_clear_co_counters(): void
    {
        $count = $this->sheet([$this->helper->id]);
        $this->get(route('stock-count.count-form', $count->id))->assertOk()
            ->assertSee('<option value="' . $this->helper->id . '" selected', false)
            ->assertDontSee('<option value="' . $this->counter->id . '"', false)
            ->assertDontSee('<option value="' . $this->keeper->id . '"', false);
        $items = [$count->items->first()->id => ['counted_qty' => 8]];
        $this->post(route('stock-count.count', $count->id), ['items' => $items, 'co_counter_ids' => ''])->assertSessionHas('success');
        $this->assertSame([], $count->coCounters()->get()->modelKeys());
    }
}
