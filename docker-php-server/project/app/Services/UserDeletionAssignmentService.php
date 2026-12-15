<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\ClientUserAssignmentRepository;
use App\Repositories\PatrolWorkAssignmentRepository;
use Carbon\Carbon;

class UserDeletionAssignmentService
{
    public function __construct(
        private PatrolWorkService $patrolWorkService,
        private PatrolWorkAssignmentRepository $patrolWorkAssignmentRepository,
        private ClientUserAssignmentRepository $clientUserAssignmentRepository
    ) {
    }

    /**
     * @param  int  $authScopeParentId  ค่า parentId() ของผู้ลบ (owner id หรือ super admin id ตามบริบท)
     */
    public function getDeleteBlockReasonIfAny(int $authScopeParentId, User $user): ?string
    {
        if (!$this->userBelongsToAuthScope($authScopeParentId, $user)) {
            return __('User not found.');
        }

        $tenantId = $this->tenantIdForUser($user);
        $fromDate = Carbon::today()->toDateString();
        $uid = (int) $user->id;

        if ($this->patrolWorkService->isPatrolRoleUserForParent($tenantId, $uid)) {
            if ($this->patrolWorkAssignmentRepository->hasActiveForUserFromDate($tenantId, $uid, $fromDate)) {
                return __('Cannot delete user: there are active or future patrol work assignments for this user.');
            }

            return null;
        }

        if ($this->clientUserAssignmentRepository->hasActiveForUserFromDate($tenantId, $uid, $fromDate)) {
            return __('Cannot delete user: there are active or future client user assignments for this user.');
        }

        return null;
    }

    private function userBelongsToAuthScope(int $authScopeParentId, User $user): bool
    {
        return (int) $user->parent_id === $authScopeParentId;
    }

    private function tenantIdForUser(User $user): int
    {
        if ($user->type === 'owner') {
            return (int) $user->id;
        }

        return (int) $user->parent_id;
    }
}
