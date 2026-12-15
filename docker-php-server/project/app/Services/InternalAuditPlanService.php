<?php

namespace App\Services;

use App\Models\InternalAuditPlan;
use App\Models\InternalAuditPlanRow;
use App\Repositories\InternalAuditPlanRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InternalAuditPlanService
{
    public function __construct(
        protected InternalAuditPlanRepository $repository,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function defaultGroupsForForm(): array
    {
        return [
            [
                'remarks' => '',
                'plan_department' => '',
                'plan_months' => array_fill(0, 12, false),
                'exec_rows' => [
                    [
                        'department_area' => '',
                        'months' => array_fill(0, 12, false),
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\InternalAuditPlanGroup>|array<int, mixed>  $groups
     * @return array<int, array<string, mixed>>
     */
    public static function groupsFromRecord($groups): array
    {
        $out = [];
        foreach ($groups as $g) {
            $rows = $g->rows;
            $plan = $rows->firstWhere('row_kind', InternalAuditPlanRow::KIND_PLAN);
            $execRows = $rows->where('row_kind', InternalAuditPlanRow::KIND_EXEC)->values();

            $planMonths = self::ensureMonthsStructure($plan?->months);
            $execPayload = [];
            foreach ($execRows as $er) {
                $execPayload[] = [
                    'department_area' => (string) ($er->department_area ?? ''),
                    'months' => self::ensureMonthsStructure($er->months),
                ];
            }
            if ($execPayload === []) {
                $execPayload[] = [
                    'department_area' => '',
                    'months' => array_fill(0, 12, false),
                ];
            }

            $out[] = [
                'remarks' => (string) ($g->remarks ?? ''),
                'plan_department' => (string) ($plan?->department_area ?? ''),
                'plan_months' => $planMonths,
                'exec_rows' => $execPayload,
            ];
        }

        return $out === [] ? self::defaultGroupsForForm() : $out;
    }

    /**
     * @param  mixed  $stored
     * @return array<int, bool>
     */
    public static function ensureMonthsStructure(mixed $stored): array
    {
        $base = array_fill(0, 12, false);
        if ($stored instanceof \Illuminate\Support\Collection) {
            $stored = $stored->all();
        }
        if (! is_array($stored)) {
            return $base;
        }

        foreach ($stored as $k => $v) {
            if (! is_numeric($k)) {
                continue;
            }
            $i = (int) $k;
            if ($i < 0 || $i > 11) {
                continue;
            }
            if ($v === true || $v === 1 || $v === '1') {
                $base[$i] = true;

                continue;
            }
            if ($v === false || $v === 0 || $v === '0' || $v === null || $v === '') {
                continue;
            }
            $base[$i] = ! empty($v);
        }

        return $base;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function groupsForCreateForm(Request $request): array
    {
        $old = old('iap_groups');
        if (is_array($old) && $old !== []) {
            return $this->sanitizeGroupsInputForForm($old);
        }

        return self::defaultGroupsForForm();
    }

    /**
     * @param  array<int|string, mixed>  $raw
     * @return array<int, array<string, mixed>>
     */
    protected function sanitizeGroupsInputForForm(array $raw): array
    {
        $keys = array_keys($raw);
        sort($keys, SORT_NATURAL);
        $out = [];
        foreach ($keys as $gk) {
            $g = $raw[$gk];
            if (! is_array($g)) {
                continue;
            }
            $remarks = isset($g['remarks']) ? (string) $g['remarks'] : '';
            $planDept = isset($g['plan_department']) ? (string) $g['plan_department'] : '';
            $planMonths = self::ensureMonthsStructure($g['plan_months'] ?? []);
            $execRows = [];
            $execSrc = $g['exec_rows'] ?? [];
            if ($execSrc instanceof \Illuminate\Support\Collection) {
                $execSrc = $execSrc->all();
            }
            if (is_array($execSrc)) {
                $eks = array_keys($execSrc);
                sort($eks, SORT_NATURAL);
                foreach ($eks as $ek) {
                    $er = $execSrc[$ek];
                    if (! is_array($er)) {
                        continue;
                    }
                    $execRows[] = [
                        'department_area' => isset($er['department_area']) ? (string) $er['department_area'] : '',
                        'months' => self::ensureMonthsStructure($er['months'] ?? []),
                    ];
                }
            }
            if ($execRows === []) {
                $execRows[] = [
                    'department_area' => '',
                    'months' => array_fill(0, 12, false),
                ];
            }
            $out[] = [
                'remarks' => $remarks,
                'plan_department' => $planDept,
                'plan_months' => $planMonths,
                'exec_rows' => $execRows,
            ];
        }

        return $out === [] ? self::defaultGroupsForForm() : $out;
    }

    /**
     * @param  array<int|string, mixed>  $raw
     * @return array<int, array{remarks: ?string, rows: array<int, array<string, mixed>>}>
     */
    protected function buildGroupsPayloadFromRaw(array $raw): array
    {
        $keys = array_keys($raw);
        sort($keys, SORT_NATURAL);
        $out = [];
        foreach ($keys as $gk) {
            $g = $raw[$gk];
            if (! is_array($g)) {
                continue;
            }

            $remarks = isset($g['remarks']) ? trim(strip_tags((string) $g['remarks'])) : '';
            $remarks = $remarks === '' ? null : mb_substr($remarks, 0, 8000);

            $planDept = isset($g['plan_department']) ? trim(strip_tags((string) $g['plan_department'])) : '';
            $planDept = $planDept === '' ? null : mb_substr($planDept, 0, 4000);

            $planMonths = self::ensureMonthsStructure($g['plan_months'] ?? []);

            $execPayload = [];
            $execRaw = $g['exec_rows'] ?? [];
            if ($execRaw instanceof \Illuminate\Support\Collection) {
                $execRaw = $execRaw->all();
            }
            if (! is_array($execRaw)) {
                $execRaw = [];
            }
            if ($execRaw !== []) {
                $ekSort = array_keys($execRaw);
                sort($ekSort, SORT_NATURAL);
                foreach ($ekSort as $ek) {
                    $er = $execRaw[$ek];
                    if (! is_array($er)) {
                        continue;
                    }
                    $ed = isset($er['department_area']) ? trim(strip_tags((string) $er['department_area'])) : '';
                    $ed = $ed === '' ? null : mb_substr($ed, 0, 4000);
                    $em = self::ensureMonthsStructure($er['months'] ?? []);
                    $execPayload[] = [
                        'department_area' => $ed,
                        'months' => $em,
                    ];
                }
            }

            if ($execPayload === []) {
                $execPayload[] = [
                    'department_area' => null,
                    'months' => array_fill(0, 12, false),
                ];
            }

            $rows = array_merge([
                [
                    'row_kind' => InternalAuditPlanRow::KIND_PLAN,
                    'department_area' => $planDept,
                    'months' => $planMonths,
                ],
            ], array_map(fn (array $er): array => [
                'row_kind' => InternalAuditPlanRow::KIND_EXEC,
                'department_area' => $er['department_area'],
                'months' => $er['months'],
            ], $execPayload));

            $out[] = [
                'remarks' => $remarks,
                'rows' => $rows,
            ];
        }

        return $out;
    }

    /**
     * @return array<int, array{remarks: ?string, rows: array<int, array<string, mixed>>}>
     */
    protected function buildGroupsPayloadForPersist(Request $request): array
    {
        return $this->buildGroupsPayloadFromRaw((array) $request->input('iap_groups', []));
    }

    /**
     * @param  array<int, bool>  $months
     */
    protected function monthsAny(array $months): bool
    {
        foreach ($months as $on) {
            if ($on) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{remarks: ?string, rows: array<int, array<string, mixed>>}>  $normalizedGroups
     */
    protected function groupsPayloadHasMeaningfulRow(array $normalizedGroups): bool
    {
        foreach ($normalizedGroups as $g) {
            foreach ($g['rows'] as $row) {
                $dept = $row['department_area'] ?? null;
                $months = $row['months'] ?? [];
                if ($dept !== null && trim((string) $dept) !== '') {
                    return true;
                }
                if (is_array($months) && $this->monthsAny($months)) {
                    return true;
                }
            }
            if (($g['remarks'] ?? null) !== null && trim((string) $g['remarks']) !== '') {
                return true;
            }
        }

        return false;
    }

    public function createForParent(int $parentId, Request $request): InternalAuditPlan
    {
        [$header, $groupsPayload] = $this->validateAndNormalize($request);

        return DB::transaction(function () use ($parentId, $header, $groupsPayload): InternalAuditPlan {
            $record = $this->repository->create(array_merge($header, [
                'parent_id' => $parentId,
            ]));
            $this->repository->replaceGroups($record, $groupsPayload);

            return $record->refresh()->load([
                'groups.rows',
            ]);
        });
    }

    public function updateForParent(InternalAuditPlan $model, Request $request): InternalAuditPlan
    {
        [$header, $groupsPayload] = $this->validateAndNormalize($request);

        return DB::transaction(function () use ($model, $header, $groupsPayload): InternalAuditPlan {
            $this->repository->update($model, $header);
            $this->repository->replaceGroups($model->fresh(), $groupsPayload);

            return $model->fresh()->load([
                'groups.rows',
            ]);
        });
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<int, array{remarks: ?string, rows: array<int, array<string, mixed>>}>}
     */
    protected function validateAndNormalize(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'fiscal_year_be' => ['nullable', 'string', 'max:80'],
            'prepared_date_display' => ['nullable', 'string', 'max:160'],
            'approved_date_display' => ['nullable', 'string', 'max:160'],
            'iap_groups' => ['required', 'array', 'min:1', 'max:50'],
            'iap_groups.*.remarks' => ['nullable', 'string', 'max:8000'],
            'iap_groups.*.plan_department' => ['nullable', 'string', 'max:4000'],
            'iap_groups.*.plan_months' => ['nullable', 'array'],
            'iap_groups.*.exec_rows' => ['nullable', 'array', 'max:25'],
            'iap_groups.*.exec_rows.*.department_area' => ['nullable', 'string', 'max:4000'],
            'iap_groups.*.exec_rows.*.months' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        $normalizedGroups = $this->buildGroupsPayloadForPersist($request);

        if ($normalizedGroups === []) {
            $validator->errors()->add('iap_groups', __('iap_validation_groups_required'));

            throw new ValidationException($validator);
        }

        foreach ($normalizedGroups as $gi => $g) {
            $execCount = count(array_filter($g['rows'], fn ($r) => ($r['row_kind'] ?? '') === InternalAuditPlanRow::KIND_EXEC));
            if ($execCount < 1) {
                $validator->errors()->add("iap_groups.$gi.exec_rows", __('iap_validation_exec_rows_min'));

                throw new ValidationException($validator);
            }
        }

        if (! $this->groupsPayloadHasMeaningfulRow($normalizedGroups)) {
            $validator->errors()->add('iap_groups', __('iap_validation_need_content'));

            throw new ValidationException($validator);
        }

        /** @var array<int, array{remarks: ?string, rows: array<int, array<string, mixed>>}> $normalizedGroups */

        return [
            [
                'fiscal_year_be' => $this->nullableTrimmed($v['fiscal_year_be'] ?? null, 80),
                'prepared_date_display' => $this->nullableTrimmed($v['prepared_date_display'] ?? null, 160),
                'approved_date_display' => $this->nullableTrimmed($v['approved_date_display'] ?? null, 160),
            ],
            $normalizedGroups,
        ];
    }

    protected function nullableTrimmed(?string $value, int $max): ?string
    {
        $t = trim(strip_tags((string) ($value ?? '')));

        return $t === '' ? null : mb_substr($t, 0, $max);
    }
}
