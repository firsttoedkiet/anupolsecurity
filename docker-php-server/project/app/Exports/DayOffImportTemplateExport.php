<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DayOffImportTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return [
            __('day off import col email or phone'),
            __('day off import col entry type'),
            __('day off import col off date'),
            __('day off import col range start'),
            __('day off import col range end'),
            __('day off import col note'),
        ];
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function array(): array
    {
        return [
            [
                'user@example.com',
                __('day off type single'),
                '2025-06-01',
                '',
                '',
                '',
            ],
            [
                '0812345678',
                __('day off type range'),
                '',
                '2025-06-01',
                '2025-06-05',
                '',
            ],
        ];
    }
}
