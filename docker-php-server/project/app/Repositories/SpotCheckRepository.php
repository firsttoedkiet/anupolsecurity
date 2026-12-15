<?php

namespace App\Repositories;

use App\Models\SpotCheck;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class SpotCheckRepository
{
    /**
     * @param  array{parent_id: int, location_ids?: array<int>, date_from?: string, date_to?: string, guard_id?: int, client_user_id?: int, status?: string}  $filters
     * @param  bool  $excludeStatusFilter  เมื่อ true จะไม่กรอง status (ใช้สำหรับดึงข้อมูลครบของกลุ่ม)
     */
    public function getForReport(array $filters, bool $excludeStatusFilter = false): Collection
    {
        $query = SpotCheck::with([
            'guardUser:id,name',
            'clientLocation:id,site_name,sub_sites,latitude,longitude,client_id',
            'clientLocation.client:id,user_id',
            'clientLocation.client.users:id,name',
            'attendance:id,date,start_time,end_time',
        ])
            ->where('parent_id', $filters['parent_id'])
            ->orderBy('checked_at', 'desc');

        if (array_key_exists('location_ids', $filters)) {
            $query->whereIn('client_location_id', $filters['location_ids']);
        }
        $this->applySpotCheckReportDateRange($query, $filters['date_from'] ?? null, $filters['date_to'] ?? null);
        if (! empty($filters['guard_id'])) {
            $query->where('guard_id', $filters['guard_id']);
        }
        if (! $excludeStatusFilter && ! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->get();
    }

    /**
     * ไทม์ไลน์การตรวจจุดตามฟิลเตอร์รายงาน (เรียง checked_at จากน้อยไปมาก) — แบ่งหน้า
     *
     * @param  array{parent_id: int, location_ids?: array<int>, date_from?: string, date_to?: string, status?: string}  $filters
     */
    public function paginateTimelineForSiteDay(array $filters, int $perPage, ?int $page = null): LengthAwarePaginator
    {
        $query = SpotCheck::query()
            ->with([
                'guardUser:id,name',
                'clientLocation:id,site_name,sub_sites,latitude,longitude,client_id',
            ])
            ->where('parent_id', $filters['parent_id']);

        if (array_key_exists('location_ids', $filters)) {
            $query->whereIn('client_location_id', $filters['location_ids']);
        }
        $this->applySpotCheckReportDateRange($query, $filters['date_from'] ?? null, $filters['date_to'] ?? null);
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $currentPage = max(1, $page ?? (int) request()->input('page', 1));

        return $query
            ->orderBy('checked_at')
            ->orderBy('id')
            ->paginate(max(1, $perPage), ['*'], 'page', $currentPage)
            ->withQueryString();
    }

    /**
     * ไทม์ไลน์รายวัน (ไซต์เดียว / ช่วงวันเดียวกัน) — ดึงครบเรียงเวลา ใช้กรองตามกะใน Service
     *
     * @param  array{parent_id: int, location_ids?: array<int>, date_from?: string, date_to?: string, status?: string}  $filters
     * @return Collection<int, SpotCheck>
     */
    public function getTimelineChecksForSiteDay(array $filters): Collection
    {
        $query = SpotCheck::query()
            ->with([
                'guardUser:id,name',
                'clientLocation:id,site_name,sub_sites,latitude,longitude,client_id',
                'attendance:id,date',
            ])
            ->where('parent_id', $filters['parent_id']);

        if (array_key_exists('location_ids', $filters)) {
            $query->whereIn('client_location_id', $filters['location_ids']);
        }
        $this->applySpotCheckReportDateRange($query, $filters['date_from'] ?? null, $filters['date_to'] ?? null);
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query
            ->orderBy('checked_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * ดึงเฉพาะฟิลด์ที่ใช้คำนวณลำดับรอบต่อจุด (แยกตามกะ duty_time จากตาราง scheduling)
     *
     * @param  array{parent_id: int, location_ids?: array<int>, date_from?: string, date_to?: string, status?: string}  $filters
     * @return Collection<int, SpotCheck>
     */
    public function getSpotChecksForRoundMap(array $filters): Collection
    {
        $query = SpotCheck::query()
            ->select(['id', 'guard_id', 'client_location_id', 'sub_site_index', 'checked_at', 'attendance_id'])
            ->where('parent_id', $filters['parent_id'])
            ->with(['attendance:id,date']);

        if (array_key_exists('location_ids', $filters)) {
            $query->whereIn('client_location_id', $filters['location_ids']);
        }
        $this->applySpotCheckReportDateRange($query, $filters['date_from'] ?? null, $filters['date_to'] ?? null);
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('checked_at')->orderBy('id')->get();
    }

    /**
     * ประวัติการเช็คจุดที่ไซต์นี้ (เรียงล่าสุดก่อน) — แบ่งหน้า
     */
    public function paginateForClientLocation(
        int $parentId,
        int $clientLocationId,
        int $perPage = 15,
        string $pageName = 'spot_page',
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): LengthAwarePaginator {
        $query = SpotCheck::query()
            ->with([
                'guardUser:id,name',
                'attendance:id,date,start_time,end_time',
            ])
            ->where('parent_id', $parentId)
            ->where('client_location_id', $clientLocationId);

        if ($dateFrom !== null && $dateFrom !== '') {
            $query->whereDate('checked_at', '>=', $dateFrom);
        }
        if ($dateTo !== null && $dateTo !== '') {
            $query->whereDate('checked_at', '<=', $dateTo);
        }

        return $query->orderByDesc('checked_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], $pageName)
            ->withQueryString();
    }

    /**
     * ตรวจว่ามีรายการเดิมแล้วหรือไม่ (รปภ. + ไซต์ + จุดย่อย + เวลาตรวจตรงกัน)
     */
    public function existsSameFingerprint(
        int $parentId,
        int $guardId,
        int $clientLocationId,
        int $subSiteIndex,
        Carbon $checkedAt
    ): bool {
        return SpotCheck::query()
            ->where('parent_id', $parentId)
            ->where('guard_id', $guardId)
            ->where('client_location_id', $clientLocationId)
            ->where('sub_site_index', $subSiteIndex)
            ->where('checked_at', $checkedAt)
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createImported(array $attributes): SpotCheck
    {
        return SpotCheck::query()->create($attributes);
    }

    public function findForParentOrFail(int $id, int $parentId): SpotCheck
    {
        return SpotCheck::query()
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->firstOrFail();
    }

    /**
     * วันที่รายงาน = วันที่ลงเวร (attendances.date) ถ้ามี attendance_id; ไม่มีใช้วันที่ของ checked_at
     * ใช้ให้กะข้ามคืนที่สแกนหลังเที่ยงคืนยังอยู่ในวันเดียวกับกะตามหน้างาน
     */
    private function applySpotCheckReportDateRange(Builder $query, ?string $dateFrom, ?string $dateTo): void
    {
        $dateFrom = ($dateFrom !== null && $dateFrom !== '') ? $dateFrom : null;
        $dateTo = ($dateTo !== null && $dateTo !== '') ? $dateTo : null;
        if ($dateFrom === null && $dateTo === null) {
            return;
        }

        $query->where(function (Builder $outer) use ($dateFrom, $dateTo) {
            $outer->where(function (Builder $byChecked) use ($dateFrom, $dateTo) {
                if ($dateFrom !== null && $dateTo !== null) {
                    $byChecked->whereDate('checked_at', '>=', $dateFrom)->whereDate('checked_at', '<=', $dateTo);
                } elseif ($dateFrom !== null) {
                    $byChecked->whereDate('checked_at', '>=', $dateFrom);
                } else {
                    $byChecked->whereDate('checked_at', '<=', $dateTo);
                }
            });

            $outer->orWhere(function (Builder $byAtt) use ($dateFrom, $dateTo) {
                $byAtt->whereNotNull('attendance_id')
                    ->whereHas('attendance', function (Builder $a) use ($dateFrom, $dateTo) {
                        if ($dateFrom !== null && $dateTo !== null) {
                            $a->whereDate('date', '>=', $dateFrom)->whereDate('date', '<=', $dateTo);
                        } elseif ($dateFrom !== null) {
                            $a->whereDate('date', '>=', $dateFrom);
                        } else {
                            $a->whereDate('date', '<=', $dateTo);
                        }
                    });
            });
        });
    }
}
