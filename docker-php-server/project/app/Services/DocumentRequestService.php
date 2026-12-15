<?php

namespace App\Services;

use App\Models\DocumentRequest;
use App\Models\DocumentRequestDistributionRow;
use App\Repositories\DocumentRequestRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DocumentRequestService
{
    public function __construct(
        protected DocumentRequestRepository $repository,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function defaultDistributionRows(): array
    {
        $blank = [
            'recipient_name' => '',
            'department' => '',
            'receive_date' => null,
            'return_date' => null,
        ];

        return [$blank, $blank, $blank, $blank, $blank];
    }

    public function createForParent(int $parentId, array $input): DocumentRequest
    {
        [$header, $distributionRows] = $this->validateAndSanitize($input);

        return DB::transaction(function () use ($parentId, $header, $distributionRows) {
            $record = $this->repository->create(array_merge($header, ['parent_id' => $parentId]));
            $this->syncDistributionRows($record, $distributionRows);

            return $record->fresh(['distributionRows']);
        });
    }

    public function updateRecord(DocumentRequest $record, int $parentId, array $input): DocumentRequest
    {
        if ((int) $record->parent_id !== $parentId) {
            abort(404);
        }

        [$header, $distributionRows] = $this->validateAndSanitize($input);

        return DB::transaction(function () use ($record, $header, $distributionRows) {
            $this->repository->update($record, $header);
            $record->refresh();
            $this->syncDistributionRows($record, $distributionRows);

            return $record->fresh(['distributionRows']);
        });
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<array<string, mixed>>}
     */
    protected function validateAndSanitize(array $raw): array
    {
        $b = static function (array $in, string $key): bool {
            $v = $in[$key] ?? false;

            return $v === true || $v === 1 || $v === '1' || $v === 'true' || $v === 'on';
        };

        $input = $raw;
        foreach ([
            'req_new_document', 'req_cancel_document', 'req_uncontrolled_copy',
            'req_change_revision', 'req_controlled_copy', 'req_other',
            'dtype_qm', 'dtype_wi', 'dtype_pm', 'dtype_fm', 'dtype_other',
        ] as $boolKey) {
            $input[$boolKey] = $b($raw, $boolKey);
        }

        if (($input['attachments_has'] ?? '') === '') {
            $input['attachments_has'] = null;
        }

        if (($input['revised_pages_count'] ?? '') === '' || ($input['revised_pages_count'] ?? null) === null) {
            $input['revised_pages_count'] = null;
        } else {
            $input['revised_pages_count'] = (int) $input['revised_pages_count'];
        }

        $validator = Validator::make($input, [
            'request_date' => ['required', 'date'],
            'dar_no' => ['nullable', 'string', 'max:255'],
            'req_other_detail' => ['nullable', 'string', 'max:500'],
            'dtype_other_detail' => ['nullable', 'string', 'max:500'],
            'original_document_name' => ['nullable', 'string', 'max:500'],
            'original_code' => ['nullable', 'string', 'max:255'],
            'original_revision_no' => ['nullable', 'string', 'max:50'],
            'original_effective_date' => ['nullable', 'date'],
            'new_revision_no' => ['nullable', 'string', 'max:50'],
            'new_effective_date' => ['nullable', 'date'],
            'revised_page' => ['nullable', 'string', 'max:255'],
            'revised_pages_count' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'revision_details' => ['nullable', 'string', 'max:15000'],
            'attachments_has' => ['nullable', 'in:yes,no'],
            'attachments_note' => ['nullable', 'string', 'max:15000'],
            'requester_name' => ['nullable', 'string', 'max:255'],
            'reviewer_name' => ['nullable', 'string', 'max:255'],
            'approver_name' => ['nullable', 'string', 'max:255'],
            'distribution_rows' => ['nullable', 'array'],
            'distribution_rows.*.recipient_name' => ['nullable', 'string', 'max:255'],
            'distribution_rows.*.department' => ['nullable', 'string', 'max:255'],
            'distribution_rows.*.receive_date' => ['nullable', 'date'],
            'distribution_rows.*.return_date' => ['nullable', 'date'],
        ]);

        $validator->after(function ($v) use ($input) {
            $hasPurpose = $input['req_new_document']
                || $input['req_cancel_document']
                || $input['req_uncontrolled_copy']
                || $input['req_change_revision']
                || $input['req_controlled_copy']
                || $input['req_other'];
            if (! $hasPurpose) {
                $v->errors()->add('request_purpose', __('dar validation at least one purpose'));
            }

            $hasType = $input['dtype_qm'] || $input['dtype_wi'] || $input['dtype_pm'] || $input['dtype_fm'] || $input['dtype_other'];
            if (! $hasType) {
                $v->errors()->add('document_type', __('dar validation at least one doc type'));
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated();

        $attachmentsHas = null;
        if (($validated['attachments_has'] ?? null) === 'yes') {
            $attachmentsHas = true;
        } elseif (($validated['attachments_has'] ?? null) === 'no') {
            $attachmentsHas = false;
        }

        $header = [
            'request_date' => $validated['request_date'],
            'dar_no' => $this->nullableLine($validated['dar_no'] ?? null),
            'req_new_document' => $input['req_new_document'],
            'req_cancel_document' => $input['req_cancel_document'],
            'req_uncontrolled_copy' => $input['req_uncontrolled_copy'],
            'req_change_revision' => $input['req_change_revision'],
            'req_controlled_copy' => $input['req_controlled_copy'],
            'req_other' => $input['req_other'],
            'req_other_detail' => $this->nullableLine($validated['req_other_detail'] ?? null),
            'dtype_qm' => $input['dtype_qm'],
            'dtype_wi' => $input['dtype_wi'],
            'dtype_pm' => $input['dtype_pm'],
            'dtype_fm' => $input['dtype_fm'],
            'dtype_other' => $input['dtype_other'],
            'dtype_other_detail' => $this->nullableLine($validated['dtype_other_detail'] ?? null),
            'original_document_name' => $this->nullableLine($validated['original_document_name'] ?? null),
            'original_code' => $this->nullableLine($validated['original_code'] ?? null),
            'original_revision_no' => $this->nullableLine($validated['original_revision_no'] ?? null),
            'original_effective_date' => $validated['original_effective_date'] ?? null,
            'new_revision_no' => $this->nullableLine($validated['new_revision_no'] ?? null),
            'new_effective_date' => $validated['new_effective_date'] ?? null,
            'revised_page' => $this->nullableLine($validated['revised_page'] ?? null),
            'revised_pages_count' => isset($validated['revised_pages_count']) && $validated['revised_pages_count'] !== '' && $validated['revised_pages_count'] !== null
                ? (int) $validated['revised_pages_count'] : null,
            'revision_details' => $this->nullableMultiline($validated['revision_details'] ?? null),
            'attachments_has' => $attachmentsHas,
            'attachments_note' => $this->nullableMultiline($validated['attachments_note'] ?? null),
            'requester_name' => $this->nullableLine($validated['requester_name'] ?? null),
            'reviewer_name' => $this->nullableLine($validated['reviewer_name'] ?? null),
            'approver_name' => $this->nullableLine($validated['approver_name'] ?? null),
        ];

        foreach (['dar_no', 'req_other_detail', 'dtype_other_detail', 'original_document_name', 'original_code', 'original_revision_no', 'new_revision_no', 'revised_page'] as $k) {
            if (($header[$k] ?? '') === '') {
                $header[$k] = null;
            }
        }

        $distributionRows = $this->normalizeDistributionRows($validated['distribution_rows'] ?? []);

        return [$header, $distributionRows];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    protected function normalizeDistributionRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $recipient = $this->sanitizeLine((string) ($row['recipient_name'] ?? ''));
            $department = $this->sanitizeLine((string) ($row['department'] ?? ''));
            $receiveDate = $row['receive_date'] ?? null;
            $returnDate = $row['return_date'] ?? null;
            if ($recipient === '' && $department === '' && empty($receiveDate) && empty($returnDate)) {
                continue;
            }
            $out[] = [
                'recipient_name' => $recipient !== '' ? $recipient : null,
                'department' => $department !== '' ? $department : null,
                'receive_date' => $receiveDate ?: null,
                'return_date' => $returnDate ?: null,
            ];
        }

        return $out;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    protected function syncDistributionRows(DocumentRequest $record, array $rows): void
    {
        $record->distributionRows()->delete();
        foreach ($rows as $i => $row) {
            DocumentRequestDistributionRow::query()->create(array_merge($row, [
                'document_request_id' => $record->id,
                'sort_order' => $i,
            ]));
        }
    }

    protected function sanitizeLine(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $stripped = strip_tags($value);

        return trim(preg_replace('/\s+/u', ' ', $stripped) ?? '');
    }

    protected function nullableLine(?string $value): ?string
    {
        $v = $this->sanitizeLine($value ?? '');

        return $v === '' ? null : $v;
    }

    protected function nullableMultiline(?string $value): ?string
    {
        if ($value === null || trim(strip_tags($value)) === '') {
            return null;
        }

        return trim(strip_tags($value));
    }
}
