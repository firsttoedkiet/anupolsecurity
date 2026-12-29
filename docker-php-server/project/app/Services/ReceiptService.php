<?php

namespace App\Services;

use App\Exceptions\MissingAuthorizedSignatureException;
use App\Models\ClientLocation;
use App\Models\InvoiceNew;
use App\Models\Receipt;
use App\Models\User;
use App\Repositories\ClientLocationRepository;
use App\Repositories\ReceiptRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ReceiptService
{
    public function __construct(
        protected ReceiptRepository $repository,
        protected ClientLocationRepository $clientLocationRepository
    ) {
    }

    /**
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
     * ผลรวมยอดเงิน (total_amount จาก getTotals) ของรายการในตาราง index
     *
     * @param  iterable<int, Receipt>  $receipts
     */
    public function sumTotalAmountForReceipts(iterable $receipts): float
    {
        $sum = 0.0;
        foreach ($receipts as $receipt) {
            $sum += (float) ($receipt->getTotals()['total_amount'] ?? 0);
        }

        return $sum;
    }

    public function find(int $id, ?int $parentId = null): ?Receipt
    {
        return $this->repository->findById($id, $parentId);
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

    public function getInvoicesForSelect(int $parentId): Collection
    {
        return \App\Models\InvoiceNew::where('parent_id', $parentId)
            ->with('clientLocation')
            ->orderBy('id', 'desc')
            ->get()
            ->mapWithKeys(function ($inv) {
                $label = ($inv->ref_no ?? invoiceNewPrefix() . $inv->invoice_prefix_id) . ' - ' . ($inv->getDisplayCustomerName());
                $site = trim((string) $inv->main_site_label);
                if ($site !== '') {
                    $label .= ' (' . __('ไซต์หลัก') . ': ' . $site . ')';
                }

                return [$inv->id => $label];
            })
            ->prepend(__('-- ไม่อ้างอิง --'), '');
    }

    public function getInvoiceDetails(int $invoiceId, int $parentId): ?array
    {
        $invoice = \App\Models\InvoiceNew::where('id', $invoiceId)
            ->where('parent_id', $parentId)
            ->with(['items.children', 'clientLocation'])
            ->first();

        if (!$invoice) {
            return null;
        }

        $groups = [];
        foreach ($invoice->items as $group) {
            $children = [];
            foreach ($group->children as $child) {
                $children[] = [
                    'description' => $child->description,
                    'quantity' => (float) $child->quantity,
                    'unit_price' => (float) $child->unit_price,
                    'amount' => (float) $child->amount,
                ];
            }
            $groups[] = [
                'description' => $group->description,
                'notes' => $group->notes ?? '',
                'notes_extra' => $group->notes_extra ?? '',
                'is_deduction' => !empty($group->is_deduction),
                'children' => $children,
            ];
        }

        return [
            'client_id' => $invoice->client_id,
            'client_location_id' => $invoice->client_location_id ? (int) $invoice->client_location_id : null,
            'ref_no' => $invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id,
            'receipt_ref_no' => getReceiptRefNoFromInvoiceRef(
                $invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id
            ),
            'customer_name' => $invoice->customer_name ?? $invoice->getDisplayCustomerName(),
            'customer_address' => $invoice->customer_address ?? $invoice->getDisplayCustomerAddress(),
            'customer_tax_id' => $invoice->customer_tax_id ?? $invoice->getDisplayCustomerTaxId(),
            'vat_included' => (bool) ($invoice->vat_included ?? true),
            'period_start_date' => $invoice->period_start_date?->format('Y-m-d'),
            'period_end_date' => $invoice->period_end_date?->format('Y-m-d'),
            'groups' => $groups,
        ];
    }

    /**
     * สร้างใบรับอัตโนมัติจากใบวางบิลครั้งแรกเท่านั้น (ต่อ invoice_new_id + parent_id)
     *
     * @return Receipt|null เมื่อสร้างใหม่หรือมีใบรับที่ผูกแล้ว — null เมื่อข้อมูลไม่พร้อมหรือ validate ไม่ผ่าน
     */
    public function ensureReceiptFromInvoiceNew(InvoiceNew $invoice, int $parentId): ?Receipt
    {
        $invoice = $invoice->fresh(['items.children']);
        if (!$invoice || (int) $invoice->parent_id !== $parentId) {
            return null;
        }

        $existing = Receipt::query()
            ->where('parent_id', $parentId)
            ->where('invoice_new_id', $invoice->id)
            ->first();
        if ($existing) {
            return $existing;
        }

        $details = $this->getInvoiceDetails($invoice->id, $parentId);
        if ($details === null || empty($details['groups'])) {
            return null;
        }

        foreach ($details['groups'] as $i => $group) {
            $details['groups'][$i]['invoice_new_id'] = $invoice->id;
        }

        $data = array_merge($details, [
            'invoice_new_id' => $invoice->id,
            'receipt_date' => $invoice->receipt_date?->format('Y-m-d')
                ?? $invoice->invoice_date?->format('Y-m-d')
                ?? now()->format('Y-m-d'),
        ]);

        try {
            $this->validateStore($data, $parentId);
        } catch (ValidationException $e) {
            Log::warning('ensureReceiptFromInvoiceNew: validation failed', [
                'invoice_new_id' => $invoice->id,
                'parent_id' => $parentId,
                'errors' => $e->errors(),
            ]);

            return null;
        }

        return $this->create($data, $parentId);
    }

    /**
     * อัปเดตใบเสร็จที่ผูกกับใบวางบิลให้ตรงกับข้อมูลล่าสุด (รายการ/ราคา/ลูกค้า)
     */
    public function syncLinkedReceiptFromInvoiceNew(InvoiceNew $invoice, int $parentId): ?Receipt
    {
        $invoice = $invoice->fresh(['items.children']);
        if (! $invoice || (int) $invoice->parent_id !== $parentId) {
            return null;
        }

        $receipt = Receipt::query()
            ->where('parent_id', $parentId)
            ->where('invoice_new_id', $invoice->id)
            ->first();

        if (! $receipt) {
            return $this->ensureReceiptFromInvoiceNew($invoice, $parentId);
        }

        $details = $this->getInvoiceDetails($invoice->id, $parentId);
        if ($details === null || empty($details['groups'])) {
            return $receipt;
        }

        foreach ($details['groups'] as $i => $group) {
            $details['groups'][$i]['invoice_new_id'] = $invoice->id;
        }

        $locId = $details['client_location_id'] ?? null;
        $groups = $this->syncMainSiteInContractReferenceNotes($details['groups'], $locId);

        $header = [
            'client_id' => $details['client_id'],
            'client_location_id' => $details['client_location_id'],
            'customer_name' => $details['customer_name'],
            'customer_address' => $details['customer_address'],
            'customer_tax_id' => $details['customer_tax_id'],
            'vat_included' => $details['vat_included'],
            'period_start_date' => $details['period_start_date'],
            'period_end_date' => $details['period_end_date'],
            'receipt_date' => $invoice->receipt_date?->format('Y-m-d')
                ?? $invoice->invoice_date?->format('Y-m-d')
                ?? $receipt->receipt_date?->format('Y-m-d'),
        ];

        $expectedRef = getReceiptRefNoFromInvoiceRef(
            (string) ($invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id)
        );
        if ($expectedRef !== null) {
            $taken = Receipt::query()
                ->where('parent_id', $parentId)
                ->where('ref_no', $expectedRef)
                ->where('id', '!=', $receipt->id)
                ->exists();
            if (! $taken) {
                $header['ref_no'] = $expectedRef;
            }
        }

        $this->repository->update($receipt, $header);
        $this->repository->syncItems($receipt->fresh(), $groups);

        return $receipt->fresh()->load('items.invoiceNew');
    }

    public function create(array $data, int $parentId): Receipt
    {
        $data['parent_id'] = $parentId;
        // TOR MK-06: จองเลขด้วย lock ป้องกันรันชนกันแล้วชน unique index
        $data['receipt_prefix_id'] = nextNumericSequenceValue(Receipt::class, 'receipt_prefix_id', $parentId);
        $data['book_no'] = $data['book_no'] ?? '001';
        $data['ref_no'] = $data['ref_no'] ?? $this->resolveReceiptRefNo($data, $parentId);
        $data['status'] = Receipt::STATUS_PENDING;
        // TOR SYS-02: บันทึกผู้จัดทำเพื่อกันการอนุมัติเอกสารของตนเอง
        $data['created_by'] = \Auth::check() ? \Auth::id() : null;

        if (!empty($data['groups'])) {
            $locId = $data['client_location_id'] ?? null;
            $locId = ($locId !== null && $locId !== '') ? (int) $locId : null;
            $data['groups'] = $this->syncMainSiteInContractReferenceNotes($data['groups'], $locId);
        }

        $receipt = $this->repository->create($data);

        if (!empty($data['groups'])) {
            $this->repository->syncItems($receipt, $data['groups']);
        }

        return $receipt->load('items.invoiceNew');
    }

    /**
     * วันที่อ้างอิงสำหรับรันเลขที่ใบเสร็จ (RYYMM) — ใช้ receipt_date ถ้ามี
     */
    private function resolveReceiptRefNoDate(array $data): ?Carbon
    {
        if (empty($data['receipt_date'])) {
            return null;
        }

        try {
            return Carbon::parse($data['receipt_date'], config('app.timezone', 'Asia/Bangkok'));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * เลขที่ใบเสร็จ: ถ้าอ้างอิงใบวางบิล ใช้ R + เลขที่ใบวางบิล (เช่น 6906-001 → R6906-001)
     */
    public function resolveReceiptRefNo(array $data, int $parentId): string
    {
        $invoiceId = ! empty($data['invoice_new_id']) ? (int) $data['invoice_new_id'] : null;

        if (! $invoiceId && ! empty($data['groups'])) {
            foreach ($data['groups'] as $group) {
                if (! empty($group['invoice_new_id'])) {
                    $invoiceId = (int) $group['invoice_new_id'];
                    break;
                }
            }
        }

        if ($invoiceId) {
            $invoice = InvoiceNew::query()
                ->where('parent_id', $parentId)
                ->find($invoiceId);

            if ($invoice) {
                $invoiceRef = trim((string) ($invoice->ref_no ?? ''));
                if ($invoiceRef === '') {
                    $invoiceRef = trim((string) (invoiceNewPrefix() . $invoice->invoice_prefix_id));
                }

                $receiptRef = getReceiptRefNoFromInvoiceRef($invoiceRef);
                if ($receiptRef !== null) {
                    $taken = Receipt::query()
                        ->where('parent_id', $parentId)
                        ->where('ref_no', $receiptRef)
                        ->exists();

                    if (! $taken) {
                        return $receiptRef;
                    }
                }
            }
        }

        return getReceiptRefNo($this->resolveReceiptRefNoDate($data));
    }

    public function update(Receipt $receipt, array $data): Receipt
    {
        if (($data['status'] ?? null) === Receipt::STATUS_COMPLETED) {
            FinanceDocumentSignatureService::assertReadyToApprove($receipt);
        }

        if (!canEditRefNo()) {
            unset($data['ref_no']);
        } elseif (isset($data['ref_no'])) {
            $data['ref_no'] = trim((string) $data['ref_no']) ?: null;
        }

        if (isset($data['groups'])) {
            $locId = $data['client_location_id'] ?? null;
            $locId = ($locId !== null && $locId !== '') ? (int) $locId : null;
            $data['groups'] = $this->syncMainSiteInContractReferenceNotes($data['groups'], $locId);
        }

        $this->repository->update($receipt, $data);

        if (isset($data['groups'])) {
            $this->repository->syncItems($receipt->fresh(), $data['groups']);
        }

        return $receipt->fresh()->load('items.invoiceNew');
    }

    /**
     * อนุมัติใบรับ (สถานะ pending → completed)
     *
     * @return bool true เมื่อมีการอัปเดต, false เมื่อไม่ใช่ pending แล้ว
     */
    public function approveReceipt(Receipt $receipt): bool
    {
        if (($receipt->status ?? Receipt::STATUS_PENDING) !== Receipt::STATUS_PENDING) {
            return false;
        }
        FinanceDocumentSignatureService::assertReadyToApprove($receipt);

        $this->repository->update($receipt, [
            'status' => Receipt::STATUS_COMPLETED,
        ]);

        return true;
    }

    /**
     * @return array{approved: int, skipped: int, errors: list<string>}
     */
    public function bulkApproveReceipts(array $encryptedIds, int $parentId, ?int $clientUserId = null): array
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
                $receiptId = (int) Crypt::decrypt($encId);
            } catch (\Throwable $e) {
                $errors[] = __('Invalid receipt selection.');
                continue;
            }

            $receipt = $this->find($receiptId, $parentId);
            if (! $receipt) {
                $errors[] = __('Receipt not found.') . ' #' . $receiptId;
                continue;
            }

            if ($clientUserId !== null && (int) $receipt->client_id !== $clientUserId) {
                $errors[] = __('Permission Denied.');
                continue;
            }

            // TOR SYS-02: ห้ามผู้จัดทำอนุมัติเอง (ข้ามเฉพาะแถวที่บันทึกผู้จัดทำไว้)
            if ($receipt->created_by !== null && (int) $receipt->created_by === (int) \Auth::id()) {
                $skipped++;
                continue;
            }

            try {
                $this->approveReceipt($receipt) ? $approved++ : $skipped++;
            } catch (MissingAuthorizedSignatureException $e) {
                $errors[] = $e->getMessage();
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

    public function delete(Receipt $receipt): bool
    {
        return $this->repository->delete($receipt);
    }

    public function validateStore(array $data, int $parentId): void
    {
        $rules = [
            'receipt_date' => 'required|date',
            'payment_received_date' => 'nullable|date',
            'actual_received_amount' => 'nullable|numeric|min:0',
            'fee' => 'nullable|numeric',
            'customer_name' => 'nullable|string|max:255',
            'customer_address' => 'nullable|string',
            'customer_tax_id' => 'nullable|string|max:50',
            'client_id' => 'nullable|exists:users,id',
            'client_location_id' => 'nullable|integer|exists:client_locations,id',
            'invoice_new_id' => 'nullable|exists:invoice_new,id',
            'book_no' => 'nullable|string|max:20',
            'ref_no' => 'nullable|string|max:50',
            'vat_included' => 'nullable|boolean',
            'period_start_date' => 'nullable|date',
            'period_end_date' => 'nullable|date',
            'groups' => 'required|array|min:1',
            'groups.*.description' => 'required|string',
            'groups.*.invoice_new_id' => 'nullable|exists:invoice_new,id',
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

    public function validateUpdate(array $data, int $parentId, ?int $excludeReceiptId = null): void
    {
        $this->validateStore($data, $parentId);

        if (!canEditRefNo()) {
            return;
        }

        $refNo = trim((string) ($data['ref_no'] ?? ''));
        if ($refNo === '') {
            return;
        }

        $exists = Receipt::query()
            ->where('parent_id', $parentId)
            ->where('ref_no', $refNo)
            ->when($excludeReceiptId !== null, fn ($q) => $q->where('id', '!=', $excludeReceiptId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'ref_no' => __('เลขที่นี้ถูกใช้แล้ว'),
            ]);
        }
    }

    public function complete(Receipt $receipt, string $attachmentPath): Receipt
    {
        return $this->repository->update($receipt, [
            'attachment' => $attachmentPath,
        ]);
    }
}
