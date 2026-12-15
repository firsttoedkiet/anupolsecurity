<?php

namespace App\Repositories;

use App\Models\EmploymentConfirmation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmploymentConfirmationRepository
{
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return EmploymentConfirmation::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('letter_issued_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): EmploymentConfirmation
    {
        return EmploymentConfirmation::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): EmploymentConfirmation
    {
        return EmploymentConfirmation::query()->create($attributes);
    }

    public function update(EmploymentConfirmation $record, array $attributes): bool
    {
        return $record->update($attributes);
    }

    public function delete(EmploymentConfirmation $record): ?bool
    {
        return $record->delete();
    }
}
