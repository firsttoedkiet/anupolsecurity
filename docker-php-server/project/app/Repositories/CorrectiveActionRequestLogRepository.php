<?php

namespace App\Repositories;

use App\Models\CorrectiveActionRequestLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CorrectiveActionRequestLogRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return CorrectiveActionRequestLog::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('car_issue_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function listForParentOrdered(int $parentId): Collection
    {
        return CorrectiveActionRequestLog::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('car_issue_date')
            ->orderByDesc('id')
            ->get();
    }

    public function findForParentOrFail(int $id, int $parentId): CorrectiveActionRequestLog
    {
        return CorrectiveActionRequestLog::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): CorrectiveActionRequestLog
    {
        return CorrectiveActionRequestLog::query()->create($attributes);
    }

    public function update(CorrectiveActionRequestLog $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(CorrectiveActionRequestLog $model): ?bool
    {
        return $model->delete();
    }
}
