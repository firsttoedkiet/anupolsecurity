<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\GuardType;
use App\Models\PersonnelRequest;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Marketing\MarketingWorkflowLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MarketingV24PagesController extends Controller
{
    public function __construct(
        protected MarketingWorkflowLogService $workflowLog
    ) {}

    // =========================================================================
    // 1. INTER-DEPARTMENT WORKSPACE (/marketing/workspace)
    // =========================================================================
    public function workspace(Request $request): View
    {
        if (!Auth::user()->can('manage marketing workspace') && !in_array(Auth::user()->type ?? '', ['super admin', 'owner'], true)) {
            abort(403, __('Permission Denied.'));
        }
        $parentId = (int) parentId();
        $tab = (string) $request->query('tab', 'inbox');
        $docType = (string) $request->query('type', 'all');

        $surveys = SiteSurveyInfo::query()
            ->where('parent_id', $parentId)
            ->visibleTo(Auth::user())
            ->with(['client.user', 'patrolUser'])
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $quotations = Quotation::query()
            ->where('parent_id', $parentId)
            ->with(['items', 'siteSurvey'])
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $contracts = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->with(['quotation' => fn ($q) => $q->where('parent_id', $parentId)])
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        // Build unified workspace rows matching Demo v24 tabs
        $items = collect();
        $authUser = auth()->user();
        $uType = strtolower(trim((string) ($authUser->type ?? '')));
        $isOwnerOrAdmin = in_array($uType, ['super admin', 'owner'], true);
        $displayAs = app(\App\Services\RoleDelegationService::class);
        $isExecRole = ! $isOwnerOrAdmin && $displayAs->inDisplayContext($authUser, fn () => MarketingWorkflowLogService::isExecutive($authUser));
        $isMkMgrRole = ! $isOwnerOrAdmin && ! $isExecRole && $displayAs->inDisplayContext($authUser, fn () => MarketingWorkflowLogService::isMarketingManager($authUser));

        if ($docType === 'all' || $docType === 'survey') {
            foreach ($surveys as $sv) {
                $st = (string) $sv->status;
                if ($isExecRole || $isMkMgrRole) {
                    $bucket = match ($st) {
                        'returned' => 'history',
                        'draft' => 'active',
                        default => 'outbox',
                    };
                } elseif ($isOwnerOrAdmin) {
                    $bucket = match ($st) {
                        'requested', 'patrol_assigned', 'patrol_returned', 'patrol_completed' => 'inbox',
                        'scheduled', 'in_progress' => 'active',
                        'returned' => 'history',
                        default => 'outbox',
                    };
                } else {
                    // Marketing Officer (MK): inbox = OP returned completed survey ready for quotation
                    $bucket = match (true) {
                        $st === 'returned' && empty($sv->quotation_id) => 'inbox',
                        $st === 'returned' && ! empty($sv->quotation_id) => 'history',
                        in_array($st, ['requested', 'scheduled', 'patrol_assigned', 'in_progress', 'patrol_completed', 'patrol_returned'], true) => 'outbox',
                        default => 'active',
                    };
                }
                $items->push([
                    'id' => $sv->id,
                    'code' => $sv->survey_no ?: ('SUR-' . $sv->id),
                    'type' => 'survey',
                    'type_label' => __('ใบสำรวจหน้างาน'),
                    'title' => $sv->establishment_name ?: '-',
                    'subtitle' => $sv->location ?: '-',
                    'status' => $st,
                    'bucket' => $bucket,
                    'updated_at' => $sv->updated_at,
                    'url' => route('marketing.v24.survey.show', $sv->id),
                ]);
            }
        }

        if ($docType === 'all' || $docType === 'quotation') {
            foreach ($quotations as $qt) {
                $app = (string) ($qt->approval_status ?: 'draft');
                $cust = (string) ($qt->customer_status ?: 'pending');
                if ($isExecRole) {
                    $bucket = match (true) {
                        $app === 'pending_executive' => 'inbox',
                        $cust === 'accepted' => 'history',
                        $app === 'approved' => 'active',
                        default => 'outbox',
                    };
                } elseif ($isMkMgrRole) {
                    $bucket = match (true) {
                        $app === 'pending_mk_manager' => 'inbox',
                        $app === 'pending_executive' => 'outbox',
                        $cust === 'accepted' => 'history',
                        default => 'active',
                    };
                } elseif ($isOwnerOrAdmin) {
                    $bucket = match (true) {
                        in_array($app, ['pending_mk_manager', 'mk_manager_rejected', 'pending_executive', 'rejected'], true) => 'inbox',
                        $app === 'draft' || ($app === 'approved' && $cust === 'pending') => 'active',
                        $cust === 'accepted' => 'history',
                        default => 'outbox',
                    };
                } else {
                    // Marketing Officer (MK): inbox = returned for edit OR approved ready for client response
                    $bucket = match (true) {
                        in_array($app, ['mk_manager_rejected', 'rejected'], true) || ($app === 'approved' && $cust === 'pending') => 'inbox',
                        in_array($app, ['pending_mk_manager', 'pending_executive'], true) => 'outbox',
                        $cust === 'accepted' => 'history',
                        default => 'active',
                    };
                }
                $items->push([
                    'id' => $qt->id,
                    'code' => $qt->quotation_prefix_id ?: ('QT-' . $qt->id),
                    'type' => 'quotation',
                    'type_label' => __('ใบเสนอราคา'),
                    'title' => $qt->customer_name ?: '-',
                    'subtitle' => __('ฉบับที่ :rev', ['rev' => ($qt->revision_no ?: 1)]) . ' | ' . __(':amount บาท', ['amount' => number_format((float) $qt->grand_total, 2)]),
                    'status' => $app . ($cust !== 'pending' ? ' / ' . $cust : ''),
                    'bucket' => $bucket,
                    'updated_at' => $qt->updated_at,
                    'url' => route('marketing.v24.quotation.show', $qt->id),
                ]);
            }
        }

        if ($docType === 'all' || $docType === 'contract') {
            foreach ($contracts as $ct) {
                $exec = (string) ($ct->executive_approval_status ?: 'draft');
                $sign = (string) ($ct->customer_sign_status ?: 'pending');
                if ($isExecRole) {
                    $bucket = match (true) {
                        $exec === 'pending_executive' => 'inbox',
                        $sign === 'signed' => 'history',
                        $exec === 'approved' => 'active',
                        default => 'outbox',
                    };
                } elseif ($isMkMgrRole) {
                    $bucket = match (true) {
                        $exec === 'pending_mk_manager' => 'inbox',
                        $exec === 'pending_executive' => 'outbox',
                        $sign === 'signed' => 'history',
                        default => 'active',
                    };
                } elseif ($isOwnerOrAdmin) {
                    $bucket = match (true) {
                        in_array($exec, ['pending_mk_manager', 'mk_manager_rejected', 'pending_executive', 'rejected'], true) || $sign === 'revision_requested' => 'inbox',
                        $exec === 'draft' || $sign === 'sent_to_client' => 'active',
                        $sign === 'signed' => 'history',
                        default => 'outbox',
                    };
                } else {
                    // Marketing Officer (MK): inbox = returned for edit OR approved ready to send to client
                    $bucket = match (true) {
                        in_array($exec, ['mk_manager_rejected', 'rejected'], true) || $sign === 'revision_requested' || ($exec === 'approved' && $sign === 'pending') => 'inbox',
                        in_array($exec, ['pending_mk_manager', 'pending_executive'], true) => 'outbox',
                        $sign === 'signed' => 'history',
                        default => 'active',
                    };
                }
                $items->push([
                    'id' => $ct->id,
                    'code' => $ct->contract_no ?: ('CT-' . $ct->id),
                    'type' => 'contract',
                    'type_label' => __('สัญญาจ้างรักษาความปลอดภัย'),
                    'title' => $ct->employer_company_name ?: '-',
                    'subtitle' => __('ฉบับที่ :rev', ['rev' => ($ct->revision_no ?: 1)]) . ' | ' . __(':amount บาท', ['amount' => number_format((float) $ct->total_amount, 2)]),
                    'status' => $exec . ($sign !== 'pending' ? ' / ' . $sign : ''),
                    'bucket' => $bucket,
                    'updated_at' => $ct->updated_at,
                    'url' => route('marketing.v24.contract.show', $ct->id),
                ]);
            }
        }

        $counts = [
            'inbox' => $items->where('bucket', 'inbox')->count(),
            'active' => $items->where('bucket', 'active')->count(),
            'outbox' => $items->where('bucket', 'outbox')->count(),
            'history' => $items->where('bucket', 'history')->count(),
            'all' => $items->count(),
        ];

        $filtered = ($tab === 'all')
            ? $items->sortByDesc('updated_at')->values()
            : $items->where('bucket', $tab)->sortByDesc('updated_at')->values();

        return view('marketing.v24.workspace', [
            'items' => $filtered,
            'counts' => $counts,
            'tab' => $tab,
            'docType' => $docType,
        ]);
    }

    // =========================================================================
    // 2. SITE SURVEY CREATE (4-Section Demo v24 Form) & DETAIL + PATROL PAGE
    // =========================================================================
    public function surveyCreate(Request $request): RedirectResponse
    {
        return redirect()->route('site-survey-info.create', $request->query());
    }

    public function surveyStore(Request $request): RedirectResponse
    {
        $parentId = (int) parentId();
        $data = $request->validate([
            'client_id' => 'nullable|integer',
            'request_type' => 'required|in:survey,presentation',
            'establishment_name' => 'required|string|max:255',
            'establishment_type' => 'nullable|string|max:255',
            'establishment_type_other' => 'required_if:establishment_type,อื่นๆ|nullable|string|max:255',
            'location' => 'required|string|max:2000',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'employer_representative' => 'nullable|string|max:255',
            'contact_phone' => 'nullable|string|max:64',
            'appointment_at' => 'nullable|date',
            'survey_result_notes' => 'nullable|string|max:2000',
            'submit_action' => 'nullable|in:draft,submit',
        ]);

        $surveyNo = 'SUR-' . Carbon::now()->format('Ymd') . '-' . str_pad((string) (SiteSurveyInfo::query()->max('id') + 1), 4, '0', STR_PAD_LEFT);
        $isSubmit = ($data['submit_action'] ?? 'submit') === 'submit';

        $survey = SiteSurveyInfo::create([
            'parent_id' => $parentId,
            'survey_no' => $surveyNo,
            'client_id' => !empty($data['client_id']) ? (int) $data['client_id'] : null,
            'status' => $isSubmit ? SiteSurveyInfo::STATUS_REQUESTED : 'draft',
            'requested_by' => (int) Auth::id(),
            'establishment_name' => $data['establishment_name'],
            'establishment_type' => (($data['establishment_type'] ?? null) === 'อื่นๆ' && trim((string) ($data['establishment_type_other'] ?? '')) !== '')
                ? trim((string) $data['establishment_type_other'])
                : ($data['establishment_type'] ?? null),
            'location' => $data['location'],
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'employer_representative' => $data['employer_representative'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'appointment_at' => !empty($data['appointment_at']) ? Carbon::parse($data['appointment_at']) : null,
            'survey_date' => Carbon::today(),
            'survey_result_notes' => $data['survey_result_notes'] ?? null,
        ]);

        $this->workflowLog->record(
            $parentId,
            'site_survey',
            (int) $survey->id,
            $isSubmit ? 'submit_survey_request' : 'save_survey_draft',
            null,
            $survey->status,
            ($data['request_type'] === 'presentation' ? __('[นำเสนองานที่หน้างาน]') : __('[สำรวจพื้นที่]')) . ' ' . $survey->establishment_name
        );

        if ($isSubmit) {
            $this->workflowLog->notifyRoles(
                $parentId,
                ['Operations', 'manager'],
                'survey_requested_op',
                __('คำขอสำรวจหน้างานใหม่จากฝ่ายการตลาด') . ': ' . $survey->survey_no,
                $survey->establishment_name . ' | ' . $survey->location,
                route('operations.v24.surveys.show', $survey->id),
                'site_survey_infos',
                (int) $survey->id
            );
        }

        return redirect()
            ->route('marketing.v24.survey.show', $survey->id)
            ->with('success', $isSubmit ? __('ส่งคำขอสำรวจหน้างานไปยังฝ่ายปฏิบัติการเรียบร้อยแล้ว') : __('บันทึกร่างคำขอสำรวจเรียบร้อยแล้ว'));
    }

    public function surveyShow(int $id): View
    {
        $parentId = (int) parentId();
        $survey = SiteSurveyInfo::query()
            ->where('parent_id', $parentId)
            ->visibleTo(Auth::user())
            ->with(['client.user', 'patrolUser', 'opReviewer', 'quotation'])
            ->findOrFail($id);

        return view('marketing.v24.survey-show', [
            'survey' => $survey,
        ]);
    }

    public function opSurveyIndex(Request $request): View|RedirectResponse
    {
        // หน้านี้รวมงานส่งมอบสัญญาของฝ่ายปฏิบัติการด้วย สายตรวจใช้หน้างานสำรวจของตัวเอง
        if (SiteSurveyInfo::limitedToOwn(Auth::user())) {
            return redirect()->route('marketing.workflow.patrol.inbox');
        }

        $parentId = (int) parentId();
        $statusFilter = (string) $request->query('status', 'all');
        $activeTab = (string) $request->query('tab', 'surveys');
        if (!in_array($activeTab, ['surveys', 'handoffs'], true)) {
            $activeTab = 'surveys';
        }

        $query = SiteSurveyInfo::query()
            ->where('parent_id', $parentId)
            ->visibleTo(Auth::user())
            ->with(['client.user', 'patrolUser'])
            ->orderByDesc('id');

        if ($statusFilter !== 'all' && $statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $surveys = $query->paginate(20)->withQueryString();

        $statusCounts = SiteSurveyInfo::query()
            ->where('parent_id', $parentId)
            ->visibleTo(Auth::user())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $pendingSurveyCount = (int) ($statusCounts['requested'] ?? 0) + (int) ($statusCounts['patrol_completed'] ?? 0);

        $signedContracts = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->where('customer_sign_status', 'signed')
            ->with(['items', 'quotation.siteSurvey', 'client.users'])
            ->orderByDesc('signed_received_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $contractIds = $signedContracts->pluck('id')->all();

        $equByContract = $contractIds !== []
            ? StockRequisition::query()
                ->where('parent_id', $parentId)
                ->whereIn('security_employment_contract_id', $contractIds)
                ->where('requisition_scope', 'site')
                ->orderByDesc('id')
                ->get()
                ->unique('security_employment_contract_id')
                ->keyBy('security_employment_contract_id')
            : collect();

        $prByContract = $contractIds !== []
            ? PersonnelRequest::query()
                ->where('parent_id', $parentId)
                ->whereIn('security_employment_contract_id', $contractIds)
                ->orderByDesc('id')
                ->get()
                ->unique('security_employment_contract_id')
                ->keyBy('security_employment_contract_id')
            : collect();

        $manpowerReadyByContract = ($contractIds !== [] && \Illuminate\Support\Facades\Schema::hasTable('marketing_workflow_logs'))
            ? \App\Models\MarketingWorkflowLog::query()
                ->where('parent_id', $parentId)
                ->where('subject_type', 'contract')
                ->where('action', 'manpower_internal_ready')
                ->whereIn('subject_id', $contractIds)
                ->get()
                ->keyBy('subject_id')
            : collect();

        $handoffRows = $signedContracts->map(function (SecurityEmploymentContract $contract) use ($equByContract, $prByContract, $manpowerReadyByContract): array {
            $linkedEqu = $equByContract->get($contract->id);
            $linkedPr = $prByContract->get($contract->id);
            $manpowerReady = $manpowerReadyByContract->has($contract->id);
            $needsEqu = !$linkedEqu || $linkedEqu->isContractDraft();
            $needsManpower = !$linkedPr && !$manpowerReady;
            $isPendingOp = $needsEqu || $needsManpower;

            return [
                'contract' => $contract,
                'linkedEqu' => $linkedEqu,
                'linkedPr' => $linkedPr,
                'manpowerReady' => $manpowerReady,
                'guardNeed' => $contract->requiredHeadcount($contract->quotation?->siteSurvey),
                'needsEqu' => $needsEqu,
                'needsManpower' => $needsManpower,
                'isPendingOp' => $isPendingOp,
            ];
        })->sort(static function (array $a, array $b): int {
            if ($a['isPendingOp'] !== $b['isPendingOp']) {
                return $a['isPendingOp'] ? -1 : 1;
            }

            return ((int) $b['contract']->id) <=> ((int) $a['contract']->id);
        })->values();

        $pendingHandoffCount = $handoffRows->where('isPendingOp', true)->count();
        $isOpOrAdmin = MarketingWorkflowLogService::isOperationsStaff(Auth::user());

        return view('marketing.v24.op-survey-index', [
            'surveys' => $surveys,
            'statusFilter' => $statusFilter,
            'statusCounts' => $statusCounts,
            'activeTab' => $activeTab,
            'handoffRows' => $handoffRows,
            'pendingSurveyCount' => $pendingSurveyCount,
            'pendingHandoffCount' => $pendingHandoffCount,
            'isOpOrAdmin' => $isOpOrAdmin,
        ]);
    }

    public function opSurveyShow(int $id): View
    {
        $parentId = (int) parentId();
        $survey = SiteSurveyInfo::query()
            ->where('parent_id', $parentId)
            ->visibleTo(Auth::user())
            ->with(['client.user', 'patrolUser', 'opReviewer', 'quotation'])
            ->findOrFail($id);

        $patrolUsers = User::query()
            ->where('parent_id', $parentId)
            ->whereIn('type', ['Patrol', 'patrol', 'Operations', 'manager'])
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        return view('marketing.v24.op-survey-show', [
            'survey' => $survey,
            'patrolUsers' => $patrolUsers,
        ]);
    }

    public function patrolSurveyForm(int $id): View
    {
        $parentId = (int) parentId();
        $survey = SiteSurveyInfo::query()
            ->where('parent_id', $parentId)
            ->visibleTo(Auth::user())
            ->with(['client.user', 'patrolUser'])
            ->findOrFail($id);

        // CMK-07: Restrict survey recording form to the assigned Patrol user only (block OP)
        if (!$survey->canOpenPatrolForm(Auth::user())) {
            abort(403, __('เฉพาะสายตรวจที่ได้รับมอบหมายเท่านั้นที่สามารถบันทึกผลสำรวจหน้างานได้'));
        }

        $stockItems = StockItem::query()
            ->where('parent_id', $parentId)
            ->orderBy('name')
            ->get(['id', 'warehouse_id', 'equipment_code', 'name', 'size', 'quantity']);

        $stockItemsJson = $stockItems->map(static function (StockItem $i): array {
            return [
                'id' => (int) $i->id,
                'warehouse_id' => (int) ($i->warehouse_id ?? 0),
                'code' => (string) ($i->equipment_code ?? ''),
                'name' => $i->name . ($i->size ? ' (' . $i->size . ')' : ''),
                'quantity' => (int) $i->quantity,
                'unit' => __('ชิ้น'),
            ];
        })->values();

        return view('marketing.v24.patrol-survey-form', [
            'survey' => $survey,
            'stockItems' => $stockItems,
            'stockItemsJson' => $stockItemsJson,
        ]);
    }

    // =========================================================================
    // 3. QUOTATION 3-STEP CREATE & DEDICATED DETAIL PAGE
    // =========================================================================
    public function quotationCreate(Request $request): RedirectResponse
    {
        return redirect()->route('quotation.create', $request->query());
    }

    public function quotationStore(Request $request): RedirectResponse
    {
        $parentId = (int) parentId();
        $data = $request->validate([
            'site_survey_info_id' => 'nullable|integer',
            'client_id' => 'nullable|integer',
            'quotation_date' => 'required|date',
            'customer_name' => 'required|string|max:191',
            'office_address' => 'nullable|string|max:2000',
            'work_location' => 'nullable|string|max:2000',
            'contact_person' => 'nullable|string|max:191',
            'notes' => 'nullable|string|max:3000',
            'vat_included' => 'nullable|boolean',
            'submit_action' => 'nullable|in:draft,submit_executive',
            'items' => 'required|array|min:1',
            'items.*.position' => 'required|string|max:191',
            'items.*.working_day' => 'nullable|string|max:191',
            'items.*.working_hours' => 'nullable|string|max:191',
            'items.*.day_shift_count' => 'nullable|integer|min:0',
            'items.*.night_shift_count' => 'nullable|integer|min:0',
            'items.*.price_per_person' => 'required|numeric|min:0',
        ]);

        $submitExec = ($data['submit_action'] ?? 'draft') === 'submit_executive';

        $quotation = DB::transaction(function () use ($data, $parentId, $submitExec) {
            $q = Quotation::create([
                'parent_id' => $parentId,
                'quotation_prefix_id' => function_exists('getQuotationPrefix') ? getQuotationPrefix() : ('QT-' . Carbon::now()->format('YmdHis')),
                'client_id' => (int) ($data['client_id'] ?? 0),
                'site_survey_info_id' => !empty($data['site_survey_info_id']) ? (int) $data['site_survey_info_id'] : null,
                'quotation_date' => $data['quotation_date'],
                'customer_name' => $data['customer_name'],
                'office_address' => $data['office_address'] ?? null,
                'work_location' => $data['work_location'] ?? null,
                'contact_person' => $data['contact_person'] ?? null,
                'notes' => $data['notes'] ?? null,
                'vat_included' => !empty($data['vat_included']),
                'approval_status' => $submitExec ? 'pending_executive' : 'draft',
                'customer_status' => 'pending',
                'revision_no' => 1,
            ]);

            foreach ($data['items'] as $row) {
                $day = (int) ($row['day_shift_count'] ?? 0);
                $night = (int) ($row['night_shift_count'] ?? 0);
                $total = max(1, $day + $night);
                $price = (float) ($row['price_per_person'] ?? 0);

                QuotationItem::create([
                    'quotation_id' => $q->id,
                    'working_day' => $row['working_day'] ?? 'จันทร์ - อาทิตย์',
                    'working_hours' => $row['working_hours'] ?? '12 ชม./กะ',
                    'position' => $row['position'],
                    'day_shift_count' => $day,
                    'night_shift_count' => $night,
                    'total_count' => $total,
                    'price_per_person' => $price,
                    'price_per_month' => $total * $price,
                ]);
            }

            if (!empty($q->site_survey_info_id)) {
                SiteSurveyInfo::where('id', $q->site_survey_info_id)->update(['quotation_id' => $q->id]);
            }

            return $q->fresh(['items']);
        });

        $this->workflowLog->record(
            $parentId,
            'quotation',
            (int) $quotation->id,
            $submitExec ? 'submit_executive' : 'create_quotation',
            null,
            $quotation->approval_status,
            ($submitExec ? __('สร้างและส่งใบเสนอราคาให้ผู้บริหารอนุมัติ') : __('บันทึกร่างใบเสนอราคา')) . ' ' . $quotation->quotation_prefix_id
        );

        if ($submitExec) {
            app(\App\Services\Marketing\QuotationApprovalService::class)->notifyExecutives($quotation);
        }

        return redirect()
            ->route('marketing.v24.quotation.show', $quotation->id)
            ->with('success', $submitExec ? __('สร้างและส่งใบเสนอราคาให้ผู้บริหารอนุมัติแล้ว') : __('บันทึกร่างใบเสนอราคาเรียบร้อยแล้ว'));
    }

    public function quotationShow(int $id): View
    {
        $parentId = (int) parentId();
        $quotation = Quotation::query()
            ->where('parent_id', $parentId)
            ->with(['items', 'equipmentItems', 'siteSurvey.patrolUser', 'executiveReviewer', 'discountApprover'])
            ->findOrFail($id);

        $linkedContract = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->where('quotation_id', $quotation->id)
            ->orderByDesc('id')
            ->first();

        return view('marketing.v24.quotation-show', [
            'quotation' => $quotation,
            'linkedContract' => $linkedContract,
            'pendingResurvey' => $quotation->needs_resurvey ? $quotation->pendingResurvey() : null,
            'revisionSnapshots' => app(\App\Services\Marketing\DocumentRevisionService::class)->quotationSnapshots($quotation),
        ]);
    }

    // =========================================================================
    // 4. DEDICATED CONTRACT DETAIL PAGE & 3 POST-SIGNING CONTRACT-WORK PAGES
    // =========================================================================
    public function contractShow(int $id): View
    {
        $parentId = (int) parentId();
        // CMK-23: Always load quotation strictly via exact quotation_id FK scoped by parent_id
        $contract = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->with([
                'items',
                'quotation' => fn ($q) => $q->where('parent_id', $parentId)->with('siteSurvey'),
            ])
            ->findOrFail($id);

        $linkedSurvey = !empty($contract->quotation_id)
            ? $contract->quotation?->siteSurvey
            : ($contract->client_id ? SiteSurveyInfo::where('parent_id', $parentId)->where('client_id', $contract->client_id)->orderByDesc('id')->first() : null);

        $linkedPr = PersonnelRequest::where('parent_id', $parentId)
            ->where('security_employment_contract_id', $contract->id)
            ->first();

        $linkedEqu = StockRequisition::where('parent_id', $parentId)
            ->where('security_employment_contract_id', $contract->id)
            ->where('requisition_scope', 'site')
            ->first();

        $billingHandoffDone = \App\Models\MarketingWorkflowLog::query()
            ->where('parent_id', $parentId)
            ->where('subject_type', 'contract')
            ->where('subject_id', $contract->id)
            ->where('action', 'handoff_billing')
            ->exists();

        $manpowerInternalReady = \App\Models\MarketingWorkflowLog::query()
            ->where('parent_id', $parentId)
            ->where('subject_type', 'contract')
            ->where('subject_id', $contract->id)
            ->where('action', 'manpower_internal_ready')
            ->exists();

        $manpowerHandoffDone = $linkedPr || $manpowerInternalReady || \App\Models\MarketingWorkflowLog::query()
            ->where('parent_id', $parentId)
            ->where('subject_type', 'contract')
            ->where('subject_id', $contract->id)
            ->where('action', 'handoff_op_manpower')
            ->exists();

        $handoffDispatchedLog = \App\Models\MarketingWorkflowLog::query()
            ->where('parent_id', $parentId)
            ->where('subject_type', 'contract')
            ->where('subject_id', $contract->id)
            ->where('action', 'handoff_all_dispatched')
            ->latest('id')
            ->first();

        $equipmentRowCount = $linkedEqu ? 0 : count(app(\App\Services\Marketing\SurveyEquipmentRows::class)
            ->forSignedContract($contract, $linkedSurvey, []));

        return view('marketing.v24.contract-show', [
            'contract' => $contract,
            'linkedSurvey' => $linkedSurvey,
            'linkedPr' => $linkedPr,
            'linkedEqu' => $linkedEqu,
            'billingHandoffDone' => $billingHandoffDone,
            'billingInvoice' => $contract->latestInvoice(),
            'manpowerInternalReady' => $manpowerInternalReady,
            'manpowerHandoffDone' => $manpowerHandoffDone,
            'allHandoffDispatched' => $billingHandoffDone && $manpowerHandoffDone && ($linkedEqu || $equipmentRowCount === 0),
            'handoffDispatchedLog' => $handoffDispatchedLog,
            'equipmentRowCount' => $equipmentRowCount,
        ]);
    }

    public function contractWorkBilling(int $id): RedirectResponse
    {
        return redirect()->route('invoice-new.batch-create', ['contract' => $id]);
    }

    public function contractWorkManpower(int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $linkedPr = PersonnelRequest::where('parent_id', $parentId)
            ->where('security_employment_contract_id', $id)
            ->first();

        if ($linkedPr) {
            return redirect()->route('personnel-request.show', $linkedPr->id);
        }

        return redirect()->route('personnel-request.create', ['contract_id' => $id]);
    }

    public function contractWorkEquipment(int $id): View|RedirectResponse
    {
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->with([
                'items',
                'quotation' => fn ($q) => $q->where('parent_id', $parentId)->with('siteSurvey'),
            ])
            ->findOrFail($id);

        $linkedEqu = StockRequisition::where('parent_id', $parentId)
            ->where('security_employment_contract_id', $contract->id)
            ->where('requisition_scope', 'site')
            ->with(['items.stockItem', 'warehouse'])
            ->first();

        if (!$linkedEqu || $linkedEqu->isContractDraft()) {
            abort_unless(\App\Services\Marketing\MarketingWorkflowLogService::isOperationsStaff(Auth::user()), 403, __('เฉพาะฝ่ายปฏิบัติการเท่านั้นที่ทำขั้นตอนนี้ได้'));
            if ($contract->customer_sign_status !== 'signed') {
                return redirect()->route('marketing.v24.contract.show', $contract->id)
                    ->with('error', __('ส่งมอบงานได้หลังลูกค้าลงนามสัญญาแล้วเท่านั้น'));
            }
        }

        $warehouses = Warehouse::forDropdown();
        $stockItems = StockItem::with(['category', 'warehouse'])
            ->where('parent_id', $parentId)
            ->whereNotNull('warehouse_id')
            ->orderBy('name')
            ->get();

        $stockItemsJson = $stockItems->map(function (StockItem $i) {
            return [
                'id' => (int) $i->id,
                'warehouse_id' => (int) $i->warehouse_id,
                'code' => (string) ($i->equipment_code ?? ''),
                'name' => $i->name . ($i->size ? ' (' . $i->size . ')' : ''),
                'quantity' => (int) $i->quantity,
                'unit_price' => (float) $i->effectiveGuardDeductPrice(),
            ];
        })->values();

        $linkedSurvey = $contract->quotation?->siteSurvey;
        $prefilledRows = $this->buildPrefilledEquipmentRows($linkedEqu, $contract, $linkedSurvey, $stockItems);

        return view('marketing.v24.contract-work-equipment', [
            'contract' => $contract,
            'linkedSurvey' => $linkedSurvey,
            'linkedEqu' => $linkedEqu,
            'warehouses' => $warehouses,
            'stockItems' => $stockItems,
            'stockItemsJson' => $stockItemsJson,
            'prefilledRows' => $prefilledRows,
            'contractQuota' => app(\App\Services\Warehouse\ContractEquipmentResolverService::class)->siteEquipmentQuotaForContract(
                $contract,
                $linkedEqu && $linkedEqu->isContractDraft() ? (int) $linkedEqu->id : null
            ),
        ]);
    }

    /**
     * แถวของใบเบิกในหน้าสัญญา: ใช้ใบเบิกที่มีอยู่ก่อน ถ้ายังไม่มีดึงจากใบเสนอราคาหรือใบสำรวจหน้างาน
     * ร่างที่การตลาดส่งมาจะแสดงของที่ยังจับคู่กับคลังไม่ได้ด้วย ให้ฝ่ายปฏิบัติการเลือกเอง
     */
    private function buildPrefilledEquipmentRows(?StockRequisition $linkedEqu, SecurityEmploymentContract $contract, ?SiteSurveyInfo $survey, $stockItems): array
    {
        $fromDocuments = app(\App\Services\Marketing\SurveyEquipmentRows::class)->forSignedContract($contract, $survey, $stockItems);
        if (!$linkedEqu || ($linkedEqu->isContractDraft() && $linkedEqu->items->isEmpty())) {
            return $fromDocuments;
        }

        $rows = $linkedEqu->items->map(fn ($ei) => [
            'stock_item_id' => (int) $ei->stock_item_id,
            'quantity' => (int) $ei->quantity,
            'unit' => (string) ($ei->unit ?: 'ชิ้น'),
            'remark' => (string) ($ei->remark ?? ''),
        ])->values()->all();

        return $linkedEqu->isContractDraft()
            ? array_merge($rows, array_values(array_filter($fromDocuments, fn ($row) => empty($row['stock_item_id']))))
            : $rows;
    }
}
