<?php

namespace App\Repositories;

use App\Models\ParameterZone;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ParameterZoneRepository
{
    public function allByParentId(int $parentId): Collection
    {
        return ParameterZone::where('parent_id', $parentId)
            ->orderBy('id', 'desc')
            ->get();
    }

    public function paginateByParentId(int $parentId): LengthAwarePaginator
    {
        return ParameterZone::where('parent_id', $parentId)
            ->orderBy('id', 'desc')
            ->paginate(datatableListPerPage())
            ->withQueryString();
    }

    public function paginateByParentIdWithClientCounts(int $parentId): LengthAwarePaginator
    {
        return ParameterZone::query()
            ->where('parent_id', $parentId)
            ->withCount('clients')
            ->orderBy('id', 'desc')
            ->paginate(datatableListPerPage())
            ->withQueryString();
    }

    /**
     * รายการโซนพร้อมจำนวนลูกค้าในสังกัด — หน้า browse
     *
     * @return Collection<int, ParameterZone>
     */
    public function allByParentIdWithClientCounts(int $parentId): Collection
    {
        return ParameterZone::query()
            ->where('parent_id', $parentId)
            ->withCount('clients')
            ->orderBy('id', 'desc')
            ->get();
    }

    public function findForParent(int $id, int $parentId): ?ParameterZone
    {
        return ParameterZone::where('parent_id', $parentId)->find($id);
    }

    public function create(array $data): ParameterZone
    {
        return ParameterZone::create($data);
    }

    public function update(ParameterZone $zone, array $data): ParameterZone
    {
        $zone->update($data);

        return $zone->fresh();
    }

    public function delete(ParameterZone $zone): bool
    {
        return $zone->delete();
    }
}
