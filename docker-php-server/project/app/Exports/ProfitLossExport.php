<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ProfitLossExport implements FromArray, WithHeadings, WithTitle
{
    /**
     * @param  list<array{0: string, 1: string}>  $rows
     */
    public function __construct(
        private array $rows,
        private string $sheetTitle
    ) {
    }

    public function title(): string
    {
        return mb_substr($this->sheetTitle, 0, 31);
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            __('profit_loss.excel_col_label'),
            __('profit_loss.excel_col_amount'),
        ];
    }
}
