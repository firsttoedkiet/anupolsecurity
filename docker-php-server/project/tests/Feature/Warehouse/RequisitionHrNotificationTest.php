<?php

namespace Tests\Feature\Warehouse;

use App\Models\GeneralSetting;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\StockRequisitionE2eService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\BuildsRequisitionScenarios;
use Tests\TestCase;

/** Feedback #28 */
class RequisitionHrNotificationTest extends TestCase
{
    use BuildsRequisitionScenarios;
    use DatabaseTransactions;

    private function alerts(User $user, StockRequisition $req)
    {
        return UserNotification::where('user_id', $user->id)->where('related_id', $req->id)->orderBy('id')->get();
    }

    private function submitted(): array
    {
        $guard = $this->person('security guard');
        $this->mobileSubmit($guard, [[$this->item('เสื้อ', 'personal'), 2]], ['payment_method' => 'cash'])->assertOk();

        return [$guard, $this->latestFor($guard)];
    }

    public function test_mobile_submit_notifies_every_hr_of_the_company_once(): void
    {
        $hr = $this->person('employee', [], null, 'HR');
        $testHr = $this->person('Test - HR2');
        $foreign = $this->person('HR', [], $this->person('owner', [], 0)->id);
        $sales = $this->person('Marketing');
        [$guard, $req] = $this->submitted();

        foreach ([$hr, $testHr] as $user) {
            $alerts = $this->alerts($user, $req);
            $this->assertCount(1, $alerts);
            $this->assertStringContainsString('ใบเบิกพนักงานใหม่: ' . $req->requisition_no, $alerts[0]->title);
            $this->assertStringContainsString('500.00 บาท (ชำระเงินสด)', $alerts[0]->body);
            $this->assertStringContainsString('/stock-requisition/', $alerts[0]->action_url);
            $this->actingAs($user)->get($alerts[0]->action_url)->assertOk()->assertSee($req->requisition_no);
        }
        $this->assertCount(0, $this->alerts($foreign, $req));
        $this->assertCount(0, $this->alerts($sales, $req));
        $this->actingAs($foreign)->get(route('stock-requisition.show', encrypt($req->id)))->assertNotFound();

        // ส่งใหม่หลังไม่อนุมัติ ใช้หัวข้อคนละแบบ
        app(StockRequisitionE2eService::class)->reject($req, $this->staff('staff')->id, 'ไซซ์ผิด');
        \Laravel\Sanctum\Sanctum::actingAs($guard);
        $this->postJson("/api/stock-requisition/{$req->id}/resubmit", ['purpose' => 'operational'] + $this->lines([[$req->items->first()->stockItem, 1]]))->assertOk();
        $this->assertStringContainsString('แก้ไขใหม่', $this->alerts($hr, $req)->last()->title);
    }

    public function test_web_submit_notifies_hr(): void
    {
        $hr = $this->person('HR');
        $staff = $this->person('employee');
        $this->actingAs($staff)->post(route('stock-requisition.store'), $this->webForm($staff, [[$this->item('เสื้อ', 'personal'), 1]]));
        $this->assertCount(1, $this->alerts($hr, $this->latestFor($staff)));
    }

    public function test_hr_reads_everything_but_cannot_approve_issue_or_edit(): void
    {
        $hr = $this->person('HR');
        [, $req] = $this->submitted();
        $this->actingAs($hr);
        $this->get(route('stock-requisition.index'))->assertOk()->assertSee($req->requisition_no);
        $this->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->assertSee('hr-review', false)->assertDontSee('approveReqModal', false);
        $this->post(route('stock-requisition.staff-approve', $req->id))->assertForbidden();
        $this->post(route('stock-requisition.head-approve', $req->id))->assertForbidden();
        $this->post(route('stock-requisition.disburse', encrypt($req->id)))->assertForbidden();
        $this->get(route('stock-requisition.edit', encrypt($req->id)))->assertRedirect();
        $this->assertSame('submitted', $req->fresh()->status);
    }

    public function test_hr_records_a_review(): void
    {
        $hr = $this->person('HR');
        [$guard, $req] = $this->submitted();
        $review = fn (User $user, string $status, ?string $note = null) => $this->actingAs($user)->post(route('stock-requisition.hr-review', $req->id), ['hr_review_status' => $status, 'hr_review_note' => $note]);
        $review($guard, 'acknowledged')->assertForbidden();
        $review($hr, 'acknowledged')->assertSessionHas('success');
        $this->assertSame(['acknowledged', $hr->id], [$req->fresh()->hr_review_status, (int) $req->fresh()->hr_reviewed_by]);
        $review($hr, 'flagged')->assertSessionHas('error');
        $review($hr, 'flagged', 'เบิกซ้ำกับเดือนก่อน')->assertSessionHas('success');
        $this->assertSame('เบิกซ้ำกับเดือนก่อน', $req->fresh()->hr_review_note);
        $listed = fn (string $status) => $this->get(route('stock-requisition.index', ['hr_review_status' => $status]))->assertOk()->viewData('requisitions')->pluck('id')->all();
        $this->assertSame([$req->id], $listed('flagged'));
        $this->assertSame([], $listed('acknowledged'));
        $this->assertSame([], $listed('none'));
    }

    public function test_hr_is_warned_when_the_employee_reports_a_problem(): void
    {
        $hr = $this->person('HR');
        [$guard, $req] = $this->submitted();
        $req->forceFill(['status' => 'disbursed', 'disbursed_at' => now(), 'disbursed_by' => $this->staff('staff')->id])->save();
        $line = $req->items->first();
        $line->update(['disbursed_qty' => 2]);
        app(StockRequisitionE2eService::class)->reportDiscrepancy($req->fresh(), $guard->id, 'short', [$line->id => 1], 'ขาด 1 ตัว');
        $this->assertSame('warn', $this->alerts($hr, $req)->last()->severity);
    }

    public function test_setting_turns_off_only_site_requisitions(): void
    {
        $hr = $this->person('HR');
        $op = $this->person('Operations', ['create stock requisition']);
        $contract = $this->contract();
        $site = function () use ($op, $contract) {
            $this->actingAs($op)->post(route('stock-requisition.store'), $this->webForm($op, [[$this->item('กรวย', 'site'), 1]], ['requisition_scope' => 'site', 'security_employment_contract_id' => $contract->id]));

            return $this->latestFor($op);
        };
        $this->assertStringContainsString('ใบเบิกอุปกรณ์หน้างานใหม่', $this->alerts($hr, $site())->first()->title);

        $admin = $this->person('manager', ['manage general settings']);
        $this->actingAs($admin)->post(route('setting.warehouse'), ['notify_hr_on_site_requisition' => 0, 'requisition_deduction_weekly_cap' => 400])->assertSessionHas('success');
        $this->assertFalse((bool) GeneralSetting::where('parent_id', $this->owner->id)->value('notify_hr_on_site_requisition'));
        $this->assertCount(0, $this->alerts($hr, $site()));
        $this->assertCount(1, $this->alerts($hr, $this->submitted()[1]));
    }
}
