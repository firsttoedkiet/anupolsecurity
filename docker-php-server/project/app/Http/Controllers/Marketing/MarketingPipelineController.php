<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\InvoiceNew;
use App\Models\LeadFollowUpLog;
use App\Models\Quotation;
use App\Models\Receipt;
use App\Models\User;
use App\Models\WebsiteQuoteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MarketingPipelineController extends Controller
{
    private const STATUS_LABELS_TH = [
        WebsiteQuoteRequest::STATUS_NEW => 'ลูกค้ามุ่งหวังใหม่',
        WebsiteQuoteRequest::STATUS_CONTACTED => 'ติดต่อแล้ว',
        WebsiteQuoteRequest::STATUS_QUOTED => 'เสนอราคาแล้ว',
        WebsiteQuoteRequest::STATUS_NEGOTIATING => 'กำลังเจรจา',
        WebsiteQuoteRequest::STATUS_WON => 'ปิดการขายสำเร็จ',
        WebsiteQuoteRequest::STATUS_LOST => 'ปิดการขายไม่สำเร็จ',
    ];

    private const STAGE_LABELS_TH = [
        'lead' => 'ลูกค้ามุ่งหวัง',
        'survey' => 'สำรวจหน้างาน',
        'quotation' => 'ส่งใบเสนอราคาแล้ว',
        'negotiation' => 'เจรจาเงื่อนไข',
        'signed' => 'ลงนามสัญญาแล้ว',
        'lost' => 'ปิดการขายไม่สำเร็จ / ยกเลิก',
    ];

    /**
     * @deprecated SYS-17.5 — รายการกลางย้ายไป \App\Support\LeadChannelCatalog แล้ว
     *             คงชื่อเดิมไว้เป็นแหล่งชื่อสำหรับข้อมูลเก่าเท่านั้น (ดู LeadChannelCatalog::DEFAULTS)
     */
    private const CHANNEL_LABELS_TH = [
        'website' => 'เว็บไซต์',
        'phone' => 'โทรศัพท์',
        'line' => 'ไลน์ (LINE)',
        'facebook' => 'เฟซบุ๊ก (Facebook)',
        'referral' => 'แนะนำ / บอกต่อ',
        'walk_in' => 'ติดต่อหน้างาน',
        'email' => 'อีเมล',
        'other' => 'อื่นๆ',
    ];

    public static function calculateWinRate(int $wonCount, int $lostCount): float
    {
        $closed = $wonCount + $lostCount;
        if ($closed <= 0) {
            return 0.0;
        }

        return round(($wonCount / $closed) * 100, 1);
    }

    public function index(Request $request): View|RedirectResponse
    {
        if (!$this->canAccess('manage website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        // CMK-24: รวมหน้าลูกค้าและลูกค้าเป้าหมายให้อยู่ภายใต้เมนูข้อมูลลูกค้าหน้าเดียว
        $queryParams = ['tab' => 'leads'];
        if ($request->filled('status')) {
            $queryParams['lead_status'] = trim((string) $request->query('status'));
        }
        if ($request->filled('lead_channel')) {
            $queryParams['lead_channel'] = trim((string) $request->query('lead_channel'));
        }
        if ($request->filled('search')) {
            $queryParams['lead_search'] = trim((string) $request->query('search'));
        }

        return redirect()->route('client.index', $queryParams);
    }

    /**
     * รวบรวมข้อมูลสำหรับแท็บ "ลูกค้าเป้าหมาย" ในหน้าข้อมูลลูกค้าแบบรวม (CMK-24)
     *
     * @return array<string, mixed>
     */
    public function buildPipelineIndexData(Request $request): array
    {
        $statusFilter = trim((string) $request->query('lead_status', $request->query('status', '')));
        $channelFilter = trim((string) $request->query('lead_channel', ''));
        $search = trim((string) $request->query('lead_search', ''));

        $query = WebsiteQuoteRequest::query();

        if (Schema::hasColumn('website_quote_requests', 'assigned_to')) {
            $query->with(['assignedUser', 'convertedClient']);
        }

        if ($statusFilter !== '' && Schema::hasColumn('website_quote_requests', 'status')) {
            $query->where('status', $statusFilter);
        }

        if ($channelFilter !== '' && Schema::hasColumn('website_quote_requests', 'lead_channel')) {
            $query->where('lead_channel', $channelFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('company_name', 'like', '%' . $search . '%')
                    ->orWhere('name', 'like', '%' . $search . '%')
                    ->orWhere('subject', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        $leads = $query->orderByDesc('id')->get();

        // Pipeline summary counts & Win-Rate = won / (won + lost)
        $hasStatusCol = Schema::hasColumn('website_quote_requests', 'status');
        $statusCounts = [];
        $wonCount = 0;
        $lostCount = 0;
        $totalLeads = WebsiteQuoteRequest::query()->count();

        if ($hasStatusCol) {
            $rawCounts = WebsiteQuoteRequest::query()
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();

            foreach ($rawCounts as $st => $cnt) {
                $statusCounts[(string) $st] = (int) $cnt;
            }
            $wonCount = (int) ($statusCounts[WebsiteQuoteRequest::STATUS_WON] ?? 0);
            $lostCount = (int) ($statusCounts[WebsiteQuoteRequest::STATUS_LOST] ?? 0);
        }

        $winRate = self::calculateWinRate($wonCount, $lostCount);
        $openCount = max(0, $totalLeads - $wonCount - $lostCount);

        // Stale deal count (reads from DB settings with fallback to config/marketing.php)
        $staleDays = marketingStaleDealDays();
        $staleCutoff = Carbon::now()->subDays($staleDays);
        $staleCount = 0;
        if ($hasStatusCol && Schema::hasColumn('website_quote_requests', 'last_contacted_at')) {
            $staleCount = WebsiteQuoteRequest::query()
                ->whereNotIn('status', [WebsiteQuoteRequest::STATUS_WON, WebsiteQuoteRequest::STATUS_LOST])
                ->where(function ($q) use ($staleCutoff): void {
                    $q->where('last_contacted_at', '<', $staleCutoff)
                        ->orWhere(function ($q2) use ($staleCutoff): void {
                            $q2->whereNull('last_contacted_at')
                                ->where('created_at', '<', $staleCutoff);
                        });
                })
                ->count();
        }

        // Billing status read from invoice_new / receipts via clients.user_id (Section 4.3 guardrail)
        $billingByLeadId = $this->buildBillingStatusMap($leads->all());

        return [
            'leads' => $leads,
            'statusFilter' => $statusFilter,
            'channelFilter' => $channelFilter,
            'leadSearch' => $search,
            'statusOptions' => $this->thaiStatusOptions(),
            'stageOptions' => $this->thaiStageOptions(),
            'channelOptions' => $this->thaiChannelOptions(),
            'statusCounts' => $statusCounts,
            'totalLeads' => $totalLeads,
            'openCount' => $openCount,
            'wonCount' => $wonCount,
            'lostCount' => $lostCount,
            'winRate' => $winRate,
            'staleDays' => $staleDays,
            'staleCount' => $staleCount,
            'billingByLeadId' => $billingByLeadId,
        ];
    }

    public function show(int $id): View|RedirectResponse
    {
        if (!$this->canAccess('show website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $relations = [];
        if (Schema::hasTable('lead_follow_up_logs')) {
            $relations[] = 'followUpLogs.contactedByUser';
        }
        if (Schema::hasColumn('website_quote_requests', 'assigned_to')) {
            $relations[] = 'assignedUser';
        }
        if (Schema::hasColumn('website_quote_requests', 'converted_client_id')) {
            $relations[] = 'convertedClient';
        }
        if (Schema::hasColumn('website_quote_requests', 'converted_quotation_id')) {
            $relations[] = 'convertedQuotation';
        }

        $lead = WebsiteQuoteRequest::query()->with($relations)->findOrFail($id);

        $billingSummary = [
            'has_client' => false,
            'user_id' => null,
            'invoice_count' => 0,
            'invoice_pending' => 0,
            'invoice_completed' => 0,
            'receipt_count' => 0,
            'received_amount' => 0.0,
            'recent_invoices' => collect(),
            'recent_receipts' => collect(),
            'billing_status_label' => __('ยังไม่เชื่อมบิล'),
        ];

        $convertedClientId = $lead->converted_client_id ?? null;
        if ($convertedClientId) {
            $client = Client::query()->find($convertedClientId);
            if ($client && $client->user_id) {
                $userId = (int) $client->user_id;
                $billingSummary['has_client'] = true;
                $billingSummary['user_id'] = $userId;

                if (Schema::hasTable('invoice_new')) {
                    $invoices = InvoiceNew::query()
                        ->where('client_id', $userId)
                        ->orderByDesc('id')
                        ->limit(10)
                        ->get();

                    $billingSummary['recent_invoices'] = $invoices;
                    $billingSummary['invoice_count'] = InvoiceNew::query()->where('client_id', $userId)->count();
                    $billingSummary['invoice_pending'] = InvoiceNew::query()->where('client_id', $userId)->where('status', InvoiceNew::STATUS_PENDING)->count();
                    $billingSummary['invoice_completed'] = InvoiceNew::query()->where('client_id', $userId)->where('status', InvoiceNew::STATUS_COMPLETED)->count();
                }

                if (Schema::hasTable('receipts')) {
                    $receipts = Receipt::query()
                        ->where('client_id', $userId)
                        ->orderByDesc('id')
                        ->limit(10)
                        ->get();

                    $billingSummary['recent_receipts'] = $receipts;
                    $billingSummary['receipt_count'] = Receipt::query()->where('client_id', $userId)->count();
                    $billingSummary['received_amount'] = (float) Receipt::query()
                        ->where('client_id', $userId)
                        ->sum('actual_received_amount');
                }

                $billingSummary['billing_status_label'] = $this->deriveBillingStatusLabel(
                    (int) $billingSummary['invoice_count'],
                    (int) $billingSummary['receipt_count'],
                    (float) $billingSummary['received_amount']
                );
            }
        }

        $parentId = $this->resolveParentId();
        $staffUsers = User::query()
            ->where(function ($q) use ($parentId): void {
                $q->where('parent_id', $parentId)->orWhere('id', $parentId);
            })
            ->where('type', '!=', 'client')
            ->where('type', '!=', 'security guard')
            ->orderBy('name')
            ->get();

        $clients = Client::query()
            ->with('users')
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $quotations = Schema::hasTable('quotations')
            ? Quotation::query()->orderByDesc('id')->limit(200)->get()
            : collect();

        return view('marketing.pipeline.show', [
            'lead' => $lead,
            'followUpLogs' => Schema::hasTable('lead_follow_up_logs') ? $lead->followUpLogs : collect(),
            'billingSummary' => $billingSummary,
            'statusOptions' => $this->thaiStatusOptions(),
            'stageOptions' => $this->thaiStageOptions(),
            'channelOptions' => $this->thaiChannelOptions(),
            'staffUsers' => $staffUsers,
            'clients' => $clients,
            'quotations' => $quotations,
        ]);
    }

    public function updateStage(Request $request, int $id): RedirectResponse
    {
        if (!$this->canAccess('edit website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $lead = WebsiteQuoteRequest::query()->findOrFail($id);

        $isLost = in_array('lost', [$request->input('status'), $request->input('deal_stage')], true);

        $validated = $request->validate([
            'lead_channel' => 'nullable|string|max:30',
            'status' => 'nullable|string|max:30',
            'deal_stage' => 'nullable|string|max:40',
            'assigned_to' => 'nullable|integer|exists:users,id',
            'follow_up_date' => 'nullable|date',
            'visit_date' => 'nullable|date',
            // Laravel ตัดช่องว่างหน้าหลังให้ก่อนตรวจ ช่องว่างล้วนจึงถือว่าไม่ได้กรอก
            'lost_reason' => ($isLost ? 'required|string|min:5' : 'nullable|string') . '|max:2000',
            'converted_client_id' => 'nullable|integer|exists:clients,id',
            'converted_quotation_id' => 'nullable|integer|exists:quotations,id',
            'response_note' => 'nullable|string|max:5000',
        ], [
            'lost_reason.required' => __('กรุณาระบุเหตุผลที่ปิดการขายไม่สำเร็จ'),
            'lost_reason.min' => __('เหตุผลต้องยาวอย่างน้อย 5 ตัวอักษร'),
        ]);

        if (($validated['status'] ?? null) === WebsiteQuoteRequest::STATUS_WON && empty($validated['deal_stage'])) {
            $validated['deal_stage'] = 'signed';
        } elseif (($validated['status'] ?? null) === WebsiteQuoteRequest::STATUS_LOST && empty($validated['deal_stage'])) {
            $validated['deal_stage'] = 'lost';
        }

        $updateData = [];
        foreach ($validated as $col => $val) {
            if (Schema::hasColumn('website_quote_requests', $col)) {
                $updateData[$col] = ($val === '') ? null : $val;
            }
        }

        DB::transaction(function () use ($lead, $updateData, $isLost, $validated): void {
            $wasLost = $lead->status === WebsiteQuoteRequest::STATUS_LOST || $lead->deal_stage === 'lost';
            $reasonChanged = $isLost && (string) $lead->lost_reason !== (string) $validated['lost_reason'];
            if (!empty($updateData)) {
                $lead->update($updateData);
            }
            if ($isLost && (!$wasLost || $reasonChanged)) {
                LeadFollowUpLog::create([
                    'parent_id' => $this->resolveParentId(),
                    'website_quote_request_id' => $lead->id,
                    'contacted_by' => Auth::id(),
                    'contacted_at' => Carbon::now(),
                    'channel' => 'system',
                    'outcome' => 'ปิดการขายไม่สำเร็จ: ' . $validated['lost_reason'],
                ]);
            }
        });

        return redirect()
            ->route('marketing.pipeline.show', $lead->id)
            ->with('success', __('Lead details saved.'));
    }

    public function storeFollowUp(Request $request, int $id): RedirectResponse
    {
        if (!$this->canAccess('edit website quote request')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $lead = WebsiteQuoteRequest::query()->findOrFail($id);

        $validated = $request->validate([
            'contacted_at' => 'nullable|date',
            'channel' => 'required|string|max:30',
            'outcome' => 'required|string|max:5000',
            'next_follow_up_date' => 'nullable|date',
            'next_action' => 'nullable|string|max:2000',
        ]);

        $contactedAt = !empty($validated['contacted_at'])
            ? Carbon::parse($validated['contacted_at'])
            : Carbon::now();

        LeadFollowUpLog::query()->create([
            'parent_id' => $this->resolveParentId(),
            'website_quote_request_id' => (int) $lead->id,
            'contacted_by' => Auth::id(),
            'contacted_at' => $contactedAt,
            'channel' => $validated['channel'],
            'outcome' => $validated['outcome'],
            'next_follow_up_date' => $validated['next_follow_up_date'] ?? null,
            'next_action' => $validated['next_action'] ?? null,
        ]);

        $leadUpdates = [];
        if (Schema::hasColumn('website_quote_requests', 'last_contacted_at')) {
            $leadUpdates['last_contacted_at'] = $contactedAt;
        }
        if (
            Schema::hasColumn('website_quote_requests', 'follow_up_date')
            && array_key_exists('next_follow_up_date', $validated)
            && !empty($validated['next_follow_up_date'])
        ) {
            $leadUpdates['follow_up_date'] = $validated['next_follow_up_date'];
        }
        if (
            Schema::hasColumn('website_quote_requests', 'status')
            && ($lead->status === WebsiteQuoteRequest::STATUS_NEW || empty($lead->status))
        ) {
            $leadUpdates['status'] = WebsiteQuoteRequest::STATUS_CONTACTED;
        }

        if (!empty($leadUpdates)) {
            $lead->update($leadUpdates);
        }

        return redirect()
            ->route('marketing.pipeline.show', $lead->id)
            ->with('success', __('Follow-up saved.'));
    }

    /**
     * Build billing status map keyed by website_quote_requests.id by bridging clients.id -> clients.user_id.
     *
     * @param  array<int, WebsiteQuoteRequest>  $leads
     * @return array<int, array<string, mixed>>
     */
    private function buildBillingStatusMap(array $leads): array
    {
        $map = [];
        $clientIds = [];

        foreach ($leads as $lead) {
            $cid = (int) ($lead->converted_client_id ?? 0);
            if ($cid > 0) {
                $clientIds[$cid] = $cid;
            }
        }

        if (empty($clientIds)) {
            foreach ($leads as $lead) {
                $map[(int) $lead->id] = [
                    'label' => __('ยังไม่เชื่อมบิล'),
                    'badge' => 'secondary',
                    'invoice_count' => 0,
                    'receipt_count' => 0,
                    'received_amount' => 0.0,
                ];
            }

            return $map;
        }

        $clientUserMap = Client::query()
            ->whereIn('id', array_values($clientIds))
            ->pluck('user_id', 'id')
            ->all();

        $userIds = array_values(array_filter(array_unique(array_map('intval', $clientUserMap))));

        $invoiceStats = [];
        if (!empty($userIds) && Schema::hasTable('invoice_new')) {
            $rows = DB::table('invoice_new')
                ->select('client_id', DB::raw('COUNT(*) as invoice_count'))
                ->whereIn('client_id', $userIds)
                ->groupBy('client_id')
                ->get();

            foreach ($rows as $row) {
                $invoiceStats[(int) $row->client_id] = (int) $row->invoice_count;
            }
        }

        $receiptStats = [];
        if (!empty($userIds) && Schema::hasTable('receipts')) {
            $rows = DB::table('receipts')
                ->select(
                    'client_id',
                    DB::raw('COUNT(*) as receipt_count'),
                    DB::raw('COALESCE(SUM(actual_received_amount), 0) as received_total')
                )
                ->whereIn('client_id', $userIds)
                ->groupBy('client_id')
                ->get();

            foreach ($rows as $row) {
                $receiptStats[(int) $row->client_id] = [
                    'count' => (int) $row->receipt_count,
                    'amount' => (float) $row->received_total,
                ];
            }
        }

        foreach ($leads as $lead) {
            $cid = (int) ($lead->converted_client_id ?? 0);
            $userId = $cid > 0 ? (int) ($clientUserMap[$cid] ?? 0) : 0;

            if ($userId <= 0) {
                $map[(int) $lead->id] = [
                    'label' => __('ยังไม่เชื่อมบิล'),
                    'badge' => 'secondary',
                    'invoice_count' => 0,
                    'receipt_count' => 0,
                    'received_amount' => 0.0,
                ];
                continue;
            }

            $invCount = $invoiceStats[$userId] ?? 0;
            $recCount = $receiptStats[$userId]['count'] ?? 0;
            $recAmount = $receiptStats[$userId]['amount'] ?? 0.0;

            $badge = 'warning';
            if ($recAmount > 0) {
                $badge = 'success';
            } elseif ($invCount > 0) {
                $badge = 'info';
            }

            $map[(int) $lead->id] = [
                'label' => $this->deriveBillingStatusLabel($invCount, $recCount, $recAmount),
                'badge' => $badge,
                'invoice_count' => $invCount,
                'receipt_count' => $recCount,
                'received_amount' => $recAmount,
            ];
        }

        return $map;
    }

    private function deriveBillingStatusLabel(int $invoiceCount, int $receiptCount, float $receivedAmount): string
    {
        if ($receivedAmount > 0) {
            return __('รับชำระแล้ว');
        }
        if ($receiptCount > 0) {
            return __('ออกใบเสร็จแล้ว');
        }
        if ($invoiceCount > 0) {
            return __('วางบิลแล้ว');
        }

        return __('ยังไม่วางบิล');
    }

    /**
     * @return array<string, string>
     */
    private function thaiStatusOptions(): array
    {
        $options = [];
        foreach (WebsiteQuoteRequest::STATUSES as $key => $fallback) {
            $options[$key] = self::STATUS_LABELS_TH[$key] ?? __($fallback);
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private function thaiStageOptions(): array
    {
        $options = [];
        foreach (WebsiteQuoteRequest::DEAL_STAGES as $key => $fallback) {
            $options[$key] = self::STAGE_LABELS_TH[$key] ?? __($fallback);
        }

        return $options;
    }

    /**
     * TOR SYS-17.5: ช่องทางจากรายการกลางที่ tenant แก้ได้ (general_settings.lead_channels)
     *
     * @return array<string, string>
     */
    private function thaiChannelOptions(): array
    {
        return \App\Support\LeadChannelCatalog::options();
    }

    private function canAccess(string $permission): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        return $user->can($permission) || $user->hasRole('super admin') || $user->hasRole('owner');
    }

    private function resolveParentId(): int
    {
        $user = Auth::user();
        if ($user instanceof User && method_exists($user, 'parentId')) {
            return (int) $user->parentId();
        }

        return (int) ($user?->parent_id ?: ($user?->id ?: 2));
    }
}
