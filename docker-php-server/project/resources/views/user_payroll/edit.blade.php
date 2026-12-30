@php
    $earnRows = old('slip_extra_earnings');
    if (!is_array($earnRows)) {
        $earnRows = $slipExtraEarnings;
    }
    if ($earnRows === []) {
        $earnRows = [['label' => '', 'amount' => '']];
    }
    $dedRows = old('slip_extra_deductions');
    if (!is_array($dedRows)) {
        $dedRows = $slipExtraDeductions;
    }
    if ($dedRows === []) {
        $dedRows = [['label' => '', 'amount' => '']];
    }
    $earnIndexStart = count($earnRows);
    $dedIndexStart = count($dedRows);
@endphp
{{ Form::model($payroll, ['route' => ['user-payroll.update', encrypt($payroll->id)], 'method' => 'PUT']) }}
<div class="modal-body payroll-slip-edit-form">
    <p class="small text-muted mb-3">{{ __('If this slip was generated with patrol visits, changing dates may not match linked patrol records; delete and regenerate if needed.') }}</p>
    <h6 class="fw-bold border-bottom pb-2 mb-3">{{ __('PAY SLIP') }}</h6>
    <div class="row g-3 mb-3">
        <div class="form-group col-md-6">
            {{ Form::label('user_id', __('User'), ['class' => 'form-label']) }}
            {!! Form::select('user_id', $staff, old('user_id', $payroll->guard_id), [
                'class' => 'form-control hidesearch',
                'required' => 'required',
            ]) !!}
        </div>
        <div class="form-group col-md-3">
            {{ Form::label('start_date', __('Start Date'), ['class' => 'form-label']) }}
            {{ Form::date('start_date', old('start_date', $payroll->start_date), ['class' => 'form-control', 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-3">
            {{ Form::label('end_date', __('End Date'), ['class' => 'form-label']) }}
            {{ Form::date('end_date', old('end_date', $payroll->end_date), ['class' => 'form-control', 'required' => 'required']) }}
        </div>
        <div class="form-group col-md-6">
            {{ Form::label('status', __('Status'), ['class' => 'form-label']) }}
            {!! Form::select('status', ['Paid' => __('Paid'), 'Unpaid' => __('Unpaid')], old('status', $payroll->status), [
                'class' => 'form-control hidesearch',
                'required' => 'required',
            ]) !!}
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="border rounded p-2 h-100 bg-light bg-opacity-25">
                <h6 class="fw-semibold text-center mb-2 py-1 border-bottom">รายได้</h6>
                <div class="form-group mb-2">
                    {{ Form::label('slip_bonus', 'ค่าตอบแทน', ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_bonus', old('slip_bonus', $payroll->slip_bonus ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_position_allowance', 'ค่าตำแหน่ง', ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_position_allowance', old('slip_position_allowance', $payroll->slip_position_allowance ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_welfare', 'ค่าบริการ', ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_welfare', old('slip_welfare', $payroll->slip_welfare ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_holiday_pay', 'ค่าประสบการณ์', ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_holiday_pay', old('slip_holiday_pay', $payroll->slip_holiday_pay ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                    @if (!empty($holidayPayHint) && (int) ($holidayPayHint['days'] ?? 0) > 0)
                        <p class="small text-muted mb-0 mt-1">ทำงาน {{ (int) $holidayPayHint['days'] }} วันหยุด (แนะนำ ฿{{ number_format((float) $holidayPayHint['amount'], 2) }})</p>
                    @endif
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_travel_allowance', 'ค่าน้ำมัน', ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_travel_allowance', old('slip_travel_allowance', $payroll->slip_travel_allowance ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_night_shift_allowance', 'ค่าโทรศัพท์', ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_night_shift_allowance', old('slip_night_shift_allowance', $payroll->slip_night_shift_allowance ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_diligence_allowance', 'เบี้ยขยัน', ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_diligence_allowance', old('slip_diligence_allowance', $payroll->slip_diligence_allowance ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <label class="form-label small mb-1">รายได้อื่น (ระบุเอง)</label>
                <div id="slip-extra-earnings">
                    @foreach ($earnRows as $idx => $erow)
                        <div class="row g-1 mb-1 align-items-end slip-earn-row">
                            <div class="col-7">
                                <input type="text" name="slip_extra_earnings[{{ $idx }}][label]" class="form-control form-control-sm"
                                    value="{{ $erow['label'] ?? '' }}" placeholder="{{ __('Description') }}">
                            </div>
                            <div class="col-4">
                                <input data-money-input type="number" step="0.01" min="0" name="slip_extra_earnings[{{ $idx }}][amount]" class="form-control form-control-sm"
                                    value="{{ $erow['amount'] ?? '' }}" placeholder="{{ __('Amount') }}">
                            </div>
                            <div class="col-1">
                                <button type="button" class="btn btn-sm btn-outline-danger w-100 slip-remove-earn py-0" title="{{ __('Remove') }}">&times;</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-1" id="add-slip-earning">{{ __('Add row') }}</button>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="border rounded p-2 h-100 bg-light bg-opacity-25">
                <h6 class="fw-semibold text-center mb-2 py-1 border-bottom">รายการหัก</h6>
                <div class="form-group mb-2">
                    {{ Form::label('slip_housing_deduction', 'หักเงินค่าบ้านพัก', ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_housing_deduction', old('slip_housing_deduction', $payroll->slip_housing_deduction ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_loan_deduction', 'หักเงินกู้', ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_loan_deduction', old('slip_loan_deduction', $payroll->slip_loan_deduction ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <p class="small text-muted mb-2">{{ __('Withholding tax, social security (5%), and payroll withdrawals are calculated from system records when you save.') }}</p>
                <label class="form-label small mb-1">รายการหักอื่น (ระบุเอง)</label>
                <div id="slip-extra-deductions">
                    @foreach ($dedRows as $idx => $drow)
                        <div class="row g-1 mb-1 align-items-end slip-ded-row">
                            <div class="col-7">
                                <input type="text" name="slip_extra_deductions[{{ $idx }}][label]" class="form-control form-control-sm"
                                    value="{{ $drow['label'] ?? '' }}" placeholder="{{ __('Description') }}">
                            </div>
                            <div class="col-4">
                                <input data-money-input type="number" step="0.01" min="0" name="slip_extra_deductions[{{ $idx }}][amount]" class="form-control form-control-sm"
                                    value="{{ $drow['amount'] ?? '' }}" placeholder="{{ __('Amount') }}">
                            </div>
                            <div class="col-1">
                                <button type="button" class="btn btn-sm btn-outline-danger w-100 slip-remove-ded py-0" title="{{ __('Remove') }}">&times;</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-1" id="add-slip-deduction">{{ __('Add row') }}</button>
            </div>
        </div>
    </div>

    <p class="text-muted small mt-3 mb-0">{{ __('Net salary is recalculated from attendance, slip lines, and system deductions when you save.') }}</p>
    <p class="fw-semibold mb-0">{{ __('Current net salary') }}: {{ priceFormat(number_format((float) $payroll->salary, 2)) }}</p>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>
{{ Form::close() }}

<script>
(function () {
    var earnIdx = {{ (int) $earnIndexStart }};
    var dedIdx = {{ (int) $dedIndexStart }};
    $('#add-slip-earning').on('click', function () {
        var row = '<div class="row g-1 mb-1 align-items-end slip-earn-row">' +
            '<div class="col-7"><input type="text" name="slip_extra_earnings[' + earnIdx + '][label]" class="form-control form-control-sm" placeholder="{{ e(__('Description')) }}"></div>' +
            '<div class="col-4"><input data-money-input type="number" step="0.01" min="0" name="slip_extra_earnings[' + earnIdx + '][amount]" class="form-control form-control-sm" placeholder="{{ e(__('Amount')) }}"></div>' +
            '<div class="col-1"><button type="button" class="btn btn-sm btn-outline-danger w-100 slip-remove-earn py-0" title="{{ e(__('Remove')) }}">&times;</button></div>' +
            '</div>';
        $('#slip-extra-earnings').append(row);
        earnIdx++;
    });
    $('#add-slip-deduction').on('click', function () {
        var row = '<div class="row g-1 mb-1 align-items-end slip-ded-row">' +
            '<div class="col-7"><input type="text" name="slip_extra_deductions[' + dedIdx + '][label]" class="form-control form-control-sm" placeholder="{{ e(__('Description')) }}"></div>' +
            '<div class="col-4"><input data-money-input type="number" step="0.01" min="0" name="slip_extra_deductions[' + dedIdx + '][amount]" class="form-control form-control-sm" placeholder="{{ e(__('Amount')) }}"></div>' +
            '<div class="col-1"><button type="button" class="btn btn-sm btn-outline-danger w-100 slip-remove-ded py-0" title="{{ e(__('Remove')) }}">&times;</button></div>' +
            '</div>';
        $('#slip-extra-deductions').append(row);
        dedIdx++;
    });
    $(document).on('click', '.slip-remove-earn', function () {
        var $wrap = $('#slip-extra-earnings');
        if ($wrap.find('.slip-earn-row').length > 1) {
            $(this).closest('.slip-earn-row').remove();
        }
    });
    $(document).on('click', '.slip-remove-ded', function () {
        var $wrap = $('#slip-extra-deductions');
        if ($wrap.find('.slip-ded-row').length > 1) {
            $(this).closest('.slip-ded-row').remove();
        }
    });
})();
</script>
