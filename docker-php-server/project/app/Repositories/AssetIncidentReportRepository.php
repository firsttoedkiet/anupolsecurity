<?php

namespace App\Repositories;

use App\Models\AssetIncidentReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AssetIncidentReportRepository
{
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return AssetIncidentReport::query()
            ->with(['client:id,name', 'reporter:id,name'])
            ->where('parent_id', $parentId)
            ->orderBy('report_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }

    public function findForParentOrFail(int $id, int $parentId): AssetIncidentReport
    {
        return AssetIncidentReport::query()
            ->with(['client:id,name', 'reporter:id,name'])
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): AssetIncidentReport
    {
        return AssetIncidentReport::query()->create($attributes);
    }

    public function update(AssetIncidentReport $report, array $attributes): bool
    {
        return $report->update($attributes);
    }

    public function delete(AssetIncidentReport $report): ?bool
    {
        return $report->delete();
    }
}
