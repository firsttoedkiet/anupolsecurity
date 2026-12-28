<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\PersonnelRequest;
use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\User;
use App\Services\Marketing\DocumentSequenceService;
use App\Services\Marketing\MarketingWorkflowLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class MarketingWorkflowController extends Controller
{
    public function __construct(
        protected MarketingWorkflowLogService $workflowLog
    ) {}

    // =========================================================================
    // PHASE 1: SITE SURVEY (MK <-> OP <-> PATROL)
    // =========================================================================

    public function patrolInbox(Request $request): View
    {
        $user = Auth::user();
        $parentId = (int) parentId();
        $roleType = strtolower(trim((string) ($user->type ?? '')));
        $isPatrolOnly = $roleType === 'patrol';

        $query = SiteSurveyInfo::query()
            ->where('parent_id', $parentId)
            ->with(['client.user', 'patrolUser'])
            ->orderByDesc('id');

        if ($isPatrolOnly) {
            $query->where('patrol_user_id', (int) $user->id);
        } else {
            $statusFilter = $request->query('status');
            if (!empty($statusFilter) && $statusFilter !== 'all') {
                $query->where('status', $statusFilter);
            }
        }

        $surveys = $query->paginate(20)->withQueryString();

        return view('marketing.workflow.patrol-inbox', [
            'surveys' => $surveys,
            'isPatrolOnly' => $isPatrolOnly,
            'statusFilter' => (string) $request->query('status', 'all'),
        ]);
    }

    public function assignPatrol(Request $request, int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $survey = SiteSurveyInfo::query()->where('parent_id', $parentId)->findOrFail($id);

        $data = $request->validate([
            'patrol_user_id' => 'required|integer|exists:users,id',
            'appointment_at' => 'nullable|date',
            'note' => 'nullable|string|max:1000',
        ]);

        $fromStatus = (string) $survey->status;
        $survey->patrol_user_id = (int) $data['patrol_user_id'];
        $survey->assigned_to = (int) $data['patrol_user_id'];
        if (!empty($data['appointment_at'])) {
            $survey->appointment_at = Carbon::parse($data['appointment_at']);
        }
        $survey->status = SiteSurveyInfo::STATUS_PATROL_ASSIGNED;
        $survey->op_review_status = 'pending';
        $survey->save();

        $patrolUser = User::query()->find((int) $data['patrol_user_id']);
        $note = trim(($data['note'] ?? '') . ($patrolUser ? ' [' . __('สายตรวจ: :name', ['name' => $patrolUser->name]) . ']' : ''));

        $this->workflowLog->record(
            $parentId,
            'site_survey',
            (int) $survey->id,
            'assign_patrol',
            $fromStatus,
            $survey->status,
            $note
        );

        $this->workflowLog->notifyUser(
            $parentId,
            (int) $data['patrol_user_id'],
            'survey_assigned_patrol',
            __('มอบหมายงานสำรวจหน้างาน') . ': ' . ($survey->survey_no ?: ('#' . $survey->id)),
            ($survey->establishment_name ?: '-') . ' | ' . ($survey->location ?: '-'),
            route('site-survey-info.show', $survey->id),
            'site_survey_infos',
            (int) $survey->id
        );

        return redirect()->back()->with('success', __('มอบหมายสายตรวจและส่งแจ้งเตือนเรียบร้อยแล้ว'));
    }

    public function patrolAccept(int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $survey = SiteSurveyInfo::query()->where('parent_id', $parentId)->findOrFail($id);

        $fromStatus = (string) $survey->status;
        $survey->patrol_accepted_at = $survey->patrol_accepted_at ?? Carbon::now();
        $survey->patrol_started_at = Carbon::now();
        $survey->status = SiteSurveyInfo::STATUS_IN_PROGRESS;
        $survey->save();

        $this->workflowLog->record(
            $parentId,
            'site_survey',
            (int) $survey->id,
            'patrol_accept',
            $fromStatus,
            $survey->status,
            __('สายตรวจรับงานและเริ่มลงพื้นที่สำรวจ')
        );

        return redirect()->back()->with('success', __('รับงานสำรวจหน้างานเรียบร้อยแล้ว'));
    }

    public function patrolSubmit(Request $request, int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $survey = SiteSurveyInfo::query()->where('parent_id', $parentId)->findOrFail($id);

        if (in_array($survey->status, ['patrol_completed', 'returned'], true)) {
            return redirect()
                ->route('marketing.v24.patrol.survey', $survey->id)
                ->with('info', __('ใบสำรวจนี้ส่งให้ฝ่ายปฏิบัติการตรวจสอบแล้ว ส่งซ้ำไม่ได้'));
        }

        $data = $request->validate([
            'guard_headcount' => 'required|integer|min:1|max:5000',
            'shift_info' => 'required|string|max:255',
            'equipment_notes' => 'nullable|string|max:2000',
            'equipment_items' => 'nullable|array',
            'equipment_items.*.stock_item_id' => 'nullable|integer|exists:stock_items,id',
            'equipment_items.*.quantity' => 'nullable|integer|min:1',
            'equipment_items.*.unit' => 'nullable|string|max:30',
            'special_points' => 'nullable|string|max:2000',
            'survey_result_notes' => 'nullable|string|max:3000',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $structuredEquip = [];
        $composedParts = [];
        foreach ((array) ($data['equipment_items'] ?? []) as $eqRow) {
            if (empty($eqRow['stock_item_id'])) {
                continue;
            }
            $si = StockItem::find((int) $eqRow['stock_item_id']);
            if (!$si) {
                continue;
            }
            $q = max(1, (int) ($eqRow['quantity'] ?? 1));
            $u = trim((string) ($eqRow['unit'] ?? 'ชิ้น')) ?: 'ชิ้น';
            $structuredEquip[] = [
                'stock_item_id' => (int) $si->id,
                'name' => (string) $si->name,
                'quantity' => $q,
                'unit' => $u,
            ];
            $composedParts[] = $si->name . ' ' . $q . ' ' . $u;
        }

        $fromStatus = (string) $survey->status;
        $survey->guard_headcount = (int) $data['guard_headcount'];
        $survey->shift_info = $data['shift_info'];
        if (!empty($structuredEquip) && Schema::hasColumn('site_survey_infos', 'equipment_items')) {
            $survey->equipment_items = $structuredEquip;
        }
        $survey->equipment_notes = !empty($data['equipment_notes'])
            ? $data['equipment_notes']
            : (!empty($composedParts) ? implode(', ', $composedParts) : $survey->equipment_notes);
        $survey->special_points = $data['special_points'] ?? $survey->special_points;
        $survey->survey_result_notes = $data['survey_result_notes'] ?? $survey->survey_result_notes;
        if (isset($data['latitude'])) {
            $survey->latitude = $data['latitude'];
        }
        if (isset($data['longitude'])) {
            $survey->longitude = $data['longitude'];
        }
        $survey->patrol_submitted_at = Carbon::now();
        $survey->surveyed_at = Carbon::now();
        $survey->surveyor_name = $survey->surveyor_name ?: (string) (Auth::user()->name ?? '');
        $survey->status = SiteSurveyInfo::STATUS_PATROL_COMPLETED;
        $survey->op_review_status = 'pending';
        $survey->save();

        $this->workflowLog->record(
            $parentId,
            'site_survey',
            (int) $survey->id,
            'patrol_submit',
            $fromStatus,
            $survey->status,
            __('กำลังพล :count คน | กะ: :shift', ['count' => $survey->guard_headcount, 'shift' => $survey->shift_info])
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Operations', 'manager'],
            'survey_patrol_submitted',
            __('สายตรวจส่งผลสำรวจ รอฝ่ายปฏิบัติการตรวจสอบ') . ': ' . ($survey->survey_no ?: ('#' . $survey->id)),
            ($survey->establishment_name ?: '-') . ' | ' . __('กำลังพล :count คน', ['count' => $survey->guard_headcount]),
            route('site-survey-info.show', $survey->id),
            'site_survey_infos',
            (int) $survey->id
        );

        return redirect()->back()->with('success', __('บันทึกและส่งผลสำรวจให้ฝ่ายปฏิบัติการตรวจสอบเรียบร้อยแล้ว'));
    }

    public function opReviewSurvey(Request $request, int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $survey = SiteSurveyInfo::query()->where('parent_id', $parentId)->findOrFail($id);

        $data = $request->validate([
            'decision' => 'required|in:approve,return',
            'op_review_note' => 'required_if:decision,return|nullable|string|max:2000',
        ]);

        $fromStatus = (string) $survey->status;
        $survey->op_reviewed_by = (int) Auth::id();
        $survey->op_reviewed_at = Carbon::now();
        $survey->op_review_note = $data['op_review_note'] ?? null;

        if ($data['decision'] === 'approve') {
            $survey->op_review_status = 'approved';
            $survey->status = SiteSurveyInfo::STATUS_RETURNED;
            $survey->save();

            $this->workflowLog->record(
                $parentId,
                'site_survey',
                (int) $survey->id,
                'op_approve',
                $fromStatus,
                $survey->status,
                $data['op_review_note'] ?: __('ฝ่ายปฏิบัติการตรวจสอบครบถ้วน ส่งผลสำรวจให้ฝ่ายการตลาดแล้ว')
            );

            $this->workflowLog->notifyRoles(
                $parentId,
                ['Marketing'],
                'survey_op_approved',
                __('ผลสำรวจหน้างานผ่านการตรวจสอบแล้ว') . ': ' . ($survey->survey_no ?: ('#' . $survey->id)),
                ($survey->establishment_name ?: '-') . ' | ' . __('พร้อมจัดทำใบเสนอราคา'),
                route('site-survey-info.show', $survey->id),
                'site_survey_infos',
                (int) $survey->id
            );

            return redirect()->back()->with('success', __('ยืนยันผลสำรวจครบถ้วนและส่งให้ฝ่ายการตลาดเรียบร้อยแล้ว'));
        }

        // Return to Patrol for correction
        $survey->op_review_status = 'rejected';
        $survey->status = SiteSurveyInfo::STATUS_PATROL_RETURNED;
        $survey->save();

        $this->workflowLog->record(
            $parentId,
            'site_survey',
            (int) $survey->id,
            'op_return',
            $fromStatus,
            $survey->status,
            $data['op_review_note']
        );

        if (!empty($survey->patrol_user_id)) {
            $this->workflowLog->notifyUser(
                $parentId,
                (int) $survey->patrol_user_id,
                'survey_op_returned',
                __('ฝ่ายปฏิบัติการส่งกลับใบสำรวจให้แก้ไข') . ': ' . ($survey->survey_no ?: ('#' . $survey->id)),
                (string) $data['op_review_note'],
                route('site-survey-info.show', $survey->id),
                'site_survey_infos',
                (int) $survey->id
            );
        } else {
            $this->workflowLog->notifyRoles(
                $parentId,
                ['Patrol'],
                'survey_op_returned',
                __('ฝ่ายปฏิบัติการส่งกลับใบสำรวจให้แก้ไข') . ': ' . ($survey->survey_no ?: ('#' . $survey->id)),
                (string) $data['op_review_note'],
                route('site-survey-info.show', $survey->id),
                'site_survey_infos',
                (int) $survey->id
            );
        }

        return redirect()->back()->with('success', __('ส่งกลับใบสำรวจให้สายตรวจแก้ไขเรียบร้อยแล้ว'));
    }

    // =========================================================================
    // PHASE 2: QUOTATION (MK <-> EXECUTIVE <-> CUSTOMER)
    // =========================================================================

    public function submitQuotationToMkManager(Request $request, int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $quotation = Quotation::query()->where('parent_id', $parentId)->findOrFail($id);

        $fromStatus = (string) ($quotation->approval_status ?? 'draft');

        // Support case where Marketing Officer & Marketing Manager are the same person (1-click self-verify -> Executive)
        if ($request->boolean('direct_to_executive') && MarketingWorkflowLogService::isMarketingManager(Auth::user())) {
            $quotation->mk_manager_note = __('หัวหน้าฝ่ายการตลาดจัดทำและตรวจสอบเอง');
            $quotation->mk_manager_reviewed_by = (int) Auth::id();
            $quotation->mk_manager_reviewed_at = Carbon::now();
            $quotation->approval_status = 'pending_executive';
            $quotation->save();

            $this->workflowLog->record(
                $parentId,
                'quotation',
                (int) $quotation->id,
                'mk_manager_approve',
                $fromStatus,
                'pending_executive',
                __('หัวหน้าฝ่ายการตลาดจัดทำและตรวจสอบเอง — ส่งต่อผู้บริหารอนุมัติ') . ' (' . __('ฉบับที่ :rev', ['rev' => ($quotation->revision_no ?: 1)]) . ')'
            );

            $this->workflowLog->notifyRoles(
                $parentId,
                ['CEO', 'Test - CEO', 'owner'],
                'quotation_pending_executive',
                __('ใบเสนอราคารอผู้บริหารอนุมัติ') . ': ' . $quotation->quotation_prefix_id,
                ($quotation->customer_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $quotation->grand_total, 2)]),
                route('marketing.v24.quotation.show', $quotation->id),
                'quotations',
                (int) $quotation->id
            );

            return redirect()->back()->with('success', __('ยืนยันตรวจสอบและส่งใบเสนอราคาให้ผู้บริหารพิจารณาอนุมัติเรียบร้อยแล้ว'));
        }

        $quotation->approval_status = 'pending_mk_manager';
        $quotation->save();

        $this->workflowLog->record(
            $parentId,
            'quotation',
            (int) $quotation->id,
            'submit_mk_manager',
            $fromStatus,
            'pending_mk_manager',
            __('ส่งใบเสนอราคาให้หัวหน้าฝ่ายการตลาดตรวจสอบ') . ' (' . __('ฉบับที่ :rev', ['rev' => ($quotation->revision_no ?: 1)]) . ')'
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Marketing Manager', 'Test - Marketing Manager', 'owner'],
            'quotation_pending_mk_manager',
            __('ใบเสนอราคารอหัวหน้าฝ่ายการตลาดตรวจสอบ') . ': ' . $quotation->quotation_prefix_id,
            ($quotation->customer_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $quotation->grand_total, 2)]),
            route('marketing.v24.quotation.show', $quotation->id),
            'quotations',
            (int) $quotation->id
        );

        return redirect()->back()->with('success', __('ส่งใบเสนอราคาให้หัวหน้าฝ่ายการตลาดตรวจสอบเรียบร้อยแล้ว'));
    }

    public function mkManagerReviewQuotation(Request $request, int $id): RedirectResponse
    {
        if (!MarketingWorkflowLogService::isMarketingManager(Auth::user())) {
            return redirect()->back()->with('error', __('เฉพาะหัวหน้าฝ่ายการตลาดเท่านั้นที่ตรวจสอบใบเสนอราคาได้'));
        }

        $parentId = (int) parentId();
        $quotation = Quotation::query()->where('parent_id', $parentId)->findOrFail($id);

        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'mk_manager_note' => 'required_if:decision,reject|nullable|string|max:2000',
        ]);

        $fromStatus = (string) ($quotation->approval_status ?? 'pending_mk_manager');
        $quotation->mk_manager_note = $data['mk_manager_note'] ?? null;
        $quotation->mk_manager_reviewed_by = (int) Auth::id();
        $quotation->mk_manager_reviewed_at = Carbon::now();

        if ($data['decision'] === 'approve') {
            $quotation->approval_status = 'pending_executive';
            $quotation->save();

            $this->workflowLog->record(
                $parentId,
                'quotation',
                (int) $quotation->id,
                'mk_manager_approve',
                $fromStatus,
                'pending_executive',
                $data['mk_manager_note'] ?: __('หัวหน้าฝ่ายการตลาดตรวจสอบแล้ว ถูกต้อง — ส่งต่อผู้บริหารอนุมัติ')
            );

            $this->workflowLog->notifyRoles(
                $parentId,
                ['CEO', 'Test - CEO', 'owner'],
                'quotation_pending_executive',
                __('ใบเสนอราคารอผู้บริหารอนุมัติ') . ': ' . $quotation->quotation_prefix_id,
                ($quotation->customer_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $quotation->grand_total, 2)]),
                route('marketing.v24.quotation.show', $quotation->id),
                'quotations',
                (int) $quotation->id
            );

            return redirect()->back()->with('success', __('ตรวจสอบใบเสนอราคาถูกต้องและส่งต่อผู้บริหารพิจารณาอนุมัติแล้ว'));
        }

        $quotation->approval_status = 'mk_manager_rejected';
        $quotation->revision_no = ((int) ($quotation->revision_no ?: 1)) + 1;
        $quotation->save();

        $this->workflowLog->record(
            $parentId,
            'quotation',
            (int) $quotation->id,
            'mk_manager_reject',
            $fromStatus,
            'mk_manager_rejected',
            $data['mk_manager_note']
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Marketing', 'Test - Marketing (MK)'],
            'quotation_mk_manager_rejected',
            __('หัวหน้าฝ่ายการตลาดส่งกลับใบเสนอราคาให้แก้ไข') . ': ' . $quotation->quotation_prefix_id,
            (string) $data['mk_manager_note'],
            route('marketing.v24.quotation.show', $quotation->id),
            'quotations',
            (int) $quotation->id
        );

        return redirect()->back()->with('success', __('ส่งกลับใบเสนอราคาพร้อมหมายเหตุให้เจ้าหน้าที่การตลาดแก้ไขแล้ว'));
    }

    public function submitQuotationToExecutive(int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $quotation = Quotation::query()->where('parent_id', $parentId)->findOrFail($id);

        $fromStatus = (string) ($quotation->approval_status ?? 'draft');
        $quotation->approval_status = 'pending_executive';
        $quotation->save();

        $this->workflowLog->record(
            $parentId,
            'quotation',
            (int) $quotation->id,
            'submit_executive',
            $fromStatus,
            'pending_executive',
            __('ส่งใบเสนอราคาให้ผู้บริหารอนุมัติ') . ' (' . __('ฉบับที่ :rev', ['rev' => ($quotation->revision_no ?: 1)]) . ')'
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['CEO', 'owner'],
            'quotation_pending_executive',
            __('ใบเสนอราคารอผู้บริหารอนุมัติ') . ': ' . $quotation->quotation_prefix_id,
            ($quotation->customer_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $quotation->grand_total, 2)]),
            route('quotation.show', encrypt($quotation->id)),
            'quotations',
            (int) $quotation->id
        );

        return redirect()->back()->with('success', __('ส่งใบเสนอราคาให้ผู้บริหารพิจารณาอนุมัติแล้ว'));
    }

    public function executiveReviewQuotation(Request $request, int $id): RedirectResponse
    {
        if (!MarketingWorkflowLogService::isExecutive(Auth::user())) {
            return redirect()->back()->with('error', __('เฉพาะผู้บริหารเท่านั้นที่อนุมัติใบเสนอราคาได้'));
        }

        $parentId = (int) parentId();
        $quotation = Quotation::query()->where('parent_id', $parentId)->findOrFail($id);

        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'executive_note' => 'required_if:decision,reject|nullable|string|max:2000',
        ]);

        $fromStatus = (string) ($quotation->approval_status ?? 'pending_executive');
        $quotation->executive_note = $data['executive_note'] ?? null;
        $quotation->executive_reviewed_by = (int) Auth::id();
        $quotation->executive_reviewed_at = Carbon::now();

        if ($data['decision'] === 'approve') {
            $quotation->approval_status = 'approved';
            $quotation->save();

            $this->workflowLog->record(
                $parentId,
                'quotation',
                (int) $quotation->id,
                'executive_approve',
                $fromStatus,
                'approved',
                $data['executive_note'] ?: __('ผู้บริหารอนุมัติใบเสนอราคา')
            );

            $this->workflowLog->notifyRoles(
                $parentId,
                ['Marketing'],
                'quotation_executive_approved',
                __('ผู้บริหารอนุมัติใบเสนอราคาแล้ว') . ': ' . $quotation->quotation_prefix_id,
                trim(($quotation->customer_name ?: '-') . ($data['executive_note'] ? ' | ' . __('หมายเหตุ: :note', ['note' => $data['executive_note']]) : '')),
                route('quotation.show', encrypt($quotation->id)),
                'quotations',
                (int) $quotation->id
            );

            return redirect()->back()->with('success', __('อนุมัติใบเสนอราคาและแจ้งฝ่ายการตลาดเรียบร้อยแล้ว'));
        }

        $quotation->approval_status = 'rejected';
        $quotation->revision_no = ((int) ($quotation->revision_no ?: 1)) + 1;
        $quotation->save();

        $this->workflowLog->record(
            $parentId,
            'quotation',
            (int) $quotation->id,
            'executive_reject',
            $fromStatus,
            'rejected',
            $data['executive_note']
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Marketing', 'Test - Marketing (MK)', 'Marketing Manager', 'Test - Marketing Manager'],
            'quotation_executive_rejected',
            __('ผู้บริหารส่งกลับใบเสนอราคาให้แก้ไข') . ': ' . $quotation->quotation_prefix_id,
            (string) $data['executive_note'],
            route('marketing.v24.quotation.show', $quotation->id),
            'quotations',
            (int) $quotation->id
        );

        return redirect()->back()->with('success', __('ส่งกลับใบเสนอราคาพร้อมหมายเหตุให้ฝ่ายการตลาดและแจ้งหัวหน้าฝ่ายการตลาดแล้ว'));
    }

    public function quotationCustomerResponse(Request $request, int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $quotation = Quotation::query()->where('parent_id', $parentId)->findOrFail($id);

        $data = $request->validate([
            'decision' => 'required|in:accepted,rejected',
            'customer_rejection_reason' => 'required_if:decision,rejected|nullable|string|max:2000',
            'needs_resurvey' => 'nullable|boolean',
        ]);

        $fromStatus = (string) ($quotation->customer_status ?? 'pending');

        if ($data['decision'] === 'accepted') {
            $quotation->customer_status = 'accepted';
            $quotation->customer_rejection_reason = null;
            $quotation->needs_resurvey = false;
            $quotation->save();

            $this->workflowLog->record(
                $parentId,
                'quotation',
                (int) $quotation->id,
                'customer_accept',
                $fromStatus,
                'accepted',
                __('ลูกค้ายอมรับข้อเสนอตามใบเสนอราคา — พร้อมจัดทำสัญญา')
            );

            return redirect()->back()->with('success', __('บันทึกผลลูกค้ายอมรับใบเสนอราคาแล้ว สามารถกดสร้างสัญญาได้ทันที'));
        }

        $needsResurvey = !empty($data['needs_resurvey']);
        $quotation->customer_status = 'rejected';
        $quotation->customer_rejection_reason = $data['customer_rejection_reason'];
        $quotation->needs_resurvey = $needsResurvey;
        if (!$needsResurvey) {
            // Loop A: revise quotation and re-submit to executive
            $quotation->approval_status = 'draft';
            $quotation->revision_no = ((int) ($quotation->revision_no ?: 1)) + 1;
        }
        $quotation->save();

        $this->workflowLog->record(
            $parentId,
            'quotation',
            (int) $quotation->id,
            'customer_reject',
            $fromStatus,
            'rejected',
            $data['customer_rejection_reason'] . ($needsResurvey ? ' [' . __('ต้องสำรวจหน้างานใหม่') . ']' : ' [' . __('ปรับปรุงใบเสนอราคาใหม่') . ']')
        );

        // Draw.io: ระบบแจ้งเตือนผู้บริหาร เมื่อลูกค้าไม่ยอมรับข้อเสนอ
        $this->workflowLog->notifyRoles(
            $parentId,
            ['CEO', 'owner'],
            'quotation_customer_rejected',
            __('ลูกค้าไม่ยอมรับใบเสนอราคา') . ': ' . $quotation->quotation_prefix_id,
            ($quotation->customer_name ?: '-') . ' | ' . __('เหตุผล: :reason', ['reason' => $data['customer_rejection_reason']]),
            route('quotation.show', encrypt($quotation->id)),
            'quotations',
            (int) $quotation->id
        );

        if ($needsResurvey) {
            return redirect()
                ->route('site-survey-info.create', ['client_id' => $quotation->client_id, 'quotation_id' => $quotation->id])
                ->with('success', __('บันทึกเหตุผลและแจ้งเตือนผู้บริหารแล้ว — กรุณาจัดทำใบสำรวจหน้างานใหม่'));
        }

        return redirect()->back()->with('success', __('บันทึกเหตุผลและแจ้งเตือนผู้บริหารแล้ว — สามารถแก้ไขใบเสนอราคาและส่งอนุมัติใหม่ได้'));
    }

    public function createContractFromQuotation(int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $quotation = Quotation::query()
            ->where('parent_id', $parentId)
            ->with(['items', 'siteSurvey'])
            ->findOrFail($id);

        $clientRecord = Client::query()
            ->where('parent_id', $parentId)
            ->where(function ($q) use ($quotation) {
                $q->where('user_id', $quotation->client_id)->orWhere('id', $quotation->client_id);
            })
            ->first();

        $contract = DB::transaction(function () use ($quotation, $clientRecord, $parentId) {
            $seqService = app(DocumentSequenceService::class);
            $contractNo = $seqService->nextNumber($parentId, 'security_employment_contract', 'A.N.P.');

            $totalGuards = max(1, (int) $quotation->items->sum('total_count'));
            $subtotal = (float) $quotation->items->sum('price_per_month');
            $vatRate = $quotation->vat_included ? 7.00 : 0.00;
            $vatAmount = round($subtotal * ($vatRate / 100), 2);
            $totalAmount = round($subtotal + $vatAmount, 2);
            $settings = function_exists('settings') ? settings() : [];

            $created = SecurityEmploymentContract::create([
                'parent_id' => $parentId,
                'client_id' => $clientRecord ? (int) $clientRecord->id : null,
                'quotation_id' => (int) $quotation->id,
                'contract_no' => $contractNo,
                'contract_date' => Carbon::today(),
                'contractor_company_name' => (string) ($settings['company_name'] ?? 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์ กรุ๊ป จำกัด'),
                'contractor_address' => (string) ($settings['company_address'] ?? '-'),
                'contractor_rep_name' => (string) ($settings['company_rep_name'] ?? 'ผู้มีอำนาจลงนาม'),
                'employer_company_name' => (string) ($quotation->customer_name ?: ($clientRecord->company_name ?? '-')),
                'employer_address' => (string) ($quotation->office_address ?: '-'),
                'employer_rep_name' => (string) ($quotation->contact_person ?: '-'),
                'site_location_detail' => (string) ($quotation->work_location ?: ($quotation->siteSurvey->location ?? '-')),
                'contract_start_date' => Carbon::today(),
                'contract_end_date' => Carbon::today()->addYear()->subDay(),
                'renewal_period_months' => 12,
                'head_count' => 0,
                'head_team_monthly_fee' => 0,
                'guard_count' => min(255, $totalGuards),
                'guard_team_monthly_fee' => $subtotal,
                'subtotal_amount' => $subtotal,
                'vat_rate' => $vatRate,
                'vat_amount' => $vatAmount,
                'total_amount' => $totalAmount,
                'liability_cap_amount' => 50000.00,
                'status' => SecurityEmploymentContract::STATUS_DRAFT,
                'executive_approval_status' => 'draft',
                'customer_sign_status' => 'pending',
                'revision_no' => 1,
                'created_by' => (int) Auth::id(),
            ]);

            if ($quotation->siteSurvey && empty($quotation->siteSurvey->quotation_id)) {
                $quotation->siteSurvey->quotation_id = (int) $quotation->id;
                $quotation->siteSurvey->save();
            }

            return $created;
        });

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'create_from_quotation',
            null,
            'draft',
            __('สร้างสัญญาจากใบเสนอราคา') . ' ' . $quotation->quotation_prefix_id
        );

        return redirect()
            ->route('security-employment-contract.show', encrypt($contract->id))
            ->with('success', __('สร้างร่างสัญญาจากใบเสนอราคาเรียบร้อยแล้ว กรุณาตรวจสอบและส่งผู้บริหารอนุมัติ'));
    }

    // =========================================================================
    // PHASE 3: CONTRACT (MK <-> EXECUTIVE <-> CUSTOMER)
    // =========================================================================

    public function submitContractToMkManager(Request $request, int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()->where('parent_id', $parentId)->findOrFail($id);

        $fromStatus = (string) ($contract->executive_approval_status ?? 'draft');

        // Support case where Marketing Officer & Marketing Manager are the same person (1-click self-verify -> Executive)
        if ($request->boolean('direct_to_executive') && MarketingWorkflowLogService::isMarketingManager(Auth::user())) {
            $contract->mk_manager_note = __('หัวหน้าฝ่ายการตลาดจัดทำและตรวจสอบเอง');
            $contract->mk_manager_reviewed_by = (int) Auth::id();
            $contract->mk_manager_reviewed_at = Carbon::now();
            $contract->executive_approval_status = 'pending_executive';
            $contract->save();

            $this->workflowLog->record(
                $parentId,
                'contract',
                (int) $contract->id,
                'mk_manager_approve',
                $fromStatus,
                'pending_executive',
                __('หัวหน้าฝ่ายการตลาดจัดทำและตรวจสอบเอง — ส่งต่อผู้บริหารอนุมัติ') . ' (' . __('ฉบับที่ :rev', ['rev' => ($contract->revision_no ?: 1)]) . ')'
            );

            $this->workflowLog->notifyRoles(
                $parentId,
                ['CEO', 'Test - CEO', 'owner'],
                'contract_pending_executive',
                __('สัญญาจ้างรอผู้บริหารอนุมัติ') . ': ' . $contract->contract_no,
                ($contract->employer_company_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $contract->total_amount, 2)]),
                route('marketing.v24.contract.show', $contract->id),
                'security_employment_contracts',
                (int) $contract->id
            );

            return redirect()->back()->with('success', __('ยืนยันตรวจสอบและส่งสัญญาให้ผู้บริหารพิจารณาอนุมัติเรียบร้อยแล้ว'));
        }

        $contract->executive_approval_status = 'pending_mk_manager';
        $contract->save();

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'submit_mk_manager',
            $fromStatus,
            'pending_mk_manager',
            __('ส่งสัญญาให้หัวหน้าฝ่ายการตลาดตรวจสอบ') . ' (' . __('ฉบับที่ :rev', ['rev' => ($contract->revision_no ?: 1)]) . ')'
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Marketing Manager', 'Test - Marketing Manager', 'owner'],
            'contract_pending_mk_manager',
            __('สัญญาจ้างรอหัวหน้าฝ่ายการตลาดตรวจสอบ') . ': ' . $contract->contract_no,
            ($contract->employer_company_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $contract->total_amount, 2)]),
            route('marketing.v24.contract.show', $contract->id),
            'security_employment_contracts',
            (int) $contract->id
        );

        return redirect()->back()->with('success', __('ส่งสัญญาให้หัวหน้าฝ่ายการตลาดตรวจสอบเรียบร้อยแล้ว'));
    }

    public function mkManagerReviewContract(Request $request, int $id): RedirectResponse
    {
        if (!MarketingWorkflowLogService::isMarketingManager(Auth::user())) {
            return redirect()->back()->with('error', __('เฉพาะหัวหน้าฝ่ายการตลาดเท่านั้นที่ตรวจสอบสัญญาได้'));
        }

        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()->where('parent_id', $parentId)->findOrFail($id);

        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'mk_manager_note' => 'required_if:decision,reject|nullable|string|max:2000',
        ]);

        $fromStatus = (string) ($contract->executive_approval_status ?? 'pending_mk_manager');
        $contract->mk_manager_note = $data['mk_manager_note'] ?? null;
        $contract->mk_manager_reviewed_by = (int) Auth::id();
        $contract->mk_manager_reviewed_at = Carbon::now();

        if ($data['decision'] === 'approve') {
            $contract->executive_approval_status = 'pending_executive';
            $contract->save();

            $this->workflowLog->record(
                $parentId,
                'contract',
                (int) $contract->id,
                'mk_manager_approve',
                $fromStatus,
                'pending_executive',
                $data['mk_manager_note'] ?: __('หัวหน้าฝ่ายการตลาดตรวจสอบสัญญาแล้ว ถูกต้อง — ส่งต่อผู้บริหารอนุมัติ')
            );

            $this->workflowLog->notifyRoles(
                $parentId,
                ['CEO', 'Test - CEO', 'owner'],
                'contract_pending_executive',
                __('สัญญาจ้างรอผู้บริหารอนุมัติ') . ': ' . $contract->contract_no,
                ($contract->employer_company_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $contract->total_amount, 2)]),
                route('marketing.v24.contract.show', $contract->id),
                'security_employment_contracts',
                (int) $contract->id
            );

            return redirect()->back()->with('success', __('ตรวจสอบสัญญาถูกต้องและส่งต่อผู้บริหารพิจารณาอนุมัติแล้ว'));
        }

        $contract->executive_approval_status = 'mk_manager_rejected';
        $contract->revision_no = ((int) ($contract->revision_no ?: 1)) + 1;
        $contract->save();

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'mk_manager_reject',
            $fromStatus,
            'mk_manager_rejected',
            $data['mk_manager_note']
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Marketing', 'Test - Marketing (MK)'],
            'contract_mk_manager_rejected',
            __('หัวหน้าฝ่ายการตลาดส่งกลับสัญญาให้แก้ไข') . ': ' . $contract->contract_no,
            (string) $data['mk_manager_note'],
            route('marketing.v24.contract.show', $contract->id),
            'security_employment_contracts',
            (int) $contract->id
        );

        return redirect()->back()->with('success', __('ส่งกลับสัญญาพร้อมหมายเหตุให้เจ้าหน้าที่การตลาดแก้ไขแล้ว'));
    }

    public function submitContractToExecutive(int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()->where('parent_id', $parentId)->findOrFail($id);

        $fromStatus = (string) ($contract->executive_approval_status ?? 'draft');
        $contract->executive_approval_status = 'pending_executive';
        $contract->save();

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'submit_executive',
            $fromStatus,
            'pending_executive',
            __('ส่งสัญญาให้ผู้บริหารพิจารณาอนุมัติ') . ' (' . __('ฉบับที่ :rev', ['rev' => ($contract->revision_no ?: 1)]) . ')'
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['CEO', 'owner'],
            'contract_pending_executive',
            __('สัญญาจ้างรอผู้บริหารอนุมัติ') . ': ' . $contract->contract_no,
            ($contract->employer_company_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $contract->total_amount, 2)]),
            route('security-employment-contract.show', encrypt($contract->id)),
            'security_employment_contracts',
            (int) $contract->id
        );

        return redirect()->back()->with('success', __('ส่งสัญญาให้ผู้บริหารพิจารณาอนุมัติเรียบร้อยแล้ว'));
    }

    public function executiveReviewContract(Request $request, int $id): RedirectResponse
    {
        if (!MarketingWorkflowLogService::isExecutive(Auth::user())) {
            return redirect()->back()->with('error', __('เฉพาะผู้บริหารเท่านั้นที่อนุมัติสัญญาได้'));
        }

        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()->where('parent_id', $parentId)->findOrFail($id);

        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'executive_note' => 'required_if:decision,reject|nullable|string|max:2000',
        ]);

        $fromStatus = (string) ($contract->executive_approval_status ?? 'pending_executive');
        $contract->executive_note = $data['executive_note'] ?? null;
        $contract->executive_reviewed_by = (int) Auth::id();
        $contract->executive_reviewed_at = Carbon::now();

        if ($data['decision'] === 'approve') {
            $contract->executive_approval_status = 'approved';
            $contract->save();

            $this->workflowLog->record(
                $parentId,
                'contract',
                (int) $contract->id,
                'executive_approve',
                $fromStatus,
                'approved',
                $data['executive_note'] ?: __('ผู้บริหารอนุมัติสัญญาเรียบร้อยแล้ว')
            );

            $this->workflowLog->notifyRoles(
                $parentId,
                ['Marketing'],
                'contract_executive_approved',
                __('ผู้บริหารอนุมัติสัญญาแล้ว') . ': ' . $contract->contract_no,
                trim(($contract->employer_company_name ?: '-') . ($data['executive_note'] ? ' | ' . __('หมายเหตุ: :note', ['note' => $data['executive_note']]) : '')),
                route('security-employment-contract.show', encrypt($contract->id)),
                'security_employment_contracts',
                (int) $contract->id
            );

            return redirect()->back()->with('success', __('อนุมัติสัญญาและแจ้งฝ่ายการตลาดเรียบร้อยแล้ว'));
        }

        $contract->executive_approval_status = 'rejected';
        $contract->revision_no = ((int) ($contract->revision_no ?: 1)) + 1;
        $contract->save();

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'executive_reject',
            $fromStatus,
            'rejected',
            $data['executive_note']
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Marketing', 'Test - Marketing (MK)', 'Marketing Manager', 'Test - Marketing Manager'],
            'contract_executive_rejected',
            __('ผู้บริหารส่งกลับสัญญาให้แก้ไข') . ': ' . $contract->contract_no,
            (string) $data['executive_note'],
            route('marketing.v24.contract.show', $contract->id),
            'security_employment_contracts',
            (int) $contract->id
        );

        return redirect()->back()->with('success', __('ส่งกลับสัญญาพร้อมหมายเหตุให้ฝ่ายการตลาดและแจ้งหัวหน้าฝ่ายการตลาดแล้ว'));
    }

    public function sendContractToClient(int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()->where('parent_id', $parentId)->findOrFail($id);

        $fromStatus = (string) ($contract->customer_sign_status ?? 'pending');
        $contract->customer_sign_status = 'sent_to_client';
        $contract->sent_date = $contract->sent_date ?? Carbon::today();
        $contract->save();

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'send_to_client',
            $fromStatus,
            'sent_to_client',
            __('ส่งสัญญาให้ลูกค้าตรวจสอบและลงนาม')
        );

        return redirect()->back()->with('success', __('บันทึกสถานะส่งสัญญาให้ลูกค้าเรียบร้อยแล้ว'));
    }

    public function contractCustomerSign(Request $request, int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->with(['quotation.siteSurvey'])
            ->findOrFail($id);

        $data = $request->validate([
            'decision' => 'required|in:signed,revision_requested',
            'customer_revision_note' => 'required_if:decision,revision_requested|nullable|string|max:2000',
            'signed_attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $fromStatus = (string) ($contract->customer_sign_status ?? 'sent_to_client');

        if ($data['decision'] === 'revision_requested') {
            $contract->customer_sign_status = 'revision_requested';
            $contract->customer_revision_note = $data['customer_revision_note'];
            $contract->executive_approval_status = 'draft';
            $contract->revision_no = ((int) ($contract->revision_no ?: 1)) + 1;
            $contract->save();

            $this->workflowLog->record(
                $parentId,
                'contract',
                (int) $contract->id,
                'client_revision_requested',
                $fromStatus,
                'revision_requested',
                $data['customer_revision_note']
            );

            return redirect()->back()->with('success', __('บันทึกคำขอแก้ไขสัญญาจากลูกค้าแล้ว — กรุณาแก้ไขและส่งผู้บริหารอนุมัติใหม่'));
        }

        // Client Signed! Store optional PDF and trigger parallel post-signing handoffs
        if ($request->hasFile('signed_attachment')) {
            $path = $request->file('signed_attachment')->store('contracts/signed', 'public');
            $contract->signed_attachment = $path;
        }
        $contract->customer_sign_status = 'signed';
        $contract->customer_revision_note = null;
        $contract->signed_received_date = Carbon::today();
        $contract->status = SecurityEmploymentContract::STATUS_PUBLISHED;
        $contract->save();

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'client_signed',
            $fromStatus,
            'signed',
            __('ลูกค้าลงนามสัญญาเรียบร้อยแล้ว — เริ่มขั้นตอนส่งมอบงานให้ฝ่ายการเงินและฝ่ายปฏิบัติการ/คลังสินค้า')
        );

        // Parallel Path 1: Notify Finance for billing preparation
        $this->workflowLog->notifyRoles(
            $parentId,
            ['Finance'],
            'contract_signed_finance',
            __('สัญญาลงนามแล้ว พร้อมทำเอกสารวางบิล') . ': ' . $contract->contract_no,
            ($contract->employer_company_name ?: '-') . ' | ' . __('ยอด :amount บาท/เดือน', ['amount' => number_format((float) $contract->total_amount, 2)]),
            route('invoice-new.batch-create'),
            'security_employment_contracts',
            (int) $contract->id
        );

        // Parallel Path 2: Notify Operations to review & dispatch PR (HR) + Equipment Requisition (Warehouse)
        $this->workflowLog->notifyRoles(
            $parentId,
            ['Operations', 'manager'],
            'contract_signed_operations',
            __('สัญญาลงนามแล้ว — ฝ่ายปฏิบัติการจัดทำใบขอกำลังพลและใบเบิกอุปกรณ์') . ': ' . $contract->contract_no,
            ($contract->employer_company_name ?: '-') . ' | ' . ($contract->site_location_detail ?: '-'),
            route('security-employment-contract.show', encrypt($contract->id)),
            'security_employment_contracts',
            (int) $contract->id
        );

        return redirect()->back()->with('success', __('ยืนยันลูกค้าลงนามสัญญาแล้ว และแจ้งฝ่ายการเงิน + ฝ่ายปฏิบัติการเรียบร้อย'));
    }

    // =========================================================================
    // PHASE 4: POST-SIGNING 3-WAY HANDOFF (BILLING / HR / WAREHOUSE)
    // =========================================================================

    public function handoffBillingToFinance(int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()->where('parent_id', $parentId)->findOrFail($id);

        $alreadySent = \App\Models\MarketingWorkflowLog::query()
            ->where('parent_id', $parentId)
            ->where('subject_type', 'contract')
            ->where('subject_id', $contract->id)
            ->where('action', 'handoff_billing')
            ->exists();

        if ($alreadySent) {
            return redirect()->route('marketing.v24.contract.show', $contract->id)->with('info', __('เอกสารการวางบิลของสัญญานี้ถูกส่งแจ้งเตือนฝ่ายการเงินแล้ว'));
        }

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'handoff_billing',
            $contract->customer_sign_status,
            'billing_sent',
            __('ฝ่ายการตลาดส่งเอกสารการวางบิลให้เจ้าหน้าที่การเงิน')
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Finance'],
            'marketing_billing_handoff',
            __('รับเอกสารการวางบิลจากแผนกการตลาด') . ': ' . $contract->contract_no,
            ($contract->employer_company_name ?: '-') . ' | ' . __('ยอดตามสัญญา :amount บาท', ['amount' => number_format((float) $contract->total_amount, 2)]),
            route('invoice-new.batch-create'),
            'security_employment_contracts',
            (int) $contract->id
        );

        return redirect()->route('marketing.v24.contract.show', $contract->id)->with('success', __('ส่งเอกสารการวางบิลและแจ้งเตือนเจ้าหน้าที่การเงินเรียบร้อยแล้ว'));
    }

    public function confirmInternalManpower(Request $request, int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);

        $uType = strtolower(trim((string) (Auth::user()->type ?? '')));
        if (!in_array($uType, ['operations', 'manager', 'owner', 'super admin'], true)) {
            return redirect()->back()->with('error', __('เฉพาะฝ่ายปฏิบัติการหรือผู้ดูแลระบบเท่านั้นที่ยืนยันการจัดเตรียมกำลังพลได้'));
        }

        $note = trim((string) $request->input('manpower_note', ''));
        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'manpower_internal_ready',
            'signed',
            'manpower_ready',
            $note !== '' ? $note : __('ฝ่ายปฏิบัติการยืนยันใช้กำลังพลสำรองที่มีอยู่แล้ว (ไม่ต้องเปิดใบขอกำลังพลเพิ่ม)')
        );

        return redirect()->route('marketing.v24.contract.show', $contract->id)
            ->with('success', __('บันทึกยืนยันใช้กำลังพลที่มีอยู่แล้วเรียบร้อย'));
    }

    public function handoffPrToHr(int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->with(['quotation.siteSurvey'])
            ->findOrFail($id);

        $survey = $this->resolveLinkedSurvey($contract);
        $user = Auth::user();

        $pr = PersonnelRequest::query()
            ->where('parent_id', $parentId)
            ->where('security_employment_contract_id', $contract->id)
            ->first();

        if (!$pr) {
            $nameParts = preg_split('/\s+/', trim((string) ($user->name ?? 'Operations'))) ?: ['Operations'];
            $totalGuards = (int) ($survey->guard_headcount ?? (($contract->head_count ?? 0) + ($contract->guard_count ?? 0)));

            $pr = PersonnelRequest::create([
                'parent_id' => $parentId,
                'client_id' => $contract->client_id,
                'client_location_id' => $contract->employer_client_location_id,
                'security_employment_contract_id' => (int) $contract->id,
                'site_survey_info_id' => $survey ? (int) $survey->id : null,
                'shift_info' => $survey->shift_info ?? null,
                'status' => 'submitted',
                'document_date' => Carbon::today(),
                'requester_first_name' => $nameParts[0] ?? 'Operations',
                'requester_last_name' => $nameParts[1] ?? '-',
                'requester_position' => (string) ($user->type ?? 'Operations'),
                'requester_department' => 'ฝ่ายปฏิบัติการ (OP)',
                'qty_security_guard_male' => max(1, $totalGuards),
                'qty_security_guard_female' => 0,
                'required_date' => $contract->contract_start_date ?? Carbon::today()->addDays(7),
                'purposes' => ['เปิดหน่วยงานใหม่ตามสัญญา ' . $contract->contract_no . ' (' . ($contract->employer_company_name ?: '-') . ')'],
            ]);
        } else {
            $pr->status = 'submitted';
            if ($survey && empty($pr->site_survey_info_id)) {
                $pr->site_survey_info_id = (int) $survey->id;
                $pr->shift_info = $pr->shift_info ?: $survey->shift_info;
            }
            $pr->save();
        }

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'handoff_pr',
            'signed',
            'pr_sent_hr',
            __('ฝ่ายปฏิบัติการจัดทำและส่งใบขอกำลังพล #:id ให้ฝ่ายบุคคล', ['id' => $pr->id])
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['HR', 'HR(tip)'],
            'op_pr_sent_hr',
            __('รับใบขอกำลังพลเปิดหน่วยงานใหม่') . ': ' . $contract->contract_no,
            ($contract->employer_company_name ?: '-') . ' | ' . __('จำนวน :count คน', ['count' => ((int) $pr->qty_security_guard_male + (int) $pr->qty_security_guard_female)]),
            route('personnel-request.show', $pr->id),
            'personnel_requests',
            (int) $pr->id
        );

        return redirect()->route('personnel-request.show', $pr->id)->with('success', __('สร้าง/ส่งใบขอกำลังพล (#:id) ให้เจ้าหน้าที่ฝ่ายบุคคลเรียบร้อยแล้ว', ['id' => $pr->id]));
    }

    public function handoffEquipmentToWarehouse(Request $request, int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->with(['quotation.siteSurvey'])
            ->findOrFail($id);

        $survey = $this->resolveLinkedSurvey($contract);
        $user = Auth::user();

        $existingReq = StockRequisition::query()
            ->where('parent_id', $parentId)
            ->where('security_employment_contract_id', $contract->id)
            ->first();

        if ($existingReq) {
            return redirect()
                ->route('stock-requisition.show', encrypt($existingReq->id))
                ->with('info', __('ใบเบิกอุปกรณ์ (:no) ถูกส่งให้ฝ่ายคลังสินค้าเรียบร้อยแล้ว', ['no' => $existingReq->requisition_no]));
        }

        $validated = $request->validate([
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'note' => 'nullable|string|max:1000',
            'items' => 'nullable|array',
            'items.*.stock_item_id' => 'required_with:items|integer|exists:stock_items,id',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'items.*.unit' => 'nullable|string|max:20',
            'items.*.remark' => 'nullable|string|max:500',
        ]);

        $req = DB::transaction(function () use ($parentId, $contract, $survey, $user, $validated) {
            $existing = StockRequisition::query()
                ->where('parent_id', $parentId)
                ->where('security_employment_contract_id', $contract->id)
                ->first();

            $equipSummary = $survey && !empty($survey->equipment_notes)
                ? $survey->equipment_notes
                : 'อุปกรณ์เปิดหน่วยงานใหม่ตามสัญญา ' . $contract->contract_no;

            $warehouseId = !empty($validated['warehouse_id'])
                ? (int) $validated['warehouse_id']
                : ($existing->warehouse_id ?? null);

            if (!$existing) {
                $reqNo = method_exists(StockRequisition::class, 'generateRequisitionNo')
                    ? StockRequisition::generateRequisitionNo($parentId)
                    : ('EQU-' . Carbon::now()->format('Ymd') . '-' . str_pad((string) (StockRequisition::query()->max('id') + 1), 4, '0', STR_PAD_LEFT));

                $attrs = [
                    'requisition_no' => $reqNo,
                    'requester_id' => (int) $user->id,
                    'requester_name' => (string) ($user->name ?? 'Operations'),
                    'requester_position' => (string) ($user->type ?? 'Operations'),
                    'requester_affiliation' => 'ฝ่ายปฏิบัติการ (OP)',
                    'purpose' => 'new_unit',
                    'purpose_other' => mb_substr(trim(($validated['note'] ?? '') !== '' ? $validated['note'] : $equipSummary), 0, 190),
                    'warehouse_id' => $warehouseId,
                    'client_location_id' => $contract->employer_client_location_id,
                    'security_employment_contract_id' => (int) $contract->id,
                    'site_survey_info_id' => $survey ? (int) $survey->id : null,
                    'requisition_date' => Carbon::today(),
                    'status' => 'pending',
                    'parent_id' => $parentId,
                    'created_by' => (int) $user->id,
                ];
                if (Schema::hasColumn('stock_requisitions', 'is_payroll_deductible')) {
                    $attrs['is_payroll_deductible'] = false;
                }
                $existing = StockRequisition::create($attrs);
            } else {
                if ($warehouseId) {
                    $existing->warehouse_id = $warehouseId;
                }
                if (!empty($validated['note'])) {
                    $existing->purpose_other = mb_substr($validated['note'], 0, 190);
                }
                $existing->status = 'pending';
                $existing->save();
            }

            if (!empty($validated['items'])) {
                StockRequisitionItem::where('stock_requisition_id', $existing->id)->delete();
                foreach ($validated['items'] as $row) {
                    $stockItem = StockItem::find((int) $row['stock_item_id']);
                    if (!$stockItem) {
                        continue;
                    }
                    StockRequisitionItem::create([
                        'stock_requisition_id' => $existing->id,
                        'stock_item_id' => (int) $stockItem->id,
                        'quantity' => (int) $row['quantity'],
                        'unit' => !empty($row['unit']) ? (string) $row['unit'] : 'ชิ้น',
                        'unit_price' => (float) $stockItem->effectiveGuardDeductPrice(),
                        'remark' => $row['remark'] ?? null,
                    ]);
                }
            }

            return $existing;
        });

        $itemCount = StockRequisitionItem::where('stock_requisition_id', $req->id)->count();

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'handoff_equipment',
            'signed',
            'equipment_sent_wh',
            __('ฝ่ายปฏิบัติการจัดทำและส่งใบเบิกอุปกรณ์ :no ให้ฝ่ายคลังสินค้า', ['no' => $req->requisition_no]) . ($itemCount > 0 ? ' (' . __(':count รายการจากคลัง', ['count' => $itemCount]) . ')' : '')
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Resource', 'Purchasing'],
            'op_equipment_sent_wh',
            __('รับใบเบิกอุปกรณ์เปิดหน่วยงานใหม่') . ': ' . $req->requisition_no,
            ($contract->employer_company_name ?: '-') . ' | ' . ($itemCount > 0 ? __(':count รายการจากคลัง', ['count' => $itemCount]) : ($req->purpose_other ?: '-')),
            route('stock-requisition.show', encrypt($req->id)),
            'stock_requisitions',
            (int) $req->id
        );

        return redirect()->back()->with('success', __('สร้างและส่งใบเบิกอุปกรณ์ (:no) จากคลังสินค้าเรียบร้อยแล้ว', ['no' => $req->requisition_no]));
    }

    private function resolveLinkedSurvey(SecurityEmploymentContract $contract): ?SiteSurveyInfo
    {
        if ($contract->quotation && $contract->quotation->siteSurvey) {
            return $contract->quotation->siteSurvey;
        }

        if (!empty($contract->client_id)) {
            return SiteSurveyInfo::query()
                ->where('parent_id', $contract->parent_id)
                ->where('client_id', $contract->client_id)
                ->orderByDesc('id')
                ->first();
        }

        return null;
    }
}
