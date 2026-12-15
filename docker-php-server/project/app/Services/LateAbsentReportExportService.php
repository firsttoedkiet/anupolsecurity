<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class LateAbsentReportExportService
{
    public function __construct(
        protected LateAbsentReportService $lateAbsentReportService
    ) {
    }

    /**
     * @param  array{date?: string, client?: int, duty_time?: int}  $filters
     * @return array{late: array<int, array<int, string>>, late_checkin: array<int, array<int, string>>, early_checkout: array<int, array<int, string>>, absent: array<int, array<int, string>>}
     */
    public function buildSheetRows(int $parentId, array $filters, User $user): array
    {
        $today = ! empty($filters['date']) ? $filters['date'] : Carbon::now()->toDateString();
        $dayName = Carbon::parse($today)->locale('en')->dayName;
        $dateLabel = dateFormatThaiBuddhist($today);

        $lateList = $this->lateAbsentReportService->getLateList($parentId, $today, $dayName, $filters, $user);
        $lateCheckInList = $this->lateAbsentReportService->getLateCheckInList($parentId, $today, $dayName, $filters, $user);
        $earlyCheckoutList = $this->lateAbsentReportService->getEarlyCheckoutList($parentId, $today, $dayName, $filters, $user);
        $absentList = $this->lateAbsentReportService->getAbsentList($parentId, $today, $dayName, $filters, $user);

        return [
            'late' => $this->mapLateRows($lateList, $dateLabel),
            'late_checkin' => $this->mapLateCheckInRows($lateCheckInList, $dateLabel),
            'early_checkout' => $this->mapLateCheckInRows($earlyCheckoutList, $dateLabel),
            'absent' => $this->mapAbsentRows($absentList, $dateLabel),
        ];
    }

    /**
     * @param  Collection<int, object>  $list
     * @return array<int, array<int, string>>
     */
    private function mapLateRows(Collection $list, string $dateLabel): array
    {
        $rows = [];
        foreach ($list as $row) {
            $rows[] = [
                $dateLabel,
                $this->formatShiftForExport($row),
                $row->guard_name ?? '-',
                $this->formatPhoneForExport($row->guard_phone ?? null),
                $row->client_name ?? '-',
                $row->client_zone_name ?? '-',
                $row->site_name ?? $row->location_name ?? '-',
                $row->duty_name ?? '-',
                $this->formatTimeForExport($row->from_time ?? null),
                __('ยังไม่เช็คอิน'),
            ];
        }

        return $rows;
    }

    /**
     * @param  Collection<int, object>  $list
     * @return array<int, array<int, string>>
     */
    private function mapLateCheckInRows(Collection $list, string $dateLabel): array
    {
        $rows = [];
        foreach ($list as $row) {
            $rows[] = [
                $dateLabel,
                $row->shift_label ?? $row->duty_name ?? '-',
                $row->guard_name ?? '-',
                $this->formatPhoneForExport($row->guard_phone ?? null),
                $row->client_name ?? '-',
                $row->client_zone_name ?? '-',
                $row->site_name ?? $row->location_name ?? '-',
                $row->duty_name ?? '-',
                $this->formatTimeForExport($row->from_time ?? null),
                $this->formatTimeForExport($row->start_time ?? null),
                $this->formatTimeForExport($row->end_time ?? null),
                $this->formatFineStatusForExport($row),
            ];
        }

        return $rows;
    }

    private function formatFineStatusForExport(object $row): string
    {
        $parts = [];
        $lateFine = (float) ($row->resolved_late_fine ?? $row->late_fine ?? 0);
        $earlyFine = (float) ($row->resolved_early_checkout_fine ?? $row->early_checkout_fine ?? 0);
        if ($lateFine > 0) {
            $parts[] = __('Late').' ฿'.number_format($lateFine, 0);
        }
        if ($earlyFine > 0) {
            $parts[] = __('Early checkout').' ฿'.number_format($earlyFine, 0);
        }

        return $parts !== [] ? implode('; ', $parts) : '-';
    }

    /**
     * @param  Collection<int, object>  $list
     * @return array<int, array<int, string>>
     */
    private function mapAbsentRows(Collection $list, string $dateLabel): array
    {
        $rows = [];
        foreach ($list as $row) {
            $rows[] = [
                $dateLabel,
                $this->formatShiftForExport($row),
                $row->guard_name ?? '-',
                $this->formatPhoneForExport($row->guard_phone ?? null),
                $row->client_name ?? '-',
                $row->client_zone_name ?? '-',
                $row->site_name ?? $row->location_name ?? '-',
                $row->duty_name ?? '-',
                $this->formatScheduledTimeForExport($row),
                __('ยังไม่เช็คอิน'),
            ];
        }

        return $rows;
    }

    /**
     * @param  object  $row
     */
    private function formatShiftForExport(object $row): string
    {
        $parts = [$row->shift_label ?? $row->duty_name ?? '-'];
        if (! empty($row->is_replacement)) {
            $parts[] = __('มอบหมายแทน');
        }
        if (! empty($row->is_replaced_display)) {
            $parts[] = __('มีคนแทนแล้ว');
        } elseif (empty($row->is_replacement)) {
            $parts[] = __('ยังไม่มีคนแทน');
        }

        return implode('; ', $parts);
    }

    private function formatPhoneForExport(?string $phone): string
    {
        $phone = trim((string) $phone);

        return $phone !== '' ? $phone : '-';
    }

    private function formatTimeForExport(?string $time): string
    {
        if ($time === null || $time === '') {
            return '-';
        }

        return Carbon::parse($time)->format('H:i');
    }

    /**
     * @param  object{from_time?: ?string, to_time?: ?string}  $row
     */
    private function formatScheduledTimeForExport(object $row): string
    {
        $from = $this->formatTimeForExport($row->from_time ?? null);
        $to = $this->formatTimeForExport($row->to_time ?? null);

        return $from.' - '.$to;
    }
}
