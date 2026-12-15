<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClientPortalLocationDetailSpotSheet implements FromArray, WithHeadings, WithTitle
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
        return 'ประวัติเช็คจุด';
    }

    public function headings(): array
    {
        return [
            'รหัส',
            'ชื่อ รปภ.',
            'จุดตรวจ',
            'วันเวลาเช็ค',
            'หมายเหตุ',
        ];
    }

    public function array(): array
    {
        $tz = (string) config('app.timezone', 'UTC');
        $out = [];
        foreach ($this->rows as $r) {
            if (! is_array($r)) {
                continue;
            }
            $iso = $r['checked_at'] ?? null;
            $at = '';
            if (is_string($iso) && $iso !== '') {
                try {
                    $at = Carbon::parse($iso)->timezone($tz)->format('Y-m-d H:i');
                } catch (\Throwable) {
                    $at = $iso;
                }
            }
            $out[] = [
                (int) ($r['id'] ?? 0),
                (string) ($r['guard_name'] ?? ''),
                (string) ($r['checkpoint_label'] ?? ''),
                $at,
                (string) ($r['notes'] ?? ''),
            ];
        }

        return $out;
    }
}
