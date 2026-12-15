<?php

namespace App\Services;

use App\Models\UserDayOffEntry;
use App\Repositories\DayOffRepository;
use Carbon\CarbonImmutable;

class SchedulingRangeExcludingDayOffService
{
    /**
     * ช่วงวันหยุดที่ทับกับช่วงมอบหมาย (ตัดให้อยู่ในช่วงงาน) — ใช้แจ้งเตือน
     *
     * @return array<int, array{start: string, end: string, note: ?string}>
     */
    public function overlappingDayOffRangesInScheduleRange(
        int $parentId,
        int $guardUserId,
        string $scheduleStartYmd,
        string $scheduleEndYmd
    ): array {
        $schStart = CarbonImmutable::parse($scheduleStartYmd)->startOfDay();
        $schEnd = CarbonImmutable::parse($scheduleEndYmd)->startOfDay();
        if ($schEnd->lt($schStart)) {
            return [];
        }

        $out = [];
        $entries = UserDayOffEntry::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $guardUserId)
            ->get(['id', 'entry_type', 'off_date', 'range_start', 'range_end', 'note']);

        foreach ($entries as $entry) {
            if (! $entry instanceof UserDayOffEntry) {
                continue;
            }
            [$dStart, $dEnd] = DayOffRepository::entryToRange($entry);
            if (! $schStart->lte($dEnd) || ! $schEnd->gte($dStart)) {
                continue;
            }
            $clipStart = $dStart->lt($schStart) ? $schStart : $dStart;
            $clipEnd = $dEnd->gt($schEnd) ? $schEnd : $dEnd;
            $out[] = [
                'start' => $clipStart->toDateString(),
                'end' => $clipEnd->toDateString(),
                'note' => isset($entry->note) && trim((string) $entry->note) !== ''
                    ? trim((string) $entry->note)
                    : null,
            ];
        }

        return $out;
    }

    /**
     * ช่วงวันที่สามารถมอบหมายงานได้หลังตัดวันหยุดออก
     *
     * @return array<int, array{start: string, end: string}>
     */
    public function workSegmentsExcludingDayOffs(
        int $parentId,
        int $guardUserId,
        string $scheduleStartYmd,
        string $scheduleEndYmd
    ): array {
        $schStart = CarbonImmutable::parse($scheduleStartYmd)->startOfDay();
        $schEnd = CarbonImmutable::parse($scheduleEndYmd)->startOfDay();
        if ($schEnd->lt($schStart)) {
            return [];
        }

        $segments = [[
            'start' => $schStart->toDateString(),
            'end' => $schEnd->toDateString(),
        ]];

        foreach ($this->mergedDayOffRangesOverlapping($parentId, $guardUserId, $schStart, $schEnd) as $off) {
            $segments = $this->subtractDayOffFromSegments($segments, $off['start'], $off['end']);
        }

        return $segments;
    }

    /**
     * @param  array<int, array{start: string, end: string, note: ?string}>  $ranges
     */
    public function formatDayOffRangesForMessage(array $ranges): string
    {
        $parts = [];
        foreach ($ranges as $range) {
            $start = dateFormat($range['start']);
            $end = dateFormat($range['end']);
            $part = $start === $end ? $start : $start.' – '.$end;
            if (! empty($range['note'])) {
                $part .= ' ('.$range['note'].')';
            }
            $parts[] = $part;
        }

        return implode(', ', $parts);
    }

    /**
     * @param  array<int, array{start: string, end: string, note: ?string}>  $ranges
     */
    public function formatGuardDayOffWarningLine(string $guardName, array $ranges): string
    {
        return $guardName.': '.$this->formatDayOffRangesForMessage($ranges);
    }

    /**
     * @return array<int, array{start: string, end: string}>
     */
    private function mergedDayOffRangesOverlapping(
        int $parentId,
        int $guardUserId,
        CarbonImmutable $schStart,
        CarbonImmutable $schEnd
    ): array {
        $raw = [];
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
                $raw[] = ['start' => $dStart, 'end' => $dEnd];
            }
        }

        if ($raw === []) {
            return [];
        }

        usort($raw, static fn (array $a, array $b): int => $a['start'] <=> $b['start']);

        $merged = [];
        foreach ($raw as $range) {
            if ($merged === []) {
                $merged[] = $range;
                continue;
            }
            $lastIdx = count($merged) - 1;
            $last = $merged[$lastIdx];
            if ($range['start']->lte($last['end']->addDay())) {
                if ($range['end']->gt($last['end'])) {
                    $merged[$lastIdx]['end'] = $range['end'];
                }
            } else {
                $merged[] = $range;
            }
        }

        return array_map(static fn (array $r): array => [
            'start' => $r['start']->toDateString(),
            'end' => $r['end']->toDateString(),
        ], $merged);
    }

    /**
     * @param  array<int, array{start: string, end: string}>  $segments
     * @return array<int, array{start: string, end: string}>
     */
    private function subtractDayOffFromSegments(array $segments, string $offStartYmd, string $offEndYmd): array
    {
        $o1 = CarbonImmutable::parse($offStartYmd)->startOfDay();
        $o2 = CarbonImmutable::parse($offEndYmd)->startOfDay();
        $result = [];

        foreach ($segments as $seg) {
            $s = CarbonImmutable::parse($seg['start'])->startOfDay();
            $e = CarbonImmutable::parse($seg['end'])->startOfDay();

            if ($s->gt($o2) || $e->lt($o1)) {
                $result[] = $seg;

                continue;
            }

            $beforeOffEnd = $o1->subDay();
            $leftEnd = $e->lt($beforeOffEnd) ? $e : $beforeOffEnd;
            if ($s->lte($leftEnd)) {
                $result[] = [
                    'start' => $s->toDateString(),
                    'end' => $leftEnd->toDateString(),
                ];
            }

            $afterOffStart = $o2->addDay();
            $rightStart = $s->gt($afterOffStart) ? $s : $afterOffStart;
            if ($rightStart->lte($e)) {
                $result[] = [
                    'start' => $rightStart->toDateString(),
                    'end' => $e->toDateString(),
                ];
            }
        }

        return $result;
    }
}
