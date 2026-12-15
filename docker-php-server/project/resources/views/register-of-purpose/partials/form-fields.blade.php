@php
    $row = $registerOfPurpose ?? null;
@endphp
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('register of purpose field sort order') }}</label>
        {{ Form::number(
            'sort_order',
            old('sort_order', $row->sort_order ?? ($suggestedSortOrder ?? '')),
            [
                'class' => 'form-control' . ($errors->has('sort_order') ? ' is-invalid' : ''),
                'min' => 0,
                'step' => 1,
            ],
        ) }}
        <small class="text-muted">{{ __('register of purpose field sort order hint') }}</small>
        @error('sort_order')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('register of purpose field policy objective risk') }} <span class="text-danger">*</span></label>
        {{ Form::textarea(
            'policy_objective_risk',
            old('policy_objective_risk', $row->policy_objective_risk ?? ''),
            [
                'class' => 'form-control' . ($errors->has('policy_objective_risk') ? ' is-invalid' : ''),
                'rows' => 4,
                'required' => true,
            ],
        ) }}
        @error('policy_objective_risk')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('register of purpose field kpi indicator') }} <span class="text-danger">*</span></label>
        {{ Form::textarea(
            'kpi_indicator',
            old('kpi_indicator', $row->kpi_indicator ?? ''),
            [
                'class' => 'form-control' . ($errors->has('kpi_indicator') ? ' is-invalid' : ''),
                'rows' => 3,
                'required' => true,
            ],
        ) }}
        @error('kpi_indicator')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('register of purpose field target') }}</label>
        {{ Form::text(
            'target',
            old('target', $row->target ?? ''),
            ['class' => 'form-control' . ($errors->has('target') ? ' is-invalid' : ''), 'maxlength' => 64],
        ) }}
        @error('target')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('register of purpose field measurement period') }}</label>
        {{ Form::text(
            'measurement_period',
            old('measurement_period', $row->measurement_period ?? ''),
            ['class' => 'form-control' . ($errors->has('measurement_period') ? ' is-invalid' : ''), 'maxlength' => 255],
        ) }}
        @error('measurement_period')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('register of purpose field responsible department') }}</label>
        {{ Form::text(
            'responsible_department',
            old('responsible_department', $row->responsible_department ?? ''),
            ['class' => 'form-control' . ($errors->has('responsible_department') ? ' is-invalid' : ''), 'maxlength' => 255],
        ) }}
        @error('responsible_department')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('register of purpose field action plan') }}</label>
        {{ Form::textarea(
            'action_plan',
            old('action_plan', $row->action_plan ?? ''),
            ['class' => 'form-control' . ($errors->has('action_plan') ? ' is-invalid' : ''), 'rows' => 3],
        ) }}
        @error('action_plan')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('register of purpose field performance') }}</label>
        {{ Form::textarea(
            'performance',
            old('performance', $row->performance ?? ''),
            ['class' => 'form-control' . ($errors->has('performance') ? ' is-invalid' : ''), 'rows' => 3],
        ) }}
        @error('performance')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
</div>
