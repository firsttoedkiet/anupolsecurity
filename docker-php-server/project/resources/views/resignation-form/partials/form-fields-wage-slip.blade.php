@php
    use App\Models\ResignationForm;
    $formId = $formId ?? null;
    $compact = $compact ?? false;
    $normalizeTimeForPicker = static function (?string $v): string {
        if ($v === null || $v === '') {
            return '';
        }
        $v = trim(preg_replace('/\s+/u', ' ', $v));
        if (preg_match('/^(\d{1,2}):(\d{2})/', $v, $m)) {
            return sprintf('%02d:%02d', min(23, max(0, (int) $m[1])), min(59, max(0, (int) $m[2])));
        }

        return '';
    };
    $timeRaw = old('final_wage_appointment_time', $form->final_wage_appointment_time ?? '');
    $timeForPicker = $normalizeTimeForPicker(is_string($timeRaw) ? $timeRaw : '');
    $wageComplianceOpts = ['' => __('ไม่ระบุ')] + ResignationForm::$wageSlipComplianceOptions;
    $fa = static function (array $attrs) use ($formId): array {
        if ($formId !== null && $formId !== '') {
            $attrs['form'] = $formId;
        }

        return $attrs;
    };
    $labelClass = $compact ? 'form-label small' : 'form-label';
    $controlClass = ($formId !== null && $formId !== '') ? 'form-control form-control-sm' : 'form-control';
    $selectClass = ($formId !== null && $formId !== '') ? 'form-select form-select-sm' : 'form-control form-select';
@endphp
<div class="col-12">
    <hr class="my-3">
    <h6 class="mb-3 text-muted {{ $compact ? 'small' : '' }}">{{ __('ใบนัดรับเงินค่าแรงงวดสุดท้าย (ไม่บังคับ)') }}</h6>
</div>
<div class="col-md-6 mb-3">
    <label class="{{ $labelClass }}">{{ __('นัดรับเงินงวดสุดท้าย — วันที่') }}</label>
    {{ Form::date('final_wage_appointment_date', old('final_wage_appointment_date', ($form->final_wage_appointment_date ?? null) ? $form->final_wage_appointment_date->format('Y-m-d') : ''), $fa(['class' => $controlClass])) }}
</div>
<div class="col-md-6 mb-3">
    <label class="{{ $labelClass }}" for="js-final-wage-appointment-time">{{ __('เวลา') }}</label>
    @php
        $timeAttrs = $fa([
            'class' => $controlClass.' js-wage-time-flatpickr',
            'id' => 'js-final-wage-appointment-time',
            'readonly' => true,
            'autocomplete' => 'off',
            'placeholder' => __('เลือกเวลา'),
            'maxlength' => 50,
        ]);
    @endphp
    {{ Form::text('final_wage_appointment_time', $timeForPicker, $timeAttrs) }}
</div>
<div class="col-md-12 mb-3">
    <label class="{{ $labelClass }}">{{ __('ในการลาออกครั้งนี้พนักงานลาออกโดย') }}</label>
    {{ Form::select('wage_slip_compliance', $wageComplianceOpts, old('wage_slip_compliance', $form->wage_slip_compliance ?? ''), $fa(['class' => $selectClass])) }}
</div>
<div class="col-md-12 mb-3">
    <label class="{{ $labelClass }}">{{ __('ชื่อผู้นัด (แสดงในใบนัด)') }}</label>
    {{ Form::text('appointment_officer_name', old('appointment_officer_name', $form->appointment_officer_name ?? ''), $fa(['class' => $controlClass, 'maxlength' => 255])) }}
</div>
<div class="col-md-12 mb-3">
    <label class="{{ $labelClass }}">{{ __('โทรศัพท์สอบถามฝ่ายการเงิน (แสดงในใบนัด)') }}</label>
    {{ Form::text('wage_slip_finance_inquiry_phone', old('wage_slip_finance_inquiry_phone', $form->wage_slip_finance_inquiry_phone ?? ''), $fa(['class' => $controlClass, 'maxlength' => 100, 'placeholder' => __('ว่างไว้จะใช้เบอร์ตั้งค่าเริ่มต้นของระบบ')])) }}
</div>

@once
@push('css-page')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush
@push('script-page')
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script>
$(function() {
    var $t = $('#js-final-wage-appointment-time');
    if (!$t.length || typeof flatpickr === 'undefined') {
        return;
    }
    flatpickr('#js-final-wage-appointment-time', {
        enableTime: true,
        noCalendar: true,
        dateFormat: 'H:i',
        time_24hr: true,
        allowInput: false,
        minuteIncrement: 1
    });
});
</script>
@endpush
@endonce
