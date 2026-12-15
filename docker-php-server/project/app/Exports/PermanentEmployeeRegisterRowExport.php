<?php

namespace App\Exports;

use App\Models\PermanentEmployeeRegister;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class PermanentEmployeeRegisterRowExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(
        private PermanentEmployeeRegister $entry
    ) {
    }

    public function title(): string
    {
        $label = __('permanent employee register title');
        if (function_exists('mb_substr')) {
            return mb_substr($label, 0, 31);
        }

        return substr($label, 0, 31);
    }

    public function headings(): array
    {
        return [
            __('permanent employee register excel col document heading'),
            __('permanent employee register col source'),
            __('permanent employee register col no'),
            __('permanent employee register col date joined'),
            __('permanent employee register col employee code'),
            __('permanent employee register col full name'),
            __('permanent employee register col domicile'),
            __('permanent employee register col national id'),
            __('permanent employee register col position department'),
            __('permanent employee register col work unit'),
            __('permanent employee register col phone'),
            __('permanent employee register col date left'),
        ];
    }

    public function array(): array
    {
        $e = $this->entry;
        $e->loadMissing(['parameterZone', 'clientUser']);

        return [[
            $e->resolvePrintHeadingForRecord(),
            $e->displaySourceLabel(),
            1,
            $e->date_joined?->format('d/m/Y') ?? '',
            $e->employee_code,
            $e->full_name,
            $e->domicile ?? '',
            $e->national_id ?? '',
            $e->position_department ?? '',
            $e->work_unit ?? '',
            $e->phone ?? '',
            $e->date_left?->format('d/m/Y') ?? '',
        ]];
    }
}
