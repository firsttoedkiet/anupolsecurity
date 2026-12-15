<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class SchedulingImportDataSheet implements FromArray, WithHeadings, WithTitle
{
    public function title(): string
    {
        return 'ตารางงาน';
    }

    public function array(): array
    {
        return [
            [
                '0812345678',
                '0891112233',
                'โรงงานตัวอย่าง',
                'ชื่อกะตามเมนูเวลาปฏิบัติงาน',
                '01/01/2026',
                '31/12/2026',
                '',
            ],
            [
                'guard@example.com',
                'client@example.com',
                '5',
                'ชื่อกะตามเมนูเวลาปฏิบัติงาน',
                '01/02/2026',
                '28/02/2026',
                'ตัวอย่าง: คอลัมน์ไซต์ใส่รหัสตัวเลขได้',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'รปภ. (อีเมลหรือเบอร์โทร)',
            'ลูกค้า (อีเมลหรือเบอร์โทร)',
            'ไซต์ (ชื่อหรือรหัส)',
            'ชื่อกะ',
            'วันที่เริ่ม',
            'วันที่สิ้นสุด',
            'หมายเหตุ',
        ];
    }
}
