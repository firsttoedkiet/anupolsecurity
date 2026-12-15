<?php

namespace App\Repositories;

use App\Models\PatrolOperationPlan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PatrolOperationPlanRepository
{
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return PatrolOperationPlan::query()
            ->with(['rows.client'])
            ->where('parent_id', $parentId)
            ->orderBy('period_year_be', 'desc')
            ->orderBy('period_month', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }

    public function findForParentOrFail(int $id, int $parentId): PatrolOperationPlan
    {
        return PatrolOperationPlan::query()
            ->with(['rows.client'])
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): PatrolOperationPlan
    {
        return PatrolOperationPlan::query()->create($attributes);
    }

    public function update(PatrolOperationPlan $plan, array $attributes): bool
    {
        return $plan->update($attributes);
    }

    public function delete(PatrolOperationPlan $plan): ?bool
    {
        return $plan->delete();
    }
}
