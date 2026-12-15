<?php

namespace App\Repositories;

use App\Models\AuditChecklistQuestion;
use App\Support\AuditChecklistUnitScopes;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class AuditChecklistQuestionRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30, ?string $scopeFilter = null): LengthAwarePaginator
    {
        $code = $scopeFilter !== null && $scopeFilter !== ''
            ? AuditChecklistUnitScopes::normalize($scopeFilter)
            : null;

        return AuditChecklistQuestion::query()
            ->where('parent_id', $parentId)
            ->when(
                $code !== null && $code !== '',
                static fn ($q) => $q->where('unit_scope', $code),
            )
            ->orderBy('unit_scope')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function orderedForParentAndScope(int $parentId, string $unitScope): Collection
    {
        $code = AuditChecklistUnitScopes::normalize($unitScope);
        if ($code === '') {
            return new Collection();
        }

        return AuditChecklistQuestion::query()
            ->where('parent_id', $parentId)
            ->where('unit_scope', $code)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<string>
     */
    public function distinctUnitScopesForParent(int $parentId): array
    {
        return AuditChecklistQuestion::query()
            ->where('parent_id', $parentId)
            ->whereNotNull('unit_scope')
            ->where('unit_scope', '!=', '')
            ->distinct()
            ->orderBy('unit_scope')
            ->pluck('unit_scope')
            ->values()
            ->all();
    }

    public function findForParentOrFail(int $id, int $parentId): AuditChecklistQuestion
    {
        return AuditChecklistQuestion::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): AuditChecklistQuestion
    {
        return AuditChecklistQuestion::query()->create($attributes);
    }

    public function update(AuditChecklistQuestion $model, array $attributes): bool
    {
        return $model->update($attributes);
    }

    public function delete(AuditChecklistQuestion $model): ?bool
    {
        return $model->delete();
    }
}
