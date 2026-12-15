<?php

namespace App\Repositories;

use App\Models\Receipt;
use App\Models\ReceiptItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ReceiptRepository
{
    /**
     * @param  array{status?: string, date_from?: string, date_to?: string, ref_no?: string}  $filters
     */
    public function getByParentId(int $parentId, ?int $clientId = null, array $filters = []): Collection
    {
        $query = Receipt::with([
            'items',
            'clientLocation:id,site_name,location',
            'invoiceNew:id,client_location_id,ref_no,book_no,invoice_prefix_id',
            'invoiceNew.clientLocation:id,site_name',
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
            $query->whereDate('receipt_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('receipt_date', '<=', $filters['date_to']);
        }

        $refNo = isset($filters['ref_no']) ? trim((string) $filters['ref_no']) : '';
        if ($refNo !== '') {
            $needle = '%'.addcslashes($refNo, '%_\\').'%';
            $query->where(function ($w) use ($needle, $refNo) {
                $w->where('ref_no', 'like', $needle)
                    ->orWhere('book_no', 'like', $needle)
                    ->orWhere('customer_name', 'like', $needle);
                if (ctype_digit($refNo)) {
                    $w->orWhere('receipt_prefix_id', (int) $refNo);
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
        $query = Receipt::with([
            'items',
            'clientLocation:id,site_name,location',
            'invoiceNew:id,client_location_id,ref_no,book_no,invoice_prefix_id',
            'invoiceNew.clientLocation:id,site_name',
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
            $query->whereDate('receipt_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('receipt_date', '<=', $filters['date_to']);
        }

        $refNo = isset($filters['ref_no']) ? trim((string) $filters['ref_no']) : '';
        if ($refNo !== '') {
            $needle = '%'.addcslashes($refNo, '%_\\').'%';
            $query->where(function ($w) use ($needle, $refNo) {
                $w->where('ref_no', 'like', $needle)
                    ->orWhere('book_no', 'like', $needle)
                    ->orWhere('customer_name', 'like', $needle);
                if (ctype_digit($refNo)) {
                    $w->orWhere('receipt_prefix_id', (int) $refNo);
                }
            });
        }

        return $query->paginate(datatableListPerPage())->withQueryString();
    }

    public function findById(int $id, ?int $parentId = null): ?Receipt
    {
        $query = Receipt::with(['clientLocation', 'invoiceNew.clientLocation', 'items.invoiceNew.clientLocation']);

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        }

        return $query->find($id);
    }

    public function create(array $data): Receipt
    {
        return Receipt::create($data);
    }

    public function update(Receipt $receipt, array $data): Receipt
    {
        $receipt->update($data);
        return $receipt->fresh();
    }

    public function delete(Receipt $receipt): bool
    {
        return $receipt->delete();
    }

    public function syncItems(Receipt $receipt, array $groups): void
    {
        ReceiptItem::where('receipt_id', $receipt->id)->delete();

        $sortOrder = 0;
        foreach ($groups as $group) {
            $isDeduction = !empty($group['is_deduction']);
            $parent = $receipt->items()->create([
                'parent_id' => null,
                'invoice_new_id' => !empty($group['invoice_new_id']) ? (int) $group['invoice_new_id'] : null,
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

                ReceiptItem::create([
                    'receipt_id' => $receipt->id,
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
