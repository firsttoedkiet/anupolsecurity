<?php

namespace App\Repositories;

use App\Models\AssetHandover;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AssetHandoverRepository
{
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return AssetHandover::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('cancellation_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): AssetHandover
    {
        return AssetHandover::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): AssetHandover
    {
        return AssetHandover::query()->create($attributes);
    }

    public function update(AssetHandover $record, array $attributes): bool
    {
        return $record->update($attributes);
    }

    public function delete(AssetHandover $record): ?bool
    {
        return $record->delete();
    }
}
