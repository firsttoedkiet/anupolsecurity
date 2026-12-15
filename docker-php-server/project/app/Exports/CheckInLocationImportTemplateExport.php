<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CheckInLocationImportTemplateExport implements FromArray, WithHeadings
{
    public function array(): array
    {
        return [
            [
                'จุดร่วมแถว 1',
                'ตัวอย่างคำอธิบาย',
                '13.7563',
                '100.5018',
                '100',
                'ใช้งาน',
                '0',
                '',
                '',
                '',
                '',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'ชื่อ',
            'คำอธิบาย',
            'ละติจูด',
            'ลองจิจูด',
            'รัศมี (เมตร)',
            'สถานะ',
            'ลำดับ',
            'อีเมลมอบหมาย (คั่นด้วยจุลภาค)',
            'อีเมลผู้รับผิดชอบ (คั่นด้วยจุลภาค)',
            'อีเมลหัวหน้าชุด',
            'อีเมลรองหัวหน้าชุด',
        ];
    }
}
