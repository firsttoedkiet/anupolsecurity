<?php

namespace App\Repositories;

use App\Models\ResignationForm;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ResignationFormRepository
{
    public function findForParent(int $id, int $parentId): ?ResignationForm
    {
        return ResignationForm::where('parent_id', $parentId)->find($id);
    }

    /**
     * @return LengthAwarePaginator<int, ResignationForm>
     */
    public function paginateForParent(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return ResignationForm::query()
            ->where('parent_id', $parentId)
            ->with(['employee'])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * @return Collection<int, ResignationForm>
     */
    public function getAllForParent(int $parentId): Collection
    {
        return ResignationForm::query()
            ->where('parent_id', $parentId)
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * @return LengthAwarePaginator<int, ResignationForm>
     */
    public function paginateForEmployee(int $parentId, int $employeeUserId, int $perPage = 10, ?string $search = null): LengthAwarePaginator
    {
        $query = ResignationForm::query()
            ->where('parent_id', $parentId)
            ->where('employee_user_id', $employeeUserId)
            ->orderByDesc('created_at');

        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('form_no', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('resignation_reason', 'like', "%{$search}%");
            });
        }

        return $query->paginate($perPage);
    }
}
