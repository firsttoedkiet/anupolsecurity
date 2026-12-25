<?php

namespace App\Services;

use App\Models\EmployeePerformanceForm;
use App\Repositories\EmployeePerformanceFormRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeePerformanceFormService
{
    public function __construct(
        protected EmployeePerformanceFormRepository $repository,
    ) {
    }

    public function createForParent(int $parentId, array $input): EmployeePerformanceForm
    {
        $payload = $this->validateAndNormalize($input);

        return $this->repository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(EmployeePerformanceForm $model, array $input): EmployeePerformanceForm
    {
        $payload = $this->validateAndNormalize($input);
        $this->repository->update($model, $payload);

        return $model->fresh();
    }

    /**
     * @return array{total: int|null, grade: string|null}
     */
    public static function computeCriteriaSummary(array $criteriaScores): array
    {
        if (count($criteriaScores) !== EmployeePerformanceForm::CRITERIA_COUNT) {
            return ['total' => null, 'grade' => null];
        }
        $sum = 0;
        foreach ($criteriaScores as $s) {
            if ($s === null || $s === '' || ! is_numeric($s)) {
                return ['total' => null, 'grade' => null];
            }
            $v = (int) $s;
            if ($v < 1 || $v > 4) {
                return ['total' => null, 'grade' => null];
            }
            $sum += $v;
        }

        return [
            'total' => $sum,
            'grade' => self::gradeFromTotal($sum),
        ];
    }

    public static function weightedPercent(array $scores, array $weights): float
    {
        if (count($scores) !== count($weights) || array_sum($weights) != 100) {
            throw new \InvalidArgumentException('Weights must add up to 100.');
        }
        $sum = 0;
        foreach (array_values($scores) as $index => $score) {
            if ($score < 0 || $score > 100 || $weights[$index] < 0) {
                throw new \InvalidArgumentException('Invalid weighted score.');
            }
            $sum += $score * $weights[$index];
        }
        return round($sum / 100, 2);
    }

    public static function gradeFromTotal(float $total): string
    {
        if ($total >= 31) {
            return 'A';
        }
        if ($total >= 21) {
            return 'B';
        }
        if ($total >= 11) {
            return 'C';
        }

        return 'D';
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultEvaluationData(): array
    {
        return [
            'attendance' => [
                'late_times' => '',
                'late_hours' => '',
                'sick_times' => '',
                'sick_hours' => '',
                'personal_times' => '',
                'personal_hours' => '',
                'absent_times' => '',
                'absent_hours' => '',
                'other_label' => '',
                'other_times' => '',
                'other_hours' => '',
                'recorder_name' => '',
                'recorder_date' => '',
            ],
            'criteria' => array_fill(0, EmployeePerformanceForm::CRITERIA_COUNT, null),
            'additional_comments' => '',
            'recommended_training' => '',
            'salary_current_note' => '',
            'salary_last_adjustment_date' => null,
            'salary_previous_amount' => '',
            'salary_new_amount' => '',
            'evaluation_result' => [
                'type' => '',
                'appoint_from_date' => null,
                'salary_amount' => '',
                'salary_effective_date' => null,
                'extend_value' => '',
                'extend_unit' => 'days',
                'terminate_reason' => '',
                'other_specify' => '',
            ],
            'supervisor' => [
                'name' => '',
                'date' => '',
            ],
            'approvals' => [
                'branch_manager' => ['decision' => '', 'signature' => '', 'date' => ''],
                'hr' => ['decision' => '', 'salary_amount' => '', 'signature' => '', 'date' => ''],
                'employee' => ['signature' => '', 'date' => ''],
                'md' => ['decision' => '', 'signature' => '', 'date' => ''],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $stored
     * @return array<string, mixed>
     */
    public function mergeEvaluationData(?array $stored): array
    {
        $base = self::defaultEvaluationData();
        if (! is_array($stored)) {
            return $base;
        }
        $merged = array_replace_recursive($base, $stored);
        if (! isset($merged['criteria']) || ! is_array($merged['criteria'])) {
            $merged['criteria'] = array_fill(0, EmployeePerformanceForm::CRITERIA_COUNT, null);
        }
        $merged['criteria'] = array_values($merged['criteria']);
        while (count($merged['criteria']) < EmployeePerformanceForm::CRITERIA_COUNT) {
            $merged['criteria'][] = null;
        }
        $merged['criteria'] = array_slice($merged['criteria'], 0, EmployeePerformanceForm::CRITERIA_COUNT);

        return $merged;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndNormalize(array $input): array
    {
        $allowedResultsList = array_merge([''], EmployeePerformanceForm::evaluationResultTypes());
        $scoreRule = ['nullable', 'integer', Rule::in([1, 2, 3, 4])];

        $validator = Validator::make($input, [
            'full_name' => ['nullable', 'string', 'max:255'],
            'employee_code' => ['nullable', 'string', 'max:100'],
            'education' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'job_start_date' => ['nullable', 'date'],
            'supervisor_name' => ['nullable', 'string', 'max:255'],
            'probation_from' => ['nullable', 'date'],
            'probation_to' => ['nullable', 'date'],
            'probation_end_date' => ['nullable', 'date'],
            'permanent_appointment_scheduled_date' => ['nullable', 'date'],
            'criteria' => ['nullable', 'array', 'max:' . EmployeePerformanceForm::CRITERIA_COUNT],
            'criteria.*' => $scoreRule,
            'weights' => ['sometimes', 'array', 'size:10'],
            'weights.*' => ['required', 'integer', 'between:0,100'],
            'attendance.late_times' => ['nullable', 'string', 'max:32'],
            'attendance.late_hours' => ['nullable', 'string', 'max:32'],
            'attendance.sick_times' => ['nullable', 'string', 'max:32'],
            'attendance.sick_hours' => ['nullable', 'string', 'max:32'],
            'attendance.personal_times' => ['nullable', 'string', 'max:32'],
            'attendance.personal_hours' => ['nullable', 'string', 'max:32'],
            'attendance.absent_times' => ['nullable', 'string', 'max:32'],
            'attendance.absent_hours' => ['nullable', 'string', 'max:32'],
            'attendance.other_label' => ['nullable', 'string', 'max:255'],
            'attendance.other_times' => ['nullable', 'string', 'max:32'],
            'attendance.other_hours' => ['nullable', 'string', 'max:32'],
            'attendance.recorder_name' => ['nullable', 'string', 'max:255'],
            'attendance.recorder_date' => ['nullable', 'string', 'max:64'],
            'additional_comments' => ['nullable', 'string', 'max:5000'],
            'recommended_training' => ['nullable', 'string', 'max:2000'],
            'salary_current_note' => ['nullable', 'string', 'max:500'],
            'salary_last_adjustment_date' => ['nullable', 'date'],
            'salary_previous_amount' => ['nullable', 'string', 'max:128'],
            'salary_new_amount' => ['nullable', 'string', 'max:128'],
            'evaluation_result.type' => ['nullable', 'string', Rule::in($allowedResultsList)],
            'evaluation_result.appoint_from_date' => ['nullable', 'date'],
            'evaluation_result.salary_amount' => ['nullable', 'string', 'max:128'],
            'evaluation_result.salary_effective_date' => ['nullable', 'date'],
            'evaluation_result.extend_value' => ['nullable', 'string', 'max:32'],
            'evaluation_result.extend_unit' => ['nullable', 'string', 'in:days,months'],
            'evaluation_result.terminate_reason' => ['nullable', 'string', 'max:2000'],
            'evaluation_result.other_specify' => ['nullable', 'string', 'max:2000'],
            'supervisor.name' => ['nullable', 'string', 'max:255'],
            'supervisor.date' => ['nullable', 'string', 'max:64'],
            'approvals.branch_manager.decision' => ['nullable', 'string', 'in:approve,not_approve'],
            'approvals.branch_manager.signature' => ['nullable', 'string', 'max:255'],
            'approvals.branch_manager.date' => ['nullable', 'string', 'max:64'],
            'approvals.hr.decision' => ['nullable', 'string', 'in:permanent,not_approve,salary_increase'],
            'approvals.hr.salary_amount' => ['nullable', 'string', 'max:128'],
            'approvals.hr.signature' => ['nullable', 'string', 'max:255'],
            'approvals.hr.date' => ['nullable', 'string', 'max:64'],
            'approvals.employee.signature' => ['nullable', 'string', 'max:255'],
            'approvals.employee.date' => ['nullable', 'string', 'max:64'],
            'approvals.md.decision' => ['nullable', 'string', 'in:approve_permanent'],
            'approvals.md.signature' => ['nullable', 'string', 'max:255'],
            'approvals.md.date' => ['nullable', 'string', 'max:64'],
        ]);

        $validator->after(function ($validator) use ($input) {
            if (!$validator->errors()->isNotEmpty() && isset($input['weights'])
                && (array_keys($input['weights']) !== range(0, 9) || array_sum($input['weights']) != 100)) {
                $validator->errors()->add('weights', 'น้ำหนักทั้ง 10 ข้อต้องรวมเป็น 100%');
            }
            if ($validator->errors()->isNotEmpty() || empty($input['probation_from'])) {
                return;
            }
            $start = \Carbon\CarbonImmutable::parse($input['probation_from'])->startOfDay();
            foreach (['probation_to', 'probation_end_date'] as $field) {
                if (empty($input[$field])) {
                    continue;
                }
                $end = \Carbon\CarbonImmutable::parse($input[$field])->startOfDay();
                if ($end->lt($start) || $end->gt($start->addDays(119))) {
                    $validator->errors()->add($field, 'นับวันเริ่มเป็นวันที่ 1 ระยะทดลองงานต้องไม่เกิน 120 วัน');
                }
            }
        });
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        $attV = is_array($v['attendance'] ?? null) ? $v['attendance'] : [];
        $erV = is_array($v['evaluation_result'] ?? null) ? $v['evaluation_result'] : [];
        $supV = is_array($v['supervisor'] ?? null) ? $v['supervisor'] : [];
        $appV = is_array($v['approvals'] ?? null) ? $v['approvals'] : [];
        $bm = is_array($appV['branch_manager'] ?? null) ? $appV['branch_manager'] : [];
        $hr = is_array($appV['hr'] ?? null) ? $appV['hr'] : [];
        $emp = is_array($appV['employee'] ?? null) ? $appV['employee'] : [];
        $md = is_array($appV['md'] ?? null) ? $appV['md'] : [];

        $criteriaInput = $v['criteria'] ?? [];
        $criteria = [];
        for ($i = 0; $i < EmployeePerformanceForm::CRITERIA_COUNT; $i++) {
            $raw = $criteriaInput[$i] ?? null;
            $criteria[] = ($raw !== null && $raw !== '' && is_numeric($raw))
                ? (int) $raw
                : null;
        }

        $summary = self::computeCriteriaSummary($criteria);
        $weights = array_map('intval', $v['weights'] ?? array_fill(0, 10, 10));
        $percent = null;
        if ($summary['total'] !== null) {
            $percent = self::weightedPercent(array_map(fn ($score) => 25 * $score, $criteria), $weights);
            $summary['grade'] = self::gradeFromTotal($percent * 0.4);
        }

        $evaluationData = [
            'attendance' => [
                'late_times' => $this->sanitizeShort($attV['late_times'] ?? null),
                'late_hours' => $this->sanitizeShort($attV['late_hours'] ?? null),
                'sick_times' => $this->sanitizeShort($attV['sick_times'] ?? null),
                'sick_hours' => $this->sanitizeShort($attV['sick_hours'] ?? null),
                'personal_times' => $this->sanitizeShort($attV['personal_times'] ?? null),
                'personal_hours' => $this->sanitizeShort($attV['personal_hours'] ?? null),
                'absent_times' => $this->sanitizeShort($attV['absent_times'] ?? null),
                'absent_hours' => $this->sanitizeShort($attV['absent_hours'] ?? null),
                'other_label' => $this->sanitizeText($attV['other_label'] ?? null, 255),
                'other_times' => $this->sanitizeShort($attV['other_times'] ?? null),
                'other_hours' => $this->sanitizeShort($attV['other_hours'] ?? null),
                'recorder_name' => $this->sanitizeText($attV['recorder_name'] ?? null, 255),
                'recorder_date' => $this->sanitizeText($attV['recorder_date'] ?? null, 64),
            ],
            'criteria' => $criteria,
            'weights' => $weights,
            'weighted_percent' => $percent,
            'additional_comments' => $this->sanitizeText($v['additional_comments'] ?? null, 5000),
            'recommended_training' => $this->sanitizeText($v['recommended_training'] ?? null, 2000),
            'salary_current_note' => $this->sanitizeText($v['salary_current_note'] ?? null, 500),
            'salary_last_adjustment_date' => $this->toDateString($v['salary_last_adjustment_date'] ?? null),
            'salary_previous_amount' => $this->sanitizeText($v['salary_previous_amount'] ?? null, 128),
            'salary_new_amount' => $this->sanitizeText($v['salary_new_amount'] ?? null, 128),
            'evaluation_result' => [
                'type' => $this->sanitizeText($erV['type'] ?? '', 64),
                'appoint_from_date' => $this->toDateString($erV['appoint_from_date'] ?? null),
                'salary_amount' => $this->sanitizeText($erV['salary_amount'] ?? null, 128),
                'salary_effective_date' => $this->toDateString($erV['salary_effective_date'] ?? null),
                'extend_value' => $this->sanitizeText($erV['extend_value'] ?? null, 32),
                'extend_unit' => in_array(($erV['extend_unit'] ?? 'days'), ['days', 'months'], true)
                    ? ($erV['extend_unit'] ?? 'days')
                    : 'days',
                'terminate_reason' => $this->sanitizeText($erV['terminate_reason'] ?? null, 2000),
                'other_specify' => $this->sanitizeText($erV['other_specify'] ?? null, 2000),
            ],
            'supervisor' => [
                'name' => $this->sanitizeText($supV['name'] ?? null, 255),
                'date' => $this->sanitizeText($supV['date'] ?? null, 64),
            ],
            'approvals' => [
                'branch_manager' => [
                    'decision' => $this->sanitizeText($bm['decision'] ?? '', 32),
                    'signature' => $this->sanitizeText($bm['signature'] ?? null, 255),
                    'date' => $this->sanitizeText($bm['date'] ?? null, 64),
                ],
                'hr' => [
                    'decision' => $this->sanitizeText($hr['decision'] ?? '', 32),
                    'salary_amount' => $this->sanitizeText($hr['salary_amount'] ?? null, 128),
                    'signature' => $this->sanitizeText($hr['signature'] ?? null, 255),
                    'date' => $this->sanitizeText($hr['date'] ?? null, 64),
                ],
                'employee' => [
                    'signature' => $this->sanitizeText($emp['signature'] ?? null, 255),
                    'date' => $this->sanitizeText($emp['date'] ?? null, 64),
                ],
                'md' => [
                    'decision' => $this->sanitizeText($md['decision'] ?? '', 32),
                    'signature' => $this->sanitizeText($md['signature'] ?? null, 255),
                    'date' => $this->sanitizeText($md['date'] ?? null, 64),
                ],
            ],
        ];

        $erType = $evaluationData['evaluation_result']['type'];
        if ($erType !== '' && ! in_array($erType, EmployeePerformanceForm::evaluationResultTypes(), true)) {
            $evaluationData['evaluation_result']['type'] = '';
        }

        return [
            'full_name' => $this->sanitizeText($v['full_name'] ?? null, 255),
            'employee_code' => $this->sanitizeText($v['employee_code'] ?? null, 100),
            'education' => $this->sanitizeText($v['education'] ?? null, 255),
            'position' => $this->sanitizeText($v['position'] ?? null, 255),
            'department' => $this->sanitizeText($v['department'] ?? null, 255),
            'job_start_date' => $v['job_start_date'] ?? null,
            'supervisor_name' => $this->sanitizeText($v['supervisor_name'] ?? null, 255),
            'probation_from' => $v['probation_from'] ?? null,
            'probation_to' => $v['probation_to'] ?? null,
            'probation_end_date' => $v['probation_end_date'] ?? null,
            'permanent_appointment_scheduled_date' => $v['permanent_appointment_scheduled_date'] ?? null,
            'criteria_total_score' => $summary['total'],
            'criteria_grade' => $summary['grade'],
            'evaluation_data' => $evaluationData,
        ];
    }

    protected function sanitizeText(?string $value, int $max): string
    {
        if ($value === null) {
            return '';
        }

        $t = trim(strip_tags($value));

        return mb_substr($t, 0, $max);
    }

    protected function sanitizeShort(?string $value): string
    {
        return $this->sanitizeText($value, 32);
    }

    protected function toDateString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \Carbon\CarbonInterface) {
            return $value->format('Y-m-d');
        }

        return is_string($value) ? $value : null;
    }
}
