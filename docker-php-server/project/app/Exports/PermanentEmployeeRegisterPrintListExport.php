<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;

class PermanentEmployeeRegisterPrintListExport implements FromArray, WithTitle
{
    private const COL_COUNT = 10;

    /**
     * @param  Collection<int, \App\Models\PermanentEmployeeRegister>  $entries
     */
    public function __construct(
        private string $reportHeading,
        private Collection $entries,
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

    public function array(): array
    {
        $titleRow = array_merge(
            [$this->reportHeading],
            array_fill(1, self::COL_COUNT - 1, '')
        );

        $headings = [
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

        $dataRows = [];
        foreach ($this->entries as $index => $row) {
            $dataRows[] = [
                $index + 1,
                $row->date_joined?->format('d/m/Y') ?? '',
                $row->employee_code,
                $row->full_name,
                $row->domicile ?? '',
                $row->national_id ?? '',
                $row->position_department ?? '',
                $row->work_unit ?? '',
                $row->phone ?? '',
                $row->date_left?->format('d/m/Y') ?? '',
            ];
        }

        return array_merge([$titleRow, $headings], $dataRows);
    }
}
