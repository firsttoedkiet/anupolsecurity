@php
    $e = $entry ?? null;
@endphp
@if ($e)
    {{ Form::hidden('source_type', old('source_type', $e->source_type ?? \App\Models\PermanentEmployeeRegister::SOURCE_ALL)) }}
    {{ Form::hidden('parameter_zone_id', old('parameter_zone_id', $e->parameter_zone_id)) }}
    {{ Form::hidden('client_user_id', old('client_user_id', $e->client_user_id)) }}
    <div class="alert alert-light border mb-3">
        <strong>{{ __('permanent employee register field source') }}:</strong>
        {{ $e->displaySourceLabel() }}
    </div>
@endif
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('permanent employee register field date joined') }} <span class="text-danger">*</span></label>
        {{ Form::date(
            'date_joined',
            old('date_joined', $e && $e->date_joined ? $e->date_joined->format('Y-m-d') : ''),
            ['class' => 'form-control' . ($errors->has('date_joined') ? ' is-invalid' : ''), 'required' => true],
        ) }}
        @error('date_joined')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('permanent employee register field employee code') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'employee_code',
            old('employee_code', $e->employee_code ?? ''),
            ['class' => 'form-control' . ($errors->has('employee_code') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 64],
        ) }}
        @error('employee_code')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('permanent employee register field date left') }}</label>
        {{ Form::date(
            'date_left',
            old('date_left', $e && $e->date_left ? $e->date_left->format('Y-m-d') : ''),
            ['class' => 'form-control' . ($errors->has('date_left') ? ' is-invalid' : '')],
        ) }}
        @error('date_left')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('permanent employee register field full name') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'full_name',
            old('full_name', $e->full_name ?? ''),
            ['class' => 'form-control' . ($errors->has('full_name') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 500],
        ) }}
        @error('full_name')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('permanent employee register field domicile') }}</label>
        {{ Form::textarea(
            'domicile',
            old('domicile', $e->domicile ?? ''),
            ['class' => 'form-control' . ($errors->has('domicile') ? ' is-invalid' : ''), 'rows' => 3, 'maxlength' => 5000],
        ) }}
        @error('domicile')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('permanent employee register field national id') }}</label>
        {{ Form::text(
            'national_id',
            old('national_id', $e->national_id ?? ''),
            ['class' => 'form-control' . ($errors->has('national_id') ? ' is-invalid' : ''), 'maxlength' => 13, 'inputmode' => 'numeric', 'pattern' => '\\d{0,13}'],
        ) }}
        @error('national_id')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('permanent employee register field position department') }}</label>
        {{ Form::text(
            'position_department',
            old('position_department', $e->position_department ?? ''),
            ['class' => 'form-control' . ($errors->has('position_department') ? ' is-invalid' : ''), 'maxlength' => 500],
        ) }}
        @error('position_department')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('permanent employee register field work unit') }}</label>
        {{ Form::text(
            'work_unit',
            old('work_unit', $e->work_unit ?? ''),
            ['class' => 'form-control' . ($errors->has('work_unit') ? ' is-invalid' : ''), 'maxlength' => 500],
        ) }}
        @error('work_unit')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('permanent employee register field phone') }}</label>
        {{ Form::text(
            'phone',
            old('phone', $e->phone ?? ''),
            ['class' => 'form-control' . ($errors->has('phone') ? ' is-invalid' : ''), 'maxlength' => 64],
        ) }}
        @error('phone')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
</div>
