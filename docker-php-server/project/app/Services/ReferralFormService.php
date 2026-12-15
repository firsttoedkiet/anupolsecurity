<?php

namespace App\Services;

use App\Models\ReferralForm;
use App\Models\User;
use App\Repositories\ReferralFormRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidatorInstance;

class ReferralFormService
{
    public function __construct(
        protected ReferralFormRepository $repository
    ) {
    }

    public function findForParent(int $id, int $parentId): ?ReferralForm
    {
        return $this->repository->findForParent($id, $parentId);
    }

    /**
     * @return LengthAwarePaginator<int, ReferralForm>
     */
    public function paginateForIndex(int $parentId): LengthAwarePaginator
    {
        return $this->repository->paginateForParent($parentId);
    }

    /**
     * รายชื่อลูกค้า (บริษัท) สำหรับฟิลด์เรียน — สอดคล้องกับรายงานอื่น (user type client)
     *
     * @return Collection<int|string, string>
     */
    public function getRecipientClientOptionsForParent(int $parentId): Collection
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->prepend(__('Select'), '');
    }

    /**
     * รายชื่อผู้ใช้ประเภทรปภ. สำหรับเลือกในแถวพนักงาน (สอดคล้อง validation ของ employees.*.employee_user_id)
     *
     * @return Collection<int|string, string>
     */
    public function getSecurityGuardUserOptionsForParent(int $parentId): Collection
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->whereRaw('LOWER(REPLACE(TRIM(type), "_", " ")) = ?', ['security guard'])
            ->orderBy('name')
            ->pluck('name', 'id')
            ->prepend(__('Select'), '');
    }

    /**
     * รายชื่อผู้ใช้ภายใต้ parent สำหรับเลือกผู้ติดต่อ (เหมือนรายการผู้ใช้ในโมดูลอื่น เช่นใบลาออก)
     *
     * @return Collection<int|string, string>
     */
    public function getContactPickerUserOptionsForParent(int $parentId): Collection
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->prepend(__('Select'), '');
    }

    /**
     * ชื่อและเบอร์โทรจากผู้ใช้สำหรับเติมแถวผู้ติดต่อ
     *
     * @return array{contact_name: string, contact_phone: string}|null
     */
    public function contactUserDetailsForPicker(int $userId, int $parentId): ?array
    {
        $user = User::query()->where('parent_id', $parentId)->find($userId);
        if ($user === null) {
            return null;
        }

        return [
            'contact_name' => trim((string) ($user->name ?? '')),
            'contact_phone' => trim((string) ($user->phone_number ?? '')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateStore(array $data, int $parentId): ValidatorInstance
    {
        return $this->makeReferralFormValidator($data, $parentId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateUpdate(array $data, int $parentId): ValidatorInstance
    {
        return $this->makeReferralFormValidator($data, $parentId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function makeReferralFormValidator(array $data, int $parentId): ValidatorInstance
    {
        $data = $this->prepareEmployeePayload($data, $parentId);
        $attachmentIntegrityErrors = $this->attachmentIntegrityErrors($data['attachments'] ?? []);
        $data = $this->normalizeAttachmentsInput($data);
        $expandedContacts = $this->expandContactsFromRequest($data['contacts'] ?? []);
        $contactIntegrityErrors = $this->contactIntegrityErrorsExpanded($expandedContacts);
        $data['contacts'] = $this->filterCompleteContacts($expandedContacts);
        $validator = Validator::make($data, $this->mergedRules($parentId));
        if ($attachmentIntegrityErrors !== [] || $contactIntegrityErrors !== []) {
            $validator->after(function (ValidatorInstance $v) use ($attachmentIntegrityErrors, $contactIntegrityErrors): void {
                foreach ($attachmentIntegrityErrors as $msg) {
                    $v->errors()->add('attachments', $msg);
                }
                foreach ($contactIntegrityErrors as $msg) {
                    $v->errors()->add('contacts', $msg);
                }
            });
        }

        return $validator;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepareEmployeePayload(array $data, int $parentId): array
    {
        $filtered = $this->filterEmployeeRows($data['employees'] ?? []);
        $data['employees'] = $filtered;

        if (array_key_exists('recipient_client_user_id', $data)) {
            if ($data['recipient_client_user_id'] === '' || $data['recipient_client_user_id'] === null) {
                $data['recipient_client_user_id'] = null;
            } else {
                $data['recipient_client_user_id'] = (int) $data['recipient_client_user_id'];
            }
        }

        return $data;
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function filterEmployeeRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['full_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $uid = $row['employee_user_id'] ?? null;
            if ($uid === '' || $uid === null) {
                $uid = null;
            } else {
                $uid = (int) $uid;
            }
            $out[] = [
                'employee_user_id' => $uid,
                'full_name' => $name,
                'position' => isset($row['position']) ? trim((string) $row['position']) : null,
                'remark' => isset($row['remark']) ? trim((string) $row['remark']) : null,
                'phone' => isset($row['phone']) ? trim((string) $row['phone']) : null,
            ];
        }

        return array_values($out);
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return list<string>
     */
    protected function attachmentIntegrityErrors(array $rows): array
    {
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['item_name'] ?? ''));
            $qty = trim((string) ($row['quantity'] ?? ''));
            $unit = trim((string) ($row['unit'] ?? ''));
            $filled = ($name !== '' ? 1 : 0) + ($qty !== '' ? 1 : 0) + ($unit !== '' ? 1 : 0);
            if ($filled > 0 && $filled < 3) {
                return [__('กรุณากรอกชื่อรายการ จำนวน และหน่วยให้ครบในแต่ละแถวที่กรอก')];
            }
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeAttachmentsInput(array $data): array
    {
        $raw = $data['attachments'] ?? [];
        if (! is_array($raw)) {
            $data['attachments'] = [];

            return $data;
        }
        $out = [];
        foreach ($raw as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['item_name'] ?? ''));
            $qty = trim((string) ($row['quantity'] ?? ''));
            $unit = trim((string) ($row['unit'] ?? ''));
            if ($name === '' && $qty === '' && $unit === '') {
                continue;
            }
            if ($name !== '' && $qty !== '' && $unit !== '') {
                $out[] = [
                    'item_name' => $name,
                    'quantity' => $qty,
                    'unit' => $unit,
                ];
            }
        }
        $data['attachments'] = array_values($out);

        return $data;
    }

    /**
     * @param  array<int, array{item_name: string, quantity: string, unit: string}>  $rows
     */
    protected function legacyAttachmentDescriptionFromRows(array $rows): ?string
    {
        if ($rows === []) {
            return null;
        }
        $lines = [];
        foreach ($rows as $i => $row) {
            $n = $i + 1;
            $lines[] = $n . '.' . $row['item_name'] . ' ' . __('จำนวน') . ' ' . $row['quantity'] . ' ' . $row['unit'];
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, array{item_name: string, quantity: string, unit: string}>  $rows
     */
    protected function syncAttachments(ReferralForm $form, array $rows): void
    {
        $form->attachments()->delete();
        foreach ($rows as $idx => $row) {
            $form->attachments()->create([
                'line_no' => $idx,
                'item_name' => $row['item_name'],
                'quantity' => $row['quantity'],
                'unit' => $row['unit'],
            ]);
        }
        $legacy = $this->legacyAttachmentDescriptionFromRows($rows);
        $form->attachment_description = $legacy;
        $form->save();
    }

    /**
     * @param  array<int, array{item_name: string, quantity: string, unit: string}>  $rows
     * @return array<int, array{item_name: string, quantity: string, unit: string}>
     */
    protected function sanitizeAttachmentRows(array $rows): array
    {
        foreach ($rows as $i => $row) {
            foreach (['item_name', 'quantity', 'unit'] as $k) {
                if (isset($row[$k]) && is_string($row[$k])) {
                    $rows[$i][$k] = strip_tags(trim($row[$k]));
                }
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array<int, array{contact_name: string, contact_phone: string, contact_user_id: int|null}>
     */
    protected function expandContactsFromRequest(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['contact_name'] ?? ''));
            $phone = trim((string) ($row['contact_phone'] ?? ''));
            if ($name === '' && $phone === '') {
                continue;
            }
            $cuid = $row['contact_user_id'] ?? null;
            if ($cuid === '' || $cuid === null) {
                $cuid = null;
            } else {
                $cuid = (int) $cuid;
            }
            $out[] = [
                'contact_name' => $name,
                'contact_phone' => $phone,
                'contact_user_id' => $cuid,
            ];
        }

        return $out;
    }

    /**
     * @param  array<int, array{contact_name: string, contact_phone: string, contact_user_id?: int|null}>  $expanded
     * @return list<string>
     */
    protected function contactIntegrityErrorsExpanded(array $expanded): array
    {
        foreach ($expanded as $row) {
            $name = trim((string) ($row['contact_name'] ?? ''));
            $phone = trim((string) ($row['contact_phone'] ?? ''));
            $hasName = $name !== '';
            $hasPhone = $phone !== '';
            if ($hasName !== $hasPhone) {
                return [__('กรุณากรอกชื่อและเบอร์โทรให้ครบในแต่ละแถวผู้ติดต่อที่กรอก')];
            }
        }

        return [];
    }

    /**
     * @param  array<int, array{contact_name: string, contact_phone: string, contact_user_id?: int|null}>  $expanded
     * @return array<int, array{contact_name: string, contact_phone: string, contact_user_id?: int|null}>
     */
    protected function filterCompleteContacts(array $expanded): array
    {
        return array_values(array_filter(
            $expanded,
            fn (array $r): bool => trim((string) ($r['contact_name'] ?? '')) !== ''
                && trim((string) ($r['contact_phone'] ?? '')) !== ''
        ));
    }

    /**
     * @param  array<int, array{contact_name: string, contact_phone: string}>  $rows
     */
    protected function syncContacts(ReferralForm $form, array $rows): void
    {
        $form->contacts()->delete();
        foreach ($rows as $idx => $row) {
            $form->contacts()->create([
                'line_no' => $idx,
                'contact_name' => $row['contact_name'],
                'contact_phone' => $row['contact_phone'],
            ]);
        }
    }

    /**
     * @param  array<int, array{contact_name: string, contact_phone: string}>  $rows
     * @return array<int, array{contact_name: string, contact_phone: string}>
     */
    protected function sanitizeContactRows(array $rows): array
    {
        foreach ($rows as $i => $row) {
            foreach (['contact_name', 'contact_phone'] as $k) {
                if (isset($row[$k]) && is_string($row[$k])) {
                    $rows[$i][$k] = strip_tags(trim($row[$k]));
                }
            }
            unset($rows[$i]['contact_user_id']);
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    protected function mergedRules(int $parentId): array
    {
        return array_merge($this->headerRules($parentId), [
            'attachments' => 'nullable|array',
            'attachments.*.item_name' => 'required|string|max:500',
            'attachments.*.quantity' => 'required|string|max:50',
            'attachments.*.unit' => 'required|string|max:50',
            'contacts' => 'nullable|array',
            'contacts.*.contact_name' => 'required|string|max:255',
            'contacts.*.contact_phone' => 'required|string|max:100',
            'contacts.*.contact_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($q) use ($parentId) {
                    $q->where('parent_id', $parentId);
                }),
            ],
            'employees' => 'required|array|min:1',
            'employees.*.full_name' => 'required|string|max:255',
            'employees.*.position' => 'nullable|string|max:255',
            'employees.*.remark' => 'nullable|string|max:500',
            'employees.*.phone' => 'nullable|string|max:100',
            'employees.*.employee_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($q) use ($parentId) {
                    $q->where('parent_id', $parentId)
                        ->whereRaw('LOWER(REPLACE(TRIM(type), "_", " ")) = ?', ['security guard']);
                }),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function headerRules(int $parentId): array
    {
        return [
            'document_date' => 'required|date',
            'subject_line' => 'required|string|max:500',
            'recipient_client_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($q) use ($parentId) {
                    $q->where('parent_id', $parentId)->where('type', 'client');
                }),
            ],
            'body_letter' => 'required|string|max:10000',
            'signatory_name' => 'nullable|string|max:255',
            'signatory_position' => 'nullable|string|max:255',
            'effective_date' => 'nullable|date',
            'notes' => 'nullable|string|max:5000',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated, int $parentId, int $userId): ReferralForm
    {
        $employees = $validated['employees'];
        $attachments = $validated['attachments'] ?? [];
        $contacts = $validated['contacts'] ?? [];
        $header = Arr::except($validated, ['employees', 'attachments', 'contacts']);
        $this->syncRecipientFromClient($header, $parentId);
        $header = $this->sanitizeHeader($header);
        $header = $this->normalizeOptionalDates($header);
        $employees = $this->sanitizeEmployeeRows($employees);
        $attachments = $this->sanitizeAttachmentRows($attachments);
        $contacts = $this->sanitizeContactRows($contacts);

        $form = new ReferralForm();
        $form->fill($header);
        $form->document_no = ReferralForm::generateDocumentNo($parentId);
        $form->parent_id = $parentId;
        $form->created_by = $userId;
        $form->save();

        $this->syncEmployees($form, $employees);
        $this->syncAttachments($form, $attachments);
        $this->syncContacts($form, $contacts);

        return $form->fresh(['employees', 'recipientClient', 'attachments', 'contacts']);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(ReferralForm $form, array $validated): ReferralForm
    {
        $employees = $validated['employees'];
        $attachments = $validated['attachments'] ?? [];
        $contacts = $validated['contacts'] ?? [];
        $header = Arr::except($validated, ['employees', 'attachments', 'contacts']);
        $this->syncRecipientFromClient($header, (int) $form->parent_id);
        $header = $this->sanitizeHeader($header);
        $header = $this->normalizeOptionalDates($header);
        $employees = $this->sanitizeEmployeeRows($employees);
        $attachments = $this->sanitizeAttachmentRows($attachments);
        $contacts = $this->sanitizeContactRows($contacts);

        $form->fill($header);
        $form->save();

        $this->syncEmployees($form, $employees);
        $this->syncAttachments($form, $attachments);
        $this->syncContacts($form, $contacts);

        return $form->fresh(['employees', 'recipientClient', 'attachments', 'contacts']);
    }

    /**
     * @param  array<string, mixed>  $header
     */
    protected function syncRecipientFromClient(array &$header, int $parentId): void
    {
        $uid = $header['recipient_client_user_id'] ?? null;
        if ($uid === null || $uid === '') {
            $header['recipient_client_user_id'] = null;
            $header['recipient_line'] = '';
            $header['roster_org_title'] = '';

            return;
        }
        $uid = (int) $uid;
        $header['recipient_client_user_id'] = $uid;
        $client = User::query()
            ->where('id', $uid)
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->first();
        $header['recipient_line'] = $client ? trim((string) $client->name) : '';
        $header['roster_org_title'] = $header['recipient_line'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function syncEmployees(ReferralForm $form, array $rows): void
    {
        $form->employees()->delete();
        foreach ($rows as $idx => $row) {
            $form->employees()->create([
                'line_no' => $idx,
                'employee_user_id' => $row['employee_user_id'] ?? null,
                'full_name' => $row['full_name'],
                'position' => $row['position'] ?? null,
                'remark' => $row['remark'] ?? null,
                'phone' => $row['phone'] ?? null,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function sanitizeHeader(array $data): array
    {
        foreach ([
            'subject_line', 'recipient_line', 'body_letter',
            'signatory_name', 'signatory_position', 'roster_org_title',
            'notes',
        ] as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $data[$key] = strip_tags(trim($data[$key]));
            }
        }

        return $data;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    protected function sanitizeEmployeeRows(array $rows): array
    {
        foreach ($rows as $i => $row) {
            foreach (['full_name', 'position', 'remark', 'phone'] as $k) {
                if (isset($row[$k]) && is_string($row[$k])) {
                    $rows[$i][$k] = strip_tags(trim($row[$k]));
                }
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeOptionalDates(array $data): array
    {
        if (array_key_exists('effective_date', $data) && $data['effective_date'] === '') {
            $data['effective_date'] = null;
        }

        return $data;
    }
}
