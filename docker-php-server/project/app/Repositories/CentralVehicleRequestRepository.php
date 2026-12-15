<?php

namespace App\Repositories;

use App\Models\CentralVehicleRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CentralVehicleRequestRepository
{
    public function findForParent(int $id, int $parentId): ?CentralVehicleRequest
    {
        return CentralVehicleRequest::query()
            ->where('parent_id', $parentId)
            ->find($id);
    }

    /**
     * @return LengthAwarePaginator<int, CentralVehicleRequest>
     */
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return CentralVehicleRequest::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
