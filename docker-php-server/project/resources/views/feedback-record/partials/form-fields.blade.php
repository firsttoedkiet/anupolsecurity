@php
    use Collective\Html\FormFacade as Form;
    $r = $record ?? null;
    $rows = old('measures');
    if (! is_array($rows)) {
        if ($r && $r->measures->isNotEmpty()) {
            $rows = $r->measures
                ->map(fn ($m) => [
                    'measure_description' => $m->measure_description,
                    'responsible_person' => $m->responsible_person,
                    'completion_date' => $m->completion_date?->format('Y-m-d'),
                    'remarks' => $m->remarks,
                ])
                ->all();
        } else {
            $rows = [
                ['measure_description' => '', 'responsible_person' => '', 'completion_date' => '', 'remarks' => ''],
                ['measure_description' => '', 'responsible_person' => '', 'completion_date' => '', 'remarks' => ''],
                ['measure_description' => '', 'responsible_person' => '', 'completion_date' => '', 'remarks' => ''],
            ];
        }
    }
    if (count($rows) < 1) {
        $rows = [
            ['measure_description' => '', 'responsible_person' => '', 'completion_date' => '', 'remarks' => ''],
        ];
    }
@endphp

<h6 class="text-primary">{{ __('fr_section_intake') }}</h6>
<div class="row">
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('fr_field_received_date') }}</label>
        {{ Form::date('received_date', old('received_date', $r?->received_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('fr_field_received_time') }}</label>
        {{ Form::time('received_time', old('received_time', $r?->received_time), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('fr_field_reporter') }}</label>
        {{ Form::text('reporter_name', old('reporter_name', $r?->reporter_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('fr_field_intake_receiver') }}</label>
        {{ Form::text('intake_receiver_name', old('intake_receiver_name', $r?->intake_receiver_name), ['class' => 'form-control']) }}
    </div>
</div>

<div class="mb-3">
    <label class="form-label">{{ __('fr_field_detail') }} <span class="text-danger">*</span></label>
    {{ Form::textarea('detail_text', old('detail_text', $r?->detail_text), ['class' => 'form-control', 'rows' => 5]) }}
</div>

<hr class="my-3">
<h6 class="text-primary">{{ __('fr_section_consideration') }}</h6>
<div class="row mb-2">
    <div class="col-md-4">
        <div class="form-check">
            {{ Form::checkbox('consideration_suggestion', '1', old('consideration_suggestion', (bool) ($r?->consideration_suggestion)), ['class' => 'form-check-input', 'id' => 'fr_sug']) }}
            <label class="form-check-label" for="fr_sug">{{ __('fr_type_suggestion') }}</label>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-check">
            {{ Form::checkbox('consideration_complaint', '1', old('consideration_complaint', (bool) ($r?->consideration_complaint)), ['class' => 'form-check-input', 'id' => 'fr_comp']) }}
            <label class="form-check-label" for="fr_comp">{{ __('fr_type_complaint') }}</label>
        </div>
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('fr_field_reference_car_no') }}</label>
        {{ Form::text('reference_car_no', old('reference_car_no', $r?->reference_car_no), ['class' => 'form-control', 'placeholder' => __('fr_field_reference_car_no_placeholder')]) }}
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('fr_field_reviewer') }}</label>
    {{ Form::text('reviewer_name', old('reviewer_name', $r?->reviewer_name), ['class' => 'form-control']) }}
</div>

<hr class="my-3">
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
    <h6 class="text-primary mb-0">{{ __('fr_section_measures') }}</h6>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="fr-add-measure-row">
        <i class="ti ti-plus"></i> {{ __('fr_add_measure_row') }}
    </button>
</div>
<div class="table-responsive">
    <table class="table table-bordered align-middle" id="fr-measures-table">
        <thead class="table-light">
            <tr>
                <th style="min-width: 200px;">{{ __('fr_measure_col_measure') }}</th>
                <th style="min-width: 120px;">{{ __('fr_measure_col_responsible') }}</th>
                <th style="width: 160px;">{{ __('fr_measure_col_completion') }}</th>
                <th style="min-width: 140px;">{{ __('fr_measure_col_remarks') }}</th>
                <th style="width: 56px;" class="text-center"></th>
            </tr>
        </thead>
        <tbody id="fr-measure-body" data-fr-next-index="{{ count($rows) }}">
            @foreach ($rows as $idx => $row)
                <tr class="fr-measure-row">
                    <td>
                        <textarea name="measures[{{ $idx }}][measure_description]" class="form-control form-control-sm" rows="2">{{ $row['measure_description'] ?? '' }}</textarea>
                    </td>
                    <td>
                        <input type="text" name="measures[{{ $idx }}][responsible_person]" class="form-control form-control-sm" value="{{ $row['responsible_person'] ?? '' }}">
                    </td>
                    <td>
                        <input type="date" name="measures[{{ $idx }}][completion_date]" class="form-control form-control-sm" value="{{ $row['completion_date'] ?? '' }}">
                    </td>
                    <td>
                        <textarea name="measures[{{ $idx }}][remarks]" class="form-control form-control-sm" rows="2">{{ $row['remarks'] ?? '' }}</textarea>
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-link text-danger fr-measure-remove" title="{{ __('Delete') }}"><i class="ti ti-trash"></i></button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<template id="fr-measure-template">
    <tr class="fr-measure-row">
        <td>
            <textarea name="measures[__FR_M_IDX__][measure_description]" class="form-control form-control-sm" rows="2"></textarea>
        </td>
        <td>
            <input type="text" name="measures[__FR_M_IDX__][responsible_person]" class="form-control form-control-sm" value="">
        </td>
        <td>
            <input type="date" name="measures[__FR_M_IDX__][completion_date]" class="form-control form-control-sm" value="">
        </td>
        <td>
            <textarea name="measures[__FR_M_IDX__][remarks]" class="form-control form-control-sm" rows="2"></textarea>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger fr-measure-remove" title="{{ __('Delete') }}"><i class="ti ti-trash"></i></button>
        </td>
    </tr>
</template>

@push('script-page')
    <script>
        (function () {
            var body = document.getElementById('fr-measure-body');
            var tpl = document.getElementById('fr-measure-template');
            if (!body || !tpl) return;
            document.getElementById('fr-add-measure-row')?.addEventListener('click', function () {
                var next = parseInt(body.getAttribute('data-fr-next-index'), 10);
                if (isNaN(next)) next = body.querySelectorAll('.fr-measure-row').length;
                var html = tpl.innerHTML.replace(/__FR_M_IDX__/g, String(next));
                var wrap = document.createElement('tbody');
                wrap.innerHTML = html.trim();
                var tr = wrap.querySelector('tr');
                if (tr) body.appendChild(tr);
                body.setAttribute('data-fr-next-index', String(next + 1));
            });
            body.addEventListener('click', function (e) {
                var btn = e.target.closest('.fr-measure-remove');
                if (!btn) return;
                var tr = btn.closest('tr');
                if (tr && body.querySelectorAll('.fr-measure-row').length > 1) {
                    tr.remove();
                }
            });
        })();
    </script>
@endpush

<hr class="my-3">
<h6 class="text-primary">{{ __('fr_section_followup') }}</h6>
<div class="mb-2">
    <div class="form-check">
        {{ Form::checkbox('followup_effective', '1', old('followup_effective', (bool) ($r?->followup_effective)), ['class' => 'form-check-input', 'id' => 'fr_fu_ok']) }}
        <label class="form-check-label" for="fr_fu_ok">{{ __('fr_followup_effective') }}</label>
    </div>
    <div class="form-check">
        {{ Form::checkbox('followup_pending', '1', old('followup_pending', (bool) ($r?->followup_pending)), ['class' => 'form-check-input', 'id' => 'fr_fu_no']) }}
        <label class="form-check-label" for="fr_fu_no">{{ __('fr_followup_pending') }}</label>
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('fr_field_followup_pending_date') }}</label>
    {{ Form::date('followup_pending_date', old('followup_pending_date', $r?->followup_pending_date?->format('Y-m-d')), ['class' => 'form-control', 'style' => 'max-width: 220px']) }}
</div>

<div class="mb-3">
    <label class="form-label">{{ __('fr_field_implementation_evidence') }}</label>
    {{ Form::textarea('implementation_evidence', old('implementation_evidence', $r?->implementation_evidence), ['class' => 'form-control', 'rows' => 4]) }}
</div>

<hr class="my-3">
<h6 class="text-primary">{{ __('fr_section_approval') }}</h6>
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('fr_field_follower') }}</label>
        {{ Form::text('follower_name', old('follower_name', $r?->follower_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('fr_field_date') }}</label>
        {{ Form::date('follower_date', old('follower_date', $r?->follower_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
</div>
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('fr_field_approver') }}</label>
        {{ Form::text('approver_name', old('approver_name', $r?->approver_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('fr_field_date') }}</label>
        {{ Form::date('approver_date', old('approver_date', $r?->approver_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
</div>
