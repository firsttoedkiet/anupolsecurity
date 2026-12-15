<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\SchedulingRepository;
use App\Support\AssignmentRangeSplit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchedulingInsertService
{
    public function __construct(
        private SchedulingRepository $schedulingRepository,
        private SchedulingCreationService $schedulingCreationService,
        private ReplacementGuardAvailabilityService $replacementGuardAvailabilityService,
        private SchedulingRangeExcludingDayOffService $schedulingRangeExcludingDayOffService
    ) {
    }

    /**
     * @param  array<string, mixed>  $validated  จาก StoreSchedulingInsertRequest
     * @return array{message: string, warning: ?string}
     */
    public function insert(int $parentId, string $encryptedRouteId, array $validated): array
    {
        try {
            $rowId = (int) decrypt($encryptedRouteId);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['insert_start' => [__('Invalid request.')]]);
        }

        $parent = $this->schedulingRepository->findForParent($rowId, $parentId);
        if (! $parent) {
            throw ValidationException::withMessages(['insert_start' => [__('Record not found.')]]);
        }

        $segments = AssignmentRangeSplit::split(
            (string) $parent->start_date,
            (string) $parent->end_date,
            (string) $validated['insert_start'],
            (string) $validated['insert_end'],
        );

        $guardId = (int) $parent->guard_id;
        $excludeId = (int) $parent->id;
        $middle = $segments['middle'];

        $this->assertMiddleInsertable(
            $parentId,
            $guardId,
            $excludeId,
            $middle['start'],
            $middle['end'],
            (int) $validated['duty_time']
        );

        $notesMiddle = isset($validated['notes']) && is_string($validated['notes']) && trim($validated['notes']) !== ''
            ? trim($validated['notes'])
            : null;

        $errorMessages = [];
        $dayOffOverlapsCollected = [];

        DB::transaction(function () use (
            $parent,
            $parentId,
            $segments,
            $validated,
            $notesMiddle,
            $guardId,
            $excludeId,
            &$errorMessages,
            &$dayOffOverlapsCollected
        ): void {
            $parent->delete();

            $copyBase = [
                'guard_id' => $guardId,
                'parent_id' => $parentId,
                'is_replacement' => (bool) ($parent->is_replacement ?? false),
                'replaced_guard_id' => $parent->replaced_guard_id,
                'replacement_assigned_at' => $parent->replacement_assigned_at,
            ];

            if ($segments['head'] !== null) {
                $this->persistSchedulingPart(
                    $parentId,
                    $guardId,
                    $excludeId,
                    $segments['head'],
                    (int) $parent->duty_time,
                    array_merge($copyBase, [
                        'client' => (int) $parent->client,
                        'location' => (int) $parent->location,
                        'duty_time' => (int) $parent->duty_time,
                        'notes' => $parent->notes,
                    ]),
                    $errorMessages,
                    $dayOffOverlapsCollected
                );
            }

            $this->persistSchedulingPart(
                $parentId,
                $guardId,
                $excludeId,
                $segments['middle'],
                (int) $validated['duty_time'],
                [
                    'guard_id' => $guardId,
                    'parent_id' => $parentId,
                    'client' => (int) $validated['client'],
                    'location' => (int) $validated['location'],
                    'duty_time' => (int) $validated['duty_time'],
                    'notes' => $notesMiddle,
                    'is_replacement' => false,
                    'replaced_guard_id' => null,
                    'replacement_assigned_at' => null,
                ],
                $errorMessages,
                $dayOffOverlapsCollected
            );

            if ($segments['tail'] !== null) {
                $this->persistSchedulingPart(
                    $parentId,
                    $guardId,
                    $excludeId,
                    $segments['tail'],
                    (int) $parent->duty_time,
                    array_merge($copyBase, [
                        'client' => (int) $parent->client,
                        'location' => (int) $parent->location,
                        'duty_time' => (int) $parent->duty_time,
                        'notes' => $parent->notes,
                    ]),
                    $errorMessages,
                    $dayOffOverlapsCollected
                );
            }
        });

        $message = __('Scheduling insert completed.');
        if ($errorMessages !== []) {
            $message .= '</br>'.implode('</br>', array_unique($errorMessages));
        }

        $warning = $this->buildInsertDayOffWarning($parentId, $guardId, $dayOffOverlapsCollected);

        return [
            'message' => $message,
            'warning' => $warning,
        ];
    }

    private function assertMiddleInsertable(
        int $parentId,
        int $guardId,
        int $excludeSchedulingId,
        string $middleStart,
        string $middleEnd,
        int $dutyTimeId
    ): void {
        $workSegments = $this->schedulingRangeExcludingDayOffService->workSegmentsExcludingDayOffs(
            $parentId,
            $guardId,
            $middleStart,
            $middleEnd
        );

        if ($workSegments === []) {
            throw ValidationException::withMessages([
                'duty_time' => [__('scheduling insert day off conflict')],
            ]);
        }

        foreach ($workSegments as $segment) {
            if (! $this->replacementGuardAvailabilityService->guardHasShiftConflictForReplacementRange(
                $parentId,
                $guardId,
                $excludeSchedulingId,
                $segment['start'],
                $segment['end'],
                $dutyTimeId,
                null
            )) {
                return;
            }
        }

        throw ValidationException::withMessages([
            'duty_time' => [__('scheduling update shift conflict')],
        ]);
    }

    /**
     * @param  array{start: string, end: string}  $logicalRange
     * @param  array<string, mixed>  $attributes
     * @param  array<int, string>  $errorMessages
     * @param  array<int, array{start: string, end: string, note: ?string}>  $dayOffOverlapsCollected
     */
    private function persistSchedulingPart(
        int $parentId,
        int $guardId,
        int $excludeSchedulingId,
        array $logicalRange,
        int $dutyTimeId,
        array $attributes,
        array &$errorMessages,
        array &$dayOffOverlapsCollected
    ): void {
        $overlaps = $this->schedulingRangeExcludingDayOffService->overlappingDayOffRangesInScheduleRange(
            $parentId,
            $guardId,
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
            $guardId,
            $logicalRange['start'],
            $logicalRange['end']
        );

        foreach ($workSegments as $segment) {
            if ($this->replacementGuardAvailabilityService->guardHasShiftConflictForReplacementRange(
                $parentId,
                $guardId,
                $excludeSchedulingId,
                $segment['start'],
                $segment['end'],
                $dutyTimeId,
                null
            )) {
                continue;
            }

            $this->schedulingCreationService->createSingleWithNotifications(
                array_merge($attributes, [
                    'start_date' => $segment['start'],
                    'end_date' => $segment['end'],
                ]),
                $parentId,
                $errorMessages
            );
        }
    }

    /**
     * @param  array<int, array{start: string, end: string, note: ?string}>  $overlaps
     */
    private function buildInsertDayOffWarning(int $parentId, int $guardId, array $overlaps): ?string
    {
        if ($overlaps === []) {
            return null;
        }

        $guardName = User::query()->where('id', $guardId)->value('name') ?: (string) $guardId;

        return __('scheduling insert day off split notice', [
            'details' => $this->schedulingRangeExcludingDayOffService->formatGuardDayOffWarningLine(
                $guardName,
                $this->dedupeDayOffRanges($overlaps)
            ),
        ]);
    }

    /**
     * @param  array<int, array{start: string, end: string, note: ?string}>  $ranges
     * @return array<int, array{start: string, end: string, note: ?string}>
     */
    private function dedupeDayOffRanges(array $ranges): array
    {
        $seen = [];
        $out = [];
        foreach ($ranges as $range) {
            $key = $range['start'].'|'.$range['end'].'|'.($range['note'] ?? '');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $range;
        }

        return $out;
    }
}
