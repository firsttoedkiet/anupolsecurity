<?php

namespace App\Repositories;

use App\Models\UserTimeAttendance;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UserTimeAttendanceRepository
{
    /**
     * @param  array{date_from?: string, date_to?: string, user_id?: int}  $filters
     */
    public function paginateForParent(int $parentId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = UserTimeAttendance::query()
            ->where('parent_id', $parentId)
            ->with(['user', 'clientUser', 'clientLocation']);

        $this->applyListFilters($query, $filters);

        return $query
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @param  array{date_from?: string, date_to?: string, user_id?: int}  $filters
     */
    public function listForIndexExport(int $parentId, array $filters = []): Collection
    {
        $query = UserTimeAttendance::query()
            ->where('parent_id', $parentId)
            ->with(['user', 'clientUser', 'clientLocation']);

        $this->applyListFilters($query, $filters);

        return $query
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  Builder<UserTimeAttendance>  $query
     * @param  array{date_from?: string, date_to?: string, user_id?: int}  $filters
     */
    private function applyListFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['date_from'])) {
            $query->whereDate('attendance_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('attendance_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }
    }

    public function findForParent(int $id, int $parentId): ?UserTimeAttendance
    {
        return UserTimeAttendance::query()
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->with(['user', 'clientUser', 'clientLocation'])
            ->first();
    }

    public function findForAssignee(int $id, int $userId, int $parentId): ?UserTimeAttendance
    {
        return UserTimeAttendance::query()
            ->where('id', $id)
            ->where('user_id', $userId)
            ->where('parent_id', $parentId)
            ->with(['clientUser', 'clientLocation'])
            ->first();
    }

    public function create(array $data): UserTimeAttendance
    {
        return UserTimeAttendance::query()->create($data);
    }

    public function updateRow(UserTimeAttendance $row, array $data): bool
    {
        return $row->update($data);
    }

    public function delete(UserTimeAttendance $row): bool
    {
        return (bool) $row->delete();
    }
}
