@php
    use Collective\Html\FormFacade as Form;
    $r = $record ?? null;
    $ncSev = old('nc_severity', $r?->nc_severity);
    $closure = old('closure_status', $r?->closure_status);
@endphp

<div class="row">
    <div class="col-md-8 mb-3">
        <label class="form-label">{{ __('car_form_car_to') }}</label>
        {{ Form::text('car_to', old('car_to', $r?->car_to), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('car_form_document_no') }}</label>
        {{ Form::text('document_no', old('document_no', $r?->document_no), ['class' => 'form-control']) }}
    </div>
</div>

<h6 class="text-primary">{{ __('car_form_sources') }}</h6>
<div class="row">
    <div class="col-md-6 mb-2">
        <div class="form-check">
            {{ Form::checkbox('source_complaint', '1', old('source_complaint', (bool) ($r?->source_complaint)), ['class' => 'form-check-input', 'id' => 'src_c']) }}
            <label class="form-check-label" for="src_c">{{ __('car_form_source_complaint') }}</label>
        </div>
        {{ Form::text('source_complaint_detail', old('source_complaint_detail', $r?->source_complaint_detail), ['class' => 'form-control form-control-sm mt-1']) }}
    </div>
    <div class="col-md-6 mb-2">
        <div class="form-check mt-4">
            {{ Form::checkbox('source_internal_audit', '1', old('source_internal_audit', (bool) ($r?->source_internal_audit)), ['class' => 'form-check-input', 'id' => 'src_ia']) }}
            <label class="form-check-label" for="src_ia">{{ __('car_form_source_audit') }}</label>
        </div>
    </div>
    <div class="col-md-6 mb-2">
        <div class="form-check">
            {{ Form::checkbox('source_non_conformity', '1', old('source_non_conformity', (bool) ($r?->source_non_conformity)), ['class' => 'form-check-input', 'id' => 'src_nc']) }}
            <label class="form-check-label" for="src_nc">{{ __('car_form_source_nc_work') }}</label>
        </div>
        {{ Form::textarea('source_non_conformity_detail', old('source_non_conformity_detail', $r?->source_non_conformity_detail), ['class' => 'form-control form-control-sm mt-1', 'rows' => 2]) }}
    </div>
    <div class="col-md-6 mb-2">
        <div class="form-check">
            {{ Form::checkbox('source_ncr', '1', old('source_ncr', (bool) ($r?->source_ncr)), ['class' => 'form-check-input', 'id' => 'src_ncr']) }}
            <label class="form-check-label" for="src_ncr">{{ __('car_form_source_ncr') }}</label>
        </div>
        {{ Form::text('source_ncr_reference', old('source_ncr_reference', $r?->source_ncr_reference), ['class' => 'form-control form-control-sm mt-1']) }}
    </div>
    <div class="col-md-6 mb-2">
        <div class="form-check">
            {{ Form::checkbox('source_procurement', '1', old('source_procurement', (bool) ($r?->source_procurement)), ['class' => 'form-check-input', 'id' => 'src_pr']) }}
            <label class="form-check-label" for="src_pr">{{ __('car_form_source_procurement') }}</label>
        </div>
        {{ Form::textarea('source_procurement_detail', old('source_procurement_detail', $r?->source_procurement_detail), ['class' => 'form-control form-control-sm mt-1', 'rows' => 2]) }}
    </div>
    <div class="col-md-6 mb-2">
        <div class="form-check">
            {{ Form::checkbox('source_other', '1', old('source_other', (bool) ($r?->source_other)), ['class' => 'form-check-input', 'id' => 'src_o']) }}
            <label class="form-check-label" for="src_o">{{ __('car_form_source_other') }}</label>
        </div>
        {{ Form::textarea('source_other_detail', old('source_other_detail', $r?->source_other_detail), ['class' => 'form-control form-control-sm mt-1', 'rows' => 2]) }}
    </div>
</div>

<hr class="my-3">
<h6 class="text-primary">{{ __('car_form_nc_condition') }}</h6>
<div class="mb-2">
    <div class="form-check form-check-inline">
        {{ Form::radio('nc_severity', 'major', $ncSev === 'major', ['class' => 'form-check-input', 'id' => 'nc_maj']) }}
        <label class="form-check-label" for="nc_maj">{{ __('car_form_nc_major') }}</label>
    </div>
    <div class="form-check form-check-inline">
        {{ Form::radio('nc_severity', 'minor', $ncSev === 'minor', ['class' => 'form-check-input', 'id' => 'nc_min']) }}
        <label class="form-check-label" for="nc_min">{{ __('car_form_nc_minor') }}</label>
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('car_form_nc_detail') }} <span class="text-danger">*</span></label>
    {{ Form::textarea('nc_description', old('nc_description', $r?->nc_description), ['class' => 'form-control', 'rows' => 5]) }}
</div>

<hr class="my-3">
<h6 class="text-primary">{{ __('car_form_row_open') }}</h6>
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('car_form_proposed_by') }}</label>
        {{ Form::text('proposed_by_name', old('proposed_by_name', $r?->proposed_by_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('car_form_receiver') }}</label>
        {{ Form::text('receiver_name', old('receiver_name', $r?->receiver_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('car_form_date') }}</label>
        {{ Form::date('initiation_date', old('initiation_date', $r?->initiation_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('car_form_mr') }}</label>
        {{ Form::text('mr_name', old('mr_name', $r?->mr_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('car_form_date') }} (MR)</label>
        {{ Form::date('mr_ack_date', old('mr_ack_date', $r?->mr_ack_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
</div>

<hr class="my-3">
<h6 class="text-primary">{{ __('car_form_cause_analysis') }}</h6>
<div class="mb-3">
    {{ Form::textarea('cause_analysis', old('cause_analysis', $r?->cause_analysis), ['class' => 'form-control', 'rows' => 4]) }}
</div>

<hr class="my-3">
<h6 class="text-primary">{{ __('car_form_cap_title') }}</h6>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('car_form_responsible') }}</label>
        {{ Form::text('responsible_person_name', old('responsible_person_name', $r?->responsible_person_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('car_form_date') }}</label>
        {{ Form::date('cap_plan_date', old('cap_plan_date', $r?->cap_plan_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('car_form_target_complete') }}</label>
        {{ Form::date('target_completion_date', old('target_completion_date', $r?->target_completion_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('car_form_cap_guidelines') }}</label>
    {{ Form::textarea('correction_plan', old('correction_plan', $r?->correction_plan), ['class' => 'form-control', 'rows' => 4]) }}
</div>

<hr class="my-3">
<h6 class="text-primary">{{ __('car_form_confirm_row') }}</h6>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('car_form_responsible') }}</label>
        {{ Form::text('responsible_confirm_name', old('responsible_confirm_name', $r?->responsible_confirm_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('car_form_date') }}</label>
        {{ Form::date('responsible_confirm_date', old('responsible_confirm_date', $r?->responsible_confirm_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
</div>

<hr class="my-3">
<h6 class="text-primary">{{ __('car_form_follow_up') }}</h6>
<div class="mb-3">
    {{ Form::textarea('follow_up_result', old('follow_up_result', $r?->follow_up_result), ['class' => 'form-control', 'rows' => 4]) }}
</div>
<div class="mb-2">
    <div class="form-check form-check-inline">
        {{ Form::radio('closure_status', 'closed', $closure === 'closed', ['class' => 'form-check-input', 'id' => 'cl_ok']) }}
        <label class="form-check-label" for="cl_ok">{{ __('car_form_closure_ok') }}</label>
    </div>
    <div class="form-check form-check-inline">
        {{ Form::radio('closure_status', 'not_closed', $closure === 'not_closed', ['class' => 'form-check-input', 'id' => 'cl_no']) }}
        <label class="form-check-label" for="cl_no">{{ __('car_form_closure_not') }}</label>
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('car_form_target_complete_2') }}</label>
    {{ Form::date('target_completion_date_second', old('target_completion_date_second', $r?->target_completion_date_second?->format('Y-m-d')), ['class' => 'form-control']) }}
</div>

<hr class="my-3">
<h6 class="text-primary">{{ __('car_form_closing_row') }}</h6>
<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('car_form_proposed_by') }}</label>
        {{ Form::text('closing_proposed_by_name', old('closing_proposed_by_name', $r?->closing_proposed_by_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('car_form_date') }}</label>
        {{ Form::date('closing_proposed_date', old('closing_proposed_date', $r?->closing_proposed_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('car_form_mr') }}</label>
        {{ Form::text('closing_mr_name', old('closing_mr_name', $r?->closing_mr_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('car_form_date') }}</label>
        {{ Form::date('closing_mr_date', old('closing_mr_date', $r?->closing_mr_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
</div>
