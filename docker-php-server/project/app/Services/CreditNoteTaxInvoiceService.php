<?php

namespace App\Services;

use App\Models\ClientLocation;
use App\Models\CreditNoteTaxInvoice;
use App\Models\Receipt;
use App\Models\User;
use App\Repositories\ClientLocationRepository;
use App\Repositories\CreditNoteTaxInvoiceRepository;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CreditNoteTaxInvoiceService
{
    public function __construct(
        protected CreditNoteTaxInvoiceRepository $repository,
        protected ClientLocationRepository $clientLocationRepository
    ) {
    }

    public function getList(int $parentId, ?int $clientId = null): Collection
    {
        return $this->repository->getByParentId($parentId, $clientId);
    }

    public function paginateList(int $parentId, ?int $clientId = null): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return $this->repository->paginateByParentId($parentId, $clientId);
    }

    public function find(int $id, ?int $parentId = null): ?CreditNoteTaxInvoice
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

    public function getReceiptsForSelect(int $parentId): Collection
    {
        return Receipt::where('parent_id', $parentId)
            ->with('client')
            ->orderBy('id', 'desc')
            ->get()
            ->mapWithKeys(function ($rc) {
                $label = ($rc->ref_no ?? 'R' . $rc->receipt_prefix_id) . ' - ' . $rc->getDisplayCustomerName();

                return [$rc->id => $label];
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
                'is_deduction' => !empty($group->is_deduction),
                'children' => $children,
            ];
        }

        return [
            'client_id' => $invoice->client_id,
            'client_location_id' => $invoice->client_location_id ? (int) $invoice->client_location_id : null,
            'customer_name' => $invoice->customer_name ?? $invoice->getDisplayCustomerName(),
            'customer_address' => $invoice->customer_address ?? $invoice->getDisplayCustomerAddress(),
            'customer_tax_id' => $invoice->customer_tax_id ?? $invoice->getDisplayCustomerTaxId(),
            'vat_included' => (bool) ($invoice->vat_included ?? true),
            'period_start_date' => $invoice->period_start_date?->format('Y-m-d'),
            'period_end_date' => $invoice->period_end_date?->format('Y-m-d'),
            'invoice_new_id' => (int) $invoice->id,
            'receipt_id' => null,
            'groups' => $groups,
        ];
    }

    public function getReceiptDetails(int $receiptId, int $parentId): ?array
    {
        $receipt = Receipt::where('id', $receiptId)
            ->where('parent_id', $parentId)
            ->with([
                'items' => fn ($q) => $q->whereNull('parent_id')->orderBy('sort_order'),
                'items.children',
                'items.invoiceNew',
            ])
            ->first();

        if (!$receipt) {
            return null;
        }

        $groups = [];
        foreach ($receipt->items as $group) {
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
                'is_deduction' => !empty($group->is_deduction),
                'invoice_new_id' => $group->invoice_new_id ? (int) $group->invoice_new_id : null,
                'children' => $children,
            ];
        }

        return [
            'client_id' => $receipt->client_id,
            'client_location_id' => $receipt->client_location_id ? (int) $receipt->client_location_id : null,
            'customer_name' => $receipt->getDisplayCustomerName(),
            'customer_address' => $receipt->getDisplayCustomerAddress(),
            'customer_tax_id' => $receipt->getDisplayCustomerTaxId(),
            'vat_included' => (bool) ($receipt->vat_included ?? true),
            'period_start_date' => $receipt->period_start_date?->format('Y-m-d'),
            'period_end_date' => $receipt->period_end_date?->format('Y-m-d'),
            'invoice_new_id' => $receipt->invoice_new_id ? (int) $receipt->invoice_new_id : null,
            'receipt_id' => (int) $receipt->id,
            'groups' => $groups,
        ];
    }

    public function create(array $data, int $parentId): CreditNoteTaxInvoice
    {
        $data['parent_id'] = $parentId;
        // TOR MK-06: จองเลขด้วย lock ป้องกันรันชนกันแล้วชน unique index
        $data['credit_note_prefix_id'] = nextNumericSequenceValue(CreditNoteTaxInvoice::class, 'credit_note_prefix_id', $parentId);
        $data['book_no'] = $data['book_no'] ?? '001';
        $data['ref_no'] = $data['ref_no'] ?? getCreditNoteTaxInvoiceRefNo();
        $data['status'] = CreditNoteTaxInvoice::STATUS_PENDING;
        // TOR SYS-02: บันทึกผู้จัดทำเพื่อกันการอนุมัติเอกสารของตนเอง
        $data['created_by'] = \Auth::check() ? \Auth::id() : null;

        if (!empty($data['groups'])) {
            $locId = $data['client_location_id'] ?? null;
            $locId = ($locId !== null && $locId !== '') ? (int) $locId : null;
            $data['groups'] = $this->syncMainSiteInContractReferenceNotes($data['groups'], $locId);
        }

        $groups = $data['groups'] ?? [];
        unset($data['groups']);

        $document = $this->repository->create($data);

        if (!empty($groups)) {
            $this->repository->syncItems($document, $groups);
        }

        return $document->load('items.invoiceNew');
    }

    public function update(CreditNoteTaxInvoice $document, array $data): CreditNoteTaxInvoice
    {
        if (($data['status'] ?? null) === CreditNoteTaxInvoice::STATUS_COMPLETED) {
            FinanceDocumentSignatureService::assertReadyToApprove($document);
        }

        if (isset($data['groups'])) {
            $locId = $data['client_location_id'] ?? null;
            $locId = ($locId !== null && $locId !== '') ? (int) $locId : null;
            $data['groups'] = $this->syncMainSiteInContractReferenceNotes($data['groups'], $locId);
        }

        $groups = $data['groups'] ?? null;
        unset($data['groups']);

        $this->repository->update($document, $data);

        if ($groups !== null) {
            $this->repository->syncItems($document->fresh(), $groups);
        }

        return $document->fresh()->load('items.invoiceNew');
    }

    /**
     * อนุมัติเอกสาร (สถานะ pending → completed)
     *
     * @return bool true เมื่อมีการอัปเดต, false เมื่อไม่ใช่ pending แล้ว
     */
    public function approveCreditNote(CreditNoteTaxInvoice $document): bool
    {
        if (($document->status ?? CreditNoteTaxInvoice::STATUS_PENDING) !== CreditNoteTaxInvoice::STATUS_PENDING) {
            return false;
        }
        FinanceDocumentSignatureService::assertReadyToApprove($document);

        $this->repository->update($document, [
            'status' => CreditNoteTaxInvoice::STATUS_COMPLETED,
        ]);

        return true;
    }

    /**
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

    public function delete(CreditNoteTaxInvoice $document): bool
    {
        return $this->repository->delete($document);
    }

    public function complete(CreditNoteTaxInvoice $document, string $attachmentPath): CreditNoteTaxInvoice
    {
        return $this->repository->update($document, [
            'attachment' => $attachmentPath,
            'status' => CreditNoteTaxInvoice::STATUS_COMPLETED,
        ]);
    }

    public function validateStore(array $data, int $parentId): void
    {
        $rules = [
            'receipt_date' => 'required|date',
            'customer_name' => 'nullable|string|max:255',
            'customer_address' => 'nullable|string',
            'customer_tax_id' => 'nullable|string|max:50',
            'client_id' => 'nullable|exists:users,id',
            'client_location_id' => 'nullable|integer|exists:client_locations,id',
            'invoice_new_id' => 'nullable|exists:invoice_new,id',
            'receipt_id' => 'nullable|exists:receipts,id',
            'book_no' => 'nullable|string|max:20',
            'ref_no' => 'nullable|string|max:50',
            'vat_included' => 'nullable|boolean',
            'period_start_date' => 'nullable|date',
            'period_end_date' => 'nullable|date',
            'status' => 'nullable|in:pending,completed',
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
                $locId = null;
            } else {
                $locId = (int) $locId;
            }
            $clientUserId = !empty($data['client_id']) ? (int) $data['client_id'] : null;
            if ($locId !== null && $clientUserId === null) {
                $v->errors()->add('client_location_id', __('เลือกลูกค้าก่อนเมื่อระบุไซต์'));
            }
            if ($locId !== null && $clientUserId !== null
                && !$this->clientLocationRepository->belongsToClientUser($locId, $clientUserId, $parentId)) {
                $v->errors()->add('client_location_id', __('ไซต์ที่เลือกไม่ตรงกับลูกค้า'));
            }

            $receiptId = !empty($data['receipt_id']) ? (int) $data['receipt_id'] : null;
            if ($receiptId !== null) {
                $exists = Receipt::where('id', $receiptId)->where('parent_id', $parentId)->exists();
                if (!$exists) {
                    $v->errors()->add('receipt_id', __('ใบรับที่อ้างอิงไม่ถูกต้อง'));
                }
            }

            $invId = !empty($data['invoice_new_id']) ? (int) $data['invoice_new_id'] : null;
            if ($invId !== null) {
                $existsInv = \App\Models\InvoiceNew::where('id', $invId)->where('parent_id', $parentId)->exists();
                if (!$existsInv) {
                    $v->errors()->add('invoice_new_id', __('The selected invoice is invalid.'));
                }
            }
        });

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }
    }

    public function validateUpdate(array $data, int $parentId): void
    {
        $this->validateStore($data, $parentId);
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
}
