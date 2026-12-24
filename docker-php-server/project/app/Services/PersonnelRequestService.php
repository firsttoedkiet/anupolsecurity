<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PersonnelRequestService
{
    private const MAX_LIST_ITEMS = 50;

    /**
     * @return array<string, mixed>
     */
    public function validateAndMapForCreate(array $input): array
    {
        return $this->validateAndMap($input);
    }

    /**
     * @return array<string, mixed>
     */
    public function validateAndMapForUpdate(array $input): array
    {
        return $this->validateAndMap($input);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndMap(array $input): array
    {
        $input['purposes'] = $this->normalizeListInput($input['purposes'] ?? null);
        $input['qualifications'] = $this->normalizeListInput($input['qualifications'] ?? null);
        $input['responsibilities'] = $this->normalizeListInput($input['responsibilities'] ?? null);

        $listRules = [
            'nullable',
            'array',
            'max:' . self::MAX_LIST_ITEMS,
        ];

        $validator = Validator::make($input, array_merge([
            'client_id' => 'nullable|integer|min:1',
            'client_location_id' => 'nullable|integer|min:1',
            'security_employment_contract_id' => 'nullable|integer|min:1',
            'site_survey_info_id' => 'nullable|integer|min:1',
            'shift_info' => 'nullable|string|max:255',
            'document_date' => 'required|date',
            'requester_first_name' => 'required|string|max:255',
            'requester_last_name' => 'required|string|max:255',
            'requester_position' => 'nullable|string|max:255',
            'requester_department' => 'nullable|string|max:500',
            'qty_security_guard_male' => 'nullable|integer|min:0|max:65535',
            'qty_security_guard_female' => 'nullable|integer|min:0|max:65535',
            'required_date' => 'nullable|date',
            'purposes' => $listRules,
            'purposes.*' => 'nullable|string|max:65000',
            'qualifications' => $listRules,
            'qualifications.*' => 'nullable|string|max:65000',
            'responsibilities' => $listRules,
            'responsibilities.*' => 'nullable|string|max:65000',
            'hr_comment' => 'nullable|string|max:65000',
            'director_comment' => 'nullable|string|max:65000',
        ], $this->inlineSignatureRules()));

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $v = $validator->validated();

        return [
            'client_id' => ! empty($v['client_id']) ? (int) $v['client_id'] : null,
            'client_location_id' => ! empty($v['client_location_id']) ? (int) $v['client_location_id'] : null,
            'security_employment_contract_id' => ! empty($v['security_employment_contract_id']) ? (int) $v['security_employment_contract_id'] : null,
            'site_survey_info_id' => ! empty($v['site_survey_info_id']) ? (int) $v['site_survey_info_id'] : null,
            'shift_info' => $this->nullableSanitizedString($v['shift_info'] ?? null, 255),
            'document_date' => $v['document_date'],
            'requester_first_name' => $this->sanitizeText($v['requester_first_name']),
            'requester_last_name' => $this->sanitizeText($v['requester_last_name']),
            'requester_position' => $this->nullableSanitizedString($v['requester_position'] ?? null, 255),
            'requester_department' => $this->nullableSanitizedString($v['requester_department'] ?? null, 500),
            'qty_security_guard_male' => array_key_exists('qty_security_guard_male', $v) && $v['qty_security_guard_male'] !== null
                ? (int) $v['qty_security_guard_male']
                : null,
            'qty_security_guard_female' => array_key_exists('qty_security_guard_female', $v) && $v['qty_security_guard_female'] !== null
                ? (int) $v['qty_security_guard_female']
                : null,
            'required_date' => $v['required_date'] ?? null,
            'purposes' => $this->sanitizeStringList($v['purposes'] ?? []),
            'qualifications' => $this->sanitizeStringList($v['qualifications'] ?? []),
            'responsibilities' => $this->sanitizeStringList($v['responsibilities'] ?? []),
            'hr_comment' => $this->nullableSanitizedMultiline($v['hr_comment'] ?? null),
            'director_comment' => $this->nullableSanitizedMultiline($v['director_comment'] ?? null),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function normalizeListInput(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values($value);
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, string>
     */
    protected function sanitizeStringList(array $items): array
    {
        $out = [];
        foreach (array_slice($items, 0, self::MAX_LIST_ITEMS) as $item) {
            if (! is_string($item) && ! is_numeric($item)) {
                continue;
            }
            $t = $this->nullableSanitizedMultiline((string) $item);
            if ($t !== null) {
                $out[] = mb_substr($t, 0, 65000);
            }
        }

        return array_values($out);
    }

    protected function nullableSanitizedString(mixed $value, int $maxLen): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $t = $this->sanitizeText((string) $value);

        return $t === '' ? null : mb_substr($t, 0, $maxLen);
    }

    protected function nullableSanitizedMultiline(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $t = $this->sanitizeMultiline((string) $value);

        return $t === '' ? null : $t;
    }

    protected function sanitizeMultiline(string $value): string
    {
        $lines = preg_split("/\r\n|\n|\r/", $value) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $t = $this->sanitizeText($line);
            if ($t !== '') {
                $out[] = $t;
            }
        }

        return implode("\n", $out);
    }

    protected function sanitizeText(string $value): string
    {
        $stripped = strip_tags($value);

        return trim(preg_replace('/\s+/u', ' ', $stripped) ?? '');
    }

    /**
     * @return array<string, string>
     */
    protected function inlineSignatureRules(): array
    {
        return [
            'signature_requester' => 'nullable|string|max:750000',
            'signature_hr' => 'nullable|string|max:750000',
            'signature_director' => 'nullable|string|max:750000',
            'signature_clear_requester' => 'nullable|in:0,1',
            'signature_clear_hr' => 'nullable|in:0,1',
            'signature_clear_director' => 'nullable|in:0,1',
        ];
    }
}
