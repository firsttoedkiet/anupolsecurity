<?php

namespace App\Repositories;

use App\Models\InternalAuditorList;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class InternalAuditorListRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return InternalAuditorList::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('document_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): InternalAuditorList
    {
        return InternalAuditorList::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): InternalAuditorList
    {
        return InternalAuditorList::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(InternalAuditorList $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(InternalAuditorList $model): ?bool
    {
        return $model->delete();
    }
}
