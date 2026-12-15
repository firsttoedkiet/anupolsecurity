<?php

namespace App\Repositories;

use App\Models\PersonnelDevelopmentPlan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PersonnelDevelopmentPlanRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return PersonnelDevelopmentPlan::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): PersonnelDevelopmentPlan
    {
        return PersonnelDevelopmentPlan::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): PersonnelDevelopmentPlan
    {
        return PersonnelDevelopmentPlan::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(PersonnelDevelopmentPlan $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(PersonnelDevelopmentPlan $model): ?bool
    {
        return $model->delete();
    }
}
