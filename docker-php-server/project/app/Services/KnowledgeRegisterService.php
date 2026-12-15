<?php

namespace App\Services;

use App\Models\KnowledgeRegister;
use App\Repositories\KnowledgeRegisterRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class KnowledgeRegisterService
{
    public const MIN_PRINT_ROWS = 10;

    public const MAX_INPUT_ROWS = 120;

    public function __construct(
        protected KnowledgeRegisterRepository $knowledgeRegisterRepository,
    ) {
    }

    /**
     * @param  mixed  $oldRows
     * @return list<array<string, mixed>>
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
                ? self::normalizeRowMerge($r)
                : self::emptyRow();
        }

        return $rows;
    }

    /**
     * @param  mixed  $oldRows
     * @return list<array<string, mixed>>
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
            $out[] = is_array($r) ? self::normalizeRowMerge($r) : self::emptyRow();
        }
        while (count($out) < self::MIN_PRINT_ROWS) {
            $out[] = self::emptyRow();
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    public static function emptyRow(): array
    {
        return [
            'topic' => '',
            'format' => '',
            'learner' => '',
            'instructor_internal' => false,
            'instructor_external' => false,
            'action_date' => '',
            'remarks' => '',
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function normalizeRowMerge(array $row): array
    {
        return array_merge(self::emptyRow(), array_intersect_key($row, self::emptyRow()));
    }

    public function createForParent(int $parentId, array $input): KnowledgeRegister
    {
        $payload = $this->validateAndNormalizeForPersistence($input);

        return $this->knowledgeRegisterRepository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(KnowledgeRegister $knowledgeRegister, array $input): KnowledgeRegister
    {
        $payload = $this->validateAndNormalizeForPersistence($input);
        $this->knowledgeRegisterRepository->update($knowledgeRegister, $payload);

        return $knowledgeRegister->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function printPayloadFromModel(KnowledgeRegister $knowledgeRegister): array
    {
        $rows = [];
        foreach ($knowledgeRegister->rows ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $normalized = self::normalizeRowMerge($row);
            if ($this->rowHasAnyValue($normalized)) {
                $rows[] = $normalized;
            }
        }
        while (count($rows) < self::MIN_PRINT_ROWS) {
            $rows[] = self::emptyRow();
        }

        return [
            'review_number' => (string) ($knowledgeRegister->review_number ?? ''),
            'year' => (string) ($knowledgeRegister->year ?? ''),
            'prepared_by_name' => (string) ($knowledgeRegister->prepared_by_name ?? ''),
            'prepared_by_position' => (string) ($knowledgeRegister->prepared_by_position ?? ''),
            'approved_by_name' => (string) ($knowledgeRegister->approved_by_name ?? ''),
            'approved_by_position' => (string) ($knowledgeRegister->approved_by_position ?? ''),
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     review_number: string,
     *     year: string,
     *     prepared_by_name: string,
     *     prepared_by_position: string,
     *     approved_by_name: string,
     *     approved_by_position: string,
     *     rows: list<array<string, mixed>>
     * }
     */
    protected function validateAndNormalizeForPersistence(array $input): array
    {
        $validator = Validator::make($input, [
            'review_number' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'string', 'max:50'],
            'prepared_by_name' => ['nullable', 'string', 'max:255'],
            'prepared_by_position' => ['nullable', 'string', 'max:255'],
            'approved_by_name' => ['nullable', 'string', 'max:255'],
            'approved_by_position' => ['nullable', 'string', 'max:255'],
            'signature_kr_prepared' => ['nullable', 'string', 'max:750000'],
            'signature_kr_approved' => ['nullable', 'string', 'max:750000'],
            'signature_clear_kr_prepared' => ['nullable', 'in:0,1'],
            'signature_clear_kr_approved' => ['nullable', 'in:0,1'],
            'rows' => ['nullable', 'array', 'max:' . self::MAX_INPUT_ROWS],
            'rows.*.topic' => ['nullable', 'string', 'max:2000'],
            'rows.*.format' => ['nullable', 'string', 'max:500'],
            'rows.*.learner' => ['nullable', 'string', 'max:500'],
            'rows.*.instructor_internal' => ['nullable'],
            'rows.*.instructor_external' => ['nullable'],
            'rows.*.action_date' => ['nullable', 'string', 'max:40'],
            'rows.*.remarks' => ['nullable', 'string', 'max:2000'],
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
                'topic' => $this->sanitizeText($row['topic'] ?? null, 2000),
                'format' => $this->sanitizeText($row['format'] ?? null, 500),
                'learner' => $this->sanitizeText($row['learner'] ?? null, 500),
                'instructor_internal' => $this->toBoolCheckbox($row['instructor_internal'] ?? null),
                'instructor_external' => $this->toBoolCheckbox($row['instructor_external'] ?? null),
                'action_date' => $this->sanitizeDateSlug($row['action_date'] ?? null),
                'remarks' => $this->sanitizeText($row['remarks'] ?? null, 2000),
            ];
            if ($this->rowHasAnyValue($normalized)) {
                $rows[] = $normalized;
            }
        }

        return [
            'review_number' => $this->sanitizeText($validated['review_number'] ?? null, 100),
            'year' => $this->sanitizeText($validated['year'] ?? null, 50),
            'prepared_by_name' => $this->sanitizeText($validated['prepared_by_name'] ?? null, 255),
            'prepared_by_position' => $this->sanitizeText($validated['prepared_by_position'] ?? null, 255),
            'approved_by_name' => $this->sanitizeText($validated['approved_by_name'] ?? null, 255),
            'approved_by_position' => $this->sanitizeText($validated['approved_by_position'] ?? null, 255),
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function rowHasAnyValue(array $row): bool
    {
        foreach ($row as $key => $v) {
            if ($key === 'instructor_internal' || $key === 'instructor_external') {
                if ($v === true) {
                    return true;
                }

                continue;
            }
            if (is_bool($v) && $v) {
                return true;
            }
            if (is_string($v) && $v !== '') {
                return true;
            }
        }

        return false;
    }

    protected function sanitizeDateSlug(?string $value): string
    {
        $t = $this->sanitizeText($value, 40);
        if ($t === '') {
            return '';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)) {
            return $t;
        }

        return $t;
    }

    protected function toBoolCheckbox(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 'on' || $value === 'yes';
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
