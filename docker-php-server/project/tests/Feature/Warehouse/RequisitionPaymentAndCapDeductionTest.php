<?php

namespace Tests\Feature\Warehouse;

use App\Models\Attendance;
use App\Models\PayRoll;
use App\Models\ResignationForm;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\GuardPayrollGenerationService;
use App\Services\PayRollService;
use App\Services\ResignationFormService;
use App\Services\StockRequisitionE2eService;
use App\Services\StockRequisitionPayrollDeductionService;
use App\Services\Warehouse\StockRequisitionDeductionCapService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\Support\BuildsRequisitionScenarios;
use Tests\TestCase;

/** Feedback #27 */
class RequisitionPaymentAndCapDeductionTest extends TestCase
{
    use BuildsRequisitionScenarios;
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        // การออกเงินเดือนตั้งเวลาจำกัดไว้ ซึ่งจะตัดชุดทดสอบที่รันต่อในโปรเซสเดียวกัน
        set_time_limit(0);
        parent::tearDown();
    }

    /** ส่งจากมือถือ อนุมัติ จ่ายของ และผู้เบิกยืนยันรับ */
    private function received(User $guard, float $amount, string $payment = 'payroll_deduction'): StockRequisition
    {
        $item = $this->item('ชุด ' . uniqid(), 'personal', ['guard_deduct_price' => $amount]);
        $this->mobileSubmit($guard, [[$item, 1]], ['payment_method' => $payment])->assertOk();
        $flow = app(StockRequisitionE2eService::class);
        $req = $this->latestFor($guard);
        $flow->staffApprove($req, $this->staff('staff')->id);
        $req = $flow->headApprove($req->fresh(), $this->staff('head')->id);
        if ($req->status === 'pending_executive_approval') {
            $flow->executiveApprove($req->fresh(), $this->staff('executive')->id);
        }
        $flow->disburse($req->fresh(), $this->staff('staff')->id, null, 'office');

        return $flow->confirmReceipt($req->fresh(), $guard->id);
    }

    private function charged(User $guard, float $amount): StockRequisition
    {
        return app(StockRequisitionE2eService::class)
            ->confirmPayrollDeductionAndNotify($this->received($guard, $amount), $this->staff('finance')->id, now()->format('Y-m'));
    }

    /** @return array<string, float> */
    private function rows(StockRequisition $req): array
    {
        return $req->deductionSchedules()->get()->mapWithKeys(fn ($row) => [$row->scheduled_date->toDateString() => (float) $row->planned_amount])->all();
    }

    private function payroll(User $guard, string $from, string $to): PayRoll
    {
        Attendance::forceCreate(['guard_id' => $guard->id, 'date' => $from, 'start_time' => '08:00:00', 'end_time' => '20:00:00', 'generate_payroll' => 0, 'parent_id' => $this->owner->id]);
        app(GuardPayrollGenerationService::class)->generateForGuards($this->owner->id, [$guard->id], $from, $to, 'monthly', substr($from, 0, 7));

        return PayRoll::where('guard_id', $guard->id)->whereDate('start_date', $from)->firstOrFail();
    }

    private function deduction(User $guard, string $from, string $to): float
    {
        return app(StockRequisitionPayrollDeductionService::class)->totalForUserInPeriod($guard->id, $this->owner->id, $from, $to);
    }

    public function test_1500_baht_is_split_500_a_week_and_1000_a_month_through_real_payrolls(): void
    {
        $this->travelTo('2026-10-01 10:00:00');
        $guard = $this->person('security guard');
        $req = $this->charged($guard, 1500);
        $this->assertSame(['2026-10-01' => 500.0, '2026-10-05' => 500.0, '2026-11-01' => 500.0], $this->rows($req));

        $october = $this->payroll($guard, '2026-10-01', '2026-10-31');
        $november = $this->payroll($guard, '2026-11-01', '2026-11-30');
        $this->assertSame(1000.0, $october->getStockRequisitionDeductions()['total']);
        $this->assertSame(500.0, $november->getStockRequisitionDeductions()['total']);
        $this->assertSame([$october->id, $october->id, $november->id], $req->deductionSchedules()->pluck('payroll_id')->all());
        $this->assertSame(1500.0, (float) $req->deductionSchedules()->where('status', 'deducted')->sum('actual_deducted_amount'));

        // สลิปที่ซ้อนช่วงเดียวกันต้องไม่หักงวดเดิมซ้ำ
        $overlap = PayRoll::forceCreate(['parent_id' => $this->owner->id, 'guard_id' => $guard->id, 'payroll_id' => 9999, 'payroll_kind' => 'guard', 'date_type' => 'monthly', 'salary_month' => '2026-10', 'start_date' => '2026-10-01', 'end_date' => '2026-10-15', 'salary' => '0', 'status' => 'Unpaid']);
        $this->assertSame(0.0, $overlap->getStockRequisitionDeductions()['total']);

        // ลบสลิปที่ยังไม่จ่าย งวดกลับไปรอหัก แล้วออกใหม่หักยอดเดิม
        app(PayRollService::class)->deletePayrollWithLinkedRows($october);
        $this->assertSame([[null, 'scheduled'], [null, 'scheduled'], [$november->id, 'deducted']], $req->deductionSchedules()->get()->map(fn ($row) => [$row->payroll_id, $row->status])->all());
        $this->assertSame(1000.0, $this->deduction($guard, '2026-10-01', '2026-10-31'));
    }

    public function test_two_requisitions_share_the_same_caps(): void
    {
        $guard = $this->person('security guard');
        $this->travelTo('2026-10-01 10:00:00');
        $first = $this->charged($guard, 800);
        $this->travelTo('2026-10-03 10:00:00');
        $second = $this->charged($guard, 700);

        $this->assertSame(['2026-10-01' => 500.0, '2026-10-05' => 300.0], $this->rows($first));
        $this->assertSame(['2026-10-05' => 200.0, '2026-11-01' => 500.0], $this->rows($second));
        $this->assertSame(1000.0, $this->deduction($guard, '2026-10-01', '2026-10-31'));
        // เพดานนับรายคน คนอื่นเริ่มหักได้ทันที
        $this->assertSame('2026-10-03', array_key_first($this->rows($this->charged($this->person('security guard'), 400))));
    }

    public function test_caps_also_hold_for_the_26_to_25_pay_cycle(): void
    {
        $this->travelTo('2026-10-19 10:00:00');
        $guard = $this->person('security guard');
        $rows = $this->rows($this->charged($guard, 3000));
        $this->assertSame(['2026-10-19', '2026-10-26', '2026-11-02', '2026-11-26', '2026-12-01', '2026-12-26'], array_keys($rows));
        $this->assertSame([500.0], array_values(array_unique($rows)));
        foreach ([['2026-09-26', '2026-10-25'], ['2026-10-26', '2026-11-25'], ['2026-11-26', '2026-12-25'], ['2026-10-01', '2026-10-31'], ['2026-11-01', '2026-11-30'], ['2026-12-01', '2026-12-31']] as [$from, $to]) {
            $this->assertLessThanOrEqual(1000.0, $this->deduction($guard, $from, $to));
        }
    }

    public function test_first_day_moves_past_a_payroll_that_is_already_issued(): void
    {
        $this->travelTo('2026-10-08 10:00:00');
        $guard = $this->person('security guard');
        $this->payroll($guard, '2026-10-01', '2026-10-31');
        $rows = $this->rows($this->charged($guard, 400));
        $this->assertSame(['2026-11-01' => 400.0], $rows);
    }

    public function test_cash_requisition_is_paid_at_the_counter_and_never_deducted(): void
    {
        $this->travelTo('2026-10-01 10:00:00');
        $guard = $this->person('security guard');
        $req = $this->received($guard, 900, 'cash');
        $this->assertSame(['completed', 'cash', 'unpaid', 'not_charged'], [$req->status, $req->payment_method, $req->cash_payment_status, $req->payroll_deduction_status]);
        $this->assertSame(0, StockRequisition::whereKey($req->id)->awaitingFinancePayroll()->count());

        $pay = fn (User $by, $amount) => $this->actingAs($by)->post(route('stock-requisition.confirm-cash-payment', $req->id), ['cash_paid_amount' => $amount, 'cash_paid_at' => '2026-10-01', 'cash_receipt_no' => 'RC-1']);
        $pay($guard, 900)->assertForbidden();
        $pay($this->person('HR'), 900)->assertForbidden();
        $finance = $this->staff('finance');
        $pay($finance, 800)->assertSessionHas('error');
        $this->actingAs($finance)->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->assertSee('cash-payment-card', false);
        $pay($finance, 900)->assertSessionHas('success');
        $this->assertSame(['paid', 900.0, $finance->id, 'RC-1'], [$req->fresh()->cash_payment_status, (float) $req->fresh()->cash_paid_amount, (int) $req->fresh()->cash_received_by, $req->fresh()->cash_receipt_no]);
        $pay($finance, 900)->assertSessionHas('error');

        $this->assertSame(0.0, $this->payroll($guard, '2026-10-01', '2026-10-31')->getStockRequisitionDeductions()['total']);
        $this->assertSame(0, $req->deductionSchedules()->count());
    }

    public function test_requisition_from_before_the_upgrade_keeps_its_old_deduction(): void
    {
        $this->travelTo('2026-10-01 10:00:00');
        $guard = $this->person('security guard');
        $req = $this->charged($guard, 1500);
        $req->deductionSchedules()->delete();
        $this->assertSame(1500.0, $this->deduction($guard, '2026-10-01', '2026-10-31'));

        // ปรับเข้าเพดานได้ด้วยคำสั่งเมื่อยังไม่ออกสลิป
        $this->artisan('warehouse:generate-capped-schedules', ['--pending-only' => true, '--dry-run' => true])->assertSuccessful();
        $this->assertSame(1500.0, $this->deduction($guard, '2026-10-01', '2026-10-31'));
        $this->artisan('warehouse:generate-capped-schedules')->assertFailed();
        $this->artisan('warehouse:generate-capped-schedules', ['--pending-only' => true])->assertSuccessful();
        $this->assertSame(1000.0, $this->deduction($guard, '2026-10-01', '2026-10-31'));
    }

    public function test_company_can_change_the_caps_and_preview_does_not_save(): void
    {
        $this->travelTo('2026-10-01 10:00:00');
        \App\Models\GeneralSetting::updateOrCreate(['parent_id' => $this->owner->id], ['requisition_deduction_weekly_cap' => 300, 'requisition_deduction_monthly_cap' => 600]);
        $guard = $this->person('security guard');
        \Laravel\Sanctum\Sanctum::actingAs($guard);
        $data = $this->getJson('/api/stock-requisition/deduction-preview?amount=700')->assertOk()->json('data');
        $this->assertEquals([300, 300, 100], array_column($data['rows'], 'amount'));
        $this->assertSame(0, \App\Models\StockRequisitionDeductionSchedule::where('guard_user_id', $guard->id)->count());
        $this->assertSame(700.0, (float) app(StockRequisitionDeductionCapService::class)->previewSchedule($guard->id, $this->owner->id, 700, now())->sum('planned_amount'));
    }

    public function test_resignation_flags_the_balance_without_a_lump_sum_and_cash_closes_it(): void
    {
        $this->travelTo('2026-10-01 10:00:00');
        $guard = $this->person('security guard');
        $hr = $this->person('HR');
        $finance = $this->staff('finance');
        $req = $this->charged($guard, 1500);
        $this->payroll($guard, '2026-10-01', '2026-10-04');

        $service = app(ResignationFormService::class);
        $form = $service->createFromMobile(['title_prefix' => ResignationForm::PREFIX_MR, 'full_name' => $guard->name, 'form_date' => '2026-10-05', 'resign_effective_date' => '2026-10-31'], $guard);
        $this->assertNotNull($req->fresh()->resignation_balance_flagged_at);
        $alerts = fn (User $user) => UserNotification::where('user_id', $user->id)->where('severity', 'warn')->where('body', 'like', '%1,000.00%')->count();
        $this->assertSame([1, 1], [$alerts($hr), $alerts($finance)]);
        $service->update($form, ['full_name' => $guard->name]);
        $this->assertSame(1, $alerts($hr));

        // งวดสุดท้ายยังอยู่ใต้เพดาน
        $this->assertSame(500.0, $this->deduction($guard, '2026-10-05', '2026-10-31'));

        $settle = fn (array $extra = []) => $this->actingAs($finance)->post(route('stock-requisition.settle-remaining-cash', $req->id), $extra + ['cash_paid_amount' => 1000, 'cash_paid_at' => '2026-10-01']);
        $settle()->assertSessionHasErrors('cash_receipt_attachment');
        $settle(['cash_receipt_attachment' => UploadedFile::fake()->create('agreement.pdf', 20, 'application/pdf')])->assertSessionHas('success');
        $this->assertSame(['deducted', 'settled_cash', 'settled_cash'], $req->deductionSchedules()->pluck('status')->all());
        $this->assertSame(1000.0, (float) $req->fresh()->cash_paid_amount);
        $this->assertSame(0.0, $this->deduction($guard, '2026-10-05', '2026-12-31'));
        $this->actingAs($finance)->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->assertSee('ชำระเงินสดแล้ว');
    }
}
