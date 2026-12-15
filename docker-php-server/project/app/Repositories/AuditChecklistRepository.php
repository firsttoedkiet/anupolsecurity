<?php

namespace App\Repositories;

use App\Models\AuditChecklist;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AuditChecklistRepository
{
    public function paginateForParent(int $parentId, int $perPage = 15): LengthAwarePaginator
    {
        return AuditChecklist::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('audit_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): AuditChecklist
    {
        return AuditChecklist::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function findForParentWithResponsesOrFail(int $id, int $parentId): AuditChecklist
    {
        return AuditChecklist::query()
            ->with('responses')
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): AuditChecklist
    {
        return AuditChecklist::query()->create($attributes);
    }

    public function update(AuditChecklist $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(AuditChecklist $model): ?bool
    {
        return $model->delete();
    }
}
