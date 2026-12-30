<?php

namespace App\Repositories;

use App\Models\SiteSurveyInfo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SiteSurveyInfoRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return SiteSurveyInfo::query()
            ->where('parent_id', $parentId)
            ->visibleTo(auth()->user())
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): SiteSurveyInfo
    {
        return SiteSurveyInfo::query()
            ->where('parent_id', $parentId)
            ->visibleTo(auth()->user())
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): SiteSurveyInfo
    {
        return SiteSurveyInfo::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(SiteSurveyInfo $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(SiteSurveyInfo $model): ?bool
    {
        return $model->delete();
    }
}
