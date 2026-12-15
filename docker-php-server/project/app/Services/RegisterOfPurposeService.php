<?php

namespace App\Services;

use App\Models\RegisterOfPurpose;
use App\Repositories\RegisterOfPurposeRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RegisterOfPurposeService
{
    public function __construct(
        protected RegisterOfPurposeRepository $repository,
    ) {
    }

    public function createForParent(int $parentId, array $input): RegisterOfPurpose
    {
        $data = $this->validateAndSanitize($input);
        if (! array_key_exists('sort_order', $data) || $data['sort_order'] === null) {
            $data['sort_order'] = $this->repository->nextSortOrder($parentId);
        }

        return $this->repository->create(array_merge($data, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(RegisterOfPurpose $registerOfPurpose, int $parentId, array $input): RegisterOfPurpose
    {
        $data = $this->validateAndSanitize($input);
        if (($data['sort_order'] ?? null) === null) {
            unset($data['sort_order']);
        }
        $this->repository->update($registerOfPurpose, $data);

        return $registerOfPurpose->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndSanitize(array $input): array
    {
        $validator = Validator::make($input, [
            'sort_order' => 'nullable|integer|min:0|max:999999',
            'policy_objective_risk' => 'required|string|max:65000',
            'kpi_indicator' => 'required|string|max:65000',
            'target' => 'nullable|string|max:64',
            'measurement_period' => 'nullable|string|max:255',
            'responsible_department' => 'nullable|string|max:255',
            'action_plan' => 'nullable|string|max:65000',
            'performance' => 'nullable|string|max:65000',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated();

        return [
            'sort_order' => isset($validated['sort_order']) ? (int) $validated['sort_order'] : null,
            'policy_objective_risk' => $this->sanitizeText((string) $validated['policy_objective_risk']),
            'kpi_indicator' => $this->sanitizeText((string) $validated['kpi_indicator']),
            'target' => $this->nullableSanitized($validated['target'] ?? null),
            'measurement_period' => $this->nullableSanitized($validated['measurement_period'] ?? null),
            'responsible_department' => $this->nullableSanitized($validated['responsible_department'] ?? null),
            'action_plan' => $this->nullableSanitizedLong($validated['action_plan'] ?? null),
            'performance' => $this->nullableSanitizedLong($validated['performance'] ?? null),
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
