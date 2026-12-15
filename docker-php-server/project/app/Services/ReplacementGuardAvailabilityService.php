<?php

namespace App\Services;

use App\Models\ClientUserAssignment;
use App\Models\Guard;
use App\Models\Scheduling;
use App\Repositories\SchedulingRepository;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * ตรวจว่า รปภ. "วุ่ย" หรือไม่ โดยดูทับซ้อนระดับกะ (duty_working_times) ไม่ใช่แค่ทับวันที่
 */
class ReplacementGuardAvailabilityService
{
    /** @var array<string, array<int, array<int, int>>> */
    private array $dutySegmentsCache = [];

    public function __construct(
        private SchedulingRepository $schedulingRepository
    ) {
    }

    /**
     * แปลงข้อมูลจากฟอร์ม availability[วัน][start_time|end_time] เป็น map รายวัน (null = ไม่ว่างเวรวันนั้น)
     *
     * @param  array<string, mixed>  $availabilityInput
     * @return array<string, null|array{start_time: string, end_time: string}>
     */
    public function normalizeWeeklyAvailabilityFromForm(array $availabilityInput): array
    {
        $allowed = array_keys(Guard::$days);
        $out = array_fill_keys($allowed, null);
        foreach ($availabilityInput as $dayName => $row) {
            if (!is_array($row) || !in_array($dayName, $allowed, true)) {
                continue;
            }
            $st = trim((string) ($row['start_time'] ?? ''));
            $et = trim((string) ($row['end_time'] ?? ''));
            if ($st === '' && $et === '') {
                $out[$dayName] = null;
            } elseif ($st !== '' && $et !== '') {
                $out[$dayName] = ['start_time' => $st, 'end_time' => $et];
            }
        }

        return $out;
    }

    /**
     * ตรวจว่าการตั้งค่า availability รายสัปดาห์ครอบคลุมกะงานที่มีอยู่แล้วหรือไม่ (นับเฉพาะงานที่ end_date >= วันนี้)
     */
    public function getWeeklyAvailabilityConflictMessage(int $parentId, int $guardUserId, array $availabilityByDay): ?string
    {
        $fromDate = Carbon::today()->toDateString();

        $schedulings = $this->schedulingRepository->getActiveForGuardFromDate($parentId, $guardUserId, $fromDate);
        foreach ($schedulings as $s) {
            $dutyId = (int) ($s->duty_time ?? 0);
            $start = max((string) $s->start_date, $fromDate);
            $end = (string) $s->end_date;
            if ($start > $end) {
                continue;
            }
            foreach (CarbonPeriod::create($start, $end) as $d) {
                $dayName = $d->locale('en')->dayName;
                $win = $availabilityByDay[$dayName] ?? null;
                if (!$this->weeklyAvailabilityWindowCoversDuty($parentId, $dutyId, $dayName, $win)) {
                    return __('Cannot save availability: this guard has scheduled assignments in this period that fall outside the selected hours.');
                }
            }
        }

        return null;
    }

    /**
     * รปภ. ยังมีแถวใน schedulings ที่คาบเกี่ยวกับวันนี้เป็นต้นไปหรือไม่ (ตรงกับหน้า scheduling)
     */
    public function guardHasActiveOrFutureWorkAssignments(int $parentId, int $guardUserId): bool
    {
        $fromDate = Carbon::today()->toDateString();

        return $this->schedulingRepository->getActiveForGuardFromDate($parentId, $guardUserId, $fromDate)->isNotEmpty();
    }

    /**
     * รปภ. ที่มีงานทับกะกับกะอ้างอิงในวันที่กำหนด (ใช้กับหาคนแทนจากตารางงานรายวัน)
     *
     * @return list<int>
     */
    public function getBusyGuardIdsForDateAndDuty(
        int $parentId,
        string $date,
        int $referenceDutyTimeId,
        ?int $clientOnlyFilter = null
    ): array {
        $dayName = Carbon::parse($date)->locale('en')->dayName;
        $refSegments = $this->getDutySegmentsForDutyAndDay($parentId, $referenceDutyTimeId, $dayName);

        $query = DB::table('schedulings')
            ->where('parent_id', $parentId)
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date);
        if ($clientOnlyFilter !== null) {
            $query->where('client', $clientOnlyFilter);
        }
        $rows = $query->get(['guard_id', 'duty_time']);

        if ($refSegments === []) {
            return $rows->pluck('guard_id')->unique()->values()->all();
        }

        $busy = [];
        foreach ($rows as $row) {
            $dutyId = (int) ($row->duty_time ?? 0);
            $segs = $this->getDutySegmentsForDutyAndDay($parentId, $dutyId ?: null, $dayName);
            if ($segs === []) {
                $busy[] = (int) $row->guard_id;
                continue;
            }
            if ($this->segmentsOverlap($refSegments, $segs)) {
                $busy[] = (int) $row->guard_id;
            }
        }

        return array_values(array_unique($busy));
    }

    /**
     * ตรวจก่อนสร้างตารางงานใหม่ — รปภ. คนนี้มีงานเดิมที่ชนกับกะ/ช่วงวันที่จะมอบหมายหรือไม่
     * (ใช้ id 0 เป็น exclude เพื่อไม่ยกเว้นแถวใด — เทียบกับ guardHasShiftConflictForReplacementRange)
     */
    public function guardHasShiftConflictForNewSchedule(
        int $parentId,
        int $guardId,
        string $startDate,
        string $endDate,
        int $newDutyTimeId
    ): bool {
        return $this->guardHasShiftConflictForReplacementRange(
            $parentId,
            $guardId,
            0,
            $startDate,
            $endDate,
            $newDutyTimeId,
            null
        );
    }

    /**
     * มอบหมายผู้ใช้ (client user assignment) — ชนกับตารางงานรปภ. และ/หรือมอบหมายเดิมในช่วงวันที่เดียวกันหรือไม่
     * (logic เดียวกับ scheduling: ทับวันที่ + ช่วงเวลากะจาก duty_working_times)
     *
     * @param  int  $excludeClientUserAssignmentId  0 = ไม่ยกเว้น (สร้างใหม่), >0 = แก้ไขแถวนั้น
     */
    public function assigneeHasShiftConflictForNewClientUserAssignment(
        int $parentId,
        int $assigneeUserId,
        string $startDate,
        string $endDate,
        int $newDutyTimeId,
        int $excludeClientUserAssignmentId = 0
    ): bool {
        if ($this->guardHasShiftConflictForReplacementRange(
            $parentId,
            $assigneeUserId,
            0,
            $startDate,
            $endDate,
            $newDutyTimeId,
            null
        )) {
            return true;
        }

        $query = ClientUserAssignment::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $assigneeUserId)
            ->where('id', '!=', $excludeClientUserAssignmentId)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->where('start_date', '<=', $endDate)->where('end_date', '>=', $startDate);
            });
        $rows = $query->get(['id', 'start_date', 'end_date', 'duty_time']);

        foreach ($rows as $s) {
            $sd = $s->start_date instanceof Carbon ? $s->start_date->toDateString() : (string) $s->start_date;
            $ed = $s->end_date instanceof Carbon ? $s->end_date->toDateString() : (string) $s->end_date;
            $overlapStart = max($sd, $startDate);
            $overlapEnd = min($ed, $endDate);
            if ($overlapStart > $overlapEnd) {
                continue;
            }
            if ($this->dutyPairOverlapsOnDateRange(
                $parentId,
                $newDutyTimeId,
                (int) ($s->duty_time ?? 0),
                $overlapStart,
                $overlapEnd
            )) {
                return true;
            }
        }

        return false;
    }

    /**
     * รปภ. ที่ชนกะกับช่วงที่ต้องแทน (ใช้ตอนมอบหมายแทน — ไม่นับแถว scheduling ที่กำลังแก้)
     */
    public function guardHasShiftConflictForReplacementRange(
        int $parentId,
        int $guardId,
        int $excludeSchedulingId,
        string $repStart,
        string $repEnd,
        int $referenceDutyTimeId,
        ?int $clientOnlyFilter = null
    ): bool {
        $query = Scheduling::query()
            ->where('parent_id', $parentId)
            ->where('guard_id', $guardId)
            ->where('id', '!=', $excludeSchedulingId)
            ->where(function ($q) use ($repStart, $repEnd) {
                $q->where('start_date', '<=', $repEnd)->where('end_date', '>=', $repStart);
            });
        if ($clientOnlyFilter !== null) {
            $query->where('client', $clientOnlyFilter);
        }
        $rows = $query->get(['id', 'start_date', 'end_date', 'duty_time']);

        foreach ($rows as $s) {
            $overlapStart = max($s->start_date, $repStart);
            $overlapEnd = min($s->end_date, $repEnd);
            if ($overlapStart > $overlapEnd) {
                continue;
            }
            if ($this->dutyPairOverlapsOnDateRange(
                $parentId,
                $referenceDutyTimeId,
                (int) ($s->duty_time ?? 0),
                $overlapStart,
                $overlapEnd
            )) {
                return true;
            }
        }

        return false;
    }

    /**
     * รปภ. ที่ไม่สามารถรับแทนตามใบลาได้ (ชนกะกับตารางของคนลา)
     *
     * @return list<int>
     */
    public function getBusyGuardIdsForLeaveReplacement(
        int $parentId,
        string $leaveStart,
        string $leaveEnd,
        int $leaveGuardId,
        ?int $clientOnlyFilter = null
    ): array {
        $leaveQuery = Scheduling::query()
            ->where('parent_id', $parentId)
            ->where('guard_id', $leaveGuardId)
            ->where(function ($q) use ($leaveStart, $leaveEnd) {
                $q->where('start_date', '<=', $leaveEnd)->where('end_date', '>=', $leaveStart);
            });
        if ($clientOnlyFilter !== null) {
            $leaveQuery->where('client', $clientOnlyFilter);
        }
        $leaveRows = $leaveQuery->get(['id', 'start_date', 'end_date', 'duty_time']);

        $candQuery = Scheduling::query()
            ->where('parent_id', $parentId)
            ->where('guard_id', '!=', $leaveGuardId)
            ->where(function ($q) use ($leaveStart, $leaveEnd) {
                $q->where('start_date', '<=', $leaveEnd)->where('end_date', '>=', $leaveStart);
            });
        if ($clientOnlyFilter !== null) {
            $candQuery->where('client', $clientOnlyFilter);
        }
        $candRows = $candQuery->get(['id', 'guard_id', 'start_date', 'end_date', 'duty_time']);

        $busy = [];
        foreach ($candRows as $c) {
            foreach ($leaveRows as $l) {
                $overlapStart = max($c->start_date, $l->start_date);
                $overlapEnd = min($c->end_date, $l->end_date);
                if ($overlapStart > $overlapEnd) {
                    continue;
                }
                if ($this->dutyPairOverlapsOnDateRange(
                    $parentId,
                    (int) ($l->duty_time ?? 0),
                    (int) ($c->duty_time ?? 0),
                    $overlapStart,
                    $overlapEnd
                )) {
                    $busy[] = (int) $c->guard_id;
                    break;
                }
            }
        }

        return array_values(array_unique($busy));
    }

    public function guardHasLeaveReplacementConflict(
        int $parentId,
        int $candidateGuardId,
        int $leaveGuardId,
        string $leaveStart,
        string $leaveEnd,
        ?int $clientOnlyFilter = null
    ): bool {
        $leaveQuery = Scheduling::query()
            ->where('parent_id', $parentId)
            ->where('guard_id', $leaveGuardId)
            ->where(function ($q) use ($leaveStart, $leaveEnd) {
                $q->where('start_date', '<=', $leaveEnd)->where('end_date', '>=', $leaveStart);
            });
        if ($clientOnlyFilter !== null) {
            $leaveQuery->where('client', $clientOnlyFilter);
        }
        $leaveRows = $leaveQuery->get(['id', 'start_date', 'end_date', 'duty_time']);

        $candQuery = Scheduling::query()
            ->where('parent_id', $parentId)
            ->where('guard_id', $candidateGuardId)
            ->where(function ($q) use ($leaveStart, $leaveEnd) {
                $q->where('start_date', '<=', $leaveEnd)->where('end_date', '>=', $leaveStart);
            });
        if ($clientOnlyFilter !== null) {
            $candQuery->where('client', $clientOnlyFilter);
        }
        $candRows = $candQuery->get(['id', 'start_date', 'end_date', 'duty_time']);

        foreach ($candRows as $c) {
            foreach ($leaveRows as $l) {
                $overlapStart = max($c->start_date, $l->start_date);
                $overlapEnd = min($c->end_date, $l->end_date);
                if ($overlapStart > $overlapEnd) {
                    continue;
                }
                if ($this->dutyPairOverlapsOnDateRange(
                    $parentId,
                    (int) ($l->duty_time ?? 0),
                    (int) ($c->duty_time ?? 0),
                    $overlapStart,
                    $overlapEnd
                )) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * รายการกะที่รปภ.แต่ละคนมีในวันที่กำหนด (แสดงตอนหาคนแทน)
     *
     * @param list<int> $guardIds
     * @return array<int, list<array<string, mixed>>>
     */
    public function getShiftsOnDateForGuards(int $parentId, string $date, array $guardIds): array
    {
        $guardIds = array_values(array_unique(array_filter(array_map('intval', $guardIds))));
        if ($guardIds === []) {
            return [];
        }

        $dayName = Carbon::parse($date)->locale('en')->dayName;

        $rows = DB::table('schedulings')
            ->select([
                'schedulings.guard_id',
                'schedulings.id as scheduling_id',
                'duty_times.title as duty_title',
                'duty_working_times.from_time',
                'duty_working_times.to_time',
                'users.name as client_name',
                'client_locations.site_name',
            ])
            ->join('duty_times', 'duty_times.id', '=', 'schedulings.duty_time')
            ->leftJoin('duty_working_times', function ($j) use ($parentId, $dayName) {
                $j->on('duty_working_times.duty_time_id', '=', 'schedulings.duty_time')
                    ->where('duty_working_times.day', '=', $dayName)
                    ->where('duty_working_times.parent_id', '=', (string) $parentId);
            })
            ->leftJoin('users', 'users.id', '=', 'schedulings.client')
            ->leftJoin('client_locations', 'client_locations.id', '=', 'schedulings.location')
            ->where('schedulings.parent_id', $parentId)
            ->where('schedulings.start_date', '<=', $date)
            ->where('schedulings.end_date', '>=', $date)
            ->whereIn('schedulings.guard_id', $guardIds)
            ->orderBy('duty_working_times.from_time')
            ->orderBy('schedulings.id')
            ->get();

        $out = array_fill_keys($guardIds, []);
        foreach ($rows as $row) {
            $gid = (int) $row->guard_id;
            $from = $this->formatDisplayTime($row->from_time ?? null);
            $to = $this->formatDisplayTime($row->to_time ?? null);
            $out[$gid][] = [
                'scheduling_id' => (int) $row->scheduling_id,
                'duty_title' => (string) ($row->duty_title ?? ''),
                'from_time' => $from,
                'to_time' => $to,
                'client_name' => $row->client_name !== null ? (string) $row->client_name : null,
                'site_name' => $row->site_name !== null ? (string) $row->site_name : null,
                'label' => $this->buildShiftLabel(
                    (string) ($row->duty_title ?? ''),
                    $from,
                    $to,
                    $row->client_name !== null ? (string) $row->client_name : null,
                    $row->site_name !== null ? (string) $row->site_name : null
                ),
            ];
        }

        return $out;
    }

    /**
     * รายการกะที่รปภ.มีในแต่ละวันภายในช่วงลา (แสดงตอนหาคนแทนตามใบลา)
     *
     * @param list<int> $guardIds
     * @return array<int, list<array<string, mixed>>>
     */
    public function getShiftsInLeaveRangeForGuards(int $parentId, string $leaveStart, string $leaveEnd, array $guardIds): array
    {
        $guardIds = array_values(array_unique(array_filter(array_map('intval', $guardIds))));
        if ($guardIds === []) {
            return [];
        }

        $schedulings = DB::table('schedulings')
            ->select([
                'schedulings.id as scheduling_id',
                'schedulings.guard_id',
                'schedulings.start_date',
                'schedulings.end_date',
                'schedulings.duty_time',
                'duty_times.title as duty_title',
                'users.name as client_name',
                'client_locations.site_name',
            ])
            ->join('duty_times', 'duty_times.id', '=', 'schedulings.duty_time')
            ->leftJoin('users', 'users.id', '=', 'schedulings.client')
            ->leftJoin('client_locations', 'client_locations.id', '=', 'schedulings.location')
            ->where('schedulings.parent_id', $parentId)
            ->whereIn('schedulings.guard_id', $guardIds)
            ->where('schedulings.start_date', '<=', $leaveEnd)
            ->where('schedulings.end_date', '>=', $leaveStart)
            ->orderBy('schedulings.guard_id')
            ->orderBy('schedulings.start_date')
            ->get();

        $out = array_fill_keys($guardIds, []);
        $wtCache = [];

        foreach ($schedulings as $s) {
            $gid = (int) $s->guard_id;
            $dutyId = (int) ($s->duty_time ?? 0);
            $rangeStart = max((string) $s->start_date, $leaveStart);
            $rangeEnd = min((string) $s->end_date, $leaveEnd);
            if ($rangeStart > $rangeEnd) {
                continue;
            }

            foreach (CarbonPeriod::create($rangeStart, $rangeEnd) as $d) {
                /** @var Carbon $d */
                $dateStr = $d->toDateString();
                $dayName = $d->locale('en')->dayName;
                $wtKey = $dutyId . '|' . $dayName;
                if (!array_key_exists($wtKey, $wtCache)) {
                    $wtCache[$wtKey] = DB::table('duty_working_times')
                        ->where('parent_id', (string) $parentId)
                        ->where('duty_time_id', $dutyId)
                        ->where('day', $dayName)
                        ->first(['from_time', 'to_time']);
                }
                $wt = $wtCache[$wtKey];
                $from = $this->formatDisplayTime($wt ? ($wt->from_time ?? null) : null);
                $to = $this->formatDisplayTime($wt ? ($wt->to_time ?? null) : null);
                $dutyTitle = (string) ($s->duty_title ?? '');
                $clientName = $s->client_name !== null ? (string) $s->client_name : null;
                $siteName = $s->site_name !== null ? (string) $s->site_name : null;
                $out[$gid][] = [
                    'date' => $dateStr,
                    'date_display' => $d->format('d/m/Y'),
                    'scheduling_id' => (int) $s->scheduling_id,
                    'duty_title' => $dutyTitle,
                    'from_time' => $from,
                    'to_time' => $to,
                    'client_name' => $clientName,
                    'site_name' => $siteName,
                    'label' => $d->format('d/m/Y') . ' ' . $this->buildShiftLabel($dutyTitle, $from, $to, $clientName, $siteName),
                ];
            }
        }

        foreach ($out as $gid => $items) {
            usort($items, function ($a, $b) {
                $c = strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? ''));
                if ($c !== 0) {
                    return $c;
                }

                return strcmp((string) ($a['from_time'] ?? ''), (string) ($b['from_time'] ?? ''));
            });
            $out[$gid] = $items;
        }

        return $out;
    }

    private function formatDisplayTime(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }
        $t = trim($raw);
        if (preg_match('/^(\d{1,2}):(\d{2})/', $t, $m)) {
            return str_pad((string) (int) $m[1], 2, '0', STR_PAD_LEFT) . ':' . $m[2];
        }

        return null;
    }

    private function buildShiftLabel(string $dutyTitle, ?string $from, ?string $to, ?string $clientName, ?string $siteName): string
    {
        $time = ($from && $to) ? ($from . '–' . $to) : ($from ?: ($to ?: ''));
        $parts = array_filter([$dutyTitle !== '' ? $dutyTitle : null, $time !== '' ? $time : null, $clientName, $siteName]);

        return implode(' · ', $parts);
    }

    /**
     * @return list<array{0: int, 1: int}> ช่วงนาทีในวัน [start, end) โดย end อาจถึง 1440
     */
    private function getDutySegmentsForDutyAndDay(int $parentId, ?int $dutyTimeId, string $dayName): array
    {
        if (!$dutyTimeId) {
            return [];
        }
        $key = $parentId . '|' . $dutyTimeId . '|' . $dayName;
        if (isset($this->dutySegmentsCache[$key])) {
            return $this->dutySegmentsCache[$key];
        }

        $row = DB::table('duty_working_times')
            ->where('parent_id', (string) $parentId)
            ->where('duty_time_id', $dutyTimeId)
            ->where('day', $dayName)
            ->first(['from_time', 'to_time']);

        if (!$row || trim((string) ($row->from_time ?? '')) === '' || trim((string) ($row->to_time ?? '')) === '') {
            $this->dutySegmentsCache[$key] = [];

            return [];
        }

        $segments = $this->workingTimeToSegments((string) $row->from_time, (string) $row->to_time);
        $this->dutySegmentsCache[$key] = $segments;

        return $segments;
    }

    /**
     * @param list<array{0: int, 1: int}> $segsA
     * @param list<array{0: int, 1: int}> $segsB
     */
    private function segmentsOverlap(array $segsA, array $segsB): bool
    {
        foreach ($segsA as $a) {
            foreach ($segsB as $b) {
                if (max($a[0], $b[0]) < min($a[1], $b[1])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  list<array{0: int, 1: int}>  $covering
     * @param  list<array{0: int, 1: int}>  $required
     */
    private function segmentsFullyCover(array $covering, array $required): bool
    {
        foreach ($required as $r) {
            $covered = false;
            foreach ($covering as $c) {
                if ($r[0] >= $c[0] && $r[1] <= $c[1]) {
                    $covered = true;
                    break;
                }
            }
            if (!$covered) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  null|array{start_time: string, end_time: string}  $availWindow
     */
    private function weeklyAvailabilityWindowCoversDuty(int $parentId, int $dutyTimeId, string $dayName, ?array $availWindow): bool
    {
        if ($dutyTimeId <= 0) {
            return true;
        }
        $dutySegs = $this->getDutySegmentsForDutyAndDay($parentId, $dutyTimeId, $dayName);
        if ($dutySegs === []) {
            return false;
        }
        if ($availWindow === null) {
            return false;
        }
        $availSegs = $this->workingTimeToSegments(
            $this->normalizeAvailabilityTimeString((string) $availWindow['start_time']),
            $this->normalizeAvailabilityTimeString((string) $availWindow['end_time'])
        );

        return $this->segmentsFullyCover($availSegs, $dutySegs);
    }

    private function normalizeAvailabilityTimeString(string $raw): string
    {
        $t = trim($raw);
        if (preg_match('/^(\d{1,2}):(\d{2})/', $t, $m)) {
            return str_pad((string) (int) $m[1], 2, '0', STR_PAD_LEFT) . ':' . $m[2];
        }

        return '00:00';
    }

    private function dutyPairOverlapsOnDateRange(
        int $parentId,
        int $dutyA,
        int $dutyB,
        string $overlapStart,
        string $overlapEnd
    ): bool {
        if ($dutyA <= 0 || $dutyB <= 0) {
            return true;
        }

        foreach (CarbonPeriod::create($overlapStart, $overlapEnd) as $d) {
            /** @var Carbon $d */
            $dayName = $d->locale('en')->dayName;
            $segsA = $this->getDutySegmentsForDutyAndDay($parentId, $dutyA, $dayName);
            $segsB = $this->getDutySegmentsForDutyAndDay($parentId, $dutyB, $dayName);
            if ($segsA === [] || $segsB === []) {
                return true;
            }
            if ($this->segmentsOverlap($segsA, $segsB)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{0: int, 1: int}>
     */
    private function workingTimeToSegments(string $from, string $to): array
    {
        $fromM = $this->timeToMinutes($from);
        $toM = $this->timeToMinutes($to);
        if ($fromM >= $toM) {
            return [[$fromM, 1440], [0, $toM]];
        }

        return [[$fromM, $toM]];
    }

    private function timeToMinutes(string $t): int
    {
        $t = trim($t);
        $parts = explode(':', $t);
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);

        return $h * 60 + min(59, max(0, $m));
    }
}
