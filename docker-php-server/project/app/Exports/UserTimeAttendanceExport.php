<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class UserTimeAttendanceExport implements FromArray, WithHeadings, WithTitle, WithEvents
{
    /** @var array<int, int> คอลัมน์ลิงก์รูป (0-based): Check-In Photo, Check-Out Photo */
    private const PHOTO_COLUMN_INDICES = [13, 14];

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    public function __construct(
        private array $rows
    ) {
    }

    public function title(): string
    {
        return __('User time attendance');
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            __('User'),
            __('Date'),
            __('Shift start (scheduled)'),
            __('Shift end (scheduled)'),
            __('Actual check-in time'),
            __('Actual check-out time'),
            __('Client'),
            __('location'),
            __('notes'),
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
                $columnLetters = ['N', 'O'];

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
