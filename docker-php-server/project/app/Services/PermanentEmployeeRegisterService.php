<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Guard;
use App\Models\ParameterZone;
use App\Models\PermanentEmployeeRegister;
use App\Models\Scheduling;
use App\Models\User;
use App\Repositories\PermanentEmployeeRegisterRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PermanentEmployeeRegisterService
{
    public function __construct(
        protected PermanentEmployeeRegisterRepository $repository,
    ) {
    }

    public function createForParent(int $parentId, array $input): PermanentEmployeeRegister
    {
        $data = $this->validateAndSanitize($input, $parentId);

        return $this->repository->create(array_merge($data, [
            'parent_id' => $parentId,
        ]));
    }

    public function createManyForParent(int $parentId, array $input): int
    {
        $sourceAttrs = $this->validateSourceOnly($input, $parentId);
        $rows = $input['rows'] ?? null;
        if (! is_array($rows) || $rows === []) {
            $validator = Validator::make([], []);
            $validator->errors()->add('rows', __('validation.required', ['attribute' => __('permanent employee register rows')]));
            throw new ValidationException($validator);
        }

        $rows = $this->normalizeRowsInputForValidation($rows);

        $validator = Validator::make(['rows' => $rows], $this->rowsValidationRules(), $this->rowsValidationMessages());

        $validator->after(function ($v) use ($rows): void {
            foreach ($rows as $i => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $joined = $row['date_joined'] ?? null;
                $left = $row['date_left'] ?? null;
                if ($joined && $left && strtotime((string) $left) < strtotime((string) $joined)) {
                    $v->errors()->add('rows.' . $i . '.date_left', __('permanent employee register date left before joined'));
                }
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $count = 0;
        foreach ($validator->validated()['rows'] as $rowInput) {
            $row = $this->mapRowSanitized($rowInput);
            $this->repository->create(array_merge($row, $sourceAttrs, [
                'parent_id' => $parentId,
            ]));
            $count++;
        }

        return $count;
    }

    public function updateForParent(PermanentEmployeeRegister $record, array $input): PermanentEmployeeRegister
    {
        $parentId = (int) $record->parent_id;
        $data = $this->validateAndSanitize($input, $parentId);
        $this->repository->update($record, $data);

        return $record->fresh();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function prefillFromScheduling(int $parentId, string $sourceType, ?int $zoneId, ?int $clientUserId): array
    {
        $this->assertSourceAllowed($sourceType, $zoneId, $clientUserId, $parentId);

        $guardUserIds = $this->guardUserIdsForSource($parentId, $sourceType, $zoneId, $clientUserId);
        $workUnitDefault = $this->defaultWorkUnitLabel($parentId, $sourceType, $zoneId, $clientUserId);

        if ($guardUserIds === []) {
            return [];
        }

        $users = User::query()->whereIn('id', $guardUserIds)->get()->keyBy('id');
        $guards = Guard::query()
            ->where('parent_id', $parentId)
            ->whereIn('user_id', $guardUserIds)
            ->with('types')
            ->get()
            ->keyBy('user_id');

        $rows = [];
        foreach ($guardUserIds as $userId) {
            $user = $users->get($userId);
            if (! $user) {
                continue;
            }
            $guard = $guards->get($userId);
            $rows[] = $this->mapGuardToPrefillRow($user, $guard, $workUnitDefault);
        }

        return $rows;
    }

    public function resolveReportHeading(int $parentId, ?string $sourceType, ?int $zoneId, ?int $clientUserId): string
    {
        $sourceType = $sourceType === null || $sourceType === '' ? PermanentEmployeeRegister::SOURCE_ALL : $sourceType;

        if ($sourceType === PermanentEmployeeRegister::SOURCE_ZONE && $zoneId) {
            $zone = ParameterZone::query()->where('parent_id', $parentId)->find($zoneId);
            $name = $zone?->name ?? '';

            return __('permanent employee register print heading zone', ['name' => $name]);
        }

        if ($sourceType === PermanentEmployeeRegister::SOURCE_CLIENT && $clientUserId) {
            $client = User::query()
                ->where('parent_id', $parentId)
                ->where('type', 'client')
                ->find($clientUserId);
            $name = $client?->name ?? '';

            return __('permanent employee register print heading client', ['name' => $name]);
        }

        return __('permanent employee register print heading all');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndSanitize(array $input, int $parentId): array
    {
        if (array_key_exists('national_id', $input)) {
            $nid = trim((string) $input['national_id']);
            $input['national_id'] = $nid === '' ? null : $nid;
        }
        if (array_key_exists('date_left', $input) && $input['date_left'] === '') {
            $input['date_left'] = null;
        }

        $input = $this->normalizeSourceIdFields($input);

        $sourceRules = $this->sourceValidationRules($input, $parentId);

        $validator = Validator::make($input, array_merge($sourceRules, [
            'date_joined' => 'required|date',
            'employee_code' => 'required|string|max:64',
            'full_name' => 'required|string|max:500',
            'domicile' => 'nullable|string|max:5000',
            'national_id' => 'nullable|string|regex:/^\d{13}$/',
            'position_department' => 'nullable|string|max:500',
            'work_unit' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:64',
            'date_left' => 'nullable|date',
        ]), array_merge($this->rowsValidationMessages(), [
            'national_id.regex' => __('permanent employee register national id invalid'),
        ]));

        $validator->after(function ($v) use ($input): void {
            $joined = $input['date_joined'] ?? null;
            $left = $input['date_left'] ?? null;
            if ($joined && $left && strtotime((string) $left) < strtotime((string) $joined)) {
                $v->errors()->add('date_left', __('permanent employee register date left before joined'));
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated();

        return array_merge(
            $this->mapSourceFromValidated($validated),
            $this->mapRowSanitized($validated)
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function mapSourceFromValidated(array $validated): array
    {
        $sourceType = $validated['source_type'];

        return [
            'source_type' => $sourceType,
            'parameter_zone_id' => $sourceType === PermanentEmployeeRegister::SOURCE_ZONE
                ? (int) ($validated['parameter_zone_id'] ?? 0)
                : null,
            'client_user_id' => $sourceType === PermanentEmployeeRegister::SOURCE_CLIENT
                ? (int) ($validated['client_user_id'] ?? 0)
                : null,
        ];
    }

    /**
     * @param  list<mixed>  $rows
     * @return list<array<string, mixed>>
     */
    protected function normalizeRowsInputForValidation(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            if (! is_array($r)) {
                continue;
            }
            if (array_key_exists('national_id', $r)) {
                $nid = trim((string) ($r['national_id'] ?? ''));
                $r['national_id'] = $nid === '' ? null : $nid;
            }
            if (array_key_exists('date_left', $r) && ($r['date_left'] === '' || $r['date_left'] === null)) {
                $r['date_left'] = null;
            }
            $out[] = $r;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function mapRowSanitized(array $validated): array
    {
        return [
            'date_joined' => $validated['date_joined'],
            'employee_code' => $this->sanitizeText((string) $validated['employee_code']),
            'full_name' => $this->sanitizeText((string) $validated['full_name']),
            'domicile' => isset($validated['domicile']) && $validated['domicile'] !== ''
                ? $this->sanitizeText((string) $validated['domicile'])
                : null,
            'national_id' => isset($validated['national_id']) && $validated['national_id'] !== ''
                ? preg_replace('/\D/', '', (string) $validated['national_id'])
                : null,
            'position_department' => isset($validated['position_department']) && $validated['position_department'] !== ''
                ? $this->sanitizeText((string) $validated['position_department'])
                : null,
            'work_unit' => isset($validated['work_unit']) && $validated['work_unit'] !== ''
                ? $this->sanitizeText((string) $validated['work_unit'])
                : null,
            'phone' => isset($validated['phone']) && $validated['phone'] !== ''
                ? $this->sanitizeText((string) $validated['phone'])
                : null,
            'date_left' => $validated['date_left'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateSourceOnly(array $input, int $parentId): array
    {
        $input = $this->normalizeSourceIdFields($input);

        $validator = Validator::make($input, $this->sourceValidationRules($input, $parentId));

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $this->mapSourceFromValidated($validator->validated());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function sourceValidationRules(array $input, int $parentId): array
    {
        $sourceType = (string) ($input['source_type'] ?? '');
        $allowed = implode(',', PermanentEmployeeRegister::allowedSources());

        return [
            'source_type' => 'required|string|in:' . $allowed,
            'parameter_zone_id' => [
                'nullable',
                'integer',
                Rule::requiredIf($sourceType === PermanentEmployeeRegister::SOURCE_ZONE),
                Rule::exists('parameter_zones', 'id')->where(fn ($q) => $q->where('parent_id', $parentId)),
            ],
            'client_user_id' => [
                'nullable',
                'integer',
                Rule::requiredIf($sourceType === PermanentEmployeeRegister::SOURCE_CLIENT),
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('parent_id', $parentId)->where('type', 'client')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function rowsValidationRules(): array
    {
        return [
            'rows' => 'required|array|min:1',
            'rows.*.date_joined' => 'required|date',
            'rows.*.employee_code' => 'required|string|max:64',
            'rows.*.full_name' => 'required|string|max:500',
            'rows.*.domicile' => 'nullable|string|max:5000',
            'rows.*.national_id' => 'nullable|string|regex:/^\d{13}$/',
            'rows.*.position_department' => 'nullable|string|max:500',
            'rows.*.work_unit' => 'nullable|string|max:500',
            'rows.*.phone' => 'nullable|string|max:64',
            'rows.*.date_left' => 'nullable|date',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function rowsValidationMessages(): array
    {
        return [
            'rows.*.national_id.regex' => __('permanent employee register national id invalid'),
        ];
    }

    /**
     * @return list<int>
     */
    protected function guardUserIdsForSource(int $parentId, string $sourceType, ?int $zoneId, ?int $clientUserId): array
    {
        if ($sourceType === PermanentEmployeeRegister::SOURCE_ALL) {
            return User::query()
                ->where('parent_id', $parentId)
                ->where('type', 'security guard')
                ->orderBy('id')
                ->pluck('id')
                ->all();
        }

        if ($sourceType === PermanentEmployeeRegister::SOURCE_CLIENT && $clientUserId) {
            return Scheduling::query()
                ->where('parent_id', $parentId)
                ->where('client', $clientUserId)
                ->distinct()
                ->orderBy('guard_id')
                ->pluck('guard_id')
                ->all();
        }

        if ($sourceType === PermanentEmployeeRegister::SOURCE_ZONE && $zoneId) {
            $clientUserIds = Client::query()
                ->where('parent_id', $parentId)
                ->where('parameter_zone_id', $zoneId)
                ->pluck('user_id')
                ->filter()
                ->all();

            if ($clientUserIds === []) {
                return [];
            }

            return Scheduling::query()
                ->where('parent_id', $parentId)
                ->whereIn('client', $clientUserIds)
                ->distinct()
                ->orderBy('guard_id')
                ->pluck('guard_id')
                ->all();
        }

        return [];
    }

    protected function assertSourceAllowed(string $sourceType, ?int $zoneId, ?int $clientUserId, int $parentId): void
    {
        if (! in_array($sourceType, PermanentEmployeeRegister::allowedSources(), true)) {
            throw ValidationException::withMessages([
                'source_type' => __('validation.in', ['attribute' => 'source_type']),
            ]);
        }
        if ($sourceType === PermanentEmployeeRegister::SOURCE_ZONE) {
            if (! $zoneId || ! ParameterZone::query()->where('parent_id', $parentId)->whereKey($zoneId)->exists()) {
                throw ValidationException::withMessages([
                    'parameter_zone_id' => __('validation.exists', ['attribute' => 'parameter_zone_id']),
                ]);
            }
        }
        if ($sourceType === PermanentEmployeeRegister::SOURCE_CLIENT) {
            if (! $clientUserId || ! User::query()->where('parent_id', $parentId)->where('type', 'client')->whereKey($clientUserId)->exists()) {
                throw ValidationException::withMessages([
                    'client_user_id' => __('validation.exists', ['attribute' => 'client_user_id']),
                ]);
            }
        }
    }

    protected function defaultWorkUnitLabel(int $parentId, string $sourceType, ?int $zoneId, ?int $clientUserId): string
    {
        if ($sourceType === PermanentEmployeeRegister::SOURCE_ZONE && $zoneId) {
            $zone = ParameterZone::query()->where('parent_id', $parentId)->find($zoneId);

            return $zone ? __('permanent employee register work unit zone', ['name' => $zone->name]) : '';
        }

        if ($sourceType === PermanentEmployeeRegister::SOURCE_CLIENT && $clientUserId) {
            $u = User::query()->where('parent_id', $parentId)->where('type', 'client')->find($clientUserId);

            return $u?->name ?? '';
        }

        return '';
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapGuardToPrefillRow(User $user, ?Guard $guard, string $workUnitDefault): array
    {
        $joinDate = $guard && $guard->join_date
            ? \Carbon\Carbon::parse($guard->join_date)->format('Y-m-d')
            : ($user->created_at ? $user->created_at->format('Y-m-d') : now()->format('Y-m-d'));

        $employeeCode = $guard ? formatGuardNumber($guard->guard_id) : '-';
        $fullName = $guard ? $guard->display_name : $user->name;
        $domicile = $guard ? ($guard->full_address_detail ?: ($guard->address ?? '')) : '';
        $nidRaw = $guard && $guard->tax_id ? normalizeTaxId($guard->tax_id) : '';
        $nationalId = strlen($nidRaw) === 13 ? $nidRaw : '';
        $position = $guard && $guard->types ? (string) $guard->types->name : '';
        $phone = $user->phone_number ?? '';

        return [
            'date_joined' => $joinDate,
            'employee_code' => $employeeCode,
            'full_name' => $fullName,
            'domicile' => $domicile,
            'national_id' => $nationalId,
            'position_department' => $position,
            'work_unit' => $workUnitDefault,
            'phone' => $phone,
            'date_left' => null,
        ];
    }

    protected function sanitizeText(string $value): string
    {
        $stripped = strip_tags($value);

        return trim(preg_replace('/\s+/u', ' ', $stripped) ?? '');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function normalizeSourceIdFields(array $input): array
    {
        if (array_key_exists('parameter_zone_id', $input) && ($input['parameter_zone_id'] === '' || $input['parameter_zone_id'] === false)) {
            $input['parameter_zone_id'] = null;
        }
        if (array_key_exists('client_user_id', $input) && ($input['client_user_id'] === '' || $input['client_user_id'] === false)) {
            $input['client_user_id'] = null;
        }

        $st = (string) ($input['source_type'] ?? '');
        if ($st !== PermanentEmployeeRegister::SOURCE_ZONE) {
            $input['parameter_zone_id'] = null;
        }
        if ($st !== PermanentEmployeeRegister::SOURCE_CLIENT) {
            $input['client_user_id'] = null;
        }

        return $input;
    }
}
