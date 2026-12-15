<?php

namespace App\Repositories;

use App\Models\RegisterOfPurpose;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class RegisterOfPurposeRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return RegisterOfPurpose::query()
            ->where('parent_id', $parentId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function listOrderedForParent(int $parentId): Collection
    {
        return RegisterOfPurpose::query()
            ->where('parent_id', $parentId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function nextSortOrder(int $parentId): int
    {
        $max = RegisterOfPurpose::query()
            ->where('parent_id', $parentId)
            ->max('sort_order');

        return (int) $max + 1;
    }

    public function findForParentOrFail(int $id, int $parentId): RegisterOfPurpose
    {
        return RegisterOfPurpose::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): RegisterOfPurpose
    {
        return RegisterOfPurpose::query()->create($attributes);
    }

    public function update(RegisterOfPurpose $registerOfPurpose, array $attributes): bool
    {
        return $registerOfPurpose->update($attributes);
    }

    public function delete(RegisterOfPurpose $registerOfPurpose): ?bool
    {
        return $registerOfPurpose->delete();
    }
}
