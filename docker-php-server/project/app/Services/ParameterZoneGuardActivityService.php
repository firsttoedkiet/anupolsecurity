<?php

namespace App\Services;

use App\Models\Client;
use App\Repositories\AttendanceRepository;
use App\Repositories\SchedulingRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ParameterZoneGuardActivityService
{
    public function __construct(
        private SpotCheckReportService $spotCheckReportService,
        private SchedulingRepository $schedulingRepository,
        private AttendanceRepository $attendanceRepository
    ) {
    }

    public function paginateAttendanceRows(
        int $parentId,
        int $guardUserId,
        int $clientUserId,
        ?string $dateFrom,
        ?string $dateTo,
        int $perPage = 15,
        string $pageName = 'ga_attendance_page'
    ): LengthAwarePaginator {
        return $this->attendanceRepository->paginateForGuardClientActivity(
            $parentId,
            $guardUserId,
            $clientUserId,
            $dateFrom,
            $dateTo,
            $perPage,
            $pageName
        );
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getSpotGroupedForGuardClient(int $parentId, int $guardUserId, int $clientUserId, ?string $dateFrom, ?string $dateTo): Collection
    {
        $filters = [
            'parent_id' => $parentId,
            'guard_id' => $guardUserId,
        ];
        if ($dateFrom !== null && $dateFrom !== '') {
            $filters['date_from'] = $dateFrom;
        }
        if ($dateTo !== null && $dateTo !== '') {
            $filters['date_to'] = $dateTo;
        }

        $client = Client::query()
            ->where('user_id', $clientUserId)
            ->where('parent_id', $parentId)
            ->first();

        if ($client) {
            $filters['location_ids'] = $client->location()->pluck('id')->toArray();
        } else {
            $filters['location_ids'] = [];
        }

        return $this->spotCheckReportService->getGroupedReport($filters);
    }

    public function paginateSpotGroupedForGuardClient(
        int $parentId,
        int $guardUserId,
        int $clientUserId,
        ?string $dateFrom,
        ?string $dateTo,
        int $perPage = 15,
        string $pageName = 'ga_spot_page'
    ): LengthAwarePaginator {
        $all = $this->getSpotGroupedForGuardClient($parentId, $guardUserId, $clientUserId, $dateFrom, $dateTo);
        $total = $all->count();
        $page = LengthAwarePaginator::resolveCurrentPage($pageName);
        $items = $all->slice(($page - 1) * $perPage, $perPage)->values()->all();

        return (new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        ))->withQueryString();
    }

    public function paginateSchedulingsForGuardClient(
        int $parentId,
        int $guardUserId,
        int $clientUserId,
        ?string $dateFrom,
        ?string $dateTo,
        int $perPage = 15,
        string $pageName = 'ga_scheduling_page'
    ): LengthAwarePaginator {
        return $this->schedulingRepository->paginateForGuardClientWithOptionalDateOverlap(
            $parentId,
            $guardUserId,
            $clientUserId,
            $dateFrom,
            $dateTo,
            $perPage,
            $pageName
        );
    }

    public function emptyPaginator(int $perPage, string $pageName): LengthAwarePaginator
    {
        return (new LengthAwarePaginator(
            [],
            0,
            $perPage,
            1,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        ))->withQueryString();
    }
}
