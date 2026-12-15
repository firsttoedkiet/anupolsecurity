<?php

namespace App\Repositories;

use App\Models\InternalAuditPlan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class InternalAuditPlanRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return InternalAuditPlan::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): InternalAuditPlan
    {
        return InternalAuditPlan::query()
            ->with([
                'groups' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                'groups.rows' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            ])
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): InternalAuditPlan
    {
        return InternalAuditPlan::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(InternalAuditPlan $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(InternalAuditPlan $model): ?bool
    {
        return $model->delete();
    }

    /**
     * Replace nested groups + rows (transaction caller).
     *
     * @param  array<int, array{remarks: ?string, rows: array<int, array<string, mixed>>}>  $groupsPayload
     */
    public function replaceGroups(InternalAuditPlan $plan, array $groupsPayload): void
    {
        $plan->groups()->delete();
        foreach ($groupsPayload as $gi => $groupData) {
            $group = $plan->groups()->create([
                'sort_order' => $gi,
                'remarks' => $groupData['remarks'],
            ]);
            foreach ($groupData['rows'] as $ri => $row) {
                $group->rows()->create([
                    'row_kind' => $row['row_kind'],
                    'sort_order' => $ri,
                    'department_area' => $row['department_area'],
                    'months' => $row['months'],
                ]);
            }
        }
    }
}
