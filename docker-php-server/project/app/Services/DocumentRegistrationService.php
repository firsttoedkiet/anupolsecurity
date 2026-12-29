<?php

namespace App\Services;

use App\Models\DocumentRegistration;
use App\Support\DocumentTypeCatalog;
use App\Repositories\DocumentRegistrationRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DocumentRegistrationService
{
    public function __construct(
        protected DocumentRegistrationRepository $repository,
    ) {
    }

    public function createForParent(int $parentId, array $input): DocumentRegistration
    {
        $data = $this->validateAndSanitize($input);

        return $this->repository->create(array_merge($data, [
            'parent_id' => $parentId,
        ]));
    }

    public function updateForParent(DocumentRegistration $documentRegistration, int $parentId, array $input): DocumentRegistration
    {
        $data = $this->validateAndSanitize($input, $documentRegistration->document_type);
        $this->repository->update($documentRegistration, $data);

        return $documentRegistration->fresh();
    }

    /**
     * รองรับทั้ง `document_type` ตัวเดียว (ลิงก์เดิม) และ `document_type[]` หลายค่า
     *
     * @param  array<string, mixed>  $input
     * @return list<string>
     */
    public function validatedPrintDocumentTypes(array $input): array
    {
        $types = $this->normalizeDocumentTypesInput($input['document_type'] ?? null);

        $validator = Validator::make(['document_type' => $types], [
            'document_type' => ['required', 'array', 'min:1'],
            'document_type.*' => ['string', Rule::in(DocumentRegistration::allowedTypes())],
        ], [
            'document_type.required' => __('document registration print types required'),
            'document_type.min' => __('document registration print types required'),
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $unique = array_values(array_unique($validator->validated()['document_type']));

        return $unique;
    }

    /**
     * @return list<string>
     */
    protected function normalizeDocumentTypesInput(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        if (is_string($raw)) {
            return [$raw];
        }
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $v) {
            if ($v !== null && $v !== '') {
                $out[] = (string) $v;
            }
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndSanitize(array $input, ?string $currentType = null): array
    {
        $allowed = implode(',', array_keys(DocumentTypeCatalog::withCurrent($currentType)));

        $validator = Validator::make($input, [
            'document_type' => 'required|string|in:' . $allowed,
            'other_type_label' => 'nullable|string|max:255',
            'document_code' => 'nullable|string|max:255',
            'title' => 'required|string|max:2000',
            'revision_no' => 'nullable|string|max:64',
            'revision_date' => 'nullable|date',
            'effective_date' => 'nullable|date',
        ]);

        $validator->after(function ($v) use ($input): void {
            $type = $input['document_type'] ?? null;
            if ($type === DocumentRegistration::TYPE_OTHER) {
                $label = isset($input['other_type_label']) ? trim((string) $input['other_type_label']) : '';
                if ($label === '') {
                    $v->errors()->add('other_type_label', __('document registration other type required'));
                }
            }
            $title = $this->sanitizeText((string) ($input['title'] ?? ''));
            if ($title === '') {
                $v->errors()->add('title', __('validation.required', ['attribute' => __('document registration field title')]));
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated();

        return $this->mapSanitized($validated);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function mapSanitized(array $validated): array
    {
        $out = [
            'document_type' => $validated['document_type'],
            'other_type_label' => null,
            'document_code' => isset($validated['document_code']) ? $this->sanitizeText((string) $validated['document_code']) : null,
            'title' => $this->sanitizeText((string) $validated['title']),
            'revision_no' => isset($validated['revision_no']) && $validated['revision_no'] !== ''
                ? $this->sanitizeText((string) $validated['revision_no'])
                : null,
            'revision_date' => $validated['revision_date'] ?? null,
            'effective_date' => $validated['effective_date'] ?? null,
        ];

        if ($out['document_type'] === DocumentRegistration::TYPE_OTHER) {
            $out['other_type_label'] = $this->sanitizeText((string) ($validated['other_type_label'] ?? ''));
        }

        if ($out['document_code'] === '') {
            $out['document_code'] = null;
        }

        return $out;
    }

    protected function sanitizeText(string $value): string
    {
        $stripped = strip_tags($value);

        return trim(preg_replace('/\s+/u', ' ', $stripped) ?? '');
    }
}
