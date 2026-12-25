<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class MarketingContractBillingExport implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    public function __construct(private Collection $rows)
    {
    }

    public function title(): string
    {
        return __('Contract vs Billing');
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            __('Contract No.'),
            __('Client'),
            __('Billing Day'),
            __('Contract Value'),
            __('Billed Amount'),
            __('Received Amount'),
            __('Outstanding'),
            __('Invoices'),
            __('Receipts'),
            __('Match Type'),
        ];
    }

    /**
     * @param  object  $row
     */
    public function map($row): array
    {
        $matchType = __('No Invoice');
        if ((int) ($row->invoice_count ?? 0) > 0) {
            $matchType = ! empty($row->used_fallback)
                ? __('Legacy Fallback')
                : __('Direct Link');
        }

        return [
            $row->contract_no ?? ('#' . $row->id),
            $row->employer_company_name ?? '-',
            $row->billing_day ?? '-',
            round((float) ($row->contract_total ?? 0), 2),
            round((float) ($row->billed_total ?? 0), 2),
            round((float) ($row->received_total ?? 0), 2),
            round((float) ($row->outstanding_total ?? 0), 2),
            (int) ($row->invoice_count ?? 0),
            (int) ($row->receipt_count ?? 0),
            $matchType,
        ];
    }
}
