<?php

namespace App\Repositories;

use App\Models\GuardInspectionReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GuardInspectionReportRepository
{
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return GuardInspectionReport::query()
            ->with(['rows', 'operationsOfficer', 'client'])
            ->where('parent_id', $parentId)
            ->orderBy('inspection_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }

    public function findForParentOrFail(int $id, int $parentId): GuardInspectionReport
    {
        return GuardInspectionReport::query()
            ->with(['rows', 'operationsOfficer', 'client'])
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): GuardInspectionReport
    {
        return GuardInspectionReport::query()->create($attributes);
    }

    public function update(GuardInspectionReport $report, array $attributes): bool
    {
        return $report->update($attributes);
    }

    public function delete(GuardInspectionReport $report): ?bool
    {
        return $report->delete();
    }
}
