<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class AttendanceExport implements FromArray, WithHeadings, WithTitle, WithEvents
{
    /** คอลัมน์ลิงก์รูป (0-based): Check-In Photo, Check-Out Photo */
    private const PHOTO_COLUMN_INDICES = [12, 13];

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    public function __construct(
        private array $rows
    ) {
    }

    public function title(): string
    {
        return __('attendances');
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            __('Guard Name'),
            __('Client Name'),
            __('Define Zone'),
            __('Client Location'),
            __('Date'),
            __('Start Time'),
            __('Working Duration'),
            __('End Time'),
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
                $columnLetters = ['M', 'N'];

                foreach ($this->rows as $rowIdx => $row) {
                    $excelRow = $rowIdx + 2;
                    foreach (self::PHOTO_COLUMN_INDICES as $i => $colIdx) {
                        $url = $row[$colIdx] ?? '';
                        if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL)) {
                            $cell = $sheet->getCell($columnLetters[$i].$excelRow);
                            $cell->getHyperlink()->setUrl($url);
                            $cell->getStyle()->getFont()->setUnderline(true)->getColor()->setARGB('FF0000FF');
                        }
                    }
                }
            },
        ];
    }
}
