<?php

namespace App\Services;

use App\Models\ClientLocation;
use App\Models\PatrolWorkVisit;
use App\Models\Setting;
use App\Models\User;
use App\Repositories\ClientLocationRepository;
use App\Repositories\PatrolWorkRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class PatrolWorkService
{
    private const STAFF_TYPES_EXCLUDED = ['client', 'security guard', 'tenant', 'maintainer'];

    public const SETTING_PATROL_STRICT_MAIN_SITE = 'patrol_strict_main_site';

    public function __construct(
        protected PatrolWorkRepository $repository,
        protected ClientLocationRepository $clientLocationRepository
    ) {
    }

    /**
     * @param  array{date_from?: string, date_to?: string, user_id?: int, client_location_id?: int}  $filters
     * @return array{daySummaries: LengthAwarePaginator, staffUsers: Collection<int, User>, locations: Collection<int, ClientLocation>, filters: array}
     */
    public function buildIndexPageData(int $parentId, array $filters, int $perPage = 20): array
    {
        return [
            'daySummaries' => $this->repository->paginateDaySummariesForParent($parentId, $filters, $perPage),
            'staffUsers' => $this->staffUsersForFilter($parentId),
            'locations' => $this->locationsForFilter($parentId),
            'filters' => $filters,
        ];
    }

    public function isPatrolStrictMainSiteForParent(int $parentId): bool
    {
        if ($parentId <= 0) {
            return (bool) config('patrol.strict_main_site', true);
        }

        $value = Setting::query()
            ->where('parent_id', $parentId)
            ->where('name', self::SETTING_PATROL_STRICT_MAIN_SITE)
            ->value('value');

        if ($value === null) {
            return (bool) config('patrol.strict_main_site', true);
        }

        return $value !== 'off';
    }

    public function setPatrolStrictMainSiteForParent(int $parentId, bool $strict): void
    {
        Setting::query()->updateOrCreate(
            [
                'parent_id' => $parentId,
                'name' => self::SETTING_PATROL_STRICT_MAIN_SITE,
            ],
            [
                'value' => $strict ? 'on' : 'off',
                'type' => 'common',
            ]
        );
    }

    /**
     * รายละเอียดการเข้า-ออกงานทั้งหมดในวันเดียวกัน (ตามผู้ใช้)
     *
     * @return array{visits: Collection<int, PatrolWorkVisit>, dayUser: User, visitDate: string}|null
     */
    public function buildDayDetailPageData(int $parentId, int $userId, string $dateYmd): ?array
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateYmd)) {
            return null;
        }

        $visits = $this->repository->visitsForUserOnDayForParent($parentId, $userId, $dateYmd);
        if ($visits->isEmpty()) {
            return null;
        }

        $dayUser = $visits->first()->user;
        if ($dayUser === null) {
            return null;
        }

        return [
            'visits' => $visits,
            'dayUser' => $dayUser,
            'visitDate' => $dateYmd,
        ];
    }

    /**
     * @return Collection<int, User>
     */
    public function staffUsersForFilter(int $parentId): Collection
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::STAFF_TYPES_EXCLUDED)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * ไซต์หลักจากลูกค้าใน tenant (แถว client_locations ผ่าน clients)
     *
     * @return Collection<int, ClientLocation>
     */
    public function locationsForFilter(int $parentId): Collection
    {
        return $this->clientLocationRepository->mainSitesForParent($parentId);
    }

    public function isStaffUserForParent(int $parentId, int $userId): bool
    {
        return User::query()
            ->where('id', $userId)
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::STAFF_TYPES_EXCLUDED)
            ->exists();
    }

    public function patrolRoleName(): string
    {
        return (string) config('patrol.role_name', 'Patrol');
    }

    /**
     * @return Collection<int, int>
     */
    public function patrolRoleIdsForParent(int $parentId): Collection
    {
        return Role::query()
            ->whereIn('name', array_merge([$this->patrolRoleName()], config('patrol.additional_roles', [])))
            ->where('parent_id', $parentId)
            ->pluck('id');
    }

    /**
     * พนักงานที่มี role Patrol (หรือชื่อตาม config) ภายใต้ tenant
     *
     * @return Collection<int, User>
     */
    public function patrolRoleUsersForParent(int $parentId): Collection
    {
        $roleIds = $this->patrolRoleIdsForParent($parentId);
        if ($roleIds->isEmpty()) {
            return collect();
        }

        return User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::STAFF_TYPES_EXCLUDED)
            ->whereHas('roles', fn ($q) => $q->whereIn('id', $roleIds))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * รายชื่อสำหรับฟอร์มมอบหมาย — รวม user ปัจจุบันถ้ายังไม่อยู่ในรายการ (กรณีถูกถอด role)
     *
     * @return Collection<int, User>
     */
    public function patrolRoleUsersForAssignmentForm(int $parentId, ?int $alwaysIncludeUserId = null): Collection
    {
        $users = $this->patrolRoleUsersForParent($parentId);
        if ($alwaysIncludeUserId !== null && $alwaysIncludeUserId > 0 && ! $users->contains('id', $alwaysIncludeUserId)) {
            $extra = User::query()
                ->where('id', $alwaysIncludeUserId)
                ->where('parent_id', $parentId)
                ->first(['id', 'name']);
            if ($extra !== null) {
                $users = $users->push($extra)->sortBy('name')->values();
            }
        }

        return $users;
    }

    public function isPatrolRoleUserForParent(int $parentId, int $userId): bool
    {
        $roleIds = $this->patrolRoleIdsForParent($parentId);
        if ($roleIds->isEmpty()) {
            return false;
        }

        return User::query()
            ->where('id', $userId)
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::STAFF_TYPES_EXCLUDED)
            ->whereHas('roles', fn ($q) => $q->whereIn('id', $roleIds))
            ->exists();
    }

    public function isClientLocationForParent(int $parentId, int $locationId): bool
    {
        return $this->clientLocationRepository->mainSiteBelongsToParent($locationId, $parentId);
    }

    /**
     * @param  array{user_id: int, client_location_id: int, check_in_at: string, check_out_at?: string|null, notes?: string|null}  $input
     */
    public function createVisit(int $parentId, array $input): PatrolWorkVisit
    {
        $userId = (int) $input['user_id'];
        $locationId = (int) $input['client_location_id'];

        if (! $this->isStaffUserForParent($parentId, $userId)) {
            throw ValidationException::withMessages(['user_id' => [__('Invalid user.')]]);
        }

        if (! $this->isClientLocationForParent($parentId, $locationId)) {
            throw ValidationException::withMessages(['client_location_id' => [__('Site not found.')]]);
        }

        $notes = isset($input['notes']) ? trim(strip_tags((string) $input['notes'])) : null;
        if ($notes === '') {
            $notes = null;
        }

        $tz = config('app.timezone');
        $checkIn = Carbon::parse($input['check_in_at'], $tz);
        $checkOut = null;
        if (! empty($input['check_out_at'])) {
            $checkOut = Carbon::parse($input['check_out_at'], $tz);
            if ($checkOut->lt($checkIn)) {
                throw ValidationException::withMessages(['check_out_at' => [__('Check-out must be after check-in.')]]);
            }
        }

        return $this->repository->create([
            'parent_id' => $parentId,
            'user_id' => $userId,
            'client_location_id' => $locationId,
            'check_in_at' => $checkIn,
            'check_out_at' => $checkOut,
            'notes' => $notes,
        ]);
    }

    /**
     * @param  array{user_id: int, client_location_id: int, check_in_at: string, check_out_at?: string|null, notes?: string|null}  $input
     */
    public function updateVisit(int $parentId, int $id, array $input): PatrolWorkVisit
    {
        $visit = $this->repository->findForParent($id, $parentId);
        if ($visit === null) {
            throw ValidationException::withMessages(['user_id' => [__('Record not found.')]]);
        }

        if ((int) ($visit->generate_payroll ?? 0) > 0) {
            throw ValidationException::withMessages([
                'check_in_at' => [__('This patrol visit is linked to payroll. Delete or regenerate payroll before editing.')],
            ]);
        }

        $userId = (int) $input['user_id'];
        $locationId = (int) $input['client_location_id'];

        if (! $this->isStaffUserForParent($parentId, $userId)) {
            throw ValidationException::withMessages(['user_id' => [__('Invalid user.')]]);
        }

        if (! $this->isClientLocationForParent($parentId, $locationId)) {
            throw ValidationException::withMessages(['client_location_id' => [__('Site not found.')]]);
        }

        $notes = isset($input['notes']) ? trim(strip_tags((string) $input['notes'])) : null;
        if ($notes === '') {
            $notes = null;
        }

        $tz = config('app.timezone');
        $checkIn = Carbon::parse($input['check_in_at'], $tz);
        $checkOut = null;
        if (! empty($input['check_out_at'])) {
            $checkOut = Carbon::parse($input['check_out_at'], $tz);
            if ($checkOut->lt($checkIn)) {
                throw ValidationException::withMessages(['check_out_at' => [__('Check-out must be after check-in.')]]);
            }
        }

        $this->repository->updateRow($visit, [
            'user_id' => $userId,
            'client_location_id' => $locationId,
            'check_in_at' => $checkIn,
            'check_out_at' => $checkOut,
            'notes' => $notes,
        ]);

        return $visit->fresh() ?? $visit;
    }

    public function deleteVisitForParent(int $id, int $parentId): bool
    {
        $visit = $this->repository->findForParent($id, $parentId);
        if (! $visit) {
            return false;
        }
        $this->repository->delete($visit);

        return true;
    }

    public function findVisitForParentDetail(int $id, int $parentId): ?PatrolWorkVisit
    {
        $visit = $this->repository->findForParent($id, $parentId);
        if ($visit === null) {
            return null;
        }
        $visit->loadMissing([
            'user:id,name',
            'clientLocation:id,site_name,location,client_id',
            'clientLocation.client.users:id,name',
        ]);

        return $visit;
    }

    /**
     * @param  array{date_from?: string, date_to?: string, user_id?: int, client_location_id?: int}  $filters
     * @return array<int, array<int, string|int|null>>
     */
    public function buildVisitsExportRows(int $parentId, array $filters): array
    {
        $visits = $this->repository->listVisitsForParentExport($parentId, $filters);
        $tz = config('app.timezone');
        $rows = [];

        foreach ($visits as $visit) {
            $loc = $visit->clientLocation;
            $clientName = $loc?->client?->users?->name ?? '—';
            $siteLabel = $loc ? $loc->mainSiteShortLabel() : '—';
            $visitDay = $visit->check_in_at
                ? btDate($visit->check_in_at->timezone($tz), 'd/m/Y')
                : '—';

            $rows[] = [
                $visit->id,
                $visitDay,
                $visit->user?->name ?? '—',
                $clientName,
                $siteLabel,
                ($visit->check_in_at ? btDate($visit->check_in_at->timezone($tz), 'd/m/Y H:i') : '—'),
                ($visit->check_out_at ? btDate($visit->check_out_at->timezone($tz), 'd/m/Y H:i') : '—'),
                $this->formatVisitDurationForExport($visit),
                $visit->notes ?? '—',
                $this->formatCoordinateForExport($visit->check_in_latitude),
                $this->formatCoordinateForExport($visit->check_in_longitude),
                $this->formatCoordinateForExport($visit->check_out_latitude),
                $this->formatCoordinateForExport($visit->check_out_longitude),
                $this->patrolPhotoUrlForExport($visit->check_in_photo),
                $this->patrolPhotoUrlForExport($visit->check_out_photo),
            ];
        }

        return $rows;
    }

    private function formatVisitDurationForExport(PatrolWorkVisit $visit): string
    {
        if ($visit->check_in_at && $visit->check_out_at) {
            $mins = $visit->check_in_at->diffInMinutes($visit->check_out_at);

            return intdiv($mins, 60).__(' hr ').($mins % 60).__(' min');
        }

        if ($visit->check_in_at) {
            return __('Open (no check-out yet)');
        }

        return '—';
    }

    private function formatCoordinateForExport(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return (string) $value;
    }

    private function patrolPhotoUrlForExport(?string $filename): string
    {
        if ($filename === null || trim($filename) === '') {
            return '';
        }

        return asset('storage/patrol-work-visits/'.$filename);
    }

    /**
     * @return array{users: LengthAwarePaginator, statsByUserId: Collection, filters: array{search: ?string}}
     */
    public function buildPatrolUserHistoryIndex(int $parentId, ?string $search, int $perPage = 15): array
    {
        $roleIds = $this->patrolRoleIdsForParent($parentId);
        $query = User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::STAFF_TYPES_EXCLUDED)
            ->with('roles');

        if ($roleIds->isNotEmpty()) {
            $query->whereHas('roles', fn ($q) => $q->whereIn('id', $roleIds));
        } else {
            $query->whereRaw('1 = 0');
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%'.trim($search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone_number', 'like', $term);
            });
        }

        $users = $query->orderBy('name')->paginate($perPage)->withQueryString();
        $userIds = $users->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $statsByUserId = $this->repository->visitStatsForUserIds($parentId, $userIds);

        return [
            'users' => $users,
            'statsByUserId' => $statsByUserId,
            'filters' => ['search' => $search],
        ];
    }

    /**
     * @param  array{date_from?: string, date_to?: string}  $filters
     * @return array{user: User, daySummaries: LengthAwarePaginator, stats: object, filters: array}|null
     */
    public function buildPatrolUserHistoryShow(int $parentId, int $userId, array $filters, int $perPage = 15): ?array
    {
        if (! $this->isPatrolRoleUserForParent($parentId, $userId)) {
            return null;
        }

        $user = User::query()
            ->where('id', $userId)
            ->where('parent_id', $parentId)
            ->with('roles')
            ->first();

        if ($user === null) {
            return null;
        }

        $dayFilters = array_filter([
            'user_id' => $userId,
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $stats = $this->repository->visitStatsForUserIds($parentId, [$userId])->get($userId);

        return [
            'user' => $user,
            'daySummaries' => $this->repository->paginateDaySummariesForParent($parentId, $dayFilters, $perPage),
            'stats' => $stats,
            'filters' => $dayFilters,
        ];
    }

    /**
     * @param  array{date_from?: string, date_to?: string}  $filters
     * @return LengthAwarePaginator
     */
    public function paginateMobileHistoryForUser(int $parentId, int $userId, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $dayFilters = array_filter([
            'user_id' => $userId,
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        return $this->repository->paginateDaySummariesForParent($parentId, $dayFilters, $perPage);
    }
}
