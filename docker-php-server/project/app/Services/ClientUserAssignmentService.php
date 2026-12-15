<?php

namespace App\Services;

use App\Models\ClientLocation;
use App\Models\ClientUserAssignment;
use App\Models\DutyTime;
use App\Models\User;
use App\Repositories\ClientUserAssignmentRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ClientUserAssignmentService
{
    private const ASSIGNABLE_TYPES_EXCLUDED = ['client', 'security guard', 'tenant', 'maintainer'];

    public function __construct(
        protected ClientUserAssignmentRepository $repository,
        protected ReplacementGuardAvailabilityService $replacementGuardAvailabilityService,
        protected PatrolWorkService $patrolWorkService,
        protected SchedulingRangeExcludingDayOffService $schedulingRangeExcludingDayOffService
    ) {
    }

    /**
     * @param  array{user_id?: int, off_from?: string, off_to?: string}  $filters
     */
    public function paginateIndex(int $parentId, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->paginateForParent($parentId, 20, $filters);
    }

    public function findForParent(int $parentId, int $rowId): ?ClientUserAssignment
    {
        return $this->repository->findForParent($rowId, $parentId);
    }

    /**
     * รายชื่อผู้ใช้สำหรับมอบหมายลูกค้า — ไม่รวมผู้ที่มีบทบาท Patrol (ตาม config)
     *
     * @param  ?int  $alwaysIncludeUserId  ใช้ในฟอร์มแก้ไขเมื่อผู้ใช้ปัจจุบันเป็นสายตรวจ เพื่อให้แสดงค่าเดิมได้
     */
    public function getAssignableUsersForSelect(int $parentId, ?int $alwaysIncludeUserId = null): \Illuminate\Support\Collection
    {
        $patrolRoleIds = $this->patrolWorkService->patrolRoleIdsForParent($parentId);

        $q = User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::ASSIGNABLE_TYPES_EXCLUDED)
            ->when(
                $patrolRoleIds->isNotEmpty(),
                function ($query) use ($patrolRoleIds, $alwaysIncludeUserId) {
                    $query->where(function ($inner) use ($patrolRoleIds, $alwaysIncludeUserId) {
                        $inner->whereDoesntHave(
                            'roles',
                            fn ($r) => $r->whereIn('id', $patrolRoleIds)
                        );
                        if ($alwaysIncludeUserId !== null && $alwaysIncludeUserId > 0) {
                            $inner->orWhere('id', $alwaysIncludeUserId);
                        }
                    });
                }
            )
            ->orderBy('name');

        return $q->pluck('name', 'id');
    }

    public function getClientsForSelect(int $parentId): \Illuminate\Support\Collection
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    /**
     * @param  array<string, mixed>  $input  validated จาก StoreClientUserAssignmentRequest
     * @return array{created: int, warning: ?string}
     */
    public function createBulkAssignments(int $parentId, array $input): array
    {
        $userIds = array_values(array_unique(array_map('intval', $input['user_ids'] ?? [])));
        foreach ($userIds as $userId) {
            $this->assertUserAssignable($parentId, $userId, 'user_ids');
        }
        $this->applyCommonAssertions($parentId, $input);

        $dutyTimeId = (int) $input['duty_time'];
        $startDate = $input['start_date'];
        $endDate = $input['end_date'];
        $clientUserId = (int) $input['client'];
        $notes = isset($input['notes']) ? $this->sanitizeNotes($input['notes']) : null;
        $locationId = (int) $input['location'];

        $shiftBlockedNames = [];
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

            $userCreatedAny = false;
            foreach ($segments as $segment) {
                if ($this->replacementGuardAvailabilityService->assigneeHasShiftConflictForNewClientUserAssignment(
                    $parentId,
                    $userId,
                    $segment['start'],
                    $segment['end'],
                    $dutyTimeId,
                    0
                )) {
                    continue;
                }

                $this->repository->create([
                    'parent_id' => $parentId,
                    'user_id' => $userId,
                    'client_id' => $clientUserId,
                    'start_date' => $segment['start'],
                    'end_date' => $segment['end'],
                    'location' => $locationId,
                    'duty_time' => $dutyTimeId,
                    'notes' => $notes,
                ]);
                $userCreatedAny = true;
                $createdCount++;
            }

            if (! $userCreatedAny) {
                $shiftBlockedNames[] = $userName;
            } elseif ($dayOffOverlaps !== []) {
                $dayOffWarningLines[] = $this->schedulingRangeExcludingDayOffService->formatGuardDayOffWarningLine(
                    $userName,
                    $dayOffOverlaps
                );
            }
        }

        if ($createdCount === 0) {
            throw ValidationException::withMessages([
                'user_ids' => [$this->buildBulkCreateFailureMessage($fullyDayOffNames, $shiftBlockedNames)],
            ]);
        }

        $warningParts = [];
        if ($dayOffWarningLines !== []) {
            $warningParts[] = __('client user assignment bulk day off split notice', [
                'details' => implode(' | ', $dayOffWarningLines),
            ]);
        }
        if ($shiftBlockedNames !== []) {
            $warningParts[] = __('client user assignment bulk partial shift skipped', [
                'names' => implode(', ', $shiftBlockedNames),
            ]);
        }
        if ($fullyDayOffNames !== []) {
            $warningParts[] = __('client user assignment bulk partial day off only skipped', [
                'names' => implode(', ', $fullyDayOffNames),
            ]);
        }

        return [
            'created' => $createdCount,
            'warning' => $warningParts !== [] ? implode(' ', $warningParts) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{message: string, warning: ?string}
     *
     * @throws ValidationException
     */
    public function updateAssignment(int $parentId, int $rowId, array $input): array
    {
        $row = $this->repository->findForParent($rowId, $parentId);
        if (! $row) {
            throw ValidationException::withMessages(['id' => [__('Record not found.')]]);
        }

        $this->validatePayload($parentId, $input, (int) $row->user_id);

        $userId = (int) $input['user_id'];
        $startDate = $input['start_date'];
        $endDate = $input['end_date'];
        $dutyTimeId = (int) $input['duty_time'];
        $excludeId = (int) $row->id;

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
                'duty_time' => [__('client user assignment day off conflict')],
            ]);
        }

        usort($segments, static fn (array $a, array $b): int => strcmp($a['start'], $b['start']));

        $payloadBase = [
            'user_id' => $userId,
            'client_id' => (int) $input['client'],
            'location' => (int) $input['location'],
            'duty_time' => $dutyTimeId,
            'notes' => isset($input['notes']) ? $this->sanitizeNotes($input['notes']) : null,
        ];

        $appliedCount = 0;
        $updatedExisting = false;

        DB::transaction(function () use (
            $parentId,
            $row,
            $segments,
            $excludeId,
            $userId,
            $dutyTimeId,
            $payloadBase,
            &$appliedCount,
            &$updatedExisting
        ): void {
            foreach ($segments as $segment) {
                if ($this->replacementGuardAvailabilityService->assigneeHasShiftConflictForNewClientUserAssignment(
                    $parentId,
                    $userId,
                    $segment['start'],
                    $segment['end'],
                    $dutyTimeId,
                    $excludeId
                )) {
                    continue;
                }

                $segmentPayload = array_merge($payloadBase, [
                    'start_date' => $segment['start'],
                    'end_date' => $segment['end'],
                ]);

                if (! $updatedExisting) {
                    $this->repository->updateAssignment($row, $segmentPayload);
                    $updatedExisting = true;
                    $appliedCount++;

                    continue;
                }

                $this->repository->create(array_merge($segmentPayload, [
                    'parent_id' => $parentId,
                ]));
                $appliedCount++;
            }
        });

        if ($appliedCount === 0) {
            throw ValidationException::withMessages([
                'duty_time' => [__('client user assignment shift conflict')],
            ]);
        }

        $message = __('Assignment successfully updated.');
        if ($appliedCount > 1) {
            $message .= ' ('.$appliedCount.')';
        }

        $warning = null;
        if ($dayOffOverlaps !== []) {
            $userName = User::query()->where('id', $userId)->value('name') ?: (string) $userId;
            $warning = __('client user assignment update day off split notice', [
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
     * @param  array<int, string>  $fullyDayOffNames
     * @param  array<int, string>  $shiftBlockedNames
     */
    private function buildBulkCreateFailureMessage(array $fullyDayOffNames, array $shiftBlockedNames): string
    {
        $parts = [];
        if ($fullyDayOffNames !== []) {
            $parts[] = __('client user assignment bulk all day off only', [
                'names' => implode(', ', $fullyDayOffNames),
            ]);
        }
        if ($shiftBlockedNames !== []) {
            $parts[] = __('client user assignment bulk all shift blocked', [
                'names' => implode(', ', $shiftBlockedNames),
            ]);
        }

        if ($parts !== []) {
            return implode(' ', $parts);
        }

        return __('client user assignment bulk all blocked');
    }

    public function deleteRow(int $parentId, int $rowId): bool
    {
        $row = $this->repository->findForParent($rowId, $parentId);

        return $row ? $this->repository->delete($row) : false;
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    private function validatePayload(int $parentId, array $input, ?int $existingAssignmentUserId = null): void
    {
        $validator = Validator::make($input, [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'client' => ['required', 'integer', 'exists:users,id'],
            'location' => ['required', 'integer', 'exists:client_locations,id'],
            'duty_time' => ['required', 'integer', 'exists:duty_times,id'],
            'notes' => ['nullable', 'string', 'max:65535'],
        ]);

        $validator->validate();

        $userId = (int) $input['user_id'];

        $this->assertUserAssignable($parentId, $userId, 'user_id', $existingAssignmentUserId);
        $this->applyCommonAssertions($parentId, $input);
    }

    private function applyCommonAssertions(int $parentId, array $input): void
    {
        $clientUserId = (int) $input['client'];
        $locationId = (int) $input['location'];
        $dutyTimeId = (int) $input['duty_time'];

        $this->assertClient($parentId, $clientUserId);
        $this->assertDutyTime($parentId, $dutyTimeId);
        $this->assertLocationBelongsToClientUser($parentId, $clientUserId, $locationId);
    }

    private function sanitizeNotes(mixed $notes): ?string
    {
        if ($notes === null || $notes === '') {
            return null;
        }

        $s = is_string($notes) ? trim($notes) : '';

        return $s === '' ? null : $s;
    }

    /**
     * @param  ?int  $existingAssignmentUserId  ถ้าแก้ไขรายการเดิมและ user_id ไม่เปลี่ยน อนุญาตให้คงผู้ใช้สายตรวจได้ (ข้อมูลเก่า)
     */
    private function assertUserAssignable(int $parentId, int $userId, string $errorKey = 'user_id', ?int $existingAssignmentUserId = null): void
    {
        $user = User::query()->where('id', $userId)->where('parent_id', $parentId)->first();
        if (! $user || in_array($user->type, self::ASSIGNABLE_TYPES_EXCLUDED, true)) {
            throw ValidationException::withMessages([$errorKey => [__('Invalid user selected.')]]);
        }

        if ($this->patrolWorkService->isPatrolRoleUserForParent($parentId, $userId)) {
            $unchanged = $existingAssignmentUserId !== null && $userId === $existingAssignmentUserId;
            if (! $unchanged) {
                throw ValidationException::withMessages([
                    $errorKey => [__('Users with the patrol role cannot be assigned here.')],
                ]);
            }
        }
    }

    /**
     * ตรวจผู้รับมอบหมาย + ลูกค้า/สถานที่/กะ สำหรับช่วงแทรกงาน (user_id คงเดิม)
     */
    public function validateAssigneeAndSegmentForInsert(
        int $parentId,
        int $assigneeUserId,
        int $clientId,
        int $locationId,
        int $dutyTimeId
    ): void {
        $this->assertUserAssignable($parentId, $assigneeUserId, 'user_id', $assigneeUserId);
        $this->assertClient($parentId, $clientId);
        $this->assertDutyTime($parentId, $dutyTimeId);
        $this->assertLocationBelongsToClientUser($parentId, $clientId, $locationId);
    }

    protected function assertClient(int $parentId, int $clientId): void
    {
        $exists = User::query()
            ->where('id', $clientId)
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages(['client' => [__('Invalid client selected.')]]);
        }
    }

    protected function assertDutyTime(int $parentId, int $dutyTimeId): void
    {
        $exists = DutyTime::query()
            ->where('id', $dutyTimeId)
            ->where('parent_id', $parentId)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages(['duty_time' => [__('Invalid duty time selected.')]]);
        }
    }

    protected function assertLocationBelongsToClientUser(int $parentId, int $clientUserId, int $locationId): void
    {
        $ok = ClientLocation::query()
            ->where('client_locations.id', $locationId)
            ->join('clients', 'clients.id', '=', 'client_locations.client_id')
            ->where('clients.parent_id', $parentId)
            ->where('clients.user_id', $clientUserId)
            ->exists();

        if (! $ok) {
            throw ValidationException::withMessages(['location' => [__('Invalid location for this client.')]]);
        }
    }
}
