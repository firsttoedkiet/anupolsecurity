<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class WebsiteQuoteRequestExport implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  array<int, array<int, string|int|null>>  $rows
     */
    public function __construct(private array $rows)
    {
    }

    public function title(): string
    {
        return __('ลูกค้าขอใบเสนอราคา');
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'ID',
            __('ชื่อ-นามสกุล'),
            __('ชื่อหน่วยงาน'),
            __('เบอร์โทร'),
            __('ประเภทสถานที่'),
            __('หัวข้อ'),
            __('รายละเอียดเพิ่มเติม'),
            __('IP'),
            __('วันที่ส่ง'),
            __('อัปเดตล่าสุด'),
        ];
    }
}
