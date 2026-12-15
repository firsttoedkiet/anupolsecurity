<?php

namespace App\Services;

use App\Models\ObjectiveReport;
use App\Models\ObjectiveReportAnalysisRow;
use App\Models\ObjectiveReportPerformanceRow;
use App\Repositories\ObjectiveReportRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ObjectiveReportService
{
    public function __construct(
        protected ObjectiveReportRepository $repository,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function defaultPerformanceRows(): array
    {
        $blankMonths = [];
        for ($m = 1; $m <= 12; $m++) {
            $blankMonths[sprintf('month_%02d', $m)] = null;
        }

        return [
            array_merge(['item_label' => ''], $blankMonths),
            array_merge(['item_label' => ''], $blankMonths),
            array_merge(['item_label' => ''], $blankMonths),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function defaultAnalysisRows(): array
    {
        return [
            [
                'root_cause_analysis' => '',
                'corrective_action' => '',
                'responsible_person' => '',
                'target_completion_date' => null,
                'actual_completion_date' => null,
            ],
        ];
    }

    public function createForParent(int $parentId, array $input): ObjectiveReport
    {
        [$header, $performanceRows, $analysisRows] = $this->validateAndSanitize($input);

        return DB::transaction(function () use ($parentId, $header, $performanceRows, $analysisRows) {
            $report = $this->repository->create(array_merge($header, ['parent_id' => $parentId]));
            $this->syncPerformanceRows($report, $performanceRows);
            $this->syncAnalysisRows($report, $analysisRows);
            $this->clampChartSortOrder($report->fresh(['performanceRows']));

            return $report->fresh(['performanceRows', 'analysisRows']);
        });
    }

    public function updateReport(ObjectiveReport $report, int $parentId, array $input): ObjectiveReport
    {
        if ((int) $report->parent_id !== $parentId) {
            abort(404);
        }

        [$header, $performanceRows, $analysisRows] = $this->validateAndSanitize($input);

        return DB::transaction(function () use ($report, $header, $performanceRows, $analysisRows) {
            $this->repository->update($report, $header);
            $report->refresh();
            $this->syncPerformanceRows($report, $performanceRows);
            $this->syncAnalysisRows($report, $analysisRows);
            $this->clampChartSortOrder($report->fresh(['performanceRows']));

            return $report->fresh(['performanceRows', 'analysisRows']);
        });
    }

    /**
     * @return array{0: array<string,mixed>, 1: list<array<string,mixed>>, 2: list<array<string,mixed>>}
     */
    protected function validateAndSanitize(array $input): array
    {
        $monthRules = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthRules[sprintf('performance_rows.*.month_%02d', $m)] = ['nullable', 'numeric'];
        }

        $validator = Validator::make($input, array_merge([
            'quality_objective' => ['required', 'string', 'max:15000'],
            'department' => ['required', 'string', 'max:500'],
            'indicator_1' => ['nullable', 'string', 'max:500'],
            'target_1' => ['nullable', 'string', 'max:500'],
            'indicator_2' => ['nullable', 'string', 'max:500'],
            'target_2' => ['nullable', 'string', 'max:500'],
            'chart_source_sort_order' => ['required', 'integer', 'min:0', 'max:500'],
            'performance_rows' => ['required', 'array', 'min:1'],
            'performance_rows.*.item_label' => ['required', 'string', 'max:500'],
            'analysis_rows' => ['nullable', 'array'],
            'analysis_rows.*.root_cause_analysis' => ['nullable', 'string', 'max:15000'],
            'analysis_rows.*.corrective_action' => ['nullable', 'string', 'max:15000'],
            'analysis_rows.*.responsible_person' => ['nullable', 'string', 'max:255'],
            'analysis_rows.*.target_completion_date' => ['nullable', 'date'],
            'analysis_rows.*.actual_completion_date' => ['nullable', 'date'],
        ], $monthRules));

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $v = $validator->validated();

        $header = [
            'quality_objective' => $this->sanitizeMultiline((string) $v['quality_objective']),
            'department' => $this->sanitizeLine((string) $v['department']),
            'indicator_1' => isset($v['indicator_1']) ? $this->sanitizeLine((string) $v['indicator_1']) : null,
            'target_1' => isset($v['target_1']) ? $this->sanitizeLine((string) $v['target_1']) : null,
            'indicator_2' => isset($v['indicator_2']) ? $this->sanitizeLine((string) $v['indicator_2']) : null,
            'target_2' => isset($v['target_2']) ? $this->sanitizeLine((string) $v['target_2']) : null,
            'chart_source_sort_order' => (int) $v['chart_source_sort_order'],
        ];

        foreach (['indicator_1', 'target_1', 'indicator_2', 'target_2'] as $k) {
            if (($header[$k] ?? '') === '') {
                $header[$k] = null;
            }
        }

        $performanceRows = [];
        foreach ($v['performance_rows'] as $row) {
            $out = ['item_label' => $this->sanitizeLine((string) ($row['item_label'] ?? ''))];
            for ($m = 1; $m <= 12; $m++) {
                $key = sprintf('month_%02d', $m);
                if (! array_key_exists($key, $row) || $row[$key] === null || $row[$key] === '') {
                    $out[$key] = null;
                } else {
                    $out[$key] = round((float) $row[$key], 2);
                }
            }
            $performanceRows[] = $out;
        }

        $analysisRows = [];
        foreach ($v['analysis_rows'] ?? [] as $row) {
            $analysisRows[] = [
                'root_cause_analysis' => $this->nullableMultiline($row['root_cause_analysis'] ?? null),
                'corrective_action' => $this->nullableMultiline($row['corrective_action'] ?? null),
                'responsible_person' => $this->nullableLine($row['responsible_person'] ?? null),
                'target_completion_date' => $row['target_completion_date'] ?? null,
                'actual_completion_date' => $row['actual_completion_date'] ?? null,
            ];
        }

        if ($analysisRows === []) {
            $analysisRows[] = [
                'root_cause_analysis' => null,
                'corrective_action' => null,
                'responsible_person' => null,
                'target_completion_date' => null,
                'actual_completion_date' => null,
            ];
        }

        return [$header, $performanceRows, $analysisRows];
    }

    /**
     * @param list<array<string,mixed>> $rows
     */
    protected function syncPerformanceRows(ObjectiveReport $report, array $rows): void
    {
        $report->performanceRows()->delete();
        foreach ($rows as $i => $row) {
            ObjectiveReportPerformanceRow::query()->create(array_merge($row, [
                'objective_report_id' => $report->id,
                'sort_order' => $i,
            ]));
        }
    }

    /**
     * @param list<array<string,mixed>> $rows
     */
    protected function syncAnalysisRows(ObjectiveReport $report, array $rows): void
    {
        $report->analysisRows()->delete();
        foreach ($rows as $i => $row) {
            ObjectiveReportAnalysisRow::query()->create(array_merge($row, [
                'objective_report_id' => $report->id,
                'sort_order' => $i,
            ]));
        }
    }

    protected function clampChartSortOrder(ObjectiveReport $report): void
    {
        $max = max(0, $report->performanceRows->count() - 1);
        $want = (int) $report->chart_source_sort_order;
        if ($want > $max) {
            $this->repository->update($report, ['chart_source_sort_order' => $max]);
        }
    }

    protected function sanitizeLine(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $stripped = strip_tags($value);

        return trim(preg_replace('/\s+/u', ' ', $stripped) ?? '');
    }

    protected function sanitizeMultiline(string $value): string
    {
        return trim(strip_tags($value));
    }

    protected function nullableMultiline(?string $value): ?string
    {
        if ($value === null || trim(strip_tags($value)) === '') {
            return null;
        }

        return trim(strip_tags($value));
    }

    protected function nullableLine(?string $value): ?string
    {
        $v = $this->sanitizeLine($value ?? '');

        return $v === '' ? null : $v;
    }
}
