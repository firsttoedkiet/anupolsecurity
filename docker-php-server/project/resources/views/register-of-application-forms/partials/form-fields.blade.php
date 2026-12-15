@php
    $row = $correctiveActionRequestLog ?? null;
    $closedVal = old('is_closed', $row ? ($row->is_closed ? '1' : '0') : '0');
@endphp
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('car corrective request log field car no') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'car_no',
            old('car_no', $row?->car_no ?? ''),
            [
                'class' => 'form-control' . ($errors->has('car_no') ? ' is-invalid' : ''),
                'maxlength' => 128,
                'required' => true,
            ],
        ) }}
        @error('car_no')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('car corrective request log field issue date') }} <span class="text-danger">*</span></label>
        {{ Form::date(
            'car_issue_date',
            old('car_issue_date', $row?->car_issue_date ? $row->car_issue_date->format('Y-m-d') : ''),
            ['class' => 'form-control' . ($errors->has('car_issue_date') ? ' is-invalid' : ''), 'required' => true],
        ) }}
        @error('car_issue_date')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('car corrective request log field closure date') }}</label>
        {{ Form::date(
            'car_target_closure_date',
            old('car_target_closure_date', $row?->car_target_closure_date ? $row->car_target_closure_date->format('Y-m-d') : ''),
            ['class' => 'form-control' . ($errors->has('car_target_closure_date') ? ' is-invalid' : '')],
        ) }}
        @error('car_target_closure_date')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('car corrective request log field issuer') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'car_issuer',
            old('car_issuer', $row?->car_issuer ?? ''),
            ['class' => 'form-control' . ($errors->has('car_issuer') ? ' is-invalid' : ''), 'maxlength' => 255, 'required' => true],
        ) }}
        @error('car_issuer')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('car corrective request log field status') }} <span class="text-danger">*</span></label>
        {{ Form::select(
            'is_closed',
            [
                '0' => __('car corrective request log status open'),
                '1' => __('car corrective request log status closed'),
            ],
            $closedVal,
            ['class' => 'form-select' . ($errors->has('is_closed') ? ' is-invalid' : ''), 'required' => true],
        ) }}
        @error('is_closed')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('car corrective request log field details') }} <span class="text-danger">*</span></label>
        {{ Form::textarea(
            'details',
            old('details', $row?->details ?? ''),
            ['class' => 'form-control' . ($errors->has('details') ? ' is-invalid' : ''), 'rows' => 4, 'required' => true],
        ) }}
        @error('details')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12">
        <p class="small fw-semibold text-muted mb-2">{{ __('car corrective request log related department group') }}</p>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('car corrective request log field recipient') }}</label>
        {{ Form::text(
            'car_recipient',
            old('car_recipient', $row?->car_recipient ?? ''),
            ['class' => 'form-control' . ($errors->has('car_recipient') ? ' is-invalid' : ''), 'maxlength' => 255],
        ) }}
        @error('car_recipient')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('car corrective request log field department') }}</label>
        {{ Form::text(
            'department',
            old('department', $row?->department ?? ''),
            ['class' => 'form-control' . ($errors->has('department') ? ' is-invalid' : ''), 'maxlength' => 255],
        ) }}
        @error('department')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('car corrective request log field remarks') }}</label>
        {{ Form::textarea(
            'remarks',
            old('remarks', $row?->remarks ?? ''),
            ['class' => 'form-control' . ($errors->has('remarks') ? ' is-invalid' : ''), 'rows' => 3],
        ) }}
        @error('remarks')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
</div>
