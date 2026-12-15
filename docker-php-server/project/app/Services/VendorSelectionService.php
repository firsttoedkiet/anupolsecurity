<?php

namespace App\Services;

use App\Models\VendorSelection;
use App\Repositories\VendorSelectionRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;

class VendorSelectionService
{
    public function __construct(
        protected VendorSelectionRepository $repository
    ) {
    }

    public function findForParent(int $id, int $parentId): ?VendorSelection
    {
        return $this->repository->findForParent($id, $parentId);
    }

    /**
     * @return LengthAwarePaginator<int, VendorSelection>
     */
    public function paginateForIndex(int $parentId): LengthAwarePaginator
    {
        return $this->repository->paginateForParent($parentId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateStore(array $data): ValidatorInstance
    {
        return $this->makeValidator($this->preparePayload($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateUpdate(array $data): ValidatorInstance
    {
        return $this->makeValidator($this->preparePayload($data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function preparePayload(array $data): array
    {
        $data['contacts'] = $this->normalizeContacts($data['contacts'] ?? []);
        $data['evaluations'] = $this->normalizeEvaluations($data['evaluations'] ?? []);
        $bools = ['attach_certification', 'attach_vat', 'attach_id_card', 'attach_other'];
        foreach ($bools as $k) {
            $data[$k] = ! empty($data[$k] ?? false);
        }
        if (empty($data['attach_other'])) {
            $data['attach_other_specify'] = null;
        }
        $sr = $data['selection_result'] ?? null;
        if ($sr === '' || $sr === null) {
            $data['selection_result'] = null;
        } elseif (! in_array($sr, ['pass', 'fail'], true)) {
            $data['selection_result'] = null;
        }

        return $data;
    }

    /**
     * @param  array<int|string, mixed>  $rows
     * @return array<int, array{contact_name: string, department: string, phone: string, email: string}>
     */
    public function normalizeContacts(array $rows): array
    {
        $out = [];
        for ($i = 0; $i < VendorSelection::CONTACT_ROW_COUNT; $i++) {
            $row = isset($rows[$i]) && is_array($rows[$i]) ? $rows[$i] : [];
            $out[] = [
                'contact_name' => isset($row['contact_name']) ? $this->strip((string) $row['contact_name']) : '',
                'department' => isset($row['department']) ? $this->strip((string) $row['department']) : '',
                'phone' => isset($row['phone']) ? $this->strip((string) $row['phone']) : '',
                'email' => isset($row['email']) ? trim((string) $row['email']) : '',
            ];
        }

        return $out;
    }

    /**
     * @param  array<int|string, mixed>  $rows
     * @return array<int, array{result: string, remarks: string}>
     */
    public function normalizeEvaluations(array $rows): array
    {
        $out = [];
        for ($i = 0; $i < VendorSelection::EVALUATION_COUNT; $i++) {
            $row = isset($rows[$i]) && is_array($rows[$i]) ? $rows[$i] : [];
            $result = isset($row['result']) ? (string) $row['result'] : 'na';
            if (! in_array($result, ['pass', 'fail', 'na'], true)) {
                $result = 'na';
            }
            $remarks = isset($row['remarks']) ? $this->stripMultiLine((string) $row['remarks']) : '';
            $out[] = ['result' => $result, 'remarks' => $remarks];
        }

        return $out;
    }

    protected function strip(string $s): string
    {
        return strip_tags(trim($s));
    }

    protected function stripMultiLine(string $s): string
    {
        return strip_tags(trim($s));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function makeValidator(array $data): ValidatorInstance
    {
        $rules = [
            'company_name' => 'required|string|max:500',
            'address' => 'nullable|string|max:8000',
            'phone' => 'nullable|string|max:80',
            'fax' => 'nullable|string|max:80',
            'social_fb_line' => 'nullable|string|max:255',
            'score_grade' => 'nullable|string|max:64',
            'year_established' => 'nullable|string|max:32',
            'business_type' => 'nullable|string|max:500',
            'products_services' => 'nullable|string|max:8000',
            'capacity_description' => 'nullable|string|max:2000',
            'contacts' => 'required|array|size:' . VendorSelection::CONTACT_ROW_COUNT,
            'contacts.*.contact_name' => 'nullable|string|max:255',
            'contacts.*.department' => 'nullable|string|max:255',
            'contacts.*.phone' => 'nullable|string|max:80',
            'contacts.*.email' => 'nullable|email|max:255',
            'attach_certification' => 'boolean',
            'attach_vat' => 'boolean',
            'attach_id_card' => 'boolean',
            'attach_other' => 'boolean',
            'attach_other_specify' => 'nullable|string|max:500',
            'informant_name' => 'required|string|max:255',
            'informant_date' => 'required|date',
            'evaluations' => 'required|array|size:' . VendorSelection::EVALUATION_COUNT,
            'evaluations.*.result' => 'required|in:pass,fail,na',
            'evaluations.*.remarks' => 'nullable|string|max:2000',
            'selection_result' => 'nullable|string|in:pass,fail',
            'selection_reason' => 'nullable|string|max:8000',
        ];

        $validator = Validator::make($data, $rules);

        $validator->after(function (ValidatorInstance $v) use ($data): void {
            if (! empty($data['attach_other']) && trim((string) ($data['attach_other_specify'] ?? '')) === '') {
                $v->errors()->add('attach_other_specify', __('กรุณาระบุรายละเอียดเมื่อเลือกอื่น ๆ'));
            }
        });

        return $validator;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated, int $parentId, int $userId): VendorSelection
    {
        $strip = ['contacts', 'evaluations'];
        $header = Arr::except($validated, $strip);
        $header = $this->sanitizeHeaderStrings($header);
        $header['contacts'] = $validated['contacts'];
        $header['evaluations'] = $validated['evaluations'];

        $model = new VendorSelection();
        $model->fill($header);
        $model->document_no = VendorSelection::generateDocumentNo($parentId);
        $model->parent_id = $parentId;
        $model->created_by = $userId;
        $model->save();

        return $model->fresh();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(VendorSelection $model, array $validated): VendorSelection
    {
        $strip = ['contacts', 'evaluations'];
        $header = Arr::except($validated, $strip);
        $header = $this->sanitizeHeaderStrings($header);
        $header['contacts'] = $validated['contacts'];
        $header['evaluations'] = $validated['evaluations'];

        $model->fill($header);
        $model->save();

        return $model->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function sanitizeHeaderStrings(array $data): array
    {
        $keys = [
            'company_name',
            'address',
            'phone',
            'year_established',
            'business_type',
            'products_services',
            'capacity_description',
            'fax',
            'social_fb_line',
            'score_grade',
            'attach_other_specify',
            'informant_name',
            'selection_reason',
        ];
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $data[$key] = $key === 'address' || $key === 'products_services' || $key === 'selection_reason'
                    ? strip_tags(trim($data[$key]))
                    : strip_tags(trim($data[$key]));
                if ($data[$key] === '' && ! in_array($key, ['company_name', 'informant_name'], true)) {
                    $data[$key] = null;
                }
            }
        }

        return $data;
    }

    /**
     * รับปี ค.ศ.จาก query `year` (พ.ศ. ≥ 2500 หรือ ค.ศ. 1900–2499)
     */
    public function calendarYearCeFromYearQuery(?string $yearRaw): ?int
    {
        if ($yearRaw === null || trim((string) $yearRaw) === '') {
            return (int) date('Y');
        }
        if (! is_numeric($yearRaw)) {
            return null;
        }
        $y = (int) $yearRaw;
        if ($y >= 2500) {
            $ce = $y - 543;
            if ($ce < 1900 || $ce > 2200) {
                return null;
            }

            return $ce;
        }
        if ($y >= 1900 && $y < 2500) {
            return $y;
        }

        return null;
    }

    /**
     * แถวรายงาน AVL (เลือก "ผ่าน" และประจำปีตาม วันที่ (ผู้ให้ข้อมูล)).
     *
     * @return array<int, array<string, mixed>>
     */
    public function avlReportRows(int $parentId, int $calendarYearCe): array
    {
        $records = $this->repository->approvedForAvlByInformantYear($parentId, $calendarYearCe);
        $out = [];
        $n = 1;
        foreach ($records as $r) {
            $contacts = $r->contactsList();
            $first = $contacts[0] ?? ['contact_name' => '', 'email' => ''];
            $out[] = [
                'no' => $n,
                'category' => $r->avlProductServiceCategorySummary(),
                'company_name' => $r->company_name,
                'contact_person' => $first['contact_name'] ?? '',
                'address' => (string) ($r->address ?? ''),
                'tel_fax' => $r->telFaxSummaryForReport(),
                'email' => $first['email'] ?? '',
                'fb_line' => (string) ($r->social_fb_line ?? ''),
                'score_grade' => (string) ($r->score_grade ?? ''),
            ];
            $n++;
        }

        return $out;
    }
}
