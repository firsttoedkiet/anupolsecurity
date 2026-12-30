<?php

namespace Tests\Feature\Warehouse;

use App\Models\StockItem;
use App\Models\StockLowAlert;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Warehouse;
use App\Services\Marketing\UserNotificationService;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Feedback #29: สินค้าหมดต้องแจ้งกระดิ่งทันทีทุกสาเหตุ แม้ไม่ได้ตั้งจุดสั่งซื้อ
 */
class OutOfStockInstantAlertTest extends TestCase
{
    use DatabaseTransactions;

    private User $keeper;
    private Warehouse $warehouse;
    private StockMovementService $stock;
    private int $pid;

    protected function setUp(): void
    {
        parent::setUp();
        // เจ้าของจริงมี parent_id ชี้ไปที่ผู้ดูแลแพลตฟอร์ม ไม่ใช่บริษัทตัวเอง
        $this->pid = $this->user('owner', 1)->id;
        $this->keeper = $this->user('Warehouse', $this->pid);
        $this->keeper->givePermissionTo(Permission::firstOrCreate(['name' => 'manage stock', 'guard_name' => 'web']));
        $this->warehouse = $this->warehouse('คลังกลาง');
        $this->stock = app(StockMovementService::class);
        $this->actingAs($this->keeper);
    }

    private function user(string $type, int $parentId): User
    {
        return User::forceCreate([
            'name' => $type, 'email' => uniqid('oos-') . '@example.test', 'password' => '!', 'type' => $type,
            'lang' => 'thai', 'parent_id' => $parentId, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
    }

    private function warehouse(string $name, string $condition = 'new'): Warehouse
    {
        return Warehouse::create(['name' => $name, 'code' => uniqid('W'), 'type' => 'center', 'stock_condition' => $condition, 'is_active' => true, 'parent_id' => $this->pid]);
    }

    private function item(int $quantity = 2, ?Warehouse $warehouse = null): StockItem
    {
        $warehouse ??= $this->warehouse;

        return StockItem::create([
            'equipment_code' => uniqid('EQ-'), 'name' => uniqid('เสื้อ'), 'type' => 'reusable', 'quantity' => $quantity, 'min_stock' => 0,
            'item_condition' => $warehouse->stock_condition, 'warehouse_id' => $warehouse->id, 'parent_id' => $this->pid,
        ]);
    }

    private function bells(StockItem $item, ?User $user = null)
    {
        return UserNotification::where('user_id', ($user ?? $this->keeper)->id)->where('related_type', 'stock_item')->where('related_id', $item->id);
    }

    public function test_every_cause_rings_at_once_for_the_person_who_did_it_and_the_owner(): void
    {
        $requisition = StockRequisition::forceCreate(['requisition_no' => $no = uniqid('REQ-'), 'requester_id' => $this->keeper->id, 'requisition_date' => now(), 'purpose' => 'operation', 'status' => 'approved', 'warehouse_id' => $this->warehouse->id, 'parent_id' => $this->pid]);
        $other = $this->warehouse('คลังสอง');
        $causes = [
            'จ่ายออกจากคลัง' => fn ($i) => $this->stock->issue($i->id, 2, null, $this->pid),
            'จ่ายตามใบเบิก ' . $no => fn ($i) => $this->stock->issue($i->id, 2, null, $this->pid, null, $requisition->id),
            'โอนไปคลังอื่น' => fn ($i) => $this->stock->transfer($i->id, $other->id, 2, null, $this->pid),
            'ปรับยอดตรวจนับ' => fn ($i) => $this->stock->adjust($i->id, 0, null, $this->pid),
            'ขายออก' => fn ($i) => $this->stock->sell($i->id, 2, 10, null, null, $this->pid),
            'ตัดจำหน่าย' => fn ($i) => $this->stock->dispose($i->id, 2, 'ขาด', null, $this->pid),
            'แก้ไขรายการเคลื่อนไหว' => function ($i) {
                $i->update(['quantity' => 0]);
                $this->stock->deleteManualMovement($this->stock->receive($i->id, 2, null, $this->pid)->id, $this->pid);
            },
        ];
        $seen = [$this->pid => 0, $this->keeper->id => 0];
        foreach ($causes as $text => $run) {
            $item = $this->item();
            $run($item);
            $bell = $this->bells($item)->sole();
            $this->assertSame('critical', $bell->severity, $text);
            $this->assertStringContainsString($text, $bell->body);
            $this->assertStringContainsString('คลังกลาง มือหนึ่ง', $bell->body);
            foreach ([$this->pid, $this->keeper->id] as $userId) {
                $this->assertSame(++$seen[$userId], app(UserNotificationService::class)->unreadCountForUser(User::find($userId)));
            }
            $this->assertSame('out_of_stock', StockLowAlert::where('stock_item_id', $item->id)->sole()->alert_level);
        }
    }

    public function test_second_hand_stock_is_named_in_the_bell(): void
    {
        $item = $this->item(1, $this->warehouse('คลังมือสอง', 'second_hand'));
        $this->stock->issue($item->id, 1, null, $this->pid);
        $this->assertStringContainsString('คลังมือสอง มือสอง', $this->bells($item)->sole()->body);
    }

    public function test_going_further_negative_does_not_ring_again_but_running_out_again_does(): void
    {
        $item = $this->item();
        $this->stock->issue($item->id, 2, null, $this->pid);
        $this->stock->issue($item->id, 1, null, $this->pid, null, null, null, null, true, $this->keeper->id, 'เร่งด่วน');
        $this->assertSame([-1, 1], [(int) $item->fresh()->quantity, $this->bells($item)->count()]);

        $this->stock->receive($item->id, 6, null, $this->pid);
        $this->assertSame('restocked', StockLowAlert::where('stock_item_id', $item->id)->sole()->status);
        $this->stock->issue($item->id, 5, null, $this->pid);
        $this->assertSame(2, $this->bells($item)->count());
    }

    public function test_editing_a_movement_without_changing_the_balance_does_not_ring(): void
    {
        $item = $this->item();
        $movement = $this->stock->issue($item->id, 2, null, $this->pid);
        StockLowAlert::where('stock_item_id', $item->id)->update(['status' => 'reviewed_no_order']);
        $this->stock->updateManualMovement($movement->id, $this->pid, 'issue', $item->id, 2, null, 'แก้หมายเหตุ', null);
        $this->assertSame([1, 1], [$this->bells($item)->count(), StockLowAlert::where('stock_item_id', $item->id)->count()]);
    }

    public function test_rolled_back_change_does_not_ring(): void
    {
        $item = $this->item();
        try {
            DB::transaction(function () use ($item) {
                $this->stock->issue($item->id, 2, null, $this->pid);
                throw new RuntimeException('ยกเลิก');
            });
        } catch (RuntimeException) {
        }
        $this->assertSame([2, 0, 0], [(int) $item->fresh()->quantity, $this->bells($item)->count(), StockLowAlert::where('stock_item_id', $item->id)->count()]);
    }
}
