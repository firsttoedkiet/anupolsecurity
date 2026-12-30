<?php

namespace Tests\Feature;

use App\Models\GeneralSetting;
use App\Models\LineBudget;
use App\Models\LineMessageLog;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SecurityEmploymentContract;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\ExecutiveLineAlertService;
use App\Services\LineMessagingService;
use App\Services\Marketing\ContractApprovalNotifier;
use App\Services\Marketing\QuotationApprovalService;
use App\Services\Warehouse\ProcurementNotifier;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** Feedback #30: LINE ถึงผู้บริหาร จำลอง HTTP ทั้งหมด ไม่เรียก LINE จริง */
class ExecutiveLineAlertTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;
    private User $ceo;
    private User $manager;
    /** @var array<int, array<string, mixed>> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ ก');
        $this->owner->forceFill(['line_user_id' => 'U-owner'])->save();
        $this->ceo = $this->makeAccount('ผู้บริหาร ก', 'CEO', (int) $this->owner->id);
        $this->ceo->forceFill(['line_user_id' => 'U-ceo'])->save();
        $this->makeAccount('ผู้บริหารไม่ผูก LINE', 'CEO', (int) $this->owner->id);
        $this->manager = $this->makeAccount('หัวหน้าการตลาด', 'marketing manager', (int) $this->owner->id);
        $this->makeOwner('เจ้าของ ข')->forceFill(['line_user_id' => 'U-other'])->save();
        $this->fakeLine(array_fill(0, 5, new Response(200)));
        $this->actingAs($this->manager);
    }

    /** @param list<mixed> $responses */
    private function fakeLine(array $responses, ?string $token = 'test-token-not-real'): void
    {
        config(['line.channel_access_token' => $token]);
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));
        $this->app->instance(LineMessagingService::class, new LineMessagingService(new Client(['handler' => $stack])));
    }

    private function quotation(): Quotation
    {
        $quotation = Quotation::forceCreate([
            'parent_id' => $this->owner->id, 'quotation_prefix_id' => uniqid('QT-'), 'client_id' => 0,
            'quotation_date' => now()->toDateString(), 'customer_name' => 'บจก. ตัวอย่าง', 'approval_status' => 'pending_executive',
        ]);
        QuotationItem::forceCreate([
            'quotation_id' => $quotation->id, 'working_day' => 'ทุกวัน', 'working_hours' => '12', 'position' => 'รปภ.',
            'day_shift_count' => 1, 'night_shift_count' => 0, 'total_count' => 1, 'price_per_person' => 250000, 'price_per_month' => 250000,
        ]);

        return $quotation->fresh();
    }

    private function notify(Quotation $quotation): void
    {
        app(QuotationApprovalService::class)->notifyExecutives($quotation);
    }

    private function log(): LineMessageLog
    {
        return LineMessageLog::query()->where('parent_id', $this->owner->id)->latest('id')->firstOrFail();
    }

    private function bells(): int
    {
        return UserNotification::query()->where('parent_id', $this->owner->id)->where('type', 'quotation_pending_executive')->where('severity', 'critical')->count();
    }

    public function test_only_linked_executives_of_the_company_get_one_message_and_it_is_logged(): void
    {
        $quotation = $this->quotation();
        $this->notify($quotation);
        $this->notify($quotation);

        $this->assertCount(1, $this->sent, 'กดซ้ำภายใน 60 นาทีต้องไม่ส่งซ้ำ');
        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertEqualsCanonicalizing(['U-owner', 'U-ceo'], $body['to']);
        $this->assertStringContainsString($quotation->quotation_prefix_id, $body['messages'][0]['text']);
        $this->assertStringContainsString($this->manager->name, $body['messages'][0]['text']);
        $log = $this->log();
        $this->assertSame(['executive_quotation', 'sent', 2, (int) $quotation->id], [$log->category, $log->status, $log->recipients, (int) $log->related_id]);

        $this->travel(61)->minutes();
        $this->notify($quotation);
        $this->assertCount(2, $this->sent);
    }

    public function test_full_quota_blocks_line_but_keeps_the_bell(): void
    {
        LineBudget::query()->create(['parent_id' => $this->owner->id, 'monthly_limit' => 300, 'warn_percent' => 80, 'is_active' => true]);
        LineMessageLog::query()->create(['parent_id' => $this->owner->id, 'channel' => 'main_oa', 'recipients' => 300, 'blocked' => false]);
        $this->notify($this->quotation());

        $this->assertCount(0, $this->sent);
        $this->assertTrue($this->log()->blocked);
        $this->assertSame('blocked_budget', $this->log()->status);
        $this->assertSame(2, $this->bells());
    }

    public function test_line_failure_is_logged_without_using_quota_and_can_be_retried(): void
    {
        $this->fakeLine([new Response(500), new Response(200)]);
        $quotation = $this->quotation();
        $this->notify($quotation);
        $this->assertSame('failed', $this->log()->status);
        $this->assertSame(0, app(\App\Services\LineBudgetService::class)->usageThisMonth((int) $this->owner->id));

        $this->notify($quotation);
        $this->assertSame('sent', $this->log()->status);
    }

    public function test_server_without_a_token_still_rings_the_bell(): void
    {
        $this->fakeLine([], null);
        $this->notify($this->quotation());

        $this->assertCount(0, $this->sent);
        $this->assertSame(2, $this->bells());
        $this->actingAs($this->owner)->get(route('line-budget.index'))->assertOk()->assertSee('ยังไม่ได้ตั้งค่าโทเคน LINE OA');
        $this->post(route('line-budget.test'))->assertSessionHas('error');
    }

    public function test_owner_chooses_events_and_recipients(): void
    {
        $this->actingAs($this->owner)->post(route('line-budget.executive'), [
            'events' => ['executive_quotation'], 'recipients' => [$this->ceo->id, $this->manager->id],
        ])->assertSessionHas('success');
        $this->actingAs($this->manager);
        $this->notify($this->quotation());
        $this->assertSame(['U-ceo'], json_decode((string) $this->sent[0]['request']->getBody(), true)['to']);

        $this->actingAs($this->owner)->post(route('line-budget.executive'), ['events' => [], 'recipients' => [$this->ceo->id]]);
        $this->notify($this->quotation());
        $this->assertCount(1, $this->sent);
        $this->actingAs($this->manager)->post(route('line-budget.executive'))->assertForbidden();
        $this->post(route('line-budget.saving-mode'))->assertForbidden();
        $this->post(route('line-budget.test'))->assertForbidden();
    }

    public function test_saving_mode_stops_general_messages_only(): void
    {
        $this->actingAs($this->owner)->post(route('line-budget.saving-mode'))->assertSessionHas('success');
        $this->assertDatabaseHas('line_budgets', ['parent_id' => $this->owner->id, 'monthly_limit' => 300, 'warn_percent' => 80]);

        $line = app(LineMessagingService::class);
        $this->assertFalse($line->multicast(['U1'], 'เตือนตารางงาน', null, 'scheduling_reminder'));
        $this->assertSame('blocked_level', $this->log()->status);
        $this->assertTrue($line->multicast(['U1'], 'เหตุฉุกเฉิน', null, 'incident'));
        $this->notify($this->quotation());
        $this->assertCount(2, $this->sent);
    }

    public function test_digest_from_the_scheduler_counts_against_the_right_company(): void
    {
        $this->quotation();
        Auth::logout();
        Artisan::call('line:executive-digest');
        $this->assertCount(0, $this->sent, 'ค่าเริ่มต้นปิดสรุปประจำวันไว้');

        app(ExecutiveLineAlertService::class)->saveConfig((int) $this->owner->id, ['executive_digest'], null);
        Artisan::call('line:executive-digest');
        $this->assertCount(1, $this->sent);
        $this->assertSame('executive_digest', $this->log()->category);
    }

    public function test_contract_purchase_order_and_requisition_reach_executives(): void
    {
        $parentId = (int) $this->owner->id;
        $contract = SecurityEmploymentContract::forceCreate(['parent_id' => $parentId, 'contract_no' => 'CT-1', 'contract_date' => now()->toDateString(), 'employer_company_name' => 'บจก. ตัวอย่าง', 'contractor_company_name' => 'บริษัททดสอบ',
            'contractor_address' => '-', 'contractor_rep_name' => '-', 'employer_address' => '-', 'employer_rep_name' => '-', 'site_location_detail' => '-',
            'contract_start_date' => now()->toDateString(), 'contract_end_date' => now()->addYear()->toDateString()]);
        app(ContractApprovalNotifier::class)->notifyExecutives($contract);
        $po = PurchaseOrder::forceCreate(['parent_id' => $parentId, 'to' => 'ผู้ขาย', 'document_no' => 'PO-T1', 'order_date' => now()->toDateString(), 'status' => 'pending_executive_approval', 'created_by' => $this->manager->id]);
        app(ProcurementNotifier::class)->orderHeadApproved($po);
        $requisition = StockRequisition::forceCreate(['parent_id' => $parentId, 'requisition_no' => 'RQ-T1', 'purpose' => 'ทดสอบ', 'requester_id' => $this->manager->id, 'requisition_date' => now()->toDateString(), 'status' => 'pending_executive_approval']);
        app(ExecutiveLineAlertService::class)->notifyRequisition($requisition, 6000, 5000);

        $this->assertSame(
            ['executive_urgent_sign', 'executive_procurement', 'executive_procurement'],
            LineMessageLog::query()->where('parent_id', $parentId)->where('status', 'sent')->orderBy('id')->pluck('category')->all()
        );
    }
}
