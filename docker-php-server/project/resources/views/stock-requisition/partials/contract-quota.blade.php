{{-- จำนวนอุปกรณ์หน้างานตามสัญญา เบิกแล้ว และคงเหลือ --}}
@if (!empty($quota))
    <div class="table-responsive mb-3">
        <table class="table table-sm table-bordered mb-0 contract-quota-table">
            <thead class="table-light">
                <tr>
                    <th>{{ __('อุปกรณ์ตามสัญญา') }}</th>
                    <th class="text-end">{{ __('ตามสัญญา') }}</th>
                    <th class="text-end">{{ __('เบิกแล้ว') }}</th>
                    <th class="text-end">{{ __('คงเหลือ') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($quota as $line)
                    <tr>
                        <td>{{ $line['item_name'] }}</td>
                        <td class="text-end wh-num">{{ number_format($line['contracted_qty']) }} {{ $line['unit'] }}</td>
                        <td class="text-end wh-num">{{ number_format($line['requisitioned_qty']) }}</td>
                        <td class="text-end wh-num">{{ number_format($line['remaining_qty']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
