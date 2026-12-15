<?php

namespace App\Services;

use App\Models\EmploymentConfirmation;
use App\Repositories\EmploymentConfirmationRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EmploymentConfirmationService
{
    public function __construct(
        protected EmploymentConfirmationRepository $repository,
    ) {
    }

    public function createForParent(int $parentId, array $input): EmploymentConfirmation
    {
        $data = $this->validateAndSanitize($input);

        return $this->repository->create(array_merge($data, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(EmploymentConfirmation $record, int $parentId, array $input): EmploymentConfirmation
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
        if (array_key_exists('credit_days', $input) && $input['credit_days'] === '') {
            $input['credit_days'] = null;
        }

        $validator = Validator::make($input, [
            'letter_issued_date' => ['required', 'date'],
            'work_start_date' => ['required', 'date'],
            'agency_name' => ['required', 'string', 'max:500'],
            'contract_party_name' => ['required', 'string', 'max:500'],
            'contract_party_address' => ['required', 'string', 'max:5000'],
            'contract_party_phone' => ['nullable', 'string', 'max:100'],
            'contract_party_fax' => ['nullable', 'string', 'max:100'],
            'contract_signatory_name' => ['required', 'string', 'max:255'],
            'employer_representative_name' => ['required', 'string', 'max:255'],
            'billing_submit_detail' => ['nullable', 'string', 'max:500'],
            'billing_place' => ['nullable', 'string', 'max:500'],
            'billing_contact' => ['nullable', 'string', 'max:255'],
            'cheque_collect_detail' => ['nullable', 'string', 'max:500'],
            'cheque_collect_place' => ['nullable', 'string', 'max:500'],
            'cheque_collect_contact' => ['nullable', 'string', 'max:255'],
            'credit_days' => ['nullable', 'integer', 'min:0', 'max:366'],
            'manpower_guards' => ['required', 'integer', 'min:0'],
            'manpower_team_leaders' => ['required', 'integer', 'min:0'],
            'rate_guard_baht_month' => ['required', 'numeric', 'min:0'],
            'rate_leader_baht_month' => ['required', 'numeric', 'min:0'],
            'agency_nature' => ['nullable', 'string', 'max:5000'],
            'duties_summary' => ['nullable', 'string', 'max:5000'],
            'contractor_print_name' => ['nullable', 'string', 'max:255'],
            'employer_print_name' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $this->mapSanitized($validator->validated());
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function mapSanitized(array $validated): array
    {
        return [
            'letter_issued_date' => $validated['letter_issued_date'],
            'work_start_date' => $validated['work_start_date'],
            'agency_name' => $this->sanitizeText((string) $validated['agency_name']),
            'contract_party_name' => $this->sanitizeText((string) $validated['contract_party_name']),
            'contract_party_address' => $this->sanitizeMultiline((string) $validated['contract_party_address']),
            'contract_party_phone' => $this->nullableSanitized($validated['contract_party_phone'] ?? null),
            'contract_party_fax' => $this->nullableSanitized($validated['contract_party_fax'] ?? null),
            'contract_signatory_name' => $this->sanitizeText((string) $validated['contract_signatory_name']),
            'employer_representative_name' => $this->sanitizeText((string) $validated['employer_representative_name']),
            'billing_submit_detail' => $this->nullableSanitized($validated['billing_submit_detail'] ?? null),
            'billing_place' => $this->nullableSanitized($validated['billing_place'] ?? null),
            'billing_contact' => $this->nullableSanitized($validated['billing_contact'] ?? null),
            'cheque_collect_detail' => $this->nullableSanitized($validated['cheque_collect_detail'] ?? null),
            'cheque_collect_place' => $this->nullableSanitized($validated['cheque_collect_place'] ?? null),
            'cheque_collect_contact' => $this->nullableSanitized($validated['cheque_collect_contact'] ?? null),
            'credit_days' => isset($validated['credit_days']) && $validated['credit_days'] !== '' ? (int) $validated['credit_days'] : null,
            'manpower_guards' => (int) $validated['manpower_guards'],
            'manpower_team_leaders' => (int) $validated['manpower_team_leaders'],
            'rate_guard_baht_month' => $validated['rate_guard_baht_month'],
            'rate_leader_baht_month' => $validated['rate_leader_baht_month'],
            'agency_nature' => $this->nullableSanitizedMultiline($validated['agency_nature'] ?? null),
            'duties_summary' => $this->nullableSanitizedMultiline($validated['duties_summary'] ?? null),
            'contractor_print_name' => $this->nullableSanitized($validated['contractor_print_name'] ?? null),
            'employer_print_name' => $this->nullableSanitized($validated['employer_print_name'] ?? null),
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
