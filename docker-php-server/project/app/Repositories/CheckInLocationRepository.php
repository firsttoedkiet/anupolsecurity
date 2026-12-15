<?php

namespace App\Repositories;

use App\Models\CheckInLocation;
use Illuminate\Support\Collection;

class CheckInLocationRepository
{
    public function getByParentId(int $parentId, bool $activeOnly = false): Collection
    {
        $query = CheckInLocation::where('parent_id', $parentId)
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->get();
    }

    public function findById(int $id, ?int $parentId = null): ?CheckInLocation
    {
        $query = CheckInLocation::where('id', $id);

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        }

        return $query->first();
    }

    public function findByParentIdAndName(int $parentId, string $name): ?CheckInLocation
    {
        return CheckInLocation::where('parent_id', $parentId)
            ->where('name', $name)
            ->first();
    }

    public function create(array $data): CheckInLocation
    {
        return CheckInLocation::create($data);
    }

    public function update(CheckInLocation $model, array $data): bool
    {
        return $model->update($data);
    }

    public function delete(CheckInLocation $model): bool
    {
        return $model->delete();
    }
}
