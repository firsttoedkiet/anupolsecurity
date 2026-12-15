<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class MissingCheckInExport implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  array<int, array<int, string>>  $rows
     */
    public function __construct(
        private array $rows
    ) {
    }

    public function title(): string
    {
        return __('Missing Check-in');
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            __('Status'),
            __('Guard Name'),
            __('Phone'),
            __('Client'),
            __('Define Zone'),
            __('Location'),
            __('Duty / Shift'),
            __('Scheduled Time'),
        ];
    }
}
