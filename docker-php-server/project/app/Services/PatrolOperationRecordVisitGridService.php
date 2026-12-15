<?php

namespace App\Services;

use App\Repositories\PatrolWorkVisitGridRepository;
use Carbon\Carbon;

class PatrolOperationRecordVisitGridService
{
    public function __construct(
        protected PatrolWorkVisitGridRepository $visitGridRepository,
        protected SafectStockReportService $calendar,
    ) {
    }

    /**
     * สร้างแถวตารางจากการเยี่ยมไซต์ (check-in + check-out) ในงวดเดือน
     *
     * @return list<array{client_location_id: int|null, unit_name: string, day: array<int, string>}>
     */
    public function buildRowsFromVisits(int $parentId, int $periodMonth, int $periodYearBe, int $preparedUserId): array
    {
        if ($preparedUserId <= 0) {
            return [];
        }

        $yearAd = $this->calendar->gregorianYearFromBe($periodYearBe);
        $effective = $this->calendar->effectiveDayCount($periodMonth, $periodYearBe);
        $tz = config('app.timezone');

        $start = Carbon::create($yearAd, $periodMonth, 1, 0, 0, 0, $tz)->startOfDay();
        $end = $start->copy()->endOfMonth();

        $visits = $this->visitGridRepository->completedVisitsInMonthForParent(
            $parentId,
            $start->toDateString(),
            $end->toDateString(),
            $preparedUserId,
        );

        /** @var array<int, array{client_location_id: int|null, unit_name: string, days: array<int, true>}> $byLocation */
        $byLocation = [];

        foreach ($visits as $visit) {
            if ($visit->check_in_at === null || $visit->check_out_at === null) {
                continue;
            }
            $locId = (int) $visit->client_location_id;
            if ($locId <= 0) {
                continue;
            }
            $dayNum = (int) $visit->check_in_at->timezone($tz)->day;
            if ($dayNum < 1 || $dayNum > $effective) {
                continue;
            }
            if (! isset($byLocation[$locId])) {
                $label = $visit->clientLocation !== null
                    ? $visit->clientLocation->mainSiteShortLabel()
                    : __('Site').' #'.$locId;
                $byLocation[$locId] = [
                    'client_location_id' => $locId,
                    'unit_name' => $label,
                    'days' => [],
                ];
            }
            $byLocation[$locId]['days'][$dayNum] = true;
        }

        ksort($byLocation);

        $rows = [];
        foreach ($byLocation as $entry) {
            $day = [];
            for ($d = 1; $d <= SafectStockReportService::MAX_DAY_COLUMNS; $d++) {
                $day[$d] = isset($entry['days'][$d]) ? '1' : '';
            }
            $rows[] = [
                'client_location_id' => $entry['client_location_id'],
                'unit_name' => $entry['unit_name'],
                'day' => $day,
            ];
        }

        return $rows;
    }
}
