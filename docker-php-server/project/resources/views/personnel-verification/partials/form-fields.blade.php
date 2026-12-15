@php
    use Collective\Html\FormFacade as Form;
    $r = $record ?? null;
    $cid = old('criminal_record_status', $r?->criminal_record_status ?? '');
@endphp
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('pv_field_request_date') }} <span class="text-danger">*</span></label>
        {{ Form::date('request_date', old('request_date', $r?->request_date?->format('Y-m-d')), ['class' => 'form-control' . ($errors->has('request_date') ? ' is-invalid' : '')]) }}
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('pv_field_full_name') }} <span class="text-danger">*</span></label>
    {{ Form::text('full_name', old('full_name', $r?->full_name ?? ''), ['class' => 'form-control' . ($errors->has('full_name') ? ' is-invalid' : ''), 'autocomplete' => 'name']) }}
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('pv_field_national_id') }} <span class="text-danger">*</span></label>
        {{ Form::text('national_id', old('national_id', $r?->national_id ?? ''), ['class' => 'form-control' . ($errors->has('national_id') ? ' is-invalid' : ''), 'maxlength' => 13, 'inputmode' => 'numeric', 'pattern' => '\\d{13}', 'autocomplete' => 'off']) }}
        @error('national_id')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('pv_field_date_of_birth') }} <span class="text-danger">*</span></label>
        {{ Form::date('date_of_birth', old('date_of_birth', $r?->date_of_birth?->format('Y-m-d')), ['class' => 'form-control' . ($errors->has('date_of_birth') ? ' is-invalid' : '')]) }}
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('pv_field_age') }}</label>
        {{ Form::number('age', old('age', $r?->age ?? ''), ['class' => 'form-control', 'min' => 0, 'max' => 150]) }}
        <p class="small text-muted mb-0">{{ __('pv_age_leave_blank_hint') }}</p>
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('pv_field_father_name') }}</label>
        {{ Form::text('father_name', old('father_name', $r?->father_name ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('pv_field_mother_name') }}</label>
        {{ Form::text('mother_name', old('mother_name', $r?->mother_name ?? ''), ['class' => 'form-control']) }}
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('pv_field_current_address') }}</label>
    {{ Form::textarea('current_address', old('current_address', $r?->current_address ?? ''), ['class' => 'form-control', 'rows' => 3]) }}
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('pv_field_email') }}</label>
        {{ Form::email('email', old('email', $r?->email ?? ''), ['class' => 'form-control', 'autocomplete' => 'email']) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('pv_field_phone') }}</label>
        {{ Form::text('phone', old('phone', $r?->phone ?? ''), ['class' => 'form-control', 'autocomplete' => 'tel']) }}
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('pv_field_requesting_agency') }} <span class="text-danger">*</span></label>
    {{ Form::text('requesting_agency', old('requesting_agency', $r?->requesting_agency ?? ''), ['class' => 'form-control']) }}
</div>
<div class="mb-3">
    <label class="form-label">{{ __('pv_field_purpose') }} <span class="text-danger">*</span></label>
    {{ Form::textarea('purpose_objective', old('purpose_objective', $r?->purpose_objective ?? ''), ['class' => 'form-control', 'rows' => 3]) }}
</div>
<div class="mb-3">
    <label class="form-label d-block">{{ __('pv_section_declaration') }} <span class="text-danger">*</span></label>
    <div class="form-check mb-2">
        {{ Form::radio('criminal_record_status', 'none', $cid === 'none', ['class' => 'form-check-input', 'id' => 'pv_c_none']) }}
        <label class="form-check-label" for="pv_c_none">{{ __('pv_criminal_status_none') }}</label>
    </div>
    <div class="form-check">
        {{ Form::radio('criminal_record_status', 'has', $cid === 'has', ['class' => 'form-check-input', 'id' => 'pv_c_has']) }}
        <label class="form-check-label" for="pv_c_has">{{ __('pv_criminal_status_has') }}</label>
    </div>
    @error('criminal_record_status')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
<div class="mb-3">
    <label class="form-label">{{ __('pv_field_printed_name') }} <span class="text-danger">*</span></label>
    {{ Form::text('printed_name', old('printed_name', $r?->printed_name ?? ''), ['class' => 'form-control']) }}
</div>
<div class="mb-2">
    <label class="form-label d-block">{{ __('pv_signature_label') }} / {{ __('csf_signature_pad_hint') }}</label>
    @include('partials.signature-pad-inline', [
        'roleKey' => 'applicant',
        'existingPath' => $r?->applicant_signature_image,
    ])
</div>
