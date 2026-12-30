<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\MarketingWorkflowLog;
use App\Models\PersonnelRequest;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\User;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MarketingWorkflowRoleGuardTest extends TestCase
{
    use DatabaseTransactions;

    private const ROLES = ['mk', 'mk_manager', 'ceo', 'op', 'patrol', 'finance', 'hr', 'wh'];
    private const MARKETING = ['mk', 'mk_manager'];
    private const OPERATIONS = ['op'];

    /** @var array<string, User> */
    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (self::ROLES as $role) {
            $user = User::where('email', "test.{$role}@anupol.local")->first();
            if (!$user) {
                $this->markTestSkipped('Run MarketingWorkflowTestUsersSeeder on a local database first.');
            }
            $this->users[$role] = $user;
        }
    }

    private function survey(array $attributes = []): SiteSurveyInfo
    {
        return SiteSurveyInfo::create($attributes + [
            'parent_id' => $this->users['mk']->parent_id,
            'survey_no' => 'SV-GUARD-' . uniqid(),
            'establishment_name' => 'Guard Co.',
            'location' => 'Rayong',
            'status' => 'requested',
        ]);
    }

    private function quotation(array $attributes = []): Quotation
    {
        $quotation = Quotation::create($attributes + [
            'parent_id' => $this->users['mk']->parent_id,
            'quotation_prefix_id' => 'QT-G-' . uniqid(),
            'client_id' => 0,
            'quotation_date' => now()->toDateString(),
            'customer_name' => 'Guard Co.',
            'work_location' => 'Rayong',
            'approval_status' => 'draft',
            'customer_status' => 'pending',
            'revision_no' => 1,
        ]);
        QuotationItem::create([
            'quotation_id' => $quotation->id, 'position' => 'รปภ.', 'day_shift_count' => 1,
            'night_shift_count' => 1, 'total_count' => 2, 'price_per_person' => 1000, 'price_per_month' => 2000,
        ]);

        return $quotation;
    }

    private function contract(array $attributes = []): SecurityEmploymentContract
    {
        return SecurityEmploymentContract::forceCreate($attributes + [
            'parent_id' => $this->users['mk']->parent_id,
            'contract_no' => 'CT-GUARD-' . uniqid(),
            'contract_date' => '2026-01-01',
            'contractor_company_name' => 'Anupol',
            'contractor_address' => 'Bangkok',
            'contractor_rep_name' => 'Rep',
            'employer_company_name' => 'Guard Co.',
            'employer_address' => 'Rayong',
            'employer_rep_name' => 'Client Rep',
            'site_location_detail' => 'Rayong',
            'contract_start_date' => '2026-02-01',
            'contract_end_date' => '2027-01-31',
            'renewal_period_months' => 12,
            'vat_rate' => 7,
            'status' => 'draft',
            'executive_approval_status' => 'draft',
            'customer_sign_status' => 'pending',
        ]);
    }

    private function signedContract(): SecurityEmploymentContract
    {
        return $this->contract(['executive_approval_status' => 'approved', 'customer_sign_status' => 'signed']);
    }

    /**
     * ส่งคำสั่งด้วยทุกบทบาท: บทบาทที่ไม่เกี่ยวข้องต้องได้ 403 และข้อมูลไม่เปลี่ยน
     */
    private function assertOnlyRolesCan(array $allowed, callable $make, string $route, array $data = []): void
    {
        foreach (self::ROLES as $role) {
            DB::beginTransaction();
            $model = $make();
            $before = $model->fresh()->getAttributes();
            $logs = MarketingWorkflowLog::count();

            $response = $this->actingAs($this->users[$role])->post(route($route, $model->id), $data);
            $changed = $model->fresh()->getAttributes() !== $before || MarketingWorkflowLog::count() > $logs;

            if (in_array($role, $allowed, true)) {
                $response->assertRedirect();
                $this->assertTrue($changed, "{$role} should be able to use {$route}");
            } else {
                $this->assertSame(403, $response->getStatusCode(), "{$role} must get 403 from {$route}");
                $this->assertFalse($changed, "{$role} must not change anything via {$route}");
            }
            DB::rollBack();
        }
    }

    private function assertStatusRejected(string $role, Model $model, string $route, array $data = []): void
    {
        $before = $model->fresh()->getAttributes();
        $logs = MarketingWorkflowLog::count();
        $this->actingAs($this->users[$role])->post(route($route, $model->id), $data)->assertSessionHas('error');
        $this->assertSame($before, $model->fresh()->getAttributes());
        $this->assertSame($logs, MarketingWorkflowLog::count());
    }

    public function test_survey_commands_are_for_operations_only(): void
    {
        $patrol = $this->users['patrol']->id;
        $this->assertOnlyRolesCan(self::OPERATIONS, fn () => $this->survey(), 'marketing.workflow.survey.assign-patrol', ['patrol_user_id' => $patrol]);
        $this->assertOnlyRolesCan(self::OPERATIONS, fn () => $this->survey(['status' => 'patrol_completed', 'patrol_user_id' => $patrol]), 'marketing.workflow.survey.op-review', ['decision' => 'approve']);

        foreach (['patrol_completed', 'returned'] as $status) {
            $this->assertStatusRejected('op', $this->survey(['status' => $status, 'patrol_user_id' => $patrol]), 'marketing.workflow.survey.assign-patrol', ['patrol_user_id' => $patrol]);
        }
        foreach (['requested', 'patrol_assigned', 'in_progress', 'patrol_returned', 'returned'] as $status) {
            $this->assertStatusRejected('op', $this->survey(['status' => $status, 'patrol_user_id' => $patrol]), 'marketing.workflow.survey.op-review', ['decision' => 'approve']);
        }
        $this->assertStatusRejected('patrol', $this->survey(['status' => 'returned', 'patrol_user_id' => $patrol]), 'marketing.workflow.survey.patrol-accept');
    }

    public function test_older_survey_endpoints_follow_the_same_rules(): void
    {
        $survey = $this->survey();
        $this->actingAs($this->users['mk'])->post(route('site-survey-info.accept-schedule', $survey->id), ['appointment_at' => '2026-12-30 09:00'])->assertForbidden();
        $this->actingAs($this->users['op'])->post(route('site-survey-info.accept-schedule', $survey->id), ['appointment_at' => '2026-12-30 09:00'])->assertSessionHas('success');
        $this->actingAs($this->users['mk'])->post(route('site-survey-info.submit-result', $survey->id), ['guard_headcount' => 2])->assertForbidden();
        $this->assertSame('scheduled', $survey->fresh()->status);

        // สายตรวจส่งผลข้ามการตรวจของฝ่ายปฏิบัติการไม่ได้
        $assigned = $this->survey(['status' => 'in_progress', 'patrol_user_id' => $this->users['patrol']->id]);
        $this->actingAs($this->users['patrol'])->post(route('site-survey-info.submit-result', $assigned->id), ['guard_headcount' => 2])->assertForbidden();
        $this->assertSame('in_progress', $assigned->fresh()->status);
    }

    public function test_quotation_and_contract_commands_are_for_marketing_only(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $approved = ['executive_approval_status' => 'approved'];
        $this->assertOnlyRolesCan(self::MARKETING, fn () => $this->quotation(), 'marketing.workflow.quotation.submit-mk-manager');
        $this->assertOnlyRolesCan(self::MARKETING, fn () => $this->quotation(['approval_status' => 'approved']), 'marketing.workflow.quotation.customer-response', ['decision' => 'accepted']);
        $this->assertOnlyRolesCan(self::MARKETING, fn () => $this->quotation(['approval_status' => 'approved', 'customer_status' => 'accepted']), 'marketing.workflow.quotation.create-contract');
        $this->assertOnlyRolesCan(self::MARKETING, fn () => $this->contract(), 'marketing.workflow.contract.submit-mk-manager');
        $this->assertOnlyRolesCan(self::MARKETING, fn () => $this->contract($approved), 'marketing.workflow.contract.send-to-client');
        $this->assertOnlyRolesCan(self::MARKETING, fn () => $this->contract($approved), 'marketing.workflow.contract.customer-sign', ['decision' => 'signed', 'signed_attachment' => \Illuminate\Http\UploadedFile::fake()->create('signed.pdf', 20, 'application/pdf')]);
        $this->assertOnlyRolesCan(self::MARKETING, fn () => $this->signedContract(), 'marketing.workflow.contract.handoff-billing');
        $this->assertOnlyRolesCan(self::MARKETING, fn () => $this->signedContract(), 'marketing.workflow.contract.handoff-equipment-draft');
    }

    public function test_contract_returned_by_executive_goes_back_to_marketing_and_must_pass_the_manager_again(): void
    {
        $contract = $this->contract(['executive_approval_status' => 'pending_executive', 'created_by' => $this->users['mk']->id]);
        $editUrl = route('security-employment-contract.edit', encrypt($contract->id));
        $this->actingAs($this->users['mk'])->get($editUrl)->assertRedirect()->assertSessionHas('error');

        $this->actingAs($this->users['ceo'])->post(route('marketing.workflow.contract.executive-review', $contract->id), [
            'decision' => 'reject',
            'executive_note' => 'ปรับวันเริ่มสัญญา',
        ])->assertRedirect();
        $this->assertSame('executive_rejected', $contract->fresh()->executive_approval_status);
        $this->assertSame(2, (int) $contract->fresh()->revision_no);
        foreach (['mk', 'mk_manager'] as $role) {
            $this->assertTrue(
                app(UserNotificationService::class)->unreadForUser($this->users[$role])
                    ->contains(fn ($n) => $n->type === 'contract_executive_rejected' && (int) $n->related_id === (int) $contract->id),
                "{$role} should be notified"
            );
        }

        // ฝ่ายการตลาดแก้ไขได้จริง แต่ส่งข้ามหัวหน้าไปหาผู้บริหารไม่ได้
        $this->actingAs($this->users['mk'])->get($editUrl)->assertOk();
        $this->assertStatusRejected('mk', $contract, 'marketing.workflow.contract.submit-executive');
        $this->actingAs($this->users['mk'])->post(route('marketing.workflow.contract.submit-mk-manager', $contract->id))->assertRedirect();
        $this->assertSame('pending_mk_manager', $contract->fresh()->executive_approval_status);
    }

    public function test_contract_reapproved_after_customer_revision_is_locked_and_can_be_sent_again(): void
    {
        $contract = $this->contract(['executive_approval_status' => 'approved', 'customer_sign_status' => 'sent_to_client']);
        $editUrl = route('security-employment-contract.edit', encrypt($contract->id));
        $page = route('marketing.v24.contract.show', $contract->id);
        $sendUrl = route('marketing.workflow.contract.send-to-client', $contract->id);

        $this->actingAs($this->users['mk'])->post(route('marketing.workflow.contract.customer-sign', $contract->id), [
            'decision' => 'revision_requested',
            'customer_revision_note' => 'ปรับชื่อผู้ลงนาม',
        ])->assertRedirect();
        $this->get($editUrl)->assertOk();

        $this->post(route('marketing.workflow.contract.submit-mk-manager', $contract->id))->assertRedirect();
        $this->assertSame('pending', $contract->fresh()->customer_sign_status);
        $this->actingAs($this->users['mk_manager'])->post(route('marketing.workflow.contract.mk-manager-review', $contract->id), ['decision' => 'approve']);
        $this->actingAs($this->users['ceo'])->post(route('marketing.workflow.contract.executive-review', $contract->id), ['decision' => 'approve']);
        $this->assertSame('approved', $contract->fresh()->executive_approval_status);

        $html = $this->actingAs($this->users['mk'])->get($page)->assertOk()->getContent();
        $this->assertStringContainsString($sendUrl, $html);
        $this->assertStringNotContainsString('/edit"', $html);
        $this->get($editUrl)->assertRedirect()->assertSessionHas('error');

        // สัญญาที่ค้างสถานะเดิมไว้ก่อนแก้ ต้องล็อกและส่งลูกค้าต่อได้เช่นกัน
        $stuck = $this->contract(['executive_approval_status' => 'approved', 'customer_sign_status' => 'revision_requested']);
        $this->get(route('security-employment-contract.edit', encrypt($stuck->id)))->assertRedirect()->assertSessionHas('error');
        $this->get(route('marketing.v24.contract.show', $stuck->id))->assertOk()
            ->assertSee(route('marketing.workflow.contract.send-to-client', $stuck->id), false);
    }

    public function test_contract_document_prints_the_liability_cap_that_was_saved(): void
    {
        $clause = fn (array $attributes) => preg_replace('/\s+/u', ' ', strip_tags(view(
            'employment-contract.partials.verbatim-clauses_formatted',
            ['contract' => $this->contract($attributes)]
        )->render()));

        $this->assertStringContainsString('ในวงเงินไม่เกิน 60,000.- บาท (หกหมื่นบาทถ้วน) ต่อครั้ง', $clause(['liability_cap_amount' => 60000]));
        $this->assertStringContainsString('ในวงเงินไม่เกิน 50,000.- บาท (ห้าหมื่นบาทถ้วน) ต่อครั้ง', $clause(['liability_cap_amount' => 0]));
        $this->assertStringContainsString('ในวงเงินไม่เกิน 75,000.50 บาท (เจ็ดหมื่นห้าพันบาทห้าสิบสตางค์) ต่อครั้ง', $clause(['liability_cap_amount' => 75000.5]));
    }

    public function test_patrol_prints_only_the_survey_assigned_to_them(): void
    {
        $mine = $this->survey(['patrol_user_id' => $this->users['patrol']->id, 'status' => 'patrol_assigned']);
        $other = $this->survey();
        // บทบาท Patrol ของบริษัทอาจได้สิทธิ์จัดการใบสำรวจทั้งหมด ทดสอบเฉพาะคนที่ไม่มีสิทธิ์นั้น
        $this->users['patrol']->roles->each->revokePermissionTo('manage site survey info');

        $this->actingAs($this->users['patrol']->fresh())->get(route('site-survey-info.print', $mine->id))->assertOk()->assertSee('Guard Co.');
        $this->get(route('site-survey-info.print', $other->id))->assertRedirect()->assertSessionHas('error');
    }

    public function test_schedule_menu_follows_the_permission_of_its_page_and_shared_texts_follow_the_language(): void
    {
        foreach (['hr', 'mk'] as $role) {
            $user = $this->users[$role];
            $html = $this->actingAs($user)->get(route('marketing.v24.contract.show', $this->contract()->id))->assertOk()->getContent();
            $this->assertSame($user->can('manage scheduling'), str_contains($html, route('today.scheduling')), $role);
        }

        $user->forceFill(['lang' => 'english'])->save();
        $html = $this->actingAs($user->fresh())->get(route('marketing.v24.contract.show', $this->contract()->id))->getContent();
        $this->assertStringContainsString('"columns":"Choose columns"', $html);
        $this->assertStringNotContainsString('นโยบายความเป็นส่วนตัว', $html);
    }

    public function test_each_workflow_step_notifies_a_person_once(): void
    {
        $contract = $this->contract(['executive_approval_status' => 'pending_mk_manager', 'created_by' => $this->users['mk']->id]);
        $received = fn (string $role, string $type) => app(UserNotificationService::class)->unreadForUser($this->users[$role], 100)
            ->filter(fn ($n) => $n->type === $type && (int) $n->related_id === (int) $contract->id)->count();

        $this->actingAs($this->users['mk_manager'])->post(route('marketing.workflow.contract.mk-manager-review', $contract->id), ['decision' => 'approve']);
        $this->assertSame(1, $received('ceo', 'contract_pending_executive'));

        $this->actingAs($this->users['ceo'])->post(route('marketing.workflow.contract.executive-review', $contract->id), ['decision' => 'reject', 'executive_note' => 'แก้ไข']);
        $this->assertSame(1, $received('mk', 'contract_executive_rejected'));
        $this->assertSame(1, $received('mk_manager', 'contract_executive_rejected'));

        // ผู้สร้างที่ไม่ได้อยู่ฝ่ายการตลาดยังได้รับแจ้งเป็นรายบุคคล
        $contract->fresh()->forceFill(['executive_approval_status' => 'pending_executive', 'created_by' => $this->users['op']->id])->save();
        $this->post(route('marketing.workflow.contract.executive-review', $contract->id), ['decision' => 'reject', 'executive_note' => 'แก้ไข']);
        $this->assertSame(1, $received('op', 'contract_executive_rejected'));
    }

    public function test_timeline_names_every_step_the_marketing_flow_records(): void
    {
        $labels = file_get_contents(resource_path('views/marketing/partials/workflow-timeline.blade.php'));
        $source = '';
        foreach (['Http/Controllers/Marketing/MarketingWorkflowController.php', 'Http/Controllers/Marketing/MarketingV24PagesController.php', 'Http/Controllers/Api/PatrolSiteSurveyMobileController.php', 'Http/Controllers/PersonnelRequestController.php', 'Services/SiteSurveyInfoService.php', 'Services/Marketing/QuotationApprovalService.php'] as $file) {
            $source .= str_replace("\r\n", "\n", file_get_contents(app_path($file)));
        }
        preg_match_all("/'(?:quotation|contract|site_survey)',\s*\(int\) [^,]+,\s*([^\n]+),\n/", $source, $matches);
        preg_match_all("/'([a-z_]+)'/", implode(' ', $matches[1]), $actions);
        $this->assertGreaterThan(20, count(array_unique($actions[1])));
        foreach (array_unique($actions[1]) as $action) {
            $this->assertStringContainsString("'{$action}' =>", $labels, $action);
        }
    }

    public function test_client_pages_have_an_english_text_for_every_label(): void
    {
        $english = json_decode(file_get_contents(resource_path('lang/english.json')), true);
        foreach (glob(resource_path('views/clients/*.blade.php')) as $file) {
            preg_match_all("/__\\('([^']*[ก-๙][^']*)'/u", file_get_contents($file), $matches);
            foreach ($matches[1] as $text) {
                $this->assertArrayHasKey($text, $english, basename($file));
                $this->assertDoesNotMatchRegularExpression('/[ก-๙]/u', $english[$text], $text);
            }
        }
    }

    public function test_login_page_requests_only_scripts_that_exist(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();
        $this->assertSame(file_exists(public_path('js/backend-font.js')), str_contains($html, 'js/backend-font.js'));
    }

    public function test_customer_response_is_locked_once_a_contract_exists(): void
    {
        $quotation = $this->quotation(['approval_status' => 'approved', 'customer_status' => 'accepted']);
        $contract = $this->contract(['quotation_id' => $quotation->id]);
        $data = ['decision' => 'rejected', 'customer_rejection_reason' => 'ราคาสูงเกินไป'];

        $this->assertStatusRejected('mk', $quotation, 'marketing.workflow.quotation.customer-response', $data);

        $contract->forceFill(['status' => 'void'])->save();
        $this->post(route('marketing.workflow.quotation.customer-response', $quotation->id), $data)->assertSessionHas('success');
        $this->assertSame('rejected', $quotation->fresh()->customer_status);
    }

    public function test_handoffs_to_hr_and_warehouse_are_for_operations_after_signing(): void
    {
        foreach (['handoff-hr', 'handoff-equipment', 'manpower-internal-ready'] as $command) {
            $this->assertOnlyRolesCan(self::OPERATIONS, fn () => $this->signedContract(), "marketing.workflow.contract.{$command}");
            $this->assertStatusRejected('op', $this->contract(), "marketing.workflow.contract.{$command}");
        }
        $this->assertStatusRejected('mk', $this->contract(), 'marketing.workflow.contract.handoff-billing');

        $draft = $this->contract();
        $this->actingAs($this->users['op'])->get(route('operations.v24.contract.work.equipment', $draft->id))->assertRedirect(route('marketing.v24.contract.show', $draft->id));
        $this->users['op']->givePermissionTo(\Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'create personnel request', 'guard_name' => 'web']));
        $this->get(route('personnel-request.create', ['contract_id' => $draft->id]))->assertRedirect(route('marketing.v24.contract.show', $draft->id));
        $this->get(route('personnel-request.create', ['contract_id' => $this->signedContract()->id]))->assertOk();
        $this->assertFalse(PersonnelRequest::where('security_employment_contract_id', $draft->id)->exists());
    }

    public function test_pages_show_each_command_only_to_the_role_that_owns_it(): void
    {
        $cases = [
            [$this->survey(), 'operations.v24.surveys.show', 'marketing.workflow.survey.assign-patrol', self::OPERATIONS],
            [$this->survey(['status' => 'patrol_completed']), 'operations.v24.surveys.show', 'marketing.workflow.survey.op-review', self::OPERATIONS],
            [$this->quotation(), 'marketing.v24.quotation.show', 'marketing.workflow.quotation.submit-mk-manager', self::MARKETING],
            [$this->quotation(['approval_status' => 'approved']), 'marketing.v24.quotation.show', 'marketing.workflow.quotation.customer-response', self::MARKETING],
            [$this->contract(), 'marketing.v24.contract.show', 'marketing.workflow.contract.submit-mk-manager', self::MARKETING],
            [$this->contract(['executive_approval_status' => 'approved']), 'marketing.v24.contract.show', 'marketing.workflow.contract.customer-sign', self::MARKETING],
            [$this->signedContract(), 'marketing.v24.contract.show', 'marketing.workflow.contract.handoff-all', self::MARKETING],
            [$this->signedContract(), 'marketing.v24.contract.show', 'marketing.workflow.contract.manpower-internal-ready', self::OPERATIONS],
        ];
        foreach ($cases as [$model, $page, $command, $allowed]) {
            foreach (self::ROLES as $role) {
                $html = $this->actingAs($this->users[$role])->get(route($page, $model->id))->assertOk()->getContent();
                $this->assertSame(in_array($role, $allowed, true), str_contains($html, route($command, $model->id)), "{$role} on {$page}: {$command}");
            }
        }
    }

    public function test_forms_ask_for_confirmation(): void
    {
        $patrol = $this->users['patrol']->id;
        $pages = [
            ['op', 'operations.v24.surveys.show', $this->survey(), 'marketing.workflow.survey.assign-patrol'],
            ['op', 'operations.v24.surveys.show', $this->survey(['status' => 'patrol_assigned', 'patrol_user_id' => $patrol]), 'marketing.workflow.survey.assign-patrol'],
            ['patrol', 'marketing.v24.patrol.survey', $this->survey(['status' => 'patrol_assigned', 'patrol_user_id' => $patrol]), 'marketing.workflow.survey.patrol-accept'],
            ['patrol', 'marketing.v24.patrol.survey', $this->survey(['status' => 'in_progress', 'patrol_user_id' => $patrol]), 'marketing.workflow.survey.patrol-submit'],
            ['mk', 'marketing.v24.contract.show', $this->signedContract(), 'marketing.workflow.contract.handoff-all'],
            ['op', 'marketing.v24.contract.show', $this->signedContract(), 'marketing.workflow.contract.manpower-internal-ready'],
            ['op', 'operations.v24.contract.work.equipment', $this->signedContract(), 'marketing.workflow.contract.handoff-equipment'],
        ];
        foreach ($pages as [$role, $page, $model, $command]) {
            $html = $this->actingAs($this->users[$role])->get(route($page, $model->id))->assertOk()->getContent();
            $this->assertMatchesRegularExpression('~<form[^>]*action="' . preg_quote(route($command, $model->id), '~') . '"[^>]*data-confirm-title="[^"]+"~', $html);
            $this->assertStringContainsString('id="confirmSubmitModal"', $html);
        }
    }

    public function test_resurvey_is_linked_back_to_the_same_quotation(): void
    {
        $client = Client::firstOrCreate(['parent_id' => $this->users['mk']->parent_id, 'user_id' => $this->users['mk']->id], ['client_id' => 900001]);
        $quotation = $this->quotation(['approval_status' => 'approved', 'client_id' => $client->user_id]);
        $first = $this->survey(['status' => 'returned', 'client_id' => $client->id, 'quotation_id' => $quotation->id]);
        $quotation->update(['site_survey_info_id' => $first->id]);
        $createUrl = route('site-survey-info.create', ['quotation_id' => $quotation->id]);

        $this->actingAs($this->users['mk'])
            ->post(route('marketing.workflow.quotation.customer-response', $quotation->id), [
                'decision' => 'rejected', 'customer_rejection_reason' => 'เพิ่มจุดตรวจ', 'needs_resurvey' => 1,
            ])->assertRedirect($createUrl);
        $this->get(route('marketing.v24.quotation.show', $quotation->id))->assertOk()->assertSee($createUrl);
        $this->get($createUrl)->assertOk()
            ->assertSee('name="quotation_id" value="' . $quotation->id . '"', false)
            ->assertSee('name="client_id" id="ssi_client_id" value="' . $client->id . '"', false)
            ->assertSee('Guard Co.');

        $payload = ['quotation_id' => $quotation->id, 'client_id' => $client->id, 'establishment_name' => 'Guard Co.', 'location' => 'Rayong', 'submit_action' => 'submit'];
        $this->post(route('site-survey-info.store'), $payload)->assertSessionHasNoErrors();
        $second = SiteSurveyInfo::where('quotation_id', $quotation->id)->latest('id')->firstOrFail();
        $this->assertNotSame($first->id, $second->id);
        $this->assertSame($first->id, (int) $quotation->fresh()->site_survey_info_id);

        // มีใบสำรวจใหม่ค้างอยู่แล้ว สร้างซ้ำไม่ได้
        $this->get($createUrl)->assertRedirect(route('marketing.v24.survey.show', $second->id));
        $this->post(route('site-survey-info.store'), $payload)->assertSessionHasErrors('quotation_id');
        $this->get(route('marketing.v24.quotation.show', $quotation->id))->assertOk()->assertSee($second->survey_no)->assertDontSee($createUrl);

        $second->update(['status' => 'patrol_completed', 'patrol_user_id' => $this->users['patrol']->id]);
        $this->actingAs($this->users['op'])->post(route('marketing.workflow.survey.op-review', $second->id), ['decision' => 'approve'])->assertSessionHas('success');
        $this->assertSame($second->id, (int) $quotation->fresh()->site_survey_info_id);
        $this->assertFalse((bool) $quotation->fresh()->needs_resurvey);

        $this->actingAs($this->users['mk'])->post(route('marketing.workflow.quotation.customer-response', $quotation->id), ['decision' => 'revise'])->assertSessionHas('success');
        $this->assertSame($second->id, (int) $quotation->fresh()->site_survey_info_id);
    }

    public function test_survey_cannot_be_linked_to_a_quotation_that_did_not_ask_for_it(): void
    {
        $quotation = $this->quotation(['approval_status' => 'approved']);
        $this->actingAs($this->users['mk'])
            ->post(route('site-survey-info.store'), ['quotation_id' => $quotation->id, 'establishment_name' => 'X', 'location' => 'Y'])
            ->assertSessionHasErrors('quotation_id');

        // ผลสำรวจใหม่ต้องไม่เปลี่ยนใบเสนอราคาที่อนุมัติแล้ว
        $late = $this->survey(['status' => 'patrol_completed', 'quotation_id' => $quotation->id]);
        $this->actingAs($this->users['op'])->post(route('marketing.workflow.survey.op-review', $late->id), ['decision' => 'approve'])->assertSessionHas('success');
        $this->assertNull($quotation->fresh()->site_survey_info_id);
    }

    public function test_operations_action_hub_handoffs_tab_shows_signed_contract_and_work_links(): void
    {
        $contract = $this->signedContract();

        $this->actingAs($this->users['op'])
            ->get(route('operations.v24.surveys.index', ['tab' => 'handoffs']))
            ->assertOk()
            ->assertSee($contract->contract_no)
            ->assertSee(route('operations.v24.contract.work.equipment', $contract->id), false)
            ->assertSee(route('operations.v24.contract.work.manpower', $contract->id), false);
    }

    public function test_client_cannot_access_operations_action_hub_handoffs_tab(): void
    {
        $clientUser = User::where('type', 'client')->where('is_active', 1)->first()
            ?? User::forceCreate([
                'name' => 'Test Client',
                'email' => 'test.client.' . uniqid() . '@anupol.local',
                'password' => bcrypt('password'),
                'type' => 'client',
                'parent_id' => $this->users['mk']->parent_id,
                'is_active' => 1,
            ]);

        $this->actingAs($clientUser)
            ->get(route('operations.v24.surveys.index', ['tab' => 'handoffs']))
            ->assertForbidden();
    }
}
