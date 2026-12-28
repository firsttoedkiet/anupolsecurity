@php
    /** @var \App\Models\WebsiteQuoteRequest|null $quoteRequest */
    $q = $quoteRequest ?? null;
    $placeTypes = \App\Models\WebsiteQuoteRequest::PLACE_TYPES;
    $presetPlaceTypes = array_diff_key($placeTypes, ['อื่นๆ' => '']);
    $rawPlaceType = (string) old('place_type', $q?->place_type ?? '');
    $isOtherPlaceType = $rawPlaceType === 'อื่นๆ' || ($rawPlaceType !== '' && !array_key_exists($rawPlaceType, $presetPlaceTypes));
    $selectedPlaceType = $isOtherPlaceType ? 'อื่นๆ' : $rawPlaceType;
    $otherPlaceTypeVal = (string) old('place_type_other', ($isOtherPlaceType && $rawPlaceType !== 'อื่นๆ') ? $rawPlaceType : '');
@endphp
<div class="row">
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('หัวข้อ') }} <span class="text-danger">*</span></label>
        {{ Form::text('subject', old('subject', $q?->subject), ['class' => 'form-control' . ($errors->has('subject') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 255]) }}
        @error('subject')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('ชื่อ-นามสกุล') }} <span class="text-danger">*</span></label>
        {{ Form::text('name', old('name', $q?->name), ['class' => 'form-control' . ($errors->has('name') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 200]) }}
        @error('name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('ชื่อหน่วยงาน') }} <span class="text-danger">*</span></label>
        {{ Form::text('company_name', old('company_name', $q?->company_name), ['class' => 'form-control' . ($errors->has('company_name') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 200]) }}
        @error('company_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('เบอร์โทรศัพท์') }} <span class="text-danger">*</span></label>
        {{ Form::text('phone', old('phone', $q?->phone), ['class' => 'form-control' . ($errors->has('phone') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 50]) }}
        @error('phone')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label" for="place_type">{{ __('ประเภทสถานที่') }} <span class="text-danger">*</span></label>
        <select name="place_type" id="place_type"
            class="form-control basic-select{{ $errors->has('place_type') ? ' is-invalid' : '' }}" required>
            <option value="">{{ __('เลือกประเภทสถานที่') }}</option>
            @foreach ($placeTypes as $value => $label)
                <option value="{{ $value }}" {{ (string) $selectedPlaceType === (string) $value ? 'selected' : '' }}>
                    {{ __($label) }}
                </option>
            @endforeach
        </select>
        @error('place_type')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
        <div id="place_type_other_wrap" class="mt-2{{ $isOtherPlaceType ? '' : ' d-none' }}">
            <input type="text" name="place_type_other" id="place_type_other"
                class="form-control{{ $errors->has('place_type_other') ? ' is-invalid' : '' }}"
                value="{{ $otherPlaceTypeVal }}" maxlength="120"
                placeholder="{{ __('ระบุประเภทสถานที่อื่นๆ') }}"
                {{ $isOtherPlaceType ? 'required' : 'disabled' }}>
            @error('place_type_other')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('IP (ถ้ามี)') }}</label>
        {{ Form::text('ip_address', old('ip_address', $q?->ip_address), ['class' => 'form-control' . ($errors->has('ip_address') ? ' is-invalid' : ''), 'maxlength' => 45]) }}
        @error('ip_address')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('รายละเอียดเพิ่มเติม') }}</label>
        {{ Form::textarea('message', old('message', $q?->message), ['class' => 'form-control' . ($errors->has('message') ? ' is-invalid' : ''), 'rows' => 5]) }}
        @error('message')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>
<script>
    (function () {
        function syncPlaceTypeOther() {
            var sel = document.getElementById('place_type');
            var wrap = document.getElementById('place_type_other_wrap');
            var inp = document.getElementById('place_type_other');
            if (!sel || !wrap || !inp) return;
            var isOther = sel.value === 'อื่นๆ';
            wrap.classList.toggle('d-none', !isOther);
            inp.disabled = !isOther;
            inp.required = isOther;
            if (isOther && document.activeElement !== inp) {
                setTimeout(function () { inp.focus(); }, 50);
            }
        }
        document.addEventListener('DOMContentLoaded', function () {
            var sel = document.getElementById('place_type');
            if (!sel) return;
            sel.addEventListener('change', syncPlaceTypeOther);
            if (window.jQuery) {
                window.jQuery(sel).on('change select2:select', syncPlaceTypeOther);
            }
        });
    })();
</script>
