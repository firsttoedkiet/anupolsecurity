<?php

namespace App\Services;

use App\Models\AbnormalIncidentReport;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AbnormalIncidentReportService
{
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
        $titleKeys = array_keys(AbnormalIncidentReport::reporterTitleLabels());

        $validator = Validator::make($input, array_merge([
            'report_date' => 'required|date',
            'recipient' => 'nullable|string|max:500',
            'reporter_title' => ['required', 'string', Rule::in($titleKeys)],
            'reporter_name' => 'required|string|max:255',
            'department' => 'nullable|string|max:500',
            'building_area' => 'required|string|max:500',
            'incident_date' => 'required|date',
            'incident_time' => 'required|string|max:32',
            'incident_location' => 'required|string|max:500',
            'incident_details' => 'required|string|max:65000',
            'attachments_description' => 'nullable|string|max:65000',
            'damage_info' => 'nullable|string|max:65000',
            'preliminary_action' => 'nullable|string|max:65000',
            'future_action' => 'nullable|string|max:65000',
        ], $this->inlineSignatureRules()));

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $v = $validator->validated();

        $department = $this->sanitizeText((string) ($v['department'] ?? ''));
        if ($department === '') {
            $department = 'หน่วยงานรักษาความปลอดภัย';
        }

        $mapped = [
            'report_date' => $v['report_date'],
            'recipient' => $this->nullableSanitizedString($v['recipient'] ?? null, 500),
            'reporter_title' => $v['reporter_title'],
            'reporter_name' => $this->sanitizeText($v['reporter_name']),
            'department' => $department,
            'building_area' => $this->sanitizeText($v['building_area']),
            'incident_date' => $v['incident_date'],
            'incident_time' => $this->sanitizeText($v['incident_time']),
            'incident_location' => $this->sanitizeText($v['incident_location']),
            'incident_details' => $this->sanitizeMultiline($v['incident_details']),
            'attachments_description' => $this->nullableSanitizedMultiline($v['attachments_description'] ?? null),
            'damage_info' => $this->nullableSanitizedMultiline($v['damage_info'] ?? null),
            'preliminary_action' => $this->nullableSanitizedMultiline($v['preliminary_action'] ?? null),
            'future_action' => $this->nullableSanitizedMultiline($v['future_action'] ?? null),
        ];

        return $mapped;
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
            'signature_reporter' => 'nullable|string|max:750000',
            'signature_supervisor' => 'nullable|string|max:750000',
            'signature_security_admin' => 'nullable|string|max:750000',
            'signature_management' => 'nullable|string|max:750000',
            'signature_clear_reporter' => 'nullable|in:0,1',
            'signature_clear_supervisor' => 'nullable|in:0,1',
            'signature_clear_security_admin' => 'nullable|in:0,1',
            'signature_clear_management' => 'nullable|in:0,1',
        ];
    }
}
