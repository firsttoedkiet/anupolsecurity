<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\ContractUser;
use App\Models\SecurityEmploymentContract;
use App\Models\SecurityEmploymentContractItem;
use App\Models\User;
use App\Repositories\ClientLocationRepository;
use App\Repositories\SecurityEmploymentContractRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SecurityEmploymentContractService
{
    private const FALLBACK_CONTRACTOR_COMPANY_NAME = 'บริษัท รักษาความปลอดภัย อนุพล อินเตอร์กรุ๊ป จำกัด';

    private const FALLBACK_CONTRACTOR_ADDRESS = 'สำนักงานใหญ่ 137/2 หมู่ 15 ถนนกลางเมือง ตำบลเมืองเก่า อำเภอเมือง จังหวัดขอนแก่น 40000';

    private const CONTRACTOR_SIGNATORY_EXCLUDED_TYPES = ['client', 'security guard', 'tenant', 'maintainer'];

    public function __construct(
        protected SecurityEmploymentContractRepository $repository,
        protected SecurityEmploymentContractSignatureImageService $signatureImageService,
        protected ClientLocationRepository $clientLocationRepository
    ) {
    }

    public function contractorCompanyNameFromSettings(): string
    {
        $v = trim((string) getSettingsValByName('company_name'));

        return $v !== '' ? $v : self::FALLBACK_CONTRACTOR_COMPANY_NAME;
    }

    public function contractorAddressFromSettings(): string
    {
        $v = trim((string) getSettingsValByName('company_address'));

        return $v !== '' ? $v : self::FALLBACK_CONTRACTOR_ADDRESS;
    }

    /**
     * ผู้ใช้ที่เลือกเป็นผู้มีอำนาจลงนามฝั่งผู้รับจ้าง (เช่นเดียวกับ client user assignment)
     * ตำแหน่ง (title) ใช้ชื่อ role จาก Spatie ก่อน หากไม่มี role จึง fallback จาก contract user ล่าสุด
     *
     * @return \Illuminate\Support\Collection<int, object{id: int, name: string, title: string}>
     */
    public function contractorSignatoryUsers(int $parentId): \Illuminate\Support\Collection
    {
        $users = User::query()
            ->with('roles')
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::CONTRACTOR_SIGNATORY_EXCLUDED_TYPES)
            ->orderBy('name')
            ->get(['id', 'name']);

        return $users->map(function (User $u) use ($parentId) {
            $roleNames = $u->roles->pluck('name')->filter()->unique()->sort()->values();
            $titleFromRoles = $roleNames->implode(', ');

            $cu = ContractUser::query()
                ->where('user_id', $u->id)
                ->where('parent_id', $parentId)
                ->orderByDesc('id')
                ->first();
            $titleFromContract = $cu ? $cu->position_label : '';

            $title = $titleFromRoles !== '' ? $titleFromRoles : $titleFromContract;

            return (object) [
                'id' => (int) $u->id,
                'name' => (string) ($u->name ?? ''),
                'title' => $title,
            ];
        });
    }

    /**
     * รายชื่อลูกค้า (User type client) สำหรับเลือกเป็นผู้ว่าจ้าง — เหมือน ReceiptService::getClientsForSelect
     */
    public function employerClientsForSelect(int $parentId): Collection
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->orderBy('name')
            ->get()
            ->pluck('name', 'id')
            ->prepend(__('Select client'), '');
    }

    /**
     * หา client user id จากชื่อบริษัทที่บันทึกไว้ (สำหรับ preselect ตอนแก้ไข)
     */
    public function resolveEmployerClientIdFromContract(SecurityEmploymentContract $contract, int $parentId): ?int
    {
        if (!empty($contract->client_id)) {
            $userId = Client::query()->where('id', $contract->client_id)->value('user_id');
            if ($userId !== null) {
                return (int) $userId;
            }
        }

        $name = trim((string) ($contract->employer_company_name ?? ''));
        if ($name === '') {
            return null;
        }

        $id = User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->where('name', $name)
            ->orderBy('id')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * รายการไซต์หลัก (ชื่อไซต์) สำหรับเลือกในสัญญา — ตรงกับแถว Site Name ใน clients > รายละเอียดไซต์
     *
     * @return array{sites: list<array{location_id: int, label: string, detail_preview: string}>}
     */
    public function employerSiteOptionsJson(int $clientUserId, int $parentId): array
    {
        $locations = $this->clientLocationRepository->forClientUser($clientUserId, $parentId);
        $sites = [];

        foreach ($locations as $loc) {
            $mainLabel = trim((string) ($loc->site_name ?? ''));
            if ($mainLabel === '') {
                $mainLabel = __('(ไม่มีชื่อไซต์)');
            }
            $sites[] = [
                'location_id' => (int) $loc->id,
                'label' => $mainLabel,
                'detail_preview' => $this->buildLocationDetailPreviewFromRow($loc),
            ];
        }

        return ['sites' => $sites];
    }

    private function buildLocationDetailPreviewFromRow(ClientLocation $loc): string
    {
        $parts = [];
        foreach ([$loc->site_name, $loc->location, $loc->site_instruction] as $v) {
            $t = trim((string) ($v ?? ''));
            if ($t !== '') {
                $parts[] = $t;
            }
        }

        return implode("\n", $parts);
    }

    /**
     * @return array{items: \Illuminate\Contracts\Pagination\LengthAwarePaginator, filters: array{search: string, status: string, date_from: string, date_to: string}}
     */
    public function getIndexData(int $parentId, array $query = []): array
    {
        $sanitized = $this->sanitizeIndexFilters($query);

        return [
            'items' => $this->repository->paginateByParent($parentId, $sanitized),
            'filters' => [
                'search' => (string) ($sanitized['search'] ?? ''),
                'status' => (string) ($sanitized['status'] ?? ''),
                'date_from' => (string) ($sanitized['date_from'] ?? ''),
                'date_to' => (string) ($sanitized['date_to'] ?? ''),
            ],
        ];
    }

    /**
     * @return array{search: ?string, status: ?string, date_from: ?string, date_to: ?string}
     */
    private function sanitizeIndexFilters(array $query): array
    {
        $rawSearch = isset($query['search']) ? trim(strip_tags((string) $query['search'])) : '';
        $search = $rawSearch !== '' ? Str::limit($rawSearch, 255, '') : null;

        $statusRaw = $query['status'] ?? null;
        $status = is_string($statusRaw) && in_array($statusRaw, [SecurityEmploymentContract::STATUS_DRAFT, SecurityEmploymentContract::STATUS_PUBLISHED], true)
            ? $statusRaw
            : null;

        return [
            'search' => $search,
            'status' => $status,
            'date_from' => $this->parseOptionalDateFilter($query['date_from'] ?? null),
            'date_to' => $this->parseOptionalDateFilter($query['date_to'] ?? null),
        ];
    }

    private function parseOptionalDateFilter(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $s = trim((string) $value);
        if ($s === '') {
            return null;
        }
        try {
            return Carbon::parse($s)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    public function validatePayload(array $data, int $parentId, ?int $id = null): \Illuminate\Validation\Validator
    {
        $clientIdRule = $id === null
            ? 'required|integer|exists:clients,id'
            : 'nullable|integer|exists:clients,id';

        $validator = Validator::make($data, array_merge([
            'client_id' => $clientIdRule,
            'quotation_id' => 'nullable|integer',
            'template_version_id' => 'nullable|integer',
            'parent_contract_id' => 'nullable|integer',
            'is_master_copy' => 'nullable|boolean',
            'contract_no' => 'required|string|max:80',
            'contract_date' => 'required|date',
            'contractor_company_name' => 'required|string|max:500',
            'contractor_address' => 'required|string',
            'contractor_rep_name' => 'required|string|max:255',
            'contractor_rep_title' => 'nullable|string|max:255',
            'employer_company_name' => 'required|string|max:500',
            'employer_address' => 'required|string',
            'employer_client_location_id' => 'nullable|integer|exists:client_locations,id',
            'employer_rep_name' => 'nullable|string|max:255',
            'employer_rep_title' => 'nullable|string|max:255',
            'employer_witness_name' => 'nullable|string|max:255',
            'contractor_witness_name' => 'nullable|string|max:255',
            'site_location_detail' => 'required|string',
            'contract_start_date' => 'required|date',
            'contract_end_date' => 'required|date|after_or_equal:contract_start_date',
            'renewal_period_months' => 'required|integer|min:1|max:120',
            'position' => 'required|array|min:1',
            'position.*' => 'required|string|max:255',
            'working_hours' => 'required|array|min:1',
            'working_hours.*' => 'nullable|string|max:255',
            'day_shift_count' => 'required|array|min:1',
            'day_shift_count.*' => 'required|integer|min:0',
            'night_shift_count' => 'required|array|min:1',
            'night_shift_count.*' => 'required|integer|min:0',
            'price_per_person' => 'required|array|min:1',
            'price_per_person.*' => 'required|numeric|min:0',
            'vat_rate' => 'required|numeric|min:0|max:100',
            'total_amount_thai' => 'nullable|string|max:500',
            'liability_cap_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:draft,published',
            'invoice_note' => 'nullable|string|max:2000',
        ], $this->inlineSignatureRules()));

        $validator->after(function (\Illuminate\Validation\Validator $v) use ($data, $parentId) {
            $locId = $data['employer_client_location_id'] ?? null;
            if ($locId === null || $locId === '') {
                return;
            }
            $locId = (int) $locId;

            $clientUserId = User::query()
                ->where('parent_id', $parentId)
                ->where('type', 'client')
                ->where('name', trim((string) ($data['employer_company_name'] ?? '')))
                ->orderBy('id')
                ->value('id');

            if ($clientUserId === null) {
                $v->errors()->add('employer_client_location_id', __('ไม่พบลูกค้าผู้ว่าจ้างสำหรับตรวจสอบไซต์'));

                return;
            }

            if (!$this->clientLocationRepository->belongsToClientUser($locId, (int) $clientUserId, $parentId)) {
                $v->errors()->add('employer_client_location_id', __('ไซต์ที่เลือกไม่ตรงกับลูกค้าผู้ว่าจ้าง'));
            }
        });

        return $validator;
    }

    /**
     * @return array<string, string>
     */
    private function inlineSignatureRules(): array
    {
        return [
            'signature_employer' => 'nullable|string|max:750000',
            'signature_contractor' => 'nullable|string|max:750000',
            'signature_employer_witness' => 'nullable|string|max:750000',
            'signature_contractor_witness' => 'nullable|string|max:750000',
            'signature_clear_employer' => 'nullable|in:0,1',
            'signature_clear_contractor' => 'nullable|in:0,1',
            'signature_clear_employer_witness' => 'nullable|in:0,1',
            'signature_clear_contractor_witness' => 'nullable|in:0,1',
        ];
    }

    public function fillModel(SecurityEmploymentContract $contract, array $data): SecurityEmploymentContract
    {
        $employerLocId = isset($data['employer_client_location_id']) && $data['employer_client_location_id'] !== ''
            ? (int) $data['employer_client_location_id']
            : null;
        $clientId = isset($data['client_id']) && $data['client_id'] !== ''
            ? (int) $data['client_id']
            : $contract->client_id;

        $contract->fill([
            'client_id' => $clientId,
            'quotation_id' => array_key_exists('quotation_id', $data) && $data['quotation_id'] !== '' ? (int) $data['quotation_id'] : $contract->quotation_id,
            'template_version_id' => array_key_exists('template_version_id', $data) && $data['template_version_id'] !== '' ? (int) $data['template_version_id'] : $contract->template_version_id,
            'parent_contract_id' => array_key_exists('parent_contract_id', $data) && $data['parent_contract_id'] !== '' ? (int) $data['parent_contract_id'] : $contract->parent_contract_id,
            'is_master_copy' => array_key_exists('is_master_copy', $data) ? (bool) $data['is_master_copy'] : (bool) $contract->is_master_copy,
            'contract_no' => $data['contract_no'],
            'contract_date' => $data['contract_date'],
            'contractor_company_name' => $this->contractorCompanyNameFromSettings(),
            'contractor_address' => $this->contractorAddressFromSettings(),
            'contractor_rep_name' => $data['contractor_rep_name'],
            'contractor_rep_title' => $data['contractor_rep_title'] ?? null,
            'employer_company_name' => $data['employer_company_name'],
            'employer_address' => $data['employer_address'],
            'employer_client_location_id' => $employerLocId,
            'employer_rep_name' => trim((string) ($data['employer_rep_name'] ?? '')),
            'employer_rep_title' => trim((string) ($data['employer_rep_title'] ?? '')) !== ''
                ? trim((string) $data['employer_rep_title'])
                : null,
            'employer_witness_name' => $data['employer_witness_name'] ?? null,
            'contractor_witness_name' => $data['contractor_witness_name'] ?? null,
            'site_location_detail' => $data['site_location_detail'],
            'contract_start_date' => $data['contract_start_date'],
            'contract_end_date' => $data['contract_end_date'],
            'renewal_period_months' => (int) $data['renewal_period_months'],
            'head_count' => 0,
            'head_team_monthly_fee' => 0,
            'guard_count' => 0,
            'guard_team_monthly_fee' => 0,
            'vat_rate' => $data['vat_rate'],
            'total_amount_thai' => $data['total_amount_thai'] ?? null,
            'liability_cap_amount' => (isset($data['liability_cap_amount']) && $data['liability_cap_amount'] !== '')
                ? (float) $data['liability_cap_amount']
                : 50000,
            'status' => $data['status'],
            'invoice_note' => array_key_exists('invoice_note', $data)
                ? $this->sanitizeContractInvoiceNote($data['invoice_note'])
                : $contract->invoice_note,
        ]);

        return $contract;
    }

    private function sanitizeContractInvoiceNote(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        $text = trim(strip_tags((string) $raw));

        return $text === '' ? null : Str::limit($text, 2000, '');
    }

    /**
     * @return list<array{working_hours: string, position: string, day_shift_count: int, night_shift_count: int, total_count: int, price_per_person: float, price_per_month: float, sort_order: int}>
     */
    public function parseItems(array $data): array
    {
        $positions = $data['position'] ?? [];
        $workingHours = $data['working_hours'] ?? [];
        $dayShifts = $data['day_shift_count'] ?? [];
        $nightShifts = $data['night_shift_count'] ?? [];
        $pricePerPerson = $data['price_per_person'] ?? [];

        $items = [];
        foreach (array_values($positions) as $i => $pos) {
            $pos = trim((string) $pos);
            if ($pos === '') {
                continue;
            }
            $day = (int) ($dayShifts[$i] ?? 0);
            $night = (int) ($nightShifts[$i] ?? 0);
            $total = $day + $night;
            $ppp = (float) ($pricePerPerson[$i] ?? 0);
            $ppm = round($total * $ppp, 2);

            $items[] = [
                'working_hours' => trim((string) ($workingHours[$i] ?? '07.00-19.00 น. และ 19.00-07.00 น.')),
                'position' => $pos,
                'day_shift_count' => $day,
                'night_shift_count' => $night,
                'total_count' => $total,
                'price_per_person' => $ppp,
                'price_per_month' => $ppm,
                'sort_order' => $i,
            ];
        }

        return $items;
    }

    public function syncItems(SecurityEmploymentContract $contract, array $itemsData): void
    {
        $contract->items()->delete();

        foreach ($itemsData as $row) {
            $contract->items()->create($row);
        }

        $contract->load('items');
        $contract->recalculateAmounts();
        $contract->total_amount_thai = bahtText((float) $contract->total_amount);
        $contract->save();
    }

    public function create(array $data, int $parentId, int $userId): SecurityEmploymentContract
    {
        $contract = new SecurityEmploymentContract();
        $contract->parent_id = $parentId;
        $contract->created_by = $userId;
        $contract->updated_by = $userId;
        $this->fillModel($contract, $data);
        $contract->save();

        $itemsData = $this->parseItems($data);
        $this->syncItems($contract, $itemsData);

        return $contract;
    }

    public function update(SecurityEmploymentContract $contract, array $data, int $userId): SecurityEmploymentContract
    {
        $contract->updated_by = $userId;
        $data['contract_no'] = $contract->contract_no;

        $this->fillModel($contract, $data);
        $contract->save();

        $itemsData = $this->parseItems($data);
        $this->syncItems($contract, $itemsData);

        return $contract;
    }

    public function delete(SecurityEmploymentContract $contract): void
    {
        $this->signatureImageService->deleteAllStoredFiles($contract);
        $contract->delete();
    }
}
