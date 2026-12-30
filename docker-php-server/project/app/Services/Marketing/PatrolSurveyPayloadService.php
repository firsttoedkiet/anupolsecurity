<?php

namespace App\Services\Marketing;

use App\Models\MarketingWorkflowLog;
use App\Models\SiteSurveyInfo;
use App\Models\StockItem;
use App\Models\User;
use App\Services\SiteSurveyInfoSignatureImageService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Feedback #13 และ #14: รับงาน บันทึกร่าง และส่งผลสำรวจ ใช้ร่วมกันทั้งเว็บและมือถือ */
class PatrolSurveyPayloadService
{
    /** ข้อ 2–24 ของใบสำรวจ กรอกได้เฉพาะบนเว็บ */
    public const INSPECTION_FIELDS = [
        'area_size', 'building_percentage_info', 'entrance_exit_info', 'restricted_areas', 'fence_wall_details',
        'building_count', 'energy_source', 'resident_employee_count', 'security_guard_count', 'property_loss_history',
        'internal_construction_status', 'external_connection_details', 'local_influence_impact', 'establishment_policy',
        'barrier_use', 'lighting', 'communication', 'alarm_system', 'training_focus', 'person_vehicle_control',
        'inspection_measures', 'record_keeping', 'vulnerable_points',
    ];

    private const DRAFT_ACTIONS = ['patrol_save_draft', 'patrol_save_draft_mobile'];

    public function __construct(
        private readonly MarketingWorkflowLogService $workflowLog,
        private readonly SiteSurveyInfoSignatureImageService $signatures
    ) {
    }

    /** @return array<string, mixed> */
    public function submitRules(int $parentId): array
    {
        return ['guard_headcount' => 'required|integer|min:1|max:5000', 'shift_info' => 'required|string|max:255']
            + $this->draftRules($parentId);
    }

    /** @return array<string, mixed> */
    public function draftRules(int $parentId): array
    {
        return [
            'guard_headcount' => 'nullable|integer|min:0|max:5000',
            'shift_info' => 'nullable|string|max:255',
            'equipment_notes' => 'nullable|string|max:2000',
            'equipment_items' => 'nullable|array',
            'equipment_items.*.stock_item_id' => ['nullable', 'integer', Rule::exists('stock_items', 'id')->where('parent_id', $parentId)],
            'equipment_items.*.quantity' => 'nullable|integer|min:1',
            'equipment_items.*.unit' => 'nullable|string|max:30',
            'special_points' => 'nullable|string|max:2000',
            'survey_result_notes' => 'nullable|string|max:3000',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ] + array_fill_keys(self::INSPECTION_FIELDS, 'nullable|string|max:2000');
    }

    /** เหตุผลที่ยังบันทึกหรือส่งผลไม่ได้ คืนค่า null เมื่อทำได้ */
    public function editBlockReason(SiteSurveyInfo $survey): ?string
    {
        if (in_array($survey->status, [SiteSurveyInfo::STATUS_PATROL_COMPLETED, SiteSurveyInfo::STATUS_RETURNED], true)) {
            return __('ใบสำรวจนี้ส่งให้ฝ่ายปฏิบัติการตรวจสอบแล้ว ส่งซ้ำไม่ได้');
        }

        return $survey->status === SiteSurveyInfo::STATUS_IN_PROGRESS && $survey->patrol_accepted_at !== null
            ? null
            : __('กรุณากดรับงานก่อนบันทึกหรือส่งผลสำรวจ');
    }

    /** คืนค่า false เมื่อใบนี้ไม่ได้รอรับงาน เช่น กดซ้ำ หรือเพิ่งถูกมอบให้ผู้อื่น */
    public function accept(SiteSurveyInfo $survey, User $patrol, bool $mobile = false): bool
    {
        $fromStatus = null;
        $accepted = DB::transaction(function () use ($survey, $patrol, &$fromStatus): bool {
            $locked = SiteSurveyInfo::query()->whereKey($survey->id)->lockForUpdate()->first();
            if (! $locked || (int) $locked->patrol_user_id !== (int) $patrol->id || ! $locked->needsPatrolAcceptance()) {
                return false;
            }
            $fromStatus = (string) $locked->status;
            $locked->patrol_accepted_at = Carbon::now();
            $locked->patrol_started_at = Carbon::now();
            $locked->status = SiteSurveyInfo::STATUS_IN_PROGRESS;

            return $locked->save();
        });
        $survey->refresh();
        if (! $accepted) {
            return false;
        }

        $isCorrection = $fromStatus === SiteSurveyInfo::STATUS_PATROL_RETURNED;
        $this->workflowLog->record(
            (int) $survey->parent_id,
            'site_survey',
            (int) $survey->id,
            $mobile ? 'patrol_accept_mobile' : 'patrol_accept',
            $fromStatus,
            $survey->status,
            $isCorrection ? __('สายตรวจรับทราบและรับงานแก้ไข') : __('สายตรวจรับงานและเริ่มลงพื้นที่สำรวจ'),
            $patrol
        );
        $this->workflowLog->notifyRoles(
            (int) $survey->parent_id,
            ['Operations', 'manager'],
            'survey_patrol_accepted',
            ($isCorrection ? __('สายตรวจรับงานแก้ไขแล้ว') : __('สายตรวจรับงานสำรวจแล้ว')) . ': ' . ($survey->survey_no ?: ('#' . $survey->id)),
            implode(' | ', [
                $survey->establishment_name ?: '-',
                (string) $patrol->name,
                __('รับเมื่อ :time', ['time' => btDate($survey->patrol_accepted_at, 'd/m/Y H:i')]),
            ]),
            route('operations.v24.surveys.show', $survey->id),
            'site_survey_infos',
            (int) $survey->id
        );

        return true;
    }

    /** @param array<string, mixed> $data ค่าที่ผ่าน draftRules แล้ว */
    public function saveDraft(SiteSurveyInfo $survey, array $data, bool $mobile = false): void
    {
        $this->apply($survey, $data);
        $survey->patrol_draft_saved_at = Carbon::now();
        $survey->save();

        // บันทึกร่างติดกันหลายครั้งเก็บประวัติบรรทัดเดียว เวลาล่าสุดดูที่ patrol_draft_saved_at
        $lastAction = MarketingWorkflowLog::query()->where('subject_type', 'site_survey')
            ->where('subject_id', $survey->id)->orderByDesc('id')->value('action');
        if (! in_array($lastAction, self::DRAFT_ACTIONS, true)) {
            $this->workflowLog->record(
                (int) $survey->parent_id,
                'site_survey',
                (int) $survey->id,
                self::DRAFT_ACTIONS[(int) $mobile],
                $survey->status,
                $survey->status,
                __('สายตรวจบันทึกผลสำรวจแบบร่าง')
            );
        }
    }

    /** @param array<string, mixed> $data ค่าที่ผ่าน submitRules แล้ว */
    public function markSubmitted(SiteSurveyInfo $survey, array $data, User $patrol): void
    {
        $this->apply($survey, $data);
        $survey->surveyor_name = (string) ($patrol->name ?? '');
        $this->signatures->stampSurveyor($survey, $patrol);
        $survey->patrol_submitted_at = Carbon::now();
        $survey->surveyed_at = Carbon::now();
        $survey->patrol_draft_saved_at = null;
        $survey->op_review_status = 'pending';
        $survey->status = SiteSurveyInfo::STATUS_PATROL_COMPLETED;
        $survey->save();
    }

    /** ข้อความอุปกรณ์ที่สายตรวจพิมพ์เอง ไม่รวมส่วนที่ระบบต่อจากรายการที่เลือกจากคลัง */
    public function manualEquipmentNotes(SiteSurveyInfo $survey): string
    {
        return $this->withoutItemNotes((string) $survey->equipment_notes, $this->itemNotes($survey->equipment_items));
    }

    /**
     * แก้เฉพาะช่องที่ส่งมา ช่องที่ไม่ได้ส่งคงค่าเดิม เพราะแอปมือถือไม่มีข้อ 2–24
     *
     * @param array<string, mixed> $data
     */
    private function apply(SiteSurveyInfo $survey, array $data): void
    {
        $fields = array_merge(['guard_headcount', 'shift_info', 'special_points', 'survey_result_notes'], self::INSPECTION_FIELDS);
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $survey->{$field} = $data[$field];
            }
        }
        // พิกัดอาจมาจากคำขอของการตลาด จึงไม่ลบเมื่อสายตรวจเว้นว่าง
        foreach (['latitude', 'longitude'] as $field) {
            if (($data[$field] ?? null) !== null) {
                $survey->{$field} = $data[$field];
            }
        }

        $hasItems = array_key_exists('equipment_items', $data);
        if (! $hasItems && ! array_key_exists('equipment_notes', $data)) {
            return;
        }
        $previousNotes = $this->itemNotes($survey->equipment_items);
        $manual = array_key_exists('equipment_notes', $data) ? (string) $data['equipment_notes'] : (string) $survey->equipment_notes;
        if ($hasItems) {
            $survey->equipment_items = $this->structuredItems((array) $data['equipment_items'], (int) $survey->parent_id) ?: null;
        }
        $itemNotes = $this->itemNotes($survey->equipment_items);
        // ช่องข้อความอาจมีรายการที่ระบบเคยต่อไว้ ตัดออกก่อนต่อใหม่ รายการจึงไม่ซ้ำเมื่อบันทึกหลายครั้ง
        $manual = $this->withoutItemNotes($manual, array_merge($itemNotes, $previousNotes));
        $survey->equipment_notes = implode(', ', array_filter([implode(', ', $itemNotes), $manual])) ?: null;
    }

    /**
     * @param array<int, mixed> $rows
     * @return list<array{stock_item_id: int, name: string, quantity: int, unit: string}>
     */
    private function structuredItems(array $rows, int $parentId): array
    {
        $rows = array_filter($rows, fn ($row) => is_array($row) && ! empty($row['stock_item_id']));
        $names = StockItem::query()->where('parent_id', $parentId)
            ->whereIn('id', array_column($rows, 'stock_item_id'))->pluck('name', 'id');

        $items = [];
        foreach ($rows as $row) {
            $id = (int) $row['stock_item_id'];
            if ($names->has($id)) {
                $items[] = [
                    'stock_item_id' => $id,
                    'name' => (string) $names[$id],
                    'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                    'unit' => trim((string) ($row['unit'] ?? '')) ?: 'ชิ้น',
                ];
            }
        }

        return $items;
    }

    /** @return list<string> */
    private function itemNotes(mixed $items): array
    {
        return array_values(array_map(
            fn ($item) => trim($item['name'] . ' ' . max(1, (int) ($item['quantity'] ?? 1)) . ' ' . ($item['unit'] ?? 'ชิ้น')),
            array_filter(is_array($items) ? $items : [], fn ($item) => is_array($item) && ! empty($item['name']))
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
}
