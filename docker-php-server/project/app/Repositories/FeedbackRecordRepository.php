<?php

namespace App\Repositories;

use App\Models\FeedbackRecord;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;


class FeedbackRecordRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return FeedbackRecord::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): FeedbackRecord
    {
        return FeedbackRecord::query()
            ->with(['measures'])
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): FeedbackRecord
    {
        return FeedbackRecord::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(FeedbackRecord $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(FeedbackRecord $model): ?bool
    {
        return $model->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $measureRows
     */
    public function replaceMeasures(FeedbackRecord $record, array $measureRows): void
    {
        $record->measures()->delete();
        foreach ($measureRows as $i => $row) {
            $record->measures()->create(array_merge($row, [
                'sort_order' => $i,
            ]));
        }
    }
}
