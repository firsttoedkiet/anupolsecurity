<?php

namespace Tests\Feature;

use App\Models\MarketingWorkflowLog;
use App\Models\PersonnelRequest;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MarketingV24WorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private function ownerUser(): User
    {
        $owner = User::query()->where('type', 'owner')->first()
            ?? User::query()->where('type', 'super admin')->first();
        if (!$owner) {
            $this->markTestSkipped('No owner/super admin user in local DB.');
        }

        return $owner;
    }

    public function test_phase1_site_survey_op_patrol_review_and_return_loop(): void
    {
        if (!Schema::hasTable('marketing_workflow_logs') || !Schema::hasColumn('site_survey_infos', 'patrol_user_id')) {
            $this->markTestSkipped('v24 workflow migration has not been run.');
        }

        $owner = $this->ownerUser();
        $patrol = User::query()->where('type', 'Patrol')->where('parent_id', $owner->id)->first() ?? $owner;

        $this->actingAs($owner);
        $parentId = (int) parentId();

        $survey = SiteSurveyInfo::create([
            'parent_id' => $parentId,
            'survey_no' => 'SUR-V24-' . uniqid(),
            'establishment_name' => 'V24 Test Site',
            'location' => 'Bangkok Industrial Estate',
            'status' => SiteSurveyInfo::STATUS_REQUESTED,
        ]);

        // 1. OP assigns Patrol
        $this->post(route('marketing.workflow.survey.assign-patrol', $survey->id), [
            'patrol_user_id' => $patrol->id,
            'appointment_at' => Carbon::now()->addDay()->format('Y-m-d H:i'),
            'note' => 'ตรวจจุดทางเข้าหลัก',
        ])->assertRedirect();

        $survey->refresh();
        $this->assertSame(SiteSurveyInfo::STATUS_PATROL_ASSIGNED, $survey->status);
        $this->assertSame((int) $patrol->id, (int) $survey->patrol_user_id);
        $this->assertTrue(UserNotification::where('type', 'survey_assigned_patrol')->where('related_id', $survey->id)->exists());

        // 2. Only the assigned patrol can accept & submit results
        if ((int) $patrol->id !== (int) $owner->id) {
            $this->post(route('marketing.workflow.survey.patrol-accept', $survey->id))->assertForbidden();
            $this->post(route('marketing.workflow.survey.patrol-submit', $survey->id))->assertForbidden();
            $this->post(route('site-survey-info.submit-result', $survey->id), ['guard_headcount' => 9])->assertForbidden();
        }
        $this->actingAs($patrol);
        $this->post(route('marketing.workflow.survey.patrol-accept', $survey->id))->assertRedirect();
        $survey->refresh();
        $this->assertSame(SiteSurveyInfo::STATUS_IN_PROGRESS, $survey->status);

        $this->post(route('marketing.workflow.survey.patrol-submit', $survey->id), [
            'guard_headcount' => 6,
            'shift_info' => 'กลางวัน 3 / กลางคืน 3',
            'equipment_notes' => 'วิทยุสื่อสาร 4, เสื้อจราจร 4',
            'special_points' => 'จุดจราจร 1 จุด',
            'latitude' => 13.7563,
            'longitude' => 100.5018,
        ])->assertRedirect();

        $survey->refresh();
        $this->assertSame(SiteSurveyInfo::STATUS_PATROL_COMPLETED, $survey->status);
        $this->assertSame(6, (int) $survey->guard_headcount);
        $this->assertTrue(UserNotification::where('type', 'survey_patrol_submitted')->where('related_id', $survey->id)->exists());

        $this->actingAs($owner);
        // 3. OP returns (incomplete) to Patrol with note
        $this->post(route('marketing.workflow.survey.op-review', $survey->id), [
            'decision' => 'return',
            'op_review_note' => 'ขาดจำนวนไฟฉาย',
        ])->assertRedirect();

        $survey->refresh();
        $this->assertSame(SiteSurveyInfo::STATUS_PATROL_RETURNED, $survey->status);
        $this->assertSame('rejected', $survey->op_review_status);
        $this->assertTrue(UserNotification::where('type', 'survey_op_returned')->where('related_id', $survey->id)->exists());

        // ส่งกลับแล้วต้องให้สายตรวจส่งผลใหม่ก่อนจึงอนุมัติได้
        $this->post(route('marketing.workflow.survey.op-review', $survey->id), ['decision' => 'approve'])->assertSessionHas('error');
        $this->assertSame(SiteSurveyInfo::STATUS_PATROL_RETURNED, $survey->fresh()->status);
        $this->actingAs($patrol);
        $this->post(route('marketing.workflow.survey.patrol-accept', $survey->id))->assertRedirect();
        $this->post(route('marketing.workflow.survey.patrol-submit', $survey->id), ['guard_headcount' => 6, 'shift_info' => 'กลางวัน 3 / กลางคืน 3'])->assertRedirect();
        $this->actingAs($owner);

        // 4. OP approves (complete) -> sends to Marketing
        $this->post(route('marketing.workflow.survey.op-review', $survey->id), [
            'decision' => 'approve',
            'op_review_note' => 'ข้อมูลครบถ้วนแล้ว',
        ])->assertRedirect();

        $survey->refresh();
        $this->assertSame(SiteSurveyInfo::STATUS_RETURNED, $survey->status);
        $this->assertSame('approved', $survey->op_review_status);
        $this->assertTrue(UserNotification::where('type', 'survey_op_approved')->where('related_id', $survey->id)->exists());
        $this->assertGreaterThanOrEqual(4, MarketingWorkflowLog::forSubject('site_survey', $survey->id)->count());
    }

    public function test_phase2_3_4_quotation_contract_executive_loop_and_three_way_handoff(): void
    {
        if (!Schema::hasTable('marketing_workflow_logs') || !Schema::hasColumn('quotations', 'approval_status')) {
            $this->markTestSkipped('v24 workflow migration has not been run.');
        }

        $owner = $this->ownerUser();
        $this->actingAs($owner);
        $parentId = (int) parentId();

        $survey = SiteSurveyInfo::create([
            'parent_id' => $parentId,
            'survey_no' => 'SUR-FLOW-' . uniqid(),
            'establishment_name' => 'Flow Factory Co.',
            'location' => 'Rayong Site A',
            'guard_headcount' => 4,
            'shift_info' => 'กลางวัน 2 / กลางคืน 2',
            'equipment_notes' => 'วิทยุสื่อสาร 4 เครื่อง, ไฟฉาย 2 กระบอก',
            'status' => SiteSurveyInfo::STATUS_RETURNED,
        ]);

        $quotation = Quotation::create([
            'parent_id' => $parentId,
            'quotation_prefix_id' => 'QT-V24-' . uniqid(),
            'client_id' => 0,
            'site_survey_info_id' => $survey->id,
            'quotation_date' => Carbon::today()->toDateString(),
            'customer_name' => 'Flow Factory Co., Ltd.',
            'office_address' => '123 Rayong Rd',
            'work_location' => 'Rayong Site A',
            'contact_person' => 'Khun Somchai',
            'vat_included' => true,
            'approval_status' => 'draft',
            'customer_status' => 'pending',
            'revision_no' => 1,
        ]);

        QuotationItem::create([
            'quotation_id' => $quotation->id,
            'position' => 'รปภ.',
            'day_shift_count' => 2,
            'night_shift_count' => 2,
            'total_count' => 4,
            'price_per_person' => 18500,
            'price_per_month' => 74000,
        ]);

        // Phase 2: Submit -> Executive Reject -> Re-submit -> Executive Approve -> Customer Reject (notifies Exec) -> Customer Accept
        $this->post(route('marketing.workflow.quotation.submit-mk-manager', $quotation->id))->assertRedirect();
        $this->post(route('marketing.workflow.quotation.mk-manager-review', $quotation->id), ['decision' => 'approve'])->assertRedirect();
        $this->assertSame('pending_executive', $quotation->fresh()->approval_status);

        $this->post(route('marketing.workflow.quotation.executive-review', $quotation->id), [
            'decision' => 'reject',
            'executive_note' => 'ราคาต่ำเกินไป กรุณาปรับใหม่',
        ])->assertRedirect();
        $this->assertSame('executive_rejected', $quotation->fresh()->approval_status);
        $this->assertSame(2, (int) $quotation->fresh()->revision_no);

        // Resubmission must go through the marketing manager again
        $this->post(route('marketing.workflow.quotation.submit-executive', $quotation->id))->assertSessionHas('error');
        $this->assertSame('executive_rejected', $quotation->fresh()->approval_status);
        $this->post(route('marketing.workflow.quotation.submit-mk-manager', $quotation->id))->assertRedirect();
        $this->post(route('marketing.workflow.quotation.mk-manager-review', $quotation->id), ['decision' => 'approve'])->assertRedirect();

        $this->post(route('marketing.workflow.quotation.executive-review', $quotation->id), [
            'decision' => 'approve',
            'executive_note' => 'อนุมัติตามปรับปรุง',
        ])->assertRedirect();
        $this->assertSame('approved', $quotation->fresh()->approval_status);

        $this->post(route('marketing.workflow.quotation.customer-response', $quotation->id), [
            'decision' => 'rejected',
            'customer_rejection_reason' => 'ลูกค้าขอต่อรองราคาเพิ่ม',
            'needs_resurvey' => 0,
        ])->assertRedirect();
        $this->assertTrue(UserNotification::where('type', 'quotation_customer_rejected')->where('related_id', $quotation->id)->exists());

        $this->post(route('marketing.workflow.quotation.customer-response', $quotation->id), [
            'decision' => 'accepted',
        ])->assertRedirect();
        $this->assertSame('accepted', $quotation->fresh()->customer_status);

        // Phase 3: 1-Click Create Contract from Quotation -> Executive Approve -> Send -> Client Signed
        $this->post(route('marketing.workflow.quotation.create-contract', $quotation->id))->assertRedirect();
        $contract = SecurityEmploymentContract::where('quotation_id', $quotation->id)->first();
        $this->assertNotNull($contract);
        $this->assertSame(4, (int) $contract->guard_count);
        $this->assertEquals(74000.00, (float) $contract->subtotal_amount);

        $this->post(route('marketing.workflow.contract.submit-mk-manager', $contract->id))->assertRedirect();
        $this->post(route('marketing.workflow.contract.mk-manager-review', $contract->id), ['decision' => 'approve'])->assertRedirect();
        $this->assertSame('pending_executive', $contract->fresh()->executive_approval_status);

        // TOR SYS-02: the contract maker ($owner) cannot approve it themselves,
        // so the executive step runs as a separate executive user in the tenant.
        $executive = User::query()->where('parent_id', $parentId)->where('type', 'ceo')->first()
            ?? User::create([
                'name' => 'V24 Test CEO',
                'email' => 'v24_ceo_' . $parentId . '@example.test',
                'password' => bcrypt('secret123'),
                'type' => 'ceo',
                'parent_id' => $parentId,
                'lang' => 'thai',
                'is_active' => 1,
            ]);
        $this->actingAs($executive);

        $this->post(route('marketing.workflow.contract.executive-review', $contract->id), [
            'decision' => 'approve',
            'executive_note' => 'อนุมัติสัญญา',
        ])->assertRedirect();
        $this->assertSame('approved', $contract->fresh()->executive_approval_status);

        $this->actingAs($owner);
        $this->post(route('marketing.workflow.contract.send-to-client', $contract->id))->assertRedirect();
        $this->assertSame('sent_to_client', $contract->fresh()->customer_sign_status);

        $this->post(route('marketing.workflow.contract.customer-sign', $contract->id), [
            'decision' => 'signed',
        ])->assertSessionHasErrors('signed_attachment');
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->post(route('marketing.workflow.contract.customer-sign', $contract->id), [
            'decision' => 'signed',
            'signed_attachment' => \Illuminate\Http\UploadedFile::fake()->create('signed.pdf', 20, 'application/pdf'),
        ])->assertRedirect();
        $contract->refresh();
        $this->assertSame('signed', $contract->customer_sign_status);
        $this->assertSame(SecurityEmploymentContract::STATUS_PUBLISHED, $contract->status);
        $this->assertTrue(UserNotification::where('type', 'contract_signed_finance')->where('related_id', $contract->id)->exists());
        $this->assertTrue(UserNotification::where('type', 'contract_signed_operations')->where('related_id', $contract->id)->exists());

        // Phase 4: 3-Way Post-Signing Handoff (Billing -> Finance, PR -> HR, Equipment -> Warehouse)
        $this->post(route('marketing.workflow.contract.handoff-billing', $contract->id))->assertRedirect();
        $this->assertTrue(UserNotification::where('type', 'marketing_billing_handoff')->where('related_id', $contract->id)->exists());

        $this->post(route('marketing.workflow.contract.handoff-hr', $contract->id))->assertRedirect();
        $pr = PersonnelRequest::where('security_employment_contract_id', $contract->id)->first();
        $this->assertNotNull($pr);
        $this->assertSame((int) $survey->id, (int) $pr->site_survey_info_id);
        $this->assertTrue(UserNotification::where('type', 'op_pr_sent_hr')->where('related_id', $pr->id)->exists());

        $sampleStock = \App\Models\StockItem::where('parent_id', $parentId)->whereNotNull('warehouse_id')->first();
        $equPayload = $sampleStock ? [
            'warehouse_id' => $sampleStock->warehouse_id,
            'items' => [
                ['stock_item_id' => $sampleStock->id, 'quantity' => 2, 'unit' => 'ชิ้น', 'remark' => 'เปิดหน่วยงานใหม่'],
            ],
        ] : [];

        $this->post(route('marketing.workflow.contract.handoff-equipment', $contract->id), $equPayload)->assertRedirect();
        $equ = StockRequisition::where('security_employment_contract_id', $contract->id)->first();
        $this->assertNotNull($equ);
        $this->assertSame((int) $survey->id, (int) $equ->site_survey_info_id);
        $this->assertSame('new_unit', (string) $equ->purpose);
        $this->assertSame(['no_charge', false], [$equ->billing_type, (bool) $equ->is_payroll_deductible]);
        if ($sampleStock) {
            $this->assertSame((int) $sampleStock->warehouse_id, (int) $equ->warehouse_id);
            $this->assertTrue(\App\Models\StockRequisitionItem::where('stock_requisition_id', $equ->id)->where('stock_item_id', $sampleStock->id)->exists());
        }
        $this->assertTrue(UserNotification::where('type', 'op_equipment_sent_wh')->where('related_id', $equ->id)->exists());

        // Verify consolidated v24 pages (no duplicate create forms: redirect cleanly to legacy full forms)
        $this->get(route('marketing.v24.workspace'))->assertOk();
        $this->get(route('marketing.v24.survey.create'))->assertRedirect(route('site-survey-info.create'));
        $this->get(route('marketing.v24.survey.show', $survey->id))->assertOk();
        $this->get(route('operations.v24.surveys.index'))->assertOk();
        $this->get(route('operations.v24.surveys.show', $survey->id))->assertOk();
        $this->get(route('marketing.v24.patrol.survey', $survey->id))->assertOk();
        $this->get(route('marketing.v24.quotation.create', ['survey' => $survey->id]))->assertRedirect(route('quotation.create', ['survey' => $survey->id]));
        $this->get(route('marketing.v24.quotation.show', $quotation->id))->assertOk();
        $this->get(route('marketing.v24.contract.show', $contract->id))->assertOk();
        $this->get(route('marketing.v24.contract.work.billing', $contract->id))->assertRedirect(route('invoice-new.batch-create', ['contract' => $contract->id]));
        $this->get(route('marketing.v24.contract.work.manpower', $contract->id))->assertRedirect(route('personnel-request.show', $pr->id));
        $this->get(route('marketing.v24.contract.work.equipment', $contract->id))->assertOk();
    }
}
