<?php

namespace App\Services\Training;

use App\Models\ContractUser;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

class TrainingAssignmentFormOptionsService
{
    /**
     * ผู้ใช้ในองค์กรเดียวกับที่ resolver ใช้สำหรับ assignment แบบ all/users
     */
    public function usersForParent(int $parentId): Collection
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', ['tenant', 'maintainer'])
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function rolesForParent(int $parentId): Collection
    {
        return Role::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('name', ['tenant', 'maintainer'])
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @return array<int, string>
     */
    public function departmentKeysForParent(int $parentId): array
    {
        return ContractUser::query()
            ->where('parent_id', $parentId)
            ->whereNotNull('unit_name')
            ->where('unit_name', '!=', '')
            ->orderBy('unit_name')
            ->distinct()
            ->pluck('unit_name')
            ->unique()
            ->values()
            ->all();
    }
}
