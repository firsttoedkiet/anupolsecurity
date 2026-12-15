<?php

namespace App\Services;

use App\Repositories\GuardRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GuardListService
{
    public function __construct(
        private GuardRepository $guardRepository
    ) {
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int>|null  $restrictUserIds
     */
    public function getPaginatedForIndex(int $parentId, array $filters, ?array $restrictUserIds = null): LengthAwarePaginator
    {
        return $this->guardRepository->paginateForIndex(
            $parentId,
            $filters,
            $restrictUserIds,
            datatableListPerPage()
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<int>|null  $restrictUserIds
     * @return \Illuminate\Support\Collection<int, \App\Models\User>
     */
    public function getAllForExport(int $parentId, array $filters, ?array $restrictUserIds = null)
    {
        return $this->guardRepository->listForIndex($parentId, $filters, $restrictUserIds);
    }
}
