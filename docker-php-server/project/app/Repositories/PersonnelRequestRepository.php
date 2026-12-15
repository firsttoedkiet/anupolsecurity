<?php

namespace App\Repositories;

use App\Models\PersonnelRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PersonnelRequestRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return PersonnelRequest::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('document_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): PersonnelRequest
    {
        return PersonnelRequest::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): PersonnelRequest
    {
        return PersonnelRequest::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(PersonnelRequest $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(PersonnelRequest $model): ?bool
    {
        return $model->delete();
    }
}
