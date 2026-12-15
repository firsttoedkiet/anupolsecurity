<?php

namespace App\Repositories;

use App\Models\CustomerInformation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CustomerInformationRepository
{
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return CustomerInformation::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('surveyed_date')
            ->orderByDesc('updated_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): CustomerInformation
    {
        return CustomerInformation::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): CustomerInformation
    {
        return CustomerInformation::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(CustomerInformation $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(CustomerInformation $model): ?bool
    {
        return $model->delete();
    }
}
