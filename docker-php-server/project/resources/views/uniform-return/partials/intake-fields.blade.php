<div class="col-sm-6">
    <label for="{{ $prefix }}_counted_qty" class="form-label">{{ __('จำนวนที่นับได้จริง') }} <span class="text-danger">*</span></label>
    <input type="number" class="form-control wh-num" id="{{ $prefix }}_counted_qty" name="counted_qty" min="0" value="{{ old('counted_qty') }}" required>
    <div class="form-text">{{ __('อนุมัติไว้') }} {{ $uniformReturn->quantity }} {{ __('ชิ้น') }}</div>
</div>
<div class="col-sm-6">
    <label for="{{ $prefix }}_condition" class="form-label">{{ __('สภาพที่ตรวจพบ') }} <span class="text-danger">*</span></label>
    <select class="form-select" id="{{ $prefix }}_condition" name="intake_condition" required>
        <option value="">{{ __('Select') }}</option>
        @foreach (\App\Models\UniformReturn::$intakeConditions as $key => $label)
            <option value="{{ $key }}" @selected(old('intake_condition') === $key)>{{ __($label) }}</option>
        @endforeach
    </select>
</div>
