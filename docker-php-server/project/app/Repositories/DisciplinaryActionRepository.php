<?php

namespace App\Repositories;

use App\Models\DisciplinaryAction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DisciplinaryActionRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return DisciplinaryAction::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): DisciplinaryAction
    {
        return DisciplinaryAction::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): DisciplinaryAction
    {
        return DisciplinaryAction::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(DisciplinaryAction $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(DisciplinaryAction $model): ?bool
    {
        return $model->delete();
    }
}
