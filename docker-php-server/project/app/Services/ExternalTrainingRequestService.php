<?php

namespace App\Services;

use App\Models\ExternalTrainingRequest;
use App\Repositories\ExternalTrainingRequestRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;

class ExternalTrainingRequestService
{
    public function __construct(
        protected ExternalTrainingRequestRepository $repository
    ) {
    }

    public function findForParent(int $id, int $parentId): ?ExternalTrainingRequest
    {
        return $this->repository->findForParent($id, $parentId);
    }

    /**
     * @return LengthAwarePaginator<int, ExternalTrainingRequest>
     */
    public function paginateForIndex(int $parentId): LengthAwarePaginator
    {
        return $this->repository->paginateForParent($parentId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateStore(array $data): ValidatorInstance
    {
        return $this->makeValidator($this->preparePayload($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateUpdate(array $data): ValidatorInstance
    {
        return $this->makeValidator($this->preparePayload($data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function preparePayload(array $data): array
    {
        $data['objectives'] = $this->filterObjectiveLines($data['objectives'] ?? []);
        $data['participants'] = $this->filterParticipantRows($data['participants'] ?? []);
        $bools = [
            'eval_certification', 'eval_post_training_report', 'eval_supervisor_evaluation',
            'eval_work_output', 'eval_other',
        ];
        foreach ($bools as $k) {
            $data[$k] = ! empty($data[$k]);
        }
        if (empty($data['eval_other'])) {
            $data['eval_other_text'] = null;
        }

        return $data;
    }

    /**
     * @param  array<int, mixed>  $lines
     * @return array<int, string>
     */
    public function filterObjectiveLines(array $lines): array
    {
        $out = [];
        foreach ($lines as $line) {
            if (! is_string($line)) {
                continue;
            }
            $s = strip_tags(trim($line));
            if ($s !== '') {
                $out[] = $s;
            }
        }

        return array_values($out);
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array<int, array{participant_name: string, department: string|null, cost_per_person: float, remarks: string|null}>
     */
    public function filterParticipantRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = strip_tags(trim((string) ($row['participant_name'] ?? '')));
            if ($name === '') {
                continue;
            }
            $costRaw = $row['cost_per_person'] ?? 0;
            $cost = is_numeric($costRaw) ? round((float) $costRaw, 2) : 0.0;
            $dept = isset($row['department']) ? strip_tags(trim((string) $row['department'])) : '';
            $rem = isset($row['remarks']) ? strip_tags(trim((string) $row['remarks'])) : '';
            $out[] = [
                'participant_name' => $name,
                'department' => $dept !== '' ? $dept : null,
                'cost_per_person' => $cost,
                'remarks' => $rem !== '' ? $rem : null,
            ];
        }

        return array_values($out);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function makeValidator(array $data): ValidatorInstance
    {
        $validator = Validator::make($data, array_merge([
            'requester_name' => 'required|string|max:255',
            'request_date' => 'required|date',
            'course_name' => 'required|string|max:500',
            'organizing_agency' => 'nullable|string|max:500',
            'venue' => 'nullable|string|max:500',
            'training_dates_text' => 'nullable|string|max:500',
            'objectives' => 'required|array|min:1',
            'objectives.*' => 'required|string|max:2000',
            'participants' => 'required|array|min:1',
            'participants.*.participant_name' => 'required|string|max:255',
            'participants.*.department' => 'nullable|string|max:255',
            'participants.*.cost_per_person' => 'nullable|numeric|min:0|max:9999999999.99',
            'participants.*.remarks' => 'nullable|string|max:2000',
            'signer_requester_name' => 'nullable|string|max:255',
            'signer_reviewer_name' => 'nullable|string|max:255',
            'signer_approver_name' => 'nullable|string|max:255',
            'post_training_summary' => 'nullable|string|max:10000',
            'eval_certification' => 'boolean',
            'eval_post_training_report' => 'boolean',
            'eval_supervisor_evaluation' => 'boolean',
            'eval_work_output' => 'boolean',
            'eval_other' => 'boolean',
            'eval_other_text' => 'nullable|string|max:500',
            'signer_evidence_checker_name' => 'nullable|string|max:255',
            'signer_final_approver_name' => 'nullable|string|max:255',
        ], ExternalTrainingRequestSignatureImageService::inlineSignatureRules()));

        $validator->after(function (ValidatorInstance $v) use ($data): void {
            if (! empty($data['eval_other']) && trim((string) ($data['eval_other_text'] ?? '')) === '') {
                $v->errors()->add('eval_other_text', __('กรุณาระบุรายละเอียดเมื่อเลือกอื่นๆ'));
            }
        });

        return $validator;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated, int $parentId, int $userId): ExternalTrainingRequest
    {
        $participants = $validated['participants'];
        $objectives = $validated['objectives'];
        $strip = array_merge(['participants', 'objectives'], ExternalTrainingRequestSignatureImageService::signatureInputKeys());
        $header = Arr::except($validated, $strip);
        $header = $this->sanitizeHeaderStrings($header);
        $header['objectives'] = $objectives;

        $form = new ExternalTrainingRequest();
        $form->fill($header);
        $form->document_no = ExternalTrainingRequest::generateDocumentNo($parentId);
        $form->parent_id = $parentId;
        $form->created_by = $userId;
        $form->save();

        $this->syncParticipants($form, $participants);

        return $form->fresh(['participants']);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(ExternalTrainingRequest $form, array $validated): ExternalTrainingRequest
    {
        $participants = $validated['participants'];
        $objectives = $validated['objectives'];
        $strip = array_merge(['participants', 'objectives'], ExternalTrainingRequestSignatureImageService::signatureInputKeys());
        $header = Arr::except($validated, $strip);
        $header = $this->sanitizeHeaderStrings($header);
        $header['objectives'] = $objectives;

        $form->fill($header);
        $form->save();

        $this->syncParticipants($form, $participants);

        return $form->fresh(['participants']);
    }

    /**
     * @param  array<int, array{participant_name: string, department: string|null, cost_per_person: float, remarks: string|null}>  $rows
     */
    protected function syncParticipants(ExternalTrainingRequest $form, array $rows): void
    {
        $form->participants()->delete();
        foreach ($rows as $idx => $row) {
            $form->participants()->create([
                'line_no' => $idx,
                'participant_name' => $row['participant_name'],
                'department' => $row['department'],
                'cost_per_person' => $row['cost_per_person'],
                'remarks' => $row['remarks'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function sanitizeHeaderStrings(array $data): array
    {
        $keys = [
            'requester_name', 'course_name', 'organizing_agency', 'venue', 'training_dates_text',
            'signer_requester_name', 'signer_reviewer_name', 'signer_approver_name',
            'post_training_summary', 'eval_other_text',
            'signer_evidence_checker_name', 'signer_final_approver_name',
        ];
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $data[$key] = strip_tags(trim($data[$key]));
                if ($data[$key] === '') {
                    $data[$key] = null;
                }
            }
        }

        return $data;
    }
}
