<?php

namespace App\Repositories;

use App\Models\KnowledgeRegister;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class KnowledgeRegisterRepository
{
    public function paginateForParent(int $parentId, int $perPage = 30): LengthAwarePaginator
    {
        return KnowledgeRegister::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findForParentOrFail(int $id, int $parentId): KnowledgeRegister
    {
        return KnowledgeRegister::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): KnowledgeRegister
    {
        return KnowledgeRegister::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(KnowledgeRegister $knowledgeRegister, array $attributes): bool
    {
        return $knowledgeRegister->update($attributes);
    }

    public function delete(KnowledgeRegister $knowledgeRegister): ?bool
    {
        return $knowledgeRegister->delete();
    }
}
