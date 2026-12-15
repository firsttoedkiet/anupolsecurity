<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LateAbsentReportSheetsExport implements WithMultipleSheets
{
    /**
     * @param  array{late: array<int, array<int, string>>, late_checkin: array<int, array<int, string>>, early_checkout: array<int, array<int, string>>, absent: array<int, array<int, string>>}  $rowsByTab
     */
    public function __construct(
        private array $rowsByTab
    ) {
    }

    public function sheets(): array
    {
        return [
            new LateAbsentReportArraySheetExport(
                $this->rowsByTab['late'] ?? [],
                [
                    __('วันที่'),
                    __('กะ'),
                    __('Guard Name'),
                    __('Phone'),
                    __('Client'),
                    __('Define Zone'),
                    __('Location'),
                    __('Duty / Shift'),
                    __('เวลาเข้างาน'),
                    __('สถานะ'),
                ],
                $this->truncateSheetTitle(__('เช็คยอดมาสาย'))
            ),
            new LateAbsentReportArraySheetExport(
                $this->rowsByTab['late_checkin'] ?? [],
                [
                    __('วันที่'),
                    __('กะ'),
                    __('Guard Name'),
                    __('Phone'),
                    __('Client'),
                    __('Define Zone'),
                    __('Location'),
                    __('Duty / Shift'),
                    __('เวลาเข้างาน'),
                    __('เวลาเช็คอิน'),
                    __('Check-out at'),
                    __('Fine status'),
                ],
                $this->truncateSheetTitle(__('เช็คอินแล้วแต่มาสาย'))
            ),
            new LateAbsentReportArraySheetExport(
                $this->rowsByTab['early_checkout'] ?? [],
                [
                    __('วันที่'),
                    __('กะ'),
                    __('Guard Name'),
                    __('Phone'),
                    __('Client'),
                    __('Define Zone'),
                    __('Location'),
                    __('Duty / Shift'),
                    __('เวลาเข้างาน'),
                    __('เวลาเช็คอิน'),
                    __('Check-out at'),
                    __('Fine status'),
                ],
                $this->truncateSheetTitle(__('เช็คอินแล้วแต่ออกก่อนเวลา'))
            ),
            new LateAbsentReportArraySheetExport(
                $this->rowsByTab['absent'] ?? [],
                [
                    __('วันที่'),
                    __('กะ'),
                    __('Guard Name'),
                    __('Phone'),
                    __('Client'),
                    __('Define Zone'),
                    __('Location'),
                    __('Duty / Shift'),
                    __('Scheduled Time'),
                    __('สถานะ'),
                ],
                $this->truncateSheetTitle(__('เช็คยอดขาดงาน'))
            ),
        ];
    }

    private function truncateSheetTitle(string $title): string
    {
        return mb_substr($title, 0, 31);
    }
}
