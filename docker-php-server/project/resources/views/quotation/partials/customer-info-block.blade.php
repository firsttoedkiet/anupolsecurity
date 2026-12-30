@php
    $quotationDateText = '-';
    if (! empty($quotation->quotation_date)) {
        try {
            $qDate = $quotation->quotation_date instanceof \Carbon\Carbon
                ? $quotation->quotation_date
                : \Carbon\Carbon::parse($quotation->quotation_date);
            $thaiMonths = [
                1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
                5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
                9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
            ];
            $quotationDateText = (int) $qDate->format('j')
                . ' เดือน '
                . ($thaiMonths[(int) $qDate->format('n')] ?? $qDate->format('m'))
                . ' พ.ศ. '
                . ((int) $qDate->format('Y') + 543);
        } catch (\Exception $e) {
            $quotationDateText = dateFormatWithEra($quotation->quotation_date);
        }
    }
    $isBranch = ($quotation->location_type ?? '') === 'branch';
@endphp

<div class="table-responsive">
<table class="quotation-meta-row mb-2" style="width: 100%; border: none;">
    <tr>
        <td style="border: none; width: 50%; vertical-align: top; padding: 0;">
            {{ __('Quotation No.') }} {{ $quotation->quotation_prefix_id }}
        </td>
        <td style="border: none; width: 50%; vertical-align: top; text-align: right; padding: 0;">
            {{ __('Date') }} {{ $quotationDateText }}
        </td>
    </tr>
</table>
</div>

<div class="table-responsive">
<table class="print-customer-row quotation-customer-info mb-3" style="width: 100%; border: none; table-layout: fixed;">
    <tr>
        <td style="border: none; vertical-align: top; padding: 0;">
            <p class="mb-1 quotation-customer-line">
                <span class="quotation-customer-label">{{ __('Customer Name') }}</span>
                {{ $quotation->customer_name }}
            </p>
            <p class="mb-1 quotation-customer-line">
                <span class="quotation-customer-label">{{ __('Office Address') }}</span>
                {{ $quotation->office_address ?? '' }}
            </p>
            <p class="mb-1 quotation-customer-line">
                <span class="quotation-customer-label">{{ __('Work Location') }}</span>
                {{ $quotation->work_location ?? '' }}
            </p>
        </td>
    </tr>
    <tr>
        <td style="border: none; vertical-align: top; padding: 0;">
            <table class="quotation-customer-split" style="width: 100%; border: none; table-layout: fixed;">
                <tr>
                    <td style="border: none; width: 50%; vertical-align: top; padding: 0 12px 0 0;">
                        <p class="mb-1 quotation-customer-line">
                            <span class="quotation-customer-label">{{ __('Email') }}</span>
                            {{ $quotation->email ?? '' }}
                        </p>
                        <p class="mb-0 quotation-customer-line">
                            <span class="quotation-customer-label">{{ __('Tax ID') }}</span>
                            {{ $quotation->tax_id ?? '' }}
                        </p>
                    </td>
                    <td style="border: none; width: 50%; vertical-align: top; padding: 0;">
                        <p class="mb-1 quotation-customer-line">
                            <span class="quotation-customer-label">{{ __('Contact Person') }}</span>
                            {{ $quotation->contact_person ?? '' }}
                        </p>
                        <p class="mb-0 quotation-customer-line">
                            <span class="quotation-location-checks">
                                <span class="quotation-check-item">
                                    <span class="quotation-check-box">{!! $isBranch ? '&nbsp;' : '&#10003;' !!}</span>
                                    {{ __('Head Office') }}
                                </span>
                                <span class="quotation-check-item">
                                    <span class="quotation-check-box">{!! $isBranch ? '&#10003;' : '&nbsp;' !!}</span>
                                    {{ __('Branch') }}
                                    @if ($isBranch && trim((string) ($quotation->branch_detail ?? '')) !== '')
                                        {{ $quotation->branch_detail }}
                                    @endif
                                </span>
                            </span>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</div>
