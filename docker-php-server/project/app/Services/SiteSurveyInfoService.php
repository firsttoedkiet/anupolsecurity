<?php

namespace App\Services;

use App\Models\SiteSurveyInfo;
use App\Repositories\SiteSurveyInfoRepository;
use App\Services\Marketing\DocumentSequenceService;
use App\Services\Marketing\MarketingWorkflowLogService;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SiteSurveyInfoService
{
    private const DISK = 'public';

    private const MAP_DIR = 'upload/site-survey-info/maps';

    public function __construct(
        protected SiteSurveyInfoRepository $repository,
    ) {}

    public function createForParent(int $parentId, Request $request): SiteSurveyInfo
    {
        $submitAction = strtolower(trim((string) $request->input('submit_action', 'submit')));
        $isDraft = $submitAction === 'draft';

        $payload = $this->validateAndNormalize($request, $isDraft);
        $this->assertResurveyQuotation($parentId, $payload['quotation_id'] ?? null);
        $mapPath = $this->storeLocationMap($request->file('location_map'), null);

        $extra = [
            'parent_id' => $parentId,
            'location_map_path' => $mapPath,
        ];

        if (Schema::hasColumn('site_survey_infos', 'status')) {
            $extra['status'] = $isDraft ? 'draft' : SiteSurveyInfo::STATUS_REQUESTED;
        }
        if (Schema::hasColumn('site_survey_infos', 'requested_by') && auth()->check()) {
            $extra['requested_by'] = (int) auth()->id();
        }
        if (Schema::hasColumn('site_survey_infos', 'survey_no') && empty($payload['survey_no'])) {
            $extra['survey_no'] = $this->generateSurveyNo($parentId);
        }

        $created = $this->repository->create(array_merge($payload, $extra));

        $this->recordWorkflowAndNotifyOp(
            $created,
            $isDraft ? 'save_survey_draft' : 'submit_survey_request',
            null,
            (string) ($created->status ?? ($isDraft ? 'draft' : SiteSurveyInfo::STATUS_REQUESTED)),
            ! $isDraft
        );

        return $created;
    }

    /**
     * MK-12: Operations accepts and schedules a site survey (requested -> scheduled)
     * and notifies Role Marketing with deep-link action_url.
     */
    public function acceptAndSchedule(SiteSurveyInfo $model, Request $request, ?int $actorId = null): SiteSurveyInfo
    {
        $validator = Validator::make($request->all(), [
            'appointment_at' => ['required', 'date'],
            'assigned_to' => ['nullable', 'integer'],
            'surveyor_name' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        $updates = [
            'status' => SiteSurveyInfo::STATUS_SCHEDULED,
            'appointment_at' => $v['appointment_at'],
            'assigned_to' => $v['assigned_to'] ?? $actorId,
        ];
        if (array_key_exists('surveyor_name', $v) && $v['surveyor_name'] !== null && trim((string) $v['surveyor_name']) !== '') {
            $updates['surveyor_name'] = $this->nullableSanitized((string) $v['surveyor_name'], 255);
        }

        $this->repository->update($model, $updates);
        $fresh = $model->fresh();

        $this->notifyMarketing(
            $fresh,
            'site_survey_scheduled',
            __('Site survey scheduled'),
            __('Site survey :no has been scheduled for :name.', [
                'no' => $fresh->survey_no ?: ('#' . $fresh->id),
                'name' => $fresh->establishment_name ?: '-',
            ])
        );

        return $fresh;
    }

    /**
     * MK-12: Operations submits survey results (scheduled -> returned)
     * and notifies Role Marketing with deep-link action_url.
     */
    public function submitResult(SiteSurveyInfo $model, Request $request): SiteSurveyInfo
    {
        $validator = Validator::make($request->all(), [
            'survey_result_notes' => ['nullable', 'string', 'max:5000'],
            'guard_headcount' => ['nullable', 'integer', 'min:0'],
            'shift_info' => ['nullable', 'string', 'max:255'],
            'equipment_notes' => ['nullable', 'string', 'max:5000'],
            'survey_date' => ['nullable', 'date'],
            'surveyor_name' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        $updates = [
            'status' => SiteSurveyInfo::STATUS_RETURNED,
            'surveyed_at' => now(),
        ];

        if (array_key_exists('survey_result_notes', $v)) {
            $updates['survey_result_notes'] = $this->nullableSanitized($v['survey_result_notes'], 5000);
        }
        if (array_key_exists('guard_headcount', $v)) {
            $updates['guard_headcount'] = $v['guard_headcount'] !== null ? (int) $v['guard_headcount'] : null;
        }
        if (array_key_exists('shift_info', $v)) {
            $updates['shift_info'] = $this->nullableSanitized($v['shift_info'], 255);
        }
        if (array_key_exists('equipment_notes', $v)) {
            $updates['equipment_notes'] = $this->nullableSanitized($v['equipment_notes'], 5000);
        }
        if (array_key_exists('survey_date', $v) && $v['survey_date']) {
            $updates['survey_date'] = $v['survey_date'];
        }
        if (array_key_exists('surveyor_name', $v) && $v['surveyor_name'] !== null && trim((string) $v['surveyor_name']) !== '') {
            $updates['surveyor_name'] = $this->nullableSanitized((string) $v['surveyor_name'], 255);
        }

        $this->repository->update($model, $updates);
        $fresh = $model->fresh();

        $this->notifyMarketing(
            $fresh,
            'site_survey_returned',
            __('Site survey results returned'),
            __('Survey results for :no (:name) have been submitted and returned to Marketing.', [
                'no' => $fresh->survey_no ?: ('#' . $fresh->id),
                'name' => $fresh->establishment_name ?: '-',
            ])
        );

        return $fresh;
    }

    private function assertResurveyQuotation(int $parentId, ?int $quotationId): void
    {
        if (!$quotationId) {
            return;
        }

        $quotation = \App\Models\Quotation::query()->where('parent_id', $parentId)->find($quotationId);
        if (!$quotation || !$quotation->needs_resurvey || $quotation->pendingResurvey()) {
            throw ValidationException::withMessages([
                'quotation_id' => __('ใบเสนอราคานี้ไม่ได้รอสำรวจหน้างานใหม่ หรือมีใบสำรวจใหม่อยู่แล้ว'),
            ]);
        }
    }

    private function generateSurveyNo(int $parentId): string
    {
        if (class_exists(DocumentSequenceService::class) && Schema::hasTable('document_sequences')) {
            return app(DocumentSequenceService::class)
                ->nextNumber($parentId, 'site_survey_info', 'SV', date('Ym'));
        }

        return 'SV-' . date('Ym') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    private function notifyMarketing(SiteSurveyInfo $model, string $type, string $title, string $body): void
    {
        if (!class_exists(UserNotificationService::class) || !Schema::hasTable('user_notifications')) {
            return;
        }

        try {
            $actionUrl = route('site-survey-info.show', $model->id);
            app(UserNotificationService::class)->sendToRole(
                (int) $model->parent_id,
                'Marketing',
                $type,
                $title,
                $body,
                $actionUrl,
                SiteSurveyInfo::class,
                (int) $model->id
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to notify Marketing for site survey update', [
                'site_survey_info_id' => $model->id,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function updateForParent(SiteSurveyInfo $model, Request $request): SiteSurveyInfo
    {
        $submitAction = strtolower(trim((string) $request->input('submit_action', '')));
        $wasDraft = ($model->status ?? null) === 'draft';
        $isDraft = $submitAction === 'draft' || ($submitAction === '' && $wasDraft);

        $payload = $this->validateAndNormalize($request, $isDraft);
        // การผูกกับใบเสนอราคากำหนดตอนสร้างเท่านั้น
        unset($payload['quotation_id']);

        $mapPath = $model->location_map_path;
        if ($request->boolean('remove_location_map')) {
            $this->deleteStoredMapIfExists($mapPath);
            $mapPath = null;
        }

        $upload = $request->file('location_map');
        if ($upload instanceof UploadedFile && $upload->isValid()) {
            $this->deleteStoredMapIfExists($mapPath);
            $mapPath = $this->storeLocationMap($upload, $model->id);
        }

        $updates = array_merge($payload, [
            'location_map_path' => $mapPath,
        ]);

        $transitionedToOp = false;
        if (Schema::hasColumn('site_survey_infos', 'status') && $submitAction === 'submit' && $wasDraft) {
            $updates['status'] = SiteSurveyInfo::STATUS_REQUESTED;
            $transitionedToOp = true;
        }

        $this->repository->update($model, $updates);
        $fresh = $model->fresh();

        if ($transitionedToOp) {
            $this->recordWorkflowAndNotifyOp(
                $fresh,
                'submit_survey_request',
                'draft',
                SiteSurveyInfo::STATUS_REQUESTED,
                true
            );
        }

        return $fresh;
    }

    /**
     * CMK-05: Transition a draft site survey directly to requested and notify OP.
     */
    public function submitDraftToOp(SiteSurveyInfo $model, ?string $note = null): SiteSurveyInfo
    {
        $fromStatus = (string) ($model->status ?? 'draft');
        if ($fromStatus !== 'draft') {
            return $model;
        }

        if (Schema::hasColumn('site_survey_infos', 'status')) {
            $this->repository->update($model, [
                'status' => SiteSurveyInfo::STATUS_REQUESTED,
            ]);
        }

        $fresh = $model->fresh();

        $this->recordWorkflowAndNotifyOp(
            $fresh,
            'submit_survey_request',
            $fromStatus,
            SiteSurveyInfo::STATUS_REQUESTED,
            true,
            $note
        );

        return $fresh;
    }

    private function recordWorkflowAndNotifyOp(
        SiteSurveyInfo $survey,
        string $action,
        ?string $fromStatus,
        string $toStatus,
        bool $notifyOp,
        ?string $extraNote = null
    ): void {
        if (! class_exists(MarketingWorkflowLogService::class)) {
            return;
        }

        try {
            $workflowLog = app(MarketingWorkflowLogService::class);
            $parentId = (int) $survey->parent_id;
            $noteParts = array_filter([
                trim((string) ($survey->establishment_name ?? '')),
                trim((string) ($extraNote ?? '')),
            ]);

            $workflowLog->record(
                $parentId,
                'site_survey',
                (int) $survey->id,
                $action,
                $fromStatus,
                $toStatus,
                implode(' — ', $noteParts) ?: null
            );

            if ($notifyOp) {
                $actionUrl = \Illuminate\Support\Facades\Route::has('operations.v24.surveys.show')
                    ? route('operations.v24.surveys.show', $survey->id)
                    : route('site-survey-info.show', $survey->id);

                $workflowLog->notifyRoles(
                    $parentId,
                    ['Operations', 'manager'],
                    'survey_requested_op',
                    __('คำขอสำรวจหน้างานใหม่จากฝ่ายการตลาด') . ': ' . ($survey->survey_no ?: ('SUR-' . $survey->id)),
                    ($survey->establishment_name ?: '-') . ' | ' . ($survey->location ?: '-'),
                    $actionUrl,
                    'site_survey_infos',
                    (int) $survey->id
                );
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to record workflow log or notify OP for site survey', [
                'site_survey_info_id' => $survey->id,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function deleteAttachments(SiteSurveyInfo $model): void
    {
        $this->deleteStoredMapIfExists($model->location_map_path);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndNormalize(Request $request, bool $isDraft = false): array
    {
        $baseRules = [
            'submit_action' => ['nullable', 'in:draft,submit,save'],
            'client_id' => ['nullable', 'integer'],
            'client_location_id' => ['nullable', 'integer'],
            'website_quote_request_id' => ['nullable', 'integer'],
            'quotation_id' => ['nullable', 'integer'],
            'appointment_at' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'integer'],
            'guard_headcount' => ['nullable', 'integer', 'min:0'],
            'shift_info' => ['nullable', 'string', 'max:255'],
            'equipment_notes' => ['nullable', 'string', 'max:5000'],
            'survey_result_notes' => ['nullable', 'string', 'max:5000'],
            'establishment_name' => [$isDraft ? 'nullable' : 'required', 'string', 'max:255'],
            'survey_date' => ['nullable', 'date'],
            'location' => [$isDraft ? 'nullable' : 'required', 'string', 'max:5000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'employer_representative' => ['nullable', 'string', 'max:255'],
            'representative_phone' => ['nullable', 'string', 'max:64'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:64'],
            'establishment_type' => ['nullable', 'string', 'max:500'],
            'establishment_type_other' => ['required_if:establishment_type,อื่นๆ', 'nullable', 'string', 'max:500'],
            'area_size' => ['nullable', 'string', 'max:500'],
            'building_percentage_info' => ['nullable', 'string', 'max:5000'],
            'entrance_exit_info' => ['nullable', 'string', 'max:5000'],
            'restricted_areas' => ['nullable', 'string', 'max:5000'],
            'fence_wall_details' => ['nullable', 'string', 'max:500'],
            'building_count' => ['nullable', 'string', 'max:500'],
            'energy_source' => ['nullable', 'string', 'max:500'],
            'resident_employee_count' => ['nullable', 'string', 'max:500'],
            'security_guard_count' => ['nullable', 'string', 'max:500'],
            'property_loss_history' => ['nullable', 'string', 'max:500'],
            'internal_construction_status' => ['nullable', 'string', 'max:500'],
            'external_connection_details' => ['nullable', 'string', 'max:5000'],
            'local_influence_impact' => ['nullable', 'string', 'max:5000'],
            'establishment_policy' => ['nullable', 'string', 'max:5000'],
            'barrier_use' => ['nullable', 'string', 'max:5000'],
            'lighting' => ['nullable', 'string', 'max:5000'],
            'communication' => ['nullable', 'string', 'max:5000'],
            'alarm_system' => ['nullable', 'string', 'max:5000'],
            'training_focus' => ['nullable', 'string', 'max:5000'],
            'person_vehicle_control' => ['nullable', 'string', 'max:5000'],
            'inspection_measures' => ['nullable', 'string', 'max:5000'],
            'record_keeping' => ['nullable', 'string', 'max:5000'],
            'vulnerable_points' => ['nullable', 'string', 'max:5000'],
            'surveyor_name' => ['nullable', 'string', 'max:255'],
            'remove_location_map' => ['nullable', 'in:0,1'],
            'location_map' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:' . fileMaxKb('upload')],
        ];

        $messages = [
            'establishment_name.required' => 'กรุณาระบุชื่อสถานประกอบการก่อนส่งให้ฝ่ายปฏิบัติการ (OP)',
            'location.required' => 'กรุณาระบุสถานที่ตั้ง/ที่อยู่ก่อนส่งให้ฝ่ายปฏิบัติการ (OP)',
            'establishment_type_other.required_if' => 'กรุณาระบุประเภทสถานที่อื่นๆ',
        ];

        $rules = array_merge($baseRules, SiteSurveyInfoSignatureImageService::requestValidationRules());
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        $data = [
            'establishment_name' => $this->nullableSanitized($v['establishment_name'] ?? null, 255),
            'survey_date' => $v['survey_date'] ?? null,
            'location' => $this->nullableSanitized($v['location'] ?? null, 5000),
            'employer_representative' => $this->nullableSanitized($v['employer_representative'] ?? null, 255),
            'contact_phone' => $this->nullableSanitized($v['contact_phone'] ?? null, 64),
            'establishment_type' => $this->nullableSanitized(
                (($v['establishment_type'] ?? null) === 'อื่นๆ' && trim((string) ($v['establishment_type_other'] ?? '')) !== '')
                    ? (string) $v['establishment_type_other']
                    : ($v['establishment_type'] ?? null),
                500
            ),
            'establishment_policy' => $this->nullableSanitized($v['establishment_policy'] ?? null, 5000),
        ];

        // Preserve patrol/extended inspection fields when not submitted by the simplified MK form
        $preserveWhenOmitted = [
            'representative_phone' => 64,
            'contact_person' => 255,
            'area_size' => 500,
            'building_percentage_info' => 5000,
            'entrance_exit_info' => 5000,
            'restricted_areas' => 5000,
            'fence_wall_details' => 500,
            'building_count' => 500,
            'energy_source' => 500,
            'resident_employee_count' => 500,
            'security_guard_count' => 500,
            'property_loss_history' => 500,
            'internal_construction_status' => 500,
            'external_connection_details' => 5000,
            'local_influence_impact' => 5000,
            'barrier_use' => 5000,
            'lighting' => 5000,
            'communication' => 5000,
            'alarm_system' => 5000,
            'training_focus' => 5000,
            'person_vehicle_control' => 5000,
            'inspection_measures' => 5000,
            'record_keeping' => 5000,
            'vulnerable_points' => 5000,
            'surveyor_name' => 255,
        ];

        foreach ($preserveWhenOmitted as $field => $maxLen) {
            if ($request->exists($field)) {
                $data[$field] = $this->nullableSanitized($v[$field] ?? null, $maxLen);
            }
        }

        $optionalCols = [
            'client_id' => fn ($val) => $val !== null && $val !== '' ? (int) $val : null,
            'client_location_id' => fn ($val) => $val !== null && $val !== '' ? (int) $val : null,
            'website_quote_request_id' => fn ($val) => $val !== null && $val !== '' ? (int) $val : null,
            'quotation_id' => fn ($val) => $val !== null && $val !== '' ? (int) $val : null,
            'assigned_to' => fn ($val) => $val !== null && $val !== '' ? (int) $val : null,
            'appointment_at' => fn ($val) => $val ?: null,
            'latitude' => fn ($val) => $val !== null && $val !== '' ? (float) $val : null,
            'longitude' => fn ($val) => $val !== null && $val !== '' ? (float) $val : null,
            'guard_headcount' => fn ($val) => $val !== null && $val !== '' ? (int) $val : null,
            'shift_info' => fn ($val) => $this->nullableSanitized($val, 255),
            'equipment_notes' => fn ($val) => $this->nullableSanitized($val, 5000),
            'survey_result_notes' => fn ($val) => $this->nullableSanitized($val, 5000),
        ];

        foreach ($optionalCols as $col => $transform) {
            if ($request->exists($col) && array_key_exists($col, $v) && Schema::hasColumn('site_survey_infos', $col)) {
                $data[$col] = $transform($v[$col]);
            }
        }

        return $data;
    }

    protected function nullableSanitized(?string $value, int $max): ?string
    {
        $t = $this->sanitizeText((string) ($value ?? ''), $max);

        return $t === '' ? null : $t;
    }

    protected function sanitizeText(string $value, int $max): string
    {
        $t = trim(strip_tags($value));

        return mb_substr($t, 0, $max);
    }

    private function storeLocationMap(?UploadedFile $file, ?int $recordId): ?string
    {
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            return null;
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $suffix = $recordId !== null ? (string) $recordId : 'new';
        $name = 'map-' . $suffix . '-' . Str::uuid()->toString() . '.' . $ext;
        $stored = Storage::disk(self::DISK)->putFileAs(self::MAP_DIR, $file, $name);

        return is_string($stored) && $stored !== '' ? $stored : null;
    }

    private function deleteStoredMapIfExists(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }
        if (Storage::disk(self::DISK)->exists($relativePath)) {
            Storage::disk(self::DISK)->delete($relativePath);
        }
    }
}
