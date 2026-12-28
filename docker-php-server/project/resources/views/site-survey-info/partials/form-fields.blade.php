@php
    use Collective\Html\FormFacade as Form;
    $r = $record ?? null;
@endphp
<div class="mb-3">
    <label class="form-label">{{ __('ssi_field_establishment_name') }}</label>
    {{ Form::text('establishment_name', old('establishment_name', $r->establishment_name ?? ''), ['class' => 'form-control']) }}
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label" for="ssi_survey_date">{{ __('ssi_field_survey_date') }}</label>
        {{ Form::date('survey_date', old('survey_date', $r?->survey_date?->format('Y-m-d')), ['class' => 'form-control', 'id' => 'ssi_survey_date', 'lang' => 'th']) }}
        <div class="form-text d-flex flex-wrap justify-content-between gap-1">
            <span>{{ __('รูปแบบวันที่: วว/ดด/ปปปป (คลิกไอคอนปฏิทินเพื่อเลือกวันที่)') }}</span>
            <span id="ssi_survey_date_thai_preview" class="fw-semibold text-primary">
                @if (old('survey_date', $r?->survey_date?->format('Y-m-d')))
                    {{ __('วันที่เลือก') }}: {{ dateFormatThaiBuddhist(old('survey_date', $r?->survey_date?->format('Y-m-d'))) }}
                @endif
            </span>
        </div>
    </div>
</div>
<script>
    (function () {
        var thaiMonths = ['มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
        function updateSurveyDateThaiPreview() {
            var input = document.getElementById('ssi_survey_date');
            var preview = document.getElementById('ssi_survey_date_thai_preview');
            if (!input || !preview) return;
            var val = (input.value || '').trim();
            var m = val.match(/^(\d{4})-(\d{2})-(\d{2})$/);
            if (!m) {
                preview.textContent = '';
                return;
            }
            var yearTh = parseInt(m[1], 10) + 543;
            var monthIdx = parseInt(m[2], 10) - 1;
            var day = m[3];
            preview.textContent = '{{ __('วันที่เลือก') }}: ' + day + ' ' + (thaiMonths[monthIdx] || m[2]) + ' ' + yearTh;
        }
        document.addEventListener('DOMContentLoaded', function () {
            var input = document.getElementById('ssi_survey_date');
            if (!input) return;
            input.addEventListener('change', updateSurveyDateThaiPreview);
            input.addEventListener('input', updateSurveyDateThaiPreview);
            updateSurveyDateThaiPreview();
        });
    })();
</script>
<div class="mb-3">
    <label class="form-label">{{ __('ssi_field_location') }}</label>
    {{ Form::textarea('location', old('location', $r->location ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('ssi_field_employer_representative') }}</label>
        {{ Form::text('employer_representative', old('employer_representative', $r->employer_representative ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('ssi_field_representative_phone') }}</label>
        {{ Form::text('representative_phone', old('representative_phone', $r->representative_phone ?? ''), ['class' => 'form-control']) }}
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('ssi_field_contact_person') }}</label>
        {{ Form::text('contact_person', old('contact_person', $r->contact_person ?? ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('ssi_field_contact_phone') }}</label>
        {{ Form::text('contact_phone', old('contact_phone', $r->contact_phone ?? ''), ['class' => 'form-control']) }}
    </div>
</div>

<hr class="my-4">
<p class="small text-muted mb-3">{{ __('site survey info title') }}</p>

@php
    $selectedEstablishmentType = (string) old('establishment_type', $r->establishment_type ?? '');
    $placeTypeOptions = \App\Models\WebsiteQuoteRequest::PLACE_TYPES;
    $presetPlaceTypeOptions = array_diff_key($placeTypeOptions, ['อื่นๆ' => '']);
    $isOtherEstablishmentType = $selectedEstablishmentType === 'อื่นๆ' || ($selectedEstablishmentType !== '' && !array_key_exists($selectedEstablishmentType, $presetPlaceTypeOptions));
    $selectEstablishmentValue = $isOtherEstablishmentType ? 'อื่นๆ' : $selectedEstablishmentType;
    $otherEstablishmentVal = (string) old('establishment_type_other', ($isOtherEstablishmentType && $selectedEstablishmentType !== 'อื่นๆ') ? $selectedEstablishmentType : '');
@endphp
<div class="mb-3">
    <label class="form-label"><span class="me-1">1.</span>{{ __('ssi_q1') }}</label>
    <select name="establishment_type" id="ssi_establishment_type" class="form-control basic-select" data-placeholder="{{ __('เลือกประเภทสถานที่') }}">
        <option value="">{{ __('เลือกประเภทสถานที่') }}</option>
        @foreach ($placeTypeOptions as $ptKey => $ptLabel)
            <option value="{{ $ptKey }}" @selected($selectEstablishmentValue === (string) $ptKey)>{{ __($ptLabel) }}</option>
        @endforeach
    </select>
    <div id="ssi_establishment_type_other_wrap" class="mt-2{{ $isOtherEstablishmentType ? '' : ' d-none' }}">
        <input type="text" name="establishment_type_other" id="ssi_establishment_type_other"
            class="form-control{{ $errors->has('establishment_type_other') ? ' is-invalid' : '' }}"
            value="{{ $otherEstablishmentVal }}" maxlength="500"
            placeholder="{{ __('ระบุประเภทสถานที่อื่นๆ') }}"
            {{ $isOtherEstablishmentType ? 'required' : 'disabled' }}>
        @error('establishment_type_other')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>
<script>
    (function () {
        function syncSsiPlaceTypeOther() {
            var sel = document.getElementById('ssi_establishment_type');
            var wrap = document.getElementById('ssi_establishment_type_other_wrap');
            var inp = document.getElementById('ssi_establishment_type_other');
            if (!sel || !wrap || !inp) return;
            var isOther = sel.value === 'อื่นๆ';
            wrap.classList.toggle('d-none', !isOther);
            inp.disabled = !isOther;
            inp.required = isOther;
            if (isOther && document.activeElement !== inp) {
                setTimeout(function () { inp.focus(); }, 50);
            }
        }
        document.addEventListener('DOMContentLoaded', function () {
            var sel = document.getElementById('ssi_establishment_type');
            if (!sel) return;
            sel.addEventListener('change', syncSsiPlaceTypeOther);
            if (window.jQuery) {
                window.jQuery(sel).on('change select2:select', syncSsiPlaceTypeOther);
            }
        });
    })();
</script>
<div class="mb-3">
    <label class="form-label"><span class="me-1">2.</span>{{ __('ssi_q2') }}</label>
    {{ Form::text('area_size', old('area_size', $r->area_size ?? ''), ['class' => 'form-control']) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">3.</span>{{ __('ssi_q3') }}</label>
    {{ Form::textarea('building_percentage_info', old('building_percentage_info', $r->building_percentage_info ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">4.</span>{{ __('ssi_q4') }}</label>
    {{ Form::textarea('entrance_exit_info', old('entrance_exit_info', $r->entrance_exit_info ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">5.</span>{{ __('ssi_q5') }}</label>
    {{ Form::textarea('restricted_areas', old('restricted_areas', $r->restricted_areas ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">6.</span>{{ __('ssi_q6') }}</label>
    {{ Form::text('fence_wall_details', old('fence_wall_details', $r->fence_wall_details ?? ''), ['class' => 'form-control']) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">7.</span>{{ __('ssi_q7') }}</label>
    {{ Form::text('building_count', old('building_count', $r->building_count ?? ''), ['class' => 'form-control']) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">8.</span>{{ __('ssi_q8') }}</label>
    {{ Form::text('energy_source', old('energy_source', $r->energy_source ?? ''), ['class' => 'form-control']) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">9.</span>{{ __('ssi_q9') }}</label>
    {{ Form::text('resident_employee_count', old('resident_employee_count', $r->resident_employee_count ?? ''), ['class' => 'form-control']) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">10.</span>{{ __('ssi_q10') }}</label>
    {{ Form::text('security_guard_count', old('security_guard_count', $r->security_guard_count ?? ''), ['class' => 'form-control']) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">11.</span>{{ __('ssi_q11') }}</label>
    {{ Form::text('property_loss_history', old('property_loss_history', $r->property_loss_history ?? ''), ['class' => 'form-control']) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">12.</span>{{ __('ssi_q12') }}</label>
    {{ Form::text('internal_construction_status', old('internal_construction_status', $r->internal_construction_status ?? ''), ['class' => 'form-control']) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">13.</span>{{ __('ssi_q13') }}</label>
    {{ Form::textarea('external_connection_details', old('external_connection_details', $r->external_connection_details ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">14.</span>{{ __('ssi_q14') }}</label>
    {{ Form::textarea('local_influence_impact', old('local_influence_impact', $r->local_influence_impact ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">15.</span>{{ __('ssi_q15') }}</label>
    {{ Form::textarea('establishment_policy', old('establishment_policy', $r->establishment_policy ?? ''), ['class' => 'form-control', 'rows' => 3]) }}
</div>

<hr class="my-4">
<h6 class="mb-3">{{ __('site survey info section security') }}</h6>

<div class="mb-3">
    <label class="form-label"><span class="me-1">16.</span>{{ __('ssi_q16') }}</label>
    {{ Form::textarea('barrier_use', old('barrier_use', $r->barrier_use ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">17.</span>{{ __('ssi_q17') }}</label>
    {{ Form::textarea('lighting', old('lighting', $r->lighting ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">18.</span>{{ __('ssi_q18') }}</label>
    {{ Form::textarea('communication', old('communication', $r->communication ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">19.</span>{{ __('ssi_q19') }}</label>
    {{ Form::textarea('alarm_system', old('alarm_system', $r->alarm_system ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">20.</span>{{ __('ssi_q20') }}</label>
    {{ Form::textarea('training_focus', old('training_focus', $r->training_focus ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">21.</span>{{ __('ssi_q21') }}</label>
    {{ Form::textarea('person_vehicle_control', old('person_vehicle_control', $r->person_vehicle_control ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">22.</span>{{ __('ssi_q22') }}</label>
    {{ Form::textarea('inspection_measures', old('inspection_measures', $r->inspection_measures ?? ''), ['class' => 'form-control', 'rows' => 3]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">23.</span>{{ __('ssi_q23') }}</label>
    {{ Form::textarea('record_keeping', old('record_keeping', $r->record_keeping ?? ''), ['class' => 'form-control', 'rows' => 3]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">24.</span>{{ __('ssi_q24') }}</label>
    {{ Form::textarea('vulnerable_points', old('vulnerable_points', $r->vulnerable_points ?? ''), ['class' => 'form-control', 'rows' => 3]) }}
</div>
<div class="mb-3">
    <label class="form-label"><span class="me-1">25.</span>{{ __('ssi_q25') }}</label>
    @if ($r && $r->location_map_path)
        @php $mapUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($r->location_map_path); @endphp
        <div class="mb-2"><img src="{{ $mapUrl }}" alt="" class="img-fluid border rounded" style="max-height: 200px;"></div>
    @endif
    <input type="file" name="location_map" class="form-control" accept="image/jpeg,image/png,image/webp,image/jpg">
    @if ($r && $r->location_map_path)
        <div class="form-check mt-2">
            {{ Form::checkbox('remove_location_map', '1', old('remove_location_map'), ['class' => 'form-check-input', 'id' => 'ssi_remove_map']) }}
            <label class="form-check-label" for="ssi_remove_map">{{ __('site survey info remove map') }}</label>
        </div>
    @endif
</div>

<hr class="my-4">
<div class="mb-3">
    <label class="form-label">{{ __('ssi_field_surveyor_name') }}</label>
    {{ Form::text('surveyor_name', old('surveyor_name', $r->surveyor_name ?? ''), ['class' => 'form-control']) }}
</div>
<div class="mb-2">
    <label class="form-label d-block">{{ __('site survey info surveyor signature') }}</label>
    <p class="small text-muted mb-1">{{ __('csf_signature_pad_hint') }}</p>
    @include('partials.signature-pad-inline', [
        'roleKey' => 'surveyor',
        'existingPath' => $r->surveyor_signature_image ?? null,
    ])
</div>
