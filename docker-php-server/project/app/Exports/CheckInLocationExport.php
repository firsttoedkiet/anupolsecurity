<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * TOR SYS-08: ส่งออกพิกัดจุดตรวจสายตรวจเป็นชุดข้อมูลแยกต่างหาก
 * รูปแบบหัวคอลัมน์ตรงกับเทมเพลตนำเข้า จึงนำไปเข้าระบบอื่นหรือกู้คืนได้ด้วย CheckInLocationImportService
 */
class CheckInLocationExport implements FromArray, WithHeadings
{
    /** @param Collection<int, \App\Models\CheckInLocation> $locations */
    public function __construct(protected Collection $locations)
    {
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

    public function array(): array
    {
        $rows = [];
        foreach ($this->locations as $location) {
            $rows[] = [
                $location->name,
                (string) ($location->instruction ?? ''),
                number_format((float) $location->latitude, 8, '.', ''),
                number_format((float) $location->longitude, 8, '.', ''),
                (string) $location->radius,
                $location->is_active ? 'ใช้งาน' : 'ไม่ใช้งาน',
                (string) ($location->sort_order ?? 0),
                $location->assignedUsers->pluck('email')->filter()->implode(','),
                $location->responsibleUsers->pluck('email')->filter()->implode(','),
                (string) ($location->teamLeader->email ?? ''),
                (string) ($location->deputyTeamLeader->email ?? ''),
            ];
        }

        return $rows;
    }
}
