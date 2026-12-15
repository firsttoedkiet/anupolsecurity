<?php

namespace App\Repositories;

use App\Models\ExternalTrainingRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ExternalTrainingRequestRepository
{
    public function findForParent(int $id, int $parentId): ?ExternalTrainingRequest
    {
        return ExternalTrainingRequest::query()
            ->where('parent_id', $parentId)
            ->with(['participants'])
            ->find($id);
    }

    /**
     * @return LengthAwarePaginator<int, ExternalTrainingRequest>
     */
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return ExternalTrainingRequest::query()
            ->where('parent_id', $parentId)
            ->with(['participants'])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
