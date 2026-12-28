<?php

namespace Tests\Feature;

use App\Http\Controllers\Marketing\MarketingPipelineController;
use App\Models\LeadFollowUpLog;
use App\Models\SecurityEmploymentContract;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\WebsiteQuoteRequest;
use App\Services\WebsiteQuoteRequestService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MarketingPipelineAndWebLeadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_honeypot_blocks_spam_submission(): void
    {
        $service = app(WebsiteQuoteRequestService::class);
        $beforeCount = WebsiteQuoteRequest::query()->count();

        $thrown = false;
        try {
            $service->validateAndCreate([
                'subject' => 'Spam Quote',
                'name' => 'Bot',
                'company_name' => 'Spam Co',
                'phone' => '0000000000',
                'place_type' => 'Office',
                'website_url_hp' => 'https://spam.example',
            ]);
        } catch (ValidationException $e) {
            $thrown = true;
            $this->assertArrayHasKey('website_url_hp', $e->errors());
        }

        $this->assertTrue($thrown, 'Honeypot field must reject non-empty spam submissions.');
        $this->assertSame($beforeCount, WebsiteQuoteRequest::query()->count());
    }

    public function test_website_lead_creates_instant_user_notification_with_deeplink(): void
    {
        if (!Schema::hasTable('user_notifications')) {
            $this->markTestSkipped('user_notifications table not migrated yet.');
        }

        $service = app(WebsiteQuoteRequestService::class);

        $lead = $service->validateAndCreate([
            'subject' => 'Security Guard Quote',
            'name' => 'Somchai Test',
            'company_name' => 'Acme Test Co.',
            'phone' => '0812345678',
            'place_type' => 'Factory',
            'message' => 'Need 4 guards',
            'website_url_hp' => '',
        ]);

        $this->assertNotNull($lead->id);

        $notif = UserNotification::query()
            ->where('type', 'website_lead_created')
            ->where('related_type', 'website_quote_requests')
            ->where('related_id', $lead->id)
            ->first();

        $this->assertNotNull($notif, 'Instant user notification must be dispatched to Marketing role.');
        $this->assertSame('Marketing', $notif->role_name);
        $this->assertNotEmpty($notif->action_url);
        $this->assertStringContainsString('/marketing/pipeline/' . $lead->id, (string) $notif->action_url);
    }

    public function test_pipeline_win_rate_formula(): void
    {
        $this->assertSame(0.0, MarketingPipelineController::calculateWinRate(0, 0));
        $this->assertSame(100.0, MarketingPipelineController::calculateWinRate(3, 0));
        $this->assertSame(0.0, MarketingPipelineController::calculateWinRate(0, 4));
        $this->assertSame(60.0, MarketingPipelineController::calculateWinRate(3, 2));
        $this->assertSame(33.3, MarketingPipelineController::calculateWinRate(1, 2));
    }

    public function test_follow_up_logging_updates_lead_dates(): void
    {
        if (!Schema::hasTable('lead_follow_up_logs') || !Schema::hasColumn('website_quote_requests', 'last_contacted_at')) {
            $this->markTestSkipped('Pipeline migration has not been run yet.');
        }

        $user = User::query()->where('type', 'owner')->first() ?? User::query()->first();
        if (!$user) {
            $this->markTestSkipped('No user available in database.');
        }
        $this->actingAs($user);

        $lead = WebsiteQuoteRequest::query()->create([
            'subject' => 'Follow-up Test Lead',
            'name' => 'Lead Tester',
            'company_name' => 'Test Corp',
            'phone' => '0899999999',
            'place_type' => 'Warehouse',
            'lead_channel' => 'website',
            'status' => WebsiteQuoteRequest::STATUS_NEW,
        ]);

        $nextDate = Carbon::today()->addDays(3)->toDateString();
        $contactedAt = Carbon::now()->subHour()->format('Y-m-d H:i:s');

        $request = Request::create('/marketing/pipeline/' . $lead->id . '/follow-up', 'POST', [
            'contacted_at' => $contactedAt,
            'channel' => 'phone',
            'outcome' => 'Client requested revised proposal.',
            'next_follow_up_date' => $nextDate,
            'next_action' => 'Send revised quotation',
        ]);

        $controller = app(MarketingPipelineController::class);
        $controller->storeFollowUp($request, (int) $lead->id);

        $log = LeadFollowUpLog::query()
            ->where('website_quote_request_id', $lead->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('phone', $log->channel);
        $this->assertSame('Client requested revised proposal.', $log->outcome);

        $lead->refresh();
        $this->assertNotNull($lead->last_contacted_at);
        $this->assertSame($nextDate, $lead->follow_up_date?->toDateString());
        $this->assertSame(WebsiteQuoteRequest::STATUS_CONTACTED, $lead->status);
    }

    public function test_followup_alerts_command_dispatches_all_alert_types(): void
    {
        if (
            !Schema::hasTable('user_notifications')
            || !Schema::hasColumn('website_quote_requests', 'follow_up_date')
            || !Schema::hasColumn('website_quote_requests', 'visit_date')
            || !Schema::hasColumn('website_quote_requests', 'last_contacted_at')
        ) {
            $this->markTestSkipped('Required marketing alert columns/tables are not migrated yet.');
        }

        $staleLead = WebsiteQuoteRequest::query()->create([
            'subject' => 'Stale Lead Test',
            'name' => 'Stale Contact',
            'company_name' => 'Stale Co.',
            'phone' => '0811111111',
            'place_type' => 'Office',
            'lead_channel' => 'phone',
            'status' => WebsiteQuoteRequest::STATUS_CONTACTED,
            'last_contacted_at' => Carbon::now()->subDays((int) config('marketing.stale_deal_days', 14) + 5),
            'follow_up_date' => Carbon::today()->toDateString(),
            'visit_date' => Carbon::today()->toDateString(),
        ]);

        $contract = SecurityEmploymentContract::query()->create([
            'parent_id' => 2,
            'contract_no' => 'CT-TEST-EXP-' . uniqid(),
            'contract_date' => Carbon::today()->subYear(),
            'contractor_company_name' => 'Anupol Security',
            'contractor_address' => '123 Anupol Rd, Bangkok',
            'contractor_rep_name' => 'Anupol Representative',
            'employer_company_name' => 'Expiring Client Co.',
            'employer_address' => '456 Client Rd, Bangkok',
            'employer_rep_name' => 'Client Representative',
            'site_location_detail' => 'Main Factory Site',
            'contract_start_date' => Carbon::today()->subYear(),
            'contract_end_date' => Carbon::today()->addDays(15),
            'status' => SecurityEmploymentContract::STATUS_PUBLISHED,
        ]);

        $exitCode = Artisan::call('marketing:send-followup-alerts');
        $this->assertSame(0, $exitCode);

        $this->assertTrue(
            UserNotification::query()
                ->where('type', 'marketing_stale_deal')
                ->where('related_id', $staleLead->id)
                ->exists()
        );
        $this->assertTrue(
            UserNotification::query()
                ->where('type', 'marketing_followup_due')
                ->where('related_id', $staleLead->id)
                ->exists()
        );
        $this->assertTrue(
            UserNotification::query()
                ->where('type', 'marketing_visit_due')
                ->where('related_id', $staleLead->id)
                ->exists()
        );
        $this->assertTrue(
            UserNotification::query()
                ->where('type', 'marketing_contract_expiring')
                ->where('related_id', $contract->id)
                ->exists()
        );
    }

    public function test_stale_deal_days_setting_can_be_updated_via_settings_ui_and_applied_to_alerts(): void
    {
        if (
            !Schema::hasTable('settings')
            || !Schema::hasTable('user_notifications')
            || !Schema::hasColumn('website_quote_requests', 'last_contacted_at')
        ) {
            $this->markTestSkipped('Required tables/columns are not migrated yet.');
        }

        $owner = User::query()->where('type', 'owner')->first()
            ?? User::query()->where('type', 'super admin')->first();

        if (!$owner) {
            $this->markTestSkipped('No owner/super admin user found in local DB.');
        }

        $this->actingAs($owner);
        $parentId = (int) parentId();

        // Update threshold from default 14 to 21 via Settings UI endpoint
        $response = $this->post(route('setting.marketing'), [
            'marketing_stale_deal_days' => 21,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('tab', 'marketing_settings');
        $this->assertSame(21, marketingStaleDealDays($parentId));

        // 16 days old: would be stale at 14 days, must NOT be stale at 21 days
        $notYetStale = WebsiteQuoteRequest::query()->create([
            'subject' => 'Not Yet Stale 16d',
            'name' => 'Contact 16d',
            'company_name' => 'Co 16d',
            'phone' => '0811111616',
            'place_type' => 'Office',
            'lead_channel' => 'phone',
            'status' => WebsiteQuoteRequest::STATUS_CONTACTED,
            'last_contacted_at' => Carbon::now()->subDays(16),
        ]);

        // 25 days old: must be stale at 21 days
        $trulyStale = WebsiteQuoteRequest::query()->create([
            'subject' => 'Truly Stale 25d',
            'name' => 'Contact 25d',
            'company_name' => 'Co 25d',
            'phone' => '0811112525',
            'place_type' => 'Office',
            'lead_channel' => 'phone',
            'status' => WebsiteQuoteRequest::STATUS_CONTACTED,
            'last_contacted_at' => Carbon::now()->subDays(25),
        ]);

        $exitCode = Artisan::call('marketing:send-followup-alerts');
        $this->assertSame(0, $exitCode);

        $this->assertFalse(
            UserNotification::query()
                ->where('type', 'marketing_stale_deal')
                ->where('related_id', $notYetStale->id)
                ->exists(),
            'Lead with 16 days inactivity must not trigger stale alert when threshold is set to 21 days.'
        );
        $this->assertTrue(
            UserNotification::query()
                ->where('type', 'marketing_stale_deal')
                ->where('related_id', $trulyStale->id)
                ->exists(),
            'Lead with 25 days inactivity must trigger stale alert when threshold is set to 21 days.'
        );
    }

    public function test_internal_marketing_followup_alerts_endpoint_and_same_day_dedup(): void
    {
        if (
            !Schema::hasTable('user_notifications')
            || !Schema::hasColumn('website_quote_requests', 'visit_date')
            || !Schema::hasTable('security_employment_contracts')
        ) {
            $this->markTestSkipped('Required marketing tables/columns are not migrated yet.');
        }

        $visitLead = WebsiteQuoteRequest::query()->create([
            'subject' => 'Visit Dedup Lead',
            'name' => 'Visit Contact',
            'company_name' => 'Visit Dedup Co.',
            'phone' => '0822223333',
            'place_type' => 'Factory',
            'lead_channel' => 'phone',
            'status' => WebsiteQuoteRequest::STATUS_CONTACTED,
            'visit_date' => Carbon::today()->toDateString(),
        ]);

        $expiringContract = SecurityEmploymentContract::query()->create([
            'parent_id' => 2,
            'contract_no' => 'CT-DEDUP-' . uniqid(),
            'contract_date' => Carbon::today()->subYear(),
            'contractor_company_name' => 'Anupol Security',
            'contractor_address' => '123 Anupol Rd, Bangkok',
            'contractor_rep_name' => 'Anupol Rep',
            'employer_company_name' => 'Dedup Expiring Client Co.',
            'employer_address' => '456 Client Rd, Bangkok',
            'employer_rep_name' => 'Client Rep',
            'site_location_detail' => 'Main Site',
            'contract_start_date' => Carbon::today()->subYear(),
            'contract_end_date' => Carbon::today()->addDays(20),
            'status' => SecurityEmploymentContract::STATUS_PUBLISHED,
        ]);

        // First call via internal API (used by node-scheduler) — ต้องมี shared token (VerifyInternalToken)
        $res1 = $this->withHeader('X-Internal-Token', 'testing-internal-token')->postJson('/api/internal/marketing-followup-alerts');
        $res1->assertOk()->assertJson(['ok' => true]);

        // Wrong token must be rejected
        $this->withHeader('X-Internal-Token', 'wrong-token')->postJson('/api/internal/marketing-followup-alerts')->assertUnauthorized();

        // Second call on the same day must NOT create duplicate notifications
        $res2 = $this->withHeader('X-Internal-Token', 'testing-internal-token')->postJson('/api/internal/marketing-followup-alerts');
        $res2->assertOk()->assertJson(['ok' => true]);

        $this->assertSame(
            1,
            UserNotification::query()
                ->where('type', 'marketing_visit_due')
                ->where('related_type', 'website_quote_requests')
                ->where('related_id', $visitLead->id)
                ->count(),
            'Visit due alert must be sent only once per day.'
        );
        $this->assertSame(
            1,
            UserNotification::query()
                ->where('type', 'marketing_contract_expiring')
                ->where('related_type', 'security_employment_contracts')
                ->where('related_id', $expiringContract->id)
                ->count(),
            'Expiring contract alert must be sent only once per day.'
        );
    }
}
