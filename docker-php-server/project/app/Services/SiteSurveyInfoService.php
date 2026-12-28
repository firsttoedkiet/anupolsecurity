<?php

namespace App\Services;

use App\Models\SiteSurveyInfo;
use App\Repositories\SiteSurveyInfoRepository;
use App\Services\Marketing\DocumentSequenceService;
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

        return $this->repository->create(array_merge($payload, $extra));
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
        $isDraft = $submitAction === 'draft' || ($submitAction === '' && ($model->status ?? null) === 'draft');

        $payload = $this->validateAndNormalize($request, $isDraft);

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

        if (Schema::hasColumn('site_survey_infos', 'status') && $submitAction === 'submit' && ($model->status ?? null) === 'draft') {
            $updates['status'] = SiteSurveyInfo::STATUS_REQUESTED;
        }

        $this->repository->update($model, $updates);

        return $model->fresh();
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
            'submit_action' => ['nullable', 'in:draft,submit'],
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
            'location_map' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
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
            'representative_phone' => $this->nullableSanitized($v['representative_phone'] ?? null, 64),
            'contact_person' => $this->nullableSanitized($v['contact_person'] ?? null, 255),
            'contact_phone' => $this->nullableSanitized($v['contact_phone'] ?? null, 64),
            'establishment_type' => $this->nullableSanitized(
                (($v['establishment_type'] ?? null) === 'อื่นๆ' && trim((string) ($v['establishment_type_other'] ?? '')) !== '')
                    ? (string) $v['establishment_type_other']
                    : ($v['establishment_type'] ?? null),
                500
            ),
            'area_size' => $this->nullableSanitized($v['area_size'] ?? null, 500),
            'building_percentage_info' => $this->nullableSanitized($v['building_percentage_info'] ?? null, 5000),
            'entrance_exit_info' => $this->nullableSanitized($v['entrance_exit_info'] ?? null, 5000),
            'restricted_areas' => $this->nullableSanitized($v['restricted_areas'] ?? null, 5000),
            'fence_wall_details' => $this->nullableSanitized($v['fence_wall_details'] ?? null, 500),
            'building_count' => $this->nullableSanitized($v['building_count'] ?? null, 500),
            'energy_source' => $this->nullableSanitized($v['energy_source'] ?? null, 500),
            'resident_employee_count' => $this->nullableSanitized($v['resident_employee_count'] ?? null, 500),
            'security_guard_count' => $this->nullableSanitized($v['security_guard_count'] ?? null, 500),
            'property_loss_history' => $this->nullableSanitized($v['property_loss_history'] ?? null, 500),
            'internal_construction_status' => $this->nullableSanitized($v['internal_construction_status'] ?? null, 500),
            'external_connection_details' => $this->nullableSanitized($v['external_connection_details'] ?? null, 5000),
            'local_influence_impact' => $this->nullableSanitized($v['local_influence_impact'] ?? null, 5000),
            'establishment_policy' => $this->nullableSanitized($v['establishment_policy'] ?? null, 5000),
            'barrier_use' => $this->nullableSanitized($v['barrier_use'] ?? null, 5000),
            'lighting' => $this->nullableSanitized($v['lighting'] ?? null, 5000),
            'communication' => $this->nullableSanitized($v['communication'] ?? null, 5000),
            'alarm_system' => $this->nullableSanitized($v['alarm_system'] ?? null, 5000),
            'training_focus' => $this->nullableSanitized($v['training_focus'] ?? null, 5000),
            'person_vehicle_control' => $this->nullableSanitized($v['person_vehicle_control'] ?? null, 5000),
            'inspection_measures' => $this->nullableSanitized($v['inspection_measures'] ?? null, 5000),
            'record_keeping' => $this->nullableSanitized($v['record_keeping'] ?? null, 5000),
            'vulnerable_points' => $this->nullableSanitized($v['vulnerable_points'] ?? null, 5000),
            'surveyor_name' => $this->nullableSanitized($v['surveyor_name'] ?? null, 255),
        ];

        $optionalCols = [
            'client_id' => fn ($val) => $val !== null ? (int) $val : null,
            'client_location_id' => fn ($val) => $val !== null ? (int) $val : null,
            'website_quote_request_id' => fn ($val) => $val !== null ? (int) $val : null,
            'quotation_id' => fn ($val) => $val !== null ? (int) $val : null,
            'assigned_to' => fn ($val) => $val !== null ? (int) $val : null,
            'appointment_at' => fn ($val) => $val ?: null,
            'guard_headcount' => fn ($val) => $val !== null ? (int) $val : null,
            'shift_info' => fn ($val) => $this->nullableSanitized($val, 255),
            'equipment_notes' => fn ($val) => $this->nullableSanitized($val, 5000),
            'survey_result_notes' => fn ($val) => $this->nullableSanitized($val, 5000),
        ];

        foreach ($optionalCols as $col => $transform) {
            if (array_key_exists($col, $v) && Schema::hasColumn('site_survey_infos', $col)) {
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
