<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClientImportSitesSheet implements FromArray, WithHeadings, WithTitle
{
    public function title(): string
    {
        return 'ไซต์';
    }

    public function array(): array
    {
        return [
            [
                'หลัก',
                'client@example.com',
                'โรงงานตัวอย่าง',
                '',
                'คำแนะนำไซต์หลัก',
                '13.7563',
                '100.5018',
                '100',
            ],
            [
                'ย่อย',
                'client@example.com',
                'โรงงานตัวอย่าง',
                'ประตูหลัก',
                'คำแนะนำไซต์ย่อย',
                '13.7567',
                '100.5020',
                '80',
            ],
        ];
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
