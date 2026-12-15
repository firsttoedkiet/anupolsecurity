<?php

namespace App\Services;

use App\Models\PersonnelDevelopmentPlan;
use App\Repositories\PersonnelDevelopmentPlanRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PersonnelDevelopmentPlanService
{
    public const MIN_INPUT_ROWS = 8;

    public const MAX_INPUT_ROWS = 120;

    public function __construct(
        protected PersonnelDevelopmentPlanRepository $repository,
    ) {
    }

    public function createForParent(int $parentId, array $input): PersonnelDevelopmentPlan
    {
        $payload = $this->validateAndNormalize($input);

        return $this->repository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(PersonnelDevelopmentPlan $model, array $input): PersonnelDevelopmentPlan
    {
        $payload = $this->validateAndNormalize($input);
        $this->repository->update($model, $payload);

        return $model->fresh();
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
            $rows[] = is_array($r) ? self::normalizeRowMerge($r) : self::emptyRow();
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
    public static function emptyMonthSlot(): array
    {
        return ['plan' => false, 'actual' => ''];
    }

    /**
     * @return array<string, mixed>
     */
    public static function emptyRow(): array
    {
        $months = [];
        for ($i = 0; $i < PersonnelDevelopmentPlan::MONTH_COUNT; $i++) {
            $months[] = self::emptyMonthSlot();
        }

        return [
            'activity_topic' => '',
            'participants' => '',
            'budget' => '',
            'arrangement_type' => '',
            'remarks' => '',
            'months' => $months,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function normalizeRowMerge(array $row): array
    {
        $base = self::emptyRow();
        $base['activity_topic'] = is_string($row['activity_topic'] ?? null) ? $row['activity_topic'] : '';
        $base['participants'] = is_string($row['participants'] ?? null) ? $row['participants'] : '';
        $base['budget'] = is_string($row['budget'] ?? null) ? $row['budget'] : '';
        $base['arrangement_type'] = is_string($row['arrangement_type'] ?? null) ? $row['arrangement_type'] : '';
        $base['remarks'] = is_string($row['remarks'] ?? null) ? $row['remarks'] : '';

        $inMonths = $row['months'] ?? [];
        if (is_array($inMonths)) {
            for ($m = 0; $m < PersonnelDevelopmentPlan::MONTH_COUNT; $m++) {
                $slot = is_array($inMonths[$m] ?? null) ? $inMonths[$m] : [];
                $base['months'][$m] = [
                    'plan' => self::toBoolCheckbox($slot['plan'] ?? null),
                    'actual' => is_string($slot['actual'] ?? null) ? $slot['actual'] : '',
                ];
            }
        }

        return $base;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function rowsForPrint(PersonnelDevelopmentPlan $model): array
    {
        $rows = [];
        foreach ($model->rows ?? [] as $r) {
            if (! is_array($r)) {
                continue;
            }
            $norm = self::normalizeRowMerge($r);
            if ($this->rowHasAnyValue($norm)) {
                $rows[] = $norm;
            }
        }
        while (count($rows) < self::MIN_INPUT_ROWS) {
            $rows[] = self::emptyRow();
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function rowHasAnyValue(array $row): bool
    {
        foreach (['activity_topic', 'participants', 'budget', 'arrangement_type', 'remarks'] as $k) {
            if (trim((string) ($row[$k] ?? '')) !== '') {
                return true;
            }
        }
        foreach ($row['months'] ?? [] as $slot) {
            if (! is_array($slot)) {
                continue;
            }
            if (! empty($slot['plan'])) {
                return true;
            }
            if (trim((string) ($slot['actual'] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndNormalize(array $input): array
    {
        $input = $this->ensureRowsMonthStructure($input);

        $monthRules = [];
        for ($m = 0; $m < PersonnelDevelopmentPlan::MONTH_COUNT; $m++) {
            $monthRules["rows.*.months.{$m}.plan"] = ['nullable'];
            $monthRules["rows.*.months.{$m}.actual"] = ['nullable', 'string', 'max:40'];
        }

        $validator = Validator::make($input, array_merge([
            'plan_year' => ['nullable', 'string', 'max:50'],
            'revision_no' => ['nullable', 'string', 'max:100'],
            'revision_date' => ['nullable', 'date'],
            'hr_approver_name' => ['nullable', 'string', 'max:255'],
            'hr_approval_date' => ['nullable', 'date'],
            'md_approver_name' => ['nullable', 'string', 'max:255'],
            'md_approval_date' => ['nullable', 'date'],
            'rows' => ['nullable', 'array', 'max:' . self::MAX_INPUT_ROWS],
            'rows.*.activity_topic' => ['nullable', 'string', 'max:2000'],
            'rows.*.participants' => ['nullable', 'string', 'max:2000'],
            'rows.*.budget' => ['nullable', 'string', 'max:64'],
            'rows.*.arrangement_type' => ['nullable', 'string', 'max:500'],
            'rows.*.remarks' => ['nullable', 'string', 'max:2000'],
        ], $monthRules));

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        $rows = [];
        foreach ($v['rows'] ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $norm = self::normalizeRowMerge($row);
            $norm['activity_topic'] = $this->sanitizeText($norm['activity_topic'], 2000);
            $norm['participants'] = $this->sanitizeText($norm['participants'], 2000);
            $norm['budget'] = $this->sanitizeText($norm['budget'], 64);
            $norm['arrangement_type'] = $this->sanitizeText($norm['arrangement_type'], 500);
            $norm['remarks'] = $this->sanitizeText($norm['remarks'], 2000);
            foreach ($norm['months'] as $mi => $slot) {
                $norm['months'][$mi]['actual'] = $this->sanitizeText($slot['actual'] ?? '', 40);
            }
            if ($this->rowHasAnyValue($norm)) {
                $rows[] = $norm;
            }
        }

        return [
            'plan_year' => $this->nullableSanitized($v['plan_year'] ?? null, 50),
            'revision_no' => $this->nullableSanitized($v['revision_no'] ?? null, 100),
            'revision_date' => $v['revision_date'] ?? null,
            'hr_approver_name' => $this->nullableSanitized($v['hr_approver_name'] ?? null, 255),
            'hr_approval_date' => $v['hr_approval_date'] ?? null,
            'md_approver_name' => $this->nullableSanitized($v['md_approver_name'] ?? null, 255),
            'md_approval_date' => $v['md_approval_date'] ?? null,
            'rows' => $rows,
        ];
    }

    protected static function toBoolCheckbox(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 'on' || $value === 'yes';
    }

    protected function nullableSanitized(?string $value, int $max): ?string
    {
        $t = $this->sanitizeText((string) ($value ?? ''), $max);

        return $t === '' ? null : $t;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function ensureRowsMonthStructure(array $input): array
    {
        if (! isset($input['rows']) || ! is_array($input['rows'])) {
            return $input;
        }
        foreach ($input['rows'] as $i => $row) {
            if (! is_array($row)) {
                continue;
            }
            $months = $row['months'] ?? [];
            for ($m = 0; $m < PersonnelDevelopmentPlan::MONTH_COUNT; $m++) {
                if (! isset($months[$m]) || ! is_array($months[$m])) {
                    $input['rows'][$i]['months'][$m] = ['plan' => '', 'actual' => ''];
                }
            }
        }

        return $input;
    }

    protected function sanitizeText(string $value, int $max): string
    {
        $t = trim(strip_tags($value));

        return mb_substr($t, 0, $max);
    }
}
