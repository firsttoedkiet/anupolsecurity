<?php

namespace App\Services;

use App\Models\UserDayOffEntry;
use App\Repositories\DayOffRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DayOffService
{
    public function __construct(
        private DayOffRepository $repository,
        private DayOffSchedulingSplitService $dayOffSchedulingSplitService,
        private DayOffClientUserAssignmentSplitService $dayOffClientUserAssignmentSplitService,
        private DayOffPatrolWorkAssignmentSplitService $dayOffPatrolWorkAssignmentSplitService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function validatedAttributesForStore(int $parentId, int $userId, array $input, ?int $excludeEntryId = null): array
    {
        $validator = Validator::make($input, [
            'entry_type' => ['required', 'in:single,range'],
            'off_date' => ['nullable', 'date'],
            'range_start' => ['nullable', 'date'],
            'range_end' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $validator->after(function ($validator) use ($input): void {
            $type = $input['entry_type'] ?? '';
            if ($type === UserDayOffEntry::ENTRY_SINGLE) {
                if (empty($input['off_date'])) {
                    $validator->errors()->add('off_date', __('validation.required', ['attribute' => __('day off field off date')]));
                }
            }
            if ($type === UserDayOffEntry::ENTRY_RANGE) {
                if (empty($input['range_start'])) {
                    $validator->errors()->add('range_start', __('validation.required', ['attribute' => __('day off field range start')]));
                }
                if (empty($input['range_end'])) {
                    $validator->errors()->add('range_end', __('validation.required', ['attribute' => __('day off field range end')]));
                }
            }
        });

        $validator->validate();

        /** @var array<string, mixed> $data */
        $data = $validator->validated();
        $entryType = (string) $data['entry_type'];

        $attributes = [
            'parent_id' => $parentId,
            'user_id' => $userId,
            'entry_type' => $entryType,
            'off_date' => null,
            'range_start' => null,
            'range_end' => null,
            'note' => isset($data['note']) ? trim((string) $data['note']) : null,
        ];

        if ($entryType === UserDayOffEntry::ENTRY_SINGLE) {
            $attributes['off_date'] = CarbonImmutable::parse((string) $input['off_date'])->toDateString();
            $offDay = CarbonImmutable::parse($attributes['off_date'])->startOfDay();
            $this->assertNoOverlap($parentId, $userId, $offDay, $offDay, $excludeEntryId);
            $this->applyAssignmentSplitsForDayOffRange($parentId, $userId, $offDay, $offDay);

            return $attributes;
        }

        $rangeStart = CarbonImmutable::parse((string) $input['range_start'])->startOfDay();
        $rangeEnd = CarbonImmutable::parse((string) $input['range_end'])->startOfDay();

        if ($rangeEnd->lt($rangeStart)) {
            throw ValidationException::withMessages([
                'range_end' => __('day off validation range order'),
            ]);
        }

        $attributes['range_start'] = $rangeStart->toDateString();
        $attributes['range_end'] = $rangeEnd->toDateString();

        $this->assertNoOverlap($parentId, $userId, $rangeStart, $rangeEnd, $excludeEntryId);
        $this->applyAssignmentSplitsForDayOffRange($parentId, $userId, $rangeStart, $rangeEnd);

        return $attributes;
    }

    /**
     * แยกตารางรปภ.–ไซต์, มอบหมายผู้ใช้–ลูกค้า, และงานสายตรวจรอบช่วงวันหยุด
     */
    protected function applyAssignmentSplitsForDayOffRange(
        int $parentId,
        int $userId,
        CarbonImmutable $offStart,
        CarbonImmutable $offEnd
    ): void {
        $this->dayOffSchedulingSplitService->splitSchedulingsForDayOffRange($parentId, $userId, $offStart, $offEnd);
        $this->dayOffClientUserAssignmentSplitService->splitAssignmentsForDayOffRange($parentId, $userId, $offStart, $offEnd);
        $this->dayOffPatrolWorkAssignmentSplitService->splitAssignmentsForDayOffRange($parentId, $userId, $offStart, $offEnd);
    }

    protected function assertNoOverlap(
        int $parentId,
        int $userId,
        CarbonImmutable $newStart,
        CarbonImmutable $newEnd,
        ?int $excludeEntryId
    ): void {
        $existing = $this->repository->entriesForUserExcludingId($parentId, $userId, $excludeEntryId);

        foreach ($existing as $entry) {
            [$eStart, $eEnd] = DayOffRepository::entryToRange($entry);
            if ($newStart->lte($eEnd) && $newEnd->gte($eStart)) {
                throw ValidationException::withMessages([
                    'entry_type' => __('day off validation overlap'),
                ]);
            }
        }
    }

}
