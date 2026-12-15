<?php

namespace App\Services;

use App\Models\CalibrationHistory;
use App\Models\User;
use App\Repositories\CalibrationHistoryRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CalibrationHistoryService
{
    public const MIN_PRINT_ROWS = 10;

    public const MAX_INPUT_ROWS = 60;

    public function __construct(
        protected CalibrationHistoryRepository $calibrationHistoryRepository,
    ) {
    }

    /**
     * @param  mixed  $oldRows
     * @return list<array<string, string>>
     */
    public function rowsForIndexForm($oldRows): array
    {
        $default = array_fill(0, self::MIN_PRINT_ROWS, self::emptyRow());
        if (! is_array($oldRows) || count($oldRows) === 0) {
            return $default;
        }

        $rows = [];
        foreach (array_values($oldRows) as $r) {
            $rows[] = is_array($r)
                ? array_merge(self::emptyRow(), array_intersect_key($r, self::emptyRow()))
                : self::emptyRow();
        }

        return $rows;
    }

    /**
     * @param  mixed  $oldRows
     * @return list<array<string, string>>
     */
    public function rowsForEditForm(?array $storedRows, $oldRows): array
    {
        if (is_array($oldRows) && count($oldRows) > 0) {
            return $this->rowsForIndexForm($oldRows);
        }

        if (! is_array($storedRows) || count($storedRows) === 0) {
            return array_fill(0, self::MIN_PRINT_ROWS, self::emptyRow());
        }

        $out = [];
        foreach (array_values($storedRows) as $r) {
            $out[] = is_array($r)
                ? array_merge(self::emptyRow(), array_intersect_key($r, self::emptyRow()))
                : self::emptyRow();
        }
        while (count($out) < self::MIN_PRINT_ROWS) {
            $out[] = self::emptyRow();
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    public static function emptyRow(): array
    {
        return [
            'date' => '',
            'code_no' => '',
            'brand_model' => '',
            'registration_no' => '',
            'unit_price_baht' => '',
            'acquisition_method' => '',
            'stationed_at' => '',
            'payment_proof' => '',
            'changes' => '',
            'remarks' => '',
        ];
    }

    /**
     * ตัวเลือกหน่วยงาน = รายชื่อลูกค้า (User type client) ใต้ parent เดียวกับ clients/create โซน
     *
     * @return array<string, string>
     */
    public function departmentSelectOptionsForParent(int $parentId, ?string $selectedDepartment): array
    {
        $rows = User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->orderBy('name')
            ->pluck('name', 'name');

        $options = ['' => __('calibration history department select placeholder')] + $rows->all();

        $current = $selectedDepartment !== null ? trim($selectedDepartment) : '';
        if ($current !== '' && ! array_key_exists($current, $options)) {
            $options = [$current => $current] + $options;
        }

        return $options;
    }

    public function createForParent(int $parentId, array $input): CalibrationHistory
    {
        $payload = $this->validateAndNormalizeForPersistence($input, $parentId);

        return $this->calibrationHistoryRepository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(CalibrationHistory $calibrationHistory, array $input): CalibrationHistory
    {
        $payload = $this->validateAndNormalizeForPersistence(
            $input,
            (int) $calibrationHistory->parent_id,
            $calibrationHistory->department
        );
        $this->calibrationHistoryRepository->update($calibrationHistory, $payload);

        return $calibrationHistory->fresh();
    }

    /**
     * @return array{
     *     department: string,
     *     page_no: string,
     *     equipment_type: string,
     *     equipment_name: string,
     *     rows: list<array<string, string>>
     * }
     */
    public function printPayloadFromModel(CalibrationHistory $calibrationHistory): array
    {
        $rows = [];
        foreach ($calibrationHistory->rows ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $normalized = array_merge(self::emptyRow(), array_intersect_key($row, self::emptyRow()));
            if ($this->rowHasAnyValue($normalized)) {
                $rows[] = $normalized;
            }
        }
        while (count($rows) < self::MIN_PRINT_ROWS) {
            $rows[] = self::emptyRow();
        }

        return [
            'department' => (string) ($calibrationHistory->department ?? ''),
            'page_no' => (string) ($calibrationHistory->page_no ?? ''),
            'equipment_type' => (string) ($calibrationHistory->equipment_type ?? ''),
            'equipment_name' => (string) ($calibrationHistory->equipment_name ?? ''),
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     department: string,
     *     page_no: string,
     *     equipment_type: string,
     *     equipment_name: string,
     *     rows: list<array<string, string>>
     * }
     */
    /**
     * @return list<string>
     */
    protected function allowedDepartmentValuesForValidation(int $parentId, ?string $legacyDepartment): array
    {
        $names = User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->whereNotNull('name')
            ->where('name', '!=', '')
            ->pluck('name')
            ->map(static fn ($n) => trim((string) $n))
            ->filter()
            ->values()
            ->all();

        $allowed = array_merge([''], $names);
        $legacy = $legacyDepartment !== null ? trim($legacyDepartment) : '';
        if ($legacy !== '' && ! in_array($legacy, $allowed, true)) {
            $allowed[] = $legacy;
        }

        return array_values(array_unique($allowed));
    }

    protected function validateAndNormalizeForPersistence(array $input, int $parentId, ?string $legacyDepartment = null): array
    {
        if (array_key_exists('department', $input) && is_string($input['department'])) {
            $input['department'] = trim($input['department']);
        }

        $departmentAllowed = $this->allowedDepartmentValuesForValidation($parentId, $legacyDepartment);

        $validator = Validator::make($input, [
            'department' => ['nullable', 'string', 'max:500', Rule::in($departmentAllowed)],
            'page_no' => ['nullable', 'string', 'max:100'],
            'equipment_type' => ['nullable', 'string', 'max:500'],
            'equipment_name' => ['nullable', 'string', 'max:500'],
            'rows' => ['nullable', 'array', 'max:' . self::MAX_INPUT_ROWS],
            'rows.*.date' => ['nullable', 'string', 'max:500'],
            'rows.*.code_no' => ['nullable', 'string', 'max:500'],
            'rows.*.brand_model' => ['nullable', 'string', 'max:1000'],
            'rows.*.registration_no' => ['nullable', 'string', 'max:500'],
            'rows.*.unit_price_baht' => ['nullable', 'string', 'max:200'],
            'rows.*.acquisition_method' => ['nullable', 'string', 'max:500'],
            'rows.*.stationed_at' => ['nullable', 'string', 'max:500'],
            'rows.*.payment_proof' => ['nullable', 'string', 'max:500'],
            'rows.*.changes' => ['nullable', 'string', 'max:1000'],
            'rows.*.remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        $rows = [];
        foreach ($validated['rows'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $normalized = [
                'date' => $this->sanitizeText($row['date'] ?? null, 500),
                'code_no' => $this->sanitizeText($row['code_no'] ?? null, 500),
                'brand_model' => $this->sanitizeText($row['brand_model'] ?? null, 1000),
                'registration_no' => $this->sanitizeText($row['registration_no'] ?? null, 500),
                'unit_price_baht' => $this->sanitizeText($row['unit_price_baht'] ?? null, 200),
                'acquisition_method' => $this->sanitizeText($row['acquisition_method'] ?? null, 500),
                'stationed_at' => $this->sanitizeText($row['stationed_at'] ?? null, 500),
                'payment_proof' => $this->sanitizeText($row['payment_proof'] ?? null, 500),
                'changes' => $this->sanitizeText($row['changes'] ?? null, 1000),
                'remarks' => $this->sanitizeText($row['remarks'] ?? null, 1000),
            ];
            if ($this->rowHasAnyValue($normalized)) {
                $rows[] = $normalized;
            }
        }

        return [
            'department' => $this->sanitizeText($validated['department'] ?? null, 500),
            'page_no' => $this->sanitizeText($validated['page_no'] ?? null, 100),
            'equipment_type' => $this->sanitizeText($validated['equipment_type'] ?? null, 500),
            'equipment_name' => $this->sanitizeText($validated['equipment_name'] ?? null, 500),
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, string>  $row
     */
    protected function rowHasAnyValue(array $row): bool
    {
        foreach ($row as $v) {
            if ($v !== '') {
                return true;
            }
        }

        return false;
    }

    protected function sanitizeText(?string $value, int $max): string
    {
        if ($value === null) {
            return '';
        }

        $t = trim(strip_tags($value));

        return mb_substr($t, 0, $max);
    }
}
