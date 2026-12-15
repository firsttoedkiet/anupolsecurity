@php
    $ctRaw = $assetHandover->cancellation_time ?? null;
    $ctOld = old('cancellation_time');
    if ($ctOld !== null) {
        $ctValue = $ctOld;
    } elseif ($ctRaw) {
        try {
            $ctValue = \Carbon\Carbon::parse($ctRaw)->format('H:i');
        } catch (\Throwable $e) {
            $ctValue = \Illuminate\Support\Str::substr((string) $ctRaw, 0, 5);
        }
    } else {
        $ctValue = '';
    }
@endphp
@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="row g-3">
    <div class="col-md-6">
        {{ Form::label('customer_name', __('asset_handover customer_name'), ['class' => 'form-label']) }}
        {{ Form::text('customer_name', null, ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>
    <div class="col-md-3">
        {{ Form::label('cancellation_date', __('asset_handover cancellation_date'), ['class' => 'form-label']) }}
        {{ Form::date('cancellation_date', old('cancellation_date', $assetHandover->cancellation_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3">
        {{ Form::label('cancellation_time', __('asset_handover cancellation_time'), ['class' => 'form-label']) }}
        {{ Form::input('time', 'cancellation_time', $ctValue, ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('employee_name', __('asset_handover employee_name'), ['class' => 'form-label']) }}
        {{ Form::text('employee_name', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('employee_position', __('asset_handover employee_position'), ['class' => 'form-label']) }}
        {{ Form::text('employee_position', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('company_name', __('asset_handover company_name'), ['class' => 'form-label']) }}
        {{ Form::text('company_name', null, ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('department_unit', __('asset_handover department_unit'), ['class' => 'form-label']) }}
        {{ Form::text('department_unit', null, ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('receiver_officer_name', __('asset_handover receiver_officer_name'), ['class' => 'form-label']) }}
        {{ Form::text('receiver_officer_name', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-6">
        {{ Form::label('receiver_officer_position', __('asset_handover receiver_officer_position'), ['class' => 'form-label']) }}
        {{ Form::text('receiver_officer_position', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-12">
        {{ Form::label('disclaimer_company_name', __('asset_handover disclaimer_company_name'), ['class' => 'form-label']) }}
        {{ Form::text('disclaimer_company_name', null, ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>

    <div class="col-12"><p class="fw-semibold mb-0 mt-2">{{ __('asset_handover employer_rep_block') }}</p></div>
    <div class="col-md-4">
        {{ Form::label('employer_rep_name', __('asset_handover employer_rep_name'), ['class' => 'form-label']) }}
        {{ Form::text('employer_rep_name', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-4">
        {{ Form::label('employer_rep_position', __('asset_handover employer_rep_position'), ['class' => 'form-label']) }}
        {{ Form::text('employer_rep_position', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-4">
        {{ Form::label('employer_rep_date', __('asset_handover employer_rep_date'), ['class' => 'form-label']) }}
        {{ Form::date('employer_rep_date', old('employer_rep_date', $assetHandover->employer_rep_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>

    <div class="col-12"><p class="fw-semibold mb-0 mt-2">{{ __('asset_handover contractor_rep_block') }}</p></div>
    <div class="col-md-4">
        {{ Form::label('contractor_rep_name', __('asset_handover contractor_rep_name'), ['class' => 'form-label']) }}
        {{ Form::text('contractor_rep_name', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-4">
        {{ Form::label('contractor_rep_position', __('asset_handover contractor_rep_position'), ['class' => 'form-label']) }}
        {{ Form::text('contractor_rep_position', null, ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-4">
        {{ Form::label('contractor_rep_date', __('asset_handover contractor_rep_date'), ['class' => 'form-label']) }}
        {{ Form::date('contractor_rep_date', old('contractor_rep_date', $assetHandover->contractor_rep_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>

    <div class="col-12">
        {{ Form::label('additional_notes', __('asset_handover additional_notes'), ['class' => 'form-label']) }}
        {{ Form::textarea('additional_notes', null, ['class' => 'form-control', 'rows' => 8]) }}
    </div>
</div>
