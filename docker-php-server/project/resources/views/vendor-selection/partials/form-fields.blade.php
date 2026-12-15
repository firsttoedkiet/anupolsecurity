@php
    use Collective\Html\FormFacade as Form;
    /** @var \App\Models\VendorSelection $record */
    $contactsData = old('contacts');
    if ($contactsData === null || ! is_array($contactsData)) {
        $contactsData = $contacts ?? \App\Models\VendorSelection::defaultContactRows();
    }
    while (count($contactsData) < \App\Models\VendorSelection::CONTACT_ROW_COUNT) {
        $contactsData[] = ['contact_name' => '', 'department' => '', 'phone' => '', 'email' => ''];
    }
    $evalData = old('evaluations');
    if ($evalData === null || ! is_array($evalData)) {
        $evalData = $evaluations ?? \App\Models\VendorSelection::defaultEvaluationRows();
    }
    while (count($evalData) < \App\Models\VendorSelection::EVALUATION_COUNT) {
        $evalData[] = ['result' => 'na', 'remarks' => ''];
    }
@endphp

<h6 class="border-bottom pb-2 mb-3">{{ __('vendor_selection_section_vendor') }}</h6>
<div class="row">
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_company') }} <span class="text-danger">*</span></label>
        {{ Form::text('company_name', old('company_name', $record->company_name), ['class' => 'form-control', 'required' => true, 'maxlength' => 500]) }}
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_address') }}</label>
        {{ Form::textarea('address', old('address', $record->address), ['class' => 'form-control', 'rows' => 3, 'maxlength' => 8000]) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_phone') }}</label>
        {{ Form::text('phone', old('phone', $record->phone), ['class' => 'form-control', 'maxlength' => 80]) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_fax') }}</label>
        {{ Form::text('fax', old('fax', $record->fax ?? ''), ['class' => 'form-control', 'maxlength' => 80]) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_year_established') }}</label>
        {{ Form::text('year_established', old('year_established', $record->year_established), ['class' => 'form-control', 'maxlength' => 32]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_business_type') }}</label>
        {{ Form::text('business_type', old('business_type', $record->business_type), ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_products_services') }}</label>
        {{ Form::textarea('products_services', old('products_services', $record->products_services), ['class' => 'form-control', 'rows' => 3, 'maxlength' => 8000]) }}
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_capacity') }}</label>
        {{ Form::text('capacity_description', old('capacity_description', $record->capacity_description), ['class' => 'form-control', 'maxlength' => 2000]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_fb_line') }}</label>
        {{ Form::text('social_fb_line', old('social_fb_line', $record->social_fb_line ?? ''), ['class' => 'form-control', 'maxlength' => 255, 'placeholder' => __('vendor_selection_fb_line_placeholder')]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_score_grade') }}</label>
        {{ Form::text('score_grade', old('score_grade', $record->score_grade ?? ''), ['class' => 'form-control', 'maxlength' => 64]) }}
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">{{ __('vendor_selection_section_contacts') }}</h6>
<div class="table-responsive">
    <table class="table table-bordered align-middle">
        <thead class="table-light">
            <tr>
                <th style="width:48px">#</th>
                <th>{{ __('vendor_selection_col_contact_name') }}</th>
                <th>{{ __('vendor_selection_col_department') }}</th>
                <th>{{ __('vendor_selection_col_phone') }}</th>
                <th>{{ __('vendor_selection_col_email') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($contactsData as $i => $_c)
                @php
                    $_c = is_array($_c) ? $_c : [];
                    $cn = old("contacts.$i.contact_name", $_c['contact_name'] ?? '');
                    $dp = old("contacts.$i.department", $_c['department'] ?? '');
                    $ph = old("contacts.$i.phone", $_c['phone'] ?? '');
                    $em = old("contacts.$i.email", $_c['email'] ?? '');
                @endphp
                @if ($i < \App\Models\VendorSelection::CONTACT_ROW_COUNT)
                    <tr>
                        <td class="text-muted">{{ $loop->iteration }}</td>
                        <td>{{ Form::text("contacts[$i][contact_name]", $cn, ['class' => 'form-control', 'maxlength' => 255]) }}</td>
                        <td>{{ Form::text("contacts[$i][department]", $dp, ['class' => 'form-control', 'maxlength' => 255]) }}</td>
                        <td>{{ Form::text("contacts[$i][phone]", $ph, ['class' => 'form-control', 'maxlength' => 80]) }}</td>
                        <td>{{ Form::email("contacts[$i][email]", $em, ['class' => 'form-control', 'maxlength' => 255]) }}</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">{{ __('vendor_selection_section_attachments') }}</h6>
<div class="row">
    @php $aCert = old('attach_certification'); $chkCert = $aCert !== null ? (bool) $aCert : (bool) $record->attach_certification; @endphp
    <div class="col-md-6 mb-2">
        <label class="form-label d-block">{{ __('vendor_selection_attach_certification') }}</label>
        {{ Form::checkbox('attach_certification', '1', $chkCert, ['class' => 'form-check-input', 'id' => 'vs_att_cert']) }}
    </div>
    @php $aVat = old('attach_vat'); $chkVat = $aVat !== null ? (bool) $aVat : (bool) $record->attach_vat; @endphp
    <div class="col-md-6 mb-2">
        <label class="form-label d-block">{{ __('vendor_selection_attach_vat') }}</label>
        {{ Form::checkbox('attach_vat', '1', $chkVat, ['class' => 'form-check-input', 'id' => 'vs_att_vat']) }}
    </div>
    @php $aId = old('attach_id_card'); $chkId = $aId !== null ? (bool) $aId : (bool) $record->attach_id_card; @endphp
    <div class="col-md-6 mb-2">
        <label class="form-label d-block">{{ __('vendor_selection_attach_id_card') }}</label>
        {{ Form::checkbox('attach_id_card', '1', $chkId, ['class' => 'form-check-input', 'id' => 'vs_att_id']) }}
    </div>
    @php $aOth = old('attach_other'); $chkOth = $aOth !== null ? (bool) $aOth : (bool) $record->attach_other; @endphp
    <div class="col-md-6 mb-2">
        <label class="form-label d-block">{{ __('vendor_selection_attach_other') }}</label>
        {{ Form::checkbox('attach_other', '1', $chkOth, ['class' => 'form-check-input', 'id' => 'vs_att_other']) }}
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('vendor_selection_attach_other_specify') }}</label>
        {{ Form::text('attach_other_specify', old('attach_other_specify', $record->attach_other_specify), ['class' => 'form-control', 'maxlength' => 500, 'placeholder' => __('ระบุ')]) }}
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_informant') }} <span class="text-danger">*</span></label>
        {{ Form::text('informant_name', old('informant_name', $record->informant_name), ['class' => 'form-control', 'required' => true, 'maxlength' => 255]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('vendor_selection_field_informant_date') }} <span class="text-danger">*</span></label>
        {{ Form::date('informant_date', old('informant_date', $record->informant_date ? $record->informant_date->format('Y-m-d') : date('Y-m-d')), ['class' => 'form-control', 'required' => true]) }}
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">{{ __('vendor_selection_section_evaluation') }}</h6>
<p class="small text-muted">{{ __('vendor_selection_eval_rule_note') }}</p>
<div class="table-responsive">
    <table class="table table-bordered align-middle small">
        <thead class="table-light">
            <tr class="text-center">
                <th style="width:44px">{{ __('vendor_selection_eval_no') }}</th>
                <th>{{ __('vendor_selection_eval_criterion') }}</th>
                <th style="width:74px">{{ __('vendor_selection_eval_pass_col') }}</th>
                <th style="width:74px">{{ __('vendor_selection_eval_fail_col') }}</th>
                <th style="width:90px">{{ __('vendor_selection_eval_na_col') }}</th>
                <th>{{ __('vendor_selection_eval_remarks') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($evalData as $i => $__ev)
                @php
                    $__ev = is_array($__ev) ? $__ev : [];
                    $res = old("evaluations.$i.result", $__ev['result'] ?? 'na');
                    $rem = old("evaluations.$i.remarks", $__ev['remarks'] ?? '');
                    $critKey = 'vendor_selection_criterion_' . ($i + 1);
                @endphp
                @if ($i < \App\Models\VendorSelection::EVALUATION_COUNT)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td>{{ __($critKey) }}</td>
                        <td class="text-center">
                            {{ Form::radio("evaluations[$i][result]", 'pass', $res === 'pass') }}
                        </td>
                        <td class="text-center">
                            {{ Form::radio("evaluations[$i][result]", 'fail', $res === 'fail') }}
                        </td>
                        <td class="text-center">
                            {{ Form::radio("evaluations[$i][result]", 'na', $res === 'na') }}
                        </td>
                        <td>{{ Form::text("evaluations[$i][remarks]", $rem, ['class' => 'form-control form-control-sm', 'maxlength' => 2000]) }}</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">{{ __('vendor_selection_section_summary') }}</h6>
@php
    $sel = old('selection_result', $record->selection_result);
@endphp
<div class="mb-2">
    <label class="form-label">{{ __('vendor_selection_section_summary') }}</label>
    <div class="d-flex flex-wrap gap-3 align-items-center">
        <label class="mb-0">
            {{ Form::radio('selection_result', 'pass', $sel === 'pass', ['id' => 'vs_sr_pass']) }}
            {{ __('vendor_selection_summary_pass') }}
        </label>
        <label class="mb-0">
            {{ Form::radio('selection_result', 'fail', $sel === 'fail', ['id' => 'vs_sr_fail']) }}
            {{ __('vendor_selection_summary_fail') }}
        </label>
    </div>
</div>
<div class="mb-3">
    <label class="form-label">{{ __('vendor_selection_field_decision_reason') }}</label>
    {{ Form::textarea('selection_reason', old('selection_reason', $record->selection_reason), ['class' => 'form-control', 'rows' => 4, 'maxlength' => 8000]) }}
</div>
