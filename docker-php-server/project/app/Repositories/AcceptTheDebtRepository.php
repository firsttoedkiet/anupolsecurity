<?php

namespace App\Repositories;

use App\Models\AcceptTheDebt;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AcceptTheDebtRepository
{
    public function getPaginatedByParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return AcceptTheDebt::where('parent_id', $parentId)
            ->orderBy('document_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }

    public function findByIdAndParent(int $id, int $parentId): ?AcceptTheDebt
    {
        return AcceptTheDebt::with('installments')
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->first();
    }

    public function getNextDocumentNo(int $parentId, string $year): string
    {
        $count = AcceptTheDebt::where('parent_id', $parentId)
            ->whereYear('document_date', $year)
            ->count();

        return sprintf('ATD-%s-%04d', $year, $count + 1);
    }
}
