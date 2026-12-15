<?php

namespace App\Repositories;

use App\Models\PermanentEmployeeRegister;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PermanentEmployeeRegisterRepository
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateForParent(int $parentId, array $filters = [], int $perPage = 30): LengthAwarePaginator
    {
        return $this->filteredQuery($parentId, $filters)
            ->orderBy('date_joined')
            ->orderBy('employee_code')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listForParentOrdered(int $parentId, array $filters = []): Collection
    {
        return $this->filteredQuery($parentId, $filters)
            ->orderBy('date_joined')
            ->orderBy('employee_code')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filteredQuery(int $parentId, array $filters): Builder
    {
        $q = PermanentEmployeeRegister::query()
            ->where('parent_id', $parentId)
            ->with(['parameterZone', 'clientUser']);

        $source = isset($filters['filter_source']) ? (string) $filters['filter_source'] : '';
        if ($source !== '' && $source !== PermanentEmployeeRegister::SOURCE_ALL) {
            $q->where('source_type', $source);
        }

        if (! empty($filters['filter_zone_id'])) {
            $q->where('parameter_zone_id', (int) $filters['filter_zone_id']);
        }

        if (! empty($filters['filter_client_user_id'])) {
            $q->where('client_user_id', (int) $filters['filter_client_user_id']);
        }

        return $q;
    }

    public function findForParentOrFail(int $id, int $parentId): PermanentEmployeeRegister
    {
        return PermanentEmployeeRegister::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): PermanentEmployeeRegister
    {
        return PermanentEmployeeRegister::query()->create($attributes);
    }

    public function update(PermanentEmployeeRegister $record, array $attributes): bool
    {
        return $record->update($attributes);
    }

    public function delete(PermanentEmployeeRegister $record): ?bool
    {
        return $record->delete();
    }
}
