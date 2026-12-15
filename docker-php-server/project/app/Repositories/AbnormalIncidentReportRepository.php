<?php

namespace App\Repositories;

use App\Models\AbnormalIncidentReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AbnormalIncidentReportRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return AbnormalIncidentReport::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('report_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): AbnormalIncidentReport
    {
        return AbnormalIncidentReport::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): AbnormalIncidentReport
    {
        return AbnormalIncidentReport::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(AbnormalIncidentReport $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(AbnormalIncidentReport $model): ?bool
    {
        return $model->delete();
    }
}
