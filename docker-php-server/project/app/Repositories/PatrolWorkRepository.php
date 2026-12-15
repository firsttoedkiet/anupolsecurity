<?php

namespace App\Repositories;

use App\Models\PatrolWorkVisit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PatrolWorkRepository
{
    /**
     * @param  array{date_from?: string, date_to?: string, user_id?: int, client_location_id?: int}  $filters
     */
    public function paginateForParent(int $parentId, array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = PatrolWorkVisit::query()
            ->where('parent_id', $parentId)
            ->with([
                'user:id,name',
                'clientLocation:id,site_name,location,client_id',
                'clientLocation.client.users:id,name',
            ])
            ->orderByDesc('check_in_at');

        if (! empty($filters['date_from'])) {
            $query->whereDate('check_in_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('check_in_at', '<=', $filters['date_to']);
        }
        if (! empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }
        if (! empty($filters['client_location_id'])) {
            $query->where('client_location_id', (int) $filters['client_location_id']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * รายการเยี่ยมไซต์ทั้งหมดสำหรับส่งออก Excel (ตัวกรองเดียวกับหน้ารายการ)
     *
     * @param  array{date_from?: string, date_to?: string, user_id?: int, client_location_id?: int}  $filters
     * @return Collection<int, PatrolWorkVisit>
     */
    public function listVisitsForParentExport(int $parentId, array $filters): Collection
    {
        $query = PatrolWorkVisit::query()
            ->where('parent_id', $parentId)
            ->with([
                'user:id,name',
                'clientLocation:id,site_name,location,client_id',
                'clientLocation.client.users:id,name',
            ])
            ->orderByDesc('check_in_at')
            ->orderBy('user_id');

        if (! empty($filters['date_from'])) {
            $query->whereDate('check_in_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('check_in_at', '<=', $filters['date_to']);
        }
        if (! empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }
        if (! empty($filters['client_location_id'])) {
            $query->where('client_location_id', (int) $filters['client_location_id']);
        }

        return $query->get();
    }

    /**
     * สรุปรายวันตามผู้ใช้ (วันที่นับจากวันที่ check-in ตามคอลัมน์ในฐานข้อมูล)
     *
     * @param  array{date_from?: string, date_to?: string, user_id?: int, client_location_id?: int}  $filters
     */
    public function paginateDaySummariesForParent(int $parentId, array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $inner = DB::table('patrol_work_visits as pw')
            ->join('users as u', 'u.id', '=', 'pw.user_id')
            ->where('pw.parent_id', $parentId);

        if (! empty($filters['date_from'])) {
            $inner->whereDate('pw.check_in_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $inner->whereDate('pw.check_in_at', '<=', $filters['date_to']);
        }
        if (! empty($filters['user_id'])) {
            $inner->where('pw.user_id', (int) $filters['user_id']);
        }
        if (! empty($filters['client_location_id'])) {
            $inner->where('pw.client_location_id', (int) $filters['client_location_id']);
        }

        $inner
            ->selectRaw('DATE(pw.check_in_at) as visit_day')
            ->selectRaw('pw.user_id as user_id')
            ->selectRaw('COUNT(*) as visits_count')
            ->selectRaw('COUNT(DISTINCT pw.client_location_id) as sites_count')
            ->selectRaw('MIN(pw.check_in_at) as first_check_in_at')
            ->selectRaw('MAX(pw.check_in_at) as last_check_in_at')
            ->selectRaw('MAX(u.name) as user_name')
            ->groupByRaw('DATE(pw.check_in_at), pw.user_id');

        return DB::query()
            ->fromSub($inner, 'pw_day')
            ->orderByDesc('visit_day')
            ->orderBy('user_id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * รายการเยี่ยมไซต์ทั้งหมดของผู้ใช้ในวันเดียวกัน (ตามวันที่ check-in)
     *
     * @return Collection<int, PatrolWorkVisit>
     */
    public function visitsForUserOnDayForParent(int $parentId, int $userId, string $dateYmd): Collection
    {
        return PatrolWorkVisit::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $userId)
            ->whereDate('check_in_at', $dateYmd)
            ->with([
                'user:id,name',
                'clientLocation:id,site_name,location,client_id',
                'clientLocation.client.users:id,name',
            ])
            ->orderBy('check_in_at')
            ->get();
    }

    public function findForParent(int $id, int $parentId): ?PatrolWorkVisit
    {
        return PatrolWorkVisit::query()
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->first();
    }

    public function findForAssignee(int $id, int $userId, int $parentId): ?PatrolWorkVisit
    {
        return PatrolWorkVisit::query()
            ->where('id', $id)
            ->where('user_id', $userId)
            ->where('parent_id', $parentId)
            ->first();
    }

    /**
     * รายการเยี่ยมไซต์ที่ยังไม่เช็คเอาท์ (คนละครั้งต่อผู้ใช้)
     */
    public function findOpenVisitForUser(int $parentId, int $userId): ?PatrolWorkVisit
    {
        return PatrolWorkVisit::query()
            ->where('parent_id', $parentId)
            ->where('user_id', $userId)
            ->whereNull('check_out_at')
            ->orderByDesc('check_in_at')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateRow(PatrolWorkVisit $visit, array $attributes): void
    {
        $visit->update($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): PatrolWorkVisit
    {
        return PatrolWorkVisit::query()->create($attributes);
    }

    public function delete(PatrolWorkVisit $visit): void
    {
        $visit->delete();
    }

    /**
     * สถิติการเยี่ยมไซต์ตาม user_id
     *
     * @param  list<int>  $userIds
     * @return Collection<int, object{user_id: int, visit_count: int, last_check_in_at: ?string}>
     */
    public function visitStatsForUserIds(int $parentId, array $userIds): Collection
    {
        if ($userIds === []) {
            return collect();
        }

        return DB::table('patrol_work_visits')
            ->where('parent_id', $parentId)
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id')
            ->selectRaw('user_id')
            ->selectRaw('COUNT(*) as visit_count')
            ->selectRaw('MAX(check_in_at) as last_check_in_at')
            ->get()
            ->keyBy('user_id');
    }
}
