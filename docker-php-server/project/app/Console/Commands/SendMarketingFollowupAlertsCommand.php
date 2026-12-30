<?php

namespace App\Console\Commands;

use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\WebsiteQuoteRequest;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class SendMarketingFollowupAlertsCommand extends Command
{
    protected $signature = 'marketing:send-followup-alerts';

    protected $description = 'Send in-app alerts for stale deals, due follow-ups, client visits, expiring contracts, and yearly events (MK-07, #20)';

    public function handle(UserNotificationService $notificationService): int
    {
        if (!Schema::hasTable('user_notifications')) {
            $this->warn('user_notifications table does not exist. Skipping alerts.');

            return self::SUCCESS;
        }

        $today = Carbon::today();
        $defaultParentId = $this->resolveDefaultParentId();
        $staleDays = marketingStaleDealDays($defaultParentId);
        $expiringDays = (int) config('marketing.expiring_contract_days', 90);
        $staleCutoff = Carbon::now()->subDays($staleDays);

        $counts = [
            'stale_deals' => 0,
            'follow_ups' => 0,
            'visits' => 0,
            'expiring_contracts' => 0,
            'annual_event_reminders' => 0,
        ];

        if (Schema::hasTable('website_quote_requests')) {
            $closedStatuses = [WebsiteQuoteRequest::STATUS_WON, WebsiteQuoteRequest::STATUS_LOST];

            // 1. Stale deals (> config('marketing.stale_deal_days'))
            if (Schema::hasColumn('website_quote_requests', 'status') && Schema::hasColumn('website_quote_requests', 'last_contacted_at')) {
                $staleLeads = WebsiteQuoteRequest::query()
                    ->whereNotIn('status', $closedStatuses)
                    ->where(function ($q) use ($staleCutoff): void {
                        $q->where('last_contacted_at', '<', $staleCutoff)
                            ->orWhere(function ($q2) use ($staleCutoff): void {
                                $q2->whereNull('last_contacted_at')
                                    ->where('created_at', '<', $staleCutoff);
                            });
                    })
                    ->get();

                foreach ($staleLeads as $lead) {
                    $actionUrl = $this->leadUrl((int) $lead->id);
                    $title = __('Stale Deal Alert') . ': ' . ($lead->company_name ?: $lead->name);
                    $body = __('No activity for over :days days.', ['days' => $staleDays]);

                    if ($this->dispatchLeadAlert(
                        $notificationService,
                        $defaultParentId,
                        $lead,
                        'marketing_stale_deal',
                        $title,
                        $body,
                        $actionUrl,
                        $today
                    )) {
                        $counts['stale_deals']++;
                    }
                }
            }

            // 2. Due follow_up_date
            if (Schema::hasColumn('website_quote_requests', 'follow_up_date')) {
                $dueFollowUps = WebsiteQuoteRequest::query()
                    ->whereNotIn('status', $closedStatuses)
                    ->whereNotNull('follow_up_date')
                    ->whereDate('follow_up_date', '<=', $today->toDateString())
                    ->get();

                foreach ($dueFollowUps as $lead) {
                    $actionUrl = $this->leadUrl((int) $lead->id);
                    $title = __('Follow-up Due') . ': ' . ($lead->company_name ?: $lead->name);
                    $body = __('Scheduled follow-up date') . ': ' . btDate($lead->follow_up_date, 'd/m/Y');

                    if ($this->dispatchLeadAlert(
                        $notificationService,
                        $defaultParentId,
                        $lead,
                        'marketing_followup_due',
                        $title,
                        $body,
                        $actionUrl,
                        $today
                    )) {
                        $counts['follow_ups']++;
                    }
                }
            }

            // 3. Due visit_date
            if (Schema::hasColumn('website_quote_requests', 'visit_date')) {
                $dueVisits = WebsiteQuoteRequest::query()
                    ->whereNotIn('status', $closedStatuses)
                    ->whereNotNull('visit_date')
                    ->whereDate('visit_date', '<=', $today->toDateString())
                    ->get();

                foreach ($dueVisits as $lead) {
                    $actionUrl = $this->leadUrl((int) $lead->id);
                    $title = __('Client Visit Due') . ': ' . ($lead->company_name ?: $lead->name);
                    $body = __('Scheduled visit date') . ': ' . btDate($lead->visit_date, 'd/m/Y');

                    if ($this->dispatchLeadAlert(
                        $notificationService,
                        $defaultParentId,
                        $lead,
                        'marketing_visit_due',
                        $title,
                        $body,
                        $actionUrl,
                        $today
                    )) {
                        $counts['visits']++;
                    }
                }
            }
        }

        // 4. Expiring security_employment_contracts (<= config('marketing.expiring_contract_days'))
        if (Schema::hasTable('security_employment_contracts') && Schema::hasColumn('security_employment_contracts', 'contract_end_date')) {
            $expiryHorizon = $today->copy()->addDays($expiringDays)->toDateString();

            $expiringQuery = SecurityEmploymentContract::query()
                ->whereNotNull('contract_end_date')
                ->whereDate('contract_end_date', '>=', $today->toDateString())
                ->whereDate('contract_end_date', '<=', $expiryHorizon);

            if (Schema::hasColumn('security_employment_contracts', 'status')) {
                $expiringQuery->whereNotIn('status', ['void', 'cancelled']);
            }

            $expiringContracts = $expiringQuery->get();

            foreach ($expiringContracts as $contract) {
                if ($this->alreadySentToday('marketing_contract_expiring', 'security_employment_contracts', (int) $contract->id, $today)) {
                    continue;
                }

                $parentId = (int) ($contract->parent_id ?: $defaultParentId);
                $actionUrl = $this->contractUrl((int) $contract->id);
                $contractLabel = $contract->contract_no ?: ('#' . $contract->id);
                $clientName = $contract->employer_company_name ?: '';
                $title = __('Contract Expiring Soon') . ': ' . $contractLabel;
                $body = trim($clientName . ' | ' . __('Expires on') . ': ' . btDate($contract->contract_end_date, 'd/m/Y'));

                $notificationService->sendToRole(
                    $parentId,
                    'Marketing',
                    'marketing_contract_expiring',
                    $title,
                    $body,
                    $actionUrl,
                    'security_employment_contracts',
                    (int) $contract->id
                );
                $counts['expiring_contracts']++;
            }
        }

        // 5. ก่อนครบรอบช่วงจัดงานปีถัดไป ทั้งลูกค้าที่เคยสำเร็จและไม่สำเร็จ
        if (Schema::hasColumn('quotations', 'event_start_date')) {
            $counts['annual_event_reminders'] = $this->sendAnnualEventReminders($notificationService, $defaultParentId, $today);
        }

        $this->info(sprintf(
            'Sent alerts — stale_deals: %d, follow_ups: %d, visits: %d, expiring_contracts: %d, annual_event_reminders: %d',
            $counts['stale_deals'],
            $counts['follow_ups'],
            $counts['visits'],
            $counts['expiring_contracts'],
            $counts['annual_event_reminders']
        ));

        return self::SUCCESS;
    }

    private function sendAnnualEventReminders(UserNotificationService $notificationService, int $defaultParentId, Carbon $today): int
    {
        $sent = 0;
        Quotation::query()
            ->whereNotNull('event_start_date')
            ->whereDate('event_start_date', '<', $today->toDateString())
            ->with(['latestContract', 'sourceLead'])
            ->chunkById(200, function ($quotations) use ($notificationService, $defaultParentId, $today, &$sent): void {
                foreach ($quotations as $quotation) {
                    $parentId = (int) ($quotation->parent_id ?: $defaultParentId);
                    $next = $quotation->nextEventAnniversary($today);
                    $windowStart = $next->subDays(marketingEventReminderDays($parentId));
                    if ($today->lt($windowStart) || $this->alreadySentThisYear((int) $quotation->id, $windowStart)) {
                        continue;
                    }

                    $daysLeft = (int) $today->diffInDays($next);
                    $title = 'แจ้งเตือนติดตามลูกค้าก่อนช่วงจัดงาน: ' . ($quotation->customer_name ?: $quotation->quotation_prefix_id);
                    $body = 'ช่วงจัดงานเดิม ' . $quotation->eventPeriodText()
                        . ' (ผลปีก่อน: ' . Quotation::outcomeLabels()[$quotation->outcome()] . ') | '
                        . ($daysLeft > 0 ? "ครบกำหนดอีก {$daysLeft} วัน" : 'ครบกำหนดวันนี้');
                    $message = [
                        'marketing_annual_event_reminder', $title, $body,
                        route('marketing.v24.quotation.show', $quotation->id), 'quotations', (int) $quotation->id,
                    ];

                    $creator = $quotation->created_by ? User::query()->where('is_active', 1)->find($quotation->created_by) : null;
                    if ($creator) {
                        $notificationService->sendToUser($parentId, (int) $creator->id, ...$message);
                    } else {
                        foreach (['Marketing', 'Marketing Manager'] as $role) {
                            $notificationService->sendToRole($parentId, $role, ...$message);
                        }
                    }
                    $sent++;
                }
            });

        return $sent;
    }

    /** หนึ่งรอบงานเตือนครั้งเดียว นับจากวันเริ่มช่วงเตือน จึงไม่ซ้ำเมื่อช่วงเตือนคร่อมปีใหม่ */
    private function alreadySentThisYear(int $quotationId, \Carbon\CarbonInterface $windowStart): bool
    {
        return UserNotification::query()
            ->where('type', 'marketing_annual_event_reminder')
            ->where('related_type', 'quotations')
            ->where('related_id', $quotationId)
            ->where('created_at', '>=', $windowStart)
            ->exists();
    }

    private function dispatchLeadAlert(
        UserNotificationService $notificationService,
        int $defaultParentId,
        WebsiteQuoteRequest $lead,
        string $type,
        string $title,
        string $body,
        string $actionUrl,
        Carbon $today
    ): bool {
        if ($this->alreadySentToday($type, 'website_quote_requests', (int) $lead->id, $today)) {
            return false;
        }

        if (!empty($lead->assigned_to)) {
            $user = User::query()->find((int) $lead->assigned_to);
            $parentId = $user && method_exists($user, 'parentId')
                ? (int) $user->parentId()
                : $defaultParentId;

            $notificationService->sendToUser(
                $parentId,
                (int) $lead->assigned_to,
                $type,
                $title,
                $body,
                $actionUrl,
                'website_quote_requests',
                (int) $lead->id
            );

            return true;
        }

        $notificationService->sendToRole(
            $defaultParentId,
            'Marketing',
            $type,
            $title,
            $body,
            $actionUrl,
            'website_quote_requests',
            (int) $lead->id
        );

        return true;
    }

    private function alreadySentToday(string $type, string $relatedType, int $relatedId, Carbon $today): bool
    {
        return UserNotification::query()
            ->where('type', $type)
            ->where('related_type', $relatedType)
            ->where('related_id', $relatedId)
            ->whereDate('created_at', $today->toDateString())
            ->exists();
    }

    private function leadUrl(int $leadId): string
    {
        if (Route::has('marketing.pipeline.show')) {
            return route('marketing.pipeline.show', $leadId);
        }

        return url('/marketing/pipeline/' . $leadId);
    }

    private function contractUrl(int $contractId): string
    {
        if (Route::has('security-employment-contract.show')) {
            return route('security-employment-contract.show', $contractId);
        }

        return url('/security-employment-contract/' . $contractId);
    }

    private function resolveDefaultParentId(): int
    {
        $ownerId = User::query()->where('type', 'owner')->orderBy('id')->value('id');

        return $ownerId ? (int) $ownerId : 2;
    }
}
