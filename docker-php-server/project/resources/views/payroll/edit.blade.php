@php
use Collective\Html\FormFacade as Form;
@endphp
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
{{ Form::model($payroll, ['route' => ['payroll.update', encrypt($payroll->id)], 'method' => 'PUT']) }}
<div class="modal-body payroll-slip-edit-form">
    <h6 class="fw-bold border-bottom pb-2 mb-3">{{ __('PAY SLIP') }}</h6>
    <div class="row g-3 mb-3">
        <div class="form-group col-md-6">
            {{ Form::label('guard_id', __('Guard'), ['class' => 'form-label']) }}
            {!! Form::select('guard_id', $guard, old('guard_id', $payroll->guard_id), [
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
        {{-- รายได้ --}}
        <div class="col-lg-4">
            <div class="border rounded p-2 h-100 bg-light bg-opacity-25">
                <h6 class="fw-semibold text-center mb-2 py-1 border-bottom">{{ __('Income') }}</h6>
                <div class="form-group mb-2">
                    {{ Form::label('slip_position_allowance', __('Position / admin allowance'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_position_allowance', old('slip_position_allowance', $payroll->slip_position_allowance ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_holiday_pay', __('Holiday pay'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_holiday_pay', old('slip_holiday_pay', $payroll->slip_holiday_pay ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                    @if (!empty($holidayPayHint) && (int) ($holidayPayHint['days'] ?? 0) > 0)
                        <p class="small text-muted mb-0 mt-1">ทำงาน {{ (int) $holidayPayHint['days'] }} วันหยุด (แนะนำ ฿{{ number_format((float) $holidayPayHint['amount'], 2) }})</p>
                    @endif
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_night_shift_allowance', __('Night shift allowance'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_night_shift_allowance', old('slip_night_shift_allowance', $payroll->slip_night_shift_allowance ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_diligence_allowance', __('Diligence allowance'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_diligence_allowance', old('slip_diligence_allowance', $payroll->slip_diligence_allowance ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_travel_allowance', __('Travel allowance'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_travel_allowance', old('slip_travel_allowance', $payroll->slip_travel_allowance ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_welfare', __('Welfare allowance'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_welfare', old('slip_welfare', $payroll->slip_welfare ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_bonus', __('Bonus'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_bonus', old('slip_bonus', $payroll->slip_bonus ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <label class="form-label small mb-1">{{ __('Extra income lines') }}</label>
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

        {{-- รายการหัก --}}
        <div class="col-lg-4">
            <div class="border rounded p-2 h-100 bg-light bg-opacity-25">
                <h6 class="fw-semibold text-center mb-2 py-1 border-bottom">{{ __('Deductions') }}</h6>
                <div class="form-group mb-2">
                    {{ Form::label('slip_late_fine_deduction', __('Late fine deduction'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_late_fine_deduction', old('slip_late_fine_deduction', $slipLateFineValue ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                    @if (isset($lateFineFromAttendance))
                        <p class="small text-muted mb-0 mt-1">{{ __('From attendance') }}: {{ number_format((float) $lateFineFromAttendance, 2) }}</p>
                    @endif
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_early_checkout_fine_deduction', __('Early checkout fine deduction'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_early_checkout_fine_deduction', old('slip_early_checkout_fine_deduction', $slipEarlyCheckoutFineValue ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                    @if (isset($earlyCheckoutFineFromAttendance))
                        <p class="small text-muted mb-0 mt-1">{{ __('From attendance') }}: {{ number_format((float) $earlyCheckoutFineFromAttendance, 2) }}</p>
                    @endif
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_absence_deduction', __('Absence deduction'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_absence_deduction', old('slip_absence_deduction', $payroll->slip_absence_deduction ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_housing_deduction', __('Housing deduction'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_housing_deduction', old('slip_housing_deduction', $payroll->slip_housing_deduction ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_loan_deduction', __('Loan deduction'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_loan_deduction', old('slip_loan_deduction', $payroll->slip_loan_deduction ?? 0), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <p class="small text-muted mb-2">{{ __('Withholding tax, social security (5%), and payroll withdrawals are calculated automatically. You can adjust the late fine and early checkout fine amounts above.') }}</p>
                <label class="form-label small mb-1">{{ __('Extra deduction lines') }}</label>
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

        {{-- สะสม / สรุป --}}
        <div class="col-lg-4">
            <div class="border rounded p-2 h-100 bg-light bg-opacity-25">
                <h6 class="fw-semibold text-center mb-2 py-1 border-bottom">{{ __('YTD & summary (display)') }}</h6>
                <p class="small text-muted mb-2">{{ __('YTD and tax figures refresh when you open or save this form.') }}</p>
                @php
                    $disp = $editDisplay ?? [];
                    $fmtReadonly = static function (float $amount): string {
                        return abs($amount) < 0.00001 ? '—' : priceFormat(number_format($amount, 2));
                    };
                @endphp
                <div class="form-group mb-2">
                    {{ Form::label('ytd_income_readonly', __('Accumulated income'), ['class' => 'form-label small mb-0']) }}
                    <input type="text" id="ytd_income_readonly" class="form-control form-control-sm" readonly
                        value="{{ $fmtReadonly((float) ($disp['ytd_income'] ?? 0)) }}">
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('period_wht_readonly', __('Withholding tax (this period)'), ['class' => 'form-label small mb-0']) }}
                    <input type="text" id="period_wht_readonly" class="form-control form-control-sm" readonly
                        value="{{ $fmtReadonly((float) ($disp['period_withholding_tax'] ?? 0)) }}">
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('period_ss_readonly', __('Social security (this period)'), ['class' => 'form-label small mb-0']) }}
                    <input type="text" id="period_ss_readonly" class="form-control form-control-sm" readonly
                        value="{{ $fmtReadonly((float) ($disp['period_social_security'] ?? 0)) }}">
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('ytd_tax_readonly', __('Accumulated tax'), ['class' => 'form-label small mb-0']) }}
                    <input type="text" id="ytd_tax_readonly" class="form-control form-control-sm" readonly
                        value="{{ $fmtReadonly((float) ($disp['ytd_tax'] ?? 0)) }}">
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('ytd_ss_readonly', __('Accumulated social security'), ['class' => 'form-label small mb-0']) }}
                    <input type="text" id="ytd_ss_readonly" class="form-control form-control-sm" readonly
                        value="{{ $fmtReadonly((float) ($disp['ytd_social_security'] ?? 0)) }}">
                </div>
                <div class="form-group mb-2">
                    {{ Form::label('slip_ytd_provident_fund', __('Accumulated provident fund'), ['class' => 'form-label small mb-0']) }}
                    {{ Form::number('slip_ytd_provident_fund', old('slip_ytd_provident_fund', $payroll->slip_ytd_provident_fund), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => '0']) }}
                </div>
                <p class="text-muted small mb-1">{{ __('Net salary, withholding tax, and YTD totals are recalculated when you save.') }}</p>
                <p class="fw-semibold mb-0">{{ __('Current net salary') }}: {{ priceFormat(number_format((float) $payroll->salary, 2)) }}</p>
            </div>
        </div>
    </div>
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
