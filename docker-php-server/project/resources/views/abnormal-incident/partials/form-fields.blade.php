@php
    $r = $report ?? null;
    $titleLabels = $reporterTitleLabels ?? \App\Models\AbnormalIncidentReport::reporterTitleLabels();
@endphp
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('abnormal incident field report date') }} <span class="text-danger">*</span></label>
        {{ Form::date(
            'report_date',
            old('report_date', $r && $r->report_date ? $r->report_date->format('Y-m-d') : now()->format('Y-m-d')),
            ['class' => 'form-control' . ($errors->has('report_date') ? ' is-invalid' : ''), 'required' => true],
        ) }}
        @error('report_date')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-8 mb-3">
        <label class="form-label">{{ __('abnormal incident field recipient') }}</label>
        {{ Form::text(
            'recipient',
            old('recipient', $r->recipient ?? ''),
            ['class' => 'form-control' . ($errors->has('recipient') ? ' is-invalid' : ''), 'maxlength' => 500, 'placeholder' => __('abnormal incident placeholder recipient')],
        ) }}
        @error('recipient')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('abnormal incident field reporter title') }} <span class="text-danger">*</span></label>
        {{ Form::select(
            'reporter_title',
            ['' => __('Select')] + $titleLabels,
            old('reporter_title', $r->reporter_title ?? \App\Models\AbnormalIncidentReport::TITLE_MR),
            [
                'class' => 'form-control' . ($errors->has('reporter_title') ? ' is-invalid' : ''),
                'required' => true,
            ],
        ) }}
        @error('reporter_title')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-5 mb-3">
        <label class="form-label">{{ __('abnormal incident field reporter name') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'reporter_name',
            old('reporter_name', $r->reporter_name ?? ''),
            ['class' => 'form-control' . ($errors->has('reporter_name') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 255],
        ) }}
        @error('reporter_name')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('abnormal incident field department') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'department',
            old('department', $r->department ?? 'หน่วยงานรักษาความปลอดภัย'),
            ['class' => 'form-control' . ($errors->has('department') ? ' is-invalid' : ''), 'maxlength' => 500],
        ) }}
        @error('department')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('abnormal incident field building area') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'building_area',
            old('building_area', $r->building_area ?? ''),
            ['class' => 'form-control' . ($errors->has('building_area') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 500],
        ) }}
        @error('building_area')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('abnormal incident field incident date') }} <span class="text-danger">*</span></label>
        {{ Form::date(
            'incident_date',
            old('incident_date', $r && $r->incident_date ? $r->incident_date->format('Y-m-d') : ''),
            ['class' => 'form-control' . ($errors->has('incident_date') ? ' is-invalid' : ''), 'required' => true],
        ) }}
        @error('incident_date')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('abnormal incident field incident time') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'incident_time',
            old('incident_time', $r->incident_time ?? ''),
            [
                'class' => 'form-control' . ($errors->has('incident_time') ? ' is-invalid' : ''),
                'required' => true,
                'maxlength' => 32,
                'placeholder' => 'เช่น 14.30 น. หรือ 14:30',
            ],
        ) }}
        @error('incident_time')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('abnormal incident field incident location') }} <span class="text-danger">*</span></label>
        {{ Form::text(
            'incident_location',
            old('incident_location', $r->incident_location ?? ''),
            ['class' => 'form-control' . ($errors->has('incident_location') ? ' is-invalid' : ''), 'required' => true, 'maxlength' => 500],
        ) }}
        @error('incident_location')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('abnormal incident field incident details') }} <span class="text-danger">*</span></label>
        <p class="text-muted small mb-1">{{ __('abnormal incident hint incident details') }}</p>
        {{ Form::textarea(
            'incident_details',
            old('incident_details', $r->incident_details ?? ''),
            ['class' => 'form-control' . ($errors->has('incident_details') ? ' is-invalid' : ''), 'required' => true, 'rows' => 6],
        ) }}
        @error('incident_details')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('abnormal incident field attachments') }}</label>
        {{ Form::textarea(
            'attachments_description',
            old('attachments_description', $r->attachments_description ?? ''),
            ['class' => 'form-control' . ($errors->has('attachments_description') ? ' is-invalid' : ''), 'rows' => 3],
        ) }}
        @error('attachments_description')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('abnormal incident field damage') }}</label>
        {{ Form::textarea('damage_info', old('damage_info', $r->damage_info ?? ''), [
            'class' => 'form-control' . ($errors->has('damage_info') ? ' is-invalid' : ''),
            'rows' => 3,
        ]) }}
        @error('damage_info')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('abnormal incident field preliminary') }}</label>
        {{ Form::textarea('preliminary_action', old('preliminary_action', $r->preliminary_action ?? ''), [
            'class' => 'form-control' . ($errors->has('preliminary_action') ? ' is-invalid' : ''),
            'rows' => 3,
        ]) }}
        @error('preliminary_action')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('abnormal incident field future') }}</label>
        {{ Form::textarea('future_action', old('future_action', $r->future_action ?? ''), [
            'class' => 'form-control' . ($errors->has('future_action') ? ' is-invalid' : ''),
            'rows' => 3,
        ]) }}
        @error('future_action')
            <span class="invalid-feedback d-block">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-12">
        <h6 class="mb-2">{{ __('abnormal incident section signatures') }}</h6>
        <p class="text-muted small mb-3">{{ __('abnormal incident section signatures pad hint') }}</p>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('abnormal incident sign reporter') }}</label>
        @include('partials.signature-pad-inline', [
            'roleKey' => 'reporter',
            'existingPath' => $r?->reporter_signature,
        ])
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('abnormal incident sign supervisor') }}</label>
        @include('partials.signature-pad-inline', [
            'roleKey' => 'supervisor',
            'existingPath' => $r?->supervisor_signature,
        ])
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('abnormal incident sign security admin') }}</label>
        @include('partials.signature-pad-inline', [
            'roleKey' => 'security_admin',
            'existingPath' => $r?->security_admin_signature,
        ])
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('abnormal incident sign management') }}</label>
        @include('partials.signature-pad-inline', [
            'roleKey' => 'management',
            'existingPath' => $r?->management_signature,
        ])
    </div>
</div>
