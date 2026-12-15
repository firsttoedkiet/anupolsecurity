<?php

namespace App\Repositories;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MissingCheckInRepository
{
    /**
     * ตารางงานที่ยังไม่มี attendance ในวันที่กำหนด
     */
    public function listSchedulingsWithoutAttendance(
        int $parentId,
        string $date,
        string $dayName,
        ?int $clientId = null,
        ?int $restrictClientUserId = null,
        ?int $dutyTimeId = null
    ): Collection {
        $query = DB::table('schedulings')
            ->select(
                'schedulings.id as scheduling_id',
                'schedulings.is_replacement',
                'schedulings.replaced_guard_id',
                'schedulings.replacement_assigned_at',
                'schedulings.start_date as scheduling_start_date',
                'schedulings.end_date as scheduling_end_date',
                'schedulings.guard_id',
                'schedulings.client',
                'schedulings.location',
                'schedulings.duty_time',
                'user_guards.name as guard_name',
                'user_guards.phone_number as guard_phone',
                'user_clients.name as client_name',
                'parameter_zones.name as client_zone_name',
                'client_locations.site_name',
                'client_locations.location as location_name',
                'duty_times.title as duty_name',
                'duty_working_times.from_time',
                'duty_working_times.to_time'
            )
            ->join('duty_working_times', function ($join) use ($dayName, $parentId) {
                $join->on('duty_working_times.duty_time_id', '=', 'schedulings.duty_time')
                    ->where('duty_working_times.day', '=', $dayName)
                    ->where('duty_working_times.parent_id', '=', $parentId);
            })
            ->leftJoin('attendances', function ($join) use ($date) {
                $join->on('attendances.guard_id', '=', 'schedulings.guard_id')
                    ->where('attendances.date', '=', $date);
            })
            ->leftJoin('users as user_guards', 'user_guards.id', '=', 'schedulings.guard_id')
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'schedulings.client')
            ->leftJoin('clients', function ($join) use ($parentId) {
                $join->on('clients.user_id', '=', 'schedulings.client')
                    ->where('clients.parent_id', '=', $parentId);
            })
            ->leftJoin('parameter_zones', 'parameter_zones.id', '=', 'clients.parameter_zone_id')
            ->leftJoin('client_locations', 'client_locations.id', '=', 'schedulings.location')
            ->leftJoin('duty_times', 'duty_times.id', '=', 'schedulings.duty_time')
            ->where('schedulings.parent_id', $parentId)
            ->where('schedulings.start_date', '<=', $date)
            ->where('schedulings.end_date', '>=', $date)
            ->whereNull('attendances.id');

        if ($restrictClientUserId !== null) {
            $query->where('schedulings.client', $restrictClientUserId);
        }
        if ($clientId !== null) {
            $query->where('schedulings.client', $clientId);
        }
        if ($dutyTimeId !== null) {
            $query->where('schedulings.duty_time', $dutyTimeId);
        }

        return $query->orderBy('duty_working_times.from_time')->get();
    }
}
