<?php

namespace App\Services;

use App\Models\PatrolWorkAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class DayOffPatrolWorkAssignmentSplitService
{
    /**
     * แยกงานมอบหมายสายตรวจรอบช่วงวันหยุด (รักษาไซต์ผ่าน pivot patrol_work_assignment_sites)
     */
    public function splitAssignmentsForDayOffRange(
        int $parentId,
        int $assigneeUserId,
        CarbonImmutable $offStart,
        CarbonImmutable $offEnd
    ): void {
        DB::transaction(function () use ($parentId, $assigneeUserId, $offStart, $offEnd): void {
            $startStr = $offStart->toDateString();
            $endStr = $offEnd->toDateString();

            $rows = PatrolWorkAssignment::query()
                ->where('parent_id', $parentId)
                ->where('user_id', $assigneeUserId)
                ->where('start_date', '<=', $endStr)
                ->where('end_date', '>=', $startStr)
                ->lockForUpdate()
                ->get();

            foreach ($rows as $row) {
                if (! $row instanceof PatrolWorkAssignment) {
                    continue;
                }
                if ($row->start_date === null || $row->end_date === null) {
                    continue;
                }

                $this->splitOneAssignment($row, $offStart, $offEnd);
            }
        });
    }

    private function splitOneAssignment(
        PatrolWorkAssignment $row,
        CarbonImmutable $offStart,
        CarbonImmutable $offEnd
    ): void {
        $siteIds = $row->sites()->allRelatedIds()->values()->all();

        $s = CarbonImmutable::parse($row->start_date)->startOfDay();
        $e = CarbonImmutable::parse($row->end_date)->startOfDay();
        $o1 = $offStart->startOfDay();
        $o2 = $offEnd->startOfDay();

        if ($s->gt($o2) || $e->lt($o1)) {
            return;
        }

        $beforeOffEnd = $o1->subDay();
        $leftEnd = $e->lt($beforeOffEnd) ? $e : $beforeOffEnd;
        $hasLeft = $s->lte($leftEnd);

        $afterOffStart = $o2->addDay();
        $rightStart = $s->gt($afterOffStart) ? $s : $afterOffStart;
        $hasRight = $rightStart->lte($e);

        if ($hasLeft && $hasRight) {
            $right = $row->replicate();
            $row->start_date = $s->toDateString();
            $row->end_date = $leftEnd->toDateString();
            $row->save();

            $right->start_date = $rightStart->toDateString();
            $right->end_date = $e->toDateString();
            $right->save();

            if (! $right->applies_to_all_sites) {
                $right->sites()->sync($siteIds);
            }

            return;
        }

        if ($hasLeft) {
            $row->start_date = $s->toDateString();
            $row->end_date = $leftEnd->toDateString();
            $row->save();

            return;
        }

        if ($hasRight) {
            $row->start_date = $rightStart->toDateString();
            $row->end_date = $e->toDateString();
            $row->save();

            return;
        }

        $row->delete();
    }
}
