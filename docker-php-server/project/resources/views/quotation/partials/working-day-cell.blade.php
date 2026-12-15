@php
    $options = $workingDayOptions ?? quotationWorkingDayOptions();
    $value = $value ?? 'จันทร์ - อาทิตย์';
    $isOther = !isset($options[$value]);
@endphp
<td>
    <div class="wd-cell">
        <select class="form-control form-control-sm working-day-select" data-target="day">
            @foreach($options as $optVal => $optLabel)
                <option value="{{ $optVal }}" {{ ($optVal !== '__other__' && $optVal === $value) ? 'selected' : '' }}{{ ($optVal === '__other__' && $isOther) ? 'selected' : '' }}>{{ $optLabel }}</option>
            @endforeach
        </select>
        <input type="text" class="form-control form-control-sm working-day-custom mt-1" style="display:{{ $isOther ? 'block' : 'none' }}" placeholder="{{ __('Enter other') }}" value="{{ $isOther ? $value : '' }}">
        <input type="hidden" name="working_day[]" class="working-day-value" value="{{ $value }}">
    </div>
</td>
