@php
    $c = $contract;
    $contractItems = $c->items ?? collect();
@endphp
<div class="mb-4">
    <div class="table-responsive">
    <table style="width: calc(100% - 2.5cm); margin-left: 2.5cm; border: none; border-collapse: collapse;">
        <tbody>
            @foreach ($contractItems as $item)
            <tr>
                <td style="padding-bottom: 5px; white-space: nowrap;">{{ $item->position }} {{ $item->total_count }} {{ __('นาย', [], 'thai') }}</td>
                <td style="padding-bottom: 5px; white-space: nowrap; padding-left: 30px;">{{ __('ค่าบริการ', [], 'thai') }}</td>
                <td class="text-end" style="padding-bottom: 5px; padding-right: 20px; width: 140px;">{{ number_format($item->price_per_month, 2) }}</td>
                <td class="text-start" style="padding-bottom: 5px; width: 100px;">{{ __('บาท/เดือน', [], 'thai') }}</td>
            </tr>
            @endforeach
            @if ((float) $c->discount_amount > 0)
            <tr>
                <td style="padding-bottom: 5px; white-space: nowrap;">{{ __('ค่าบริการก่อนส่วนลด', [], 'thai') }}</td>
                <td></td>
                <td class="text-end" style="padding-bottom: 5px; padding-right: 20px;">{{ number_format((float) $c->subtotal_before_discount, 2) }}</td>
                <td class="text-start" style="padding-bottom: 5px;">{{ __('บาท/เดือน', [], 'thai') }}</td>
            </tr>
            <tr>
                <td style="padding-bottom: 5px; white-space: nowrap;">{{ __('ส่วนลด', [], 'thai') }}</td>
                <td></td>
                <td class="text-end" style="padding-bottom: 5px; padding-right: 20px;">-{{ number_format((float) $c->discount_amount, 2) }}</td>
                <td class="text-start" style="padding-bottom: 5px;">{{ __('บาท/เดือน', [], 'thai') }}</td>
            </tr>
            @endif
            <tr>
                <td style="padding-bottom: 5px; white-space: nowrap;">{{ __('รวมค่าบริการรักษาความปลอดภัย', [], 'thai') }}</td>
                <td style="padding-bottom: 5px; white-space: nowrap; padding-left: 30px;">{{ __('ค่าบริการ', [], 'thai') }}</td>
                <td class="text-end" style="padding-bottom: 5px; padding-right: 20px;">{{ number_format($c->subtotal_amount, 2) }}</td>
                <td class="text-start" style="padding-bottom: 5px;">{{ __('บาท/เดือน', [], 'thai') }}</td>
            </tr>
            <tr>
                <td style="padding-bottom: 5px; white-space: nowrap;"></td>
                <td style="padding-bottom: 5px; white-space: nowrap; padding-left: 30px;">{{ __('ภาษีมูลค่าเพิ่ม', [], 'thai') }}</td>
                <td class="text-end" style="padding-bottom: 5px; padding-right: 20px;">{{ number_format($c->vat_amount, 2) }}</td>
                <td class="text-start" style="padding-bottom: 5px;">{{ __('บาท/เดือน', [], 'thai') }}</td>
            </tr>
            <tr>
                <td style="padding-bottom: 5px; white-space: nowrap;">{{ __('รวมค่าบริการรักษาความปลอดภัยทั้งสิ้น', [], 'thai') }}</td>
                <td style="padding-bottom: 5px; white-space: nowrap; padding-left: 30px;"></td>
                <td class="text-end" style="padding-bottom: 5px; padding-right: 20px;">{{ number_format($c->total_amount, 2) }}</td>
                <td class="text-start" style="padding-bottom: 5px;">{{ __('บาท/เดือน', [], 'thai') }}</td>
            </tr>
            @if($c->total_amount_thai)
            <tr>
                <td colspan="4" style="padding-bottom: 5px; white-space: nowrap;">({{ $c->total_amount_thai }})</td>
            </tr>
            @endif
        </tbody>
    </table>
    </div>
</div>
