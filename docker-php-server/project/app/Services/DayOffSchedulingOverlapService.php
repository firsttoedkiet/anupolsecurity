<?php

namespace App\Services;

use App\Models\ClientUserAssignment;
use App\Models\PatrolWorkAssignment;
use App\Models\Scheduling;
use App\Models\UserDayOffEntry;
use App\Repositories\DayOffRepository;
use Carbon\CarbonImmutable;

class DayOffSchedulingOverlapService
{
    /**
     * Whether the user has any day-off entry whose date range overlaps [schedStart, schedEnd] (inclusive dates).
     */
    public function guardHasDayOffOverlappingSchedulingRange(
        int $parentId,
        int $guardUserId,
        string $scheduleStartYmd,
        string $scheduleEndYmd
    ): bool {
        $schStart = CarbonImmutable::parse($scheduleStartYmd)->startOfDay();
        $schEnd = CarbonImmutable::parse($scheduleEndYmd)->startOfDay();

        $entries = UserDayOffEntry::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $guardUserId)
            ->get(['id', 'entry_type', 'off_date', 'range_start', 'range_end']);

        foreach ($entries as $entry) {
            if (! $entry instanceof UserDayOffEntry) {
                continue;
            }

            [$dStart, $dEnd] = DayOffRepository::entryToRange($entry);
            if ($schStart->lte($dEnd) && $schEnd->gte($dStart)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Any assignment-like row overlaps the day-off inclusive range:
     * ตารางมอบหมายลูกค้ารปภ., มอบหมายลูกค้าให้ผู้ใช้ (staff), และงานสายตรวจ .
     *
     * (ชื่อเมธอดเดิม: scheduling เทียบความเข้ากันกับฟอร์มวันหยุดเดิม)
     */
    public function schedulingExistsOverlappingGuardDayOffRange(
        int $parentId,
        int $guardUserId,
        CarbonImmutable $offStart,
        CarbonImmutable $offEnd
    ): bool {
        $endStr = $offEnd->toDateString();
        $startStr = $offStart->toDateString();

        if (
            Scheduling::query()
                ->where('parent_id', $parentId)
                ->where('guard_id', $guardUserId)
                ->where('start_date', '<=', $endStr)
                ->where('end_date', '>=', $startStr)
                ->exists()
        ) {
            return true;
        }

        if (
            ClientUserAssignment::query()
                ->where('parent_id', $parentId)
                ->where('user_id', $guardUserId)
                ->where('start_date', '<=', $endStr)
                ->where('end_date', '>=', $startStr)
                ->exists()
        ) {
            return true;
        }

        return PatrolWorkAssignment::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $guardUserId)
            ->where('start_date', '<=', $endStr)
            ->where('end_date', '>=', $startStr)
            ->exists();
    }
}

