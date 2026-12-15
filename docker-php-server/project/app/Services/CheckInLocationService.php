<?php

namespace App\Services;

use App\Models\CheckInLocation;
use App\Repositories\CheckInLocationRepository;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CheckInLocationService
{
    public function __construct(
        protected CheckInLocationRepository $repository
    ) {
    }

    public function getLocations(int $parentId, bool $activeOnly = false): Collection
    {
        return $this->repository->getByParentId($parentId, $activeOnly);
    }

    public function findLocation(int $id, ?int $parentId = null): ?CheckInLocation
    {
        return $this->repository->findById($id, $parentId);
    }

    public function createLocation(int $parentId, array $data): CheckInLocation
    {
        $data['parent_id'] = $parentId;
        $data['latitude'] = (float) ($data['latitude'] ?? 0);
        $data['longitude'] = (float) ($data['longitude'] ?? 0);
        $data['radius'] = (int) ($data['radius'] ?? 100);
        $data['is_active'] = $data['is_active'] ?? true;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $this->repository->create($data);
    }

    public function updateLocation(CheckInLocation $location, array $data): bool
    {
        if (isset($data['latitude'])) {
            $data['latitude'] = (float) $data['latitude'];
        }
        if (isset($data['longitude'])) {
            $data['longitude'] = (float) $data['longitude'];
        }
        if (isset($data['radius'])) {
            $data['radius'] = (int) $data['radius'];
        }

        return $this->repository->update($location, $data);
    }

    public function deleteLocation(CheckInLocation $location): bool
    {
        return $this->repository->delete($location);
    }

    public function syncAssignedUsers(CheckInLocation $location, int $parentId, array $userIds): void
    {
        $location->assignedUsers()->sync(
            collect($userIds)->mapWithKeys(fn ($id) => [$id => ['parent_id' => $parentId]])->toArray()
        );
    }

    public function syncResponsibleUsers(CheckInLocation $location, int $parentId, array $userIds): void
    {
        $location->responsibleUsers()->sync(
            collect($userIds)->mapWithKeys(fn ($id) => [$id => ['parent_id' => $parentId]])->toArray()
        );
    }

    /**
     * ตรวจว่า user มีสิทธิ์ดูยอดรวมของสถานที่นี้หรือไม่ (owner/manager ของ parent หรือเป็นคนรับผิดชอบจุดนี้)
     */
    public function canUserViewLocationTotals(CheckInLocation $location, $user): bool
    {
        $pid = (int) ($location->parent_id ?? 0);
        if ($user->type === 'owner' && (int) $user->id === $pid) {
            return true;
        }
        if (in_array($user->type, ['owner', 'manager'], true) && (int) $user->parent_id === $pid) {
            return true;
        }
        return $location->responsibleUsers()->where('users.id', $user->id)->exists();
    }

    /**
     * หัวหน้าชุด / รองหัวหน้าชุดของจุดเช็คอิน
     */
    public function isUserLineupHead(CheckInLocation $location, int $userId): bool
    {
        $uid = (int) $userId;

        return ((int) ($location->team_leader_user_id ?? 0) === $uid)
            || ((int) ($location->deputy_team_leader_user_id ?? 0) === $uid);
    }

    /**
     * เช็คอินได้: ไม่มีรายชื่อมอบหมาย (ทุกคน) หรืออยู่ในรายชื่อมอบหมาย หรือเป็นหัวหน้า/รองหัวหน้าชุด
     */
    public function userMayCheckInAtLocation(CheckInLocation $location, int $userId): bool
    {
        $assignedIds = $location->assignedUsers()->pluck('users.id')->all();
        if (empty($assignedIds)) {
            return true;
        }
        if (in_array($userId, $assignedIds, true)) {
            return true;
        }

        return $this->isUserLineupHead($location, $userId);
    }

    public function getLocationsForUser(int $parentId, int $userId, bool $activeOnly = true): Collection
    {
        $locations = CheckInLocation::where('parent_id', $parentId)
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->with(['assignedUsers', 'teamLeader', 'deputyTeamLeader'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return $locations->filter(function (CheckInLocation $loc) use ($userId) {
            return $this->userMayCheckInAtLocation($loc, $userId);
        })->values();
    }

    public static function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
