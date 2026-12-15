<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClientPortalLocationDetailSubSitesSheet implements FromArray, WithHeadings, WithTitle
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
        return 'จุดย่อย';
    }

    public function headings(): array
    {
        return [
            'ชื่อจุดย่อย',
            'คำแนะนำ',
            'ละติจูด',
            'ลองจิจูด',
            'รัศมี',
            'ลิงก์แผนที่',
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
                (string) ($r['sub_site_name'] ?? ''),
                (string) ($r['site_instruction'] ?? ''),
                (string) ($r['latitude'] ?? ''),
                (string) ($r['longitude'] ?? ''),
                (string) ($r['radius'] ?? ''),
                (string) ($r['map_url'] ?? ''),
            ];
        }

        return $out;
    }
}
