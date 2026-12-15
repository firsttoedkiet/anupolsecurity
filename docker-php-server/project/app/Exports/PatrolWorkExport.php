<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class PatrolWorkExport implements FromArray, WithHeadings, WithTitle, WithEvents
{
    /**
     * @param  array<int, array<int, string|int|null>>  $rows
     */
    public function __construct(
        private array $rows
    ) {
    }

    public function title(): string
    {
        return __('Patrol work');
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            __('ID'),
            __('Date'),
            __('Staff'),
            __('Client Name'),
            __('Site'),
            __('Check-in at'),
            __('Check-out at'),
            __('Duration'),
            __('Notes'),
            __('Check-In Latitude'),
            __('Check-In Longitude'),
            __('Check-Out Latitude'),
            __('Check-Out Longitude'),
            __('Check-In Photo'),
            __('Check-Out Photo'),
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                foreach ($this->rows as $rowIdx => $row) {
                    $excelRow = $rowIdx + 2;
                    foreach ([13, 14] as $colIdx) {
                        $url = $row[$colIdx] ?? '';
                        if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL)) {
                            $colLetter = $colIdx === 13 ? 'N' : 'O';
                            $cell = $sheet->getCell($colLetter.$excelRow);
                            $cell->getHyperlink()->setUrl($url);
                            $cell->getStyle()->getFont()->setUnderline(true)->getColor()->setARGB('FF0000FF');
                        }
                    }
                }
            },
        ];
    }
}
