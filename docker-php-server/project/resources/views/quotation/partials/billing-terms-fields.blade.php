{{-- เงื่อนไขวางบิลและช่วงจัดงาน ส่งต่อไปสัญญา ใบวางบิล และรายงานรายปีโดยไม่ต้องกรอกซ้ำ --}}
@php
    $terms = $terms ?? [];
    $term = fn (string $field) => old($field, $terms[$field] ?? null);
    $termDate = function (string $field) use ($term) {
        $value = $term($field);

        return $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
    };
@endphp
<div class="card">
    <div class="card-header"><h5 class="mb-0">{{ __('การวางบิลและช่วงจัดงาน') }}</h5></div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="billing_cycle">{{ __('รอบการวางบิล') }}</label>
                <select name="billing_cycle" id="billing_cycle" class="form-control">
                    <option value="">{{ __('ไม่ระบุ') }}</option>
                    @foreach (\App\Support\BillingCycleCatalog::options() as $key => $label)
                        <option value="{{ $key }}" @selected($term('billing_cycle') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="billing_day">{{ __('วันที่วางบิลของเดือน') }}</label>
                <input type="number" min="1" max="31" name="billing_day" id="billing_day" class="form-control" value="{{ $term('billing_day') }}" placeholder="1–31">
            </div>
            <div class="col-md-5">
                <label class="form-label" for="billing_condition">{{ __('เงื่อนไขการวางบิล / เครดิต') }}</label>
                <input type="text" maxlength="255" name="billing_condition" id="billing_condition" class="form-control" value="{{ $term('billing_condition') }}" placeholder="{{ __('เช่น เครดิต 30 วัน') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="event_start_date">{{ __('วันเริ่มจัดงาน (ถ้ามี)') }}</label>
                <input type="date" name="event_start_date" id="event_start_date" class="form-control" value="{{ $termDate('event_start_date') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="event_end_date">{{ __('วันสิ้นสุดงาน') }}</label>
                <input type="date" name="event_end_date" id="event_end_date" class="form-control" value="{{ $termDate('event_end_date') }}">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check mb-2">
                    <input type="hidden" name="is_annual_event" value="0">
                    <input type="checkbox" class="form-check-input" id="is_annual_event" name="is_annual_event" value="1" @checked((bool) $term('is_annual_event'))>
                    <label class="form-check-label" for="is_annual_event">{{ __('เป็นงานประจำปี ให้เตือนติดตามลูกค้าปีถัดไป') }}</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label" for="operational_notes">{{ __('หมายเหตุการปฏิบัติงาน (ภายใน)') }}</label>
                <textarea name="operational_notes" id="operational_notes" rows="2" maxlength="3000" class="form-control" placeholder="{{ __('ส่งต่อไปสัญญาและฝ่ายปฏิบัติการ ไม่แสดงบนใบเสนอราคา') }}">{{ $term('operational_notes') }}</textarea>
            </div>
        </div>
    </div>
</div>
