@php $conditionStyles = ['new' => ['คลังมือหนึ่ง', 'primary'], 'second_hand' => ['คลังมือสอง', 'warning']]; @endphp
<div class="row g-2 mb-3">
    @foreach ($conditionStyles as $conditionKey => [$conditionTitle, $conditionColor])
        <div class="col-12 col-md-6">
            <div class="border border-{{ $conditionColor }} rounded-3 p-3 bg-white h-100">
                <div class="text-muted small">{{ __($conditionTitle) }}</div>
                <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2">
                    <span class="fs-5 fw-semibold wh-num">{{ number_format($conditionTotals[$conditionKey]['quantity']) }} {{ __('ชิ้น') }}</span>
                    @if ($canViewCost ?? false)
                        <span class="wh-num">{{ __('มูลค่า') }} {{ priceFormat(formatDecimalDisplay($conditionTotals[$conditionKey]['value'])) }}</span>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>
