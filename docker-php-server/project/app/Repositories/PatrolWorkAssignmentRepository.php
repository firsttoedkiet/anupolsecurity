<?php

namespace App\Repositories;

use App\Models\PatrolWorkAssignment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PatrolWorkAssignmentRepository
{
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return PatrolWorkAssignment::query()
            ->where('parent_id', $parentId)
            ->with([
                'assigneeUser:id,name',
                'sites:id,site_name,location,client_id',
                'sites.client.users:id,name',
            ])
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParent(int $id, int $parentId): ?PatrolWorkAssignment
    {
        return PatrolWorkAssignment::query()
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->with([
                'sites:id,site_name,location,client_id',
                'sites.client.users:id,name',
            ])
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): PatrolWorkAssignment
    {
        return PatrolWorkAssignment::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateRow(PatrolWorkAssignment $row, array $attributes): void
    {
        $row->update($attributes);
    }

    public function delete(PatrolWorkAssignment $row): void
    {
        $row->delete();
    }

    /**
     * มอบหมายงานสายตรวจ (patrol-work) ที่ยังคาบเกี่ยวกับวันที่กำหนดเป็นต้นไป
     */
    public function hasActiveForUserFromDate(int $parentId, int $userId, string $fromDate): bool
    {
        return PatrolWorkAssignment::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $userId)
            ->where('end_date', '>=', $fromDate)
            ->exists();
    }
}
