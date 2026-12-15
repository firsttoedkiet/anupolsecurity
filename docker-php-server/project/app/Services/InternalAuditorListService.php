<?php

namespace App\Services;

use App\Models\InternalAuditorList;
use App\Repositories\InternalAuditorListRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InternalAuditorListService
{
    public const MIN_PRINT_ROWS = 15;

    public const MAX_INPUT_ROWS = 120;

    public function __construct(
        protected InternalAuditorListRepository $repository,
    ) {
    }

    /**
     * @param  mixed  $oldRows
     * @return list<array<string, mixed>>
     */
    public function auditorsForCreateForm($oldRows): array
    {
        $default = array_fill(0, self::MIN_PRINT_ROWS, self::emptyAuditorRow());
        if (! is_array($oldRows) || count($oldRows) === 0) {
            return $default;
        }

        $rows = [];
        foreach (array_values($oldRows) as $r) {
            $rows[] = is_array($r)
                ? self::normalizeAuditorRowMerge($r)
                : self::emptyAuditorRow();
        }

        return $rows;
    }

    /**
     * @param  mixed  $oldRows
     * @return list<array<string, mixed>>
     */
    public function auditorsForEditForm(?array $storedRows, $oldRows): array
    {
        if (is_array($oldRows) && count($oldRows) > 0) {
            return $this->auditorsForCreateForm($oldRows);
        }

        if (! is_array($storedRows) || count($storedRows) === 0) {
            return array_fill(0, self::MIN_PRINT_ROWS, self::emptyAuditorRow());
        }

        $out = [];
        foreach (array_values($storedRows) as $r) {
            $out[] = is_array($r) ? self::normalizeAuditorRowMerge($r) : self::emptyAuditorRow();
        }
        while (count($out) < self::MIN_PRINT_ROWS) {
            $out[] = self::emptyAuditorRow();
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    public static function emptyAuditorRow(): array
    {
        return [
            'full_name' => '',
            'department' => '',
            'qualification_details' => '',
            'certification_date' => '',
            'remarks' => '',
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function normalizeAuditorRowMerge(array $row): array
    {
        return array_merge(self::emptyAuditorRow(), array_intersect_key($row, self::emptyAuditorRow()));
    }

    public function createForParent(int $parentId, array $input): InternalAuditorList
    {
        $payload = $this->validateAndNormalizeForPersistence($input);

        return $this->repository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(InternalAuditorList $model, array $input): InternalAuditorList
    {
        $payload = $this->validateAndNormalizeForPersistence($input);
        $this->repository->update($model, $payload);

        return $model->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function printPayloadFromModel(InternalAuditorList $model): array
    {
        $rows = [];
        foreach ($model->auditors ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $normalized = self::normalizeAuditorRowMerge($row);
            if ($this->auditorRowHasAnyValue($normalized)) {
                $rows[] = $normalized;
            }
        }
        while (count($rows) < self::MIN_PRINT_ROWS) {
            $rows[] = self::emptyAuditorRow();
        }

        return [
            'prepared_by' => (string) ($model->prepared_by ?? ''),
            'approved_by' => (string) ($model->approved_by ?? ''),
            'document_date' => $model->document_date,
            'auditors' => $rows,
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
            'prepared_by' => ['nullable', 'string', 'max:500'],
            'approved_by' => ['nullable', 'string', 'max:500'],
            'document_date' => ['nullable', 'date'],
            'auditors' => ['nullable', 'array', 'max:' . self::MAX_INPUT_ROWS],
            'auditors.*.full_name' => ['nullable', 'string', 'max:500'],
            'auditors.*.department' => ['nullable', 'string', 'max:500'],
            'auditors.*.qualification_details' => ['nullable', 'string', 'max:65000'],
            'auditors.*.certification_date' => ['nullable', 'date'],
            'auditors.*.remarks' => ['nullable', 'string', 'max:65000'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        $auditors = [];
        foreach ($validated['auditors'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $certRaw = $row['certification_date'] ?? null;
            $normalized = [
                'full_name' => $this->sanitizeText($row['full_name'] ?? null, 500),
                'department' => $this->sanitizeText($row['department'] ?? null, 500),
                'qualification_details' => $this->sanitizeMultilineToString($row['qualification_details'] ?? null, 65000),
                'certification_date' => $certRaw !== null && $certRaw !== ''
                    ? (string) $certRaw
                    : '',
                'remarks' => $this->sanitizeMultilineToString($row['remarks'] ?? null, 65000),
            ];
            if ($this->auditorRowHasAnyValue($normalized)) {
                $auditors[] = $normalized;
            }
        }

        return [
            'prepared_by' => $this->nullableSanitizedString($validated['prepared_by'] ?? null, 500),
            'approved_by' => $this->nullableSanitizedString($validated['approved_by'] ?? null, 500),
            'document_date' => $validated['document_date'] ?? null,
            'auditors' => $auditors,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function normalizeEmptyDateInputs(array $input): array
    {
        if (array_key_exists('document_date', $input) && $input['document_date'] === '') {
            $input['document_date'] = null;
        }

        if (isset($input['auditors']) && is_array($input['auditors'])) {
            foreach ($input['auditors'] as $k => $row) {
                if (is_array($row)
                    && array_key_exists('certification_date', $row)
                    && $row['certification_date'] === '') {
                    $input['auditors'][$k]['certification_date'] = null;
                }
            }
        }

        return $input;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function auditorRowHasAnyValue(array $row): bool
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
