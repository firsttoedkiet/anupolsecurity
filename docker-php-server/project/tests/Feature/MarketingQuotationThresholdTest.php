<?php

namespace Tests\Feature;

use App\Models\UserNotification;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsMarketingDocuments;
use Tests\TestCase;

/** ข้อ #15: วงเงินอนุมัติใบเสนอราคา */
class MarketingQuotationThresholdTest extends TestCase
{
    use BuildsMarketingDocuments, DatabaseTransactions;

    public function test_manager_finishes_a_quotation_within_the_limit(): void
    {
        $this->setting('marketing_quotation_executive_threshold', '100000');
        $manager = $this->person('Marketing Manager');
        $ceo = $this->person('CEO');
        $quotation = $this->quotation(50000, ['approval_status' => 'pending_mk_manager', 'executive_reviewed_by' => $ceo->id, 'executive_reviewed_at' => now()]);

        $this->actingAs($manager)->get(route('marketing.v24.quotation.show', $quotation->id))->assertOk()
            ->assertSee('อนุมัติใบเสนอราคา (ภายในวงเงิน)')->assertSee('ข้ามขั้น (อยู่ในวงเงิน)')->assertDontSee('ส่งต่อผู้บริหารอนุมัติ');
        $this->post(route('marketing.workflow.quotation.mk-manager-review', $quotation->id), ['decision' => 'approve'])->assertSessionHas('success');

        $quotation->refresh();
        $this->assertSame(['approved', (int) $manager->id, null], [$quotation->approval_status, (int) $quotation->mk_manager_reviewed_by, $quotation->executive_reviewed_by]);
        $log = DB::table('marketing_workflow_logs')->where('subject_type', 'quotation')->where('subject_id', $quotation->id)->sole();
        $this->assertSame('mk_manager_approve_within_threshold', $log->action);
        $this->assertStringContainsString('ยอดรวม ฿53,500.00 ไม่เกินวงเงิน ฿100,000.00', $log->note);
        $this->assertTrue($this->notified('Marketing', 'quotation_approved_within_threshold', $quotation->id)->exists());
        $this->assertFalse($this->notified('CEO', 'quotation_pending_executive', $quotation->id)->exists());
        $html = $this->pdfHtml($quotation);
        $this->assertStringContainsString($manager->name, $html);
        $this->assertStringNotContainsString($ceo->name, $html);
    }

    public function test_amount_over_the_limit_or_no_limit_goes_to_the_executive(): void
    {
        $manager = $this->person('Marketing Manager');
        $approve = function (float $monthly) use ($manager) {
            $quotation = $this->quotation($monthly, ['approval_status' => 'pending_mk_manager']);
            $this->actingAs($manager)->post(route('marketing.workflow.quotation.mk-manager-review', $quotation->id), ['decision' => 'approve'])->assertSessionHas('success');

            return $quotation->fresh()->approval_status;
        };
        // ไม่ตั้งวงเงิน = ส่งผู้บริหารทุกใบเหมือนเดิม
        $this->assertSame('pending_executive', $approve(100));
        $this->setting('marketing_quotation_executive_threshold', '107000');
        // เท่ากับวงเงินพอดียังจบได้ เกินหนึ่งบาทต้องส่งต่อ
        $this->assertSame('approved', $approve(100000));
        $this->assertSame('pending_executive', $approve(100001));
        $this->assertSame(2, UserNotification::where('parent_id', $this->owner->id)->where('role_name', 'CEO')->where('type', 'quotation_pending_executive')->count());
    }

    public function test_manager_shortcut_uses_the_same_limit(): void
    {
        $this->setting('marketing_quotation_executive_threshold', '100000');
        $manager = $this->person('Marketing Manager', ['show quotation']);
        $small = $this->quotation(50000);
        $large = $this->quotation(150000);
        foreach ([$small, $large] as $quotation) {
            $this->actingAs($manager)->post(route('marketing.workflow.quotation.submit-mk-manager', $quotation->id), ['direct_to_executive' => 1])->assertSessionHas('success');
        }
        $this->assertSame(['approved', 'pending_executive'], [$small->fresh()->approval_status, $large->fresh()->approval_status]);
        $this->get(route('marketing.v24.quotation.show', $large->id))->assertOk()->assertSee('ยอดรวม ฿160,500.00 เกินวงเงิน ฿100,000.00');
    }

    public function test_approval_inbox_uses_the_same_limit(): void
    {
        $this->setting('marketing_quotation_executive_threshold', '100000');
        $manager = $this->person('Marketing Manager');
        $status = [];
        foreach ([50000, 150000] as $monthly) {
            $this->actingAs($this->owner);
            $quotation = $this->quotation($monthly, ['approval_status' => 'pending_mk_manager']);
            $this->actingAs($manager);
            ApprovalService::decide($manager, 'quotation', encrypt($quotation->id), 'approve', null);
            $status[] = [$quotation->fresh()->approval_status, (int) $quotation->fresh()->mk_manager_reviewed_by, $this->logged('quotation', $quotation->id)];
        }
        $this->assertSame([
            ['approved', $manager->id, ['mk_manager_approve_within_threshold']],
            ['pending_executive', $manager->id, ['mk_manager_approve']],
        ], $status);
    }

    public function test_only_executives_and_setting_admins_change_the_limit(): void
    {
        $form = ['marketing_stale_deal_days' => 10, 'marketing_event_reminder_days' => 45, 'marketing_quotation_executive_threshold' => '100000'];
        $manager = $this->person('Marketing Manager', ['manage marketing pipeline']);
        $this->actingAs($manager)->post(route('setting.marketing'), $form)->assertSessionHas('error');
        $this->assertSame(0.0, marketingQuotationExecutiveThreshold($this->owner->id));
        $this->actingAs($manager)->post(route('setting.marketing'), ['marketing_stale_deal_days' => 10])->assertSessionHas('success');

        $this->actingAs($this->person('CEO'))->post(route('setting.marketing'), $form + [
            'quotation_complete_stamp_image' => UploadedFile::fake()->image('stamp.png', 50, 50),
        ])->assertSessionHas('success');
        $this->assertSame([100000.0, 45], [marketingQuotationExecutiveThreshold($this->owner->id), marketingEventReminderDays($this->owner->id)]);
        $this->assertStringStartsWith('upload/stamps/', settings()['quotation_complete_stamp_image']);
        $this->post(route('setting.marketing'), ['marketing_quotation_executive_threshold' => '-1'] + $form)->assertSessionHas('error');
    }
}
