<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class MarketingExpiringContractsExport implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    public function __construct(private Collection $contracts)
    {
    }

    public function title(): string
    {
        return __('Expiring Contracts');
    }

    public function collection(): Collection
    {
        return $this->contracts;
    }

    public function headings(): array
    {
        return [
            __('Contract No.'),
            __('Client'),
            __('Contact Person'),
            __('Contact Phone'),
            __('Start Date'),
            __('End Date'),
            __('Days Remaining'),
            __('Contract Value'),
            __('Status'),
        ];
    }

    /**
     * @param  object  $contract
     */
    public function map($contract): array
    {
        return [
            $contract->contract_no ?? ('#' . $contract->id),
            $contract->employer_company_name ?? '-',
            $contract->contact_person ?? '-',
            $contract->contact_phone ?? '-',
            $contract->contract_start_date ?? '-',
            $contract->contract_end_date ?? '-',
            (int) ($contract->days_remaining ?? 0),
            round((float) ($contract->total_amount ?? 0), 2),
            $contract->status ?? '-',
        ];
    }
}
