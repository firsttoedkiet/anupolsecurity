<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ResignationFormExport implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  array<int, array<int, string|null>>  $rows
     */
    public function __construct(
        private array $rows
    ) {
    }

    public function title(): string
    {
        return __('ใบลาออก');
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            __('เลขที่'),
            __('คำนำหน้า'),
            __('ชื่อ-นามสกุล'),
            __('รหัสพนักงาน'),
            __('ตำแหน่ง'),
            __('แผนก'),
            __('เบอร์โทร'),
            __('วันที่เขียนใบ'),
            __('มีผลลาออก'),
            __('สาเหตุการลาออก'),
            __('สถานะอนุมัติ'),
        ];
    }
}
