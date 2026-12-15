<?php

namespace App\Repositories;

use App\Models\PatrolOperationRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PatrolOperationRecordRepository
{
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return PatrolOperationRecord::query()
            ->with(['rows.clientLocation.client.users'])
            ->where('parent_id', $parentId)
            ->orderBy('period_year_be', 'desc')
            ->orderBy('period_month', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }

    public function findForParentOrFail(int $id, int $parentId): PatrolOperationRecord
    {
        return PatrolOperationRecord::query()
            ->with(['rows.clientLocation.client.users'])
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): PatrolOperationRecord
    {
        return PatrolOperationRecord::query()->create($attributes);
    }

    public function update(PatrolOperationRecord $record, array $attributes): bool
    {
        return $record->update($attributes);
    }

    public function delete(PatrolOperationRecord $record): ?bool
    {
        return $record->delete();
    }
}
