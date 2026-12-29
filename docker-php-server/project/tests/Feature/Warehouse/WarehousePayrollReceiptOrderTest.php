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

    private function total(StockRequisition $r, string $start, string $end): float
    {
        return $this->payroll->totalForUserInPeriod((int) $r->requester_id, 1, $start, $end);
    }

    public function test_finance_first_waits_for_receipt_before_deducting(): void
    {
        $req = $this->disbursed();
        $this->assertSame(0.0, $this->total($req, '2026-12-01', '2026-12-31'));

        $verified = $this->flow->confirmPayrollDeductionAndNotify($req, $this->user()->id, '2026-12');
        $this->assertSame('disbursed', $verified->status);
        $this->assertSame('pending_deduction', $verified->payroll_deduction_status);
        $this->assertSame(0.0, $this->total($req, '2026-12-01', '2026-12-31'));

        $received = $this->flow->confirmReceipt($verified, (int) $req->requester_id);
        $this->assertSame('completed', $received->status);
        $this->assertSame('deducted', $received->payroll_deduction_status);
        $this->assertSame(500.0, $this->total($req, '2026-12-01', '2026-12-31'));
    }

    public function test_receipt_first_waits_for_finance_and_uses_selected_month(): void
    {
        $req = $this->disbursed();
        $received = $this->flow->confirmReceipt($req, (int) $req->requester_id);
        $this->assertSame('pending_deduction', $received->payroll_deduction_status);
        $this->assertSame(0.0, $this->total($req, '2026-12-01', '2026-12-31'));

        $done = $this->flow->confirmPayrollDeductionAndNotify($received, $this->user()->id, '2027-01');
        $this->assertSame('deducted', $done->payroll_deduction_status);
        $this->assertSame(0.0, $this->total($req, '2026-12-01', '2026-12-31'));
        $this->assertSame(500.0, $this->total($req, '2027-01-01', '2027-01-31'));

        $this->expectException(InvalidArgumentException::class);
        $this->flow->confirmPayrollDeductionAndNotify($done, $this->user()->id, '2027-02');
    }

    public function test_each_period_layout_deducts_once(): void
    {
        $req = $this->disbursed();
        $this->flow->confirmReceipt($req, (int) $req->requester_id);
        $this->flow->confirmPayrollDeductionAndNotify($req, $this->user()->id, '2026-12');

        $this->assertSame(0.0, $this->total($req, '2026-12-01', '2026-12-15'));
        $this->assertSame(500.0, $this->total($req, '2026-12-16', '2026-12-31'));
        // จ่ายของวันที่ 28 หลังงวด 26–25 ปิด แต่การเงินเลือกงวดนี้ ยอดต้องไม่หาย
        $this->assertSame(500.0, $this->total($req, '2026-11-26', '2026-12-25'));
        $this->assertSame(0.0, $this->total($req, '2026-12-26', '2027-01-25'));
    }

    public function test_installments_start_at_selected_month_and_sum_to_total(): void
    {
        $req = $this->disbursed(4, ['payroll_deduction_mode' => 'installment', 'payroll_deduction_installments' => 3]);
        $this->flow->confirmReceipt($req, (int) $req->requester_id);
        $this->flow->confirmPayrollDeductionAndNotify($req, $this->user()->id, '2027-01');

        $sum = $this->total($req, '2027-01-01', '2027-01-31')
            + $this->total($req, '2027-02-01', '2027-02-28')
            + $this->total($req, '2027-03-01', '2027-03-31');
        $this->assertSame(0.0, $this->total($req, '2026-12-01', '2026-12-31'));
        $this->assertSame(1000.0, round($sum, 2));
        $this->assertSame(0.0, $this->total($req, '2027-04-01', '2027-04-30'));
    }

    public function test_open_discrepancy_blocks_finance_and_only_received_quantity_is_charged(): void
    {
        $req = $this->disbursed(3);
        $itemId = $req->items->first()->id;
        $reported = $this->flow->reportDiscrepancy($req, (int) $req->requester_id, 'short', [$itemId => 2], 'ขาด 1 ตัว');

        try {
            $this->flow->confirmPayrollDeductionAndNotify($reported, $this->user()->id, '2026-12');
            $blocked = false;
        } catch (InvalidArgumentException $e) {
            $blocked = true;
        }
        $this->assertTrue($blocked);

        $this->flow->confirmDiscrepancyCheck($reported, $this->user()->id, 'short', [$itemId => 2], 'ขาดจริง');
        $resolved = $this->flow->resolveDiscrepancy($reported, $this->user()->id, 'resolved');
        $this->flow->confirmReceipt($resolved, (int) $req->requester_id);
        $this->flow->confirmPayrollDeductionAndNotify($resolved, $this->user()->id, '2026-12');
        $this->assertSame(500.0, $this->total($req, '2026-12-01', '2026-12-31'));
    }

    public function test_late_receipt_moves_past_period_forward(): void
    {
        $req = $this->disbursed();
        $this->flow->confirmPayrollDeductionAndNotify($req, $this->user()->id, '2026-12');

        $this->travelTo('2027-01-05 10:00:00');
        $received = $this->flow->confirmReceipt($req, (int) $req->requester_id);
        $this->assertSame('2027-01', $received->payroll_period);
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
