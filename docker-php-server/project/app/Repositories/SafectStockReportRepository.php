<?php

namespace App\Repositories;

use App\Models\SafectStockReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SafectStockReportRepository
{
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return SafectStockReport::query()
            ->with(['rows', 'client'])
            ->where('parent_id', $parentId)
            ->orderBy('year_be', 'desc')
            ->orderBy('month', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }

    public function findForParentOrFail(int $id, int $parentId): SafectStockReport
    {
        return SafectStockReport::query()
            ->with(['rows', 'client'])
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): SafectStockReport
    {
        return SafectStockReport::query()->create($attributes);
    }

    public function update(SafectStockReport $report, array $attributes): bool
    {
        return $report->update($attributes);
    }

    public function delete(SafectStockReport $report): ?bool
    {
        return $report->delete();
    }
}
