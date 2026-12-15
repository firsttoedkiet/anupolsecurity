<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class LeaveExport implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  array<int, array<int, string|null>>  $rows
     */
    public function __construct(
        private array $rows,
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
        return [
            __('พนักงาน'),
            __('Type'),
            __('หน่วยงาน'),
            __('Leave Type'),
            __('Start Date'),
            __('End Date'),
            __('Duration'),
            __('Reason'),
            __('Status'),
        ];
    }
}
