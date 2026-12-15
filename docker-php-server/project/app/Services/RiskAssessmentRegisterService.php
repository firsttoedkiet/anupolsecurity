<?php

namespace App\Services;

use App\Models\RiskAssessmentRegister;
use App\Repositories\RiskAssessmentRegisterRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RiskAssessmentRegisterService
{
    /** จำนวนแถวขั้นต่ำในฟอร์ม (ให้ตารางพิมพ์มีโครงสมจริง) */
    public const MIN_INPUT_ROWS = 10;

    public const MAX_INPUT_ROWS = 120;

    public function __construct(
        protected RiskAssessmentRegisterRepository $riskAssessmentRegisterRepository,
    ) {
    }

    /**
     * @param  mixed  $oldRows
     * @return list<array<string, mixed>>
     */
    public function rowsForIndexForm($oldRows): array
    {
        $default = array_fill(0, self::MIN_INPUT_ROWS, self::emptyRow());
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
            return array_fill(0, self::MIN_INPUT_ROWS, self::emptyRow());
        }

        $out = [];
        foreach (array_values($storedRows) as $r) {
            $out[] = is_array($r) ? self::normalizeRowMerge($r) : self::emptyRow();
        }
        while (count($out) < self::MIN_INPUT_ROWS) {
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
            'department' => '',
            'process' => '',
            'risk_issue' => '',
            'impact' => '',
            'l1' => '',
            'l2' => '',
            'l3' => '',
            'c1' => '',
            'c2' => '',
            'c3' => '',
            'c4' => '',
            'risk_treatment' => '',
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

    public function createForParent(int $parentId, array $input): RiskAssessmentRegister
    {
        $payload = $this->validateAndNormalizeForPersistence($input);

        return $this->riskAssessmentRegisterRepository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(RiskAssessmentRegister $model, array $input): RiskAssessmentRegister
    {
        $payload = $this->validateAndNormalizeForPersistence($input);
        $this->riskAssessmentRegisterRepository->update($model, $payload);

        return $model->fresh();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function enrichedRowsForModel(RiskAssessmentRegister $model): array
    {
        $rows = [];
        foreach ($model->rows ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $norm = self::normalizeRowMerge($row);
            if (! $this->rowHasAnyValue($norm)) {
                continue;
            }
            $rows[] = self::computeRowScores($norm);
        }

        return $rows;
    }

    /**
     * ใช้สำหรับพิมพ์เอกสาร — เติมแถวเปล่าให้ความสูงของตารางพอใช้งาน
     *
     * @return list<array<string, mixed>>
     */
    public function rowsForPrint(RiskAssessmentRegister $model): array
    {
        $rows = $this->enrichedRowsForModel($model);
        while (count($rows) < self::MIN_INPUT_ROWS) {
            $rows[] = self::computeRowScores(self::emptyRow());
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public static function rowSpanMetaForPrint(array $rows): array
    {
        $n = count($rows);
        $meta = [];
        for ($i = 0; $i < $n; $i++) {
            $meta[$i] = [
                'show_dept' => false,
                'dept_rs' => 1,
                'show_proc' => false,
                'proc_rs' => 1,
            ];
        }

        $i = 0;
        while ($i < $n) {
            $dept = (string) ($rows[$i]['department'] ?? '');
            $j = $i + 1;
            while ($j < $n && (string) ($rows[$j]['department'] ?? '') === $dept) {
                $j++;
            }

            $blockLen = $j - $i;
            $deptAllBlank = true;
            for ($t = $i; $t < $j; $t++) {
                if (trim((string) ($rows[$t]['department'] ?? '')) !== '') {
                    $deptAllBlank = false;
                    break;
                }
            }
            if ($deptAllBlank) {
                for ($t = $i; $t < $j; $t++) {
                    $meta[$t]['show_dept'] = true;
                    $meta[$t]['dept_rs'] = 1;
                }
            } else {
                $meta[$i]['show_dept'] = true;
                $meta[$i]['dept_rs'] = $blockLen;
                for ($x = $i + 1; $x < $j; $x++) {
                    $meta[$x]['show_dept'] = false;
                }
            }

            $k = $i;
            while ($k < $j) {
                $proc = (string) ($rows[$k]['process'] ?? '');
                $l = $k + 1;
                while (
                    $l < $j
                    && (string) ($rows[$l]['process'] ?? '') === $proc
                    && (string) ($rows[$l]['department'] ?? '') === $dept
                ) {
                    $l++;
                }
                $procLen = $l - $k;
                $procAllBlank = true;
                for ($t = $k; $t < $l; $t++) {
                    if (trim((string) ($rows[$t]['process'] ?? '')) !== '') {
                        $procAllBlank = false;
                        break;
                    }
                }
                if ($procAllBlank) {
                    for ($t = $k; $t < $l; $t++) {
                        $meta[$t]['show_proc'] = true;
                        $meta[$t]['proc_rs'] = 1;
                    }
                } else {
                    $meta[$k]['show_proc'] = true;
                    $meta[$k]['proc_rs'] = $procLen;
                    for ($x = $k + 1; $x < $l; $x++) {
                        $meta[$x]['show_proc'] = false;
                    }
                }
                $k = $l;
            }
            $i = $j;
        }

        return $meta;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function computeRowScores(array $row): array
    {
        $l1 = self::toIntScore($row['l1'] ?? null);
        $l2 = self::toIntScore($row['l2'] ?? null);
        $l3 = self::toIntScore($row['l3'] ?? null);
        $c1 = self::toIntScore($row['c1'] ?? null);
        $c2 = self::toIntScore($row['c2'] ?? null);
        $c3 = self::toIntScore($row['c3'] ?? null);
        $c4 = self::toIntScore($row['c4'] ?? null);

        $totalL = $l1 + $l2 + $l3;
        $totalC = $c1 + $c2 + $c3 + $c4;
        $product = ($totalL > 0 && $totalC > 0) ? $totalL * $totalC : 0;
        $significance = self::significanceFromProduct($product);

        return array_merge($row, [
            'total_l' => $totalL,
            'total_c' => $totalC,
            'total_score' => $product,
            'significance' => $significance,
        ]);
    }

    public static function significanceFromProduct(int $product): string
    {
        if ($product <= 0) {
            return '';
        }
        if ($product <= 30) {
            return 'L';
        }
        if ($product <= 100) {
            return 'M';
        }
        if ($product <= 200) {
            return 'H';
        }

        return 'VH';
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     organization_unit: ?string,
     *     prepared_reviewed_date: ?string,
     *     revision_no: ?string,
     *     year_be: ?string,
     *     approver_name: ?string,
     *     rows: list<array<string, mixed>>
     * }
     */
    protected function validateAndNormalizeForPersistence(array $input): array
    {
        $input = $this->normalizeScoreEmptyStrings($input);

        $scoreRule = ['nullable', 'integer', 'min:0', 'max:99'];

        $validator = Validator::make($input, [
            'organization_unit' => ['nullable', 'string', 'max:500'],
            'prepared_reviewed_date' => ['nullable', 'date'],
            'revision_no' => ['nullable', 'string', 'max:100'],
            'year_be' => ['nullable', 'string', 'max:50'],
            'approver_name' => ['nullable', 'string', 'max:255'],
            'rows' => ['nullable', 'array', 'max:' . self::MAX_INPUT_ROWS],
            'rows.*.department' => ['nullable', 'string', 'max:500'],
            'rows.*.process' => ['nullable', 'string', 'max:500'],
            'rows.*.risk_issue' => ['nullable', 'string', 'max:2000'],
            'rows.*.impact' => ['nullable', 'string', 'max:2000'],
            'rows.*.l1' => $scoreRule,
            'rows.*.l2' => $scoreRule,
            'rows.*.l3' => $scoreRule,
            'rows.*.c1' => $scoreRule,
            'rows.*.c2' => $scoreRule,
            'rows.*.c3' => $scoreRule,
            'rows.*.c4' => $scoreRule,
            'rows.*.risk_treatment' => ['nullable', 'string', 'max:2000'],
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
                'department' => $this->sanitizeText($row['department'] ?? null, 500),
                'process' => $this->sanitizeText($row['process'] ?? null, 500),
                'risk_issue' => $this->sanitizeText($row['risk_issue'] ?? null, 2000),
                'impact' => $this->sanitizeText($row['impact'] ?? null, 2000),
                'l1' => $this->normalizeScoreInput($row['l1'] ?? null),
                'l2' => $this->normalizeScoreInput($row['l2'] ?? null),
                'l3' => $this->normalizeScoreInput($row['l3'] ?? null),
                'c1' => $this->normalizeScoreInput($row['c1'] ?? null),
                'c2' => $this->normalizeScoreInput($row['c2'] ?? null),
                'c3' => $this->normalizeScoreInput($row['c3'] ?? null),
                'c4' => $this->normalizeScoreInput($row['c4'] ?? null),
                'risk_treatment' => $this->sanitizeText($row['risk_treatment'] ?? null, 2000),
            ];
            if ($this->rowHasAnyValue($normalized)) {
                $rows[] = $normalized;
            }
        }

        return [
            'organization_unit' => $this->nullableSanitized($validated['organization_unit'] ?? null, 500),
            'prepared_reviewed_date' => $validated['prepared_reviewed_date'] ?? null,
            'revision_no' => $this->nullableSanitized($validated['revision_no'] ?? null, 100),
            'year_be' => $this->nullableSanitized($validated['year_be'] ?? null, 50),
            'approver_name' => $this->nullableSanitized($validated['approver_name'] ?? null, 255),
            'rows' => $rows,
        ];
    }

    protected function nullableSanitized(?string $value, int $max): ?string
    {
        $t = $this->sanitizeText($value, $max);

        return $t === '' ? null : $t;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function rowHasAnyValue(array $row): bool
    {
        foreach ($row as $key => $v) {
            if ($key === 'l1' || $key === 'l2' || $key === 'l3' || $key === 'c1' || $key === 'c2' || $key === 'c3' || $key === 'c4') {
                if ($v !== null && (int) $v > 0) {
                    return true;
                }

                continue;
            }
            if (is_string($v) && $v !== '') {
                return true;
            }
        }

        return false;
    }

    protected static function toIntScore(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        return max(0, (int) $value);
    }

    protected function normalizeScoreInput(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return max(0, min(99, (int) $value));
    }

    protected function sanitizeText(?string $value, int $max): string
    {
        if ($value === null) {
            return '';
        }

        $t = trim(strip_tags($value));

        return mb_substr($t, 0, $max);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function normalizeScoreEmptyStrings(array $input): array
    {
        if (! isset($input['rows']) || ! is_array($input['rows'])) {
            return $input;
        }

        foreach ($input['rows'] as $i => $row) {
            if (! is_array($row)) {
                continue;
            }
            foreach (['l1', 'l2', 'l3', 'c1', 'c2', 'c3', 'c4'] as $k) {
                if (! array_key_exists($k, $row)) {
                    continue;
                }
                if ($row[$k] === '' || $row[$k] === null) {
                    $input['rows'][$i][$k] = null;
                }
            }
        }

        return $input;
    }
}
