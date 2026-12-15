<?php

namespace App\Repositories;

use App\Models\ClientUserAssignment;
use Illuminate\Pagination\LengthAwarePaginator;

class ClientUserAssignmentRepository
{
    /**
     * @param  array{user_id?: int, off_from?: string, off_to?: string}  $filters
     */
    public function paginateForParent(int $parentId, int $perPage = 20, array $filters = []): LengthAwarePaginator
    {
        $query = ClientUserAssignment::query()
            ->where('parent_id', $parentId)
            ->with(['assigneeUser', 'clientUser', 'clientLocation', 'dutys']);

        if (! empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        $offFrom = $filters['off_from'] ?? null;
        $offTo = $filters['off_to'] ?? null;
        if ($offFrom !== null && $offFrom !== '' && $offTo !== null && $offTo !== '') {
            $query
                ->where('start_date', '<=', $offTo)
                ->where('end_date', '>=', $offFrom);
        } elseif ($offFrom !== null && $offFrom !== '') {
            $query->where('end_date', '>=', $offFrom);
        } elseif ($offTo !== null && $offTo !== '') {
            $query->where('start_date', '<=', $offTo);
        }

        return $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParent(int $id, int $parentId): ?ClientUserAssignment
    {
        return ClientUserAssignment::query()
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->with(['assigneeUser', 'clientUser', 'clientLocation', 'dutys'])
            ->first();
    }

    public function create(array $data): ClientUserAssignment
    {
        return ClientUserAssignment::query()->create($data);
    }

    public function updateAssignment(ClientUserAssignment $row, array $data): bool
    {
        return $row->update($data);
    }

    public function delete(ClientUserAssignment $row): bool
    {
        return (bool) $row->delete();
    }

    /**
     * มอบหมายจากลูกค้า (client user assignment) ที่ยังคาบเกี่ยวกับวันที่กำหนดเป็นต้นไป
     */
    public function hasActiveForUserFromDate(int $parentId, int $userId, string $fromDate): bool
    {
        return ClientUserAssignment::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $userId)
            ->where('end_date', '>=', $fromDate)
            ->exists();
    }
}
