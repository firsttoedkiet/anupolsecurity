<?php

namespace App\Repositories;

use App\Models\Attendance;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LateAbsentReportRepository
{
    /**
     * ตารางงานที่ยังไม่มี attendance (ใช้กรองมาสาย/ขาดงาน)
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
                'schedulings.duty_time',
                'schedulings.is_replacement',
                'schedulings.replaced_guard_id',
                'schedulings.replacement_assigned_at',
                'schedulings.start_date as scheduling_start_date',
                'schedulings.end_date as scheduling_end_date',
                'schedulings.guard_id',
                'user_guards.name as guard_name',
                'user_guards.phone_number as guard_phone',
                'user_guards.type as guard_type',
                'client_locations.open_on_public_holidays as site_open_holiday',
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
                    ->where('attendances.date', '=', $date)
                    ->whereColumn('attendances.parent_id', 'schedulings.parent_id');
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
            ->whereNull('attendances.id')
            ->whereNotNull('duty_working_times.from_time')
            ->where('duty_working_times.from_time', '!=', '');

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

    /**
     * เช็คอินแล้วที่มีค่าปรับมาสายและ/หรือออกก่อนเวลา (late_fine / early_checkout_fine > 0)
     */
    public function listLateCheckInAttendances(
        int $parentId,
        string $date,
        string $dayName,
        ?int $clientId = null,
        ?int $restrictClientUserId = null,
        ?int $dutyTimeId = null
    ): Collection {
        $query = DB::table('attendances')
            ->select(
                'attendances.id as attendance_id',
                'attendances.guard_id',
                'attendances.start_time',
                'attendances.end_time',
                'attendances.late_fine',
                'user_guards.name as guard_name',
                'user_guards.phone_number as guard_phone',
                'user_guards.type as guard_type',
                'client_locations.open_on_public_holidays as site_open_holiday',
                'user_clients.name as client_name',
                'parameter_zones.name as client_zone_name',
                'client_locations.site_name',
                'client_locations.location as location_name',
                'duty_times.title as duty_name',
                'duty_working_times.from_time',
                'duty_working_times.to_time'
            )
            ->join('users as user_guards', 'user_guards.id', '=', 'attendances.guard_id')
            ->leftJoin('users as user_clients', 'user_clients.id', '=', 'attendances.client')
            ->leftJoin('clients', function ($join) use ($parentId) {
                $join->on('clients.user_id', '=', 'attendances.client')
                    ->where('clients.parent_id', '=', $parentId);
            })
            ->leftJoin('parameter_zones', 'parameter_zones.id', '=', 'clients.parameter_zone_id')
            ->leftJoin('client_locations', 'client_locations.id', '=', 'attendances.location')
            ->leftJoin('schedulings', function ($join) use ($date) {
                $join->on('schedulings.guard_id', '=', 'attendances.guard_id')
                    ->on('schedulings.location', '=', 'attendances.location')
                    ->where('schedulings.start_date', '<=', $date)
                    ->where('schedulings.end_date', '>=', $date)
                    ->whereColumn('schedulings.parent_id', 'attendances.parent_id');
            })
            ->leftJoin('duty_times', 'duty_times.id', '=', 'schedulings.duty_time')
            ->leftJoin('duty_working_times', function ($join) use ($dayName, $parentId) {
                $join->on('duty_working_times.duty_time_id', '=', 'schedulings.duty_time')
                    ->where('duty_working_times.day', '=', $dayName)
                    ->where('duty_working_times.parent_id', '=', $parentId);
            })
            ->where('attendances.parent_id', $parentId)
            ->where('attendances.date', $date)
            ->whereNotNull('attendances.start_time')
            ->where(function ($query) {
                $query->where('attendances.late_fine', '>', 0);
                if (Attendance::hasEarlyCheckoutFineColumn()) {
                    $query->orWhere('attendances.early_checkout_fine', '>', 0);
                }
            })
            ->orderBy('attendances.start_time');

        if ($restrictClientUserId !== null) {
            $query->where('attendances.client', $restrictClientUserId);
        }
        if ($clientId !== null) {
            $query->where('attendances.client', $clientId);
        }
        if ($dutyTimeId !== null) {
            $query->where('schedulings.duty_time', $dutyTimeId);
        }

        return $query->get();
    }
}
