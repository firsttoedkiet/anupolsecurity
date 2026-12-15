@php
    use Collective\Html\FormFacade as Form;
    $r = $record ?? null;
    $plea = old('plea', $r?->plea);
    $stance = old('recipient_stance', $r?->recipient_stance);
    $incidentVal = old('incident_at', $r?->incident_at ? $r->incident_at->format('Y-m-d\TH:i') : '');
@endphp

<h6 class="text-primary mb-3">{{ __('da_section_accuser') }}</h6>
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('da_field_document_date') }} <span class="text-danger">*</span></label>
        {{ Form::date('document_date', old('document_date', $r?->document_date?->format('Y-m-d')), ['class' => 'form-control' . ($errors->has('document_date') ? ' is-invalid' : '')]) }}
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('da_field_accuser_me') }} <span class="text-danger">*</span></label>
    {{ Form::text('accuser_name', old('accuser_name', $r?->accuser_name), ['class' => 'form-control']) }}
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('da_field_accuser_position') }}</label>
        {{ Form::text('accuser_position', old('accuser_position', $r?->accuser_position), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('da_field_accuser_department') }}</label>
        {{ Form::text('accuser_department', old('accuser_department', $r?->accuser_department), ['class' => 'form-control']) }}
    </div>
</div>

<h6 class="text-primary mb-2 mt-4">{{ __('da_section_accused_info') }}</h6>
<div class="mb-3">
    <label class="form-label">{{ __('da_field_accused_name') }} <span class="text-danger">*</span></label>
    {{ Form::text('accused_name', old('accused_name', $r?->accused_name), ['class' => 'form-control']) }}
</div>
<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('da_field_accused_code') }}</label>
        {{ Form::text('accused_employee_code', old('accused_employee_code', $r?->accused_employee_code), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('da_field_accused_position') }}</label>
        {{ Form::text('accused_position', old('accused_position', $r?->accused_position), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-5 mb-3">
        <label class="form-label">{{ __('da_field_accused_department') }}</label>
        {{ Form::text('accused_department', old('accused_department', $r?->accused_department), ['class' => 'form-control']) }}
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('da_field_incident_at') }}</label>
    {{ Form::input('datetime-local', 'incident_at', $incidentVal, ['class' => 'form-control']) }}
</div>
<div class="mb-3">
    <label class="form-label">{{ __('da_field_misconduct') }} <span class="text-danger">*</span></label>
    {{ Form::textarea('misconduct_description', old('misconduct_description', $r?->misconduct_description), ['class' => 'form-control', 'rows' => 4]) }}
</div>
<div class="mb-4">
    <label class="form-label d-block">{{ __('da_sign_accuser') }}</label>
    @include('partials.signature-pad-inline', ['roleKey' => 'accuser', 'existingPath' => $r?->accuser_signature_image])
</div>

<hr class="my-4">
<h6 class="text-primary mb-3">{{ __('da_section_accused_response') }}</h6>
<div class="mb-3">
    <label class="form-label d-block">{{ __('da_plea_title') }}</label>
    <div class="form-check mb-2">
        {{ Form::radio('plea', 'confess', $plea === 'confess', ['class' => 'form-check-input', 'id' => 'da_plea_confess']) }}
        <label class="form-check-label" for="da_plea_confess">{{ __('da_plea_confess') }}</label>
    </div>
    <div class="form-check">
        {{ Form::radio('plea', 'deny', $plea === 'deny', ['class' => 'form-check-input', 'id' => 'da_plea_deny']) }}
        <label class="form-check-label" for="da_plea_deny">{{ __('da_plea_deny') }}</label>
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('da_field_explain') }}</label>
    {{ Form::textarea('accused_explanation', old('accused_explanation', $r?->accused_explanation), ['class' => 'form-control', 'rows' => 3]) }}
</div>
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('da_field_accused_response_date') }}</label>
        {{ Form::date('accused_response_date', old('accused_response_date', $r?->accused_response_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
</div>
<div class="mb-2">
    <label class="form-label d-block">{{ __('da_sign_accused') }}</label>
    @include('partials.signature-pad-inline', ['roleKey' => 'accused', 'existingPath' => $r?->accused_signature_image])
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('da_sign_witness1') }}</label>
        @include('partials.signature-pad-inline', ['roleKey' => 'witness1', 'existingPath' => $r?->witness1_signature_image])
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('da_sign_witness2') }}</label>
        @include('partials.signature-pad-inline', ['roleKey' => 'witness2', 'existingPath' => $r?->witness2_signature_image])
    </div>
</div>

<hr class="my-4">
<h6 class="text-primary mb-3">{{ __('da_section_supervisor') }}</h6>
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('da_field_prior_offense_count') }}</label>
        {{ Form::number('prior_offense_count', old('prior_offense_count', $r?->prior_offense_count), ['class' => 'form-control', 'min' => 0]) }}
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('da_field_last_punishment_result') }}</label>
    {{ Form::textarea('last_punishment_result', old('last_punishment_result', $r?->last_punishment_result), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label">{{ __('da_field_disciplinary_reasoning') }}</label>
    {{ Form::textarea('disciplinary_reasoning', old('disciplinary_reasoning', $r?->disciplinary_reasoning), ['class' => 'form-control', 'rows' => 3]) }}
</div>
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('da_field_violation_type') }}</label>
        {{ Form::text('violation_type', old('violation_type', $r?->violation_type), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('da_field_violation_clause') }}</label>
        {{ Form::text('violation_clause', old('violation_clause', $r?->violation_clause), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('da_field_offense_occurrence') }}</label>
        {{ Form::number('offense_occurrence_no', old('offense_occurrence_no', $r?->offense_occurrence_no), ['class' => 'form-control', 'min' => 0]) }}
    </div>
</div>
<p class="small fw-semibold text-muted">{{ __('da_punishment_group_label') }}</p>
<div class="row">
    <div class="col-md-6 mb-2">
        <div class="form-check">
            {{ Form::checkbox('punishment_verbal_warning', '1', old('punishment_verbal_warning', (bool) ($r?->punishment_verbal_warning)), ['class' => 'form-check-input', 'id' => 'p_v']) }}
            <label class="form-check-label" for="p_v">{{ __('da_punish_verbal') }}</label>
        </div>
        <div class="form-check">
            {{ Form::checkbox('punishment_written_warning', '1', old('punishment_written_warning', (bool) ($r?->punishment_written_warning)), ['class' => 'form-check-input', 'id' => 'p_w']) }}
            <label class="form-check-label" for="p_w">{{ __('da_punish_written') }}</label>
        </div>
        <div class="form-check">
            {{ Form::checkbox('punishment_probation_bond', '1', old('punishment_probation_bond', (bool) ($r?->punishment_probation_bond)), ['class' => 'form-check-input', 'id' => 'p_pb']) }}
            <label class="form-check-label" for="p_pb">{{ __('da_punish_probation') }}</label>
        </div>
        <div class="ms-4 mb-2">
            <label class="form-label small">{{ __('da_punish_probation_amount') }}</label>
            {{ Form::number('punishment_probation_amount_thb', old('punishment_probation_amount_thb', $r?->punishment_probation_amount_thb), ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0]) }}
        </div>
        <div class="form-check">
            {{ Form::checkbox('punishment_compensation', '1', old('punishment_compensation', (bool) ($r?->punishment_compensation)), ['class' => 'form-check-input', 'id' => 'p_c']) }}
            <label class="form-check-label" for="p_c">{{ __('da_punish_compensation') }}</label>
        </div>
        <div class="form-check">
            {{ Form::checkbox('punishment_training', '1', old('punishment_training', (bool) ($r?->punishment_training)), ['class' => 'form-check-input', 'id' => 'p_t']) }}
            <label class="form-check-label" for="p_t">{{ __('da_punish_training') }}</label>
        </div>
    </div>
    <div class="col-md-6 mb-2">
        <div class="form-check">
            {{ Form::checkbox('punishment_deduct_insurance', '1', old('punishment_deduct_insurance', (bool) ($r?->punishment_deduct_insurance)), ['class' => 'form-check-input', 'id' => 'p_di']) }}
            <label class="form-check-label" for="p_di">{{ __('da_punish_deduct_insurance') }}</label>
        </div>
        <div class="form-check">
            {{ Form::checkbox('punishment_demotion', '1', old('punishment_demotion', (bool) ($r?->punishment_demotion)), ['class' => 'form-check-input', 'id' => 'p_dm']) }}
            <label class="form-check-label" for="p_dm">{{ __('da_punish_demotion') }}</label>
        </div>
        <div class="form-check">
            {{ Form::checkbox('punishment_dismissal', '1', old('punishment_dismissal', (bool) ($r?->punishment_dismissal)), ['class' => 'form-check-input', 'id' => 'p_ds']) }}
            <label class="form-check-label" for="p_ds">{{ __('da_punish_dismissal') }}</label>
        </div>
        <div class="form-check">
            {{ Form::checkbox('punishment_other', '1', old('punishment_other', (bool) ($r?->punishment_other)), ['class' => 'form-check-input', 'id' => 'p_o']) }}
            <label class="form-check-label" for="p_o">{{ __('da_punish_other') }}</label>
        </div>
        {{ Form::textarea('punishment_other_detail', old('punishment_other_detail', $r?->punishment_other_detail), ['class' => 'form-control form-control-sm mt-1', 'rows' => 2]) }}
    </div>
</div>
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('da_field_supervisor_signed_date') }}</label>
        {{ Form::date('supervisor_signed_at', old('supervisor_signed_at', $r?->supervisor_signed_at?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('da_field_unit_head_signed_date') }}</label>
        {{ Form::date('unit_head_signed_at', old('unit_head_signed_at', $r?->unit_head_signed_at?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
</div>
<div class="mb-2">
    <label class="form-label d-block">{{ __('da_sign_supervisor') }}</label>
    @include('partials.signature-pad-inline', ['roleKey' => 'supervisor', 'existingPath' => $r?->supervisor_signature_image])
</div>
<div class="mb-4">
    <label class="form-label d-block">{{ __('da_sign_unit_head') }}</label>
    @include('partials.signature-pad-inline', ['roleKey' => 'unit_head', 'existingPath' => $r?->unit_head_signature_image])
</div>

<hr class="my-4">
<h6 class="text-primary mb-3">{{ __('da_section_recipient') }}</h6>
<div class="mb-3">
    <div class="form-check mb-2">
        {{ Form::radio('recipient_stance', 'accept', $stance === 'accept', ['class' => 'form-check-input', 'id' => 'rs_acc']) }}
        <label class="form-check-label" for="rs_acc">{{ __('da_recipient_accept') }}</label>
    </div>
    <div class="form-check">
        {{ Form::radio('recipient_stance', 'appeal', $stance === 'appeal', ['class' => 'form-check-input', 'id' => 'rs_app']) }}
        <label class="form-check-label" for="rs_app">{{ __('da_recipient_appeal') }}</label>
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('da_field_accept_detail') }}</label>
    {{ Form::textarea('recipient_accept_detail', old('recipient_accept_detail', $r?->recipient_accept_detail), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label">{{ __('da_field_appeal_detail') }}</label>
    {{ Form::textarea('recipient_appeal_detail', old('recipient_appeal_detail', $r?->recipient_appeal_detail), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('da_field_punished_signed_date') }}</label>
        {{ Form::date('punished_signed_at', old('punished_signed_at', $r?->punished_signed_at?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('da_field_md_signed_date') }}</label>
        {{ Form::date('md_acknowledged_at', old('md_acknowledged_at', $r?->md_acknowledged_at?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
</div>
<div class="mb-2">
    <label class="form-label d-block">{{ __('da_sign_punished') }}</label>
    @include('partials.signature-pad-inline', ['roleKey' => 'punished', 'existingPath' => $r?->punished_signature_image])
</div>
<div class="mb-2">
    <label class="form-label d-block">{{ __('da_sign_managing_director') }}</label>
    @include('partials.signature-pad-inline', ['roleKey' => 'managing_director', 'existingPath' => $r?->managing_director_signature_image])
</div>
