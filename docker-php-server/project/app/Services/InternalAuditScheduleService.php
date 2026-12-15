<?php

namespace App\Services;

use App\Models\InternalAuditSchedule;
use App\Repositories\InternalAuditScheduleRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InternalAuditScheduleService
{
    public const MIN_PRINT_ROWS = 12;

    public const MAX_INPUT_ROWS = 120;

    public function __construct(
        protected InternalAuditScheduleRepository $repository,
    ) {
    }

    /**
     * @param  mixed  $oldRows
     * @return list<array<string, mixed>>
     */
    public function scheduleRowsForCreateForm($oldRows): array
    {
        $default = array_fill(0, self::MIN_PRINT_ROWS, self::emptyScheduleRow());
        if (! is_array($oldRows) || count($oldRows) === 0) {
            return $default;
        }

        $rows = [];
        foreach (array_values($oldRows) as $r) {
            $rows[] = is_array($r)
                ? self::normalizeScheduleRowMerge($r)
                : self::emptyScheduleRow();
        }

        return $rows;
    }

    /**
     * @param  mixed  $oldRows
     * @return list<array<string, mixed>>
     */
    public function scheduleRowsForEditForm(?array $storedRows, $oldRows): array
    {
        if (is_array($oldRows) && count($oldRows) > 0) {
            return $this->scheduleRowsForCreateForm($oldRows);
        }

        if (! is_array($storedRows) || count($storedRows) === 0) {
            return array_fill(0, self::MIN_PRINT_ROWS, self::emptyScheduleRow());
        }

        $out = [];
        foreach (array_values($storedRows) as $r) {
            $out[] = is_array($r) ? self::normalizeScheduleRowMerge($r) : self::emptyScheduleRow();
        }
        while (count($out) < self::MIN_PRINT_ROWS) {
            $out[] = self::emptyScheduleRow();
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    public static function emptyScheduleRow(): array
    {
        return [
            'audit_date' => '',
            'time_range' => '',
            'department' => '',
            'audit_topics' => '',
            'related_documents' => '',
            'auditee' => '',
            'auditor' => '',
            'remarks' => '',
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function normalizeScheduleRowMerge(array $row): array
    {
        return array_merge(self::emptyScheduleRow(), array_intersect_key($row, self::emptyScheduleRow()));
    }

    public function createForParent(int $parentId, array $input): InternalAuditSchedule
    {
        $payload = $this->validateAndNormalizeForPersistence($input);

        return $this->repository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(InternalAuditSchedule $model, array $input): InternalAuditSchedule
    {
        $payload = $this->validateAndNormalizeForPersistence($input);
        $this->repository->update($model, $payload);

        return $model->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function printPayloadFromModel(InternalAuditSchedule $model): array
    {
        $rows = [];
        foreach ($model->schedule_rows ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $normalized = self::normalizeScheduleRowMerge($row);
            if ($this->scheduleRowHasAnyValue($normalized)) {
                $rows[] = $normalized;
            }
        }
        while (count($rows) < self::MIN_PRINT_ROWS) {
            $rows[] = self::emptyScheduleRow();
        }

        return [
            'audit_type' => (string) ($model->audit_type ?? InternalAuditSchedule::AUDIT_TYPE_ANNUAL_PLAN),
            'prepared_by' => (string) ($model->prepared_by ?? ''),
            'prepared_date' => $model->prepared_date,
            'approved_by' => (string) ($model->approved_by ?? ''),
            'approval_date' => $model->approval_date,
            'schedule_rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function validateAndNormalizeForPersistence(array $input): array
    {
        $input = $this->normalizeEmptyDateInputs($input);

        $validator = Validator::make($input, [
            'audit_type' => ['required', 'string', 'in:' . InternalAuditSchedule::AUDIT_TYPE_ANNUAL_PLAN . ',' . InternalAuditSchedule::AUDIT_TYPE_SPECIAL],
            'prepared_by' => ['nullable', 'string', 'max:500'],
            'prepared_date' => ['nullable', 'date'],
            'approved_by' => ['nullable', 'string', 'max:500'],
            'approval_date' => ['nullable', 'date'],
            'schedule_rows' => ['nullable', 'array', 'max:' . self::MAX_INPUT_ROWS],
            'schedule_rows.*.audit_date' => ['nullable', 'date'],
            'schedule_rows.*.time_range' => ['nullable', 'string', 'max:100'],
            'schedule_rows.*.department' => ['nullable', 'string', 'max:500'],
            'schedule_rows.*.audit_topics' => ['nullable', 'string', 'max:65000'],
            'schedule_rows.*.related_documents' => ['nullable', 'string', 'max:65000'],
            'schedule_rows.*.auditee' => ['nullable', 'string', 'max:65000'],
            'schedule_rows.*.auditor' => ['nullable', 'string', 'max:65000'],
            'schedule_rows.*.remarks' => ['nullable', 'string', 'max:65000'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        $scheduleRows = [];
        foreach ($validated['schedule_rows'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $auditDateRaw = $row['audit_date'] ?? null;
            $normalized = [
                'audit_date' => $auditDateRaw !== null && $auditDateRaw !== ''
                    ? (string) $auditDateRaw
                    : '',
                'time_range' => $this->sanitizeText($row['time_range'] ?? null, 100),
                'department' => $this->sanitizeText($row['department'] ?? null, 500),
                'audit_topics' => $this->sanitizeMultilineToString($row['audit_topics'] ?? null, 65000),
                'related_documents' => $this->sanitizeMultilineToString($row['related_documents'] ?? null, 65000),
                'auditee' => $this->sanitizeMultilineToString($row['auditee'] ?? null, 65000),
                'auditor' => $this->sanitizeMultilineToString($row['auditor'] ?? null, 65000),
                'remarks' => $this->sanitizeMultilineToString($row['remarks'] ?? null, 65000),
            ];
            if ($this->scheduleRowHasAnyValue($normalized)) {
                $scheduleRows[] = $normalized;
            }
        }

        return [
            'audit_type' => (string) $validated['audit_type'],
            'prepared_by' => $this->nullableSanitizedString($validated['prepared_by'] ?? null, 500),
            'prepared_date' => $validated['prepared_date'] ?? null,
            'approved_by' => $this->nullableSanitizedString($validated['approved_by'] ?? null, 500),
            'approval_date' => $validated['approval_date'] ?? null,
            'schedule_rows' => $scheduleRows,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function normalizeEmptyDateInputs(array $input): array
    {
        foreach (['prepared_date', 'approval_date'] as $key) {
            if (array_key_exists($key, $input) && $input[$key] === '') {
                $input[$key] = null;
            }
        }

        if (isset($input['schedule_rows']) && is_array($input['schedule_rows'])) {
            foreach ($input['schedule_rows'] as $k => $row) {
                if (is_array($row)
                    && array_key_exists('audit_date', $row)
                    && $row['audit_date'] === '') {
                    $input['schedule_rows'][$k]['audit_date'] = null;
                }
            }
        }

        return $input;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function scheduleRowHasAnyValue(array $row): bool
    {
        foreach ($row as $v) {
            if (is_string($v) && $v !== '') {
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

    protected function sanitizeMultilineToString(?string $value, int $max): string
    {
        if ($value === null || trim($value) === '') {
            return '';
        }

        $t = trim(strip_tags($value));
        $t = preg_replace("/\r\n|\r|\n/", "\n", $t) ?? '';
        $t = mb_substr($t, 0, $max);

        return $t === '' ? '' : $t;
    }

    protected function nullableSanitizedString(?string $value, int $max): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $t = mb_substr(trim(strip_tags($value)), 0, $max);

        return $t === '' ? null : $t;
    }
}
