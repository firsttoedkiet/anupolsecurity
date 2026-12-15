<?php

namespace App\Repositories;

use App\Models\ObjectiveReport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ObjectiveReportRepository
{
    public function paginateForParent(int $parentId, int $perPage = 15): LengthAwarePaginator
    {
        return ObjectiveReport::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentWithRelationsOrFail(int $id, int $parentId): ObjectiveReport
    {
        return ObjectiveReport::query()
            ->with(['performanceRows', 'analysisRows'])
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): ObjectiveReport
    {
        return ObjectiveReport::query()->create($attributes);
    }

    public function update(ObjectiveReport $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(ObjectiveReport $model): ?bool
    {
        return $model->delete();
    }
}
