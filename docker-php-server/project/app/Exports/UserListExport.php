<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class UserListExport implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  array<int, array<int, string>>  $rows
     * @param  list<string>  $headings
     */
    public function __construct(
        private array $rows,
        private array $headings
    ) {
    }

    public function title(): string
    {
        return 'ผู้ใช้';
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
