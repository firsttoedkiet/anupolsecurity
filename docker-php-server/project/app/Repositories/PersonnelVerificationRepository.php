<?php

namespace App\Repositories;

use App\Models\PersonnelVerification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PersonnelVerificationRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return PersonnelVerification::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): PersonnelVerification
    {
        return PersonnelVerification::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): PersonnelVerification
    {
        return PersonnelVerification::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(PersonnelVerification $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(PersonnelVerification $model): ?bool
    {
        return $model->delete();
    }
}
