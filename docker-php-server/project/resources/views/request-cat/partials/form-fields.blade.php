@php
    use Collective\Html\FormFacade as Form;
    $record = $record ?? new \App\Models\CentralVehicleRequest();
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('cvr_field_requester_name') }} <span class="text-danger">*</span></label>
        {{ Form::text('requester_name', old('requester_name', $record->requester_name), ['class' => 'form-control', 'required' => true, 'maxlength' => 255]) }}
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('cvr_field_requester_position') }}</label>
        {{ Form::text('requester_position', old('requester_position', $record->requester_position), ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('cvr_field_request_date') }} <span class="text-danger">*</span></label>
        {{ Form::date('request_date', old('request_date', $record->request_date ? $record->request_date->format('Y-m-d') : date('Y-m-d')), ['class' => 'form-control', 'required' => true]) }}
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('cvr_field_address_to') }}</label>
        {{ Form::text('address_to', old('address_to', $record->address_to), ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('cvr_field_address_via') }}</label>
        {{ Form::text('address_via', old('address_via', $record->address_via), ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">{{ __('cvr_field_destination') }} <span class="text-danger">*</span></label>
        {{ Form::text('destination', old('destination', $record->destination), ['class' => 'form-control', 'required' => true, 'maxlength' => 500]) }}
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('cvr_field_trip_purpose') }}</label>
        {{ Form::textarea('trip_purpose', old('trip_purpose', $record->trip_purpose), ['class' => 'form-control', 'rows' => 3]) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('cvr_field_passenger_count') }}</label>
        {{ Form::number('passenger_count', old('passenger_count', $record->passenger_count), ['class' => 'form-control', 'min' => 1, 'max' => 65535]) }}
    </div>

    <div class="col-12 mb-1"><h6 class="text-primary mb-0">{{ __('cvr_section_travel_out') }}</h6></div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('cvr_field_date') }}</label>
        {{ Form::date('depart_date', old('depart_date', $record->depart_date ? $record->depart_date->format('Y-m-d') : ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('cvr_field_time') }}</label>
        {{ Form::time('depart_time', old('depart_time', $record->depart_time), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('cvr_field_odometer_km') }}</label>
        {{ Form::number('depart_odometer_km', old('depart_odometer_km', $record->depart_odometer_km), ['class' => 'form-control', 'step' => '0.1', 'min' => '0']) }}
    </div>

    <div class="col-12 mb-1"><h6 class="text-primary mb-0">{{ __('cvr_section_travel_back') }}</h6></div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('cvr_field_date') }}</label>
        {{ Form::date('return_date', old('return_date', $record->return_date ? $record->return_date->format('Y-m-d') : ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('cvr_field_time') }}</label>
        {{ Form::time('return_time', old('return_time', $record->return_time), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('cvr_field_odometer_km') }}</label>
        {{ Form::number('return_odometer_km', old('return_odometer_km', $record->return_odometer_km), ['class' => 'form-control', 'step' => '0.1', 'min' => '0']) }}
    </div>

    <div class="col-12 mb-2"><h6 class="text-primary mb-0">{{ __('cvr_section_signatures') }}</h6></div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('cvr_sign_requester') }}</label>
        {{ Form::text('signer_requester_name', old('signer_requester_name', $record->signer_requester_name), ['class' => 'form-control', 'maxlength' => 255]) }}
        <label class="form-label mt-2 small">{{ __('cvr_field_sign_date') }}</label>
        {{ Form::date('signer_requester_date', old('signer_requester_date', $record->signer_requester_date ? $record->signer_requester_date->format('Y-m-d') : ''), ['class' => 'form-control']) }}
        <small class="text-muted d-block mb-1">{{ __('Signature') }}</small>
        @include('partials.signature-pad-inline', ['roleKey' => 'cvr_requester', 'existingPath' => $record->signer_requester_signature])
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('cvr_sign_driver') }}</label>
        {{ Form::text('signer_driver_name', old('signer_driver_name', $record->signer_driver_name), ['class' => 'form-control', 'maxlength' => 255]) }}
        <label class="form-label mt-2 small">{{ __('cvr_sign_position') }}</label>
        {{ Form::text('signer_driver_position', old('signer_driver_position', $record->signer_driver_position), ['class' => 'form-control', 'maxlength' => 255]) }}
        <label class="form-label mt-2 small">{{ __('cvr_field_sign_date') }}</label>
        {{ Form::date('signer_driver_date', old('signer_driver_date', $record->signer_driver_date ? $record->signer_driver_date->format('Y-m-d') : ''), ['class' => 'form-control']) }}
        <small class="text-muted d-block mb-1">{{ __('Signature') }}</small>
        @include('partials.signature-pad-inline', ['roleKey' => 'cvr_driver', 'existingPath' => $record->signer_driver_signature])
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('cvr_sign_supervisor') }}</label>
        {{ Form::text('signer_supervisor_name', old('signer_supervisor_name', $record->signer_supervisor_name), ['class' => 'form-control', 'maxlength' => 255]) }}
        <label class="form-label mt-2 small">{{ __('cvr_sign_position') }}</label>
        {{ Form::text('signer_supervisor_position', old('signer_supervisor_position', $record->signer_supervisor_position), ['class' => 'form-control', 'maxlength' => 255]) }}
        <label class="form-label mt-2 small">{{ __('cvr_field_sign_date') }}</label>
        {{ Form::date('signer_supervisor_date', old('signer_supervisor_date', $record->signer_supervisor_date ? $record->signer_supervisor_date->format('Y-m-d') : ''), ['class' => 'form-control']) }}
        <small class="text-muted d-block mb-1">{{ __('Signature') }}</small>
        @include('partials.signature-pad-inline', ['roleKey' => 'cvr_supervisor', 'existingPath' => $record->signer_supervisor_signature])
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('cvr_sign_md') }}</label>
        {{ Form::text('signer_md_name', old('signer_md_name', $record->signer_md_name), ['class' => 'form-control', 'maxlength' => 255]) }}
        <label class="form-label mt-2 small">{{ __('cvr_sign_position') }}</label>
        {{ Form::text('signer_md_position', old('signer_md_position', $record->signer_md_position), ['class' => 'form-control', 'maxlength' => 255]) }}
        <label class="form-label mt-2 small">{{ __('cvr_sign_company') }}</label>
        {{ Form::text('signer_md_company_line', old('signer_md_company_line', $record->signer_md_company_line), ['class' => 'form-control', 'maxlength' => 500]) }}
        <label class="form-label mt-2 small">{{ __('cvr_field_sign_date') }}</label>
        {{ Form::date('signer_md_date', old('signer_md_date', $record->signer_md_date ? $record->signer_md_date->format('Y-m-d') : ''), ['class' => 'form-control']) }}
        <small class="text-muted d-block mb-1">{{ __('Signature') }}</small>
        @include('partials.signature-pad-inline', ['roleKey' => 'cvr_md', 'existingPath' => $record->signer_md_signature])
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">{{ __('cvr_field_remarks') }}</label>
        {{ Form::textarea('remarks', old('remarks', $record->remarks), ['class' => 'form-control', 'rows' => 3]) }}
    </div>
</div>
