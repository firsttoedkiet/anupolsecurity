<?php

namespace App\Services;

use App\Repositories\ClientRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ClientListService
{
    public function __construct(
        private ClientRepository $clientRepository
    ) {
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPaginatedForIndex(int $parentId, array $filters): LengthAwarePaginator
    {
        $perPage = (int) config('client.index_per_page', 15);

        return $this->clientRepository->paginateForIndex($parentId, $filters, $perPage);
    }
}
