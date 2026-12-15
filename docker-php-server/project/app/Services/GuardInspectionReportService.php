<?php

namespace App\Services;

use App\Models\GuardInspectionReport;
use App\Models\User;
use App\Repositories\GuardInspectionReportRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GuardInspectionReportService
{
    public function __construct(
        protected GuardInspectionReportRepository $repository,
        protected GuardInspectionReportSignatureService $signatureService,
        protected GuardInspectionReportRowAttachmentService $rowAttachmentService,
    ) {
    }

    /**
     * รายการผู้ใช้ (User) และ รปภ. สำหรับเลือกเจ้าหน้าที่ฝ่ายปฏิบัติการ — สอดคล้องการแสดงใน user.index / guard.index
     *
     * @return array{operationsOfficerStaff: \Illuminate\Support\Collection, operationsOfficerGuards: \Illuminate\Support\Collection}
     */
    public function getOperationsOfficerOptionsForParent(int $parentId): array
    {
        $operationsOfficerStaff = User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', ['client', 'security guard'])
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        $operationsOfficerGuards = User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'security guard')
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        return [
            'operationsOfficerStaff' => $operationsOfficerStaff,
            'operationsOfficerGuards' => $operationsOfficerGuards,
        ];
    }

    /**
     * รายการหน่วยงาน — ลูกค้า (users.type = client) เช่นเดียวกับ ClientController@index
     *
     * @return \Illuminate\Support\Collection<int, string>
     */
    public function getClientOptionsForParent(int $parentId)
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    public function createReport(int $parentId, array $input, Request $request): GuardInspectionReport
    {
        $data = $this->validateAndSanitize($input, $request);
        [$rows, $formRowIndices] = $this->normalizeRows($input['rows'] ?? [], $request);
        $this->assertHasAtLeastOneRow($rows);

        $report = $this->repository->create([
            'parent_id' => $parentId,
            'operations_officer_user_id' => $data['operations_officer_user_id'],
            'client_id' => $data['client_id'],
            'operations_officer' => $data['operations_officer'],
            'area' => $data['area'],
            'inspection_date' => $data['inspection_date'],
        ]);

        $this->syncRows($report, $rows);
        $this->signatureService->syncSignatures($report->fresh(), $request, $formRowIndices, null);
        $this->rowAttachmentService->syncRowAttachments($report->fresh(), $request, $formRowIndices, null);

        return $report->fresh()->load(['rows', 'operationsOfficer', 'client']);
    }

    public function updateReport(GuardInspectionReport $report, array $input, Request $request): GuardInspectionReport
    {
        $data = $this->validateAndSanitize($input, $request);
        [$rows, $formRowIndices] = $this->normalizeRows($input['rows'] ?? [], $request);
        $this->assertHasAtLeastOneRow($rows);

        $pathsBefore = $this->signatureService->flattenPathsFromReport($report->load('rows'));
        $attachmentPathsBefore = $this->rowAttachmentService->flattenPathsFromReport($report);
        $previousPathsByRowIndex = [];
        $previousAttachmentPathsByRowIndex = [];
        foreach ($report->rows()->orderBy('sort_order')->get()->values() as $idx => $oldRow) {
            $previousPathsByRowIndex[$idx] = $oldRow->guard_signature_paths;
            $previousAttachmentPathsByRowIndex[$idx] = $oldRow->attachment_path;
        }

        $this->repository->update($report, [
            'operations_officer_user_id' => $data['operations_officer_user_id'],
            'client_id' => $data['client_id'],
            'operations_officer' => $data['operations_officer'],
            'area' => $data['area'],
            'inspection_date' => $data['inspection_date'],
        ]);

        $report->rows()->delete();
        $this->syncRows($report->fresh(), $rows);
        $this->signatureService->syncSignatures($report->fresh(), $request, $formRowIndices, $previousPathsByRowIndex);
        $this->rowAttachmentService->syncRowAttachments($report->fresh(), $request, $formRowIndices, $previousAttachmentPathsByRowIndex);

        $pathsAfter = $this->signatureService->flattenPathsFromReport($report->fresh()->load('rows'));
        $this->signatureService->deletePathsRemovedAfterUpdate($pathsBefore, $pathsAfter);
        $attachmentPathsAfter = $this->rowAttachmentService->flattenPathsFromReport($report->fresh()->load('rows'));
        $this->rowAttachmentService->deletePathsRemovedAfterUpdate($attachmentPathsBefore, $attachmentPathsAfter);

        return $report->fresh()->load(['rows', 'operationsOfficer', 'client']);
    }

    /**
     * @param  array<int, array<string, string|null>>  $rows
     */
    protected function syncRows(GuardInspectionReport $report, array $rows): void
    {
        foreach ($rows as $i => $row) {
            $report->rows()->create([
                'sort_order' => $i + 1,
                'unit_name' => $row['unit_name'] ?? null,
                'time_in' => $row['time_in'] ?? null,
                'time_out' => $row['time_out'] ?? null,
                'guard_names' => $row['guard_names'] ?? null,
                'check_hair' => $row['check_hair'] ?? null,
                'check_uniform' => $row['check_uniform'] ?? null,
                'check_unit_equipment' => $row['check_unit_equipment'] ?? null,
                'check_duties' => $row['check_duties'] ?? null,
                'guard_signature_paths' => null,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawRows
     * @return array{0: array<int, array<string, string|null>>, 1: array<int, int>}
     */
    protected function normalizeRows(array $rawRows, Request $request): array
    {
        $out = [];
        $formIndices = [];
        foreach ($rawRows as $formIdx => $row) {
            if (!is_array($row)) {
                continue;
            }
            $formIdxInt = (int) $formIdx;
            $hasAttachment = $request->hasFile('rows.'.$formIdxInt.'.attachment');
            $sanitized = [
                'unit_name' => $this->sanitizeNullableString($row['unit_name'] ?? null, 500),
                'time_in' => $this->sanitizeNullableString($row['time_in'] ?? null, 64),
                'time_out' => $this->sanitizeNullableString($row['time_out'] ?? null, 64),
                'guard_names' => $this->sanitizeNullableString($row['guard_names'] ?? null, 5000),
                'check_hair' => $this->sanitizeNullableString($row['check_hair'] ?? null, 255),
                'check_uniform' => $this->sanitizeNullableString($row['check_uniform'] ?? null, 255),
                'check_unit_equipment' => $this->sanitizeNullableString($row['check_unit_equipment'] ?? null, 255),
                'check_duties' => $this->sanitizeNullableString($row['check_duties'] ?? null, 255),
            ];
            if ($this->rowIsEmpty($sanitized, $hasAttachment)) {
                continue;
            }
            $out[] = $sanitized;
            $formIndices[] = $formIdxInt;
        }

        return [$out, $formIndices];
    }

    /**
     * @param  array<string, string|null>  $row
     */
    protected function rowIsEmpty(array $row, bool $hasAttachment = false): bool
    {
        if ($hasAttachment) {
            return false;
        }
        foreach ($row as $v) {
            if ($v !== null && $v !== '') {
                return false;
            }
        }

        return true;
    }

    protected function sanitizeNullableString(?string $value, int $maxLen): ?string
    {
        if ($value === null) {
            return null;
        }
        $t = trim(strip_tags($value));
        if ($t === '') {
            return null;
        }

        return mb_substr($t, 0, $maxLen);
    }

    /**
     * @param  array<int, array<string, string|null>>  $rows
     */
    protected function assertHasAtLeastOneRow(array $rows): void
    {
        if ($rows === []) {
            throw ValidationException::withMessages([
                'rows' => [__('กรุณากรอกรายการอย่างน้อย 1 แถว')],
            ]);
        }
    }

    /**
     * @return array{operations_officer_user_id: int, client_id: int, operations_officer: string, area: string, inspection_date: string}
     */
    protected function validateAndSanitize(array $input, Request $request): array
    {
        $parentId = (int) parentId();

        $validator = Validator::make($input, [
            'operations_officer_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($parentId) {
                    $query->where('parent_id', $parentId)
                        ->where(function ($q) {
                            $q->where('type', 'security guard')
                                ->orWhereNotIn('type', ['client', 'security guard']);
                        });
                }),
            ],
            'client_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($parentId) {
                    $query->where('parent_id', $parentId)->where('type', 'client');
                }),
            ],
            'inspection_date' => 'required|date',
            'rows' => 'nullable|array',
            'rows.*.unit_name' => 'nullable|string|max:500',
            'rows.*.time_in' => 'nullable|string|max:64',
            'rows.*.time_out' => 'nullable|string|max:64',
            'rows.*.guard_names' => 'nullable|string|max:5000',
            'rows.*.check_hair' => 'nullable|string|max:255',
            'rows.*.check_uniform' => 'nullable|string|max:255',
            'rows.*.check_unit_equipment' => 'nullable|string|max:255',
            'rows.*.check_duties' => 'nullable|string|max:255',
            'rows.*.remove_attachment' => 'nullable|boolean',
        ]);

        $validator->after(function (\Illuminate\Validation\Validator $v) use ($request) {
            $rows = $request->input('rows', []);
            if (!is_array($rows)) {
                return;
            }
            foreach ($rows as $idx => $_row) {
                $key = 'rows.'.$idx.'.attachment';
                if (!$request->hasFile($key)) {
                    continue;
                }
                $file = $request->file($key);
                if (!$file || !$file->isValid()) {
                    $v->errors()->add('rows', __('ไฟล์แนบไม่ถูกต้อง'));

                    continue;
                }
                $ext = strtolower($file->getClientOriginalExtension() ?: '');
                $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
                if ($ext === '' || !in_array($ext, $allowed, true)) {
                    $v->errors()->add('rows', __('รูปแบบไฟล์ไม่ถูกต้อง (รองรับ JPG, PNG, PDF)'));
                }
                $maxBytes = 5120 * 1024;
                if ($file->getSize() !== false && $file->getSize() > $maxBytes) {
                    $v->errors()->add('rows', __('ขนาดไฟล์แนบต้องไม่เกิน :max KB', ['max' => 5120]));
                }
            }
        });

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }

        $validated = $validator->validated();

        $officer = User::query()
            ->where('id', (int) $validated['operations_officer_user_id'])
            ->where('parent_id', $parentId)
            ->firstOrFail();

        $officerName = trim(strip_tags((string) $officer->name));

        $clientUser = User::query()
            ->where('id', (int) $validated['client_id'])
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->firstOrFail();

        $departmentName = trim(strip_tags((string) $clientUser->name));

        return [
            'operations_officer_user_id' => (int) $officer->id,
            'client_id' => (int) $clientUser->id,
            'operations_officer' => $officerName,
            'area' => $departmentName,
            'inspection_date' => $validated['inspection_date'],
        ];
    }
}
