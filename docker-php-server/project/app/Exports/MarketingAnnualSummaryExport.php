<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class MarketingAnnualSummaryExport implements WithMultipleSheets
{
    /**
     * @param  Collection<int, array<string, mixed>>  $monthly
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(private Collection $monthly, private Collection $rows)
    {
    }

    public function sheets(): array
    {
        return [
            new MarketingAnnualSummaryMonthlySheet($this->monthly),
            new MarketingAnnualSummaryDetailSheet($this->rows),
        ];
    }
}
