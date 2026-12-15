<?php

namespace App\Repositories;

use App\Models\UnitAssetRegister;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UnitAssetRegisterRepository
{
    public function findForParentOrFail(int $id, int $parentId): UnitAssetRegister
    {
        return UnitAssetRegister::query()
            ->where('parent_id', $parentId)
            ->with(['lines'])
            ->findOrFail($id);
    }

    /**
     * @return LengthAwarePaginator<int, UnitAssetRegister>
     */
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return UnitAssetRegister::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('check_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function create(array $attributes): UnitAssetRegister
    {
        return UnitAssetRegister::query()->create($attributes);
    }

    public function update(UnitAssetRegister $register, array $attributes): bool
    {
        return $register->update($attributes);
    }

    public function delete(UnitAssetRegister $register): ?bool
    {
        return $register->delete();
    }
}
