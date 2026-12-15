<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\AttendanceRepository;
use Carbon\Carbon;

class AttendanceExportService
{
    public function __construct(
        protected AttendanceRepository $attendanceRepository
    ) {
    }

    /**
     * @param  array{date_from?: string, date_to?: string, client?: int, guard_id?: int}  $filters
     * @return array<int, array<int, string>>
     */
    public function buildExportRows(int $parentId, array $filters, User $user): array
    {
        $restrictClientId = $user->type === 'client' ? (int) $user->id : null;
        $restrictGuardId = $user->type === 'security guard' ? (int) $user->id : null;

        $attendances = $this->attendanceRepository->listForIndexExport(
            $parentId,
            $filters,
            $restrictClientId,
            $restrictGuardId
        );

        $rows = [];
        foreach ($attendances as $attendance) {
            $rows[] = [
                $attendance->guard_name ?? '-',
                $attendance->client_name ?? '-',
                $attendance->client_zone_name ?? '-',
                $attendance->location ?? '-',
                dateFormatThaiBuddhist($attendance->date),
                $attendance->start_time ? timeFormat($attendance->start_time) : '-',
                $this->formatWorkingDuration($attendance),
                ! empty($attendance->end_time) ? timeFormat($attendance->end_time) : '-',
                $this->formatCoordinateForExport($attendance->check_in_latitude),
                $this->formatCoordinateForExport($attendance->check_in_longitude),
                $this->formatCoordinateForExport($attendance->check_out_latitude),
                $this->formatCoordinateForExport($attendance->check_out_longitude),
                $this->attendancePhotoUrlForExport($attendance->check_in_photo),
                $this->attendancePhotoUrlForExport($attendance->check_out_photo),
            ];
        }

        return $rows;
    }

    /**
     * @param  object{date: string, start_time: ?string, end_time: ?string}  $attendance
     */
    private function formatWorkingDuration(object $attendance): string
    {
        if ($attendance->start_time && $attendance->end_time) {
            return $this->diffDurationLabel(
                Carbon::parse($attendance->date.' '.$attendance->start_time),
                Carbon::parse($attendance->date.' '.$attendance->end_time)
            );
        }

        if ($attendance->start_time && ! $attendance->end_time) {
            $label = $this->diffDurationLabel(
                Carbon::parse($attendance->date.' '.$attendance->start_time),
                Carbon::now()
            );

            return $label.' ('.__('Working').')';
        }

        return '-';
    }

    private function diffDurationLabel(Carbon $start, Carbon $end): string
    {
        if ($end->lt($start)) {
            $end = $end->copy()->addDay();
        }

        $diff = $start->diff($end);
        $parts = [];
        if ($diff->h > 0) {
            $parts[] = $diff->h.' '.__('hrs');
        }
        if ($diff->i > 0) {
            $parts[] = $diff->i.' '.__('mins');
        }
        if ($parts === []) {
            $parts[] = '0 '.__('mins');
        }

        return implode(' ', $parts);
    }

    private function formatCoordinateForExport(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return (string) $value;
    }

    private function attendancePhotoUrlForExport(?string $filename): string
    {
        if ($filename === null || trim($filename) === '') {
            return '';
        }

        return asset('storage/upload/attendance/'.$filename);
    }
}
