<?php

namespace App\Repositories;

use App\Models\RiskAssessmentRegister;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RiskAssessmentRegisterRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return RiskAssessmentRegister::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): RiskAssessmentRegister
    {
        return RiskAssessmentRegister::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): RiskAssessmentRegister
    {
        return RiskAssessmentRegister::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(RiskAssessmentRegister $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(RiskAssessmentRegister $model): ?bool
    {
        return $model->delete();
    }
}
