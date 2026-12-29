<?php

namespace Tests\Feature\Warehouse;

use App\Models\PayRoll;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\StockRequisitionReceipt;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockRequisitionE2eService;
use App\Services\StockRequisitionPayrollDeductionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * รอบที่ 2 ตามคำตอบเจ้าของผัง (2026-12-29): เงินเดือน ข้อ 1, 2, 10
 */
class WarehouseOwnerAnswersRound2Test extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(array $permissions = [], string $type = 'security guard', int $parentId = 1): User
    {
        $user = User::create([
            'name' => 'R2 User ' . uniqid(),
            'email' => 'r2_' . uniqid() . '@test.local',
            'password' => Hash::make('secret123'),
            'type' => $type,
            'parent_id' => $parentId,
            'is_active' => 1,
        ]);

        if ($permissions !== []) {
            $role = Role::firstOrCreate(
                ['name' => 'r2_role_' . uniqid(), 'guard_name' => 'web'],
                ['parent_id' => $parentId]
            );
            foreach ($permissions as $perm) {
                Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            }
            $role->syncPermissions($permissions);
            $user->assignRole($role);
        }

        return $user;
    }

    private function makeItem(float $sellPrice = 100, int $qty = 50, ?int $whId = null): StockItem
    {
        $whId = $whId ?? Warehouse::create([
            'name' => 'WH-R2-' . uniqid(),
            'code' => 'W2' . random_int(100, 999),
            'parent_id' => 1,
            'is_active' => true,
        ])->id;

        return StockItem::create([
            'equipment_code' => 'EQ-R2-' . uniqid(),
            'name' => 'Uniform-' . uniqid(),
            'quantity' => $qty,
            'unit' => 'ตัว',
            'unit_price' => 50,
            'selling_price' => $sellPrice,
            'guard_deduct_price' => $sellPrice,
            'warehouse_id' => $whId,
            'parent_id' => 1,
        ]);
    }

    private function makeRequisition(User $guard, array $lines, array $overrides = []): StockRequisition
    {
        $firstItem = $lines[0]['item'];
        $req = StockRequisition::create(array_merge([
            'requisition_no' => 'REQ-R2-' . uniqid(),
            'requester_id' => $guard->id,
            'requester_name' => $guard->name,
            'purpose' => 'operational',
            'delivery_method' => 'office',
            'warehouse_id' => $firstItem->warehouse_id,
            'requisition_date' => now()->toDateString(),
            'status' => 'approved',
            'billing_type' => 'chargeable',
            'is_payroll_deductible' => true,
            'payroll_deduction_status' => 'pending_deduction',
            'parent_id' => 1,
            'created_by' => 900,
        ], $overrides));

        foreach ($lines as $line) {
            StockRequisitionItem::create([
                'stock_requisition_id' => $req->id,
                'stock_item_id' => $line['item']->id,
                'quantity' => $line['qty'],
                'unit' => 'ตัว',
                'unit_price' => $line['price'] ?? $line['item']->guard_deduct_price,
                'is_chargeable' => $line['is_chargeable'] ?? true,
            ]);
        }

        $req->load('items');
        $req->syncBillingFromItems();
        $req->save();

        return $req->fresh('items.stockItem');
    }

    /** WPF-07: การเงินตรวจยอดก่อน จึงหักเมื่อผู้เบิกยืนยันรับ */
    private function verified(StockRequisition $req): StockRequisition
    {
        return app(StockRequisitionE2eService::class)->confirmPayrollDeductionAndNotify($req->fresh(), 901, '2026-12')->fresh('items.stockItem');
    }

    private function assertBlocked(callable $fn): void
    {
        try {
            $fn();
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }
    }

    public function test_full_issue_deducts_on_receipt_after_finance_check(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Bangkok'));
        try {
            $guard = $this->makeUser();
            $item = $this->makeItem(100);
            $flow = app(StockRequisitionE2eService::class);
            $payroll = app(StockRequisitionPayrollDeductionService::class);

            $req = $this->verified($flow->disburse($this->makeRequisition($guard, [['item' => $item, 'qty' => 3]]), 900));
            $this->assertSame(0.0, $payroll->totalForUserInPeriod($guard->id, 1, '2026-12-01', '2026-12-31'));

            $done = $flow->confirmReceipt($req, $guard->id);
            $this->assertSame('completed', $done->status);
            $this->assertSame('deducted', $done->payroll_deduction_status);
            $this->assertSame(1, $done->receipts()->count());
            $this->assertSame(300.0, $payroll->totalForUserInPeriod($guard->id, 1, '2026-12-01', '2026-12-31'));

            // กดยืนยันซ้ำไม่ได้ และมีรอบเดียว
            $this->assertBlocked(fn () => $flow->confirmReceipt($done, $guard->id));
            $this->assertSame(1, $done->receipts()->count());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_discrepancy_deducts_2_after_finance_check_then_resend_deducts_3rd_and_blocks_lowering(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Bangkok'));
        try {
            $guard = $this->makeUser();
            $item = $this->makeItem(100);
            $flow = app(StockRequisitionE2eService::class);
            $payroll = app(StockRequisitionPayrollDeductionService::class);

            $req = $this->verified($flow->disburse($this->makeRequisition($guard, [['item' => $item, 'qty' => 3]]), 900));
            $lineId = $req->items->first()->id;

            // แจ้งได้ 2 จาก 3 -> หัก 200 ทันที
            $reported = $flow->reportDiscrepancy($req, $guard->id, 'short', [$lineId => 2], 'ขาด 1 ตัว');
            $this->assertSame('partially_deducted', $reported->payroll_deduction_status);
            $this->assertSame(200.0, $payroll->totalForUserInPeriod($guard->id, 1, '2026-12-01', '2026-12-31'));

            // คลังแก้จำนวนต่ำกว่าที่หักแล้ว (1 < 2) -> ถูกปฏิเสธ
            $this->assertBlocked(fn () => $flow->confirmDiscrepancyCheck($reported, 900, 'short', [$lineId => 1], 'x'));

            // คลังยืนยัน 2 -> เลือกส่งใหม่ -> จ่ายตัวที่ 3 -> พนักงานยืนยัน -> หักเพิ่ม 100 รวม 300
            $checked = $flow->confirmDiscrepancyCheck($reported, 900, 'short', [$lineId => 2], 'ขาดจริง 1');
            $prepared = $flow->resolveDiscrepancy($checked, 900, 'reissue');
            $disbursed2 = $flow->disburse($prepared, 900, null, 'office');
            // ของที่จ่ายเพิ่มต้องให้การเงินตรวจอีกครั้ง
            $done = $flow->confirmReceipt($this->verified($disbursed2), $guard->id);

            $this->assertSame('completed', $done->status);
            $this->assertSame('deducted', $done->payroll_deduction_status);
            $this->assertSame(2, $done->receipts()->count());

            // สองรอบอยู่งวดเดียวกัน -> สลิปแสดงใบเดียว ยอดรวม 300
            $res = $payroll->deductionsForUserInPeriod($guard->id, 1, '2026-12-01', '2026-12-31');
            $this->assertCount(1, $res['items']);
            $this->assertSame(300.0, $res['total']);
            $this->assertSame(300.0, (float) $res['items']->first()->payroll_period_deduction);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_partial_issue_deducts_received_round_and_zero_received_marks_not_charged(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 12, 10, 0, 0, 'Asia/Bangkok'));
        try {
            $guard = $this->makeUser();
            $item = $this->makeItem(100);
            $flow = app(StockRequisitionE2eService::class);
            $payroll = app(StockRequisitionPayrollDeductionService::class);

            // จ่ายบางส่วน 2 จาก 3 -> ยืนยันรับ -> หัก 200 ใบยังเปิด
            $req = $this->makeRequisition($guard, [['item' => $item, 'qty' => 3]], ['allow_partial_issue' => true]);
            $lineId = $req->items->first()->id;
            $partial = $flow->disburse($req, 900, [$lineId => 2]);
            $confirmed = $flow->confirmReceipt($this->verified($partial), $guard->id);

            $this->assertSame('partially_disbursed', $confirmed->status);
            $this->assertSame('partially_deducted', $confirmed->payroll_deduction_status);
            $this->assertSame(200.0, $payroll->totalForUserInPeriod($guard->id, 1, '2026-12-01', '2026-12-31'));

            // แจ้งได้ 0 แล้วปิดเรื่องโดยไม่ส่งเพิ่ม -> หัก 0 สถานะ not_charged ไม่ไหลไปคิดแบบใบเก่า
            $req2 = $flow->disburse($this->makeRequisition($guard, [['item' => $item, 'qty' => 2]]), 900);
            $line2 = $req2->items->first()->id;
            $rep2 = $flow->reportDiscrepancy($req2, $guard->id, 'wrong_item', [$line2 => 0], 'ผิดทั้งหมด');
            $chk2 = $flow->confirmDiscrepancyCheck($rep2, 900, 'wrong_item', [$line2 => 0], 'ยืนยัน');
            $res2 = $flow->resolveDiscrepancy($chk2, 900, 'resolved');
            $done2 = $flow->confirmReceipt($res2, $guard->id);

            $this->assertSame('completed', $done2->status);
            $this->assertSame('not_charged', $done2->payroll_deduction_status);
            $this->assertSame(0.0, $payroll->deductionAmountForPeriod($done2->fresh('receipts'), '2026-12-01', '2026-12-31'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_item10_mixed_chargeable_and_no_charge_lines_and_head_override(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 0, 0, 'Asia/Bangkok'));
        try {
            $guard = $this->makeUser();
            $itemA = $this->makeItem(100);
            $itemB = $this->makeItem(200, 50, $itemA->warehouse_id);
            $flow = app(StockRequisitionE2eService::class);
            $payroll = app(StockRequisitionPayrollDeductionService::class);

            // A คิดเงิน 100, B ไม่คิดเงิน 200 -> หัก 100
            $req = $this->makeRequisition($guard, [
                ['item' => $itemA, 'qty' => 1, 'price' => 100, 'is_chargeable' => true],
                ['item' => $itemB, 'qty' => 1, 'price' => 200, 'is_chargeable' => false],
            ]);
            $done = $flow->confirmReceipt($this->verified($flow->disburse($req, 900)), $guard->id);
            $this->assertSame(100.0, $payroll->totalForUserInPeriod($guard->id, 1, '2026-12-01', '2026-12-31'));

            // ไม่คิดเงินทั้งใบ -> หัก 0
            $reqFree = $this->makeRequisition($guard, [
                ['item' => $itemB, 'qty' => 1, 'price' => 200, 'is_chargeable' => false],
            ]);
            $doneFree = $flow->confirmReceipt($flow->disburse($reqFree, 900), $guard->id);
            $this->assertSame('none', $doneFree->payroll_deduction_status);
            $this->assertSame(0.0, $payroll->deductionAmountForPeriod($doneFree->fresh('receipts'), '2026-12-01', '2026-12-31'));

            // หัวหน้าคลังปรับคิดเงินรายบรรทัดตอนอนุมัติได้ พร้อมบันทึกประวัติ
            $reqSub = $this->makeRequisition($guard, [
                ['item' => $itemA, 'qty' => 1, 'price' => 100, 'is_chargeable' => true],
                ['item' => $itemB, 'qty' => 1, 'price' => 200, 'is_chargeable' => true],
            ], ['status' => 'submitted']);
            $flow->staffApprove($reqSub, 902);
            $approved = $flow->headApprove($reqSub, 901, 'sig', null, 'อนุมัติ', [
                $reqSub->items[0]->id => true,
                $reqSub->items[1]->id => false,
            ]);
            $this->assertStringContainsString('หัวหน้าคลังปรับคิดเงิน', (string) $approved->head_approval_note);
            $this->assertTrue($approved->isLineChargeable($approved->items[0]));
            $this->assertFalse($approved->isLineChargeable($approved->items[1]));
            $this->assertSame(100.0, $approved->chargeableAmount());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_charge_date_period_26_to_25_shift_when_billed_biweekly_and_installments(): void
    {
        $payroll = app(StockRequisitionPayrollDeductionService::class);
        $flow = app(StockRequisitionE2eService::class);

        // รับ 29 ธ.ค. งวด 26-25 -> ตกงวด 26 ธ.ค.-25 ม.ค. ไม่ตกงวด 26 พ.ย.-25 ธ.ค.
        Carbon::setTestNow(Carbon::create(2026, 12, 29, 14, 0, 0, 'Asia/Bangkok'));
        try {
            $guard = $this->makeUser();
            $item = $this->makeItem(100);
            $req = $flow->confirmReceipt($this->verified($flow->disburse($this->makeRequisition($guard, [['item' => $item, 'qty' => 1]]), 900)), $guard->id);
            $this->assertSame(0.0, $payroll->totalForUserInPeriod($guard->id, 1, '2026-11-26', '2026-12-25'));
            $this->assertSame(100.0, $payroll->totalForUserInPeriod($guard->id, 1, '2026-12-26', '2027-01-25'));

            // จ่ายเดือนละสองงวด (1-15 และ 16-31) -> หักงวดเดียว (16-31)
            $this->assertSame(0.0, $payroll->totalForUserInPeriod($guard->id, 1, '2026-12-01', '2026-12-15'));
            $this->assertSame(100.0, $payroll->totalForUserInPeriod($guard->id, 1, '2026-12-16', '2026-12-31'));

            // ถ้างวด 26 ธ.ค.-25 ม.ค. ออกเงินเดือนแล้ว -> เลื่อนไปงวดถัดไป สลิปเดิมไม่เปลี่ยน
            $guard2 = $this->makeUser();
            PayRoll::create([
                'guard_id' => $guard2->id,
                'parent_id' => 1,
                'start_date' => '2026-12-26',
                'end_date' => '2027-01-25',
            ]);
            $req2 = $flow->confirmReceipt($this->verified($flow->disburse($this->makeRequisition($guard2, [['item' => $item, 'qty' => 1]]), 900)), $guard2->id);
            $this->assertSame('2027-01-26', $req2->receipts()->first()->charge_date->toDateString());
            $this->assertSame(0.0, $payroll->totalForUserInPeriod($guard2->id, 1, '2026-12-26', '2027-01-25'));
            $this->assertSame(100.0, $payroll->totalForUserInPeriod($guard2->id, 1, '2027-01-26', '2027-02-25'));

            // ผ่อน 3 งวด ยอด 100 -> 33.33, 33.33, 33.34
            $guard3 = $this->makeUser();
            $req3 = $this->makeRequisition($guard3, [['item' => $item, 'qty' => 1]], [
                'payroll_deduction_mode' => 'installment',
                'payroll_deduction_installments' => 3,
            ]);
            $flow->confirmReceipt($this->verified($flow->disburse($req3, 900)), $guard3->id);
            $this->assertSame(33.33, $payroll->totalForUserInPeriod($guard3->id, 1, '2026-12-26', '2027-01-25'));
            $this->assertSame(33.33, $payroll->totalForUserInPeriod($guard3->id, 1, '2027-01-26', '2027-02-25'));
            $this->assertSame(33.34, $payroll->totalForUserInPeriod($guard3->id, 1, '2027-02-26', '2027-03-25'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_backfill_command_handles_completed_pending_deduction_idempotently(): void
    {
        $guard = $this->makeUser();
        $item = $this->makeItem(150);
        $req = $this->makeRequisition($guard, [['item' => $item, 'qty' => 2]], [
            'status' => 'completed',
            'payroll_deduction_status' => 'pending_deduction',
            'disbursed_at' => now()->subDays(2),
            'received_at' => now()->subDay(),
        ]);

        // dry-run ไม่เขียน DB
        Artisan::call('warehouse:backfill-requisition-receipts', ['--dry-run' => true, '--parent_id' => 1]);
        $this->assertSame(0, StockRequisitionReceipt::where('stock_requisition_id', $req->id)->count());

        // รันจริง -> สร้าง 1 รอบ และเปลี่ยนเป็น deducted
        Artisan::call('warehouse:backfill-requisition-receipts', ['--parent_id' => 1]);
        $this->assertSame(1, StockRequisitionReceipt::where('stock_requisition_id', $req->id)->count());
        $this->assertSame('deducted', $req->fresh()->payroll_deduction_status);

        // รันซ้ำ -> ไม่สร้างซ้ำ
        Artisan::call('warehouse:backfill-requisition-receipts', ['--parent_id' => 1]);
        $this->assertSame(1, StockRequisitionReceipt::where('stock_requisition_id', $req->id)->count());
    }
}
