@php
    $tableBannerKey = ($quotation->vat_included ?? true)
        ? 'Security Service Rates (incl. VAT) and Scope of Work - 12hr Shift'
        : 'Security Service Rates (excl. VAT) - 12hr Shift';
    $subTotal = (float) $quotation->total_amount;
@endphp
<div class="quotation-pricing-table-wrap">
    <div class="table-responsive">
    <table class="table-bordered mb-0 quotation-table">
        <colgroup>
            <col class="col-w-day">
            <col class="col-w-hours">
            <col class="col-w-position">
            <col class="col-w-shift">
            <col class="col-w-shift">
            <col class="col-w-shift">
            <col class="col-w-price">
            <col class="col-w-month">
        </colgroup>
        <thead>
            <tr class="quotation-table-banner-row">
                <th colspan="8">{{ __($tableBannerKey) }}</th>
            </tr>
            <tr>
                <th rowspan="2">{{ __('Working Day') }}</th>
                <th rowspan="2">{{ __('Working Hours') }}</th>
                <th rowspan="2">{{ __('Position') }}</th>
                <th colspan="3">{{ __('Number of Security Guards') }}</th>
                <th rowspan="2">{{ __('Price/Person') }}</th>
                <th rowspan="2">{{ __('Price/Month') }}</th>
            </tr>
            <tr>
                <th>{{ __('Day Shift') }}</th>
                <th>{{ __('Night Shift') }}</th>
                <th>{{ __('Total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotation->items as $item)
            <tr>
                <td class="quotation-cell-day">{{ $item->working_day }}</td>
                <td class="quotation-cell-hours">{!! ($isPdf ?? false) ? preg_replace('/ (?=น\.)/u', '&nbsp;', e($item->working_hours)) : preg_replace('/\s+(และ)\s+/u', '<br>$1 ', e($item->working_hours)) !!}</td>
                <td class="quotation-cell-position">{{ $item->position }}</td>
                <td class="quotation-cell-num text-center">{{ $item->day_shift_count ?: '' }}</td>
                <td class="quotation-cell-num text-center">{{ $item->night_shift_count ?: '' }}</td>
                <td class="quotation-cell-num text-center">{{ $item->total_count }}</td>
                <td class="quotation-cell-money text-end">{{ number_format($item->price_per_person, 2) }}</td>
                <td class="quotation-cell-money text-end">{{ number_format($item->price_per_month, 2) }}</td>
            </tr>
            @endforeach
            <tr class="quotation-summary-row">
                <td colspan="3" class="fw-bold quotation-summary-label">{{ __('Total Guards') }}</td>
                <td class="fw-bold text-center quotation-cell-num">{{ $quotation->total_day_shift ?: '' }}</td>
                <td class="fw-bold text-center quotation-cell-num">{{ $quotation->total_night_shift ?: '' }}</td>
                <td class="fw-bold text-center quotation-cell-num">{{ $quotation->total_guards }}</td>
                <td class="quotation-cell-money"></td>
                <td class="fw-bold text-end quotation-cell-money">{{ number_format($subTotal, 2) }}</td>
            </tr>
            @if($quotation->resolved_discount_amount > 0)
            <tr class="quotation-summary-row">
                <td colspan="3"></td>
                <td colspan="3" class="text-end fw-bold quotation-summary-label">{{ __('ส่วนลด') }}{{ $quotation->discount_type === 'percent' ? ' ' . rtrim(rtrim(number_format((float) $quotation->discount_value, 2), '0'), '.') . '%' : '' }}</td>
                <td class="quotation-cell-money"></td>
                <td class="text-end fw-bold quotation-cell-money">-{{ number_format($quotation->resolved_discount_amount, 2) }}</td>
            </tr>
            <tr class="quotation-summary-row">
                <td colspan="3"></td>
                <td colspan="3" class="text-end fw-bold quotation-summary-label">{{ __('ยอดหลังหักส่วนลด') }}</td>
                <td class="quotation-cell-money"></td>
                <td class="text-end fw-bold quotation-cell-money">{{ number_format($quotation->net_subtotal, 2) }}</td>
            </tr>
            @endif
            @if($quotation->vat_included ?? true)
            <tr class="quotation-summary-row">
                <td colspan="3"></td>
                <td colspan="3" class="text-end fw-bold quotation-summary-label">{{ __('VAT') }} {{ $quotation->vat_percent_label }}</td>
                <td class="quotation-cell-money"></td>
                <td class="text-end fw-bold quotation-cell-money">{{ number_format($quotation->vat_amount, 2) }}</td>
            </tr>
            @endif
            <tr class="quotation-summary-row quotation-summary-grand-row">
                <td colspan="3"></td>
                <td colspan="3" class="text-end fw-bold quotation-summary-label">{{ __('Total Service Rate') }}</td>
                <td class="quotation-cell-money"></td>
                <td class="text-end fw-bold quotation-cell-money">{{ number_format($quotation->grand_total, 2) }}</td>
            </tr>
            <tr class="quotation-summary-words-row">
                <td colspan="8" class="fw-bold text-center">( {{ bahtText($quotation->grand_total, true) }} )</td>
            </tr>
        </tbody>
    </table>
    </div>
</div>
