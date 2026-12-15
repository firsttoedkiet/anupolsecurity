<?php

namespace App\Repositories;

use App\Models\EventParticipantList;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EventParticipantListRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return EventParticipantList::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): EventParticipantList
    {
        return EventParticipantList::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): EventParticipantList
    {
        return EventParticipantList::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(EventParticipantList $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(EventParticipantList $model): ?bool
    {
        return $model->delete();
    }
}
