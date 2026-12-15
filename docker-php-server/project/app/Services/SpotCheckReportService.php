<?php

namespace App\Services;

use App\Models\DutyTime;
use App\Models\Scheduling;
use App\Models\SpotCheck;
use App\Repositories\SpotCheckRepository;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

class SpotCheckReportService
{
    public function __construct(
        protected SpotCheckRepository $repository
    ) {
    }

    /**
     * Group spot checks by guard + site + date for display
     * คืนค่า collection ของกลุ่ม แต่ละกลุ่มมีรายละเอียดจุดที่เช็ค/ยังไม่เช็ค
     *
     * @param  array{parent_id: int, location_ids?: array<int>, date_from?: string, date_to?: string, guard_id?: int, client_user_id?: int, status?: string}  $filters
     * @return Collection<int, array{
     *   guard_id: int,
     *   guard_name: string,
     *   client_location_id: int,
     *   site_name: string,
     *   date: string,
     *   date_display: string,
     *   shift_text: string,
     *   total_points: int,
     *   checked_count: int,
     *   round_count: int,
     *   has_abnormal: bool,
     *   contributing_guard_count: int,
     *   contributing_guard_names: list<string>,
     *   points: array<array{sub_site_index: int, sub_site_name: string, checked: bool, spot_check?: object}>
     * }>
     */
    public function getGroupedReport(array $filters): Collection
    {
        $filteredChecks = $this->repository->getForReport($filters);

        // ผู้ตรวจที่ไซต์ + วันเดียวกัน (ไม่กรองตามยามรายคน — ใช้แสดงว่ามีการช่วยตรวจร่วม)
        $filtersContributors = $filters;
        unset($filtersContributors['guard_id'], $filtersContributors['status']);
        $checksForContributors = $this->repository->getForReport($filtersContributors);
        $contributorsBySiteDate = [];
        foreach ($checksForContributors as $c) {
            if (! $c->clientLocation) {
                continue;
            }
            $k = $c->client_location_id.'|'.$this->spotCheckReportDate($c);
            $contributorsBySiteDate[$k][$c->guard_id] = $c->guardUser?->name ?? '-';
        }

        $groupKeys = [];
        foreach ($filteredChecks as $sc) {
            if ($sc->clientLocation) {
                $key = $sc->guard_id . '|' . $sc->client_location_id . '|' . $this->spotCheckReportDate($sc);
                $groupKeys[$key] = true;
            }
        }

        $statusFilter = $filters['status'] ?? null;
        $spotChecks = $filteredChecks;
        if ($statusFilter && count($groupKeys) > 0) {
            $filtersForFull = $filters;
            unset($filtersForFull['status']);
            $fullChecks = $this->repository->getForReport($filtersForFull);
            $spotChecks = $fullChecks->filter(function ($sc) use ($groupKeys) {
                $key = $sc->guard_id . '|' . $sc->client_location_id . '|' . $this->spotCheckReportDate($sc);

                return isset($groupKeys[$key]);
            });
        }

        $byKey = [];
        foreach ($spotChecks as $sc) {
            $loc = $sc->clientLocation;
            if (! $loc) {
                continue;
            }
            $key = $sc->guard_id . '|' . $sc->client_location_id . '|' . $this->spotCheckReportDate($sc);
            if (! isset($byKey[$key])) {
                $byKey[$key] = [
                    'spot_checks_by_index' => [],
                    'loc' => $loc,
                    'first' => $sc,
                ];
            }
            $idx = $sc->sub_site_index;
            if (! isset($byKey[$key]['spot_checks_by_index'][$idx])) {
                $byKey[$key]['spot_checks_by_index'][$idx] = [];
            }
            $byKey[$key]['spot_checks_by_index'][$idx][] = $sc;
        }

        $groups = [];
        foreach ($byKey as $key => $data) {
            $sc = $data['first'];
            $loc = $data['loc'];
            $spotChecksByIndex = $data['spot_checks_by_index'];

            $subSites = is_array($loc->sub_sites) ? $loc->sub_sites : [];
            $points = [];
            $checkCounts = [];
            foreach ($subSites as $i => $sub) {
                $allChecks = $spotChecksByIndex[$i] ?? [];
                $latestSpotCheck = $allChecks[0] ?? null;
                $checkCount = count($allChecks);
                if ($checkCount > 0) {
                    $checkCounts[$i] = $checkCount;
                }
                $subName = ! empty($sub['sub_site_name']) ? $sub['sub_site_name'] : __('Point no') . ' ' . ($i + 1);
                $points[] = [
                    'sub_site_index' => $i,
                    'sub_site_name' => $subName,
                    'checked' => $latestSpotCheck !== null,
                    'spot_check' => $latestSpotCheck,
                    'check_count' => $checkCount,
                    'all_spot_checks' => $allChecks,
                ];
            }

            $att = $sc->attendance;
            $shiftText = '-';
            if ($att) {
                $d = $att->date ? Carbon::parse($att->date)->format('d/m/Y') : '';
                $s = $att->start_time ? Carbon::parse($att->start_time)->format('H:i') : '';
                $e = $att->end_time ? Carbon::parse($att->end_time)->format('H:i') : '';
                $shiftText = $d . ($s ? ' ' . $s : '') . ($e ? ' - ' . $e : '');
            }

            $checkedCount = count($spotChecksByIndex);
            $roundCount = count($checkCounts) > 0 ? max($checkCounts) : 0;
            $hasAbnormal = false;
            foreach ($spotChecksByIndex as $checks) {
                foreach ($checks as $c) {
                    if (($c->status ?? 'normal') === SpotCheck::STATUS_ABNORMAL) {
                        $hasAbnormal = true;
                        break 2;
                    }
                }
            }

            $contribKey = $sc->client_location_id.'|'.$this->spotCheckReportDate($sc);
            $contributingNames = array_values($contributorsBySiteDate[$contribKey] ?? []);
            sort($contributingNames, SORT_NATURAL | SORT_FLAG_CASE);

            $reportDay = $this->spotCheckReportDate($sc);

            $groups[] = [
                'guard_id' => $sc->guard_id,
                'guard_name' => $sc->guardUser?->name ?? '-',
                'client_location_id' => $sc->client_location_id,
                'site_name' => $loc->site_name ?? '-',
                'date' => $reportDay,
                'date_display' => $reportDay !== '' ? Carbon::parse($reportDay)->format('d/m/Y') : ($sc->checked_at ? $sc->checked_at->format('d/m/Y') : '-'),
                'shift_text' => $shiftText,
                'total_points' => count($subSites),
                'checked_count' => $checkedCount,
                'round_count' => $roundCount,
                'has_abnormal' => $hasAbnormal,
                'points' => $points,
                'contributing_guard_count' => count($contributingNames),
                'contributing_guard_names' => $contributingNames,
            ];
        }

        return collect($groups)->sortByDesc(fn ($g) => $g['date'] . ' ' . $g['guard_name'])->values();
    }

    /**
     * สรุปตามไซต์ + วันที่รายงาน (วันลงเวรจาก attendance ถ้ามี ไม่เช่นนั้นใช้วันที่สแกน) + กะ
     * - ไม่กรองยาม: สรุปทุกไซต์+วัน+กะในช่วงที่มีข้อมูล
     * - กรองยาม: แสดงเฉพาะไซต์+วัน+กะที่ยามคนนั้นมีการบันทึก แต่ตัวเลขสรุปรวมทุกคนในกะนั้น (ไม่ใช่แค่ของยามที่กรอง)
     *
     * @param  array{parent_id: int, location_ids?: array<int>, date_from?: string, date_to?: string, guard_id?: int, status?: string}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getSiteDaySummaries(array $filters): Collection
    {
        $filtersAgg = $filters;
        unset($filtersAgg['guard_id'], $filtersAgg['duty_time_id']);
        $checks = $this->repository->getForReport($filtersAgg);
        $parentId = (int) $filters['parent_id'];
        $dutyMap = $this->buildDutyTimeLookupMapForSpotChecks($checks, $parentId);

        $allowedKeys = null;
        if (! empty($filters['guard_id'])) {
            $anchorChecks = $this->repository->getForReport($filters);
            $allowedKeys = [];
            foreach ($anchorChecks as $sc) {
                if ($sc->clientLocation) {
                    $dutyId = $this->dutyTimeFromMap($sc, $dutyMap);
                    $allowedKeys[$sc->client_location_id.'|'.$this->spotCheckReportDate($sc).'|'.$dutyId] = true;
                }
            }
            if (count($allowedKeys) === 0) {
                return collect();
            }
        }

        $buckets = [];
        foreach ($checks as $sc) {
            $loc = $sc->clientLocation;
            if (! $loc) {
                continue;
            }
            $dateStr = $this->spotCheckReportDate($sc);
            if ($dateStr === '') {
                continue;
            }
            $dutyId = $this->dutyTimeFromMap($sc, $dutyMap);
            $key = $sc->client_location_id.'|'.$dateStr.'|'.$dutyId;
            if ($allowedKeys !== null && ! isset($allowedKeys[$key])) {
                continue;
            }
            if (! isset($buckets[$key])) {
                $clientName = trim((string) ($loc->client?->users?->name ?? ''));
                $subSites = is_array($loc->sub_sites) ? $loc->sub_sites : [];
                $buckets[$key] = [
                    'client_location_id' => $sc->client_location_id,
                    'date' => $dateStr,
                    'date_display' => Carbon::parse($dateStr)->format('d/m/Y'),
                    'site_name' => $loc->site_name ?? '-',
                    'client_name' => $clientName !== '' ? $clientName : '-',
                    'total_points_on_site' => count($subSites),
                    'duty_time_id' => $dutyId,
                    'checks' => [],
                ];
            }
            $buckets[$key]['checks'][] = $sc;
        }

        $summaries = [];
        foreach ($buckets as $bucket) {
            /** @var list<SpotCheck> $checkModels */
            $checkModels = $bucket['checks'];
            $summaries[] = $this->buildSiteDaySummaryRow(
                [
                    'client_location_id' => (int) $bucket['client_location_id'],
                    'date' => (string) $bucket['date'],
                    'date_display' => (string) $bucket['date_display'],
                    'site_name' => (string) $bucket['site_name'],
                    'client_name' => (string) $bucket['client_name'],
                    'total_points_on_site' => (int) $bucket['total_points_on_site'],
                ],
                collect($checkModels),
                $parentId,
                (int) $bucket['duty_time_id']
            );
        }

        $summaries = $this->attachDutyTimeLabelsToSummaries($summaries);

        return collect($summaries)->sort(function ($a, $b) {
            if ($a['date'] !== $b['date']) {
                return strcmp($b['date'], $a['date']);
            }
            $da = (int) ($a['duty_time_id'] ?? 0);
            $db = (int) ($b['duty_time_id'] ?? 0);
            if ($da !== $db) {
                return $da <=> $db;
            }

            return strcmp(
                ($a['client_name'].' '.$a['site_name']),
                ($b['client_name'].' '.$b['site_name'])
            );
        })->values();
    }

    /**
     * สรุปรวมทุกกะของไซต์หนึ่งในวันเดียว (ใช้เมื่อไม่ระบุกะบน URL ไทม์ไลน์)
     *
     * @param  array{parent_id: int, location_ids: array<int>, date_from: string, date_to: string, status?: string}  $filters
     * @return array<string, mixed>|null
     */
    public function getMergedSiteDaySummaryForSiteDay(array $filters): ?array
    {
        $locIds = $filters['location_ids'] ?? [];
        $from = (string) ($filters['date_from'] ?? '');
        $to = (string) ($filters['date_to'] ?? '');
        if (count($locIds) !== 1 || $from === '' || $from !== $to) {
            return null;
        }

        $filtersAgg = $filters;
        unset($filtersAgg['guard_id'], $filtersAgg['duty_time_id']);
        $checks = $this->repository->getForReport($filtersAgg);
        $locId = (int) $locIds[0];
        $parentId = (int) $filters['parent_id'];
        $checkModels = $checks->filter(function (SpotCheck $c) use ($locId, $from) {
            return (int) $c->client_location_id === $locId
                && $c->clientLocation
                && $this->spotCheckReportDate($c) === $from;
        })->values();

        if ($checkModels->isEmpty()) {
            return null;
        }

        $first = $checkModels->first();
        $loc = $first->clientLocation;
        if (! $loc) {
            return null;
        }

        $clientName = trim((string) ($loc?->client?->users?->name ?? ''));
        $subSites = is_array($loc?->sub_sites) ? $loc->sub_sites : [];

        $row = $this->buildSiteDaySummaryRow(
            [
                'client_location_id' => $locId,
                'date' => $from,
                'date_display' => Carbon::parse($from)->format('d/m/Y'),
                'site_name' => (string) ($loc->site_name ?? '-'),
                'client_name' => $clientName !== '' ? $clientName : '-',
                'total_points_on_site' => count($subSites),
            ],
            $checkModels,
            $parentId,
            0
        );
        $row['duty_time_id'] = null;
        $row['duty_time_label'] = __('All shifts');

        return $row;
    }

    /**
     * ไทม์ไลน์การตรวจจุด (เรียงเวลาจากน้อยไปมาก) — แบ่งหน้า (กรองตาม duty_time_id ได้ใน $filters)
     *
     * @param  array{parent_id: int, location_ids?: array<int>, date_from?: string, date_to?: string, status?: string, duty_time_id?: int}  $filters
     */
    public function paginateTimelineForSiteDay(array $filters, int $perPage, ?int $page = null): LengthAwarePaginator
    {
        $filtersAgg = $filters;
        unset($filtersAgg['guard_id'], $filtersAgg['duty_time_id']);

        if (! array_key_exists('duty_time_id', $filters)) {
            return $this->repository->paginateTimelineForSiteDay($filters, $perPage, $page);
        }

        $dutyId = (int) $filters['duty_time_id'];
        $parentId = (int) $filters['parent_id'];
        $all = $this->repository->getTimelineChecksForSiteDay($filtersAgg);
        $dutyMap = $this->buildDutyTimeLookupMapForSpotChecks($all, $parentId);
        $filtered = $all->filter(fn (SpotCheck $c) => $this->dutyTimeFromMap($c, $dutyMap) === $dutyId)->values();

        $perPage = max(1, $perPage);
        $currentPage = max(1, $page ?? Paginator::resolveCurrentPage());
        $total = $filtered->count();
        $items = $filtered->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $currentPage,
            [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );

        return $paginator->withQueryString();
    }

    /**
     * แมป id ของ spot_check → เลขรอบ (1-based) ต่อจุดย่อย แยกชุดรอบตามกะ (duty_time) เช่นเดียวกับแอปยาม
     *
     * @param  array{parent_id: int, location_ids?: array<int>, date_from?: string, date_to?: string, status?: string, duty_time_id?: int}  $filters
     * @return array<int, int>
     */
    public function getRoundNumbersBySpotCheckIdForFilters(array $filters): array
    {
        $filtersAgg = $filters;
        unset($filtersAgg['guard_id'], $filtersAgg['duty_time_id']);
        $checks = $this->repository->getSpotChecksForRoundMap($filtersAgg);
        if ($checks->isEmpty()) {
            return [];
        }

        if (array_key_exists('duty_time_id', $filters)) {
            $dutyFilter = (int) $filters['duty_time_id'];
            $parentId = (int) $filters['parent_id'];
            $dutyMap = $this->buildDutyTimeLookupMapForSpotChecks($checks, $parentId);
            $checks = $checks->filter(fn (SpotCheck $c) => $this->dutyTimeFromMap($c, $dutyMap) === $dutyFilter)->values();
        }

        if ($checks->isEmpty()) {
            return [];
        }

        $locIds = $filters['location_ids'] ?? [];
        $first = $checks->first();
        $locId = count($locIds) === 1 ? (int) $locIds[0] : (int) ($first?->client_location_id ?? 0);
        $dateYmd = ! empty($filters['date_from'])
            ? (string) $filters['date_from']
            : (string) ($first?->checked_at?->toDateString() ?? '');

        if ($locId < 1 || $dateYmd === '') {
            return [];
        }

        return $this->buildSpotCheckRoundNumberMap(
            $checks,
            $locId,
            $dateYmd,
            (int) $filters['parent_id']
        );
    }

    /**
     * @param  array{client_location_id: int, date: string, date_display: string, site_name: string, client_name: string, total_points_on_site: int}  $bucketMeta
     * @param  Collection<int, SpotCheck>  $checkModels
     * @return array<string, mixed>
     */
    private function buildSiteDaySummaryRow(array $bucketMeta, Collection $checkModels, int $parentId, int $dutyTimeId): array
    {
        $distinctIndexes = $checkModels->pluck('sub_site_index')->unique()->count();
        $totalRecords = $checkModels->count();
        $guardNames = $checkModels
            ->map(fn ($c) => $c->guardUser?->name ?? '-')
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();
        $hasAbnormal = $checkModels->contains(
            fn ($c) => ($c->status ?? 'normal') === SpotCheck::STATUS_ABNORMAL
        );
        $times = $checkModels->pluck('checked_at')->filter();
        $firstAt = $times->min();
        $lastAt = $times->max();
        $timeRangeDisplay = '-';
        if ($firstAt && $lastAt) {
            $timeRangeDisplay = Carbon::parse($firstAt)->format('H:i').' – '.Carbon::parse($lastAt)->format('H:i');
        }

        $roundMap = $this->buildSpotCheckRoundNumberMap(
            $checkModels,
            $bucketMeta['client_location_id'],
            $bucketMeta['date'],
            $parentId
        );
        $maxRoundCount = $roundMap !== [] ? max($roundMap) : 0;

        return [
            'client_location_id' => $bucketMeta['client_location_id'],
            'date' => $bucketMeta['date'],
            'date_display' => $bucketMeta['date_display'],
            'site_name' => $bucketMeta['site_name'],
            'client_name' => $bucketMeta['client_name'],
            'total_points_on_site' => $bucketMeta['total_points_on_site'],
            'distinct_points_checked' => $distinctIndexes,
            'total_records' => $totalRecords,
            'guard_names' => $guardNames,
            'guard_count' => count($guardNames),
            'has_abnormal' => $hasAbnormal,
            'time_range_display' => $timeRangeDisplay,
            'max_round_count' => $maxRoundCount,
            'duty_time_id' => $dutyTimeId,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function attachDutyTimeLabelsToSummaries(array $rows): array
    {
        $dutyIds = collect($rows)
            ->pluck('duty_time_id')
            ->unique()
            ->filter(fn ($id) => (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $titles = [];
        if ($dutyIds !== []) {
            $titles = DutyTime::query()->whereIn('id', $dutyIds)->pluck('title', 'id')->all();
        }

        foreach ($rows as $i => $row) {
            $id = (int) ($row['duty_time_id'] ?? 0);
            if ($id > 0 && isset($titles[$id])) {
                $rows[$i]['duty_time_label'] = (string) $titles[$id];
            } elseif ($id === 0) {
                $rows[$i]['duty_time_label'] = __('Unknown shift');
            } else {
                $rows[$i]['duty_time_label'] = '—';
            }
        }

        return $rows;
    }

    /**
     * โหลด scheduling ชุดเดียวสำหรับ triple (guard, location, วันที่รายงาน) ทั้งหมดที่ปรากฏใน $checks
     *
     * @param  Collection<int, SpotCheck>  $checks
     * @return array<string, int> คีย์ "{guardId}|{locationId}|{Y-m-d}" => duty_time id (0 = ไม่พบ)
     */
    private function buildDutyTimeLookupMapForSpotChecks(Collection $checks, int $parentId): array
    {
        $guardIds = [];
        $locIds = [];
        $dateMin = null;
        $dateMax = null;
        $uniqueTriples = [];

        foreach ($checks as $sc) {
            $d = $this->spotCheckReportDate($sc);
            if ($d === '') {
                continue;
            }
            $g = (int) $sc->guard_id;
            $l = (int) $sc->client_location_id;
            if ($g < 1 || $l < 1) {
                continue;
            }
            $guardIds[$g] = true;
            $locIds[$l] = true;
            if ($dateMin === null || strcmp($d, $dateMin) < 0) {
                $dateMin = $d;
            }
            if ($dateMax === null || strcmp($d, $dateMax) > 0) {
                $dateMax = $d;
            }
            $uniqueTriples[$g.'|'.$l.'|'.$d] = [$g, $l, $d];
        }

        $guardIdList = array_keys($guardIds);
        $locIdList = array_keys($locIds);
        if ($guardIdList === [] || $locIdList === [] || $dateMin === null || $dateMax === null) {
            return [];
        }

        $rows = Scheduling::query()
            ->whereIn('guard_id', $guardIdList)
            ->whereIn('location', $locIdList)
            ->where(function ($q) use ($parentId) {
                $q->where('parent_id', $parentId)
                    ->orWhere('parent_id', 0);
            })
            ->whereDate('start_date', '<=', $dateMax)
            ->whereDate('end_date', '>=', $dateMin)
            ->orderByDesc('start_date')
            ->get(['guard_id', 'location', 'start_date', 'end_date', 'duty_time']);

        $byGuardLoc = [];
        foreach ($rows as $r) {
            $g = (int) $r->guard_id;
            $l = (int) $r->location;
            $byGuardLoc[$g.'|'.$l][] = $r;
        }

        $out = [];
        foreach ($uniqueTriples as $triple) {
            [$g, $l, $d] = $triple;
            $ck = $g.'|'.$l.'|'.$d;
            $duty = 0;
            foreach ($byGuardLoc[$g.'|'.$l] ?? [] as $r) {
                $sd = Carbon::parse($r->start_date)->toDateString();
                $ed = Carbon::parse($r->end_date)->toDateString();
                if (strcmp($sd, $d) <= 0 && strcmp($ed, $d) >= 0) {
                    $duty = (int) ($r->duty_time ?? 0);
                    break;
                }
            }
            $out[$ck] = $duty;
        }

        return $out;
    }

    private function dutyTimeFromMap(SpotCheck $sc, array $map): int
    {
        $g = (int) $sc->guard_id;
        $l = (int) $sc->client_location_id;
        $d = $this->spotCheckReportDate($sc);
        if ($g < 1 || $l < 1 || $d === '') {
            return 0;
        }
        $ck = $g.'|'.$l.'|'.$d;

        return (int) ($map[$ck] ?? 0);
    }

    /**
     * วันที่รายงาน: ใช้ attendances.date เมื่อมี attendance (วันลงเวร = กะข้ามคืนอยู่รอบเดียวกับวันเริ่มกะ);
     * ไม่มี attendance ใช้วันปฏิทินของ checked_at (นำเข้า/ข้อมูลเก่า)
     */
    private function spotCheckReportDate(SpotCheck $sc): string
    {
        $att = $sc->attendance;
        if ($att && $att->date !== null && $att->date !== '') {
            return Carbon::parse($att->date)->toDateString();
        }

        return $sc->checked_at?->toDateString() ?? '';
    }

    /**
     * @param  Collection<int, SpotCheck>  $checks
     * @return array<int, int>
     */
    private function buildSpotCheckRoundNumberMap(Collection $checks, int $clientLocationId, string $dateYmd, int $parentId): array
    {
        if ($checks->isEmpty()) {
            return [];
        }
        $guardIds = $checks->pluck('guard_id')->unique()->filter()->values()->all();
        $dutyByGuard = $this->resolveDutyTimeByGuardForLocationDay($guardIds, $clientLocationId, $dateYmd, $parentId);

        $sorted = $checks->sortBy([
            ['checked_at', 'asc'],
            ['id', 'asc'],
        ])->values();

        $nested = [];
        foreach ($sorted as $sc) {
            $dutyId = (int) ($dutyByGuard[$sc->guard_id] ?? 0);
            $idx = (int) $sc->sub_site_index;
            $nested[$dutyId][$idx][] = $sc;
        }

        $out = [];
        foreach ($nested as $byPoint) {
            foreach ($byPoint as $list) {
                $r = 0;
                foreach ($list as $sc) {
                    $r++;
                    $out[(int) $sc->id] = $r;
                }
            }
        }

        return $out;
    }

    /**
     * @param  array<int>  $guardIds
     * @return array<int, int> guard_id => duty_time id (0 ถ้าไม่พบตารางเฝ้า)
     */
    private function resolveDutyTimeByGuardForLocationDay(array $guardIds, int $clientLocationId, string $dateYmd, int $parentId): array
    {
        if ($guardIds === []) {
            return [];
        }

        $rows = Scheduling::query()
            ->whereIn('guard_id', $guardIds)
            ->where('location', $clientLocationId)
            ->where(function ($q) use ($parentId) {
                $q->where('parent_id', $parentId)
                    ->orWhere('parent_id', 0);
            })
            ->whereDate('start_date', '<=', $dateYmd)
            ->whereDate('end_date', '>=', $dateYmd)
            ->orderByDesc('start_date')
            ->get(['guard_id', 'duty_time']);

        $map = [];
        foreach ($rows as $r) {
            $gid = (int) $r->guard_id;
            if (! array_key_exists($gid, $map)) {
                $map[$gid] = (int) ($r->duty_time ?? 0);
            }
        }

        return $map;
    }
}
