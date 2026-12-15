<?php

namespace App\Repositories;

use App\Models\SecurityEmploymentContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SecurityEmploymentContractRepository
{
    /**
     * @param  array{search?: ?string, status?: ?string, date_from?: ?string, date_to?: ?string}  $filters
     */
    public function paginateByParent(int $parentId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = SecurityEmploymentContract::query()->where('parent_id', $parentId);

        if (!empty($filters['search'])) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['search']);
            $pattern = '%'.$escaped.'%';
            $query->where(function ($q) use ($pattern) {
                $q->where('contract_no', 'like', $pattern)
                    ->orWhere('employer_company_name', 'like', $pattern);
            });
        }

        if (!empty($filters['status'])
            && in_array($filters['status'], [SecurityEmploymentContract::STATUS_DRAFT, SecurityEmploymentContract::STATUS_PUBLISHED], true)) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('contract_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('contract_date', '<=', $filters['date_to']);
        }

        return $query->orderBy('contract_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findByIdAndParent(int $id, int $parentId): ?SecurityEmploymentContract
    {
        return SecurityEmploymentContract::where('id', $id)
            ->where('parent_id', $parentId)
            ->first();
    }
}
