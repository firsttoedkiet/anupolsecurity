<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\ClientUserAssignmentRepository;
use App\Support\AssignmentRangeSplit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClientUserAssignmentInsertService
{
    public function __construct(
        private ClientUserAssignmentRepository $repository,
        private ClientUserAssignmentService $clientUserAssignmentService,
        private ReplacementGuardAvailabilityService $replacementGuardAvailabilityService,
        private SchedulingRangeExcludingDayOffService $schedulingRangeExcludingDayOffService
    ) {
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{message: string, warning: ?string}
     */
    public function insert(int $parentId, string $encryptedRouteId, array $validated): array
    {
        try {
            $rowId = (int) decrypt($encryptedRouteId);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['insert_start' => [__('Invalid request.')]]);
        }

        $parent = $this->repository->findForParent($rowId, $parentId);
        if (! $parent) {
            throw ValidationException::withMessages(['insert_start' => [__('Record not found.')]]);
        }

        $pStart = $parent->start_date instanceof \DateTimeInterface
            ? $parent->start_date->format('Y-m-d')
            : (string) $parent->start_date;
        $pEnd = $parent->end_date instanceof \DateTimeInterface
            ? $parent->end_date->format('Y-m-d')
            : (string) $parent->end_date;

        $segments = AssignmentRangeSplit::split(
            $pStart,
            $pEnd,
            (string) $validated['insert_start'],
            (string) $validated['insert_end'],
        );

        $this->clientUserAssignmentService->validateAssigneeAndSegmentForInsert(
            $parentId,
            (int) $parent->user_id,
            (int) $validated['client'],
            (int) $validated['location'],
            (int) $validated['duty_time']
        );

        $assigneeId = (int) $parent->user_id;
        $excludeId = (int) $parent->id;
        $middle = $segments['middle'];

        $this->assertMiddleInsertable(
            $parentId,
            $assigneeId,
            $excludeId,
            $middle['start'],
            $middle['end'],
            (int) $validated['duty_time']
        );

        $notesMiddle = isset($validated['notes']) && is_string($validated['notes']) && trim($validated['notes']) !== ''
            ? trim($validated['notes'])
            : null;

        $dayOffOverlapsCollected = [];

        DB::transaction(function () use (
            $parent,
            $parentId,
            $segments,
            $validated,
            $notesMiddle,
            $assigneeId,
            $excludeId,
            &$dayOffOverlapsCollected
        ): void {
            $parent->delete();

            $base = [
                'parent_id' => $parentId,
                'user_id' => $assigneeId,
            ];

            if ($segments['head'] !== null) {
                $this->persistAssignmentPart(
                    $parentId,
                    $assigneeId,
                    $excludeId,
                    $segments['head'],
                    (int) $parent->duty_time,
                    array_merge($base, [
                        'client_id' => (int) $parent->client_id,
                        'location' => (int) $parent->location,
                        'duty_time' => (int) $parent->duty_time,
                        'notes' => $parent->notes,
                    ]),
                    $dayOffOverlapsCollected
                );
            }

            $this->persistAssignmentPart(
                $parentId,
                $assigneeId,
                $excludeId,
                $segments['middle'],
                (int) $validated['duty_time'],
                array_merge($base, [
                    'client_id' => (int) $validated['client'],
                    'location' => (int) $validated['location'],
                    'duty_time' => (int) $validated['duty_time'],
                    'notes' => $notesMiddle,
                ]),
                $dayOffOverlapsCollected
            );

            if ($segments['tail'] !== null) {
                $this->persistAssignmentPart(
                    $parentId,
                    $assigneeId,
                    $excludeId,
                    $segments['tail'],
                    (int) $parent->duty_time,
                    array_merge($base, [
                        'client_id' => (int) $parent->client_id,
                        'location' => (int) $parent->location,
                        'duty_time' => (int) $parent->duty_time,
                        'notes' => $parent->notes,
                    ]),
                    $dayOffOverlapsCollected
                );
            }
        });

        $warning = $this->buildInsertDayOffWarning($assigneeId, $dayOffOverlapsCollected);

        return [
            'message' => __('Client user assignment insert completed.'),
            'warning' => $warning,
        ];
    }

    private function assertMiddleInsertable(
        int $parentId,
        int $assigneeId,
        int $excludeAssignmentId,
        string $middleStart,
        string $middleEnd,
        int $dutyTimeId
    ): void {
        $workSegments = $this->schedulingRangeExcludingDayOffService->workSegmentsExcludingDayOffs(
            $parentId,
            $assigneeId,
            $middleStart,
            $middleEnd
        );

        if ($workSegments === []) {
            throw ValidationException::withMessages([
                'duty_time' => [__('client user assignment insert day off conflict')],
            ]);
        }

        foreach ($workSegments as $segment) {
            if (! $this->replacementGuardAvailabilityService->assigneeHasShiftConflictForNewClientUserAssignment(
                $parentId,
                $assigneeId,
                $segment['start'],
                $segment['end'],
                $dutyTimeId,
                $excludeAssignmentId
            )) {
                return;
            }
        }

        throw ValidationException::withMessages([
            'duty_time' => [__('client user assignment shift conflict')],
        ]);
    }

    /**
     * @param  array{start: string, end: string}  $logicalRange
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{start: string, end: string, note: ?string}>  $dayOffOverlapsCollected
     */
    private function persistAssignmentPart(
        int $parentId,
        int $assigneeId,
        int $excludeAssignmentId,
        array $logicalRange,
        int $dutyTimeId,
        array $attributes,
        array &$dayOffOverlapsCollected
    ): void {
        $overlaps = $this->schedulingRangeExcludingDayOffService->overlappingDayOffRangesInScheduleRange(
            $parentId,
            $assigneeId,
            $logicalRange['start'],
            $logicalRange['end']
        );
        if ($overlaps !== []) {
            foreach ($overlaps as $overlap) {
                $dayOffOverlapsCollected[] = $overlap;
            }
        }

        $workSegments = $this->schedulingRangeExcludingDayOffService->workSegmentsExcludingDayOffs(
            $parentId,
            $assigneeId,
            $logicalRange['start'],
            $logicalRange['end']
        );

        foreach ($workSegments as $segment) {
            if ($this->replacementGuardAvailabilityService->assigneeHasShiftConflictForNewClientUserAssignment(
                $parentId,
                $assigneeId,
                $segment['start'],
                $segment['end'],
                $dutyTimeId,
                $excludeAssignmentId
            )) {
                continue;
            }

            $this->repository->create(array_merge($attributes, [
                'start_date' => $segment['start'],
                'end_date' => $segment['end'],
            ]));
        }
    }

    /**
     * @param  array<int, array{start: string, end: string, note: ?string}>  $overlaps
     */
    private function buildInsertDayOffWarning(int $assigneeId, array $overlaps): ?string
    {
        if ($overlaps === []) {
            return null;
        }

        $userName = User::query()->where('id', $assigneeId)->value('name') ?: (string) $assigneeId;
        $deduped = [];
        $seen = [];
        foreach ($overlaps as $range) {
            $key = $range['start'].'|'.$range['end'].'|'.($range['note'] ?? '');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $deduped[] = $range;
        }

        return __('client user assignment insert day off split notice', [
            'details' => $this->schedulingRangeExcludingDayOffService->formatGuardDayOffWarningLine(
                $userName,
                $deduped
            ),
        ]);
    }
}
