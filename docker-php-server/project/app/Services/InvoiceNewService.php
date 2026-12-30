<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\GuardType;
use App\Models\InvoiceNew;
use App\Models\SecurityEmploymentContract;
use App\Models\SecurityEmploymentContractItem;
use App\Models\User;
use App\Repositories\ClientLocationRepository;
use App\Repositories\InvoiceNewRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvoiceNewService
{
    public function __construct(
        protected InvoiceNewRepository $repository,
        protected ClientLocationRepository $clientLocationRepository,
        protected ReceiptService $receiptService,
    ) {
    }

    /**
     * ไซต์หลักของลูกค้า (สำหรับ dropdown ในใบวางบิล)
     *
     * @return array{sites: list<array{location_id: int, label: string, detail_preview: string}>}
     */
    public function mainSiteOptionsJson(int $clientUserId, int $parentId): array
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
                'detail_preview' => $this->buildMainSiteDetailPreview($loc),
            ];
        }

        return ['sites' => $sites];
    }

    private function buildMainSiteDetailPreview(ClientLocation $loc): string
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
     * @param  array{status?: string, date_from?: string, date_to?: string, ref_no?: string}  $filters
     */
    public function getList(int $parentId, ?int $clientId = null, array $filters = []): Collection
    {
        return $this->repository->getByParentId($parentId, $clientId, $filters);
    }

    /**
     * @param  array{status?: string, date_from?: string, date_to?: string, ref_no?: string}  $filters
     */
    public function paginateList(int $parentId, ?int $clientId = null, array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return $this->repository->paginateByParentId($parentId, $clientId, $filters);
    }

    /**
     * @return array{status?: string, date_from?: string, date_to?: string, ref_no?: string}
     */
    public function normalizeIndexFilters(array $input): array
    {
        return array_filter([
            'status' => ! empty($input['status']) ? (string) $input['status'] : null,
            'date_from' => ! empty($input['date_from']) ? (string) $input['date_from'] : null,
            'date_to' => ! empty($input['date_to']) ? (string) $input['date_to'] : null,
            'ref_no' => isset($input['ref_no']) && trim((string) $input['ref_no']) !== ''
                ? trim((string) $input['ref_no'])
                : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * ผลรวม column ยอดเงิน (total_amount จาก getTotals) ของรายการในตาราง index
     *
     * @param  iterable<int, InvoiceNew>  $invoices
     */
    public function sumTotalAmountForInvoices(iterable $invoices): float
    {
        $sum = 0.0;
        foreach ($invoices as $invoice) {
            $sum += (float) ($invoice->getTotals()['total_amount'] ?? 0);
        }

        return $sum;
    }

    public function find(int $id, ?int $parentId = null): ?InvoiceNew
    {
        return $this->repository->findById($id, $parentId);
    }

    /**
     * รายการใบวางบิลสำหรับ Select2 (คัดลอกข้อมูลลงฟอร์ม)
     *
     * @return list<array{id: int, text: string}>
     */
    public function searchInvoicesForCopySelect(int $parentId, ?string $term, ?int $excludeInvoiceId = null): array
    {
        $rows = $this->repository->searchForFormCopy($parentId, $term, $excludeInvoiceId);

        $out = [];
        foreach ($rows as $inv) {
            $out[] = [
                'id' => $inv->id,
                'text' => $this->formatInvoiceCopySelectLabel($inv),
            ];
        }

        return $out;
    }

    /**
     * ข้อมูลฟอร์มจากใบวางบิลที่เลือก (ไม่รวมเลขอ้างอิง / สถานะ — ให้ฟอร์มกำหนดเองเมื่อบันทึก)
     *
     * @return array<string, mixed>|null
     */
    public function getInvoiceFormCopyPayload(int $invoiceId, int $parentId): ?array
    {
        $invoice = $this->repository->findById($invoiceId, $parentId);
        if (!$invoice) {
            return null;
        }

        $invoice->loadMissing(['items.children']);

        $groups = [];
        foreach ($invoice->items as $group) {
            $isDeduction = (bool) ($group->is_deduction ?? false);
            $children = [];
            foreach ($group->children as $child) {
                $qty = (float) ($child->quantity ?? 1);
                $price = (float) ($child->unit_price ?? 0);
                $children[] = [
                    'description' => $this->sanitizeUtf8ForApi((string) ($child->description ?? '')),
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'amount' => round($qty * $price, 2),
                ];
            }
            if ($children === []) {
                $children[] = [
                    'description' => '',
                    'quantity' => 1,
                    'unit_price' => 0,
                    'amount' => 0,
                ];
            }

            $groups[] = [
                'description' => $this->sanitizeUtf8ForApi((string) ($group->description ?? '')),
                'notes' => $group->notes === null
                    ? null
                    : $this->sanitizeUtf8ForApi((string) $group->notes),
                'notes_extra' => $group->notes_extra === null
                    ? null
                    : $this->sanitizeUtf8ForApi((string) $group->notes_extra),
                'is_deduction' => $isDeduction,
                'children' => $children,
            ];
        }

        $payload = [
            'client_id' => $invoice->client_id,
            'client_location_id' => $invoice->client_location_id,
            'customer_name' => $this->sanitizeUtf8ForApi((string) ($invoice->customer_name ?? '')),
            'customer_address' => $this->sanitizeUtf8ForApi((string) ($invoice->customer_address ?? '')),
            'customer_tax_id' => $this->sanitizeUtf8ForApi((string) ($invoice->customer_tax_id ?? '')),
            'invoice_date' => optional($invoice->invoice_date)->format('Y-m-d'),
            'receipt_date' => optional($invoice->receipt_date)->format('Y-m-d'),
            'book_no' => $this->sanitizeUtf8ForApi((string) ($invoice->book_no ?? '001')),
            'vat_included' => (bool) ($invoice->vat_included ?? true),
            'period_start_date' => optional($invoice->period_start_date)->format('Y-m-d'),
            'period_end_date' => optional($invoice->period_end_date)->format('Y-m-d'),
            'groups' => $groups,
        ];

        return $this->enrichCustomerFieldsFromClient($payload, $parentId);
    }

    /**
     * เติมชื่อ/ที่อยู่/เลขภาษีจากข้อมูลลูกค้าหลัก เมื่อในใบวางบิลว่าง
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function enrichCustomerFieldsFromClient(array $payload, int $parentId): array
    {
        $clientUserId = ! empty($payload['client_id']) ? (int) $payload['client_id'] : null;
        if (! $clientUserId) {
            return $payload;
        }

        $user = User::query()
            ->where('id', $clientUserId)
            ->where('parent_id', $parentId)
            ->first();
        if (! $user) {
            return $payload;
        }

        $client = Client::query()
            ->where('user_id', $clientUserId)
            ->where('parent_id', $parentId)
            ->first();

        if (trim((string) ($payload['customer_name'] ?? '')) === '') {
            $payload['customer_name'] = $this->sanitizeUtf8ForApi((string) ($user->name ?? ''));
        }
        if (trim((string) ($payload['customer_address'] ?? '')) === '' && $client) {
            $payload['customer_address'] = $this->sanitizeUtf8ForApi((string) ($client->address ?? ''));
        }
        if (trim((string) ($payload['customer_tax_id'] ?? '')) === '' && $client) {
            $payload['customer_tax_id'] = $this->sanitizeUtf8ForApi((string) ($client->tax_id ?? ''));
        }

        return $payload;
    }

    /**
     * รายการตำแหน่ง/จำนวน รปภ. จากสัญญาว่าจ้างที่เผยแพร่ (สำหรับเติมกลุ่มรายการบนใบวางบิล)
     *
     * @return array{
     *     contract_id: int|null,
     *     contract_no: string|null,
     *     items: list<array{
     *         guard_type_id: int|null,
     *         position: string,
     *         working_hours: string,
     *         description: string,
     *         quantity: float,
     *         unit_price: float,
     *         day_shift_count: int,
     *         night_shift_count: int
     *     }>
     * }
     */
    public function contractItemsForInvoiceForm(
        int $parentId,
        ?int $clientUserId,
        ?int $clientLocationId
    ): array {
        $empty = ['contract_id' => null, 'contract_no' => null, 'items' => []];
        if (! $clientUserId && ! $clientLocationId) {
            return $empty;
        }

        $contract = $this->findPublishedContractForInvoiceForm($parentId, $clientUserId, $clientLocationId);
        if (! $contract) {
            return $empty;
        }

        $contract->loadMissing('items');
        $guardTypeNames = GuardType::query()
            ->where('parent_id', $parentId)
            ->orderBy('id')
            ->pluck('name', 'id');

        $items = [];
        foreach ($contract->items as $item) {
            if (! $item instanceof SecurityEmploymentContractItem) {
                continue;
            }
            $items[] = $this->mapContractItemForInvoiceForm($item, $guardTypeNames);
        }

        return [
            'contract_id' => (int) $contract->id,
            'contract_no' => $this->sanitizeUtf8ForApi((string) ($contract->contract_no ?? '')),
            'items' => $items,
        ];
    }

    private function findPublishedContractForInvoiceForm(
        int $parentId,
        ?int $clientUserId,
        ?int $clientLocationId
    ): ?SecurityEmploymentContract {
        $base = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->where('status', SecurityEmploymentContract::STATUS_PUBLISHED);

        if ($clientLocationId) {
            $loc = ClientLocation::query()->find($clientLocationId);
            if ($loc && $clientUserId) {
                $clientRow = Client::query()
                    ->where('id', $loc->client_id)
                    ->where('parent_id', $parentId)
                    ->where('user_id', $clientUserId)
                    ->first();
                if (! $clientRow) {
                    return null;
                }
            }

            $match = (clone $base)
                ->where('employer_client_location_id', $clientLocationId)
                ->orderByDesc('contract_date')
                ->orderByDesc('id')
                ->first();
            if ($match) {
                return $match;
            }
        }

        if (! $clientUserId) {
            return null;
        }

        $user = User::query()
            ->where('id', $clientUserId)
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->first();
        if (! $user) {
            return null;
        }

        $locationIds = $this->clientLocationRepository
            ->forClientUser($clientUserId, $parentId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($locationIds !== []) {
            $match = (clone $base)
                ->whereIn('employer_client_location_id', $locationIds)
                ->orderByDesc('contract_date')
                ->orderByDesc('id')
                ->first();
            if ($match) {
                return $match;
            }
        }

        $companyName = trim((string) ($user->name ?? ''));
        if ($companyName === '') {
            return null;
        }

        return (clone $base)
            ->where('employer_company_name', $companyName)
            ->orderByDesc('contract_date')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @param  \Illuminate\Support\Collection<int|string, string>  $guardTypeNames
     * @return array{
     *     guard_type_id: int|null,
     *     position: string,
     *     working_hours: string,
     *     description: string,
     *     quantity: float,
     *     unit_price: float,
     *     day_shift_count: int,
     *     night_shift_count: int
     * }
     */
    private function mapContractItemForInvoiceForm(
        SecurityEmploymentContractItem $item,
        Collection $guardTypeNames
    ): array {
        $totalCount = (int) ($item->total_count ?? 0);
        if ($totalCount <= 0) {
            $totalCount = (int) ($item->day_shift_count ?? 0) + (int) ($item->night_shift_count ?? 0);
        }

        $positionRaw = trim((string) ($item->position ?? ''));
        $positionLabel = $positionRaw !== '' ? __($positionRaw) : '';
        $workingHours = trim((string) ($item->working_hours ?? ''));
        $desc = trim($positionLabel.($workingHours !== '' ? ' — '.$workingHours : ''));
        if ($desc === '') {
            $desc = $positionLabel !== '' ? $positionLabel : (string) __('ค่าบริการรายเดือน');
        }

        $guardTypeId = null;
        foreach ($guardTypeNames as $id => $name) {
            $nameTrim = trim((string) $name);
            if ($nameTrim === $positionRaw
                || ($positionLabel !== '' && $nameTrim === $positionLabel)
                || ($positionRaw !== '' && __($nameTrim) === $positionLabel)) {
                $guardTypeId = (int) $id;
                break;
            }
        }

        $ppp = (float) ($item->price_per_person ?? 0);
        $ppm = (float) ($item->price_per_month ?? 0);
        $qty = $totalCount > 0 ? (float) $totalCount : 1.0;
        $unitPrice = $ppp > 0 ? $ppp : ($totalCount > 0 && $ppm > 0 ? $ppm / $totalCount : $ppm);

        return [
            'guard_type_id' => $guardTypeId,
            'position' => $this->sanitizeUtf8ForApi($positionRaw),
            'working_hours' => $this->sanitizeUtf8ForApi($workingHours),
            'description' => $this->sanitizeUtf8ForApi($desc),
            'quantity' => max(0.01, $qty),
            'unit_price' => max(0.0, round($unitPrice, 2)),
            'day_shift_count' => (int) ($item->day_shift_count ?? 0),
            'night_shift_count' => (int) ($item->night_shift_count ?? 0),
        ];
    }

    /**
     * บันทึกที่อยู่/เลขภาษีจากฟอร์มใบวางบิลกลับไปที่ข้อมูลลูกค้าหลัก (แก้ครั้งเดียว ใช้ได้ทุกเอกสารถัดไป)
     *
     * @param  array<string, mixed>  $data
     */
    public function syncClientMasterFromFormData(array $data, int $parentId): void
    {
        $clientUserId = ! empty($data['client_id']) ? (int) $data['client_id'] : null;
        if (! $clientUserId) {
            return;
        }

        $client = Client::query()->firstOrCreate(
            ['user_id' => $clientUserId, 'parent_id' => $parentId],
            ['address' => '', 'tax_id' => '']
        );

        $updates = [];
        if (array_key_exists('customer_address', $data)) {
            $addr = trim((string) $data['customer_address']);
            if ($addr !== '') {
                $updates['address'] = $addr;
            }
        }
        if (array_key_exists('customer_tax_id', $data)) {
            $tax = trim((string) $data['customer_tax_id']);
            if ($tax !== '') {
                $updates['tax_id'] = $tax;
            }
        }

        if ($updates !== []) {
            $client->update($updates);
        }
    }

    /**
     * ทำให้สตริงเป็น UTF-8 ที่ encode เป็น JSON ได้ (ข้อมูลเก่าอาจเก็บเป็นประมวลผลผิด encoding)
     */
    private function sanitizeUtf8ForApi(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        return mb_convert_encoding($value, 'UTF-8', 'UTF-8');
    }

    private function formatInvoiceCopySelectLabel(InvoiceNew $invoice): string
    {
        $ref = $this->sanitizeUtf8ForApi((string) ($invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id));
        $name = $this->sanitizeUtf8ForApi(trim((string) ($invoice->customer_name ?? '')));
        if ($name === '') {
            $name = $this->sanitizeUtf8ForApi(trim((string) (optional($invoice->client)->name ?? '')));
        }
        $dateStr = '';
        try {
            $d = $invoice->invoice_date;
            if ($d !== null) {
                $dateStr = $d instanceof \Carbon\CarbonInterface ? $d->format('Y-m-d') : '';
            }
        } catch (\Throwable) {
            $dateStr = '';
        }

        $label = trim($ref . ' — ' . $name, ' —');

        return $dateStr !== '' ? $this->sanitizeUtf8ForApi($label . ' (' . $dateStr . ')') : $this->sanitizeUtf8ForApi($label);
    }

    public function getClientsForSelect(int $parentId): Collection
    {
        return User::where('parent_id', $parentId)
            ->whereIn('type', ['client'])
            ->orderBy('name')
            ->get()
            ->pluck('name', 'id')
            ->prepend(__('Select client'), '');
    }

    public function create(array $data, int $parentId): InvoiceNew
    {
        $data['parent_id'] = $parentId;
        $data['invoice_prefix_id'] = getInvoiceNewPrefix();
        $data['book_no'] = $data['book_no'] ?? '001';
        $data['ref_no'] = $data['ref_no'] ?? getInvoiceNewRefNo($this->resolveRefNoDate($data));
        $data['status'] = InvoiceNew::STATUS_PENDING;
        // TOR SYS-02: บันทึกผู้จัดทำเพื่อกันการอนุมัติเอกสารของตนเอง
        $data['created_by'] = \Auth::check() ? \Auth::id() : null;

        $data = $this->enrichCustomerFieldsFromClient($data, $parentId);

        if (!empty($data['groups'])) {
            $locId = $data['client_location_id'] ?? null;
            $locId = ($locId !== null && $locId !== '') ? (int) $locId : null;
            $data['groups'] = $this->syncMainSiteInContractReferenceNotes($data['groups'], $locId);
        }

        $invoice = $this->repository->create($data);

        if (!empty($data['groups'])) {
            $this->repository->syncItems($invoice, $data['groups']);
        }

        $invoice = $invoice->fresh()->load('items.children');

        $this->syncClientMasterFromFormData($data, $parentId);

        try {
            $this->receiptService->ensureReceiptFromInvoiceNew($invoice, $parentId);
        } catch (\Throwable $e) {
            Log::warning('ensureReceiptFromInvoiceNew failed', [
                'invoice_new_id' => $invoice->id,
                'parent_id' => $parentId,
                'exception' => $e->getMessage(),
            ]);
        }

        return $invoice;
    }

    /**
     * วันที่อ้างอิงสำหรับรันเลขที่ใบวางบิล (YYMM) — ใช้ invoice_date ถ้ามี
     */
    private function resolveRefNoDate(array $data): ?Carbon
    {
        if (empty($data['invoice_date'])) {
            return null;
        }

        try {
            return Carbon::parse($data['invoice_date'], config('app.timezone', 'Asia/Bangkok'));
        } catch (\Throwable) {
            return null;
        }
    }

    public function update(InvoiceNew $invoice, array $data): InvoiceNew
    {
        if (!canEditRefNo()) {
            unset($data['ref_no']);
        } elseif (isset($data['ref_no'])) {
            $data['ref_no'] = trim((string) $data['ref_no']) ?: null;
        }

        $data = $this->enrichCustomerFieldsFromClient($data, (int) $invoice->parent_id);

        if (isset($data['groups'])) {
            $locId = $data['client_location_id'] ?? null;
            $locId = ($locId !== null && $locId !== '') ? (int) $locId : null;
            $data['groups'] = $this->syncMainSiteInContractReferenceNotes($data['groups'], $locId);
        }

        $this->repository->update($invoice, $data);

        if (isset($data['groups'])) {
            $this->repository->syncItems($invoice->fresh(), $data['groups']);
        }

        $invoice = $invoice->fresh()->load('items.children');

        $this->syncClientMasterFromFormData($data, (int) $invoice->parent_id);

        try {
            $this->receiptService->syncLinkedReceiptFromInvoiceNew($invoice, (int) $invoice->parent_id);
        } catch (\Throwable $e) {
            Log::warning('syncLinkedReceiptFromInvoiceNew failed', [
                'invoice_new_id' => $invoice->id,
                'parent_id' => $invoice->parent_id,
                'exception' => $e->getMessage(),
            ]);
        }

        return $invoice;
    }

    /**
     * อนุมัติใบวางบิล (สถานะ pending → completed)
     *
     * @return bool true เมื่อมีการอัปเดต, false เมื่อไม่ใช่ pending แล้ว
     */
    public function approveInvoice(InvoiceNew $invoice): bool
    {
        if (($invoice->status ?? InvoiceNew::STATUS_PENDING) !== InvoiceNew::STATUS_PENDING) {
            return false;
        }

        $this->repository->update($invoice, [
            'status' => InvoiceNew::STATUS_COMPLETED,
        ]);

        return true;
    }

    /**
     * อนุมัติใบวางบิลหลายรายการ (เฉพาะสถานะ pending)
     *
     * @param  list<string>  $encryptedIds
     * @return array{approved: int, skipped: int, errors: list<string>}
     */
    public function bulkApproveInvoices(array $encryptedIds, int $parentId, ?int $clientUserId = null): array
    {
        $approved = 0;
        $skipped = 0;
        $errors = [];

        foreach ($encryptedIds as $encId) {
            $encId = trim((string) $encId);
            if ($encId === '') {
                continue;
            }

            try {
                $invoiceId = (int) Crypt::decrypt($encId);
            } catch (\Throwable $e) {
                $errors[] = __('Invalid invoice selection.');
                continue;
            }

            $invoice = $this->find($invoiceId, $parentId);
            if (! $invoice) {
                $errors[] = __('Invoice not found.') . ' #' . $invoiceId;
                continue;
            }

            if ($clientUserId !== null && (int) $invoice->client_id !== $clientUserId) {
                $errors[] = __('Permission Denied.');
                continue;
            }

            // TOR SYS-02: ห้ามผู้จัดทำอนุมัติเอง (ข้ามเฉพาะแถวที่บันทึกผู้จัดทำไว้)
            if ($invoice->created_by !== null && (int) $invoice->created_by === (int) \Auth::id()) {
                $skipped++;
                continue;
            }

            if ($this->approveInvoice($invoice)) {
                $approved++;
            } else {
                $skipped++;
            }
        }

        return [
            'approved' => $approved,
            'skipped' => $skipped,
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * ปรับ Notes ที่มี "อ้างอิงสัญญา" ให้ส่วน "ไซต์หลัก" ตรงกับ client_locations ปัจจุบัน
     *
     * @param  array<int, array<string, mixed>>  $groups
     * @return array<int, array<string, mixed>>
     */
    private function syncMainSiteInContractReferenceNotes(array $groups, ?int $clientLocationId): array
    {
        $siteLabel = '';
        if ($clientLocationId) {
            $loc = ClientLocation::query()->find($clientLocationId);
            if ($loc) {
                $siteLabel = trim((string) ($loc->site_name ?? ''));
            }
        }

        $contractMarker = __('อ้างอิงสัญญา');
        $siteKey = __('ไซต์หลัก');

        foreach ($groups as $i => $group) {
            $notes = $group['notes'] ?? null;
            if ($notes === null || $notes === '') {
                continue;
            }
            $notesStr = trim((string) $notes);
            if (!str_contains($notesStr, $contractMarker)) {
                continue;
            }

            $pattern = '/\s*\|\s*' . preg_quote($siteKey, '/') . ':\s*.+$/us';
            $notesStr = preg_replace($pattern, '', $notesStr);
            $notesStr = rtrim($notesStr);

            if ($siteLabel !== '') {
                $notesStr .= ' | ' . $siteKey . ': ' . $siteLabel;
            }

            $group['notes'] = $notesStr !== '' ? $notesStr : null;
            $groups[$i] = $group;
        }

        return $groups;
    }

    public function delete(InvoiceNew $invoice): bool
    {
        return $this->repository->delete($invoice);
    }

    public function validateStore(array $data, int $parentId): void
    {
        $rules = [
            'invoice_date' => 'required|date',
            'receipt_date' => 'nullable|date',
            'customer_name' => 'nullable|string|max:255',
            'customer_address' => 'nullable|string',
            'customer_tax_id' => 'nullable|string|max:50',
            'client_id' => 'nullable|exists:users,id',
            'client_location_id' => 'nullable|integer|exists:client_locations,id',
            'book_no' => 'nullable|string|max:20',
            'ref_no' => 'nullable|string|max:50',
            'vat_included' => 'nullable|boolean',
            'period_start_date' => 'nullable|date',
            'period_end_date' => 'nullable|date',
            'groups' => 'required|array|min:1',
            'groups.*.description' => 'required|string',
            'groups.*.children' => 'nullable|array',
            'groups.*.children.*.description' => 'required|string',
            'groups.*.children.*.quantity' => 'required|numeric|min:0.01',
            'groups.*.children.*.unit_price' => 'required|numeric|min:0',
        ];

        $validator = \Validator::make($data, $rules);

        $validator->after(function ($v) use ($data, $parentId) {
            $start = $data['period_start_date'] ?? null;
            $end = $data['period_end_date'] ?? null;
            if (!empty($start) && !empty($end) && $end < $start) {
                $v->errors()->add('period_end_date', __('The end date must be on or after the start date.'));
            }

            $locId = $data['client_location_id'] ?? null;
            if ($locId === null || $locId === '') {
                return;
            }
            $locId = (int) $locId;
            $clientUserId = !empty($data['client_id']) ? (int) $data['client_id'] : null;
            if ($clientUserId === null) {
                $v->errors()->add('client_location_id', __('เลือกลูกค้าก่อนเมื่อระบุไซต์'));

                return;
            }
            if (!$this->clientLocationRepository->belongsToClientUser($locId, $clientUserId, $parentId)) {
                $v->errors()->add('client_location_id', __('ไซต์ที่เลือกไม่ตรงกับลูกค้า'));
            }
        });

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }
    }

    public function validateUpdate(array $data, int $parentId, ?int $excludeInvoiceId = null): void
    {
        $this->validateStore($data, $parentId);

        if (!canEditRefNo()) {
            return;
        }

        $refNo = trim((string) ($data['ref_no'] ?? ''));
        if ($refNo === '') {
            return;
        }

        $exists = InvoiceNew::query()
            ->where('parent_id', $parentId)
            ->where('ref_no', $refNo)
            ->when($excludeInvoiceId !== null, fn ($q) => $q->where('id', '!=', $excludeInvoiceId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'ref_no' => __('เลขที่นี้ถูกใช้แล้ว'),
            ]);
        }
    }

    public function complete(InvoiceNew $invoice, string $attachmentPath): InvoiceNew
    {
        return $this->repository->update($invoice, [
            'attachment' => $attachmentPath,
        ]);
    }

    /**
     * สร้างใบวางบิล / แจ้งหนี้ (invoice-new) จากสัญญาว่าจ้างรักษาความปลอดภัย
     *
     * @param  int|null  $employerClientId  id ลูกค้า (users.type = client) ถ้ารู้แล้วจากฟอร์มสัญญา
     */
    public function createFromSecurityEmploymentContract(
        SecurityEmploymentContract $contract,
        int $parentId,
        ?int $employerClientId = null
    ): InvoiceNew {
        $contract->refresh();
        $contract->load(['items', 'employerClientLocation']);

        if ($contract->status !== SecurityEmploymentContract::STATUS_PUBLISHED) {
            throw new \InvalidArgumentException(__('สร้างใบวางบิลได้เมื่อสัญญามีสถานะเผยแพร่เท่านั้น'));
        }

        $clientId = $employerClientId;
        if ($clientId === null) {
            $name = trim((string) ($contract->employer_company_name ?? ''));
            if ($name !== '') {
                $clientId = User::query()
                    ->where('parent_id', $parentId)
                    ->where('type', 'client')
                    ->where('name', $name)
                    ->orderBy('id')
                    ->value('id');
                $clientId = $clientId !== null ? (int) $clientId : null;
            }
        }

        if ($clientId === null && $contract->employer_client_location_id) {
            $loc = ClientLocation::query()->find($contract->employer_client_location_id);
            if ($loc) {
                $clientRow = Client::query()
                    ->where('id', $loc->client_id)
                    ->where('parent_id', $parentId)
                    ->first();
                if ($clientRow) {
                    $clientId = (int) $clientRow->user_id;
                }
            }
        }

        $clientLocationId = null;
        if ($contract->employer_client_location_id && $clientId) {
            $lid = (int) $contract->employer_client_location_id;
            if ($this->clientLocationRepository->belongsToClientUser($lid, $clientId, $parentId)) {
                $clientLocationId = $lid;
            }
        }

        $taxId = '';
        if ($clientId !== null) {
            $clientRow = Client::query()
                ->where('user_id', $clientId)
                ->where('parent_id', $parentId)
                ->first();
            $taxId = $clientRow ? (string) ($clientRow->tax_id ?? '') : '';
        }

        $children = [];
        foreach ($contract->items as $item) {
            $totalCount = (int) ($item->total_count ?? 0);
            $ppp = (float) ($item->price_per_person ?? 0);
            $ppm = (float) ($item->price_per_month ?? 0);

            if ($totalCount > 0) {
                $qty = (float) $totalCount;
                $unitPrice = $ppp;
            } else {
                $qty = 1.0;
                $unitPrice = $ppm;
            }

            $positionRaw = trim((string) ($item->position ?? ''));
            $positionLabel = $positionRaw !== '' ? __($positionRaw) : '';
            $desc = trim($positionLabel . ' — ' . trim((string) ($item->working_hours ?? '')));
            if ($desc === ' — ' || $desc === '') {
                $desc = $positionLabel !== '' ? $positionLabel : (string) __('ค่าบริการรายเดือน');
            }
            if (mb_strlen($desc) > 500) {
                $desc = mb_substr($desc, 0, 497) . '...';
            }

            $children[] = [
                'description' => $desc,
                'quantity' => max(0.01, $qty),
                'unit_price' => max(0.0, $unitPrice),
                'notes' => null,
            ];
        }

        if ($children === []) {
            $children[] = [
                'description' => __('ตามสัญญาเลขที่') . ' ' . $contract->contract_no,
                'quantity' => 1.0,
                'unit_price' => max(0.0, (float) ($contract->subtotal_amount ?? 0)),
                'notes' => null,
            ];
        }

        $siteLabelForNotes = ($clientLocationId !== null) ? trim((string) $contract->employer_site_label) : '';
        $noteParts = [];
        if ($siteLabelForNotes !== '') {
            $noteParts[] = __('ไซต์หลัก') . ': ' . $siteLabelForNotes;
        }
        $customNote = trim(strip_tags((string) ($contract->invoice_note ?? '')));
        if ($customNote !== '') {
            $noteParts[] = Str::limit($customNote, 2000, '…');
        }
        $groupNotes = $noteParts !== [] ? implode(' | ', $noteParts) : null;

        $billingMonthRef = $contract->contract_date
            ? Carbon::parse($contract->contract_date)
            : Carbon::now();
        $groupDescription = __('ค่าใช้บริการรักษาความปลอดภัยประจำเดือน') . ' ' . $this->thaiMonthAbbrevBeShortYear($billingMonthRef);

        $data = [
            'invoice_date' => $contract->contract_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
            'customer_name' => $contract->employer_company_name,
            'customer_address' => $contract->employer_address,
            'customer_tax_id' => $taxId !== '' ? $taxId : null,
            'client_id' => $clientId,
            'client_location_id' => $clientLocationId,
            'vat_included' => (float) ($contract->vat_rate ?? 0) > 0,
            'period_start_date' => $contract->contract_start_date?->format('Y-m-d'),
            'period_end_date' => $contract->contract_end_date?->format('Y-m-d'),
            'groups' => [
                [
                    'description' => $groupDescription,
                    'notes' => $groupNotes,
                    'is_deduction' => false,
                    'children' => $children,
                ],
            ],
        ];
        // รายการข้างบนเป็นราคาก่อนหักส่วนลดที่ผู้บริหารให้ไว้ในสัญญา
        if ($contract->items->isNotEmpty() && (float) $contract->discount_amount > 0) {
            $data['groups'][] = [
                'description' => (string) __('ส่วนลดตามสัญญา'),
                'notes' => null,
                'is_deduction' => true,
                'children' => [['description' => (string) __('ส่วนลดค่าบริการ'), 'quantity' => 1.0, 'unit_price' => (float) $contract->discount_amount, 'notes' => null]],
            ];
        }

        $this->validateStore($data, $parentId);

        return $this->create($data, $parentId);
    }

    /**
     * ป้ายเดือนแบบย่อ เช่น ก.พ.69 (เดือนกุมภาพันธ์ พ.ศ. 2569)
     */
    private function thaiMonthAbbrevBeShortYear(Carbon $date): string
    {
        $abbr = [
            1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.', 5 => 'พ.ค.', 6 => 'มิ.ย.',
            7 => 'ก.ค.', 8 => 'ส.ค.', 9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.',
        ];
        $month = (int) $date->format('n');
        $beYear = (int) $date->format('Y') + 543;

        return ($abbr[$month] ?? $date->format('m')) . ($beYear % 100);
    }
}
