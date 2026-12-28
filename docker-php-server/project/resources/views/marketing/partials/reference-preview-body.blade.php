<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach ($pills as [$label, $class])
        <span class="mkt-pill {{ $class }}">{{ $label }}</span>
    @endforeach
</div>
<div class="row g-3">
    @foreach ($fields as $label => $value)
        <div class="col-md-6">
            <div class="mkt-kv-label">{{ $label }}</div>
            <div class="mkt-kv-value">{{ ($value === null || $value === '') ? '-' : $value }}</div>
        </div>
    @endforeach
</div>
@if (!empty($items) && $items->isNotEmpty())
    <div class="table-responsive mt-3">
        <table class="table table-bordered align-middle mb-0 mkt-table-compact">
            <thead class="table-light">
                <tr>
                    <th>{{ __('ตำแหน่ง') }}</th>
                    <th class="text-center">{{ __('กะกลางวัน') }}</th>
                    <th class="text-center">{{ __('กะกลางคืน') }}</th>
                    <th class="text-center">{{ __('รวม (นาย)') }}</th>
                    <th class="text-end">{{ __('รวมต่อเดือน') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $item->position ?: '-' }}</td>
                        <td class="text-center">{{ $item->day_shift_count }}</td>
                        <td class="text-center">{{ $item->night_shift_count }}</td>
                        <td class="text-center fw-bold">{{ $item->total_count }}</td>
                        <td class="text-end">{{ number_format((float) $item->price_per_month, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
