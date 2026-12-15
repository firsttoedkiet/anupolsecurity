<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * แบ่งช่วงวันที่แม่ (S..E) ด้วยช่วงแทรก (I1..I2) ที่อยู่ภายในแม่
 *
 * @phpstan-type Segment array{start: string, end: string}
 */
class AssignmentRangeSplit
{
    /**
     * @return array{head: ?Segment, middle: Segment, tail: ?Segment}
     *
     * @throws ValidationException
     */
    public static function split(string $parentStart, string $parentEnd, string $insertStart, string $insertEnd): array
    {
        $s = Carbon::parse($parentStart)->startOfDay();
        $e = Carbon::parse($parentEnd)->startOfDay();
        $i1 = Carbon::parse($insertStart)->startOfDay();
        $i2 = Carbon::parse($insertEnd)->startOfDay();

        if ($s->gt($e)) {
            throw ValidationException::withMessages([
                'insert_start' => [__('Invalid parent date range.')],
            ]);
        }

        if ($i1->gt($i2)) {
            throw ValidationException::withMessages([
                'insert_end' => [__('The end date must be on or after the start date.')],
            ]);
        }

        if ($i1->lt($s) || $i2->gt($e)) {
            throw ValidationException::withMessages([
                'insert_start' => [__('Insert range must fall within the original assignment dates.')],
            ]);
        }

        if ($i1->equalTo($s) && $i2->equalTo($e)) {
            throw ValidationException::withMessages([
                'insert_start' => [__('For the full date range, use edit instead of insert.')],
            ]);
        }

        $head = null;
        if ($i1->gt($s)) {
            $headEnd = $i1->copy()->subDay();
            $head = [
                'start' => $s->toDateString(),
                'end' => $headEnd->toDateString(),
            ];
        }

        $middle = [
            'start' => $i1->toDateString(),
            'end' => $i2->toDateString(),
        ];

        $tail = null;
        if ($i2->lt($e)) {
            $tailStart = $i2->copy()->addDay();
            $tail = [
                'start' => $tailStart->toDateString(),
                'end' => $e->toDateString(),
            ];
        }

        return [
            'head' => $head,
            'middle' => $middle,
            'tail' => $tail,
        ];
    }
}
