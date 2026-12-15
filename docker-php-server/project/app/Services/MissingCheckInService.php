<?php

namespace App\Services;

use App\Models\GeneralSetting;
use App\Models\User;
use App\Repositories\MissingCheckInRepository;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class MissingCheckInService
{
    public function __construct(
        protected MissingCheckInRepository $missingCheckInRepository,
        protected SchedulingReplacementRowService $schedulingReplacementRowService
    ) {
    }

    /**
     * @param  array{date?: string, client?: int, status?: string, duty_time?: int}  $filters
     * @return array{missingList: Collection<int, object>, today: string}
     */
    public function buildPageData(int $parentId, array $filters, User $user): array
    {
        $today = ! empty($filters['date']) ? $filters['date'] : Carbon::now()->toDateString();
        $missingList = $this->buildList($parentId, $today, $filters, $user);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = datatableListPerPage();
        $paginated = new LengthAwarePaginator(
            $missingList->forPage($page, $perPage)->values(),
            $missingList->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return [
            'missingList' => $paginated,
            'today' => $today,
        ];
    }

    /**
     * @param  array{date?: string, client?: int, status?: string, duty_time?: int}  $filters
     * @return Collection<int, object>
     */
    public function buildList(int $parentId, string $date, array $filters, User $user): Collection
    {
        $dayName = Carbon::parse($date)->locale('en')->dayName;
        $restrictClientId = $user->type === 'client' ? (int) $user->id : null;
        $clientFilter = isset($filters['client']) ? (int) $filters['client'] : null;
        $dutyTimeFilter = isset($filters['duty_time']) ? (int) $filters['duty_time'] : null;

        $missingList = $this->missingCheckInRepository->listSchedulingsWithoutAttendance(
            $parentId,
            $date,
            $dayName,
            $clientFilter ?: null,
            $restrictClientId,
            $dutyTimeFilter ?: null
        );

        $settings = GeneralSetting::getForParent($parentId);
        $absentMinutes = (int) ($settings['check_spot_max_minutes'] ?? 30);
        $graceMinutes = (int) ($settings['replacement_grace_minutes'] ?? 60);
        $now = Carbon::now('Asia/Bangkok');

        $todayStr = Carbon::parse($date, 'Asia/Bangkok')->toDateString();
        $isToday = ($todayStr === Carbon::now('Asia/Bangkok')->toDateString());
        $skippedForInject = collect();

        if ($isToday) {
            $compareTime = $now;
            $missingList = $missingList->filter(function ($row) use ($graceMinutes, $now, $skippedForInject) {
                if ($row->is_replacement && $row->replacement_assigned_at) {
                    $graceEnd = Carbon::parse($row->replacement_assigned_at, config('app.timezone'))->addMinutes($graceMinutes);
                    if ($now->lte($graceEnd)) {
                        if (! empty($row->replaced_guard_id)) {
                            $skippedForInject->push($row);
                        }

                        return false;
                    }
                }

                return true;
            })->values();
        } elseif (Carbon::parse($todayStr)->lt(Carbon::today())) {
            $compareTime = Carbon::parse($todayStr.' 23:59:59', 'Asia/Bangkok');
        } else {
            $graceMinutes = (int) (GeneralSetting::getForParent($parentId)['replacement_grace_minutes'] ?? 60);
            $compareTime = Carbon::parse($todayStr.' 00:00:00', 'Asia/Bangkok');
        }

        $missingList = $missingList->map(function ($row) use ($compareTime, $absentMinutes, $todayStr, $graceMinutes) {
            if ($row->from_time) {
                $fromToday = Carbon::parse($todayStr.' '.$row->from_time, 'Asia/Bangkok');
                $absentCutoff = $fromToday->copy()->addMinutes($absentMinutes);
                if ($row->is_replacement && $row->replacement_assigned_at) {
                    $graceEnd = Carbon::parse($row->replacement_assigned_at, config('app.timezone'))->addMinutes($graceMinutes);
                    if ($compareTime->lte($graceEnd)) {
                        $row->time_status = 'on_time';

                        return $row;
                    }
                }
                if ($compareTime->lt($fromToday)) {
                    $row->time_status = 'not_yet';
                } elseif ($compareTime->lt($absentCutoff)) {
                    $row->time_status = 'on_time';
                } else {
                    $row->time_status = 'overtime';
                }
            } else {
                $row->time_status = 'on_time';
            }

            return $row;
        });

        $missingList = $this->schedulingReplacementRowService->injectReplacedGuardRows(
            $missingList,
            $isToday ? $skippedForInject : null
        );

        $missingList = $missingList->map(function ($row) {
            if (! empty($row->is_replaced_display) && ! isset($row->time_status)) {
                $row->time_status = 'overtime';
            }

            return $row;
        });

        if (! empty($filters['status'])) {
            $missingList = $missingList->filter(fn ($row) => $row->time_status === $filters['status'])->values();
        }

        return $missingList;
    }
}
