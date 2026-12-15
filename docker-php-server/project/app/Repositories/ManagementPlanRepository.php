<?php

namespace App\Repositories;

use App\Models\ManagementPlan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ManagementPlanRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return ManagementPlan::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): ManagementPlan
    {
        return ManagementPlan::query()
            ->with(['tasks'])
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): ManagementPlan
    {
        return ManagementPlan::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(ManagementPlan $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(ManagementPlan $model): ?bool
    {
        return $model->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $taskRows
     */
    public function replaceTasks(ManagementPlan $record, array $taskRows): void
    {
        $record->tasks()->delete();
        foreach ($taskRows as $i => $row) {
            $record->tasks()->create(array_merge($row, [
                'sort_order' => $i,
            ]));
        }
    }
}
