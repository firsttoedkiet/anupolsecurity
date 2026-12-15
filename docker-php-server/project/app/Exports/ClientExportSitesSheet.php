<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClientExportSitesSheet implements FromArray, WithHeadings, WithTitle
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
        return 'ไซต์';
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'ประเภท',
            'อีเมล',
            'ชื่อไซต์หลัก',
            'ชื่อไซต์ย่อย',
            'คำแนะนำไซต์',
            'ละติจูด',
            'ลองจิจูด',
            'รัศมี(เมตร)',
        ];
    }
}
