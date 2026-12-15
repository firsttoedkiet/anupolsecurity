<?php

namespace App\Services;

use App\Models\AssetHandover;
use App\Repositories\AssetHandoverRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AssetHandoverService
{
    public function __construct(
        protected AssetHandoverRepository $repository,
    ) {
    }

    public function createForParent(int $parentId, array $input): AssetHandover
    {
        $data = $this->validateAndSanitize($input);

        return $this->repository->create(array_merge($data, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(AssetHandover $record, int $parentId, array $input): AssetHandover
    {
        $data = $this->validateAndSanitize($input);
        $this->repository->update($record, $data);

        return $record->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndSanitize(array $input): array
    {
        $input = $this->normalizeEmptyStrings($input);

        $validator = Validator::make($input, [
            'customer_name' => ['required', 'string', 'max:500'],
            'cancellation_date' => ['required', 'date'],
            'cancellation_time' => ['nullable', 'date_format:H:i'],
            'employee_name' => ['required', 'string', 'max:255'],
            'employee_position' => ['required', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:500'],
            'department_unit' => ['required', 'string', 'max:500'],
            'receiver_officer_name' => ['required', 'string', 'max:255'],
            'receiver_officer_position' => ['required', 'string', 'max:255'],
            'disclaimer_company_name' => ['required', 'string', 'max:500'],
            'employer_rep_name' => ['nullable', 'string', 'max:255'],
            'employer_rep_position' => ['nullable', 'string', 'max:255'],
            'employer_rep_date' => ['nullable', 'date'],
            'contractor_rep_name' => ['nullable', 'string', 'max:255'],
            'contractor_rep_position' => ['nullable', 'string', 'max:255'],
            'contractor_rep_date' => ['nullable', 'date'],
            'additional_notes' => ['nullable', 'string', 'max:10000'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $this->mapSanitized($validator->validated());
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function normalizeEmptyStrings(array $input): array
    {
        foreach (['cancellation_time', 'employer_rep_date', 'contractor_rep_date', 'employer_rep_name', 'employer_rep_position', 'contractor_rep_name', 'contractor_rep_position', 'additional_notes'] as $k) {
            if (array_key_exists($k, $input) && $input[$k] === '') {
                $input[$k] = null;
            }
        }

        return $input;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function mapSanitized(array $validated): array
    {
        return [
            'customer_name' => $this->sanitizeText((string) $validated['customer_name']),
            'cancellation_date' => $validated['cancellation_date'],
            'cancellation_time' => $validated['cancellation_time'] ?? null,
            'employee_name' => $this->sanitizeText((string) $validated['employee_name']),
            'employee_position' => $this->sanitizeText((string) $validated['employee_position']),
            'company_name' => $this->sanitizeText((string) $validated['company_name']),
            'department_unit' => $this->sanitizeText((string) $validated['department_unit']),
            'receiver_officer_name' => $this->sanitizeText((string) $validated['receiver_officer_name']),
            'receiver_officer_position' => $this->sanitizeText((string) $validated['receiver_officer_position']),
            'disclaimer_company_name' => $this->sanitizeText((string) $validated['disclaimer_company_name']),
            'employer_rep_name' => $this->nullableSanitized($validated['employer_rep_name'] ?? null),
            'employer_rep_position' => $this->nullableSanitized($validated['employer_rep_position'] ?? null),
            'employer_rep_date' => $validated['employer_rep_date'] ?? null,
            'contractor_rep_name' => $this->nullableSanitized($validated['contractor_rep_name'] ?? null),
            'contractor_rep_position' => $this->nullableSanitized($validated['contractor_rep_position'] ?? null),
            'contractor_rep_date' => $validated['contractor_rep_date'] ?? null,
            'additional_notes' => $this->nullableSanitizedMultiline($validated['additional_notes'] ?? null),
        ];
    }

    protected function sanitizeText(string $value): string
    {
        $stripped = strip_tags($value);

        return trim(preg_replace('/\s+/u', ' ', $stripped) ?? '');
    }

    protected function sanitizeMultiline(string $value): string
    {
        $stripped = strip_tags($value);
        $lines = preg_split('/\R/u', $stripped) ?: [];
        $trimmed = array_map(fn ($line) => trim((string) $line), $lines);

        return implode("\n", array_filter($trimmed, fn ($line) => $line !== ''));
    }

    protected function nullableSanitized(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return $this->sanitizeText($value);
    }

    protected function nullableSanitizedMultiline(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $out = $this->sanitizeMultiline($value);

        return $out === '' ? null : $out;
    }
}
