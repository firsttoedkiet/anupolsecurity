<div class="row g-3">
    <div class="col-md-6">
        <div class="form-group">
            {{ Form::label('audited_unit', __('audit_checklist audited unit'), ['class' => 'form-label']) }}
            {{ Form::text('audited_unit', old('audited_unit', $checklist->audited_unit), ['class' => 'form-control' . ($errors->has('audited_unit') ? ' is-invalid' : ''), 'required' => true]) }}
            @error('audited_unit')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            {{ Form::label('audit_date', __('audit_checklist audit_date'), ['class' => 'form-label']) }}
            {{ Form::date(
                'audit_date',
                old('audit_date', $checklist->audit_date ? $checklist->audit_date->format('Y-m-d') : now()->format('Y-m-d')),
                ['class' => 'form-control' . ($errors->has('audit_date') ? ' is-invalid' : ''), 'required' => true],
            ) }}
            @error('audit_date')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            {{ Form::label('page_no', __('audit_checklist page_no'), ['class' => 'form-label']) }}
            {{ Form::text('page_no', old('page_no', $checklist->page_no), ['class' => 'form-control' . ($errors->has('page_no') ? ' is-invalid' : '')]) }}
            @error('page_no')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-12">
        <div class="form-group">
            {{ Form::label('audit_topics', __('audit_checklist topics'), ['class' => 'form-label']) }}
            {{ Form::textarea('audit_topics', old('audit_topics', $checklist->audit_topics), ['class' => 'form-control' . ($errors->has('audit_topics') ? ' is-invalid' : ''), 'rows' => 4, 'required' => true]) }}
            @error('audit_topics')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>
