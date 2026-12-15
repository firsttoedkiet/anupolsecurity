<?php

namespace App\Repositories;

use App\Models\Attendance;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceRepository
{
    /**
     * ประวัติการลงเวลาที่ไซต์ (client_locations.id) ภายใต้ tenant — แบ่งหน้า
     */
    public function paginateForClientLocation(
        int $parentId,
        int $clientLocationId,
        int $perPage = 15,
        string $pageName = 'attendance_page',
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): LengthAwarePaginator {
        $query = Attendance::query()
            ->with(['guards:id,name'])
            ->where('parent_id', $parentId)
            ->where('location', $clientLocationId);

        if ($dateFrom !== null && $dateFrom !== '') {
            $query->whereDate('date', '>=', $dateFrom);
        }
        if ($dateTo !== null && $dateTo !== '') {
            $query->whereDate('date', '<=', $dateTo);
        }

        return $query->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], $pageName)
            ->withQueryString();
    }

    /**
     * รายการลงเวลาของรปภ. ต่อลูกค้า (หน้า guard activity) — แบ่งหน้า
     */
    public function paginateForGuardClientActivity(
        int $parentId,
        int $guardUserId,
        int $clientUserId,
        ?string $dateFrom,
        ?string $dateTo,
        int $perPage = 15,
        string $pageName = 'ga_attendance_page'
    ): LengthAwarePaginator {
        $query = Attendance::query()
            ->with(['locationes'])
            ->where('parent_id', $parentId)
            ->where('guard_id', $guardUserId)
            ->where('client', $clientUserId);

        if ($dateFrom !== null && $dateFrom !== '') {
            $query->whereDate('date', '>=', $dateFrom);
        }
        if ($dateTo !== null && $dateTo !== '') {
            $query->whereDate('date', '<=', $dateTo);
        }

        return $query->orderByDesc('id')
            ->paginate($perPage, ['*'], $pageName)
            ->withQueryString();
    }

    /**
     * รายการลงเวลาสำหรับส่งออก Excel (ตัวกรองเดียวกับหน้า index)
     *
     * @param  array{date_from?: string, date_to?: string, client?: int, guard_id?: int}  $filters
     */
    public function listForIndexExport(
        int $parentId,
        array $filters,
        ?int $restrictClientId = null,
        ?int $restrictGuardId = null
    ): Collection {
        $query = DB::table('attendances')
            ->select(
                'attendances.*',
                'user_clients.name as client_name',
                'user_guards.name as guard_name',
                'client_locations.location as location',
                'parameter_zones.name as client_zone_name'
            )
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'attendances.client')
            ->leftJoin('users as user_guards', 'user_guards.id', '=', 'attendances.guard_id')
            ->leftJoin('client_locations', 'attendances.location', '=', 'client_locations.id')
            ->leftJoin('clients', function ($join) use ($parentId) {
                $join->on('clients.user_id', '=', 'attendances.client')
                    ->where('clients.parent_id', '=', $parentId);
            })
            ->leftJoin('parameter_zones', 'parameter_zones.id', '=', 'clients.parameter_zone_id')
            ->where('attendances.parent_id', $parentId);

        if ($restrictClientId !== null) {
            $query->where('attendances.client', $restrictClientId);
        }
        if ($restrictGuardId !== null) {
            $query->where('attendances.guard_id', $restrictGuardId);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('attendances.date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('attendances.date', '<=', $filters['date_to']);
        }
        if (! empty($filters['client'])) {
            $query->where('attendances.client', (int) $filters['client']);
        }
        if (! empty($filters['guard_id'])) {
            $query->where('attendances.guard_id', (int) $filters['guard_id']);
        }

        return $query->orderByDesc('attendances.id')->get();
    }
}
