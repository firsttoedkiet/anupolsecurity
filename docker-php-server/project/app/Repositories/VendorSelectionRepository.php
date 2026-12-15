<?php

namespace App\Repositories;

use App\Models\VendorSelection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class VendorSelectionRepository
{
    public function findForParent(int $id, int $parentId): ?VendorSelection
    {
        return VendorSelection::query()
            ->where('parent_id', $parentId)
            ->find($id);
    }

    /**
     * @return LengthAwarePaginator<int, VendorSelection>
     */
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return VendorSelection::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Approved vendor rows for AVL report: selection passed, filtered by Gregorian year of informant_date.
     *
     * @return Collection<int, VendorSelection>
     */
    public function approvedForAvlByInformantYear(int $parentId, int $calendarYearCe): Collection
    {
        return VendorSelection::query()
            ->where('parent_id', $parentId)
            ->where('selection_result', 'pass')
            ->whereYear('informant_date', $calendarYearCe)
            ->orderBy('document_no')
            ->get();
    }
}
