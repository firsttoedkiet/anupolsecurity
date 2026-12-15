<?php

namespace App\Repositories;

use App\Models\DocumentRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DocumentRequestRepository
{
    public function paginateForParent(int $parentId, int $perPage = 15): LengthAwarePaginator
    {
        return DocumentRequest::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentWithRelationsOrFail(int $id, int $parentId): DocumentRequest
    {
        return DocumentRequest::query()
            ->with(['distributionRows'])
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): DocumentRequest
    {
        return DocumentRequest::query()->create($attributes);
    }

    public function update(DocumentRequest $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(DocumentRequest $model): ?bool
    {
        return $model->delete();
    }
}
