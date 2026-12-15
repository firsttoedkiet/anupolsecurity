<?php

namespace App\Repositories;

use App\Models\DocumentRegistration;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class DocumentRegistrationRepository
{
    public function paginateForParent(int $parentId, ?string $documentType, int $perPage = 30): LengthAwarePaginator
    {
        $q = DocumentRegistration::query()
            ->where('parent_id', $parentId)
            ->orderBy('document_type')
            ->orderBy('document_code')
            ->orderBy('title');

        if ($documentType !== null && $documentType !== '') {
            $q->where('document_type', $documentType);
        }

        return $q->paginate($perPage)->withQueryString();
    }

    public function listForParentAndType(int $parentId, string $documentType): Collection
    {
        return DocumentRegistration::query()
            ->where('parent_id', $parentId)
            ->where('document_type', $documentType)
            ->orderBy('document_code')
            ->orderBy('title')
            ->get();
    }

    public function findForParentOrFail(int $id, int $parentId): DocumentRegistration
    {
        return DocumentRegistration::query()
            ->where('parent_id', $parentId)
            ->findOrFail($id);
    }

    public function create(array $attributes): DocumentRegistration
    {
        return DocumentRegistration::query()->create($attributes);
    }

    public function update(DocumentRegistration $documentRegistration, array $attributes): bool
    {
        return $documentRegistration->update($attributes);
    }

    public function delete(DocumentRegistration $documentRegistration): ?bool
    {
        return $documentRegistration->delete();
    }
}
