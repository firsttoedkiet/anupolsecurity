<?php

namespace App\Services\Training;

use App\Models\ContractUser;
use App\Models\Training\TrainingAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TrainingAssignmentResolverService
{
    /**
     * @return array<int, int> user ids
     */
    public function resolveUserIds(TrainingAssignment $assignment, int $parentId): array
    {
        $type = $assignment->assignment_type;

        if ($type === TrainingAssignment::TYPE_ALL) {
            return User::query()
                ->where('parent_id', $parentId)
                ->whereNotIn('type', ['tenant', 'maintainer'])
                ->pluck('id')
                ->all();
        }

        if ($type === TrainingAssignment::TYPE_USERS) {
            return $assignment->users()->pluck('user_id')->unique()->values()->all();
        }

        if ($type === TrainingAssignment::TYPE_ROLES) {
            $roleIds = $assignment->roles()->pluck('role_id')->all();
            if ($roleIds === []) {
                return [];
            }

            return DB::table('model_has_roles')
                ->where('model_type', User::class)
                ->whereIn('role_id', $roleIds)
                ->join('users', 'users.id', '=', 'model_has_roles.model_id')
                ->where('users.parent_id', $parentId)
                ->pluck('users.id')
                ->unique()
                ->all();
        }

        if ($type === TrainingAssignment::TYPE_DEPARTMENTS) {
            $keys = $assignment->departments()->pluck('department_key')->filter()->all();
            if ($keys === []) {
                return [];
            }

            $userIds = ContractUser::query()
                ->where('parent_id', $parentId)
                ->whereIn('unit_name', $keys)
                ->pluck('user_id')
                ->unique()
                ->all();

            return array_values(array_map('intval', $userIds));
        }

        return [];
    }
}
