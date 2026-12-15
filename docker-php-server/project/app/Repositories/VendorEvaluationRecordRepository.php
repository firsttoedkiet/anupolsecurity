<?php

namespace App\Repositories;

use App\Models\VendorEvaluationRecord;
use App\Models\VendorSelection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class VendorEvaluationRecordRepository
{
    public function findForParent(int $id, int $parentId): ?VendorEvaluationRecord
    {
        return VendorEvaluationRecord::query()
            ->where('parent_id', $parentId)
            ->with(['lines'])
            ->find($id);
    }

    /**
     * @return LengthAwarePaginator<int, VendorEvaluationRecord>
     */
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return VendorEvaluationRecord::query()
            ->where('parent_id', $parentId)
            ->with(['lines'])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * @return Collection<int, VendorSelection>
     */
    public function vendorSelectionsForLink(int $parentId)
    {
        return VendorSelection::query()
            ->where('parent_id', $parentId)
            ->where('selection_result', 'pass')
            ->orderBy('company_name')
            ->get(['id', 'document_no', 'company_name', 'products_services']);
    }
}
