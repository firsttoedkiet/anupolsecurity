@php
    $attOld = old('attachments_has');
    if ($attOld === null && $documentRequest->exists) {
        $attOld = match (true) {
            $documentRequest->attachments_has === true => 'yes',
            $documentRequest->attachments_has === false => 'no',
            default => '',
        };
    }
    $attOld = $attOld ?? '';
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        {{ Form::label('request_date', __('dar_request_date'), ['class' => 'form-label']) }}
        {{ Form::date('request_date', old('request_date', $documentRequest->request_date?->format('Y-m-d')), ['class' => 'form-control' . ($errors->has('request_date') ? ' is-invalid' : ''), 'required' => true]) }}
        @error('request_date')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-3">
        {{ Form::label('dar_no', __('dar_dar_no'), ['class' => 'form-label']) }}
        {{ Form::text('dar_no', old('dar_no', $documentRequest->dar_no), ['class' => 'form-control']) }}
    </div>
</div>

@if ($errors->has('request_purpose'))
    <div class="alert alert-danger py-2">{{ $errors->first('request_purpose') }}</div>
@endif

<h6 class="text-primary mt-2">{{ __('dar_section_request_for') }}</h6>
<div class="row">
    @foreach ([
        'req_new_document' => __('dar_req_new_document'),
        'req_cancel_document' => __('dar_req_cancel_document'),
        'req_uncontrolled_copy' => __('dar_req_uncontrolled_copy'),
        'req_change_revision' => __('dar_req_change_revision'),
        'req_controlled_copy' => __('dar_req_controlled_copy'),
    ] as $field => $label)
        <div class="col-md-6 mb-2">
            <input type="hidden" name="{{ $field }}" value="0">
            <div class="form-check">
                {{ Form::checkbox($field, '1', old($field, $documentRequest->{$field}), ['class' => 'form-check-input', 'id' => $field]) }}
                {{ Form::label($field, $label, ['class' => 'form-check-label']) }}
            </div>
        </div>
    @endforeach
    <div class="col-md-6 mb-2">
        <input type="hidden" name="req_other" value="0">
        <div class="form-check">
            {{ Form::checkbox('req_other', '1', old('req_other', $documentRequest->req_other), ['class' => 'form-check-input', 'id' => 'req_other']) }}
            {{ Form::label('req_other', __('dar_req_other'), ['class' => 'form-check-label']) }}
        </div>
    </div>
    <div class="col-md-12 mb-3">
        {{ Form::label('req_other_detail', __('dar_req_other').' ('.__('Details').')', ['class' => 'form-label']) }}
        {{ Form::text('req_other_detail', old('req_other_detail', $documentRequest->req_other_detail), ['class' => 'form-control']) }}
    </div>
</div>

@if ($errors->has('document_type'))
    <div class="alert alert-danger py-2">{{ $errors->first('document_type') }}</div>
@endif

<h6 class="text-primary">{{ __('dar_section_doc_type') }}</h6>
<div class="row">
    @foreach ([
        'dtype_qm' => __('dar_dtype_qm'),
        'dtype_wi' => __('dar_dtype_wi'),
        'dtype_pm' => __('dar_dtype_pm'),
        'dtype_fm' => __('dar_dtype_fm'),
    ] as $field => $label)
        <div class="col-md-6 mb-2">
            <input type="hidden" name="{{ $field }}" value="0">
            <div class="form-check">
                {{ Form::checkbox($field, '1', old($field, $documentRequest->{$field}), ['class' => 'form-check-input', 'id' => $field]) }}
                {{ Form::label($field, $label, ['class' => 'form-check-label']) }}
            </div>
        </div>
    @endforeach
    <div class="col-md-6 mb-2">
        <input type="hidden" name="dtype_other" value="0">
        <div class="form-check">
            {{ Form::checkbox('dtype_other', '1', old('dtype_other', $documentRequest->dtype_other), ['class' => 'form-check-input', 'id' => 'dtype_other']) }}
            {{ Form::label('dtype_other', __('dar_dtype_other'), ['class' => 'form-check-label']) }}
        </div>
    </div>
    <div class="col-md-12 mb-3">
        {{ Form::label('dtype_other_detail', __('dar_dtype_other').' ('.__('Details').')', ['class' => 'form-label']) }}
        {{ Form::text('dtype_other_detail', old('dtype_other_detail', $documentRequest->dtype_other_detail), ['class' => 'form-control']) }}
    </div>
</div>

<hr class="my-3">

<h6 class="text-primary">{{ __('dar_section_original') }}</h6>
<div class="mb-3">
    {{ Form::label('original_document_name', __('dar_original_document_name'), ['class' => 'form-label']) }}
    {{ Form::text('original_document_name', old('original_document_name', $documentRequest->original_document_name), ['class' => 'form-control']) }}
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        {{ Form::label('original_code', __('dar_original_code'), ['class' => 'form-label']) }}
        {{ Form::text('original_code', old('original_code', $documentRequest->original_code), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        {{ Form::label('original_revision_no', __('dar_original_revision_no'), ['class' => 'form-label']) }}
        {{ Form::text('original_revision_no', old('original_revision_no', $documentRequest->original_revision_no), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        {{ Form::label('original_effective_date', __('dar_original_effective_date'), ['class' => 'form-label']) }}
        {{ Form::date('original_effective_date', old('original_effective_date', $documentRequest->original_effective_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
</div>

<h6 class="text-primary">{{ __('dar_section_revision') }}</h6>
<div class="row">
    <div class="col-md-3 mb-3">
        {{ Form::label('new_revision_no', __('dar_new_revision_no'), ['class' => 'form-label']) }}
        {{ Form::text('new_revision_no', old('new_revision_no', $documentRequest->new_revision_no), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        {{ Form::label('new_effective_date', __('dar_new_effective_date'), ['class' => 'form-label']) }}
        {{ Form::date('new_effective_date', old('new_effective_date', $documentRequest->new_effective_date?->format('Y-m-d')), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        {{ Form::label('revised_page', __('dar_revised_page'), ['class' => 'form-label']) }}
        {{ Form::text('revised_page', old('revised_page', $documentRequest->revised_page), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-3 mb-3">
        {{ Form::label('revised_pages_count', __('dar_revised_pages_count'), ['class' => 'form-label']) }}
        {{ Form::number('revised_pages_count', old('revised_pages_count', $documentRequest->revised_pages_count), ['class' => 'form-control', 'min' => 0]) }}
    </div>
</div>
<div class="mb-3">
    {{ Form::label('revision_details', __('dar_revision_details'), ['class' => 'form-label']) }}
    {{ Form::textarea('revision_details', old('revision_details', $documentRequest->revision_details), ['class' => 'form-control', 'rows' => 4]) }}
</div>

<h6 class="text-primary">{{ __('dar_section_attachments') }}</h6>
<div class="mb-2">
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="attachments_has" id="attachments_has_yes" value="yes"
            @checked($attOld === 'yes')>
        <label class="form-check-label" for="attachments_has_yes">{{ __('dar_attachments_yes') }}</label>
    </div>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="attachments_has" id="attachments_has_no" value="no"
            @checked($attOld === 'no')>
        <label class="form-check-label" for="attachments_has_no">{{ __('dar_attachments_no') }}</label>
    </div>
    <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="attachments_has" id="attachments_has_na" value=""
            @checked($attOld === '')>
        <label class="form-check-label" for="attachments_has_na">{{ __('dar_attachments_unspecified') }}</label>
    </div>
</div>
<div class="mb-3">
    {{ Form::label('attachments_note', __('dar_attachments_note'), ['class' => 'form-label']) }}
    {{ Form::textarea('attachments_note', old('attachments_note', $documentRequest->attachments_note), ['class' => 'form-control', 'rows' => 2]) }}
</div>

<h6 class="text-primary">{{ __('dar_section_signatures') }}</h6>
<div class="row">
    <div class="col-md-4 mb-3">
        {{ Form::label('requester_name', __('dar_requester'), ['class' => 'form-label']) }}
        {{ Form::text('requester_name', old('requester_name', $documentRequest->requester_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        {{ Form::label('reviewer_name', __('dar_reviewer'), ['class' => 'form-label']) }}
        {{ Form::text('reviewer_name', old('reviewer_name', $documentRequest->reviewer_name), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-4 mb-3">
        {{ Form::label('approver_name', __('dar_approver'), ['class' => 'form-label']) }}
        {{ Form::text('approver_name', old('approver_name', $documentRequest->approver_name), ['class' => 'form-control']) }}
    </div>
</div>

<hr class="my-3">

<h6 class="text-primary">{{ __('dar_section_distribution') }}</h6>
<div class="table-responsive mb-2">
    <table class="table table-bordered align-middle">
        <thead class="table-light">
            <tr>
                <th style="width: 48px;">{{ __('dar_dist_no') }}</th>
                <th>{{ __('dar_dist_recipient') }}</th>
                <th>{{ __('dar_dist_department') }}</th>
                <th style="width: 140px;">{{ __('dar_receive_short') }}</th>
                <th style="width: 140px;">{{ __('dar_return_short') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($distributionRows as $idx => $dr)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        <input type="text" name="distribution_rows[{{ $idx }}][recipient_name]"
                            value="{{ $dr['recipient_name'] ?? '' }}" class="form-control form-control-sm">
                    </td>
                    <td>
                        <input type="text" name="distribution_rows[{{ $idx }}][department]"
                            value="{{ $dr['department'] ?? '' }}" class="form-control form-control-sm">
                    </td>
                    <td>
                        <input type="date" name="distribution_rows[{{ $idx }}][receive_date]"
                            value="{{ $dr['receive_date'] ?? '' }}" class="form-control form-control-sm">
                    </td>
                    <td>
                        <input type="date" name="distribution_rows[{{ $idx }}][return_date]"
                            value="{{ $dr['return_date'] ?? '' }}" class="form-control form-control-sm">
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
