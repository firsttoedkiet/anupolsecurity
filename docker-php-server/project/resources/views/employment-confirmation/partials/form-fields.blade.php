@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-md-6">
        {{ Form::label('letter_issued_date', __('employment_confirmation letter issue date'), ['class' => 'form-label']) }}
        {{ Form::date('letter_issued_date', old('letter_issued_date', $employmentConfirmation->letter_issued_date?->format('Y-m-d')), ['class' => 'form-control'] + (!$errors->has('letter_issued_date') ? [] : ['aria-invalid' => 'true'])) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('work_start_date', __('employment_confirmation work start date'), ['class' => 'form-label']) }}
        {{ Form::date('work_start_date', old('work_start_date', $employmentConfirmation->work_start_date?->format('Y-m-d')), ['class' => 'form-control'] + (!$errors->has('work_start_date') ? [] : ['aria-invalid' => 'true'])) }}
    </div>
    <div class="col-12">
        {{ Form::label('agency_name', __('employment_confirmation agency'), ['class' => 'form-label']) }}
        {{ Form::text('agency_name', null, ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>

    <div class="col-12"><p class="fw-semibold mb-0 mt-2">{{ __('employment_confirmation contract details') }}</p></div>
    <div class="col-md-12">
        {{ Form::label('contract_party_name', __('employment_confirmation contract party'), ['class' => 'form-label']) }}
        {{ Form::text('contract_party_name', null, ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>
    <div class="col-12">
        {{ Form::label('contract_party_address', __('employment_confirmation contract address'), ['class' => 'form-label']) }}
        {{ Form::textarea('contract_party_address', null, ['class' => 'form-control', 'rows' => 3]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('contract_party_phone', __('employment_confirmation phone'), ['class' => 'form-label']) }}
        {{ Form::text('contract_party_phone', null, ['class' => 'form-control', 'maxlength' => 100]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('contract_party_fax', __('employment_confirmation fax'), ['class' => 'form-label']) }}
        {{ Form::text('contract_party_fax', null, ['class' => 'form-control', 'maxlength' => 100]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('contract_signatory_name', __('employment_confirmation signatory name'), ['class' => 'form-label']) }}
        {{ Form::text('contract_signatory_name', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('employer_representative_name', __('employment_confirmation employer rep'), ['class' => 'form-label']) }}
        {{ Form::text('employer_representative_name', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>

    <div class="col-12"><p class="fw-semibold mb-0 mt-2">{{ __('employment_confirmation billing block') }}</p></div>
    <div class="col-md-4">
        {{ Form::label('billing_submit_detail', __('employment_confirmation billing when'), ['class' => 'form-label']) }}
        {{ Form::text('billing_submit_detail', null, ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>
    <div class="col-md-4">
        {{ Form::label('billing_place', __('employment_confirmation billing place'), ['class' => 'form-label']) }}
        {{ Form::text('billing_place', null, ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>
    <div class="col-md-4">
        {{ Form::label('billing_contact', __('employment_confirmation billing contact'), ['class' => 'form-label']) }}
        {{ Form::text('billing_contact', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-4">
        {{ Form::label('cheque_collect_detail', __('employment_confirmation cheque when'), ['class' => 'form-label']) }}
        {{ Form::text('cheque_collect_detail', null, ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>
    <div class="col-md-4">
        {{ Form::label('cheque_collect_place', __('employment_confirmation cheque place'), ['class' => 'form-label']) }}
        {{ Form::text('cheque_collect_place', null, ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>
    <div class="col-md-4">
        {{ Form::label('cheque_collect_contact', __('employment_confirmation cheque contact'), ['class' => 'form-label']) }}
        {{ Form::text('cheque_collect_contact', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-4">
        {{ Form::label('credit_days', __('employment_confirmation credit days'), ['class' => 'form-label']) }}
        {{ Form::number('credit_days', old('credit_days', $employmentConfirmation->credit_days), ['class' => 'form-control', 'min' => 0, 'max' => 366]) }}
    </div>

    <div class="col-12"><p class="fw-semibold mb-0 mt-2">{{ __('employment_confirmation manpower heading') }}</p></div>
    <div class="col-md-6">
        {{ Form::label('manpower_guards', __('employment_confirmation manpower guard'), ['class' => 'form-label']) }}
        {{ Form::number('manpower_guards', null, ['class' => 'form-control', 'min' => 0]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('manpower_team_leaders', __('employment_confirmation manpower leader'), ['class' => 'form-label']) }}
        {{ Form::number('manpower_team_leaders', null, ['class' => 'form-control', 'min' => 0]) }}
    </div>

    <div class="col-12"><p class="fw-semibold mb-0 mt-2">{{ __('employment_confirmation rates heading') }}</p></div>
    <div class="col-md-6">
        {{ Form::label('rate_guard_baht_month', __('employment_confirmation rate guard'), ['class' => 'form-label']) }}
        {{ Form::number('rate_guard_baht_month', null, ['class' => 'form-control', 'min' => 0, 'step' => '0.01']) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('rate_leader_baht_month', __('employment_confirmation rate leader'), ['class' => 'form-label']) }}
        {{ Form::number('rate_leader_baht_month', null, ['class' => 'form-control', 'min' => 0, 'step' => '0.01']) }}
    </div>

    <div class="col-12">
        {{ Form::label('agency_nature', __('employment_confirmation agency nature'), ['class' => 'form-label']) }}
        {{ Form::textarea('agency_nature', null, ['class' => 'form-control', 'rows' => 3]) }}
    </div>
    <div class="col-12">
        {{ Form::label('duties_summary', __('employment_confirmation duties'), ['class' => 'form-label']) }}
        {{ Form::textarea('duties_summary', null, ['class' => 'form-control', 'rows' => 4]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('contractor_print_name', __('employment_confirmation contractor print name'), ['class' => 'form-label']) }}
        {{ Form::text('contractor_print_name', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('employer_print_name', __('employment_confirmation employer print name'), ['class' => 'form-label']) }}
        {{ Form::text('employer_print_name', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
</div>
