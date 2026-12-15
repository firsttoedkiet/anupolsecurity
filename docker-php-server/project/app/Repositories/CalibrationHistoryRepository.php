<?php

namespace App\Repositories;

use App\Models\CalibrationHistory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CalibrationHistoryRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return CalibrationHistory::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): CalibrationHistory
    {
        return CalibrationHistory::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): CalibrationHistory
    {
        return CalibrationHistory::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(CalibrationHistory $calibrationHistory, array $attributes): bool
    {
        return $calibrationHistory->update($attributes);
    }

    public function delete(CalibrationHistory $calibrationHistory): ?bool
    {
        return $calibrationHistory->delete();
    }
}
