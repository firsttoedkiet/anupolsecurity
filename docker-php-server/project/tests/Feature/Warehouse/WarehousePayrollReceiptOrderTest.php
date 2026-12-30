<?php

namespace Tests\Feature\Warehouse;

use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\User;
use App\Services\StockRequisitionE2eService;
use App\Services\StockRequisitionPayrollDeductionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Tests\TestCase;

class WarehousePayrollReceiptOrderTest extends TestCase
{
    use DatabaseTransactions;

    private StockRequisitionE2eService $flow;

    private StockRequisitionPayrollDeductionService $payroll;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 10:00:00');
        $this->flow = app(StockRequisitionE2eService::class);
        $this->payroll = app(StockRequisitionPayrollDeductionService::class);
    }

    private function user(): User
    {
        return User::create([
            'name' => 'Payroll Order ' . uniqid(),
            'email' => 'po_' . uniqid() . '@example.test',
            'password' => Hash::make('password123'),
            'type' => 'manager',
            'parent_id' => 1,
            'is_active' => 1,
        ]);
    }

    private function disbursed(int $quantity = 2, array $attributes = []): StockRequisition
    {
        $user = $this->user();
        $item = StockItem::create([
            'equipment_code' => 'EQ-PO-' . uniqid(),
            'name' => 'Shirt',
            'quantity' => 100,
            'unit' => 'ตัว',
            'unit_price' => 100,
            'parent_id' => 1,
        ]);
        $req = StockRequisition::create(array_merge([
            'requisition_no' => 'REQ-PO-' . uniqid(),
            'requester_id' => $user->id,
            'requester_name' => $user->name,
            'purpose' => 'operational',
            'requisition_date' => now()->toDateString(),
            'status' => 'approved',
            'billing_type' => 'chargeable',
            'payroll_deduction_mode' => 'full',
            'parent_id' => 1,
            'created_by' => $user->id,
        ], $attributes));
        StockRequisitionItem::create([
            'stock_requisition_id' => $req->id,
            'stock_item_id' => $item->id,
            'quantity' => $quantity,
            'unit' => 'ตัว',
            'unit_price' => 250,
        ]);

        return $this->flow->disburse($req, $this->user()->id, null, 'office');
    }

    private function verify(StockRequisition $r, string $period = '2026-12'): StockRequisition
    {
        return $this->flow->confirmPayrollDeductionAndNotify($r->fresh(), $this->user()->id, $period);
    }

    private function total(StockRequisition $r, string $start, string $end): float
    {
        return $this->payroll->totalForUserInPeriod((int) $r->requester_id, 1, $start, $end);
    }

    public function test_receipt_first_waits_for_finance_then_deducts(): void
    {
        $req = $this->disbursed();
        $this->assertSame(0.0, $this->total($req, '2026-12-01', '2026-12-31'));

        $received = $this->flow->confirmReceipt($req, (int) $req->requester_id);
        $this->assertSame('completed', $received->status);
        $this->assertSame('pending_deduction', $received->payroll_deduction_status);
        $this->assertSame(0.0, $this->total($req, '2026-12-01', '2027-12-31'));

        $this->assertSame('deducted', $this->verify($req)->payroll_deduction_status);
        $this->assertSame(500.0, $this->total($req, '2026-12-01', '2026-12-31'));
    }

    public function test_each_period_layout_deducts_once(): void
    {
        $req = $this->disbursed();
        $this->verify($req);
        $this->flow->confirmReceipt($req, (int) $req->requester_id);

        // รับ 28 ธ.ค. -> หักเฉพาะครึ่งหลัง (16–31 ธ.ค.) และงวด 26 ธ.ค.–25 ม.ค. ไม่ตกงวด 26 พ.ย.–25 ธ.ค.
        $this->assertSame(0.0, $this->total($req, '2026-12-01', '2026-12-15'));
        $this->assertSame(500.0, $this->total($req, '2026-12-16', '2026-12-31'));
        $this->assertSame(0.0, $this->total($req, '2026-11-26', '2026-12-25'));
        $this->assertSame(500.0, $this->total($req, '2026-12-26', '2027-01-25'));
    }

    public function test_installments_start_at_receipt_date_and_sum_to_total(): void
    {
        $req = $this->disbursed(4, ['payroll_deduction_mode' => 'installment', 'payroll_deduction_installments' => 3]);
        $this->verify($req);
        $this->flow->confirmReceipt($req, (int) $req->requester_id);

        $sum = $this->total($req, '2026-12-01', '2026-12-31')
            + $this->total($req, '2027-01-01', '2027-01-31')
            + $this->total($req, '2027-02-01', '2027-02-28');
        $this->assertSame(1000.0, round($sum, 2));
        $this->assertSame(0.0, $this->total($req, '2027-03-01', '2027-03-31'));
    }

    public function test_discrepancy_deducts_received_quantity_after_finance_check_and_closing_keeps_exact_total(): void
    {
        $req = $this->disbursed(3);
        $this->verify($req);
        $itemId = $req->items->first()->id;
        $reported = $this->flow->reportDiscrepancy($req, (int) $req->requester_id, 'short', [$itemId => 2], 'ขาด 1 ตัว');
        $this->assertSame(500.0, $this->total($reported, '2026-12-01', '2026-12-31'));

        $this->flow->confirmDiscrepancyCheck($reported, $this->user()->id, 'short', [$itemId => 2], 'ขาดจริง');
        $resolved = $this->flow->resolveDiscrepancy($reported, $this->user()->id, 'resolved');
        $this->flow->confirmReceipt($resolved, (int) $req->requester_id);
        $this->assertSame(500.0, $this->total($req, '2026-12-01', '2026-12-31'));
    }

    public function test_late_receipt_charges_in_actual_receipt_month(): void
    {
        $req = $this->disbursed();
        $this->verify($req);

        $this->travelTo('2027-01-05 10:00:00');
        $received = $this->flow->confirmReceipt($req, (int) $req->requester_id);
        $this->assertSame('deducted', $received->payroll_deduction_status);
        $this->assertSame(0.0, $this->total($req, '2026-12-01', '2026-12-31'));
        $this->assertSame(500.0, $this->total($req, '2027-01-01', '2027-01-31'));
    }

    public function test_legacy_requisition_keeps_disbursement_date_calculation(): void
    {
        $req = $this->disbursed();
        StockRequisition::whereKey($req->id)->update(['payroll_deduction_status' => 'none']);
        StockRequisitionItem::where('stock_requisition_id', $req->id)->update(['disbursed_qty' => 0]);
        $this->assertSame(500.0, $this->total($req, '2026-12-01', '2026-12-31'));

        $received = $this->flow->confirmReceipt($req->fresh(), (int) $req->requester_id);
        $this->assertSame('none', $received->payroll_deduction_status);

        $this->expectException(InvalidArgumentException::class);
        $this->flow->confirmPayrollDeductionAndNotify($received, $this->user()->id, '2026-12');
    }

    public function test_legacy_deducted_requisition_without_period_keeps_its_old_amount(): void
    {
        $req = $this->disbursed();
        $req->forceFill(['status' => 'completed', 'payroll_deduction_status' => 'deducted', 'payroll_period' => null])->save();

        $this->assertSame(500.0, $this->total($req, '2026-12-01', '2026-12-31'));
        $this->assertSame(0.0, $this->total($req, '2027-01-01', '2027-01-31'));
    }

    public function test_employee_can_confirm_extra_items_the_warehouse_found_on_a_partial_issue(): void
    {
        $req = $this->disbursed(3);
        $this->verify($req);
        $item = $req->items->first();
        // ขอ 5 จ่ายแล้ว 3 ยังค้างจ่าย 2
        $item->update(['quantity' => 5, 'disbursed_qty' => 3]);
        $req->forceFill(['status' => 'partially_disbursed'])->save();

        $reported = $this->flow->reportDiscrepancy($req, (int) $req->requester_id, 'short', [$item->id => 2], 'ขาด 1 ตัว');
        $this->flow->confirmDiscrepancyCheck($reported, $this->user()->id, 'short', [$item->id => 3], 'พบครบ 3 ตัว');
        $resolved = $this->flow->resolveDiscrepancy($reported, $this->user()->id, 'resolved');
        $this->assertSame(500.0, $this->total($req, '2026-12-01', '2026-12-31'));

        $received = $this->flow->confirmReceipt($resolved, (int) $req->requester_id);
        $this->assertSame('partially_disbursed', $received->status);
        // เพดาน 500 ต่อสัปดาห์: 250 ที่พบเพิ่มเลื่อนไปสัปดาห์ถัดไป
        $this->assertSame(500.0, $this->total($req, '2026-12-01', '2026-12-31'));
        $this->assertSame(750.0, $this->total($req, '2026-12-01', '2027-01-31'));

        $this->expectException(InvalidArgumentException::class);
        $this->flow->confirmReceipt($received, (int) $req->requester_id);
    }

    public function test_invalid_period_is_rejected_and_buddhist_year_is_converted(): void
    {
        $req = $this->disbursed();
        $this->assertSame('2026-12', StockRequisitionPayrollDeductionService::parsePayrollMonth('2569-12')->format('Y-m'));
        $this->expectException(InvalidArgumentException::class);
        $this->flow->confirmPayrollDeductionAndNotify($req, $this->user()->id, 'ธันวาคม');
    }

    public function test_buyback_payroll_credit_route_is_removed(): void
    {
        $this->assertFalse(Route::has('uniform-return.apply-credit'));
    }
}
