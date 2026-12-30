<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use App\Services\Marketing\MarketingWorkflowLogService;
use App\Services\Marketing\PatrolSurveyPayloadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatrolSiteSurveyMobileController extends Controller
{
    public function __construct(
        private readonly MarketingWorkflowLogService $workflowLog,
        private readonly PatrolSurveyPayloadService $patrolSurvey
    ) {
    }

    private function resolveParentId($user): int
    {
        if (!$user) {
            return 0;
        }
        if (strtolower((string) ($user->type ?? '')) === 'owner') {
            return (int) $user->id;
        }

        return (int) ($user->parent_id ?: $user->id);
    }

    private function canAccessSurvey($user): bool
    {
        if (!$user) {
            return false;
        }
        $type = strtolower(trim((string) ($user->type ?? '')));
        if (in_array($type, ['super admin'], true) || $user->actsAsType(['patrol', 'operations', 'manager', 'owner'])) {
            return true;
        }

        return $user->can('manage patrol site survey')
            || $user->can('manage op site survey')
            || $user->can('manage patrol work');
    }

    private function isAdminOrOp($user): bool
    {
        if (SiteSurveyInfo::limitedToOwn($user)) {
            return false;
        }
        $type = strtolower(trim((string) ($user->type ?? '')));

        return $type === 'super admin'
            || ($user && $user->actsAsType(['operations', 'manager', 'owner']))
            || ($user && $user->can('manage op site survey'));
    }

    private function formatSurvey(SiteSurveyInfo $sv): array
    {
        $statusLabels = [
            'draft' => 'ฉบับร่าง',
            'requested' => 'รอ OP มอบหมายสายตรวจ',
            'scheduled' => 'นัดหมายแล้ว',
            'patrol_assigned' => 'ได้รับมอบหมาย (รอรับงาน)',
            'in_progress' => 'กำลังลงพื้นที่สำรวจ',
            'patrol_completed' => 'ส่งผลแล้ว — รอ OP ตรวจ',
            'patrol_returned' => 'OP ส่งกลับให้แก้ไข',
            'returned' => 'ผ่านการตรวจสอบแล้ว',
        ];

        return [
            'id' => (int) $sv->id,
            'survey_no' => $sv->survey_no ?: ('SUR-' . $sv->id),
            'establishment_name' => (string) ($sv->establishment_name ?: '-'),
            'establishment_type' => (string) ($sv->establishment_type ?: ''),
            'location' => (string) ($sv->location ?: ''),
            'employer_representative' => (string) ($sv->employer_representative ?: ''),
            'contact_phone' => (string) ($sv->contact_phone ?: ($sv->representative_phone ?: '')),
            'status' => (string) ($sv->status ?: 'draft'),
            'status_label' => $statusLabels[$sv->status] ?? (string) $sv->status,
            'is_submitted' => in_array($sv->status, ['patrol_completed', 'returned'], true),
            'can_accept' => $sv->needsPatrolAcceptance() && (int) $sv->patrol_user_id === (int) auth()->id(),
            'is_accepted' => $sv->patrol_accepted_at !== null && !$sv->needsPatrolAcceptance(),
            'must_accept_before_edit' => $sv->needsPatrolAcceptance(),
            'patrol_assigned_at' => btDate($sv->patrol_assigned_at, 'd/m/Y H:i') ?: null,
            'patrol_accepted_at' => btDate($sv->patrol_accepted_at, 'd/m/Y H:i') ?: null,
            'patrol_draft_saved_at' => btDate($sv->patrol_draft_saved_at, 'd/m/Y H:i') ?: null,
            'appointment_at' => $sv->appointment_at ? btDate($sv->appointment_at, 'd/m/Y H:i') : null,
            'patrol_submitted_at' => $sv->patrol_submitted_at ? btDate($sv->patrol_submitted_at, 'd/m/Y H:i') : null,
            'patrol_user_name' => $sv->patrolUser?->name ?? null,
            'op_review_status' => $sv->op_review_status,
            'op_review_note' => $sv->op_review_note,
            'guard_headcount' => $sv->guard_headcount ? (int) $sv->guard_headcount : null,
            'shift_info' => (string) ($sv->shift_info ?? ''),
            'special_points' => (string) ($sv->special_points ?? ''),
            'equipment_notes' => (string) ($sv->equipment_notes ?? ''),
            'equipment_items' => is_array($sv->equipment_items) ? $sv->equipment_items : [],
            'latitude' => $sv->latitude !== null ? (string) $sv->latitude : '',
            'longitude' => $sv->longitude !== null ? (string) $sv->longitude : '',
            'survey_result_notes' => (string) ($sv->survey_result_notes ?? ''),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$this->canAccessSurvey($user)) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $parentId = $this->resolveParentId($user);
        $filter = (string) $request->query('status', 'all');

        $query = SiteSurveyInfo::query()
            ->where('parent_id', $parentId)
            ->with(['patrolUser'])
            ->orderByDesc('id');

        if (!$this->isAdminOrOp($user)) {
            $query->where('patrol_user_id', (int) $user->id);
        } else {
            $query->whereNotNull('patrol_user_id');
        }

        if ($filter === 'pending') {
            $query->whereIn('status', ['patrol_assigned', 'in_progress', 'patrol_returned']);
        } elseif ($filter === 'submitted') {
            $query->whereIn('status', ['patrol_completed', 'returned']);
        }

        $surveys = $query->limit(50)->get()->map(fn (SiteSurveyInfo $sv) => $this->formatSurvey($sv))->values();

        return response()->json([
            'success' => true,
            'data' => $surveys,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$this->canAccessSurvey($user)) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $parentId = $this->resolveParentId($user);
        $query = SiteSurveyInfo::query()
            ->where('parent_id', $parentId)
            ->with(['patrolUser']);

        if (!$this->isAdminOrOp($user)) {
            $query->where('patrol_user_id', (int) $user->id);
        }

        $survey = $query->findOrFail($id);

        $stockItems = StockItem::query()
            ->where('parent_id', $parentId)
            ->orderBy('name')
            ->get(['id', 'equipment_code', 'name', 'size', 'quantity'])
            ->map(fn (StockItem $si) => [
                'id' => (int) $si->id,
                'code' => (string) ($si->equipment_code ?? ''),
                'name' => (string) $si->name . ($si->size ? ' (' . $si->size . ')' : ''),
                'quantity' => (int) $si->quantity,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => $this->formatSurvey($survey),
            'stock_items' => $stockItems,
        ]);
    }

    /** คืนใบสำรวจเมื่อผู้ใช้เป็นสายตรวจเจ้าของงาน ไม่ใช่ก็คืนคำตอบที่ปฏิเสธ */
    private function surveyForPatrol(Request $request, int $id): SiteSurveyInfo|JsonResponse
    {
        $user = $request->user();
        if (!$this->canAccessSurvey($user)) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $survey = SiteSurveyInfo::query()->where('parent_id', $this->resolveParentId($user))->findOrFail($id);
        if ((int) $survey->patrol_user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => __('เฉพาะสายตรวจที่ได้รับมอบหมายงานนี้เท่านั้นที่สามารถรับงานและบันทึกผลสำรวจได้'),
            ], 403);
        }

        return $survey;
    }

    public function accept(Request $request, int $id): JsonResponse
    {
        $survey = $this->surveyForPatrol($request, $id);
        if ($survey instanceof JsonResponse) {
            return $survey;
        }
        if (!$this->patrolSurvey->accept($survey, $request->user(), true)) {
            return response()->json([
                'success' => false,
                'message' => $this->patrolSurvey->editBlockReason($survey) ?? __('รับงานนี้ไว้แล้ว กรอกผลสำรวจต่อได้เลย'),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'รับงานสำรวจหน้างานเรียบร้อยแล้ว',
            'data' => $this->formatSurvey($survey->fresh(['patrolUser'])),
        ]);
    }

    public function saveDraft(Request $request, int $id): JsonResponse
    {
        $survey = $this->surveyForPatrol($request, $id);
        if ($survey instanceof JsonResponse) {
            return $survey;
        }
        if ($reason = $this->patrolSurvey->editBlockReason($survey)) {
            return response()->json(['success' => false, 'message' => $reason], 422);
        }

        $data = $request->validate($this->patrolSurvey->draftRules((int) $survey->parent_id));
        $this->patrolSurvey->saveDraft($survey, $data, true);

        return response()->json([
            'success' => true,
            'message' => __('บันทึกแบบร่างแล้ว กลับมาทำต่อภายหลังได้'),
            'data' => $this->formatSurvey($survey->fresh(['patrolUser'])),
        ]);
    }

    public function submit(Request $request, int $id): JsonResponse
    {
        $survey = $this->surveyForPatrol($request, $id);
        if ($survey instanceof JsonResponse) {
            return $survey;
        }
        if ($reason = $this->patrolSurvey->editBlockReason($survey)) {
            return response()->json(['success' => false, 'message' => $reason], 422);
        }

        $parentId = (int) $survey->parent_id;
        $data = $request->validate($this->patrolSurvey->submitRules($parentId));
        $fromStatus = (string) $survey->status;
        $this->patrolSurvey->markSubmitted($survey, $data, $request->user());

        $this->workflowLog->record(
            $parentId,
            'site_survey',
            (int) $survey->id,
            'patrol_submit_mobile',
            $fromStatus,
            'patrol_completed',
            'สายตรวจส่งผลสำรวจจาก Mobile App (กำลังพล ' . $survey->guard_headcount . ' นาย)'
        );

        $this->workflowLog->notifyRoles(
            $parentId,
            ['Operations', 'manager', 'owner'],
            'survey_patrol_submitted',
            __('สายตรวจส่งผลสำรวจรอ OP ตรวจสอบ') . ': ' . ($survey->survey_no ?: ('#' . $survey->id)),
            ($survey->establishment_name ?: '-') . ' | กำลังพล ' . $survey->guard_headcount . ' นาย',
            route('operations.v24.surveys.show', $survey->id),
            'site_survey_infos',
            (int) $survey->id
        );

        return response()->json([
            'success' => true,
            'message' => 'ส่งผลสำรวจหน้างานให้ฝ่ายปฏิบัติการ (OP) ตรวจสอบเรียบร้อยแล้ว',
            'data' => $this->formatSurvey($survey->fresh(['patrolUser'])),
        ]);
    }
}
