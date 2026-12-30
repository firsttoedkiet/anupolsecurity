<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\MarketingWorkflowLog;
use App\Models\PersonnelRequest;
use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WebsiteQuoteRequest;
use App\Services\Marketing\ClientAutoProvisionService;
use App\Services\Marketing\DocumentRevisionService;
use App\Services\Marketing\DocumentSequenceService;
use App\Services\Marketing\ApproverSignatureService;
use App\Services\Marketing\MarketingWorkflowLogService;
use App\Services\Marketing\QuotationApprovalService;
use App\Services\Marketing\SurveyEquipmentRows;
use App\Services\SecurityEmploymentContractAutoSignedPdfService;
use App\Services\StockRequisitionE2eService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MarketingWorkflowController extends Controller
{
    public function __construct(
        protected MarketingWorkflowLogService $workflowLog,
        protected ApproverSignatureService $signatures,
        protected SecurityEmploymentContractAutoSignedPdfService $contractPdf,
        protected ClientAutoProvisionService $clientProvision,
        protected StockRequisitionE2eService $requisitionFlow,
        protected QuotationApprovalService $quotationApproval
    ) {}

    /** สร้าง PDF สัญญาใหม่ให้ตรงกับลายเซ็นล่าสุด ถ้าสร้างไม่ได้ต้องไม่ขวางการอนุมัติ */
    private function refreshSignedPdf(SecurityEmploymentContract $contract): void
    {
        try {
            $this->contractPdf->generateAndAttachSignedPdf($contract->fresh());
        } catch (\Throwable $e) {
            Log::error('Contract PDF refresh failed', ['contract_id' => $contract->id, 'message' => $e->getMessage()]);
        }
    }

    private function approvedMessage(string $message, ?string $signatureWarning): string
    {
        return $signatureWarning === null ? $message : $message . ' — ' . $signatureWarning;
    }

    private function authorizeMarketing(): void
    {
        abort_unless(MarketingWorkflowLogService::isMarketingStaff(Auth::user()), 403, __('เฉพาะฝ่ายการตลาดเท่านั้นที่ทำขั้นตอนนี้ได้'));
    }

    private function authorizeOperations(): void
    {
        abort_unless(MarketingWorkflowLogService::isOperationsStaff(Auth::user()), 403, __('เฉพาะฝ่ายปฏิบัติการเท่านั้นที่ทำขั้นตอนนี้ได้'));
    }

    private function rejectUnlessSigned(SecurityEmploymentContract $contract): ?RedirectResponse
    {
        return $contract->customer_sign_status === 'signed'
            ? null
            : redirect()->route('marketing.v24.contract.show', $contract->id)
                ->with('error', __('ส่งมอบงานได้หลังลูกค้าลงนามสัญญาแล้วเท่านั้น'));
    }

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
        $this->authorizeOperations();
        $parentId = (int) parentId();
        $survey = SiteSurveyInfo::query()->where('parent_id', $parentId)->findOrFail($id);

        if (in_array($survey->status, ['patrol_completed', 'returned'], true)) {
            return redirect()->back()->with('error', __('สายตรวจส่งผลสำรวจแล้ว ไม่สามารถมอบหมายสายตรวจใหม่ได้'));
        }

        $data = $request->validate([
            'patrol_user_id' => 'required|integer|exists:users,id',
            'appointment_at' => 'nullable|date',
            'note' => 'nullable|string|max:1000',
        ]);

        $fromStatus = (string) $survey->status;
        $previousPatrolId = (int) ($survey->patrol_user_id ?? 0);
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
            route('marketing.v24.patrol.survey', $survey->id),
            'site_survey_infos',
            (int) $survey->id,
            severity: 'warn'
        );

        if ($previousPatrolId > 0 && $previousPatrolId !== (int) $data['patrol_user_id']) {
            // คนเดิมเปิดฟอร์มของงานนี้ไม่ได้แล้ว จึงพาไปหน้ารายการงานแทน
            $this->workflowLog->notifyUser(
                $parentId,
                $previousPatrolId,
                'survey_reassigned_away',
                __('งานสำรวจหน้างานถูกมอบหมายให้ผู้อื่นแล้ว') . ': ' . ($survey->survey_no ?: ('#' . $survey->id)),
                ($survey->establishment_name ?: '-') . ' | ' . ($survey->location ?: '-'),
                route('marketing.workflow.patrol.inbox'),
                'site_survey_infos',
                (int) $survey->id
            );
        }

        return redirect()->back()->with('success', __('มอบหมายสายตรวจและส่งแจ้งเตือนเรียบร้อยแล้ว'));
    }

    public function patrolAccept(int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $survey = SiteSurveyInfo::query()->where('parent_id', $parentId)->findOrFail($id);

        if ((int) ($survey->patrol_user_id ?? 0) <= 0 || (int) Auth::id() !== (int) $survey->patrol_user_id) {
            abort(403, __('เฉพาะสายตรวจที่ได้รับมอบหมายงานนี้เท่านั้นที่สามารถรับงานและบันทึกผลสำรวจได้'));
        }

        if (!in_array($survey->status, ['patrol_assigned', 'patrol_returned', 'in_progress'], true)) {
            return redirect()->back()->with('error', __('ใบสำรวจนี้ส่งให้ฝ่ายปฏิบัติการตรวจสอบแล้ว ส่งซ้ำไม่ได้'));
        }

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

        if ((int) ($survey->patrol_user_id ?? 0) <= 0 || (int) Auth::id() !== (int) $survey->patrol_user_id) {
            abort(403, __('เฉพาะสายตรวจที่ได้รับมอบหมายงานนี้เท่านั้นที่สามารถรับงานและบันทึกผลสำรวจได้'));
        }

        if (in_array($survey->status, ['patrol_completed', 'returned'], true)) {
            return redirect()
                ->route('marketing.v24.patrol.survey', $survey->id)
                ->with('info', __('ใบสำรวจนี้ส่งให้ฝ่ายปฏิบัติการตรวจสอบแล้ว ส่งซ้ำไม่ได้'));
        }

        $inspectionFields = [
            'area_size',
            'building_percentage_info',
            'entrance_exit_info',
            'restricted_areas',
            'fence_wall_details',
            'building_count',
            'energy_source',
            'resident_employee_count',
            'security_guard_count',
            'property_loss_history',
            'internal_construction_status',
            'external_connection_details',
            'local_influence_impact',
            'establishment_policy',
            'barrier_use',
            'lighting',
            'communication',
            'alarm_system',
            'training_focus',
            'person_vehicle_control',
            'inspection_measures',
            'record_keeping',
            'vulnerable_points',
        ];

        $rules = [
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
        ];
        foreach ($inspectionFields as $field) {
            $rules[$field] = 'nullable|string|max:2000';
        }

        $data = $request->validate($rules);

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
        foreach ($inspectionFields as $field) {
            if (array_key_exists($field, $data)) {
                $survey->{$field} = $data[$field];
            }
        }
        if (isset($data['latitude'])) {
            $survey->latitude = $data['latitude'];
        }
        if (isset($data['longitude'])) {
            $survey->longitude = $data['longitude'];
        }
        $survey->patrol_submitted_at = Carbon::now();
        $survey->surveyed_at = Carbon::now();
        $survey->surveyor_name = $survey->surveyor_name ?: (string) (Auth::user()->name ?? '');
        app(\App\Services\SiteSurveyInfoSignatureImageService::class)->stampSurveyor($survey, Auth::user());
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
        $this->authorizeOperations();
        $parentId = (int) parentId();
        $survey = SiteSurveyInfo::query()->where('parent_id', $parentId)->findOrFail($id);

        if ($survey->status !== SiteSurveyInfo::STATUS_PATROL_COMPLETED) {
            return redirect()->back()->with('error', __('ตรวจผลสำรวจได้หลังสายตรวจส่งผลแล้วเท่านั้น'));
        }

        // ห้ามผู้จัดทำอนุมัติผลสำรวจของตนเอง (ใช้ requested_by เป็นผู้จัดทำ)
        if ($survey->requested_by !== null && (int) $survey->requested_by === (int) Auth::id()) {
            return redirect()->back()->with('error', __('ไม่สามารถอนุมัติผลสำรวจที่ตนเองจัดทำได้'));
        }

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
            $resurveyedQuotation = $this->attachResurveyToQuotation($survey);

            $this->workflowLog->record(
                $parentId,
                'site_survey',
                (int) $survey->id,
                'op_approve',
                $fromStatus,
                $survey->status,
                ($data['op_review_note'] ?? null) ?: __('ฝ่ายปฏิบัติการตรวจสอบครบถ้วน ส่งผลสำรวจให้ฝ่ายการตลาดแล้ว')
            );

            $this->workflowLog->notifyRoles(
                $parentId,
                ['Marketing'],
                'survey_op_approved',
                __('ผลสำรวจหน้างานผ่านการตรวจสอบแล้ว') . ': ' . ($survey->survey_no ?: ('#' . $survey->id)),
                ($survey->establishment_name ?: '-') . ' | ' . ($resurveyedQuotation
                    ? __('พร้อมปรับปรุงใบเสนอราคาเดิม :no', ['no' => $resurveyedQuotation->quotation_prefix_id])
                    : __('พร้อมจัดทำใบเสนอราคา')),
                $resurveyedQuotation
                    ? route('marketing.v24.quotation.show', $resurveyedQuotation->id)
                    : route('site-survey-info.show', $survey->id),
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
                route('marketing.v24.patrol.survey', $survey->id),
                'site_survey_infos',
                (int) $survey->id,
                severity: 'warn'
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
        $this->authorizeMarketing();

        $parentId = (int) parentId();
        $quotation = Quotation::query()->where('parent_id', $parentId)->findOrFail($id);

        $fromStatus = (string) ($quotation->approval_status ?? 'draft');
        if (in_array($fromStatus, ['pending_mk_manager', 'pending_executive', 'approved'], true)) {
            return redirect()->back()->with('error', __('ใบเสนอราคานี้อยู่ระหว่างรออนุมัติหรืออนุมัติแล้ว ไม่สามารถส่งซ้ำได้'));
        }

        $isReturnedFromRejection = in_array($fromStatus, ['mk_manager_rejected', 'executive_rejected', 'rejected'], true);

        // Support case where Marketing Officer & Marketing Manager are the same person (only on fresh draft, NEVER skip H-MK after rejection)
        if (!$isReturnedFromRejection && $request->boolean('direct_to_executive') && MarketingWorkflowLogService::isMarketingManager(Auth::user())) {
            $quotation->mk_manager_note = __('หัวหน้าฝ่ายการตลาดจัดทำและตรวจสอบเอง');

            return redirect()->back()->with('success', $this->completeMkManagerApproval(
                $quotation,
                $fromStatus,
                __('หัวหน้าฝ่ายการตลาดจัดทำและตรวจสอบเอง') . ' (' . __('ฉบับที่ :rev', ['rev' => ($quotation->revision_no ?: 1)]) . ')'
            ));
        }

        $note = trim((string) $request->input('note', ''));
        $quotation->approval_status = 'pending_mk_manager';
        $quotation->save();

        $this->workflowLog->record(
            $parentId,
            'quotation',
            (int) $quotation->id,
            'submit_mk_manager',
            $fromStatus,
            'pending_mk_manager',
            __('ส่งใบเสนอราคาให้หัวหน้าฝ่ายการตลาดตรวจสอบ') . ' (' . __('ฉบับที่ :rev', ['rev' => ($quotation->revision_no ?: 1)]) . ')' . ($note !== '' ? ' | ' . $note : '')
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Marketing Manager', 'owner'],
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

        if ((string) $quotation->approval_status !== 'pending_mk_manager') {
            return redirect()->back()->with('error', __('เอกสารนี้ไม่ได้อยู่ในขั้นรอหัวหน้าฝ่ายการตลาดตรวจสอบ'));
        }

        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'mk_manager_note' => 'required_if:decision,reject|nullable|string|max:2000',
        ]);

        $fromStatus = (string) ($quotation->approval_status ?? 'pending_mk_manager');
        $quotation->mk_manager_note = $data['mk_manager_note'] ?? null;

        if ($data['decision'] === 'approve') {
            return redirect()->back()->with('success', $this->completeMkManagerApproval($quotation, $fromStatus, $data['mk_manager_note'] ?? null));
        }

        $quotation->mk_manager_reviewed_by = (int) Auth::id();
        $quotation->mk_manager_reviewed_at = Carbon::now();
        $this->signatures->clearApprovals($quotation);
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
            ['Marketing'],
            'quotation_mk_manager_rejected',
            __('หัวหน้าฝ่ายการตลาดส่งกลับใบเสนอราคาให้แก้ไข') . ': ' . $quotation->quotation_prefix_id,
            (string) $data['mk_manager_note'],
            route('marketing.v24.quotation.show', $quotation->id),
            'quotations',
            (int) $quotation->id
        );

        return redirect()->back()->with('success', __('ส่งกลับใบเสนอราคาพร้อมหมายเหตุให้เจ้าหน้าที่การตลาดแก้ไขแล้ว'));
    }

    private function completeMkManagerApproval(Quotation $quotation, string $fromStatus, ?string $note): string
    {
        $signatureWarning = $this->quotationApproval->completeMkManagerApproval($quotation, Auth::user(), $fromStatus, $note);

        return $this->approvedMessage($quotation->approval_status === 'approved'
            ? __('อนุมัติใบเสนอราคาแล้ว ยอดไม่เกินวงเงิน จึงไม่ต้องส่งผู้บริหาร')
            : __('ตรวจสอบใบเสนอราคาถูกต้องและส่งต่อผู้บริหารพิจารณาอนุมัติแล้ว'), $signatureWarning);
    }

    public function submitQuotationToExecutive(int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $quotation = Quotation::query()->where('parent_id', $parentId)->findOrFail($id);

        $fromStatus = (string) ($quotation->approval_status ?? 'draft');
        if ($fromStatus !== 'pending_mk_manager') {
            return redirect()->back()->with('error', __('ไม่สามารถส่งข้ามขั้นตอนไปยังผู้บริหารได้ กรุณาส่งให้หัวหน้าฝ่ายการตลาดตรวจสอบก่อน'));
        }

        if (!MarketingWorkflowLogService::isMarketingManager(Auth::user())) {
            return redirect()->back()->with('error', __('เฉพาะหัวหน้าฝ่ายการตลาดเท่านั้นที่ส่งต่อใบเสนอราคาให้ผู้บริหารได้'));
        }

        $quotation->approval_status = 'pending_executive';
        $quotation->mk_manager_reviewed_by = (int) Auth::id();
        $quotation->mk_manager_reviewed_at = Carbon::now();
        $quotation->save();
        $this->signatures->stamp($quotation, 'proposer', Auth::user());

        $this->workflowLog->record(
            $parentId,
            'quotation',
            (int) $quotation->id,
            'submit_executive',
            $fromStatus,
            'pending_executive',
            __('ส่งใบเสนอราคาให้ผู้บริหารอนุมัติ') . ' (' . __('ฉบับที่ :rev', ['rev' => ($quotation->revision_no ?: 1)]) . ')'
        );

        $this->quotationApproval->notifyExecutives($quotation);

        return redirect()->back()->with('success', __('ส่งใบเสนอราคาให้ผู้บริหารพิจารณาอนุมัติแล้ว'));
    }

    public function executiveReviewQuotation(Request $request, int $id): RedirectResponse
    {
        if (!MarketingWorkflowLogService::isExecutive(Auth::user())) {
            return redirect()->back()->with('error', __('เฉพาะผู้บริหารเท่านั้นที่อนุมัติใบเสนอราคาได้'));
        }

        $parentId = (int) parentId();
        $quotation = Quotation::query()->where('parent_id', $parentId)->findOrFail($id);

        if ((string) $quotation->approval_status !== 'pending_executive') {
            return redirect()->back()->with('error', __('เอกสารนี้ไม่ได้อยู่ในขั้นรอผู้บริหารอนุมัติ'));
        }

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
            $signatureWarning = $this->signatures->stamp($quotation, 'managing_director', Auth::user());

            $this->workflowLog->record(
                $parentId,
                'quotation',
                (int) $quotation->id,
                'executive_approve',
                $fromStatus,
                'approved',
                ($data['executive_note'] ?? null) ?: __('ผู้บริหารอนุมัติใบเสนอราคา')
            );

            $this->workflowLog->notifyRoles(
                $parentId,
                ['Marketing'],
                'quotation_executive_approved',
                __('ผู้บริหารอนุมัติใบเสนอราคาแล้ว') . ': ' . $quotation->quotation_prefix_id,
                trim(($quotation->customer_name ?: '-') . (!empty($data['executive_note']) ? ' | ' . __('หมายเหตุ: :note', ['note' => $data['executive_note']]) : '')),
                route('quotation.show', encrypt($quotation->id)),
                'quotations',
                (int) $quotation->id
            );

            return redirect()->back()->with('success', $this->approvedMessage(__('อนุมัติใบเสนอราคาและแจ้งฝ่ายการตลาดเรียบร้อยแล้ว'), $signatureWarning));
        }

        $this->signatures->clearApprovals($quotation);
        $quotation->approval_status = 'executive_rejected';
        $quotation->revision_no = ((int) ($quotation->revision_no ?: 1)) + 1;
        $quotation->save();

        $this->workflowLog->record(
            $parentId,
            'quotation',
            (int) $quotation->id,
            'executive_reject',
            $fromStatus,
            'executive_rejected',
            $data['executive_note']
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Marketing', 'Marketing Manager'],
            'quotation_executive_rejected',
            __('ผู้บริหารส่งกลับใบเสนอราคาให้แก้ไข') . ': ' . $quotation->quotation_prefix_id,
            (string) $data['executive_note'],
            route('marketing.v24.quotation.show', $quotation->id),
            'quotations',
            (int) $quotation->id
        );

        return redirect()->back()->with('success', __('ส่งกลับใบเสนอราคาพร้อมหมายเหตุให้ฝ่ายการตลาดและแจ้งหัวหน้าฝ่ายการตลาดแล้ว'));
    }

    /**
     * ข้อ #17: แก้หมายเหตุเฉพาะลูกค้ารายนี้
     *
     * ก่อนอนุมัติฝ่ายการตลาดแก้ได้ หลังอนุมัติแก้ได้เฉพาะหัวหน้าฝ่ายการตลาดหรือผู้บริหาร และต้องเก็บฉบับเดิมไว้
     */
    public function updateQuotationRemarks(Request $request, int $id): RedirectResponse
    {
        $parentId = (int) parentId();
        $quotation = Quotation::query()->where('parent_id', $parentId)->findOrFail($id);
        $user = Auth::user();
        $fromStatus = (string) ($quotation->approval_status ?: 'draft');
        $isApproved = $fromStatus === 'approved';

        if ($isApproved) {
            abort_unless(
                MarketingWorkflowLogService::isMarketingManager($user) || MarketingWorkflowLogService::isExecutive($user),
                403,
                __('ใบเสนอราคาอนุมัติแล้ว แก้หมายเหตุได้เฉพาะหัวหน้าฝ่ายการตลาดหรือผู้บริหาร')
            );
        } else {
            $this->authorizeMarketing();
            if (in_array($fromStatus, ['pending_mk_manager', 'pending_executive'], true)) {
                return redirect()->back()->with('error', __('ไม่สามารถแก้ไขหมายเหตุได้ขณะอยู่ระหว่างรอตรวจสอบหรือรออนุมัติ'));
            }
        }

        $data = $request->validate([
            'notes' => 'nullable|string|max:3000',
            'footer_note_1' => 'nullable|string|max:2000',
            'footer_note_2' => 'nullable|string|max:2000',
            'footer_note_3' => 'nullable|string|max:2000',
            'footer_note_4' => 'nullable|string|max:2000',
            'edit_reason' => ($isApproved ? 'required' : 'nullable') . '|string|max:1000',
            'affects_material_terms' => 'nullable|boolean',
        ], ['edit_reason.required' => __('กรุณาระบุเหตุผลการแก้ไข')]);
        $isMaterial = $isApproved && $request->boolean('affects_material_terms');

        if ($isMaterial && $contract = $this->findActiveContractForQuotation($parentId, (int) $quotation->id)) {
            return redirect()->back()->with('error', __('ใบเสนอราคานี้มีสัญญาแล้ว (:no) ไม่สามารถส่งอนุมัติใหม่ได้', ['no' => $contract->contract_no]));
        }

        $reason = trim((string) ($data['edit_reason'] ?? ''));
        $message = DB::transaction(function () use ($quotation, $data, $isApproved, $isMaterial, $reason, $fromStatus, $parentId, $user) {
            if ($isApproved) {
                app(DocumentRevisionService::class)->snapshotQuotation($quotation, (int) $user->id, $reason);
            }

            foreach (['notes', 'footer_note_1', 'footer_note_2', 'footer_note_3', 'footer_note_4'] as $field) {
                if (array_key_exists($field, $data)) {
                    $value = trim((string) $data[$field]);
                    // ข้อความว่างในหมายเหตุท้ายเอกสาร = ไม่แสดงข้อนั้น
                    $quotation->{$field} = $field === 'notes' && $value === '' ? null : $value;
                }
            }

            if (!$isMaterial) {
                $quotation->save();
                $this->workflowLog->record($parentId, 'quotation', (int) $quotation->id, 'update_remarks', $fromStatus, $fromStatus, $reason !== '' ? $reason : __('แก้ไขหมายเหตุในใบเสนอราคา'));

                return __('บันทึกหมายเหตุเรียบร้อยแล้ว');
            }

            $toStatus = $quotation->requiresExecutiveApproval() ? 'pending_executive' : 'pending_mk_manager';
            $quotation->revision_no = ((int) ($quotation->revision_no ?: 1)) + 1;
            $quotation->approval_status = $toStatus;
            // ลูกค้าตอบรับเงื่อนไขเดิมไว้ จึงต้องยืนยันใหม่กับฉบับแก้ไข
            $quotation->customer_status = 'pending';
            if (MarketingWorkflowLogService::isMarketingManager($user)) {
                $quotation->mk_manager_reviewed_by = (int) $user->id;
                $quotation->mk_manager_reviewed_at = Carbon::now();
            }
            $quotation->executive_reviewed_by = null;
            $quotation->executive_reviewed_at = null;
            $quotation->executive_note = null;
            $this->signatures->clearApprovals($quotation);
            $this->workflowLog->record($parentId, 'quotation', (int) $quotation->id, 'remarks_material_change_reapproval', $fromStatus, $toStatus, $reason);

            return $toStatus === 'pending_executive'
                ? __('บันทึกหมายเหตุแล้ว และส่งผู้บริหารอนุมัติใหม่')
                : __('บันทึกหมายเหตุแล้ว และส่งหัวหน้าฝ่ายการตลาดอนุมัติใหม่');
        });

        if ($quotation->approval_status === 'pending_executive') {
            $this->quotationApproval->notifyExecutives($quotation);
        } elseif ($quotation->approval_status === 'pending_mk_manager') {
            $this->workflowLog->notifyRoles(
                $parentId, ['Marketing Manager', 'owner'], 'quotation_pending_mk_manager',
                __('ใบเสนอราคารอหัวหน้าฝ่ายการตลาดตรวจสอบ') . ': ' . $quotation->quotation_prefix_id,
                ($quotation->customer_name ?: '-') . ' | ' . $reason,
                route('marketing.v24.quotation.show', $quotation->id), 'quotations', (int) $quotation->id
            );
        }

        return redirect()->back()->with('success', $message);
    }

    /** เปิดไฟล์ฉบับที่อนุมัติเดิม ซึ่งเก็บไว้ก่อนมีการแก้หมายเหตุหรือส่วนลด */
    public function quotationRevisionPdf(int $id, int $revision): \Symfony\Component\HttpFoundation\Response
    {
        $user = Auth::user();
        abort_unless(MarketingWorkflowLogService::isMarketingStaff($user) || MarketingWorkflowLogService::isExecutive($user), 403);
        $quotation = Quotation::query()->withTrashed()->where('parent_id', (int) parentId())->findOrFail($id);
        $row = app(DocumentRevisionService::class)->quotationSnapshots($quotation)->firstWhere('id', $revision);
        abort_unless($row && $row->snapshot_pdf_path && Storage::disk('local')->exists($row->snapshot_pdf_path), 404);

        return response(Storage::disk('local')->get($row->snapshot_pdf_path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="quotation-' . $quotation->id . '-snapshot-' . $row->revision_no . '.pdf"',
        ]);
    }

    /**
     * ข้อ #19: ผู้บริหารให้ แก้ หรือยกเลิกส่วนลดหลังใบเสนอราคาอนุมัติแล้ว
     */
    public function applyExecutiveDiscount(Request $request, int $id): RedirectResponse
    {
        abort_unless(MarketingWorkflowLogService::isExecutive(Auth::user()), 403, __('เฉพาะผู้บริหารเท่านั้นที่ให้ส่วนลดได้'));

        $parentId = (int) parentId();
        $quotation = Quotation::query()->where('parent_id', $parentId)->with('items')->findOrFail($id);
        if ((string) $quotation->approval_status !== 'approved') {
            return redirect()->back()->with('error', __('ให้ส่วนลดได้เฉพาะใบเสนอราคาที่อนุมัติแล้ว'));
        }

        $base = round((float) $quotation->total_amount, 2);
        $data = $request->validate([
            'discount_type' => 'required|in:none,percent,fixed',
            'discount_value' => [
                'exclude_if:discount_type,none', 'required', 'numeric', 'gt:0',
                'max:' . ($request->input('discount_type') === 'percent' ? 100 : $base),
            ],
            'discount_reason' => 'required|string|max:1000',
        ], [
            'discount_value.required' => __('กรุณาระบุส่วนลด'),
            'discount_value.gt' => __('ส่วนลดต้องมากกว่า 0'),
            'discount_value.max' => $request->input('discount_type') === 'percent'
                ? __('ส่วนลดต้องไม่เกิน 100%')
                : __('ส่วนลดต้องไม่เกินยอดเดิม :amount บาท', ['amount' => number_format($base, 2)]),
            'discount_reason.required' => __('กรุณาระบุเหตุผลการให้ส่วนลด'),
        ]);
        if ($data['discount_type'] === 'none' && $quotation->resolved_discount_amount <= 0) {
            return redirect()->back()->with('info', __('ใบเสนอราคานี้ไม่มีส่วนลดอยู่แล้ว'));
        }

        $contract = DB::transaction(function () use ($quotation, $data, $parentId, $base) {
            Quotation::whereKey($quotation->id)->lockForUpdate()->first();
            $before = number_format((float) $quotation->grand_total, 2);
            app(DocumentRevisionService::class)->snapshotQuotation($quotation, (int) Auth::id(), $data['discount_reason']);

            $isNone = $data['discount_type'] === 'none';
            $quotation->discount_type = $data['discount_type'];
            $quotation->discount_value = $isNone ? 0 : round((float) $data['discount_value'], 2);
            $quotation->discount_apply_mode = 'before_vat';
            $quotation->discount_reason = $data['discount_reason'];
            $quotation->discount_applied_by = (int) Auth::id();
            $quotation->discount_applied_at = Carbon::now();
            $quotation->vat_rate = $isNone ? null : (float) config('vat.rate', 0.07);
            $quotation->discount_amount = $quotation->resolved_discount_amount;
            $quotation->save();

            $summary = __('ยอดเดิม :base ส่วนลด :discount ยอดหลังหักส่วนลด :net ยอดรวมสุทธิ :before → :after บาท', [
                'base' => number_format($base, 2),
                'discount' => number_format((float) $quotation->discount_amount, 2),
                'net' => number_format($quotation->net_subtotal, 2),
                'before' => $before,
                'after' => number_format($quotation->grand_total, 2),
            ]) . ' | ' . $data['discount_reason'];
            $this->workflowLog->record($parentId, 'quotation', (int) $quotation->id, 'executive_discount_applied', 'approved', 'approved', $summary);

            $contract = $this->findActiveContractForQuotation($parentId, (int) $quotation->id, true);
            if ($contract && $this->contractFollowsQuotationPricing($contract)) {
                $contract->applyQuotationPricing($quotation);
                $contract->save();
                $this->workflowLog->record($parentId, 'contract', (int) $contract->id, 'executive_discount_applied', 'draft', 'draft', $summary);
            }

            return $contract;
        });

        $amounts = __('ยอดรวมสุทธิ :amount บาท', ['amount' => number_format($quotation->grand_total, 2)]);
        $this->workflowLog->notifyRoles(
            $parentId, ['Marketing'], 'quotation_executive_discount',
            __('ผู้บริหารปรับส่วนลดใบเสนอราคา') . ': ' . $quotation->quotation_prefix_id,
            ($quotation->customer_name ?: '-') . ' | ' . $amounts . ' | ' . $data['discount_reason'],
            route('marketing.v24.quotation.show', $quotation->id), 'quotations', (int) $quotation->id
        );

        $redirect = redirect()->back()->with('success', __('บันทึกส่วนลดแล้ว') . ' ' . $amounts);
        if (!$contract || $this->contractFollowsQuotationPricing($contract)) {
            return $redirect;
        }

        // สัญญาที่ส่งอนุมัติหรือลงนามแล้วต้องคงตัวเลขเดิม ให้การตลาดและการเงินทำเอกสารปรับยอดเอง
        $warning = __('ใบเสนอราคานี้มีสัญญาที่ส่งอนุมัติหรือลงนามแล้ว (:no) ยอดในสัญญายังคงเดิม กรุณาจัดทำบันทึกแนบท้ายสัญญาหรือใบลดหนี้หากต้องการปรับยอดวางบิล', ['no' => $contract->contract_no]);
        $this->workflowLog->notifyRoles(
            $parentId, ['Marketing', 'Finance'], 'quotation_discount_contract_unchanged',
            __('ส่วนลดใหม่ยังไม่มีผลกับสัญญา') . ': ' . $contract->contract_no,
            $warning, route('marketing.v24.contract.show', $contract->id), 'security_employment_contracts', (int) $contract->id
        );

        return $redirect->with('warning', $warning);
    }

    /** สัญญาที่ยังเป็นร่างและยังไม่อยู่ในขั้นอนุมัติ ปรับยอดตามใบเสนอราคาได้ */
    private function contractFollowsQuotationPricing(SecurityEmploymentContract $contract): bool
    {
        return $contract->status === SecurityEmploymentContract::STATUS_DRAFT
            && $contract->customer_sign_status !== 'signed'
            && !$contract->isPendingApproval()
            && !$contract->isApprovalLocked();
    }

    public function quotationCustomerResponse(Request $request, int $id): RedirectResponse
    {
        $this->authorizeMarketing();

        $parentId = (int) parentId();
        $quotation = Quotation::query()->where('parent_id', $parentId)->findOrFail($id);

        $data = $request->validate([
            'decision' => 'required|in:accepted,rejected,revise',
            'customer_rejection_reason' => 'required_if:decision,rejected|nullable|string|min:5|max:2000',
            'note' => 'nullable|string|max:2000',
            'needs_resurvey' => 'nullable|boolean',
        ], [
            'customer_rejection_reason.required_if' => __('กรุณาระบุเหตุผลที่ลูกค้าไม่ยอมรับ'),
            'customer_rejection_reason.min' => __('เหตุผลต้องยาวอย่างน้อย 5 ตัวอักษร'),
        ]);

        $fromStatus = (string) ($quotation->customer_status ?? 'pending');

        if ($this->findActiveContractForQuotation($parentId, (int) $quotation->id)) {
            return redirect()->back()->with('error', __('ใบเสนอราคานี้มีสัญญาแล้ว ไม่สามารถเปลี่ยนผลตอบรับของลูกค้าได้'));
        }
        if ($data['decision'] === 'revise' && $fromStatus !== 'rejected') {
            return redirect()->back()->with('error', __('เปิดฉบับแก้ไขได้เฉพาะใบเสนอราคาที่บันทึกว่าลูกค้าไม่ยอมรับแล้ว'));
        }
        if ($data['decision'] !== 'revise' && (string) $quotation->approval_status !== 'approved') {
            return redirect()->back()->with('error', __('บันทึกผลตอบรับลูกค้าได้เฉพาะใบเสนอราคาที่ผู้บริหารอนุมัติแล้ว'));
        }

        if ($data['decision'] === 'revise') {
            $this->signatures->clearApprovals($quotation);
            $quotation->revision_no = ((int) ($quotation->revision_no ?: 1)) + 1;
            $quotation->approval_status = 'draft';
            $quotation->customer_status = 'pending';
            $quotation->needs_resurvey = false;
            // ส่วนลดเป็นของฉบับที่ผู้บริหารอนุมัติ ฉบับแก้ไขที่เปลี่ยนราคาได้ต้องให้ผู้บริหารพิจารณาใหม่
            $clearedDiscount = $quotation->resolved_discount_amount;
            $quotation->forceFill([
                'discount_type' => 'none', 'discount_value' => 0, 'discount_amount' => 0, 'discount_reason' => null,
                'discount_applied_by' => null, 'discount_applied_at' => null, 'vat_rate' => null,
            ]);
            $quotation->save();

            $reviseNote = trim((string) ($data['note'] ?? ''));
            $this->workflowLog->record(
                $parentId,
                'quotation',
                (int) $quotation->id,
                'customer_rejected_revise',
                $fromStatus,
                'draft',
                __('ฝ่ายการตลาดเปิดฉบับแก้ไขใบเสนอราคา (ครั้งที่ :rev) หลังลูกค้าไม่ยอมรับข้อเสนอ', ['rev' => $quotation->revision_no])
                    . ($clearedDiscount > 0 ? ' | ' . __('ยกเลิกส่วนลดเดิม :amount บาท ต้องให้ผู้บริหารพิจารณาใหม่', ['amount' => number_format($clearedDiscount, 2)]) : '')
                    . ($reviseNote !== '' ? ' | ' . $reviseNote : '')
            );

            return redirect()
                ->route('quotation.edit', encrypt($quotation->id))
                ->with('success', __('เปิดฉบับแก้ไขใบเสนอราคา (ครั้งที่ :rev) เรียบร้อยแล้ว กรุณาปรับปรุงข้อมูลและส่งหัวหน้าการตลาดตรวจสอบใหม่', ['rev' => $quotation->revision_no]));
        }

        if ($data['decision'] === 'accepted') {
            $quotation->customer_status = 'accepted';
            $quotation->customer_rejection_reason = null;
            $quotation->needs_resurvey = false;
            $quotation->save();

            $acceptNote = trim((string) ($data['note'] ?? ''));
            $this->workflowLog->record(
                $parentId,
                'quotation',
                (int) $quotation->id,
                'customer_accept',
                $fromStatus,
                'accepted',
                __('ลูกค้ายอมรับข้อเสนอตามใบเสนอราคา — พร้อมจัดทำสัญญา') . ($acceptNote !== '' ? ' | ' . $acceptNote : '')
            );

            return redirect()->back()->with('success', __('บันทึกผลลูกค้ายอมรับใบเสนอราคาแล้ว สามารถกดสร้างสัญญาได้ทันที'));
        }

        $needsResurvey = !empty($data['needs_resurvey']);
        $quotation->customer_status = 'rejected';
        $quotation->customer_rejection_reason = $data['customer_rejection_reason'];
        $quotation->needs_resurvey = $needsResurvey;
        $quotation->save();
        // เก็บเหตุผลไว้ที่ลูกค้าเป้าหมายด้วย แต่ยังไม่ปิดดีล เพราะการตลาดเปิดฉบับแก้ไขต่อได้
        WebsiteQuoteRequest::query()
            ->where('converted_quotation_id', $quotation->id)
            ->update(['lost_reason' => $data['customer_rejection_reason']]);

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
                ->route('site-survey-info.create', ['quotation_id' => $quotation->id])
                ->with('success', __('บันทึกเหตุผลและแจ้งเตือนผู้บริหารแล้ว — กรุณาจัดทำใบสำรวจหน้างานใหม่'));
        }

        return redirect()->back()->with('success', __('บันทึกเหตุผลและแจ้งเตือนผู้บริหารแล้ว — สามารถแก้ไขใบเสนอราคาและส่งอนุมัติใหม่ได้'));
    }

    public function createContractFromQuotation(int $id): RedirectResponse
    {
        $this->authorizeMarketing();
        if (!Auth::user()->can('create security employment contract') && !Auth::user()->can('manage marketing workspace')) {
            abort(403, __('Permission Denied.'));
        }

        $parentId = (int) parentId();
        $quotation = Quotation::query()
            ->where('parent_id', $parentId)
            ->with(['items', 'siteSurvey'])
            ->findOrFail($id);

        if ((string) ($quotation->approval_status ?? '') !== 'approved') {
            return redirect()->back()->with('error', __('ต้องได้รับอนุมัติใบเสนอราคาจากผู้บริหารก่อนจึงจะสร้างสัญญาจ้างได้'));
        }

        // CMK-23: Prevent duplicate contract creation for the same quotation_id
        $existingContract = $this->findActiveContractForQuotation($parentId, (int) $quotation->id);
        if ($existingContract) {
            return redirect()
                ->route('marketing.v24.contract.show', $existingContract->id)
                ->with('info', __('ใบเสนอราคานี้มีสัญญาจ้างอยู่แล้ว (:no)', ['no' => $existingContract->contract_no]));
        }

        if ((string) ($quotation->customer_status ?? '') === 'rejected') {
            return redirect()->back()->with('error', __('ไม่สามารถสร้างสัญญาจากใบเสนอราคาที่ลูกค้าไม่ยอมรับได้'));
        }
        if ((string) ($quotation->customer_status ?? '') !== 'accepted') {
            return redirect()->back()->with('error', __('ต้องบันทึกว่าลูกค้ายอมรับใบเสนอราคาก่อนจึงจะสร้างสัญญาจ้างได้'));
        }

        $clientRecord = Client::query()
            ->where('parent_id', $parentId)
            ->where(function ($q) use ($quotation) {
                $q->where('user_id', $quotation->client_id)->orWhere('id', $quotation->client_id);
            })
            ->first();

        [$contract, $wasExisting] = DB::transaction(function () use ($quotation, $clientRecord, $parentId) {
            $lockedExisting = $this->findActiveContractForQuotation($parentId, (int) $quotation->id, true);
            if ($lockedExisting) {
                return [$lockedExisting, true];
            }

            $contractNo = $this->generateUniqueContractNo($parentId);

            $totalGuards = max(1, (int) $quotation->items->sum('total_count'));
            $settings = function_exists('settings') ? settings() : [];

            $created = new SecurityEmploymentContract([
                'parent_id' => $parentId,
                'client_id' => $clientRecord ? (int) $clientRecord->id : null,
                'quotation_id' => (int) $quotation->id,
                'contract_no' => $contractNo,
                'contract_date' => Carbon::today(),
                'contractor_company_name' => (string) ($settings['company_name'] ?? 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์ กรุ๊ป จำกัด'),
                'contractor_address' => (string) ($settings['company_address'] ?? '-'),
                'contractor_rep_name' => (string) ($settings['company_rep_name'] ?? ApproverSignatureService::UNNAMED_SIGNATORY),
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
                'guard_team_monthly_fee' => (float) $quotation->total_amount,
                'liability_cap_amount' => 50000.00,
                'status' => SecurityEmploymentContract::STATUS_DRAFT,
                'executive_approval_status' => 'draft',
                'customer_sign_status' => 'pending',
                'revision_no' => 1,
                'created_by' => (int) Auth::id(),
                'billing_cycle' => $quotation->billing_cycle,
                'billing_day' => $quotation->billing_day,
                'billing_condition' => $quotation->billing_condition,
                'operational_notes' => $quotation->operational_notes,
                'event_start_date' => $quotation->event_start_date,
                'event_end_date' => $quotation->event_end_date,
                // พิมพ์บนใบวางบิลที่ลูกค้าเห็น จึงใส่เฉพาะเงื่อนไขวางบิล ไม่รวมหมายเหตุภายใน
                'invoice_note' => $quotation->billing_condition,
            ]);
            $created->applyQuotationPricing($quotation);
            $created->save();

            foreach ($quotation->items as $idx => $qItem) {
                \App\Models\SecurityEmploymentContractItem::create([
                    'contract_id' => (int) $created->id,
                    'working_hours' => $qItem->working_hours ?: '07.00-19.00 น. และ 19.00-07.00 น.',
                    'position' => $qItem->position,
                    'day_shift_count' => (int) ($qItem->day_shift_count ?? 0),
                    'night_shift_count' => (int) ($qItem->night_shift_count ?? 0),
                    'total_count' => (int) ($qItem->total_count ?? 0),
                    'price_per_person' => (float) ($qItem->price_per_person ?? 0),
                    'price_per_month' => (float) ($qItem->price_per_month ?? 0),
                    'sort_order' => $idx + 1,
                ]);
            }
            $this->contractEquipment()->syncFromQuotationAndSurvey($created);

            if ($quotation->siteSurvey && empty($quotation->siteSurvey->quotation_id)) {
                $quotation->siteSurvey->quotation_id = (int) $quotation->id;
                $quotation->siteSurvey->save();
            }

            return [$created, false];
        });

        if ($wasExisting) {
            return redirect()
                ->route('marketing.v24.contract.show', $contract->id)
                ->with('info', __('ใบเสนอราคานี้มีสัญญาจ้างอยู่แล้ว (:no)', ['no' => $contract->contract_no]));
        }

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
            ->route('security-employment-contract.edit', encrypt($contract->id))
            ->with('success', __('สร้างร่างสัญญาจากใบเสนอราคาเรียบร้อยแล้ว กรุณาตรวจสอบและแก้ไขรายละเอียดสัญญาก่อนส่งตรวจสอบ'));
    }

    // =========================================================================
    // PHASE 3: CONTRACT (MK <-> EXECUTIVE <-> CUSTOMER)
    // =========================================================================

    public function submitContractToMkManager(Request $request, int $id): RedirectResponse
    {
        $this->authorizeMarketing();

        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()->where('parent_id', $parentId)->findOrFail($id);

        $fromStatus = (string) ($contract->executive_approval_status ?? 'draft');
        if (in_array($fromStatus, ['pending_mk_manager', 'pending_executive', 'approved'], true)) {
            return redirect()->back()->with('error', __('สัญญานี้อยู่ระหว่างรออนุมัติหรืออนุมัติแล้ว ไม่สามารถส่งซ้ำได้'));
        }

        $isReturnedFromRejection = in_array($fromStatus, ['mk_manager_rejected', 'executive_rejected', 'rejected'], true);

        // แก้ตามที่ลูกค้าขอแล้ว เริ่มรอบอนุมัติและส่งลูกค้าใหม่
        if ($contract->customer_sign_status === 'revision_requested') {
            $contract->customer_sign_status = 'pending';
        }

        // Support case where Marketing Officer & Marketing Manager are the same person (only on fresh draft, NEVER skip H-MK after rejection)
        if (!$isReturnedFromRejection && $request->boolean('direct_to_executive') && MarketingWorkflowLogService::isMarketingManager(Auth::user())) {
            $contract->mk_manager_note = __('หัวหน้าฝ่ายการตลาดจัดทำและตรวจสอบเอง');
            $contract->mk_manager_reviewed_by = (int) Auth::id();
            $contract->mk_manager_reviewed_at = Carbon::now();
            $contract->executive_approval_status = 'pending_executive';
            $contract->save();
            $signatureWarning = $this->signatures->stamp($contract, 'contractor_witness', Auth::user());
            $this->refreshSignedPdf($contract);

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
                ['CEO', 'owner'],
                'contract_pending_executive',
                __('สัญญาจ้างรอผู้บริหารอนุมัติ') . ': ' . $contract->contract_no,
                ($contract->employer_company_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $contract->total_amount, 2)]),
                route('marketing.v24.contract.show', $contract->id),
                'security_employment_contracts',
                (int) $contract->id
            );

            return redirect()->back()->with('success', $this->approvedMessage(__('ยืนยันตรวจสอบและส่งสัญญาให้ผู้บริหารพิจารณาอนุมัติเรียบร้อยแล้ว'), $signatureWarning));
        }

        $note = trim((string) $request->input('note', ''));
        $contract->executive_approval_status = 'pending_mk_manager';
        $contract->save();

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'submit_mk_manager',
            $fromStatus,
            'pending_mk_manager',
            __('ส่งสัญญาให้หัวหน้าฝ่ายการตลาดตรวจสอบ') . ' (' . __('ฉบับที่ :rev', ['rev' => ($contract->revision_no ?: 1)]) . ')' . ($note !== '' ? ' | ' . $note : '')
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Marketing Manager', 'owner'],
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

        if ((string) $contract->executive_approval_status !== 'pending_mk_manager') {
            return redirect()->back()->with('error', __('เอกสารนี้ไม่ได้อยู่ในขั้นรอหัวหน้าฝ่ายการตลาดตรวจสอบ'));
        }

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
            $signatureWarning = $this->signatures->stamp($contract, 'contractor_witness', Auth::user());
            $this->refreshSignedPdf($contract);

            $this->workflowLog->record(
                $parentId,
                'contract',
                (int) $contract->id,
                'mk_manager_approve',
                $fromStatus,
                'pending_executive',
                ($data['mk_manager_note'] ?? null) ?: __('หัวหน้าฝ่ายการตลาดตรวจสอบสัญญาแล้ว ถูกต้อง — ส่งต่อผู้บริหารอนุมัติ')
            );

            $this->workflowLog->notifyRoles(
                $parentId,
                ['CEO', 'owner'],
                'contract_pending_executive',
                __('สัญญาจ้างรอผู้บริหารอนุมัติ') . ': ' . $contract->contract_no,
                ($contract->employer_company_name ?: '-') . ' | ' . __('ยอดรวม :amount บาท', ['amount' => number_format((float) $contract->total_amount, 2)]),
                route('marketing.v24.contract.show', $contract->id),
                'security_employment_contracts',
                (int) $contract->id
            );

            return redirect()->back()->with('success', $this->approvedMessage(__('ตรวจสอบสัญญาถูกต้องและส่งต่อผู้บริหารพิจารณาอนุมัติแล้ว'), $signatureWarning));
        }

        $this->signatures->clearApprovals($contract);
        $contract->executive_approval_status = 'mk_manager_rejected';
        $contract->revision_no = ((int) ($contract->revision_no ?: 1)) + 1;
        $contract->save();
        $this->refreshSignedPdf($contract);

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
            ['Marketing'],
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
        if ($fromStatus !== 'pending_mk_manager') {
            return redirect()->back()->with('error', __('ไม่สามารถส่งข้ามขั้นตอนไปยังผู้บริหารได้ กรุณาส่งให้หัวหน้าฝ่ายการตลาดตรวจสอบก่อน'));
        }

        if (!MarketingWorkflowLogService::isMarketingManager(Auth::user())) {
            return redirect()->back()->with('error', __('เฉพาะหัวหน้าฝ่ายการตลาดเท่านั้นที่ส่งต่อสัญญาให้ผู้บริหารได้'));
        }

        $contract->executive_approval_status = 'pending_executive';
        $contract->mk_manager_reviewed_by = (int) Auth::id();
        $contract->mk_manager_reviewed_at = Carbon::now();
        $contract->save();
        $this->signatures->stamp($contract, 'contractor_witness', Auth::user());
        $this->refreshSignedPdf($contract);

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

        if ((string) $contract->executive_approval_status !== 'pending_executive') {
            return redirect()->back()->with('error', __('เอกสารนี้ไม่ได้อยู่ในขั้นรอผู้บริหารอนุมัติ'));
        }

        // SYS-02: ห้ามผู้จัดทำอนุมัติสัญญาของตนเอง
        if ($contract->created_by !== null && (int) $contract->created_by === (int) Auth::id()) {
            return redirect()->back()->with('error', __('ไม่สามารถอนุมัติสัญญาที่ตนเองจัดทำได้'));
        }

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
            // สัญญาที่ส่งตรวจไว้ก่อนมีการล้างสถานะตอนส่ง
            if ($contract->customer_sign_status === 'revision_requested') {
                $contract->customer_sign_status = 'pending';
            }
            $contract->save();
            $signatureWarning = $this->signatures->stamp($contract, 'contractor', Auth::user());
            $this->refreshSignedPdf($contract);

            $this->workflowLog->record(
                $parentId,
                'contract',
                (int) $contract->id,
                'executive_approve',
                $fromStatus,
                'approved',
                ($data['executive_note'] ?? null) ?: __('ผู้บริหารอนุมัติสัญญาเรียบร้อยแล้ว')
            );

            $this->workflowLog->notifyRoles(
                $parentId,
                ['Marketing'],
                'contract_executive_approved',
                __('ผู้บริหารอนุมัติสัญญาแล้ว') . ': ' . $contract->contract_no,
                trim(($contract->employer_company_name ?: '-') . (!empty($data['executive_note']) ? ' | ' . __('หมายเหตุ: :note', ['note' => $data['executive_note']]) : '')),
                route('security-employment-contract.show', encrypt($contract->id)),
                'security_employment_contracts',
                (int) $contract->id
            );

            return redirect()->back()->with('success', $this->approvedMessage(__('อนุมัติสัญญาและแจ้งฝ่ายการตลาดเรียบร้อยแล้ว'), $signatureWarning));
        }

        $this->signatures->clearApprovals($contract);
        $contract->executive_approval_status = 'executive_rejected';
        $contract->revision_no = ((int) ($contract->revision_no ?: 1)) + 1;
        $contract->save();
        $this->refreshSignedPdf($contract);

        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'executive_reject',
            $fromStatus,
            'executive_rejected',
            $data['executive_note']
        );

        if (!empty($contract->created_by)) {
            $this->workflowLog->notifyUser(
                $parentId,
                (int) $contract->created_by,
                'contract_executive_rejected',
                __('ผู้บริหารส่งกลับสัญญาให้แก้ไข') . ': ' . $contract->contract_no,
                (string) $data['executive_note'],
                route('marketing.v24.contract.show', $contract->id),
                'security_employment_contracts',
                (int) $contract->id,
                ['Marketing', 'Marketing Manager']
            );
        }

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Marketing', 'Marketing Manager'],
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
        $this->authorizeMarketing();
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()->where('parent_id', $parentId)->findOrFail($id);

        if ((string) $contract->executive_approval_status !== 'approved' || $contract->customer_sign_status === 'signed') {
            return redirect()->back()->with('error', __('ทำได้เฉพาะสัญญาที่ผู้บริหารอนุมัติแล้วและลูกค้ายังไม่ได้ลงนาม'));
        }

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
        $this->authorizeMarketing();
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->with(['quotation.siteSurvey'])
            ->findOrFail($id);

        if ((string) $contract->executive_approval_status !== 'approved' || $contract->customer_sign_status === 'signed') {
            return redirect()->back()->with('error', __('ทำได้เฉพาะสัญญาที่ผู้บริหารอนุมัติแล้วและลูกค้ายังไม่ได้ลงนาม'));
        }

        $data = $request->validate([
            'decision' => 'required|in:signed,revision_requested',
            'customer_revision_note' => 'required_if:decision,revision_requested|nullable|string|max:2000',
            // ต้องมีหลักฐานที่ลูกค้าลงนาม เว้นแต่มีไฟล์ที่อัปโหลดไว้แล้ว
            'signed_attachment' => ($contract->hasUploadedSignedFile() ? 'nullable' : 'required_if:decision,signed')
                . '|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ], [
            'signed_attachment.required_if' => __('กรุณาแนบไฟล์สัญญาที่ลูกค้าลงนามแล้ว'),
            'signed_attachment.mimes' => __('ไฟล์สัญญาต้องเป็น PDF, JPG หรือ PNG'),
            'signed_attachment.max' => __('ไฟล์สัญญาต้องไม่เกิน 10 MB'),
        ]);

        $fromStatus = (string) ($contract->customer_sign_status ?? 'sent_to_client');

        if ($data['decision'] === 'revision_requested') {
            $this->signatures->clearApprovals($contract);
            $contract->customer_sign_status = 'revision_requested';
            $contract->customer_revision_note = $data['customer_revision_note'];
            $contract->executive_approval_status = 'draft';
            $contract->revision_no = ((int) ($contract->revision_no ?: 1)) + 1;
            $contract->save();
            $this->refreshSignedPdf($contract);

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
        DB::transaction(function () use ($contract) {
            $contract->save();
            // ปิดการขายแล้ว: สร้างหรือผูกลูกค้าปัจจุบันและหน้างานให้ทันที
            $this->clientProvision->provision($contract);
        });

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
            route('invoice-new.batch-create', ['contract' => $contract->id]),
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

    /**
     * ข้อ #21: ปุ่มเดียวส่งงานหลังลงนามให้ฝ่ายการเงินและฝ่ายปฏิบัติการครบทุกเรื่อง กดซ้ำได้โดยไม่ส่งซ้ำ
     */
    public function handoffPostSigningAll(int $id): RedirectResponse
    {
        $this->authorizeMarketing();
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()->where('parent_id', $parentId)->with(['items', 'client', 'quotation.siteSurvey'])->findOrFail($id);

        if ($notSigned = $this->rejectUnlessSigned($contract)) {
            return $notSigned;
        }

        $sent = DB::transaction(function () use ($contract, $parentId) {
            SecurityEmploymentContract::whereKey($contract->id)->lockForUpdate()->first();
            $sent = array_filter([
                $this->dispatchBillingHandoff($contract) ? __('ฝ่ายการเงิน (วางบิล)') : null,
                $this->dispatchManpowerHandoffToOp($contract) ? __('ฝ่ายปฏิบัติการ (กำลังพล)') : null,
                ($equipment = $this->dispatchEquipmentDraftToOp($contract)) && $equipment[1]
                    ? __('ฝ่ายปฏิบัติการ (ร่างใบเบิกอุปกรณ์ :no)', ['no' => $equipment[0]->requisition_no])
                    : null,
            ]);
            if ($sent !== []) {
                $this->workflowLog->record(
                    $parentId,
                    'contract',
                    (int) $contract->id,
                    'handoff_all_dispatched',
                    'signed',
                    'handoff_dispatched',
                    __('ส่งงานให้') . ' ' . implode(', ', $sent)
                );
            }

            return $sent;
        });

        $redirect = redirect()->route('marketing.v24.contract.show', $contract->id);

        return $sent === []
            ? $redirect->with('info', __('สัญญานี้ส่งเอกสารให้ทุกฝ่ายครบแล้ว'))
            : $redirect->with('success', __('ส่งเอกสารเรียบร้อยแล้ว') . ': ' . implode(', ', $sent));
    }

    private function contractHandoffLogged(SecurityEmploymentContract $contract, string $action): bool
    {
        return MarketingWorkflowLog::query()
            ->where('parent_id', $contract->parent_id)
            ->where('subject_type', 'contract')
            ->where('subject_id', $contract->id)
            ->where('action', $action)
            ->exists();
    }

    /** คืน false เมื่อเคยส่งแล้ว */
    private function dispatchBillingHandoff(SecurityEmploymentContract $contract): bool
    {
        if ($this->contractHandoffLogged($contract, 'handoff_billing')) {
            return false;
        }

        $this->workflowLog->record(
            (int) $contract->parent_id, 'contract', (int) $contract->id, 'handoff_billing',
            $contract->customer_sign_status, 'billing_sent', __('ฝ่ายการตลาดส่งเอกสารการวางบิลให้เจ้าหน้าที่การเงิน')
        );
        $terms = $contract->billingTermsText();
        $this->workflowLog->notifyRoles(
            (int) $contract->parent_id,
            ['Finance'],
            'marketing_billing_handoff',
            __('รับเอกสารการวางบิลจากแผนกการตลาด') . ': ' . $contract->contract_no,
            ($contract->employer_company_name ?: '-') . ' | ' . __('ยอดตามสัญญา :amount บาท', ['amount' => number_format((float) $contract->total_amount, 2)])
                . ($terms !== '' ? ' | ' . $terms : ''),
            route('invoice-new.batch-create', ['contract' => $contract->id]),
            'security_employment_contracts',
            (int) $contract->id
        );

        return true;
    }

    /** แจ้งฝ่ายปฏิบัติการให้จัดกำลังพล โดยไม่สร้างร่างใบขอกำลังพลค้างไว้ */
    private function dispatchManpowerHandoffToOp(SecurityEmploymentContract $contract): bool
    {
        if ($this->contractHandoffLogged($contract, 'handoff_op_manpower')) {
            return false;
        }

        $survey = $this->resolveLinkedSurvey($contract);
        $count = $contract->requiredHeadcount($survey);
        $breakdown = $contract->headcountBreakdown();
        $detail = __('กำลังพล :count นาย', ['count' => $count])
            . ($breakdown !== '' ? ' (' . $breakdown . ')' : '')
            . (($shift = $contract->requiredShiftInfo($survey)) ? ' | ' . $shift : '')
            . ' | ' . __('เริ่มงาน :date', ['date' => $contract->contract_start_date ? btDate($contract->contract_start_date, 'd/m/Y') : '-']);

        $this->workflowLog->record(
            (int) $contract->parent_id, 'contract', (int) $contract->id, 'handoff_op_manpower',
            'signed', 'manpower_sent_op', __('ฝ่ายการตลาดส่งเรื่องขอกำลังพลให้ฝ่ายปฏิบัติการ') . ' | ' . $detail
        );
        $this->workflowLog->notifyRoles(
            (int) $contract->parent_id,
            ['Operations', 'manager'],
            'mk_manpower_handoff_op',
            __('รับเรื่องขอกำลังพลเปิดหน่วยงานใหม่') . ': ' . $contract->contract_no,
            ($contract->employer_company_name ?: '-') . ' | ' . $detail,
            route('operations.v24.contract.work.manpower', $contract->id),
            'security_employment_contracts',
            (int) $contract->id
        );

        return true;
    }

    public function handoffBillingToFinance(int $id): RedirectResponse
    {
        $this->authorizeMarketing();
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()->where('parent_id', $parentId)->findOrFail($id);

        if ($notSigned = $this->rejectUnlessSigned($contract)) {
            return $notSigned;
        }

        $redirect = redirect()->route('marketing.v24.contract.show', $contract->id);

        return $this->dispatchBillingHandoff($contract)
            ? $redirect->with('success', __('ส่งเอกสารการวางบิลและแจ้งเตือนเจ้าหน้าที่การเงินเรียบร้อยแล้ว'))
            : $redirect->with('info', __('เอกสารการวางบิลของสัญญานี้ถูกส่งแจ้งเตือนฝ่ายการเงินแล้ว'));
    }

    public function confirmInternalManpower(Request $request, int $id): RedirectResponse
    {
        $this->authorizeOperations();
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);

        if ($notSigned = $this->rejectUnlessSigned($contract)) {
            return $notSigned;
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
        $this->authorizeOperations();
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->with(['quotation.siteSurvey'])
            ->findOrFail($id);

        if ($notSigned = $this->rejectUnlessSigned($contract)) {
            return $notSigned;
        }

        $survey = $this->resolveLinkedSurvey($contract);
        $user = Auth::user();

        $pr = PersonnelRequest::query()
            ->where('parent_id', $parentId)
            ->where('security_employment_contract_id', $contract->id)
            ->first();

        if (!$pr) {
            $nameParts = preg_split('/\s+/', trim((string) ($user->name ?? 'Operations'))) ?: ['Operations'];
            $totalGuards = $contract->requiredHeadcount($survey);
            $breakdown = $contract->headcountBreakdown();
            $purposes = ['เปิดหน่วยงานใหม่ตามสัญญา ' . $contract->contract_no . ' (' . ($contract->employer_company_name ?: '-') . ')'];
            if ($breakdown !== '') {
                $purposes[] = 'กำลังพลตามสัญญา: ' . $breakdown;
            }

            $pr = PersonnelRequest::create([
                'parent_id' => $parentId,
                'client_id' => $contract->client_id,
                'client_location_id' => $contract->employer_client_location_id,
                'security_employment_contract_id' => (int) $contract->id,
                'site_survey_info_id' => $survey ? (int) $survey->id : null,
                'shift_info' => $contract->requiredShiftInfo($survey),
                'status' => 'submitted',
                'document_date' => Carbon::today(),
                'requester_first_name' => $nameParts[0] ?? 'Operations',
                'requester_last_name' => $nameParts[1] ?? '-',
                'requester_position' => (string) ($user->type ?? 'Operations'),
                'requester_department' => 'ฝ่ายปฏิบัติการ (OP)',
                'qty_security_guard_male' => max(1, $totalGuards),
                'qty_security_guard_female' => 0,
                'required_date' => $contract->contract_start_date ?? Carbon::today()->addDays(7),
                'purposes' => $purposes,
            ]);
        } else {
            $pr->status = 'submitted';
            if ($survey && empty($pr->site_survey_info_id)) {
                $pr->site_survey_info_id = (int) $survey->id;
                $pr->shift_info = $pr->shift_info ?: $contract->requiredShiftInfo($survey);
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

    /**
     * MWF-03: การตลาดส่งข้อมูลให้ฝ่ายปฏิบัติการ ระบบสร้างใบเบิกฉบับร่างจากใบสำรวจหน้างานรอไว้ให้
     */
    public function handoffEquipmentDraftToOp(int $id): RedirectResponse
    {
        $this->authorizeMarketing();
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()->where('parent_id', $parentId)->with(['quotation.siteSurvey'])->findOrFail($id);

        if ($notSigned = $this->rejectUnlessSigned($contract)) {
            return $notSigned;
        }

        // ปุ่มเดิมสร้างร่างว่างได้ เพราะผู้กดตั้งใจให้ฝ่ายปฏิบัติการเลือกของเอง
        [$req, $created] = $this->dispatchEquipmentDraftToOp($contract, true);

        $redirect = redirect()->route('marketing.v24.contract.show', $contract->id);

        return $created
            ? $redirect->with('success', __('สร้างร่างใบเบิกอุปกรณ์ :no และแจ้งฝ่ายปฏิบัติการแล้ว', ['no' => $req->requisition_no]))
            : $redirect->with('info', __('สัญญานี้มีใบเบิกอุปกรณ์แล้ว (:no)', ['no' => $req->requisition_no]));
    }

    private function contractEquipment(): \App\Services\Warehouse\ContractEquipmentResolverService
    {
        return app(\App\Services\Warehouse\ContractEquipmentResolverService::class);
    }

    /**
     * สร้างร่างใบเบิกอุปกรณ์หน้างานให้ฝ่ายปฏิบัติการ ใช้รายการในใบเสนอราคาก่อน ถ้าไม่มีใช้ใบสำรวจ
     *
     * @return array{0: StockRequisition, 1: bool}|null null เมื่อสัญญาไม่มีรายการอุปกรณ์และไม่ยอมให้สร้างร่างว่าง
     */
    private function dispatchEquipmentDraftToOp(SecurityEmploymentContract $contract, bool $allowEmpty = false): ?array
    {
        $parentId = (int) $contract->parent_id;
        $survey = $this->resolveLinkedSurvey($contract);
        $result = DB::transaction(function () use ($parentId, $contract, $survey, $allowEmpty) {
            SecurityEmploymentContract::whereKey($contract->id)->lockForUpdate()->first();
            $existing = StockRequisition::where('parent_id', $parentId)->where('security_employment_contract_id', $contract->id)->where('requisition_scope', 'site')->first();
            if ($existing) {
                return [$existing, false];
            }

            $stockItems = StockItem::where('parent_id', $parentId)->whereNotNull('warehouse_id')->orderBy('name')->get();
            $allRows = app(SurveyEquipmentRows::class)->forSignedContract($contract, $survey, $stockItems);
            if ($allRows === [] && !$allowEmpty) {
                return null;
            }
            $rows = collect($allRows)->filter(fn ($row) => $stockItems->contains('id', $row['stock_item_id']));

            $req = StockRequisition::create([
                'requisition_no' => StockRequisition::generateRequisitionNo($parentId),
                // ผู้เบิกจริงคือฝ่ายปฏิบัติการที่ตรวจและกดส่ง
                'requester_name' => 'ฝ่ายปฏิบัติการ (OP)',
                'requester_affiliation' => 'ฝ่ายปฏิบัติการ (OP)',
                'purpose' => 'new_unit',
                'requisition_scope' => 'site',
                'quotation_id' => $contract->quotation_id,
                'purpose_other' => mb_substr((string) ($survey?->equipment_notes ?: 'อุปกรณ์เปิดหน่วยงานใหม่ตามสัญญา ' . $contract->contract_no), 0, 190),
                'warehouse_id' => $rows->map(fn ($row) => $stockItems->firstWhere('id', $row['stock_item_id'])->warehouse_id)->mode()[0]
                    ?? Warehouse::where('parent_id', $parentId)->value('id'),
                'client_location_id' => $contract->employer_client_location_id,
                'security_employment_contract_id' => (int) $contract->id,
                'site_survey_info_id' => $survey?->id,
                'requisition_date' => Carbon::today(),
                'status' => 'draft',
                'parent_id' => $parentId,
                'created_by' => (int) Auth::id(),
                'billing_type' => 'no_charge',
                'is_payroll_deductible' => false,
            ]);
            foreach ($rows as $row) {
                StockRequisitionItem::create($row + [
                    'stock_requisition_id' => $req->id,
                    'unit_price' => (float) $stockItems->firstWhere('id', $row['stock_item_id'])->effectiveGuardDeductPrice(),
                    'is_chargeable' => false,
                ]);
            }
            $this->contractEquipment()->linkItems($req);

            return [$req, true];
        });

        if ($result === null || !$result[1]) {
            return $result;
        }

        $req = $result[0];
        $this->workflowLog->record(
            $parentId,
            'contract',
            (int) $contract->id,
            'handoff_equipment_draft',
            'signed',
            'equipment_draft_op',
            __('ฝ่ายการตลาดส่งข้อมูลเปิดใบเบิกอุปกรณ์ :no ให้ฝ่ายปฏิบัติการตรวจ', ['no' => $req->requisition_no])
        );
        $this->workflowLog->notifyRoles(
            $parentId,
            ['Operations'],
            'mk_equipment_draft_op',
            __('มีร่างใบเบิกอุปกรณ์รอตรวจและส่งคลัง') . ': ' . $req->requisition_no,
            ($contract->employer_company_name ?: '-') . ' | ' . $contract->contract_no,
            route('operations.v24.contract.work.equipment', $contract->id),
            'stock_requisitions',
            (int) $req->id
        );

        return $result;
    }

    public function handoffEquipmentToWarehouse(Request $request, int $id): RedirectResponse
    {
        $this->authorizeOperations();
        $parentId = (int) parentId();
        $contract = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->with(['quotation.siteSurvey'])
            ->findOrFail($id);

        if ($notSigned = $this->rejectUnlessSigned($contract)) {
            return $notSigned;
        }

        $survey = $this->resolveLinkedSurvey($contract);
        $user = Auth::user();

        $existingReq = StockRequisition::query()
            ->where('parent_id', $parentId)
            ->where('security_employment_contract_id', $contract->id)
            ->where('requisition_scope', 'site')
            ->first();

        if ($existingReq && !$existingReq->isContractDraft()) {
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
            'over_contract_reason' => 'nullable|string|max:1000',
        ]);
        // Q9: เบิกเกินสัญญาได้เมื่อระบุเหตุผล และต้องผ่านผู้บริหาร
        $overContract = $this->contractEquipment()->overSiteQuota(
            $contract,
            $validated['items'] ?? ($existingReq?->items()->get(['stock_item_id', 'quantity'])->toArray() ?? []),
            $existingReq?->id
        );
        $overReason = trim((string) ($validated['over_contract_reason'] ?? ''));
        if ($overContract !== [] && $overReason === '') {
            $message = __('เบิกเกินสัญญา: :items กรุณาระบุเหตุผล', ['items' => implode(', ', $overContract)]);

            return redirect()->back()->with('error', $message)->withErrors(['over_contract_reason' => $message])->withInput();
        }

        $req = DB::transaction(function () use ($parentId, $contract, $survey, $user, $validated, $overContract, $overReason) {
            SecurityEmploymentContract::whereKey($contract->id)->lockForUpdate()->first();
            $existing = StockRequisition::query()
                ->where('parent_id', $parentId)
                ->where('security_employment_contract_id', $contract->id)
                ->where('requisition_scope', 'site')
                ->first();
            // มีคนส่งไปแล้วระหว่างที่เปิดหน้านี้อยู่
            if ($existing && !$existing->isContractDraft()) {
                return $existing;
            }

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
                    'requisition_scope' => 'site',
                    'quotation_id' => $contract->quotation_id,
                    'purpose_other' => mb_substr(trim(($validated['note'] ?? '') !== '' ? $validated['note'] : $equipSummary), 0, 190),
                    'warehouse_id' => $warehouseId,
                    'client_location_id' => $contract->employer_client_location_id,
                    'security_employment_contract_id' => (int) $contract->id,
                    'site_survey_info_id' => $survey ? (int) $survey->id : null,
                    'requisition_date' => Carbon::today(),
                    'status' => 'draft',
                    'parent_id' => $parentId,
                    'created_by' => (int) $user->id,
                    // อุปกรณ์ของหน่วยงานใหม่ ไม่หักเงินผู้ที่กดส่ง
                    'billing_type' => 'no_charge',
                    'is_payroll_deductible' => false,
                ];
                $existing = StockRequisition::create($attrs);
            } else {
                if ($warehouseId) {
                    $existing->warehouse_id = $warehouseId;
                }
                if (!empty($validated['note'])) {
                    $existing->purpose_other = mb_substr($validated['note'], 0, 190);
                }
                // ฝ่ายปฏิบัติการที่ตรวจและส่งร่าง เป็นผู้เบิกของใบนี้
                $existing->requester_id = (int) $user->id;
                $existing->requester_name = (string) $user->name;
                $existing->requester_position = (string) ($user->type ?? 'Operations');
                $existing->requisition_date = Carbon::today();
                $existing->billing_type = 'no_charge';
                $existing->is_payroll_deductible = false;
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
                        'is_chargeable' => false,
                        'remark' => $row['remark'] ?? null,
                    ]);
                }
            }

            $this->contractEquipment()->linkItems($existing);
            $existing->is_out_of_contract = $overContract !== [];
            $existing->over_contract_reason = $overContract !== [] ? $overReason : null;

            return $this->requisitionFlow->submit($existing, $user);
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
            ['Purchasing'],
            'op_equipment_sent_wh',
            __('รับใบเบิกอุปกรณ์เปิดหน่วยงานใหม่') . ': ' . $req->requisition_no,
            ($contract->employer_company_name ?: '-') . ' | ' . ($itemCount > 0 ? __(':count รายการจากคลัง', ['count' => $itemCount]) : ($req->purpose_other ?: '-')),
            route('stock-requisition.show', encrypt($req->id)),
            'stock_requisitions',
            (int) $req->id
        );

        return redirect()->back()->with('success', __('สร้างและส่งใบเบิกอุปกรณ์ (:no) จากคลังสินค้าเรียบร้อยแล้ว', ['no' => $req->requisition_no]));
    }

    /**
     * ใบสำรวจที่ทำใหม่หลังลูกค้าไม่ยอมรับราคา: ให้ใบเสนอราคาเดิมอ้างอิงผลสำรวจล่าสุด
     * เฉพาะตอนที่ใบเสนอราคายังแก้ไขได้
     */
    private function attachResurveyToQuotation(SiteSurveyInfo $survey): ?Quotation
    {
        if (empty($survey->quotation_id)) {
            return null;
        }

        $quotation = Quotation::query()->where('parent_id', $survey->parent_id)->find((int) $survey->quotation_id);
        if (!$quotation
            || (int) $quotation->site_survey_info_id === (int) $survey->id
            || $this->findActiveContractForQuotation((int) $survey->parent_id, (int) $quotation->id)
            || ($quotation->customer_status !== 'rejected'
                && in_array($quotation->approval_status, ['pending_mk_manager', 'pending_executive', 'approved'], true))) {
            return null;
        }

        $quotation->site_survey_info_id = (int) $survey->id;
        $quotation->needs_resurvey = false;
        $quotation->save();

        $this->workflowLog->record(
            (int) $survey->parent_id,
            'quotation',
            (int) $quotation->id,
            'resurvey_attached',
            (string) $quotation->customer_status,
            (string) $quotation->customer_status,
            __('ใช้ผลสำรวจหน้างานใหม่ :no', ['no' => $survey->survey_no ?: ('SUR-' . $survey->id)])
        );

        return $quotation;
    }

    private function findActiveContractForQuotation(int $parentId, int $quotationId, bool $lock = false): ?SecurityEmploymentContract
    {
        $query = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->where('quotation_id', $quotationId)
            ->where('status', '!=', 'void');

        if (Schema::hasColumn('security_employment_contracts', 'is_void')) {
            $query->where(function ($q) {
                $q->whereNull('is_void')->orWhere('is_void', false);
            });
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->orderByDesc('id')->first();
    }

    private function generateUniqueContractNo(int $parentId): string
    {
        $beYear = (int) date('Y') + 543;
        $attempts = 0;

        do {
            $contractNo = SecurityEmploymentContract::generateContractNo($parentId);
            $exists = SecurityEmploymentContract::query()
                ->where('parent_id', $parentId)
                ->where('contract_no', $contractNo)
                ->exists();
            $attempts++;
        } while ($exists && $attempts < 10);

        if ($exists) {
            $contractNo = sprintf('A.N.P. %d / %05d', $beYear, random_int(10000, 99999));
        }

        return $contractNo;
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
