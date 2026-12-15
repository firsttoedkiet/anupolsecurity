<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClientLocation;
use App\Models\EmployeeWorkingSummary;
use App\Models\Guard;
use App\Models\PayRoll;
use App\Models\Scheduling;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class EmployeeWorkingSummaryService
{
    /**
     * @return array{sites: array<int, array{key:string,label:string}>, start: Carbon, end: Carbon, period_days: int, title_dates: string, rows: array<int, array>, footer: array, footer_overrides: array, report_view: string, period_scope: string}
     */
    public function buildReport(
        int $parentId,
        int $periodMonth,
        int $periodYearBe,
        string $periodHalf,
        array $filters,
        array $footerOverrides = [],
    ): array {
        $periodScope = (string) ($filters['period_scope'] ?? EmployeeWorkingSummary::PERIOD_SCOPE_HALF);
        if ($periodScope === '') {
            $periodScope = EmployeeWorkingSummary::PERIOD_SCOPE_HALF;
        }
        $reportView = (string) ($filters['report_view'] ?? EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE);
        if ($reportView === '') {
            $reportView = EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE;
        }
        $rangeStart = isset($filters['range_start']) && $filters['range_start'] !== '' ? (string) $filters['range_start'] : null;
        $rangeEnd = isset($filters['range_end']) && $filters['range_end'] !== '' ? (string) $filters['range_end'] : null;

        $filtersForSites = $filters;
        unset($filtersForSites['period_scope'], $filtersForSites['report_view'], $filtersForSites['range_start'], $filtersForSites['range_end']);

        [$start, $end] = $this->resolveReportRange($periodScope, $periodMonth, $periodYearBe, $periodHalf, $rangeStart, $rangeEnd);

        $guardUserId = isset($filtersForSites['guard_user_id']) ? (int) $filtersForSites['guard_user_id'] : null;
        if ($guardUserId === 0) {
            $guardUserId = null;
        }
        $clientId = isset($filtersForSites['client_id']) ? (int) $filtersForSites['client_id'] : null;
        if ($clientId === 0) {
            $clientId = null;
        }

        $sites = $this->resolveSiteColumns($parentId, $start, $end, $filtersForSites);
        $minTotal = isset($filtersForSites['min_total_days']) && $filtersForSites['min_total_days'] !== '' ? (float) $filtersForSites['min_total_days'] : null;
        $maxTotal = isset($filtersForSites['max_total_days']) && $filtersForSites['max_total_days'] !== '' ? (float) $filtersForSites['max_total_days'] : null;

        $groupMode = match ($reportView) {
            EmployeeWorkingSummary::REPORT_VIEW_DAY => 'day',
            EmployeeWorkingSummary::REPORT_VIEW_MONTH => 'month',
            EmployeeWorkingSummary::REPORT_VIEW_YEAR => 'year',
            EmployeeWorkingSummary::REPORT_VIEW_UNIT => 'unit',
            default => 'guard',
        };

        $aggregates = $this->aggregateAttendanceByGroupKey(
            $parentId,
            $start,
            $end,
            $sites,
            $guardUserId,
            $clientId,
            $groupMode
        );

        if ($groupMode === 'guard') {
            $rows = $this->buildEmployeeRows(
                $parentId,
                $aggregates,
                $sites,
                $guardUserId,
                $minTotal,
                $maxTotal,
                $start,
                $end
            );
        } else {
            $rows = $this->buildPivotRows($aggregates, $sites, $groupMode, $parentId, $minTotal, $maxTotal);
        }

        [$sites, $rows] = $this->dropSiteColumnsWithZeroTotals($sites, $rows, $footerOverrides);

        $this->applyRowRemarksFromOverrides($rows, $footerOverrides);

        $footer = $this->buildFooter($sites, $rows, $footerOverrides, $start, $end, $reportView, $parentId, $guardUserId, $clientId);

        return [
            'sites' => $sites,
            'start' => $start,
            'end' => $end,
            'period_days' => $start->diffInDays($end) + 1,
            'title_dates' => $this->formatTitleDateRange($start, $end),
            'rows' => $rows,
            'footer' => $footer,
            'footer_overrides' => $footerOverrides,
            'report_view' => $reportView,
            'period_scope' => $periodScope,
        ];
    }

    /**
     * โครงรายงานว่าง — ใช้เมื่อเปิดหน้ารายงานครั้งแรก (ยังไม่กดแสดงผล)
     *
     * @return array<string, mixed>
     */
    public function emptyReportShell(
        int $periodMonth,
        int $periodYearBe,
        string $periodHalf,
        string $periodScope,
        string $reportView,
        ?string $rangeStart,
        ?string $rangeEnd,
    ): array {
        [$start, $end] = $this->resolveReportRange($periodScope, $periodMonth, $periodYearBe, $periodHalf, $rangeStart, $rangeEnd);
        $periodDayCount = $start->diffInDays($end) + 1;

        return [
            'sites' => [],
            'start' => $start,
            'end' => $end,
            'period_days' => $periodDayCount,
            'title_dates' => $this->formatTitleDateRange($start, $end),
            'rows' => [],
            'footer' => [
                'totals_by_site' => [],
                'wage_contract_by_site' => [],
                'employee_count_by_site' => [],
                'footer_count_label' => __('employee_working_summary.footer_employee_labor_count'),
                'grand_total_days' => 0,
                'cash_by_site' => [],
                'actual_labor_by_site' => [],
                'difference_by_site' => [],
                'footer_notes' => '',
                'cash_labor_rows' => [],
                'period_day_count' => $periodDayCount,
                'period_days_by_site' => [],
                'period_days_columns_total' => 0,
                'period_days_banner' => __('employee_working_summary.footer_period_days_row', [
                    'range' => $this->formatTitleDateRange($start, $end),
                    'count' => $periodDayCount,
                ]),
                'is_employee_view' => $reportView === EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE,
            ],
            'footer_overrides' => [],
            'report_view' => $reportView,
            'period_scope' => $periodScope,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function applyRowRemarksFromOverrides(array &$rows, array $footerOverrides): void
    {
        $map = $footerOverrides['row_remarks'] ?? null;
        if (! is_array($map) || $map === []) {
            return;
        }
        foreach ($rows as $i => $row) {
            $rk = $row['remark_key'] ?? null;
            if (! is_string($rk) || $rk === '') {
                continue;
            }
            if (! array_key_exists($rk, $map)) {
                continue;
            }
            $rows[$i]['remarks'] = (string) $map[$rk];
        }
    }

    /**
     * ไม่แสดงคอลัมน์ไซต์/หน่วยที่ผลรวมวันรวมของทุกแถวเป็น 0 เว้นแต่มีค่าใน footer overrides (จ่ายสด/แรงจริง/ผลต่าง) ของไซต์นั้น
     *
     * @param  array<int, array{key:string,label:string,location_ids?:array<int,int>}>  $sites
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{0: array<int, array{key:string,label:string,location_ids?:array<int,int>}>, 1: array<int, array<string, mixed>>}
     */
    protected function dropSiteColumnsWithZeroTotals(array $sites, array $rows, array $footerOverrides): array
    {
        if ($sites === []) {
            return [$sites, $rows];
        }
        $sums = [];
        foreach ($sites as $site) {
            $sums[$site['key']] = 0.0;
        }
        foreach ($rows as $row) {
            foreach ($sites as $site) {
                $k = $site['key'];
                $sums[$k] += (float) ($row['sites'][$k] ?? 0);
            }
        }
        $mentionedInOverrides = [];
        foreach (['cash_by_site', 'actual_labor_by_site', 'difference_by_site'] as $bucket) {
            foreach (array_keys($footerOverrides[$bucket] ?? []) as $k) {
                $mentionedInOverrides[(string) $k] = true;
            }
        }
        $filteredSites = [];
        foreach ($sites as $site) {
            $k = $site['key'];
            if (($sums[$k] ?? 0) > 0 || isset($mentionedInOverrides[$k])) {
                $filteredSites[] = $site;
            }
        }
        if (count($filteredSites) === count($sites)) {
            return [$sites, $rows];
        }
        foreach ($rows as $i => $row) {
            $cells = [];
            foreach ($filteredSites as $site) {
                $sk = $site['key'];
                $cells[$sk] = (float) ($row['sites'][$sk] ?? 0);
            }
            $rows[$i]['sites'] = $cells;
            $rows[$i]['total_days'] = array_sum($cells);
        }

        return [$filteredSites, $rows];
    }

    /**
     * @return array<string, string>
     */
    public function sanitizeRowRemarksInput(?array $input): array
    {
        if ($input === null || $input === []) {
            return [];
        }
        $out = [];
        foreach ($input as $k => $v) {
            $key = preg_replace('/[^a-zA-Z0-9_\-\.:]/', '', (string) $k);
            if ($key === '' || strlen($key) > 120) {
                continue;
            }
            if ($v !== null && ! is_scalar($v)) {
                continue;
            }
            $out[$key] = mb_substr(strip_tags((string) ($v ?? '')), 0, 500);
        }

        return $out;
    }

    /**
     * แปลงข้อมูลจากหน้า preview รายงาน (GET) เป็น footer_overrides สำหรับ buildReport
     *
     * @param  array<string, mixed>  $input  เช่น request()->all()
     * @param  array<string, mixed>  $filters ชุดเดียวกับพารามิเตอร์ $filters ของ buildReport
     * @return array<string, mixed>
     */
    public function footerOverridesFromReportInput(
        array $input,
        int $parentId,
        int $periodMonth,
        int $periodYearBe,
        string $periodHalf,
        array $filters,
    ): array {
        $periodScope = (string) ($filters['period_scope'] ?? EmployeeWorkingSummary::PERIOD_SCOPE_HALF);
        if ($periodScope === '') {
            $periodScope = EmployeeWorkingSummary::PERIOD_SCOPE_HALF;
        }
        $rangeStart = isset($filters['range_start']) && $filters['range_start'] !== '' ? (string) $filters['range_start'] : null;
        $rangeEnd = isset($filters['range_end']) && $filters['range_end'] !== '' ? (string) $filters['range_end'] : null;

        $filtersForSites = $filters;
        unset($filtersForSites['period_scope'], $filtersForSites['report_view'], $filtersForSites['range_start'], $filtersForSites['range_end']);

        [$start, $end] = $this->resolveReportRange($periodScope, $periodMonth, $periodYearBe, $periodHalf, $rangeStart, $rangeEnd);
        $sites = $this->resolveSiteColumns($parentId, $start, $end, $filtersForSites);
        $keys = array_column($sites, 'key');

        $out = [];

        $hasFooterNumeric = false;
        foreach (array_keys($input) as $field) {
            if (is_string($field) && (str_starts_with($field, 'cash_') || str_starts_with($field, 'actual_') || str_starts_with($field, 'diff_'))) {
                $hasFooterNumeric = true;
                break;
            }
        }
        $rowRemarks = $this->sanitizeRowRemarksInput(isset($input['row_remarks']) && is_array($input['row_remarks']) ? $input['row_remarks'] : null);
        if ($rowRemarks === [] && ! $hasFooterNumeric) {
            return [];
        }

        if ($rowRemarks !== []) {
            $out['row_remarks'] = $rowRemarks;
        }

        $pickNumeric = static function (array $input, string $prefix, array $keys): array {
            $acc = [];
            foreach ($keys as $key) {
                $field = $prefix.'_'.$key;
                if (! array_key_exists($field, $input)) {
                    continue;
                }
                $raw = $input[$field];
                if ($raw === null || $raw === '') {
                    continue;
                }
                $acc[$key] = round((float) $raw, 4);
            }

            return $acc;
        };

        $cash = $pickNumeric($input, 'cash', $keys);
        $actual = $pickNumeric($input, 'actual', $keys);
        $diff = $pickNumeric($input, 'diff', $keys);
        if ($cash !== []) {
            $out['cash_by_site'] = $cash;
        }
        if ($actual !== []) {
            $out['actual_labor_by_site'] = $actual;
        }
        if ($diff !== []) {
            $out['difference_by_site'] = $diff;
        }

        return $out;
    }

    /**
     * คอลัมน์หน่วยงาน (ไซต์ที่รปภ.ได้รับมอบหมาย) จาก ClientLocation ของ tenant;
     * ถ้ามีตัวกรองลูกค้า จำกัดเฉพาะไซต์ของลูกค้านั้น (attendance.client = user id).
     *
     * @return array<int, array{key:string,label:string,location_ids:array<int,int>}>
     */
    public function sitesForTenant(int $parentId, ?int $attendanceClientUserId = null): array
    {
        $query = ClientLocation::query()
            ->with(['client.users:id,name'])
            ->where(function ($q) use ($parentId) {
                $q->where('client_locations.parent_id', $parentId)
                    ->orWhereHas('client', static function ($c) use ($parentId): void {
                        $c->where('parent_id', $parentId);
                    });
            });

        if ($attendanceClientUserId !== null && $attendanceClientUserId > 0) {
            $query->whereHas('client', static function ($c) use ($attendanceClientUserId): void {
                $c->where('user_id', $attendanceClientUserId);
            });
        }

        return $query
            ->orderBy('site_name')
            ->orderBy('client_locations.id')
            ->get()
            ->map(static function (ClientLocation $loc) {
                $id = (int) $loc->id;

                return [
                    'key' => 'loc_'.$id,
                    'label' => $loc->mainSiteShortLabel(),
                    'location_ids' => [$id],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * เพิ่มคอลัมน์จาก attendance.location ที่ยังไม่อยู่ในรายการไซต์ (เช่น ข้อมูลเก่าหรือไม่ได้ผูก master)
     *
     * @param  array<int, array{key:string,label:string,location_ids:array<int,int>}>  $sites
     * @return array<int, array{key:string,label:string,location_ids:array<int,int>}>
     */
    protected function appendSitesFromAttendance(
        int $parentId,
        Carbon $start,
        Carbon $end,
        array $sites,
        ?int $guardUserId,
        ?int $clientId,
    ): array {
        $known = [];
        foreach ($sites as $site) {
            foreach ($site['location_ids'] as $lid) {
                $known[(int) $lid] = true;
            }
        }

        $q = Attendance::query()
            ->where('parent_id', $parentId)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereNotNull('end_time')
            ->where('location', '>', 0);

        if ($guardUserId !== null) {
            $q->where('guard_id', $guardUserId);
        }
        if ($clientId !== null) {
            $q->where('client', $clientId);
        }

        $extraIds = $q->distinct()->pluck('location')->map(fn ($id) => (int) $id)->unique()->values()->all();

        $missing = [];
        foreach ($extraIds as $lid) {
            $lid = (int) $lid;
            if ($lid <= 0 || isset($known[$lid])) {
                continue;
            }
            $missing[] = $lid;
        }
        if ($missing !== []) {
            $loaded = ClientLocation::query()
                ->with(['client.users:id,name'])
                ->whereIn('id', $missing)
                ->get()
                ->keyBy('id');
            foreach ($missing as $lid) {
                $known[$lid] = true;
                /** @var ClientLocation|null $loc */
                $loc = $loaded->get($lid);
                $label = $loc ? $loc->mainSiteShortLabel() : (__('Site').' #'.$lid);
                $sites[] = [
                    'key' => 'loc_'.$lid,
                    'label' => $label,
                    'location_ids' => [$lid],
                ];
            }
        }

        return array_values($sites);
    }

    /**
     * คอลัมน์หน่วยงานสำหรับช่วงรายงาน (master ClientLocation + เติมจาก attendance ในช่วงนั้น)
     *
     * @param  array{guard_user_id?:int|null, client_id?:int|null, min_total_days?:mixed, max_total_days?:mixed}  $filters
     * @return array<int, array{key:string,label:string,location_ids:array<int,int>}>
     */
    public function siteColumnsForReport(int $parentId, int $periodMonth, int $periodYearBe, string $periodHalf, array $filters = []): array
    {
        [$start, $end] = $this->resolveDateRange($periodMonth, $periodYearBe, $periodHalf);

        return $this->resolveSiteColumns($parentId, $start, $end, $filters);
    }

    /**
     * @param  array{guard_user_id?:int|null, client_id?:int|null, min_total_days?:mixed, max_total_days?:mixed}  $filters
     * @return array<int, array{key:string,label:string,location_ids:array<int,int>}>
     */
    protected function resolveSiteColumns(int $parentId, Carbon $start, Carbon $end, array $filters): array
    {
        $clientId = isset($filters['client_id']) ? (int) $filters['client_id'] : null;
        if ($clientId === 0) {
            $clientId = null;
        }
        $guardUserId = isset($filters['guard_user_id']) ? (int) $filters['guard_user_id'] : null;
        if ($guardUserId === 0) {
            $guardUserId = null;
        }

        $locationIds = $this->locationIdsUsedInReportPeriod($parentId, $start, $end, $guardUserId, $clientId);
        if ($locationIds === []) {
            return [];
        }

        return $this->mapLocationIdsToSiteColumns($locationIds);
    }

    /**
     * ไซต์ที่มี attendance หรือ scheduling ในช่วงรายงาน (ไม่โหลด ClientLocation ทั้ง tenant)
     *
     * @return array<int, int>
     */
    protected function locationIdsUsedInReportPeriod(
        int $parentId,
        Carbon $start,
        Carbon $end,
        ?int $guardUserId,
        ?int $clientId,
    ): array {
        $attQ = Attendance::query()
            ->where('parent_id', $parentId)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereNotNull('end_time')
            ->where('location', '>', 0);
        if ($guardUserId !== null) {
            $attQ->where('guard_id', $guardUserId);
        }
        if ($clientId !== null) {
            $attQ->where('client', $clientId);
        }
        $fromAttendance = $attQ->distinct()->pluck('location')->map(fn ($id) => (int) $id)->all();

        $schedQ = Scheduling::query()
            ->where('parent_id', $parentId)
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->whereNotNull('location')
            ->where('location', '>', 0)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString());
        if ($guardUserId !== null) {
            $schedQ->where('guard_id', $guardUserId);
        }
        if ($clientId !== null) {
            $schedQ->where('client', $clientId);
        }
        $fromScheduling = $schedQ->distinct()->pluck('location')->map(fn ($id) => (int) $id)->all();

        $ids = array_values(array_unique(array_merge($fromAttendance, $fromScheduling)));
        sort($ids);

        if ($clientId !== null && $ids !== []) {
            $allowed = ClientLocation::query()
                ->whereIn('id', $ids)
                ->whereHas('client', static function ($c) use ($clientId): void {
                    $c->where('user_id', $clientId);
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $ids = array_values(array_intersect($ids, $allowed));
        }

        return $ids;
    }

    /**
     * @param  array<int, int>  $locationIds
     * @return array<int, array{key:string,label:string,location_ids:array<int,int>}>
     */
    protected function mapLocationIdsToSiteColumns(array $locationIds): array
    {
        if ($locationIds === []) {
            return [];
        }

        $loaded = ClientLocation::query()
            ->with(['client.users:id,name'])
            ->whereIn('id', $locationIds)
            ->get()
            ->keyBy('id');

        $sites = [];
        foreach ($locationIds as $lid) {
            /** @var ClientLocation|null $loc */
            $loc = $loaded->get($lid);
            $label = $loc ? $loc->mainSiteShortLabel() : (__('Site').' #'.$lid);
            $sites[] = [
                'key' => 'loc_'.$lid,
                'label' => $label,
                'location_ids' => [$lid],
            ];
        }

        usort($sites, static fn (array $a, array $b): int => strcmp($a['label'], $b['label']));

        return $sites;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resolveDateRange(int $periodMonth, int $periodYearBe, string $periodHalf): array
    {
        $yearCe = max(1900, (int) $periodYearBe - 543);
        $month = max(1, min(12, $periodMonth));

        if ($periodHalf === EmployeeWorkingSummary::PERIOD_SECOND) {
            $start = Carbon::createFromDate($yearCe, $month, 16)->startOfDay();
            $end = Carbon::createFromDate($yearCe, $month, 1)->endOfMonth()->endOfDay();
        } else {
            $start = Carbon::createFromDate($yearCe, $month, 1)->startOfDay();
            $end = Carbon::createFromDate($yearCe, $month, 15)->endOfDay();
        }

        return [$start, $end];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resolveReportRange(
        string $periodScope,
        int $periodMonth,
        int $periodYearBe,
        string $periodHalf,
        ?string $rangeStart,
        ?string $rangeEnd,
    ): array {
        if ($periodScope === EmployeeWorkingSummary::PERIOD_SCOPE_RANGE) {
            $start = Carbon::parse((string) $rangeStart)->startOfDay();
            $end = Carbon::parse((string) $rangeEnd)->endOfDay();

            return [$start, $end];
        }

        if ($periodScope === EmployeeWorkingSummary::PERIOD_SCOPE_MONTH) {
            $yearCe = max(1900, (int) $periodYearBe - 543);
            $month = max(1, min(12, $periodMonth));
            $start = Carbon::createFromDate($yearCe, $month, 1)->startOfDay();
            $end = Carbon::createFromDate($yearCe, $month, 1)->endOfMonth()->endOfDay();

            return [$start, $end];
        }

        if ($periodScope === EmployeeWorkingSummary::PERIOD_SCOPE_YEAR) {
            $yearCe = max(1900, (int) $periodYearBe - 543);
            $start = Carbon::createFromDate($yearCe, 1, 1)->startOfDay();
            $end = Carbon::createFromDate($yearCe, 12, 31)->endOfDay();

            return [$start, $end];
        }

        return $this->resolveDateRange($periodMonth, $periodYearBe, $periodHalf);
    }

    /**
     * @param  array<int, array{key:string,label:string,location_ids:array}>  $sites
     * @return Collection<int|string, array<string, float>>
     */
    protected function aggregateAttendanceByGroupKey(
        int $parentId,
        Carbon $start,
        Carbon $end,
        array $sites,
        ?int $guardUserId,
        ?int $clientId,
        string $groupMode,
    ): Collection {
        $locationToSiteKey = [];
        foreach ($sites as $site) {
            foreach ($site['location_ids'] as $locId) {
                $locationToSiteKey[(int) $locId] = $site['key'];
            }
        }

        $query = Attendance::query()
            ->where('parent_id', $parentId)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereNotNull('end_time');

        if ($guardUserId !== null) {
            $query->where('guard_id', $guardUserId);
        }
        if ($clientId !== null) {
            $query->where('client', $clientId);
        }

        $records = $query->get(['guard_id', 'location', 'date', 'client', 'start_time', 'id']);

        $emptySiteTemplate = [];
        foreach ($sites as $site) {
            $emptySiteTemplate[$site['key']] = 0.0;
        }

        $seen = [];
        $result = collect();
        foreach ($records as $rec) {
            $gid = (int) $rec->guard_id;
            $locId = (int) $rec->location;
            $dateStr = Carbon::parse($rec->date)->toDateString();
            // นับแรงต่อกะ (กลางวัน/กลางคืนในวันเดียวกัน = 2 แรง) — ตรงกับใบบันทึกเวลา
            $startPart = $rec->start_time !== null && (string) $rec->start_time !== ''
                ? substr((string) $rec->start_time, 0, 8)
                : 'id:'.(int) $rec->id;
            $uniq = $gid.'|'.$locId.'|'.$dateStr.'|'.$startPart;
            if (isset($seen[$uniq])) {
                continue;
            }
            $seen[$uniq] = true;

            if (! isset($locationToSiteKey[$locId])) {
                continue;
            }
            $siteKey = $locationToSiteKey[$locId];

            $groupKey = match ($groupMode) {
                'guard' => $gid,
                'day' => $dateStr,
                'month' => Carbon::parse($rec->date)->format('Y-m'),
                'year' => (string) Carbon::parse($rec->date)->year,
                'unit' => (string) max(0, (int) ($rec->client ?? 0)),
                default => $gid,
            };

            if (! $result->has($groupKey)) {
                $result->put($groupKey, array_merge([], $emptySiteTemplate));
            }
            /** @var array<string, float> $bySite */
            $bySite = $result->get($groupKey);
            $bySite[$siteKey] = ($bySite[$siteKey] ?? 0) + 1.0;
            $result->put($groupKey, $bySite);
        }

        foreach ($result->keys() as $gk) {
            /** @var array<string, float> $bySite */
            $bySite = $result->get($gk);
            foreach ($sites as $site) {
                if (! isset($bySite[$site['key']])) {
                    $bySite[$site['key']] = 0.0;
                }
            }
            $result->put($gk, $bySite);
        }

        return $result;
    }

    /**
     * อัตราจ้างต่อไซต์ = จำนวน รปภ. ที่ไม่ซ้ำจาก Scheduling ในช่วงรายงาน (ต่อคอลัมน์ไซต์).
     *
     * @param  array<int, array{key:string,label:string,location_ids:array<int,int>}>  $sites
     * @return array<string, int>
     */
    protected function aggregateWageContractHeadcountBySite(
        int $parentId,
        Carbon $rangeStart,
        Carbon $rangeEnd,
        array $sites,
        ?int $guardUserId,
        ?int $clientId,
    ): array {
        $locationToSiteKey = [];
        foreach ($sites as $site) {
            foreach ($site['location_ids'] ?? [] as $locId) {
                $locationToSiteKey[(int) $locId] = $site['key'];
            }
        }

        $guardsBySite = [];
        foreach ($sites as $site) {
            $guardsBySite[$site['key']] = [];
        }

        $query = Scheduling::query()
            ->where('parent_id', $parentId)
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->whereDate('start_date', '<=', $rangeEnd->toDateString())
            ->whereDate('end_date', '>=', $rangeStart->toDateString());

        if ($guardUserId !== null) {
            $query->where('guard_id', $guardUserId);
        }
        if ($clientId !== null) {
            $query->where('client', $clientId);
        }

        $pairs = $query
            ->select('guard_id', 'location')
            ->distinct()
            ->get();

        foreach ($pairs as $rec) {
            $gid = (int) $rec->guard_id;
            if ($gid <= 0) {
                continue;
            }

            $locId = (int) $rec->location;
            if (! isset($locationToSiteKey[$locId])) {
                continue;
            }

            $siteKey = $locationToSiteKey[$locId];
            $guardsBySite[$siteKey][$gid] = true;
        }

        $counts = [];
        foreach ($sites as $site) {
            $counts[$site['key']] = count($guardsBySite[$site['key']]);
        }

        return $counts;
    }

    /**
     * @param  Collection<int|string, array<string, float>>  $aggregates
     * @param  array<int, array{key:string,label:string,location_ids:array}>  $sites
     * @return array<int, array<string, mixed>>
     */
    protected function buildEmployeeRows(
        int $parentId,
        Collection $aggregates,
        array $sites,
        ?int $guardUserId,
        ?float $minTotal,
        ?float $maxTotal,
        Carbon $start,
        Carbon $end,
    ): array {
        $guardIds = $aggregates->keys()->map(static fn ($k) => (int) $k)->unique()->values()->all();
        if ($guardUserId !== null && ! in_array($guardUserId, $guardIds, true)) {
            $guardIds[] = $guardUserId;
        }

        $users = User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'security guard')
            ->whereIn('id', $guardIds)
            ->with(['guards.types'])
            ->get()
            ->keyBy('id');

        usort($guardIds, static function (int $a, int $b) use ($users): int {
            $na = mb_strtolower((string) optional($users->get($a))->name);
            $nb = mb_strtolower((string) optional($users->get($b))->name);

            return strcmp($na, $nb);
        });

        $payrollsByGuard = $this->loadPayrollsForGuards($parentId, $guardIds, $start, $end);

        $rows = [];
        $sort = 0;
        foreach ($guardIds as $gid) {
            /** @var array<string, float> $siteDays */
            $siteDays = $aggregates->get($gid, []);
            $totalDays = array_sum($siteDays);
            if ($minTotal !== null && $totalDays < $minTotal) {
                continue;
            }
            if ($maxTotal !== null && $totalDays > $maxTotal) {
                continue;
            }
            /** @var User|null $user */
            $user = $users->get($gid);
            if ($user === null) {
                continue;
            }
            $guard = $user->guards;
            $payroll = $payrollsByGuard->get($gid);

            $rows[] = $this->formatRow(++$sort, $sites, $siteDays, $totalDays, $user, $guard, $payroll);
        }

        return $rows;
    }

    /**
     * @param  Collection<int|string, array<string, float>>  $aggregates
     * @param  array<int, array{key:string,label:string,location_ids:array}>  $sites
     * @return array<int, array<string, mixed>>
     */
    protected function buildPivotRows(
        Collection $aggregates,
        array $sites,
        string $groupMode,
        int $parentId,
        ?float $minTotal,
        ?float $maxTotal,
    ): array {
        $rows = [];
        $sort = 0;

        if ($groupMode === 'unit') {
            $pairs = [];
            foreach ($aggregates as $cid => $siteDays) {
                /** @var array<string, float> $siteDays */
                $id = (int) $cid;
                if ($id <= 0) {
                    continue;
                }
                $totalDays = array_sum($siteDays);
                if ($minTotal !== null && $totalDays < $minTotal) {
                    continue;
                }
                if ($maxTotal !== null && $totalDays > $maxTotal) {
                    continue;
                }
                $pairs[] = ['id' => $id, 'siteDays' => $siteDays];
            }

            $ids = array_values(array_unique(array_column($pairs, 'id')));
            $names = User::query()
                ->where('parent_id', $parentId)
                ->whereIn('id', $ids)
                ->pluck('name', 'id');

            foreach ($pairs as &$p) {
                $id = $p['id'];
                $p['label'] = (string) ($names[$id] ?? ('#'.$id));
            }
            unset($p);

            usort($pairs, static fn (array $a, array $b): int => strcmp($a['label'], $b['label']));

            foreach ($pairs as $p) {
                $rows[] = $this->formatPivotRow(++$sort, $sites, $p['siteDays'], $p['label'], 'u'.(string) $p['id']);
            }

            return $rows;
        }

        $sortedKeys = $aggregates->keys()->sort()->values()->all();
        foreach ($sortedKeys as $gk) {
            /** @var array<string, float> $siteDays */
            $siteDays = $aggregates->get($gk, []);
            $totalDays = array_sum($siteDays);
            if ($minTotal !== null && $totalDays < $minTotal) {
                continue;
            }
            if ($maxTotal !== null && $totalDays > $maxTotal) {
                continue;
            }
            $label = $this->formatPivotGroupLabel($groupMode, (string) $gk);
            $remarkKey = match ($groupMode) {
                'day' => 'd'.(string) $gk,
                'month' => 'm'.(string) $gk,
                'year' => 'y'.(string) $gk,
                default => 'p'.(string) $gk,
            };
            $rows[] = $this->formatPivotRow(++$sort, $sites, $siteDays, $label, $remarkKey);
        }

        return $rows;
    }

    /**
     * @param  array<string, float>  $siteDays
     * @return array<string, mixed>
     */
    protected function formatPivotRow(int $index, array $sites, array $siteDays, string $label, string $remarkKey): array
    {
        $cells = [];
        foreach ($sites as $site) {
            $k = $site['key'];
            $cells[$k] = (float) ($siteDays[$k] ?? 0);
        }
        $totalDays = array_sum($cells);

        return [
            'index' => $index,
            'label' => $label,
            'sites' => $cells,
            'total_days' => $totalDays,
            'remarks' => '',
            'remark_key' => $remarkKey,
        ];
    }

    protected function formatPivotGroupLabel(string $groupMode, string $groupKey): string
    {
        if ($groupMode === 'day') {
            $c = Carbon::parse($groupKey)->locale(app()->getLocale());

            return $c->translatedFormat('j F ').((int) $c->year + 543);
        }

        if ($groupMode === 'month') {
            $c = Carbon::createFromFormat('Y-m', $groupKey)->startOfMonth()->locale(app()->getLocale());

            return $c->translatedFormat('F ').((int) $c->year + 543);
        }

        if ($groupMode === 'year') {
            $y = (int) $groupKey;

            return __('employee_working_summary.year_be_short', ['y' => $y + 543]);
        }

        return $groupKey;
    }

    /**
     * @param  array<int>  $guardIds
     */
    protected function loadPayrollsForGuards(int $parentId, array $guardIds, Carbon $rangeStart, Carbon $rangeEnd): Collection
    {
        if ($guardIds === []) {
            return collect();
        }

        return PayRoll::query()
            ->where('parent_id', $parentId)
            ->where(function ($q) {
                $q->where('payroll_kind', 'guard')->orWhereNull('payroll_kind');
            })
            ->whereIn('guard_id', $guardIds)
            ->whereDate('start_date', '<=', $rangeEnd->toDateString())
            ->whereDate('end_date', '>=', $rangeStart->toDateString())
            ->orderByDesc('id')
            ->get()
            ->unique('guard_id')
            ->keyBy('guard_id');
    }

    /**
     * @param  array<int, array{key:string,label:string}>  $sites
     * @param  array<string, float>  $siteDays
     */
    protected function formatRow(
        int $index,
        array $sites,
        array $siteDays,
        float $totalDays,
        User $user,
        ?Guard $guard,
        ?PayRoll $payroll,
    ): array {
        $position = optional(optional($guard)->types)->name ?? '';
        $name = $guard ? $guard->display_name : ($user->name ?? '');
        $joinDate = '';
        if ($guard && $guard->join_date) {
            $joinDate = dateFormatThaiBuddhist($guard->join_date);
        }
        $benefits = '';
        if ($guard && $guard->deduct_social_security) {
            $benefits = __('employee_working_summary.benefit_social_security');
        }
        $wage = '';
        if ($guard && $guard->pay_per_hour !== null && $guard->pay_per_hour !== '') {
            $wage = number_format((float) $guard->pay_per_hour, 2, '.', '');
        }

        $holidayOt = '';
        $supervisorFee = '';
        $overtimeNote = '';
        if ($payroll) {
            $supervisorFee = $payroll->slip_position_allowance !== null
                ? number_format((float) $payroll->slip_position_allowance, 2, '.', '')
                : '';
            $holidayOt = $payroll->slip_holiday_pay !== null
                ? number_format((float) $payroll->slip_holiday_pay, 2, '.', '')
                : '';
        }

        $cells = [];
        foreach ($sites as $site) {
            $k = $site['key'];
            $cells[$k] = $siteDays[$k] ?? 0.0;
        }

        return [
            'index' => $index,
            'position' => $position,
            'name' => $name,
            'join_date_display' => $joinDate,
            'benefits' => $benefits,
            'wage' => $wage,
            'sites' => $cells,
            'total_days' => $totalDays,
            'holiday_ot' => $holidayOt,
            'supervisor_fee' => $supervisorFee,
            'overtime_note' => $overtimeNote,
            'bank_account' => optional($guard)->bank_account_number ?? '',
            'bank_name' => optional($guard)->bank_name ?? '',
            'remarks' => '',
            'remark_key' => 'g'.(string) $user->id,
            'guard_user_id' => $user->id,
        ];
    }

    /**
     * @param  array<int, array{key:string,label:string}>  $sites
     * @param  array<int, array>  $rows
     */
    protected function buildFooter(
        array $sites,
        array $rows,
        array $overrides,
        Carbon $start,
        Carbon $end,
        string $reportView,
        int $parentId,
        ?int $guardUserId,
        ?int $clientId,
    ): array {
        $totalsBySite = [];
        $employeeCountBySite = [];
        foreach ($sites as $site) {
            $totalsBySite[$site['key']] = 0.0;
            $employeeCountBySite[$site['key']] = 0;
        }

        foreach ($rows as $row) {
            foreach ($sites as $site) {
                $k = $site['key'];
                $v = (float) ($row['sites'][$k] ?? 0);
                $totalsBySite[$k] += $v;
            }
        }

        $grandTotalDays = array_sum(array_column($rows, 'total_days'));

        $periodDayCount = $start->diffInDays($end) + 1;

        $wageContractBySite = $this->aggregateWageContractHeadcountBySite(
            $parentId,
            $start,
            $end,
            $sites,
            $guardUserId,
            $clientId,
        );

        foreach ($sites as $site) {
            $k = $site['key'];
            $employeeCountBySite[$k] = (int) ($wageContractBySite[$k] ?? 0) * $periodDayCount;
        }

        $periodDaysBySite = [];
        foreach ($sites as $site) {
            $periodDaysBySite[$site['key']] = $periodDayCount;
        }
        $periodDaysColumnsTotal = $periodDayCount * count($sites);

        return [
            'totals_by_site' => $totalsBySite,
            'wage_contract_by_site' => $wageContractBySite,
            'employee_count_by_site' => $employeeCountBySite,
            'footer_count_label' => __('employee_working_summary.footer_employee_labor_count'),
            'grand_total_days' => $grandTotalDays,
            'cash_by_site' => $overrides['cash_by_site'] ?? [],
            'actual_labor_by_site' => $overrides['actual_labor_by_site'] ?? [],
            'difference_by_site' => $overrides['difference_by_site'] ?? [],
            'footer_notes' => $overrides['footer_notes'] ?? '',
            'cash_labor_rows' => $overrides['cash_labor_rows'] ?? [],
            'period_day_count' => $periodDayCount,
            'period_days_by_site' => $periodDaysBySite,
            'period_days_columns_total' => $periodDaysColumnsTotal,
            'period_days_banner' => __('employee_working_summary.footer_period_days_row', [
                'range' => $this->formatTitleDateRange($start, $end),
                'count' => $periodDayCount,
            ]),
            'is_employee_view' => $reportView === EmployeeWorkingSummary::REPORT_VIEW_EMPLOYEE,
        ];
    }

    protected function formatTitleDateRange(Carbon $start, Carbon $end): string
    {
        if ($start->month === $end->month && $start->year === $end->year) {
            return $start->locale(app()->getLocale())->translatedFormat('j')
                . ' – '
                . $end->locale(app()->getLocale())->translatedFormat('j F ') . ($end->year + 543);
        }

        return $start->locale(app()->getLocale())->translatedFormat('j M ')
            . ($start->year + 543)
            . ' – '
            . $end->locale(app()->getLocale())->translatedFormat('j M ') . ($end->year + 543);
    }
}
