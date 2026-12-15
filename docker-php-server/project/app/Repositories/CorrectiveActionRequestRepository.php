<?php

namespace App\Repositories;

use App\Models\CorrectiveActionRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CorrectiveActionRequestRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return CorrectiveActionRequest::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): CorrectiveActionRequest
    {
        return CorrectiveActionRequest::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): CorrectiveActionRequest
    {
        return CorrectiveActionRequest::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(CorrectiveActionRequest $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(CorrectiveActionRequest $model): ?bool
    {
        return $model->delete();
    }
}
