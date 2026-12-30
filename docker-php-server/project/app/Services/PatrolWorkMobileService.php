<?php

namespace App\Services;

use App\Models\ClientLocation;
use App\Models\PatrolWorkAssignment;
use App\Models\PatrolWorkVisit;
use App\Models\User;
use App\Repositories\ClientLocationRepository;
use App\Repositories\PatrolWorkRepository;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatrolWorkMobileService
{
    private const ASSIGNMENT_INELIGIBLE_TYPES = ['client', 'tenant', 'maintainer'];

    private const UPLOAD_DIR = 'patrol-work-visits';

    public function __construct(
        protected PatrolWorkRepository $patrolWorkRepository,
        protected ClientLocationRepository $clientLocationRepository,
        protected PatrolWorkService $patrolWorkService
    ) {
    }

    public function resolveParentId(User $user): int
    {
        if ($user->type === 'owner') {
            return (int) $user->id;
        }

        return (int) ($user->parent_id ?? 0);
    }

    public function isEligiblePatrolUser(User $user): bool
    {
        if (in_array($user->type, self::ASSIGNMENT_INELIGIBLE_TYPES, true)) {
            return false;
        }
        $parentId = $this->resolveParentId($user);
        if ($parentId <= 0) {
            return false;
        }

        return $this->patrolWorkService->isPatrolRoleUserForParent($parentId, (int) $user->id);
    }

    /**
     * @return array{eligible: bool, date: string, sites: list<array<string, mixed>>, active_visit: array<string, mixed>|null, strict_main_site: bool, assignments: list<array<string, mixed>>}
     */
    public function buildTodayPayload(User $user): array
    {
        $tz = config('app.timezone', 'Asia/Bangkok');
        $today = Carbon::now($tz)->toDateString();
        $parentId = $this->resolveParentId($user);
        $strictMainSite = $this->patrolWorkService->isPatrolStrictMainSiteForParent($parentId);

        if (! $this->isEligiblePatrolUser($user)) {
            return [
                'eligible' => false,
                'date' => $today,
                'sites' => [],
                'active_visit' => null,
                'strict_main_site' => $strictMainSite,
                'assignments' => [],
            ];
        }

        $assignments = $this->patrolAssignmentsForToday($user, $parentId, $today);
        $sites = collect();
        if ($assignments->isNotEmpty()) {
            $sites = $strictMainSite
                ? $this->resolveAuthorizedSitesForAssignments($assignments, $parentId)
                : $this->clientLocationRepository->mainSitesForParent($parentId);
        }

        $active = $this->patrolWorkRepository->findOpenVisitForUser($parentId, (int) $user->id);
        $activePayload = $active ? $this->serializeActiveVisit($active) : null;

        return [
            'eligible' => true,
            'date' => $today,
            'sites' => $sites->map(fn (ClientLocation $loc) => $this->serializeSiteForMobile($loc))->values()->all(),
            'active_visit' => $activePayload,
            'strict_main_site' => $strictMainSite,
            'assignments' => $assignments->map(fn (PatrolWorkAssignment $a) => $this->serializeAssignment($a))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeAssignment(PatrolWorkAssignment $assignment): array
    {
        return [
            'id' => (int) $assignment->id,
            'start_date' => $assignment->start_date?->toDateString(),
            'end_date' => $assignment->end_date?->toDateString(),
            'notes' => $assignment->notes,
            'accepted_at' => btDate($assignment->accepted_at, 'd/m/Y H:i') ?: null,
            'needs_accept' => $assignment->accepted_at === null,
        ];
    }

    /**
     * Feedback #13: สายตรวจกดรับงานของตนเอง กดซ้ำได้โดยคงเวลาที่รับครั้งแรก
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function acceptAssignment(User $user, int $assignmentId): array
    {
        $assignment = PatrolWorkAssignment::query()
            ->where('parent_id', $this->resolveParentId($user))
            ->findOrFail($assignmentId);
        abort_if((int) $assignment->user_id !== (int) $user->id, 403, __('รับงานได้เฉพาะงานที่มอบหมายให้คุณ'));

        $today = Carbon::now(config('app.timezone', 'Asia/Bangkok'))->toDateString();
        if ($assignment->end_date !== null && $assignment->end_date->toDateString() < $today) {
            throw ValidationException::withMessages(['id' => [__('งานนี้สิ้นสุดแล้ว รับงานไม่ได้')]]);
        }

        // ระบุผู้รับในเงื่อนไขด้วย เผื่อฝ่ายปฏิบัติการเปลี่ยนคนในจังหวะเดียวกัน
        PatrolWorkAssignment::query()->whereKey($assignment->id)->where('user_id', $user->id)
            ->whereNull('accepted_at')->update(['accepted_at' => Carbon::now()]);

        return $this->serializeAssignment($assignment->refresh());
    }

    /**
     * @return Collection<int, PatrolWorkAssignment>
     */
    private function patrolAssignmentsForToday(User $user, int $parentId, string $today): Collection
    {
        return PatrolWorkAssignment::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $user->id)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->with('sites')
            ->get();
    }

    /**
     * @param  Collection<int, PatrolWorkAssignment>  $assignments
     * @return Collection<int, ClientLocation>
     */
    private function resolveAuthorizedSitesForAssignments(Collection $assignments, int $parentId): Collection
    {
        if ($assignments->isEmpty()) {
            return collect();
        }

        $appliesAll = $assignments->contains(fn (PatrolWorkAssignment $a) => $a->applies_to_all_sites);
        if ($appliesAll) {
            return $this->clientLocationRepository->mainSitesForParent($parentId);
        }

        $ids = [];
        foreach ($assignments as $a) {
            foreach ($a->sites as $s) {
                $ids[(int) $s->id] = true;
            }
        }
        if ($ids === []) {
            return collect();
        }

        return ClientLocation::query()
            ->whereIn('id', array_keys($ids))
            ->whereHas('client', fn ($q) => $q->where('parent_id', $parentId))
            ->with(['client.users:id,name'])
            ->orderBy('site_name')
            ->orderBy('location')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSiteForMobile(ClientLocation $loc): array
    {
        return [
            'id' => (int) $loc->id,
            'label' => $loc->mainSiteOptionLabel(),
            'latitude' => $loc->latitude !== null ? (float) $loc->latitude : null,
            'longitude' => $loc->longitude !== null ? (float) $loc->longitude : null,
            'radius' => $loc->radius !== null ? (int) $loc->radius : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeActiveVisit(PatrolWorkVisit $visit): array
    {
        $visit->loadMissing(['clientLocation.client.users:id,name']);
        $loc = $visit->clientLocation;

        return [
            'patrol_work_visit_id' => (int) $visit->id,
            'client_location_id' => (int) $visit->client_location_id,
            'site_label' => $loc ? $loc->mainSiteShortLabel() : '-',
            'check_in_at' => $visit->check_in_at?->toIso8601String(),
            'site_latitude' => $loc && $loc->latitude !== null ? (float) $loc->latitude : null,
            'site_longitude' => $loc && $loc->longitude !== null ? (float) $loc->longitude : null,
            'site_radius' => $loc && $loc->radius !== null ? (int) $loc->radius : null,
        ];
    }

    /**
     * @return array{check_in_at: string|null}
     *
     * @throws ValidationException
     */
    public function checkIn(User $user, int $clientLocationId, float $latitude, float $longitude, UploadedFile $photo): array
    {
        if (! $this->isEligiblePatrolUser($user)) {
            throw ValidationException::withMessages(['user' => [__('Access denied.')]]);
        }
        $parentId = $this->resolveParentId($user);
        $tz = config('app.timezone', 'Asia/Bangkok');
        $today = Carbon::now($tz)->toDateString();
        $strictMainSite = $this->patrolWorkService->isPatrolStrictMainSiteForParent($parentId);

        $openVisit = $this->patrolWorkRepository->findOpenVisitForUser($parentId, (int) $user->id);
        if ($openVisit !== null && (int) $openVisit->client_location_id === $clientLocationId) {
            throw ValidationException::withMessages([
                'client_location_id' => [__('You already have an open visit at this site. Check out first.')],
            ]);
        }

        $assignments = $this->patrolAssignmentsForToday($user, $parentId, $today);
        if ($assignments->isEmpty()) {
            throw ValidationException::withMessages(['client_location_id' => [__('Site not assigned for patrol today.')]]);
        }

        if ($assignments->contains(fn (PatrolWorkAssignment $a) => $a->accepted_at === null)) {
            throw ValidationException::withMessages(['assignment' => [__('กรุณากดรับงานสายตรวจวันนี้ก่อนเช็คอิน')]]);
        }

        $loc = ClientLocation::query()->find($clientLocationId);
        if (! $loc || ! $this->patrolWorkService->isClientLocationForParent($parentId, $clientLocationId)) {
            throw ValidationException::withMessages(['client_location_id' => [__('Site not found.')]]);
        }

        if ($strictMainSite) {
            $allowedIds = $this->resolveAuthorizedSitesForAssignments($assignments, $parentId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            if (! in_array($clientLocationId, $allowedIds, true)) {
                throw ValidationException::withMessages(['client_location_id' => [__('Site not assigned for patrol today.')]]);
            }
            $this->assertGeofenceIfConfigured($loc, $latitude, $longitude);
        }

        $now = Carbon::now($tz);
        $photoName = $this->storePhoto($photo);

        if ($openVisit !== null) {
            $autoLine = __('Auto check-out: new check-in at another site.');
            $prevNotes = trim((string) ($openVisit->notes ?? ''));
            $mergedNotes = $prevNotes === '' ? $autoLine : $prevNotes."\n".$autoLine;

            $this->patrolWorkRepository->updateRow($openVisit, [
                'check_out_at' => $now,
                'check_out_latitude' => $latitude,
                'check_out_longitude' => $longitude,
                'check_out_photo' => $photoName,
                'notes' => $mergedNotes,
            ]);
        }

        $visit = $this->patrolWorkRepository->create([
            'parent_id' => $parentId,
            'user_id' => (int) $user->id,
            'client_location_id' => $clientLocationId,
            'check_in_at' => $now,
            'check_out_at' => null,
            'check_in_latitude' => $latitude,
            'check_in_longitude' => $longitude,
            'check_in_photo' => $photoName,
            'notes' => null,
        ]);

        return [
            'check_in_at' => $visit->check_in_at?->toIso8601String(),
            'auto_checked_out_previous' => $openVisit !== null,
            'previous_patrol_work_visit_id' => $openVisit !== null ? (int) $openVisit->id : null,
        ];
    }

    /**
     * @throws ValidationException
     */
    public function checkOut(User $user, int $visitId, float $latitude, float $longitude, UploadedFile $photo): void
    {
        if (! $this->isEligiblePatrolUser($user)) {
            throw ValidationException::withMessages(['user' => [__('Access denied.')]]);
        }
        $parentId = $this->resolveParentId($user);
        $visit = $this->patrolWorkRepository->findForAssignee($visitId, (int) $user->id, $parentId);
        if (! $visit) {
            throw ValidationException::withMessages(['patrol_work_visit_id' => [__('Record not found.')]]);
        }
        if ($visit->check_out_at !== null) {
            throw ValidationException::withMessages(['patrol_work_visit_id' => [__('Already checked out.')]]);
        }

        // สายตรวจเช็คเอาท์ตาม GPS ปัจจุบัน — ไม่บังคับกลับรัศมีไซต์เดิม (กรณีลืมเช็คเอาท์แล้วย้ายไซต์)

        $tz = config('app.timezone', 'Asia/Bangkok');
        $this->patrolWorkRepository->updateRow($visit, [
            'check_out_at' => Carbon::now($tz),
            'check_out_latitude' => $latitude,
            'check_out_longitude' => $longitude,
            'check_out_photo' => $this->storePhoto($photo),
        ]);
    }

    private function storePhoto(UploadedFile $file): string
    {
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $name = Str::uuid()->toString().'.'.$ext;
        $file->storeAs(self::UPLOAD_DIR, $name, 'public');

        return $name;
    }

    private function assertGeofenceIfConfigured(?ClientLocation $loc, float $lat, float $lng): void
    {
        if (! $loc || $loc->latitude === null || $loc->longitude === null) {
            return;
        }
        if ($loc->radius === null || (int) $loc->radius <= 0) {
            return;
        }

        $targetLat = (float) $loc->latitude;
        $targetLng = (float) $loc->longitude;
        $radiusMeters = (int) $loc->radius;
        $distanceMeters = $this->haversineDistanceMeters($lat, $lng, $targetLat, $targetLng);
        if ($distanceMeters > $radiusMeters) {
            throw ValidationException::withMessages([
                'latitude' => [__('You are outside the allowed check-in radius.') . ' ' . round($distanceMeters) . 'm / ' . $radiusMeters . 'm'],
            ]);
        }
    }

    private function haversineDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
