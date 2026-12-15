<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClientExportClientsSheet implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param array<int, array<int, string|int|float|null>> $rows
     */
    public function __construct(
        private array $rows
    ) {
    }

    public function title(): string
    {
        return 'ลูกค้า';
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'รหัสลูกค้า',
            'ชื่อ',
            'อีเมล',
            'หมายเลขโทรศัพท์',
            'ที่อยู่',
            'เลขประจำตัวผู้เสียภาษี',
            'วันที่เริ่มสัญญา',
            'วันที่สิ้นสุดสัญญา',
            'สถานะสัญญา',
            'บันทึกสัญญา',
            'ละติจูด',
            'ลองจิจูด',
            'โซน',
        ];
    }
}
