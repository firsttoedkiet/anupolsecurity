<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use App\Models\UserTimeAttendance;
use Carbon\Carbon;

class GuardInspectionReportPrefillService
{
    /**
     * ดึงเฉพาะพนักงาน (รปภ.) ของหน่วยงาน (ลูกค้า) ที่มีการลงเวลาในวันที่เลือก
     * — จาก attendances (ลงเวลาแบบเดิม) และ user_time_attendances (ลงเวลาผ่านระบบ mobile/ไซต์)
     * ไม่ใช้ตารางเวร (scheduling) เพราะยังไม่เท่ากับการลงเวลาจริง
     *
     * @return array<int, array<string, string>>
     */
    public function getRowsForClientAndDate(int $parentId, int $clientId, string $dateYmd): array
    {
        User::query()
            ->where('id', $clientId)
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->firstOrFail();

        $fromClassic = $this->rowsFromAttendance($parentId, $clientId, $dateYmd);
        $fromUtta = $this->rowsFromUserTimeAttendance($parentId, $clientId, $dateYmd);

        return $this->mergeAndSortByTimeIn(array_merge($fromClassic, $fromUtta));
    }

    /**
     * attendances: ต้องมีเวลาเข้า (start_time) ถือว่าลงเวลาแล้ว
     *
     * @return array<int, array<string, string>>
     */
    protected function rowsFromAttendance(int $parentId, int $clientId, string $dateYmd): array
    {
        $rows = Attendance::query()
            ->where('parent_id', $parentId)
            ->where('client', $clientId)
            ->whereDate('date', $dateYmd)
            ->whereNotNull('start_time')
            ->where('start_time', '!=', '')
            ->with(['guards', 'clients', 'locationes'])
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $out = [];
        foreach ($rows as $att) {
            $out[] = [
                'unit_name' => $this->resolveUnitNameFromAttendance($att),
                'time_in' => $this->formatTimeValue($att->start_time),
                'time_out' => $this->formatTimeValue($att->end_time),
                'guard_names' => (string) (optional($att->guards)->name ?? ''),
                'check_hair' => '',
                'check_uniform' => '',
                'check_unit_equipment' => '',
                'check_duties' => '',
            ];
        }

        return $out;
    }

    protected function resolveUnitNameFromAttendance(Attendance $att): string
    {
        $loc = $att->locationes;
        if ($loc) {
            $site = trim((string) ($loc->site_name ?? ''));
            if ($site !== '') {
                return $site;
            }
            $locText = trim((string) ($loc->location ?? ''));
            if ($locText !== '') {
                return $locText;
            }
        }

        return trim((string) (optional($att->clients)->name ?? ''));
    }

    /**
     * user_time_attendances: หน่วยงาน + วันที่ + มีเวลาเข้าจริง (check_in_at หรือ time_start)
     *
     * @return array<int, array<string, string>>
     */
    protected function rowsFromUserTimeAttendance(int $parentId, int $clientId, string $dateYmd): array
    {
        $rows = UserTimeAttendance::query()
            ->where('parent_id', $parentId)
            ->where('client_id', $clientId)
            ->whereDate('attendance_date', $dateYmd)
            ->where(function ($q) {
                $q->whereNotNull('check_in_at')
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('time_start')->where('time_start', '!=', '');
                    });
            })
            ->with(['user', 'clientLocation', 'clientUser'])
            ->orderBy('id')
            ->get();

        $out = [];
        foreach ($rows as $utta) {
            $timeIn = '';
            if ($utta->check_in_at) {
                $timeIn = Carbon::parse($utta->check_in_at)->format('H:i');
            } else {
                $timeIn = $this->formatTimeValue($utta->time_start);
            }

            $timeOut = '';
            if ($utta->check_out_at) {
                $timeOut = Carbon::parse($utta->check_out_at)->format('H:i');
            } else {
                $timeOut = $this->formatTimeValue($utta->time_end);
            }

            $out[] = [
                'unit_name' => $this->resolveUnitNameFromUserTimeAttendance($utta),
                'time_in' => $timeIn,
                'time_out' => $timeOut,
                'guard_names' => (string) (optional($utta->user)->name ?? ''),
                'check_hair' => '',
                'check_uniform' => '',
                'check_unit_equipment' => '',
                'check_duties' => '',
            ];
        }

        return $out;
    }

    protected function resolveUnitNameFromUserTimeAttendance(UserTimeAttendance $utta): string
    {
        $loc = $utta->clientLocation;
        if ($loc) {
            $site = trim((string) ($loc->site_name ?? ''));
            if ($site !== '') {
                return $site;
            }
            $locText = trim((string) ($loc->location ?? ''));
            if ($locText !== '') {
                return $locText;
            }
        }

        return trim((string) (optional($utta->clientUser)->name ?? ''));
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     * @return array<int, array<string, string>>
     */
    protected function mergeAndSortByTimeIn(array $rows): array
    {
        usort($rows, function (array $a, array $b) {
            return strcmp($a['time_in'] ?? '', $b['time_in'] ?? '');
        });

        return $rows;
    }

    protected function formatTimeValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        try {
            return Carbon::parse($value)->format('H:i');
        } catch (\Throwable $e) {
            return '';
        }
    }
}
