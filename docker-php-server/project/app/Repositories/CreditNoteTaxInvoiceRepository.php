<?php

namespace App\Repositories;

use App\Models\CreditNoteTaxInvoice;
use App\Models\CreditNoteTaxInvoiceItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CreditNoteTaxInvoiceRepository
{
    public function getByParentId(int $parentId, ?int $clientId = null): Collection
    {
        $query = CreditNoteTaxInvoice::with('items')
            ->where('parent_id', $parentId)
            ->orderBy('id', 'desc');

        if ($clientId !== null) {
            $query->where('client_id', $clientId);
        }

        return $query->get();
    }

    public function paginateByParentId(int $parentId, ?int $clientId = null): LengthAwarePaginator
    {
        $query = CreditNoteTaxInvoice::with('items')
            ->where('parent_id', $parentId)
            ->orderBy('id', 'desc');

        if ($clientId !== null) {
            $query->where('client_id', $clientId);
        }

        return $query->paginate(datatableListPerPage())->withQueryString();
    }

    public function findById(int $id, ?int $parentId = null): ?CreditNoteTaxInvoice
    {
        $query = CreditNoteTaxInvoice::with([
            'clientLocation',
            'invoiceNew.clientLocation',
            'receipt.clientLocation',
            'items.children',
            'items.invoiceNew',
        ]);

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        }

        return $query->find($id);
    }

    public function create(array $data): CreditNoteTaxInvoice
    {
        return CreditNoteTaxInvoice::create($data);
    }

    public function update(CreditNoteTaxInvoice $document, array $data): CreditNoteTaxInvoice
    {
        $document->update($data);

        return $document->fresh();
    }

    public function delete(CreditNoteTaxInvoice $document): bool
    {
        return $document->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $groups
     */
    public function syncItems(CreditNoteTaxInvoice $document, array $groups): void
    {
        CreditNoteTaxInvoiceItem::where('credit_note_tax_invoice_id', $document->id)->delete();

        $sortOrder = 0;
        foreach ($groups as $group) {
            $isDeduction = !empty($group['is_deduction']);
            $parent = $document->items()->create([
                'parent_id' => null,
                'invoice_new_id' => !empty($group['invoice_new_id']) ? (int) $group['invoice_new_id'] : null,
                'sort_order' => $sortOrder++,
                'description' => $group['description'] ?? '',
                'quantity' => 0,
                'unit_price' => 0,
                'amount' => 0,
                'is_deduction' => $isDeduction,
                'notes' => $group['notes'] ?? null,
            ]);
            $children = $group['children'] ?? [];
            foreach (array_values($children) as $ci => $child) {
                $qty = (float) ($child['quantity'] ?? 1);
                $price = (float) ($child['unit_price'] ?? 0);
                $amount = $qty * $price;
                $childDesc = $isDeduction ? ($group['description'] ?? '') : ($child['description'] ?? '');

                CreditNoteTaxInvoiceItem::create([
                    'credit_note_tax_invoice_id' => $document->id,
                    'parent_id' => $parent->id,
                    'invoice_new_id' => null,
                    'sort_order' => $ci,
                    'description' => $childDesc,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'amount' => $amount,
                    'is_deduction' => $isDeduction,
                    'notes' => $child['notes'] ?? null,
                ]);
            }
        }
    }
}
