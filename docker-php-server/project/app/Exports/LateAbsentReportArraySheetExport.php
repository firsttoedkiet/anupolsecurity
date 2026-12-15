<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class LateAbsentReportArraySheetExport implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  array<int, array<int, string>>  $rows
     * @param  array<int, string>  $headings
     */
    public function __construct(
        private array $rows,
        private array $headings,
        private string $sheetTitle
    ) {
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->headings;
    }
}
