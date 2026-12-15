<?php

namespace App\Services;

use App\Models\SiteSurveyInfo;
use App\Repositories\SiteSurveyInfoRepository;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;

class SiteSurveyInfoService
{
    private const DISK = 'public';

    private const MAP_DIR = 'upload/site-survey-info/maps';

    public function __construct(
        protected SiteSurveyInfoRepository $repository,
    ) {}

    public function createForParent(int $parentId, Request $request): SiteSurveyInfo
    {
        $payload = $this->validateAndNormalize($request);
        $mapPath = $this->storeLocationMap($request->file('location_map'), null);

        return $this->repository->create(array_merge($payload, [
            'parent_id' => $parentId,
            'location_map_path' => $mapPath,
        ]));
    }

    public function updateForParent(SiteSurveyInfo $model, Request $request): SiteSurveyInfo
    {
        $payload = $this->validateAndNormalize($request);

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

        $this->repository->update($model, array_merge($payload, [
            'location_map_path' => $mapPath,
        ]));

        return $model->fresh();
    }

    public function deleteAttachments(SiteSurveyInfo $model): void
    {
        $this->deleteStoredMapIfExists($model->location_map_path);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndNormalize(Request $request): array
    {
        $baseRules = [
            'establishment_name' => ['nullable', 'string', 'max:255'],
            'survey_date' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:5000'],
            'employer_representative' => ['nullable', 'string', 'max:255'],
            'representative_phone' => ['nullable', 'string', 'max:64'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:64'],
            'establishment_type' => ['nullable', 'string', 'max:500'],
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

        $rules = array_merge($baseRules, SiteSurveyInfoSignatureImageService::requestValidationRules());
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        return [
            'establishment_name' => $this->nullableSanitized($v['establishment_name'] ?? null, 255),
            'survey_date' => $v['survey_date'] ?? null,
            'location' => $this->nullableSanitized($v['location'] ?? null, 5000),
            'employer_representative' => $this->nullableSanitized($v['employer_representative'] ?? null, 255),
            'representative_phone' => $this->nullableSanitized($v['representative_phone'] ?? null, 64),
            'contact_person' => $this->nullableSanitized($v['contact_person'] ?? null, 255),
            'contact_phone' => $this->nullableSanitized($v['contact_phone'] ?? null, 64),
            'establishment_type' => $this->nullableSanitized($v['establishment_type'] ?? null, 500),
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
