<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

class MissingCheckInExportService
{
    public function __construct(
        protected MissingCheckInService $missingCheckInService
    ) {
    }

    /**
     * @param  array{date?: string, client?: int, duty_time?: int, status?: string}  $filters
     * @return array<int, array<int, string>>
     */
    public function buildExportRows(int $parentId, array $filters, User $user): array
    {
        $today = ! empty($filters['date']) ? $filters['date'] : Carbon::now()->toDateString();
        $missingList = $this->missingCheckInService->buildList($parentId, $today, $filters, $user);

        $rows = [];
        foreach ($missingList as $row) {
            $rows[] = [
                $this->formatStatusForExport($row),
                $row->guard_name ?? '-',
                $this->formatGuardPhoneForExport($row->guard_phone ?? null),
                $row->client_name ?? '-',
                $row->client_zone_name ?? '-',
                $row->site_name ?? $row->location_name ?? '-',
                $row->duty_name ?? '-',
                $this->formatScheduledTimeForExport($row),
            ];
        }

        return $rows;
    }

    /**
     * @param  object  $row
     */
    private function formatStatusForExport(object $row): string
    {
        $parts = [];
        if (($row->time_status ?? '') === 'not_yet') {
            $parts[] = __('Not yet time');
        } elseif (($row->time_status ?? '') === 'on_time') {
            $parts[] = __('At time');
        } elseif (($row->time_status ?? '') === 'overtime') {
            $parts[] = __('Past time');
        }

        if (! empty($row->is_replaced_display)) {
            $parts[] = __('มีคนแทนแล้ว');
        } elseif (empty($row->is_replacement)) {
            $parts[] = __('ยังไม่มีคนแทน');
        }
        if (! empty($row->is_replacement)) {
            $parts[] = __('มอบหมายแทน');
        }

        return $parts !== [] ? implode('; ', $parts) : '-';
    }

    private function formatGuardPhoneForExport(?string $phone): string
    {
        $phone = trim((string) $phone);

        return $phone !== '' ? $phone : '-';
    }

    /**
     * @param  object{from_time?: ?string, to_time?: ?string}  $row
     */
    private function formatScheduledTimeForExport(object $row): string
    {
        $from = $row->from_time ? Carbon::parse($row->from_time)->format('H:i') : '-';
        $to = $row->to_time ? Carbon::parse($row->to_time)->format('H:i') : '-';

        return $from.' - '.$to;
    }
}
