<?php

namespace App\Services;

use App\Models\ParameterZone;
use App\Models\Scheduling;
use App\Models\User;
use App\Repositories\AttendanceRepository;
use App\Repositories\ClientLocationRepository;
use App\Repositories\ClientRepository;
use App\Repositories\ParameterZoneRepository;
use App\Services\ClientMapPinsService;
use App\Repositories\SpotCheckRepository;
use App\Support\SchedulingAsOf;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

class ParameterZoneService
{
    public function __construct(
        private ParameterZoneRepository $parameterZoneRepository,
        private ClientRepository $clientRepository,
        private ClientLocationRepository $clientLocationRepository,
        private AttendanceRepository $attendanceRepository,
        private SpotCheckRepository $spotCheckRepository,
        private ClientMapPinsService $clientMapPinsService
    ) {
    }

    public function listForParent(int $parentId): Collection
    {
        return $this->parameterZoneRepository->allByParentId($parentId);
    }

    public function paginateForParent(int $parentId): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return $this->parameterZoneRepository->paginateByParentId($parentId);
    }

    /**
     * @return Collection<int, ParameterZone>
     */
    public function listForBrowse(int $parentId): Collection
    {
        return $this->parameterZoneRepository->allByParentIdWithClientCounts($parentId);
    }

    public function paginateForBrowse(int $parentId): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return $this->parameterZoneRepository->paginateByParentIdWithClientCounts($parentId);
    }

    /**
     * @return array{ok: true, zone: ParameterZone}|array{ok: false, message: string}
     */
    public function store(array $input, int $parentId): array
    {
        $validator = Validator::make($input, [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return ['ok' => false, 'message' => $validator->messages()->first()];
        }

        $name = $this->sanitizeName($input['name'] ?? '');

        $zone = $this->parameterZoneRepository->create([
            'parent_id' => $parentId,
            'name' => $name,
        ]);

        return ['ok' => true, 'zone' => $zone];
    }

    /**
     * @return array{ok: true, zone: ParameterZone}|array{ok: false, message: string}
     */
    public function update(ParameterZone $zone, array $input): array
    {
        $validator = Validator::make($input, [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return ['ok' => false, 'message' => $validator->messages()->first()];
        }

        $name = $this->sanitizeName($input['name'] ?? '');

        $updated = $this->parameterZoneRepository->update($zone, ['name' => $name]);

        return ['ok' => true, 'zone' => $updated];
    }

    public function findForParent(int $id, int $parentId): ?ParameterZone
    {
        return $this->parameterZoneRepository->findForParent($id, $parentId);
    }

    /**
     * @return array{zone: ParameterZone, clients: LengthAwarePaginator}|null
     */
    public function getShowViewData(int $zoneId, int $parentId, string $assignmentViewDateYmd): ?array
    {
        $zone = $this->parameterZoneRepository->findForParent($zoneId, $parentId);
        if (! $zone) {
            return null;
        }

        $perPage = (int) config('client.index_per_page', 15);
        $clients = $this->clientRepository->paginateForParameterZoneShow($parentId, $zoneId, $perPage);
        $this->applyZoneShowSchedulingDisplay($clients, $assignmentViewDateYmd);

        return [
            'zone' => $zone,
            'clients' => $clients,
        ];
    }

    /**
     * @return array{
     *     location: \App\Models\ClientLocation,
     *     clientUser: User|null,
     *     parameterZone: ParameterZone|null,
     *     subSitesPaginator: \Illuminate\Pagination\LengthAwarePaginator,
     *     locationAttendances: \Illuminate\Pagination\LengthAwarePaginator,
     *     locationSpotChecks: \Illuminate\Pagination\LengthAwarePaginator,
     *     clientMapPins: array<int, array<string, mixed>>
     * }|null
     */
    public function getClientLocationDetailViewData(
        int $locationId,
        int $parentId,
        bool $withAttendanceHistory = true,
        bool $withSpotCheckHistory = true,
        ?string $historyDateFrom = null,
        ?string $historyDateTo = null,
        ?int $perPageOverride = null
    ): ?array {
        $location = $this->clientLocationRepository->findMainSiteForParentWithRelations($locationId, $parentId);
        if ($location === null) {
            return null;
        }

        $client = $location->client;
        $clientUser = $client?->users;
        $parameterZone = $client?->parameterZone;

        $perPage = $perPageOverride !== null
            ? max(1, min($perPageOverride, 50000))
            : max(1, (int) config('client.index_per_page', 15));

        $subSitesRaw = is_array($location->sub_sites) ? $location->sub_sites : [];
        $subSitesPaginator = $this->paginateSubSitesArray($subSitesRaw, $perPage, 'sub_sites_page');

        $locationAttendances = $withAttendanceHistory
            ? $this->attendanceRepository->paginateForClientLocation(
                $parentId,
                $locationId,
                $perPage,
                'attendance_page',
                $historyDateFrom,
                $historyDateTo
            )
            : $this->emptyClientLocationPaginator($perPage, 'attendance_page');

        $locationSpotChecks = $withSpotCheckHistory
            ? $this->spotCheckRepository->paginateForClientLocation(
                $parentId,
                $locationId,
                $perPage,
                'spot_page',
                $historyDateFrom,
                $historyDateTo
            )
            : $this->emptyClientLocationPaginator($perPage, 'spot_page');

        $clientMapPins = [];
        if ($clientUser !== null) {
            $clientMapPins = $this->clientMapPinsService->pinsForAllClients($parentId, [
                'client_ids' => [(int) $clientUser->id],
            ]);
        }

        return [
            'location' => $location,
            'clientUser' => $clientUser,
            'parameterZone' => $parameterZone,
            'subSitesPaginator' => $subSitesPaginator,
            'locationAttendances' => $locationAttendances,
            'locationSpotChecks' => $locationSpotChecks,
            'clientMapPins' => $clientMapPins,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $subSites
     */
    private function paginateSubSitesArray(array $subSites, int $perPage, string $pageName): \Illuminate\Pagination\LengthAwarePaginator
    {
        $total = count($subSites);
        $page = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage($pageName);
        $items = collect($subSites)->slice(($page - 1) * $perPage, $perPage)->values()->all();

        return (new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        ))->withQueryString();
    }

    private function emptyClientLocationPaginator(int $perPage, string $pageName): \Illuminate\Pagination\LengthAwarePaginator
    {
        return (new \Illuminate\Pagination\LengthAwarePaginator(
            [],
            0,
            $perPage,
            1,
            [
                'path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        ))->withQueryString();
    }

    /**
     * ต่อเจ้าหน้าที่ (guard_id) แสดงเพียงแถวเดียว: ถ้ามีช่วงที่ยังอยู่ในการมอบหมาย ณ วันที่ดู ให้แสดงช่วงนั้นเท่านั้น
     * ถ้าไม่มีช่วงที่ active ให้แสดงงานล่าสุด (เรียงจากวันสิ้นสุด / วันเริ่ม / id)
     *
     * @param  LengthAwarePaginator<int, User>  $clients
     */
    private function applyZoneShowSchedulingDisplay(LengthAwarePaginator $clients, string $assignmentViewDateYmd): void
    {
        $clients->setCollection(
            $clients->getCollection()->map(function (User $client) use ($assignmentViewDateYmd) {
                $this->applyClientPortalSchedulingFilter($client, $assignmentViewDateYmd);

                return $client;
            })
        );
    }

    /**
     * กรองตารางมอบหมายของลูกค้าให้สอดคล้องกับหน้า parameter-zone.show (หนึ่งแถวต่อรปภ.)
     */
    public function applyClientPortalSchedulingFilter(User $clientUser, string $assignmentViewDateYmd): void
    {
        $collection = $clientUser->relationLoaded('schedulingsAsClient')
            ? $clientUser->schedulingsAsClient
            : collect();
        $filtered = $this->filterSchedulingsOneRowPerGuard($collection, $assignmentViewDateYmd);
        $clientUser->setRelation('schedulingsAsClient', $filtered);
    }

    /**
     * @param  Collection<int, Scheduling>  $schedulings
     * @return Collection<int, Scheduling>
     */
    private function filterSchedulingsOneRowPerGuard(Collection $schedulings, string $assignmentViewDateYmd): Collection
    {
        if ($schedulings->isEmpty()) {
            return $schedulings;
        }

        $grouped = $schedulings->groupBy(static function (Scheduling $s): string {
            return $s->guard_id > 0 ? 'g:'.$s->guard_id : 'id:'.$s->id;
        });

        $out = collect();

        foreach ($grouped as $rows) {
            $rows = collect($rows)->values();
            $active = $rows->filter(static function (Scheduling $s) use ($assignmentViewDateYmd): bool {
                return SchedulingAsOf::status($s, $assignmentViewDateYmd) === SchedulingAsOf::STATUS_ACTIVE;
            });

            if ($active->isNotEmpty()) {
                $chosen = $active->sortByDesc(static function (Scheduling $s): int {
                    $t = $s->start_date ? Carbon::parse($s->start_date)->timestamp : 0;

                    return (int) (($t * 1000) + $s->id);
                })->first();
                $out->push($chosen);
                continue;
            }

            $chosen = $rows->sortByDesc(static function (Scheduling $s): int {
                $end = $s->end_date ? Carbon::parse($s->end_date)->timestamp : 0;
                $start = $s->start_date ? Carbon::parse($s->start_date)->timestamp : 0;

                return (int) (($end * 1_000_000) + ($start * 1000) + $s->id);
            })->first();
            $out->push($chosen);
        }

        return $out->sortBy('id')->values();
    }

    public function resolveAssignmentViewDate(?string $assignmentDateInput): string
    {
        if ($assignmentDateInput === null || trim($assignmentDateInput) === '') {
            return Carbon::now(config('app.timezone'))->format('Y-m-d');
        }

        return Carbon::parse($assignmentDateInput)->format('Y-m-d');
    }

    public function delete(ParameterZone $zone): bool
    {
        return $this->parameterZoneRepository->delete($zone);
    }

    private function sanitizeName(string $name): string
    {
        return trim(strip_tags($name));
    }
}
