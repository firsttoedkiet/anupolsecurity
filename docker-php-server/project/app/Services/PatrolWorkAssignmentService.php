<?php

namespace App\Services;

use App\Models\PatrolWorkAssignment;
use App\Models\User;
use App\Repositories\PatrolWorkAssignmentRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatrolWorkAssignmentService
{
    public function __construct(
        protected PatrolWorkAssignmentRepository $repository,
        protected PatrolWorkService $patrolWorkService,
        protected SchedulingRangeExcludingDayOffService $schedulingRangeExcludingDayOffService
    ) {
    }

    public function paginateIndex(int $parentId, int $perPage = 20): LengthAwarePaginator
    {
        return $this->repository->paginateForParent($parentId, $perPage);
    }

    public function findForParent(int $parentId, int $id): ?PatrolWorkAssignment
    {
        return $this->repository->findForParent($id, $parentId);
    }

    /**
     * @param  array{user_ids: array<int>, all_sites?: bool, client_location_ids?: array<int>, start_date: string, end_date: string, notes?: string|null}  $input
     * @return array{created: int, warning: ?string}
     */
    public function createBulk(int $parentId, array $input): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $input['user_ids'] ?? []))));
        if ($userIds === []) {
            throw ValidationException::withMessages(['user_ids' => [__('Please select at least one user.')]]);
        }

        foreach ($userIds as $userId) {
            if (! $this->patrolWorkService->isPatrolRoleUserForParent($parentId, $userId)) {
                throw ValidationException::withMessages([
                    'user_ids' => [__('User must have the patrol role (:role).', ['role' => $this->patrolWorkService->patrolRoleName()])],
                ]);
            }
        }

        $sites = $this->resolveSitesForParent($parentId, $input);
        $notes = $this->sanitizeNotes($input['notes'] ?? null);
        $startDate = $input['start_date'];
        $endDate = $input['end_date'];

        $fullyDayOffNames = [];
        $dayOffWarningLines = [];
        $createdCount = 0;

        foreach ($userIds as $userId) {
            $userName = User::query()->where('id', $userId)->value('name') ?: (string) $userId;
            $segments = $this->schedulingRangeExcludingDayOffService->workSegmentsExcludingDayOffs(
                $parentId,
                $userId,
                $startDate,
                $endDate
            );
            $dayOffOverlaps = $this->schedulingRangeExcludingDayOffService->overlappingDayOffRangesInScheduleRange(
                $parentId,
                $userId,
                $startDate,
                $endDate
            );

            if ($segments === []) {
                $fullyDayOffNames[] = $userName;

                continue;
            }

            foreach ($segments as $segment) {
                $this->createAssignmentWithSites([
                    'parent_id' => $parentId,
                    'user_id' => $userId,
                    'applies_to_all_sites' => $sites['all_sites'],
                    'start_date' => $segment['start'],
                    'end_date' => $segment['end'],
                    'notes' => $notes,
                ], $sites);
                $createdCount++;
            }

            if ($dayOffOverlaps !== []) {
                $dayOffWarningLines[] = $this->schedulingRangeExcludingDayOffService->formatGuardDayOffWarningLine(
                    $userName,
                    $dayOffOverlaps
                );
            }
        }

        if ($createdCount === 0) {
            throw ValidationException::withMessages([
                'start_date' => [$this->buildBulkCreateFailureMessage($fullyDayOffNames)],
            ]);
        }

        $warningParts = [];
        if ($dayOffWarningLines !== []) {
            $warningParts[] = __('patrol assignment bulk day off split notice', [
                'details' => implode(' | ', $dayOffWarningLines),
            ]);
        }
        if ($fullyDayOffNames !== []) {
            $warningParts[] = __('patrol assignment bulk partial day off only skipped', [
                'names' => implode(', ', $fullyDayOffNames),
            ]);
        }

        return [
            'created' => $createdCount,
            'warning' => $warningParts !== [] ? implode(' ', $warningParts) : null,
        ];
    }

    /**
     * @param  array{user_id: int, all_sites?: bool, client_location_ids?: array<int>, start_date: string, end_date: string, notes?: string|null}  $input
     * @return array{message: string, warning: ?string}
     */
    public function updateAssignment(PatrolWorkAssignment $row, int $parentId, array $input): array
    {
        if ((int) $row->parent_id !== $parentId) {
            throw ValidationException::withMessages(['id' => [__('Record not found.')]]);
        }

        $userId = (int) $input['user_id'];
        if (! $this->patrolWorkService->isPatrolRoleUserForParent($parentId, $userId)) {
            throw ValidationException::withMessages([
                'user_id' => [__('User must have the patrol role (:role).', ['role' => $this->patrolWorkService->patrolRoleName()])],
            ]);
        }

        $sites = $this->resolveSitesForParent($parentId, $input);
        $notes = $this->sanitizeNotes($input['notes'] ?? null);
        $startDate = $input['start_date'];
        $endDate = $input['end_date'];

        $segments = $this->schedulingRangeExcludingDayOffService->workSegmentsExcludingDayOffs(
            $parentId,
            $userId,
            $startDate,
            $endDate
        );
        $dayOffOverlaps = $this->schedulingRangeExcludingDayOffService->overlappingDayOffRangesInScheduleRange(
            $parentId,
            $userId,
            $startDate,
            $endDate
        );

        if ($segments === []) {
            throw ValidationException::withMessages([
                'start_date' => [__('patrol assignment day off conflict')],
            ]);
        }

        usort($segments, static fn (array $a, array $b): int => strcmp($a['start'], $b['start']));

        $appliedCount = 0;

        DB::transaction(function () use (
            $row,
            $parentId,
            $userId,
            $sites,
            $notes,
            $segments,
            &$appliedCount
        ): void {
            $updatedExisting = false;

            foreach ($segments as $segment) {
                $attributes = [
                    'user_id' => $userId,
                    'applies_to_all_sites' => $sites['all_sites'],
                    'start_date' => $segment['start'],
                    'end_date' => $segment['end'],
                    'notes' => $notes,
                ];

                if (! $updatedExisting) {
                    $this->repository->updateRow($row, $attributes);
                    $row->sites()->sync($sites['all_sites'] ? [] : $sites['location_ids']);
                    $updatedExisting = true;
                    $appliedCount++;

                    continue;
                }

                $this->createAssignmentWithSites(array_merge($attributes, [
                    'parent_id' => $parentId,
                ]), $sites);
                $appliedCount++;
            }
        });

        $message = __('Patrol assignment updated.');
        if ($appliedCount > 1) {
            $message .= ' ('.$appliedCount.')';
        }

        $warning = null;
        if ($dayOffOverlaps !== []) {
            $userName = User::query()->where('id', $userId)->value('name') ?: (string) $userId;
            $warning = __('patrol assignment update day off split notice', [
                'details' => $this->schedulingRangeExcludingDayOffService->formatGuardDayOffWarningLine(
                    $userName,
                    $dayOffOverlaps
                ),
            ]);
        }

        return [
            'message' => $message,
            'warning' => $warning,
        ];
    }

    /**
     * @param  array{all_sites: bool, location_ids: array<int>}  $sites
     * @param  array<string, mixed>  $attributes
     */
    private function createAssignmentWithSites(array $attributes, array $sites): PatrolWorkAssignment
    {
        $row = $this->repository->create($attributes);
        if (! $sites['all_sites'] && $sites['location_ids'] !== []) {
            $row->sites()->attach($sites['location_ids']);
        }

        return $row;
    }

    /**
     * @param  array<int, string>  $fullyDayOffNames
     */
    private function buildBulkCreateFailureMessage(array $fullyDayOffNames): string
    {
        if ($fullyDayOffNames !== []) {
            return __('patrol assignment bulk all day off only', [
                'names' => implode(', ', $fullyDayOffNames),
            ]);
        }

        return __('patrol assignment day off conflict');
    }

    /**
     * @param  array{all_sites?: bool, client_location_ids?: array<int>}  $input
     * @return array{all_sites: bool, location_ids: array<int>}
     */
    private function resolveSitesForParent(int $parentId, array $input): array
    {
        $allSites = ! empty($input['all_sites']);
        if ($allSites) {
            return ['all_sites' => true, 'location_ids' => []];
        }

        $locationIds = array_values(array_unique(array_filter(array_map('intval', $input['client_location_ids'] ?? []))));
        foreach ($locationIds as $lid) {
            if (! $this->patrolWorkService->isClientLocationForParent($parentId, $lid)) {
                throw ValidationException::withMessages(['client_location_ids' => [__('Site not found.')]]);
            }
        }

        return ['all_sites' => false, 'location_ids' => $locationIds];
    }

    private function sanitizeNotes(mixed $notes): ?string
    {
        if ($notes === null || $notes === '') {
            return null;
        }

        $s = trim(strip_tags((string) $notes));

        return $s === '' ? null : $s;
    }

    public function deleteForParent(int $id, int $parentId): bool
    {
        $row = $this->repository->findForParent($id, $parentId);
        if (! $row) {
            return false;
        }
        $this->repository->delete($row);

        return true;
    }
}
