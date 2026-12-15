<?php

namespace App\Repositories;

use App\Models\CustomerSatisfactionForm;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CustomerSatisfactionFormRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return CustomerSatisfactionForm::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): CustomerSatisfactionForm
    {
        return CustomerSatisfactionForm::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): CustomerSatisfactionForm
    {
        return CustomerSatisfactionForm::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(CustomerSatisfactionForm $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(CustomerSatisfactionForm $model): ?bool
    {
        return $model->delete();
    }
}
