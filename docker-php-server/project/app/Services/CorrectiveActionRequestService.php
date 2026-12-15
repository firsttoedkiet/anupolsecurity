<?php

namespace App\Services;

use App\Models\CorrectiveActionRequest;
use App\Repositories\CorrectiveActionRequestRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CorrectiveActionRequestService
{
    public function __construct(
        protected CorrectiveActionRequestRepository $repository,
    ) {}

    public function createForParent(int $parentId, Request $request): CorrectiveActionRequest
    {
        $payload = $this->validateAndNormalize($request);

        return $this->repository->create(array_merge($payload, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(CorrectiveActionRequest $model, Request $request): CorrectiveActionRequest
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
        foreach ([
            'initiation_date',
            'mr_ack_date',
            'cap_plan_date',
            'target_completion_date',
            'responsible_confirm_date',
            'target_completion_date_second',
            'closing_proposed_date',
            'closing_mr_date',
        ] as $dk) {
            if ($request->input($dk) === '') {
                $request->merge([$dk => null]);
            }
        }

        $rules = [
            'car_to' => ['nullable', 'string', 'max:500'],
            'document_no' => ['nullable', 'string', 'max:128'],
            'source_complaint_detail' => ['nullable', 'string', 'max:2000'],
            'source_non_conformity_detail' => ['nullable', 'string', 'max:2000'],
            'source_ncr_reference' => ['nullable', 'string', 'max:255'],
            'source_procurement_detail' => ['nullable', 'string', 'max:2000'],
            'source_other_detail' => ['nullable', 'string', 'max:2000'],
            'nc_severity' => ['nullable', 'in:major,minor'],
            'nc_description' => ['required', 'string', 'max:10000'],
            'proposed_by_name' => ['nullable', 'string', 'max:255'],
            'receiver_name' => ['nullable', 'string', 'max:255'],
            'initiation_date' => ['nullable', 'date'],
            'mr_name' => ['nullable', 'string', 'max:255'],
            'mr_ack_date' => ['nullable', 'date'],
            'cause_analysis' => ['nullable', 'string', 'max:10000'],
            'responsible_person_name' => ['nullable', 'string', 'max:255'],
            'cap_plan_date' => ['nullable', 'date'],
            'correction_plan' => ['nullable', 'string', 'max:10000'],
            'target_completion_date' => ['nullable', 'date'],
            'responsible_confirm_name' => ['nullable', 'string', 'max:255'],
            'responsible_confirm_date' => ['nullable', 'date'],
            'follow_up_result' => ['nullable', 'string', 'max:10000'],
            'closure_status' => ['nullable', 'in:closed,not_closed'],
            'target_completion_date_second' => ['nullable', 'date'],
            'closing_proposed_by_name' => ['nullable', 'string', 'max:255'],
            'closing_proposed_date' => ['nullable', 'date'],
            'closing_mr_name' => ['nullable', 'string', 'max:255'],
            'closing_mr_date' => ['nullable', 'date'],
            'source_complaint' => ['sometimes', 'boolean'],
            'source_internal_audit' => ['sometimes', 'boolean'],
            'source_non_conformity' => ['sometimes', 'boolean'],
            'source_ncr' => ['sometimes', 'boolean'],
            'source_procurement' => ['sometimes', 'boolean'],
            'source_other' => ['sometimes', 'boolean'],
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $v */
        $v = $validator->validated();

        $complaint = $request->boolean('source_complaint');
        $nonConf = $request->boolean('source_non_conformity');
        $ncr = $request->boolean('source_ncr');
        $proc = $request->boolean('source_procurement');
        $other = $request->boolean('source_other');

        return [
            'car_to' => $this->nullableSanitized($v['car_to'] ?? null, 500),
            'document_no' => $this->nullableSanitized($v['document_no'] ?? null, 128),
            'source_complaint' => $complaint,
            'source_complaint_detail' => $complaint ? $this->nullableSanitized($v['source_complaint_detail'] ?? null, 2000) : null,
            'source_internal_audit' => $request->boolean('source_internal_audit'),
            'source_non_conformity' => $nonConf,
            'source_non_conformity_detail' => $nonConf ? $this->nullableSanitized($v['source_non_conformity_detail'] ?? null, 2000) : null,
            'source_ncr' => $ncr,
            'source_ncr_reference' => $ncr ? $this->nullableSanitized($v['source_ncr_reference'] ?? null, 255) : null,
            'source_procurement' => $proc,
            'source_procurement_detail' => $proc ? $this->nullableSanitized($v['source_procurement_detail'] ?? null, 2000) : null,
            'source_other' => $other,
            'source_other_detail' => $other ? $this->nullableSanitized($v['source_other_detail'] ?? null, 2000) : null,
            'nc_severity' => $v['nc_severity'] ?? null,
            'nc_description' => $this->nullableSanitized($v['nc_description'], 10000),
            'proposed_by_name' => $this->nullableSanitized($v['proposed_by_name'] ?? null, 255),
            'receiver_name' => $this->nullableSanitized($v['receiver_name'] ?? null, 255),
            'initiation_date' => $v['initiation_date'] ?? null,
            'mr_name' => $this->nullableSanitized($v['mr_name'] ?? null, 255),
            'mr_ack_date' => $v['mr_ack_date'] ?? null,
            'cause_analysis' => $this->nullableSanitized($v['cause_analysis'] ?? null, 10000),
            'responsible_person_name' => $this->nullableSanitized($v['responsible_person_name'] ?? null, 255),
            'cap_plan_date' => $v['cap_plan_date'] ?? null,
            'correction_plan' => $this->nullableSanitized($v['correction_plan'] ?? null, 10000),
            'target_completion_date' => $v['target_completion_date'] ?? null,
            'responsible_confirm_name' => $this->nullableSanitized($v['responsible_confirm_name'] ?? null, 255),
            'responsible_confirm_date' => $v['responsible_confirm_date'] ?? null,
            'follow_up_result' => $this->nullableSanitized($v['follow_up_result'] ?? null, 10000),
            'closure_status' => $v['closure_status'] ?? null,
            'target_completion_date_second' => $v['target_completion_date_second'] ?? null,
            'closing_proposed_by_name' => $this->nullableSanitized($v['closing_proposed_by_name'] ?? null, 255),
            'closing_proposed_date' => $v['closing_proposed_date'] ?? null,
            'closing_mr_name' => $this->nullableSanitized($v['closing_mr_name'] ?? null, 255),
            'closing_mr_date' => $v['closing_mr_date'] ?? null,
        ];
    }

    protected function nullableSanitized(?string $value, int $max): ?string
    {
        $t = trim(strip_tags((string) ($value ?? '')));

        return $t === '' ? null : mb_substr($t, 0, $max);
    }
}
