<?php

namespace App\Services;

use App\Models\User;

class RoleAssignedUsersListService
{
    public function orderedNamesForUserType(int $parentId, string $userType): array
    {
        return User::where('type', $userType)
            ->where('parent_id', $parentId)
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();
    }
}
