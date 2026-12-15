<?php

namespace App\Repositories;

use App\Models\InternalAuditSchedule;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class InternalAuditScheduleRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return InternalAuditSchedule::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('prepared_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): InternalAuditSchedule
    {
        return InternalAuditSchedule::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): InternalAuditSchedule
    {
        return InternalAuditSchedule::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(InternalAuditSchedule $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(InternalAuditSchedule $model): ?bool
    {
        return $model->delete();
    }
}
