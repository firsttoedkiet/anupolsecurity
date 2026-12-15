@php
    $pr = $personnelRequest ?? null;

    $purposeInitial = $pr
        ? (is_array($pr->purposes) ? $pr->purposes : [])
        : [''];
    $purposeRows = old('purposes', $purposeInitial);
    if (! is_array($purposeRows)) {
        $purposeRows = [];
    }
    $purposeRows = array_values($purposeRows);

    $qualInitial = $pr
        ? (is_array($pr->qualifications) ? $pr->qualifications : [])
        : [
            __('personnel request default qualification 1'),
            __('personnel request default qualification 2'),
            __('personnel request default qualification 3'),
        ];
    $qualRows = old('qualifications', $qualInitial);
    if (! is_array($qualRows)) {
        $qualRows = [];
    }
    $qualRows = array_values($qualRows);

    $respInitial = $pr
        ? (is_array($pr->responsibilities) ? $pr->responsibilities : [])
        : [
            __('personnel request default responsibility 1'),
            __('personnel request default responsibility 2'),
            __('personnel request default responsibility 3'),
        ];
    $respRows = old('responsibilities', $respInitial);
    if (! is_array($respRows)) {
        $respRows = [];
    }
    $respRows = array_values($respRows);
@endphp
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('personnel request field document date') }} <span class="text-danger">*</span></label>
        {{ Form::date(
            'document_date',
            old('document_date', $pr && $pr->document_date ? $pr->document_date->format('Y-m-d') : now()->format('Y-m-d')),
            ['class' => 'form-control' . ($errors->has('document_date') ? ' is-invalid' : ''), 'required' => true],
        ) }}
        @error('document_date')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('personnel request field first name') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'requester_first_name',
            old('requester_first_name', $pr->requester_first_name ?? ''),
            ['class' => 'form-control' . ($errors->has('requester_first_name') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 255],
        ) }}
        @error('requester_first_name')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('personnel request field last name') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'requester_last_name',
            old('requester_last_name', $pr->requester_last_name ?? ''),
            ['class' => 'form-control' . ($errors->has('requester_last_name') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 255],
        ) }}
        @error('requester_last_name')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('personnel request field position') }}</label>
        {{ Form::text(
            'requester_position',
            old('requester_position', $pr->requester_position ?? ''),
            ['class' => 'form-control' . ($errors->has('requester_position') ? ' is-invalid' : ''), 'maxlength' => 255],
        ) }}
        @error('requester_position')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('personnel request field department') }}</label>
        {{ Form::text(
            'requester_department',
            old('requester_department', $pr->requester_department ?? ''),
            ['class' => 'form-control' . ($errors->has('requester_department') ? ' is-invalid' : ''), 'maxlength' => 500],
        ) }}
        @error('requester_department')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('personnel request field qty male') }}</label>
        {{ Form::number(
            'qty_security_guard_male',
            old('qty_security_guard_male', $pr->qty_security_guard_male ?? ''),
            ['class' => 'form-control' . ($errors->has('qty_security_guard_male') ? ' is-invalid' : ''), 'min' => 0, 'max' => 65535, 'step' => 1],
        ) }}
        @error('qty_security_guard_male')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('personnel request field qty female') }}</label>
        {{ Form::number(
            'qty_security_guard_female',
            old('qty_security_guard_female', $pr->qty_security_guard_female ?? ''),
            ['class' => 'form-control' . ($errors->has('qty_security_guard_female') ? ' is-invalid' : ''), 'min' => 0, 'max' => 65535, 'step' => 1],
        ) }}
        @error('qty_security_guard_female')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('personnel request field required date') }}</label>
        {{ Form::date(
            'required_date',
            old('required_date', $pr && $pr->required_date ? $pr->required_date->format('Y-m-d') : ''),
            ['class' => 'form-control' . ($errors->has('required_date') ? ' is-invalid' : '')],
        ) }}
        @error('required_date')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="col-12 mb-2 mt-2">
        <h6 class="mb-0">{{ __('personnel request section purpose') }}</h6>
    </div>
    @include('personnel-request.partials.dynamic-text-list', [
        'fieldName' => 'purposes',
        'rows' => $purposeRows,
    ])

    <div class="col-12 mb-2">
        <h6 class="mb-0">{{ __('personnel request section qualifications') }}</h6>
    </div>
    @include('personnel-request.partials.dynamic-text-list', [
        'fieldName' => 'qualifications',
        'rows' => $qualRows,
    ])

    <div class="col-12 mb-2 mt-2">
        <h6 class="mb-0">{{ __('personnel request section responsibilities') }}</h6>
    </div>
    @include('personnel-request.partials.dynamic-text-list', [
        'fieldName' => 'responsibilities',
        'rows' => $respRows,
    ])

    <div class="col-12 mb-2 mt-2">
        <h6 class="mb-0">{{ __('personnel request section hr') }} — {{ __('personnel request field comment') }}</h6>
    </div>
    <div class="col-12 mb-3">
        {{ Form::textarea(
            'hr_comment',
            old('hr_comment', $pr->hr_comment ?? ''),
            ['class' => 'form-control' . ($errors->has('hr_comment') ? ' is-invalid' : ''), 'rows' => 3],
        ) }}
        @error('hr_comment')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="col-12 mb-2">
        <h6 class="mb-0">{{ __('personnel request section director') }} — {{ __('personnel request field comment') }}</h6>
    </div>
    <div class="col-12 mb-3">
        {{ Form::textarea(
            'director_comment',
            old('director_comment', $pr->director_comment ?? ''),
            ['class' => 'form-control' . ($errors->has('director_comment') ? ' is-invalid' : ''), 'rows' => 3],
        ) }}
        @error('director_comment')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>

    <div class="col-12">
        <h6 class="mb-2">{{ __('personnel request section signatures') }}</h6>
        <p class="text-muted small mb-3">{{ __('personnel request section signatures pad hint') }}</p>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('personnel request sign requester') }}</label>
        @include('partials.signature-pad-inline', [
            'roleKey' => 'requester',
            'existingPath' => $pr?->requester_signature,
        ])
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('personnel request sign hr') }}</label>
        @include('partials.signature-pad-inline', [
            'roleKey' => 'hr',
            'existingPath' => $pr?->hr_signature,
        ])
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('personnel request sign director') }}</label>
        @include('partials.signature-pad-inline', [
            'roleKey' => 'director',
            'existingPath' => $pr?->director_signature,
        ])
    </div>
</div>
