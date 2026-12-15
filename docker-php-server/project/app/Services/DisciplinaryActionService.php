<?php

namespace App\Services;

use App\Models\DisciplinaryAction;
use App\Repositories\DisciplinaryActionRepository;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DisciplinaryActionService
{
    public function __construct(
        protected DisciplinaryActionRepository $repository,
    ) {}

    public function createForParent(int $parentId, Request $request): DisciplinaryAction
    {
        $payload = $this->validateAndNormalize($request);

        return $this->repository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(DisciplinaryAction $model, Request $request): DisciplinaryAction
    {
        $payload = $this->validateAndNormalize($request);
        $this->repository->update($model, $payload);

        return $model->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndNormalize(Request $request): array
    {
        foreach (['prior_offense_count', 'offense_occurrence_no'] as $k) {
            if ($request->input($k) === '') {
                $request->merge([$k => null]);
            }
        }
        if ($request->input('incident_at') === '') {
            $request->merge(['incident_at' => null]);
        }
        if ($request->input('punishment_probation_amount_thb') === '') {
            $request->merge(['punishment_probation_amount_thb' => null]);
        }

        $baseRules = [
            'document_date' => ['required', 'date'],
            'accuser_name' => ['required', 'string', 'max:255'],
            'accuser_position' => ['nullable', 'string', 'max:255'],
            'accuser_department' => ['nullable', 'string', 'max:255'],
            'accused_name' => ['required', 'string', 'max:255'],
            'accused_employee_code' => ['nullable', 'string', 'max:64'],
            'accused_position' => ['nullable', 'string', 'max:255'],
            'accused_department' => ['nullable', 'string', 'max:255'],
            'incident_at' => ['nullable', 'date'],
            'misconduct_description' => ['required', 'string', 'max:10000'],
            'plea' => ['nullable', 'in:confess,deny'],
            'accused_explanation' => ['nullable', 'string', 'max:10000'],
            'accused_response_date' => ['nullable', 'date'],
            'prior_offense_count' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'last_punishment_result' => ['nullable', 'string', 'max:5000'],
            'disciplinary_reasoning' => ['nullable', 'string', 'max:10000'],
            'violation_type' => ['nullable', 'string', 'max:255'],
            'violation_clause' => ['nullable', 'string', 'max:255'],
            'offense_occurrence_no' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'punishment_verbal_warning' => ['sometimes', 'boolean'],
            'punishment_written_warning' => ['sometimes', 'boolean'],
            'punishment_probation_bond' => ['sometimes', 'boolean'],
            'punishment_probation_amount_thb' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
            'punishment_compensation' => ['sometimes', 'boolean'],
            'punishment_training' => ['sometimes', 'boolean'],
            'punishment_deduct_insurance' => ['sometimes', 'boolean'],
            'punishment_demotion' => ['sometimes', 'boolean'],
            'punishment_dismissal' => ['sometimes', 'boolean'],
            'punishment_other' => ['sometimes', 'boolean'],
            'punishment_other_detail' => ['nullable', 'string', 'max:2000'],
            'supervisor_signed_at' => ['nullable', 'date'],
            'unit_head_signed_at' => ['nullable', 'date'],
            'recipient_stance' => ['nullable', 'in:accept,appeal'],
            'recipient_accept_detail' => ['nullable', 'string', 'max:5000'],
            'recipient_appeal_detail' => ['nullable', 'string', 'max:5000'],
            'punished_signed_at' => ['nullable', 'date'],
            'md_acknowledged_at' => ['nullable', 'date'],
        ];

        $rules = array_merge($baseRules, DisciplinaryActionSignatureImageService::requestValidationRules());
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        $bond = $request->boolean('punishment_probation_bond');
        $probAmt = isset($v['punishment_probation_amount_thb']) && $v['punishment_probation_amount_thb'] !== null
            ? (string) $v['punishment_probation_amount_thb']
            : null;

        return [
            'document_date' => $v['document_date'],
            'accuser_name' => $this->nullableSanitized($v['accuser_name'], 255),
            'accuser_position' => $this->nullableSanitized($v['accuser_position'] ?? null, 255),
            'accuser_department' => $this->nullableSanitized($v['accuser_department'] ?? null, 255),
            'accused_name' => $this->nullableSanitized($v['accused_name'], 255),
            'accused_employee_code' => $this->nullableSanitized($v['accused_employee_code'] ?? null, 64),
            'accused_position' => $this->nullableSanitized($v['accused_position'] ?? null, 255),
            'accused_department' => $this->nullableSanitized($v['accused_department'] ?? null, 255),
            'incident_at' => array_key_exists('incident_at', $v) && $v['incident_at'] !== null
                ? Carbon::parse((string) $v['incident_at'])
                : null,
            'misconduct_description' => $this->nullableSanitized($v['misconduct_description'], 10000),
            'plea' => $v['plea'] ?? null,
            'accused_explanation' => $this->nullableSanitized($v['accused_explanation'] ?? null, 10000),
            'accused_response_date' => $v['accused_response_date'] ?? null,
            'prior_offense_count' => $v['prior_offense_count'] ?? null,
            'last_punishment_result' => $this->nullableSanitized($v['last_punishment_result'] ?? null, 5000),
            'disciplinary_reasoning' => $this->nullableSanitized($v['disciplinary_reasoning'] ?? null, 10000),
            'violation_type' => $this->nullableSanitized($v['violation_type'] ?? null, 255),
            'violation_clause' => $this->nullableSanitized($v['violation_clause'] ?? null, 255),
            'offense_occurrence_no' => $v['offense_occurrence_no'] ?? null,
            'punishment_verbal_warning' => $request->boolean('punishment_verbal_warning'),
            'punishment_written_warning' => $request->boolean('punishment_written_warning'),
            'punishment_probation_bond' => $bond,
            'punishment_probation_amount_thb' => $bond && $probAmt !== null && $probAmt !== ''
                ? round((float) $probAmt, 2)
                : null,
            'punishment_compensation' => $request->boolean('punishment_compensation'),
            'punishment_training' => $request->boolean('punishment_training'),
            'punishment_deduct_insurance' => $request->boolean('punishment_deduct_insurance'),
            'punishment_demotion' => $request->boolean('punishment_demotion'),
            'punishment_dismissal' => $request->boolean('punishment_dismissal'),
            'punishment_other' => $request->boolean('punishment_other'),
            'punishment_other_detail' => $request->boolean('punishment_other')
                ? $this->nullableSanitized($v['punishment_other_detail'] ?? null, 2000)
                : null,
            'supervisor_signed_at' => $v['supervisor_signed_at'] ?? null,
            'unit_head_signed_at' => $v['unit_head_signed_at'] ?? null,
            'recipient_stance' => $v['recipient_stance'] ?? null,
            'recipient_accept_detail' => $this->nullableSanitized($v['recipient_accept_detail'] ?? null, 5000),
            'recipient_appeal_detail' => $this->nullableSanitized($v['recipient_appeal_detail'] ?? null, 5000),
            'punished_signed_at' => $v['punished_signed_at'] ?? null,
            'md_acknowledged_at' => $v['md_acknowledged_at'] ?? null,
        ];
    }

    protected function nullableSanitized(?string $value, int $max): ?string
    {
        $t = $this->sanitizeText((string) ($value ?? ''), $max);

        return $t === '' ? null : $t;
    }

    protected function sanitizeText(string $value, int $max): string
    {
        $t = trim(strip_tags($value));

        return mb_substr($t, 0, $max);
    }
}
