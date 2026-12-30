@php
    $variant = $variant ?? 'screen';
    $fmt = static fn ($n) => number_format((float) $n, 2);
    $fmtBuddhist = static function ($d) {
        if (! $d) {
            return '—';
        }

        return $d->format('d/m/').((int) $d->format('Y') + 543);
    };
    $lines = $report->lines;
    $sumBase = round((float) $lines->sum('amount_ex_vat'), 2);
    $sumVat = round((float) $lines->sum('vat_amount'), 2);
    $sumPenalty = round((float) $lines->sum('penalty'), 2);
    $sumGross = round((float) $lines->sum('total_gross'), 2);
    $sumWht = round((float) $lines->sum('wht_pnd53'), 2);
    $sumNet = round((float) $lines->sum('net_amount'), 2);
@endphp
@if ($variant === 'print')
    <style>
        .purchase-tax-grid thead.purchase-tax-print-head th {
            background: #d9ead3 !important;
            color: #000;
            font-weight: 600;
            border-color: #000 !important;
            font-size: 12pt;
            line-height: 1.2;
            vertical-align: middle;
            text-align: center;
            white-space: nowrap;
        }
        .purchase-tax-grid td {
            border-color: #000 !important;
            font-size: 12pt;
            line-height: 1.2;
            vertical-align: middle;
        }
        .purchase-tax-grid .purchase-tax-totals td {
            font-weight: 700;
            background: #f3f3f3;
        }
        .purchase-tax-heading-print {
            text-align: center;
            font-weight: 700;
            margin-bottom: 12px;
            font-size: 20pt;
        }
    </style>
    <div class="purchase-tax-heading-print">{{ __('purchase_tax report_heading', ['period' => $report->periodLabelBuddhist()]) }}</div>
@endif
<div class="table-responsive">
    <table class="table table-bordered table-sm mb-0 purchase-tax-grid">
        <thead class="{{ $variant === 'print' ? 'purchase-tax-print-head' : 'table-light' }}">
            <tr>
                <th class="text-center" style="width: 72px;">{{ __('purchase_tax column_doc_no') }}</th>
                <th class="text-center" style="width: 110px;">{{ __('purchase_tax column_tax_id') }}</th>
                <th>{{ __('purchase_tax column_vendor') }}</th>
                <th class="text-center" style="width: 96px;">{{ __('purchase_tax column_received_date') }}</th>
                <th class="text-end" style="width: 96px;">{{ __('purchase_tax column_amount') }}</th>
                <th class="text-end" style="width: 88px;">{{ __('purchase_tax column_vat') }}</th>
                <th class="text-end" style="width: 72px;">{{ __('purchase_tax column_penalty') }}</th>
                <th class="text-end" style="width: 96px;">{{ __('purchase_tax column_total') }}</th>
                <th class="text-end" style="width: 88px;">{{ __('purchase_tax column_wht53') }}</th>
                <th class="text-end" style="width: 96px;">{{ __('purchase_tax column_net') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lines as $line)
                <tr>
                    <td class="text-center">{{ $line->receipt_no ?: '—' }}</td>
                    <td class="text-center">{{ $line->supplier_tax_id ?: '—' }}</td>
                    <td>{{ $line->supplier_name ?: '—' }}</td>
                    <td class="text-center">{{ $fmtBuddhist($line->document_date) }}</td>
                    <td class="text-end">{{ $fmt($line->amount_ex_vat) }}</td>
                    <td class="text-end">{{ $fmt($line->vat_amount) }}</td>
                    <td class="text-end">{{ $fmt($line->penalty) }}</td>
                    <td class="text-end">{{ $fmt($line->total_gross) }}</td>
                    <td class="text-end">{{ $fmt($line->wht_pnd53) }}</td>
                    <td class="text-end">{{ $fmt($line->net_amount) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center text-muted py-3">{{ __('purchase_tax empty_lines_hint') }}</td>
                </tr>
            @endforelse
            <tr class="purchase-tax-totals {{ $variant === 'screen' ? 'table-secondary fw-semibold' : '' }}">
                <td colspan="4" class="text-end">{{ __('purchase_tax totals_footer') }}</td>
                <td class="text-end">{{ $fmt($sumBase) }}</td>
                <td class="text-end">{{ $fmt($sumVat) }}</td>
                <td class="text-end">{{ $fmt($sumPenalty) }}</td>
                <td class="text-end">{{ $fmt($sumGross) }}</td>
                <td class="text-end">{{ $fmt($sumWht) }}</td>
                <td class="text-end">{{ $fmt($sumNet) }}</td>
            </tr>
        </tbody>
    </table>
</div>
