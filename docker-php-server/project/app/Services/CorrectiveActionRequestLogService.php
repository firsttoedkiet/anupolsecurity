<?php

namespace App\Services;

use App\Models\CorrectiveActionRequestLog;
use App\Repositories\CorrectiveActionRequestLogRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CorrectiveActionRequestLogService
{
    public function __construct(
        protected CorrectiveActionRequestLogRepository $repository,
    ) {
    }

    public function createForParent(int $parentId, array $input): CorrectiveActionRequestLog
    {
        $data = $this->validateAndSanitize($parentId, $input);

        return $this->repository->create(array_merge($data, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(CorrectiveActionRequestLog $model, int $parentId, array $input): CorrectiveActionRequestLog
    {
        $data = $this->validateAndSanitize($parentId, $input, $model);
        $this->repository->update($model, $data);

        return $model->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndSanitize(int $parentId, array $input, ?CorrectiveActionRequestLog $existing = null): array
    {
        $carNoUnique = Rule::unique('corrective_action_request_logs', 'car_no')
            ->where('parent_id', $parentId);
        if ($existing !== null) {
            $carNoUnique = $carNoUnique->ignore($existing->id);
        }

        $validator = Validator::make($input, [
            'car_no' => ['required', 'string', 'max:128', $carNoUnique],
            'car_issue_date' => ['required', 'date'],
            'car_issuer' => ['required', 'string', 'max:255'],
            'details' => ['required', 'string', 'max:65000'],
            'car_recipient' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'car_target_closure_date' => ['nullable', 'date'],
            'is_closed' => ['required', 'boolean'],
            'remarks' => ['nullable', 'string', 'max:65000'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated();

        return [
            'car_no' => $this->sanitizeText((string) $validated['car_no']),
            'car_issue_date' => $validated['car_issue_date'],
            'car_issuer' => $this->sanitizeText((string) $validated['car_issuer']),
            'details' => $this->nullableSanitizedLong((string) $validated['details']) ?? '',
            'car_recipient' => $this->nullableSanitized($validated['car_recipient'] ?? null),
            'department' => $this->nullableSanitized($validated['department'] ?? null),
            'car_target_closure_date' => $validated['car_target_closure_date'] ?? null,
            'is_closed' => (bool) $validated['is_closed'],
            'remarks' => $this->nullableSanitizedLong($validated['remarks'] ?? null),
        ];
    }

    protected function nullableSanitized(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $t = $this->sanitizeText($value);

        return $t === '' ? null : $t;
    }

    protected function nullableSanitizedLong(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $stripped = strip_tags($value);
        $t = trim(preg_replace('/\s+/u', ' ', $stripped) ?? '');

        return $t === '' ? null : $t;
    }

    protected function sanitizeText(string $value): string
    {
        $stripped = strip_tags($value);

        return trim(preg_replace('/\s+/u', ' ', $stripped) ?? '');
    }
}
