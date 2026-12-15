<?php

namespace App\Services;

use App\Models\UserTimeAttendance;
use App\Repositories\UserTimeAttendanceRepository;
use Carbon\Carbon;

class UserTimeAttendanceExportService
{
    public function __construct(
        protected UserTimeAttendanceRepository $repository
    ) {
    }

    /**
     * @param  array{date_from?: string, date_to?: string}  $filters
     * @return array<int, array<int, string>>
     */
    public function buildExportRows(int $parentId, array $filters): array
    {
        $records = $this->repository->listForIndexExport($parentId, $filters);
        $tz = config('app.timezone', 'Asia/Bangkok');

        $rows = [];
        foreach ($records as $record) {
            $rows[] = [
                $record->user?->name ?? '-',
                $record->attendance_date ? dateFormatThaiBuddhist($record->attendance_date) : '-',
                $this->formatScheduledTime($record->time_start),
                $this->formatScheduledTime($record->time_end),
                $this->formatActualDateTime($record->check_in_at, $tz),
                $this->formatActualDateTime($record->check_out_at, $tz),
                $record->clientUser?->name ?? '-',
                $this->formatLocation($record),
                $record->notes ?? '',
                $this->formatCoordinate($record->check_in_latitude),
                $this->formatCoordinate($record->check_in_longitude),
                $this->formatCoordinate($record->check_out_latitude),
                $this->formatCoordinate($record->check_out_longitude),
                $this->photoUrlForExport($record->check_in_photo),
                $this->photoUrlForExport($record->check_out_photo),
            ];
        }

        return $rows;
    }

    private function formatScheduledTime(?string $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return substr($value, 0, 5);
    }

    private function formatActualDateTime(?Carbon $value, string $tz): string
    {
        if ($value === null) {
            return '-';
        }

        return $value->timezone($tz)->format('d/m/Y H:i');
    }

    private function formatLocation(UserTimeAttendance $record): string
    {
        $loc = $record->clientLocation;
        if ($loc === null) {
            return '-';
        }

        return $loc->site_name ?: ($loc->location ?? '-');
    }

    private function formatCoordinate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return (string) $value;
    }

    private function photoUrlForExport(?string $filename): string
    {
        if ($filename === null || trim($filename) === '') {
            return '';
        }

        return asset('storage/user-time-attendance/'.$filename);
    }
}
