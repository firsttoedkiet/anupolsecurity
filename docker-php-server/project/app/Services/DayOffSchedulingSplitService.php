<?php

namespace App\Services;

use App\Models\Scheduling;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class DayOffSchedulingSplitService
{
    /**
     * แยกตารางมอบหมายรปภ.–ไซต์ให้เหลือช่วงก่อนและหลังวันหยุด (รวมถึงลบแถวถ้าถูกครอบทั้งช่วง)
     */
    public function splitSchedulingsForDayOffRange(
        int $parentId,
        int $guardUserId,
        CarbonImmutable $offStart,
        CarbonImmutable $offEnd
    ): void {
        DB::transaction(function () use ($parentId, $guardUserId, $offStart, $offEnd): void {
            $startStr = $offStart->toDateString();
            $endStr = $offEnd->toDateString();

            $rows = Scheduling::query()
                ->where('parent_id', $parentId)
                ->where('guard_id', $guardUserId)
                ->where('start_date', '<=', $endStr)
                ->where('end_date', '>=', $startStr)
                ->lockForUpdate()
                ->get();

            foreach ($rows as $row) {
                if (! $row instanceof Scheduling) {
                    continue;
                }
                if ($row->start_date === null || $row->start_date === '' || $row->end_date === null || $row->end_date === '') {
                    continue;
                }

                $this->splitOneScheduling($row, $offStart, $offEnd);
            }
        });
    }

    private function splitOneScheduling(
        Scheduling $row,
        CarbonImmutable $offStart,
        CarbonImmutable $offEnd
    ): void {
        $s = CarbonImmutable::parse((string) $row->start_date)->startOfDay();
        $e = CarbonImmutable::parse((string) $row->end_date)->startOfDay();
        $o1 = $offStart->startOfDay();
        $o2 = $offEnd->startOfDay();

        // ไม่ทับ (ไม่ควรเกิดถ้า query ถูกต้อง)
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
