<?php

namespace App\Services;

use App\Models\ManagementPlan;
use App\Repositories\ManagementPlanRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ManagementPlanService
{
    /** @var list<string> */
    public const MONTH_KEYS = ['jul', 'aug', 'sep', 'oct', 'nov', 'dec'];

    /** @var list<string> Plan / execution row keys matching form */
    public const TRACK_P = 'p';

    public const TRACK_E = 'e';

    public function __construct(
        protected ManagementPlanRepository $repository,
    ) {}

    /**
     * @return array{p: array{0: bool, 1: bool}, e: array{0: bool, 1: bool}}
     */
    public static function blankMonthSlice(): array
    {
        return [
            self::TRACK_P => [false, false],
            self::TRACK_E => [false, false],
        ];
    }

    /**
     * @return array<string, array{p: array{0: bool, 1: bool}, e: array{0: bool, 1: bool}}>
     */
    public static function blankTimeline(): array
    {
        $out = [];
        foreach (self::MONTH_KEYS as $m) {
            $out[$m] = self::blankMonthSlice();
        }

        return $out;
    }

    public function createForParent(int $parentId, Request $request): ManagementPlan
    {
        [$payload, $taskRows] = $this->validateAndNormalize($request);

        return DB::transaction(function () use ($parentId, $payload, $taskRows): ManagementPlan {
            $record = $this->repository->create(array_merge($payload, [
                'parent_id' => $parentId,
            ]));
            $this->repository->replaceTasks($record, $taskRows);

            return $record->load('tasks');
        });
    }

    public function updateForParent(ManagementPlan $model, Request $request): ManagementPlan
    {
        [$payload, $taskRows] = $this->validateAndNormalize($request);

        return DB::transaction(function () use ($model, $payload, $taskRows): ManagementPlan {
            $this->repository->update($model, $payload);
            $this->repository->replaceTasks($model->fresh(), $taskRows);

            return $model->fresh()->load('tasks');
        });
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<int, array<string, mixed>>}
     */
    protected function validateAndNormalize(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'cat_quality_policy' => ['sometimes', 'boolean'],
            'cat_risk_management' => ['sometimes', 'boolean'],
            'cat_change_support' => ['sometimes', 'boolean'],
            'objective' => ['nullable', 'string', 'max:500'],
            'department_unit' => ['nullable', 'string', 'max:255'],
            'indicator_1' => ['nullable', 'string', 'max:500'],
            'indicator_2' => ['nullable', 'string', 'max:500'],
            'goal_1' => ['nullable', 'string', 'max:255'],
            'goal_2' => ['nullable', 'string', 'max:255'],
            'tasks' => ['nullable', 'array', 'max:80'],
            'tasks.*.action_methods' => ['nullable', 'string', 'max:8000'],
            'tasks.*.responsible_person' => ['nullable', 'string', 'max:255'],
            'tasks.*.budget' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        return [
            [
                'cat_quality_policy' => $request->boolean('cat_quality_policy'),
                'cat_risk_management' => $request->boolean('cat_risk_management'),
                'cat_change_support' => $request->boolean('cat_change_support'),
                'objective' => $this->nullableSanitized($v['objective'] ?? null, 500),
                'department_unit' => $this->nullableSanitized($v['department_unit'] ?? null, 255),
                'indicator_1' => $this->nullableSanitized($v['indicator_1'] ?? null, 500),
                'indicator_2' => $this->nullableSanitized($v['indicator_2'] ?? null, 500),
                'goal_1' => $this->nullableSanitized($v['goal_1'] ?? null, 255),
                'goal_2' => $this->nullableSanitized($v['goal_2'] ?? null, 255),
            ],
            $this->normalizeTaskRows($request),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeTaskRows(Request $request): array
    {
        /** @var array<int|string, mixed> $tasks */
        $tasks = $request->input('tasks', []);
        if (! is_array($tasks)) {
            return [];
        }

        $out = [];
        foreach ($tasks as $taskKey => $_) {
            if (! is_int($taskKey) && ! is_string($taskKey)) {
                continue;
            }

            /** @var array<string, mixed> $row */
            $row = (array) $request->input("tasks.$taskKey", []);

            $timeline = self::extractTimelineForTask($request, (string) $taskKey);

            $action = $this->nullableSanitized(
                isset($row['action_methods']) ? (string) $row['action_methods'] : null,
                8000
            );
            $person = $this->nullableSanitized(
                isset($row['responsible_person']) ? (string) $row['responsible_person'] : null,
                255
            );
            $budget = $this->nullableSanitized(
                isset($row['budget']) ? (string) $row['budget'] : null,
                255
            );

            if ($action === null && $person === null && $budget === null && self::timelineIsEmpty($timeline)) {
                continue;
            }

            $out[] = [
                'action_methods' => $action,
                'responsible_person' => $person,
                'budget' => $budget,
                'timeline' => $timeline,
            ];
        }

        return $out;
    }

    /**
     * @return array<string, array{p: array{0: bool, 1: bool}, e: array{0: bool, 1: bool}}>
     */
    public static function extractTimelineForTask(Request $request, string $taskKey): array
    {
        $timeline = self::blankTimeline();
        foreach (self::MONTH_KEYS as $m) {
            foreach ([self::TRACK_P, self::TRACK_E] as $rk) {
                for ($h = 0; $h < 2; $h++) {
                    $timeline[$m][$rk][$h] = $request->boolean("tasks.{$taskKey}.timeline.{$m}.{$rk}.{$h}");
                }
            }
        }

        return $timeline;
    }

    /**
     * @param  array<string, array{p: array{0: bool, 1: bool}, e: array{0: bool, 1: bool}}>  $timeline
     */
    public static function timelineIsEmpty(array $timeline): bool
    {
        foreach (self::MONTH_KEYS as $m) {
            foreach ([self::TRACK_P, self::TRACK_E] as $rk) {
                for ($h = 0; $h < 2; $h++) {
                    if (! empty($timeline[$m][$rk][$h])) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Merge stored timeline with blank structure for display.
     *
     * @param  mixed  $stored
     * @return array<string, array{p: array{0: bool, 1: bool}, e: array{0: bool, 1: bool}}>
     */
    public static function ensureTimelineStructure(mixed $stored): array
    {
        $base = self::blankTimeline();
        if (! is_array($stored)) {
            return $base;
        }

        foreach (self::MONTH_KEYS as $m) {
            if (! isset($stored[$m]) || ! is_array($stored[$m])) {
                continue;
            }
            $month = $stored[$m];

            foreach ([self::TRACK_P, self::TRACK_E] as $rk) {
                if (! isset($month[$rk]) || ! is_array($month[$rk])) {
                    continue;
                }

                foreach ([0, 1] as $h) {
                    if (array_key_exists($h, $month[$rk]) && ! empty($month[$rk][$h])) {
                        $base[$m][$rk][$h] = true;
                    }
                }
            }
        }

        return $base;
    }

    protected function nullableSanitized(?string $value, int $max): ?string
    {
        $t = trim(strip_tags((string) ($value ?? '')));

        return $t === '' ? null : mb_substr($t, 0, $max);
    }
}
