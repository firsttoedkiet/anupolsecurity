<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use App\Services\Marketing\MarketingWorkflowLogService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatrolSiteSurveyMobileController extends Controller
{
    public function __construct(
        private readonly MarketingWorkflowLogService $workflowLog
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
        if (in_array($type, ['patrol', 'operations', 'manager', 'owner', 'super admin'], true)) {
            return true;
        }

        return $user->can('manage patrol site survey')
            || $user->can('manage op site survey')
            || $user->can('manage patrol work');
    }

    private function isAdminOrOp($user): bool
    {
        $type = strtolower(trim((string) ($user->type ?? '')));

        return in_array($type, ['operations', 'manager', 'owner', 'super admin'], true)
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
            'can_accept' => in_array($sv->status, ['patrol_assigned', 'patrol_returned'], true)
                && (int) $sv->patrol_user_id === (int) auth()->id(),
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

    /** @return list<string> */
    private function itemNotes($items): array
    {
        return array_values(array_map(
            fn ($item) => trim(($item['name'] ?? '') . ' ' . max(1, (int) ($item['quantity'] ?? 1)) . ' ' . ($item['unit'] ?? 'ชิ้น')),
            array_filter(is_array($items) ? $items : [], fn ($item) => is_array($item) && !empty($item['name']))
        ));
    }

    /** @param list<string> $itemNotes */
    private function withoutItemNotes(string $notes, array $itemNotes): string
    {
        foreach (array_unique($itemNotes) as $itemNote) {
            $notes = preg_replace('/(^|, )' . preg_quote($itemNote, '/') . '(?=, |$)/u', '', $notes) ?? $notes;
        }

        return trim($notes, ', ');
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

    public function accept(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$this->canAccessSurvey($user)) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $parentId = $this->resolveParentId($user);
        $query = SiteSurveyInfo::query()->where('parent_id', $parentId);
        if (!$this->isAdminOrOp($user)) {
            $query->where('patrol_user_id', (int) $user->id);
        }
        $survey = $query->findOrFail($id);
        if ((int) $survey->patrol_user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => __('เฉพาะสายตรวจที่ได้รับมอบหมายงานนี้เท่านั้นที่สามารถรับงานและบันทึกผลสำรวจได้'),
            ], 403);
        }

        if (in_array($survey->status, ['patrol_completed', 'returned'], true)) {
            return response()->json(['success' => false, 'message' => 'ใบสำรวจนี้ส่งผลเรียบร้อยแล้ว'], 422);
        }

        $fromStatus = (string) $survey->status;
        $survey->status = 'in_progress';
        $survey->save();

        $this->workflowLog->record(
            $parentId,
            'site_survey',
            (int) $survey->id,
            'patrol_accept_mobile',
            $fromStatus,
            'in_progress',
            'สายตรวจกดรับงานและเริ่มลงพื้นที่สำรวจ (Mobile App)'
        );

        return response()->json([
            'success' => true,
            'message' => 'รับงานสำรวจหน้างานเรียบร้อยแล้ว',
            'data' => $this->formatSurvey($survey->fresh(['patrolUser'])),
        ]);
    }

    public function submit(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        if (!$this->canAccessSurvey($user)) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $parentId = $this->resolveParentId($user);
        $query = SiteSurveyInfo::query()->where('parent_id', $parentId);
        if (!$this->isAdminOrOp($user)) {
            $query->where('patrol_user_id', (int) $user->id);
        }
        $survey = $query->findOrFail($id);
        if ((int) $survey->patrol_user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => __('เฉพาะสายตรวจที่ได้รับมอบหมายงานนี้เท่านั้นที่สามารถรับงานและบันทึกผลสำรวจได้'),
            ], 403);
        }

        if (in_array($survey->status, ['patrol_completed', 'returned'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'ใบสำรวจนี้ถูกส่งผลให้ OP ตรวจสอบเรียบร้อยแล้ว ไม่สามารถส่งซ้ำได้',
            ], 422);
        }

        $data = $request->validate([
            'guard_headcount' => 'required|integer|min:1|max:5000',
            'shift_info' => 'required|string|max:255',
            'special_points' => 'nullable|string|max:2000',
            'equipment_notes' => 'nullable|string|max:2000',
            'equipment_items' => 'nullable|array',
            'equipment_items.*.stock_item_id' => 'nullable|integer|exists:stock_items,id',
            'equipment_items.*.quantity' => 'nullable|integer|min:1',
            'equipment_items.*.unit' => 'nullable|string|max:30',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'survey_result_notes' => 'nullable|string|max:3000',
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

        // แอปส่งข้อความเดิมกลับมาด้วย จึงตัดส่วนที่ระบบเคยต่อจากรายการอุปกรณ์ออกก่อน ไม่ให้ซ้ำเมื่อส่งใหม่
        $manualNotes = $this->withoutItemNotes(
            trim((string) ($data['equipment_notes'] ?? '')),
            array_merge($composedParts, $this->itemNotes($survey->equipment_items))
        );
        $finalEquipNotes = trim(implode(', ', array_filter([
            implode(', ', $composedParts),
            $manualNotes,
        ])));

        $fromStatus = (string) $survey->status;
        $survey->guard_headcount = (int) $data['guard_headcount'];
        $survey->shift_info = $data['shift_info'];
        $survey->special_points = $data['special_points'] ?? null;
        $survey->equipment_items = !empty($structuredEquip) ? $structuredEquip : null;
        $survey->equipment_notes = $finalEquipNotes !== '' ? $finalEquipNotes : null;
        $survey->survey_result_notes = $data['survey_result_notes'] ?? null;
        if (isset($data['latitude']) && $data['latitude'] !== '' && $data['latitude'] !== null) {
            $survey->latitude = $data['latitude'];
        }
        if (isset($data['longitude']) && $data['longitude'] !== '' && $data['longitude'] !== null) {
            $survey->longitude = $data['longitude'];
        }
        $survey->surveyor_name = (string) ($user->name ?? '');
        app(\App\Services\SiteSurveyInfoSignatureImageService::class)->stampSurveyor($survey, $user);
        $survey->patrol_submitted_at = Carbon::now();
        $survey->op_review_status = 'pending';
        $survey->status = 'patrol_completed';
        $survey->save();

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
