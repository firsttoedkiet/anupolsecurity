<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClientPortalLocationDetailAttendanceSheet implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function __construct(
        private array $rows
    ) {
    }

    public function title(): string
    {
        return 'ประวัติเข้างาน';
    }

    public function headings(): array
    {
        return [
            'รหัส',
            'ชื่อ รปภ.',
            'วันที่',
            'เวลาเริ่ม',
            'เวลาสิ้นสุด',
            'แผนที่เช็คอิน',
            'แผนที่เช็คเอาต์',
        ];
    }

    public function array(): array
    {
        $out = [];
        foreach ($this->rows as $r) {
            if (! is_array($r)) {
                continue;
            }
            $out[] = [
                (int) ($r['id'] ?? 0),
                (string) ($r['guard_name'] ?? ''),
                (string) ($r['date'] ?? ''),
                (string) ($r['start_time'] ?? ''),
                (string) ($r['end_time'] ?? ''),
                (string) ($r['check_in_map_url'] ?? ''),
                (string) ($r['check_out_map_url'] ?? ''),
            ];
        }

        return $out;
    }
}
