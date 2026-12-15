<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClientPortalLocationDetailMetaSheet implements FromArray, WithHeadings, WithTitle
{
    public function __construct(
        private array $payload,
        private string $dateScope
    ) {
    }

    public function title(): string
    {
        return 'สรุป';
    }

    public function headings(): array
    {
        return [
            'หัวข้อ',
            'ค่า',
        ];
    }

    public function array(): array
    {
        $c = $this->payload['export_client'] ?? [];
        $loc = $this->payload['location'] ?? [];
        $pz = $this->payload['parameter_zone'] ?? null;
        $df = $this->payload['date_from'] ?? null;
        $dt = $this->payload['date_to'] ?? null;
        $filterLine = $this->dateScope === 'all'
            ? 'ทั้งหมด (ไม่กรองวันที่กับรายงานนี้)'
            : (
                ($df === null || $df === '') && ($dt === null || $dt === '')
                    ? '— (ไม่ระบุช่วง — แสดงตามเงื่อนไขกรอง)'
                    : trim((string) $df.' ถึง '.(string) $dt)
            );

        return [
            ['ลูกค้า', (string) ($c['name'] ?? '—')],
            ['อีเมล', (string) ($c['email'] ?? '—')],
            ['โทรศัพท์', (string) ($c['phone_number'] ?? '—')],
            ['พารามิเตอร์โซน', is_array($pz) ? (string) ($pz['name'] ?? '—') : '—'],
            ['ชื่อไซต์', (string) ($loc['site_name'] ?? '—')],
            ['ที่ตั้ง', (string) ($loc['location'] ?? '—')],
            ['รูปแบบการกรองวันที่ (ส่งออก)', $filterLine],
        ];
    }
}
