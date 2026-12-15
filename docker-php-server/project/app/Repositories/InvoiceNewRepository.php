<?php

namespace App\Repositories;

use App\Models\InvoiceNew;
use App\Models\InvoiceNewItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class InvoiceNewRepository
{
    /**
     * @param  array{status?: string, date_from?: string, date_to?: string, ref_no?: string}  $filters
     */
    public function getByParentId(int $parentId, ?int $clientId = null, array $filters = []): Collection
    {
        $query = InvoiceNew::with([
            'items',
            'clientLocation:id,site_name,location',
        ])
            ->where('parent_id', $parentId)
            ->orderBy('id', 'desc');

        if ($clientId !== null) {
            $query->where('client_id', $clientId);
        }

        if (! empty($filters['status']) && in_array($filters['status'], ['pending', 'completed'], true)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('invoice_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('invoice_date', '<=', $filters['date_to']);
        }

        $refNo = isset($filters['ref_no']) ? trim((string) $filters['ref_no']) : '';
        if ($refNo !== '') {
            $needle = '%'.addcslashes($refNo, '%_\\').'%';
            $query->where(function ($w) use ($needle, $refNo) {
                $w->where('ref_no', 'like', $needle)
                    ->orWhere('book_no', 'like', $needle)
                    ->orWhere('customer_name', 'like', $needle);
                if (ctype_digit($refNo)) {
                    $w->orWhere('invoice_prefix_id', (int) $refNo);
                }
            });
        }

        return $query->get();
    }

    /**
     * @param  array{status?: string, date_from?: string, date_to?: string, ref_no?: string}  $filters
     */
    public function paginateByParentId(int $parentId, ?int $clientId = null, array $filters = []): LengthAwarePaginator
    {
        $query = InvoiceNew::with([
            'items',
            'clientLocation:id,site_name,location',
        ])
            ->where('parent_id', $parentId)
            ->orderBy('id', 'desc');

        if ($clientId !== null) {
            $query->where('client_id', $clientId);
        }

        if (! empty($filters['status']) && in_array($filters['status'], ['pending', 'completed'], true)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('invoice_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('invoice_date', '<=', $filters['date_to']);
        }

        $refNo = isset($filters['ref_no']) ? trim((string) $filters['ref_no']) : '';
        if ($refNo !== '') {
            $needle = '%'.addcslashes($refNo, '%_\\').'%';
            $query->where(function ($w) use ($needle, $refNo) {
                $w->where('ref_no', 'like', $needle)
                    ->orWhere('book_no', 'like', $needle)
                    ->orWhere('customer_name', 'like', $needle);
                if (ctype_digit($refNo)) {
                    $w->orWhere('invoice_prefix_id', (int) $refNo);
                }
            });
        }

        return $query->paginate(datatableListPerPage())->withQueryString();
    }

    public function findById(int $id, ?int $parentId = null): ?InvoiceNew
    {
        $query = InvoiceNew::with(['items', 'clientLocation']);

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        }

        return $query->find($id);
    }

    /**
     * ค้นหาใบวางบิลสำหรับเลือกคัดลอกข้อมูลลงฟอร์ม (Select2)
     *
     * @return Collection<int, InvoiceNew>
     */
    public function searchForFormCopy(int $parentId, ?string $term, ?int $excludeInvoiceId = null, int $limit = 30): Collection
    {
        $query = InvoiceNew::query()
            ->with('client')
            ->where('parent_id', $parentId)
            ->orderByDesc('id')
            ->limit($limit);

        if ($excludeInvoiceId !== null && $excludeInvoiceId > 0) {
            $query->where('id', '!=', $excludeInvoiceId);
        }

        $t = $term !== null ? trim($term) : '';
        if ($t !== '') {
            $needle = '%' . addcslashes($t, '%_\\') . '%';
            $query->where(function ($w) use ($needle) {
                $w->where('ref_no', 'like', $needle)
                    ->orWhere('customer_name', 'like', $needle)
                    ->orWhere('book_no', 'like', $needle);
            });
        }

        return $query->get(['id', 'ref_no', 'invoice_prefix_id', 'customer_name', 'invoice_date', 'client_id']);
    }

    public function create(array $data): InvoiceNew
    {
        return InvoiceNew::create($data);
    }

    public function update(InvoiceNew $invoice, array $data): InvoiceNew
    {
        $invoice->update($data);
        return $invoice->fresh();
    }

    public function delete(InvoiceNew $invoice): bool
    {
        return $invoice->delete();
    }

    public function syncItems(InvoiceNew $invoice, array $groups): void
    {
        InvoiceNewItem::where('invoice_new_id', $invoice->id)->delete();

        $sortOrder = 0;
        foreach ($groups as $group) {
            $isDeduction = !empty($group['is_deduction']);
            $parent = $invoice->items()->create([
                'parent_id' => null,
                'sort_order' => $sortOrder++,
                'description' => $group['description'] ?? '',
                'quantity' => 0,
                'unit_price' => 0,
                'amount' => 0,
                'is_deduction' => $isDeduction,
                'notes' => $group['notes'] ?? null,
                'notes_extra' => $group['notes_extra'] ?? null,
            ]);

            $children = $group['children'] ?? [];
            foreach (array_values($children) as $ci => $child) {
                $qty = (float) ($child['quantity'] ?? 1);
                $price = (float) ($child['unit_price'] ?? 0);
                $amount = $qty * $price;
                $childDesc = $isDeduction ? ($group['description'] ?? '') : ($child['description'] ?? '');

                InvoiceNewItem::create([
                    'invoice_new_id' => $invoice->id,
                    'parent_id' => $parent->id,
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
