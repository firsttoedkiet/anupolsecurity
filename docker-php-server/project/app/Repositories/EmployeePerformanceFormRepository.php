<?php

namespace App\Repositories;

use App\Models\EmployeePerformanceForm;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmployeePerformanceFormRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return EmployeePerformanceForm::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): EmployeePerformanceForm
    {
        return EmployeePerformanceForm::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): EmployeePerformanceForm
    {
        return EmployeePerformanceForm::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(EmployeePerformanceForm $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(EmployeePerformanceForm $model): ?bool
    {
        return $model->delete();
    }
}
