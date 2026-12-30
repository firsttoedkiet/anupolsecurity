<?php

namespace Tests\Feature;

use App\Models\PersonnelRequest;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MarketingMultiRoleE2ETest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // QA fixture users for the 7-role flow (rolled back with the test)
        $this->seed(\Database\Seeders\MarketingWorkflowTestUsersSeeder::class);
    }

    private function mustFindUser(string $email): User
    {
        $u = User::where('email', $email)->first();
        if (!$u) {
            $this->markTestSkipped("Seed user {$email} not found. Run MarketingWorkflowTestUsersSeeder first.");
        }

        return $u;
    }

    public function test_full_7_role_drawio_workflow_end_to_end(): void
    {
        $mk = $this->mustFindUser('test.mk@anupol.local');
        $mkManager = $this->mustFindUser('test.mk_manager@anupol.local');
        $op = $this->mustFindUser('test.op@anupol.local');
        $patrol = $this->mustFindUser('test.patrol@anupol.local');
        $ceo = $this->mustFindUser('test.ceo@anupol.local');
        $finance = $this->mustFindUser('test.finance@anupol.local');
        $wh = $this->mustFindUser('test.wh@anupol.local');
        $hr = $this->mustFindUser('test.hr@anupol.local');

        $notifSvc = app(UserNotificationService::class);

        // =====================================================================
        // 1. MARKETING (MK): Create Survey & verify Marketing view hides OP form
        // =====================================================================
        $this->actingAs($mk);
        $parentId = (int) parentId();

        $this->get(route('marketing.v24.workspace'))->assertOk();
        $this->get(route('site-survey-info.create'))->assertOk();

        $survey = SiteSurveyInfo::create([
            'parent_id' => $parentId,
            'survey_no' => 'SUR-E2E7-' . uniqid(),
            'establishment_name' => 'บริษัท ทดสอบ 7 บทบาท จำกัด',
            'establishment_type' => 'โรงงาน',
            'location' => 'นิคมอุตสาหกรรมอมตะซิตี้ ชลบุรี',
            'employer_representative' => 'คุณวิชัย ทดสอบ',
            'contact_phone' => '0812345678',
            'status' => SiteSurveyInfo::STATUS_REQUESTED,
            'requested_by' => $mk->id,
        ]);

        // MK view must render HTTP 200 and must NOT contain OP's "มอบหมายสายตรวจ" submit button
        $mkSurveyResp = $this->get(route('marketing.v24.survey.show', $survey->id))->assertOk();
        $mkSurveyResp->assertDontSee('name="patrol_user_id"', false);

        // =====================================================================
        // 2. OPERATIONS (OP): Open OP Survey Queue & Assign Patrol
        // =====================================================================
        $this->actingAs($op);
        $this->get(route('operations.v24.surveys.index'))->assertOk();
        $this->get(route('operations.v24.surveys.show', $survey->id))->assertOk()->assertSee('name="patrol_user_id"', false);

        $this->post(route('marketing.workflow.survey.assign-patrol', $survey->id), [
            'patrol_user_id' => $patrol->id,
            'appointment_at' => Carbon::now()->addDay()->format('Y-m-d H:i'),
            'note' => 'ตรวจสอบจุดเข้า-ออกหลักและอุปกรณ์',
        ])->assertRedirect();

        $this->assertSame(SiteSurveyInfo::STATUS_PATROL_ASSIGNED, $survey->fresh()->status);

        // =====================================================================
        // 3. PATROL: Sees notification, opens Patrol Inbox & Form, submits results
        // =====================================================================
        $this->actingAs($patrol);
        $this->assertGreaterThan(0, $notifSvc->unreadCountForUser($patrol));
        $this->get(route('marketing.workflow.patrol.inbox'))->assertOk();
        $this->get(route('marketing.v24.patrol.survey', $survey->id))->assertOk();

        $this->post(route('marketing.workflow.survey.patrol-accept', $survey->id))->assertRedirect();
        $this->assertSame(SiteSurveyInfo::STATUS_IN_PROGRESS, $survey->fresh()->status);

        $sampleStock = StockItem::where('parent_id', $parentId)->whereNotNull('warehouse_id')->first();
        $patrolPayload = [
            'guard_headcount' => 4,
            'shift_info' => 'กลางวัน 2 / กลางคืน 2',
            'special_points' => 'จุดจราจร 1 จุด',
            'equipment_notes' => 'วิทยุสื่อสาร 4 เครื่อง, เสื้อจราจร 4 ตัว',
            'latitude' => 13.4270,
            'longitude' => 101.0050,
        ];
        if ($sampleStock) {
            $patrolPayload['equipment_items'] = [
                ['stock_item_id' => $sampleStock->id, 'quantity' => 4, 'unit' => 'ชิ้น'],
            ];
        }

        $this->post(route('marketing.workflow.survey.patrol-submit', $survey->id), $patrolPayload)->assertRedirect();
        $this->assertSame(SiteSurveyInfo::STATUS_PATROL_COMPLETED, $survey->fresh()->status);

        // =====================================================================
        // 4. OPERATIONS (OP): Return loop -> Patrol Resubmit -> OP Approve
        // =====================================================================
        $this->actingAs($op);
        $this->post(route('marketing.workflow.survey.op-review', $survey->id), [
            'decision' => 'return',
            'op_review_note' => 'กรุณาระบุไฟฉายเพิ่มเติม',
        ])->assertRedirect();
        $this->assertSame(SiteSurveyInfo::STATUS_PATROL_RETURNED, $survey->fresh()->status);

        $this->actingAs($patrol);
        $this->post(route('marketing.workflow.survey.patrol-accept', $survey->id))->assertRedirect();
        $patrolPayload['equipment_notes'] = 'วิทยุสื่อสาร 4 เครื่อง, เสื้อจราจร 4 ตัว, ไฟฉาย 2 กระบอก';
        $this->post(route('marketing.workflow.survey.patrol-submit', $survey->id), $patrolPayload)->assertRedirect();

        $this->actingAs($op);
        $this->post(route('marketing.workflow.survey.op-review', $survey->id), [
            'decision' => 'approve',
            'op_review_note' => 'ครบถ้วนพร้อมส่งการตลาด',
        ])->assertRedirect();
        $this->assertSame(SiteSurveyInfo::STATUS_RETURNED, $survey->fresh()->status);

        // =====================================================================
        // 5. MARKETING (MK): Create Quotation from Survey & Submit to CEO
        // =====================================================================
        $this->actingAs($mk);
        $this->get(route('quotation.create', ['survey' => $survey->id]))->assertOk()->assertSee($survey->survey_no);

        $quotation = Quotation::create([
            'parent_id' => $parentId,
            'quotation_prefix_id' => 'QT-' . substr(uniqid(), -8),
            'client_id' => 0,
            'site_survey_info_id' => $survey->id,
            'quotation_date' => Carbon::today()->toDateString(),
            'customer_name' => 'บริษัท ทดสอบ 7 บทบาท จำกัด',
            'office_address' => 'ชลบุรี',
            'work_location' => $survey->location,
            'contact_person' => 'คุณวิชัย ทดสอบ',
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

        $this->post(route('marketing.workflow.quotation.submit-mk-manager', $quotation->id))->assertRedirect();
        $this->actingAs($mkManager);
        $this->post(route('marketing.workflow.quotation.mk-manager-review', $quotation->id), ['decision' => 'approve'])->assertRedirect();
        $this->actingAs($mk);
        $this->assertSame('pending_executive', $quotation->fresh()->approval_status);

        // Security check: MK cannot self-approve as Executive!
        $this->post(route('marketing.workflow.quotation.executive-review', $quotation->id), [
            'decision' => 'approve',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame('pending_executive', $quotation->fresh()->approval_status);

        // =====================================================================
        // 6. EXECUTIVE (CEO): Reject -> MK Resubmit -> CEO Approve
        // =====================================================================
        $this->actingAs($ceo);
        $this->get(route('marketing.v24.quotation.show', $quotation->id))->assertOk();
        $this->post(route('marketing.workflow.quotation.executive-review', $quotation->id), [
            'decision' => 'reject',
            'executive_note' => 'ปรับเงื่อนไขยืนราคาเป็น 30 วัน',
        ])->assertRedirect();
        $this->assertSame('executive_rejected', $quotation->fresh()->approval_status);
        $this->assertSame(2, (int) $quotation->fresh()->revision_no);

        $this->actingAs($mk);
        $this->post(route('marketing.workflow.quotation.submit-mk-manager', $quotation->id))->assertRedirect();
        $this->actingAs($mkManager);
        $this->post(route('marketing.workflow.quotation.mk-manager-review', $quotation->id), ['decision' => 'approve'])->assertRedirect();
        $this->actingAs($mk);

        $this->actingAs($ceo);
        $this->post(route('marketing.workflow.quotation.executive-review', $quotation->id), [
            'decision' => 'approve',
            'executive_note' => 'อนุมัติใบเสนอราคา',
        ])->assertRedirect();
        $this->assertSame('approved', $quotation->fresh()->approval_status);

        // =====================================================================
        // 7. MARKETING (MK): Customer Accept -> 1-Click Contract -> Submit CEO
        // =====================================================================
        $this->actingAs($mk);
        $this->post(route('marketing.workflow.quotation.customer-response', $quotation->id), [
            'decision' => 'accepted',
        ])->assertRedirect();

        $this->post(route('marketing.workflow.quotation.create-contract', $quotation->id))->assertRedirect();
        $contract = SecurityEmploymentContract::where('quotation_id', $quotation->id)->firstOrFail();

        $this->post(route('marketing.workflow.contract.submit-mk-manager', $contract->id))->assertRedirect();
        $this->actingAs($mkManager);
        $this->post(route('marketing.workflow.contract.mk-manager-review', $contract->id), ['decision' => 'approve'])->assertRedirect();
        $this->actingAs($mk);

        // =====================================================================
        // 8. EXECUTIVE (CEO): Approve Contract -> MK Send & Client Signed
        // =====================================================================
        $this->actingAs($ceo);
        $this->get(route('marketing.v24.contract.show', $contract->id))->assertOk();
        $this->post(route('marketing.workflow.contract.executive-review', $contract->id), [
            'decision' => 'approve',
            'executive_note' => 'อนุมัติสัญญา',
        ])->assertRedirect();
        $this->assertSame('approved', $contract->fresh()->executive_approval_status);

        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs($mk);
        $this->post(route('marketing.workflow.contract.send-to-client', $contract->id))->assertRedirect();
        $this->post(route('marketing.workflow.contract.customer-sign', $contract->id), [
            'decision' => 'signed',
            'signed_attachment' => \Illuminate\Http\UploadedFile::fake()->create('signed.pdf', 20, 'application/pdf'),
        ])->assertRedirect();
        $this->assertSame('signed', $contract->fresh()->customer_sign_status);

        // =====================================================================
        // 9. POST-SIGNING 3-WAY HANDOFF ACROSS FINANCE, HR & WAREHOUSE ROLES
        // =====================================================================
        // 9A. MK -> Finance
        $this->actingAs($mk);
        // handoff-billing lands back on the contract v24 page with a flash;
        // the Finance notification deep-links to the batch-create page
        $this->post(route('marketing.workflow.contract.handoff-billing', $contract->id))
            ->assertRedirect(route('marketing.v24.contract.show', $contract->id));

        $this->actingAs($finance);
        $this->assertTrue(UserNotification::where('role_name', 'Finance')->where('related_id', $contract->id)->exists());
        $this->get(route('invoice-new.batch-create'))->assertOk();

        // 9B. OP -> HR (Personnel Request)
        $this->actingAs($op);
        $this->post(route('marketing.workflow.contract.handoff-hr', $contract->id))->assertRedirect();
        $pr = PersonnelRequest::where('security_employment_contract_id', $contract->id)->firstOrFail();

        $this->actingAs($hr);
        $this->assertTrue(UserNotification::where('role_name', 'HR')->where('related_id', $pr->id)->exists());
        $this->get(route('personnel-request.show', $pr->id))->assertOk();

        // 9C. OP -> Warehouse (Equipment Requisition with real stock_items)
        $this->actingAs($op);
        $this->get(route('operations.v24.contract.work.equipment', $contract->id))->assertOk();
        $equPayload = $sampleStock ? [
            'warehouse_id' => $sampleStock->warehouse_id,
            'items' => [
                ['stock_item_id' => $sampleStock->id, 'quantity' => 4, 'unit' => 'ชิ้น', 'remark' => 'จากใบสำรวจ'],
            ],
        ] : [];
        $this->post(route('marketing.workflow.contract.handoff-equipment', $contract->id), $equPayload)->assertRedirect();
        $equ = StockRequisition::where('security_employment_contract_id', $contract->id)->firstOrFail();
        if ($sampleStock) {
            $this->assertTrue(StockRequisitionItem::where('stock_requisition_id', $equ->id)->where('stock_item_id', $sampleStock->id)->exists());
        }

        $this->actingAs($wh);
        $this->assertTrue(UserNotification::where('user_id', $wh->id)->where('related_id', $equ->id)->exists());
        $this->get(route('stock-requisition.show', encrypt($equ->id)))->assertOk();
    }
}
