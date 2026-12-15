@php
    $options = $workingHoursOptions ?? quotationWorkingHoursOptions();
    $value = $value ?? '07.00-19.00 น. และ 19.00-07.00 น.';
    $isOther = !isset($options[$value]);
@endphp
<td>
    <div class="wh-cell">
        <select class="form-control form-control-sm working-hours-select" data-target="hours">
            @foreach($options as $optVal => $optLabel)
                <option value="{{ $optVal }}" {{ ($optVal !== '__other__' && $optVal === $value) ? 'selected' : '' }}{{ ($optVal === '__other__' && $isOther) ? 'selected' : '' }}>{{ $optLabel }}</option>
            @endforeach
        </select>
        <input type="text" class="form-control form-control-sm working-hours-custom mt-1" style="display:{{ $isOther ? 'block' : 'none' }}" placeholder="{{ __('Enter other') }}" value="{{ $isOther ? $value : '' }}">
        <input type="hidden" name="working_hours[]" class="working-hours-value" value="{{ $value }}">
    </div>
</td>
