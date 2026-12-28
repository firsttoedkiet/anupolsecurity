@php
    use Collective\Html\FormFacade as Form;

    $r = $record ?? null;
    $selectedClientId = old('client_id', $r->client_id ?? request()->query('client_id'));
    $selectedLeadId = old('website_quote_request_id', $r->website_quote_request_id ?? request()->query('lead_id'));

    $selectedCustomerLabel = '';
    $selectedCustomerBadge = '';
    $selectedCustomerMeta = '';
    $selectedCustomerIsLead = false;

    if (! empty($selectedClientId)) {
        $existingClient = $r?->client ?? \App\Models\Client::with('users')->find((int) $selectedClientId);
        if ($existingClient) {
            $selectedCustomerLabel = $existingClient->users?->name ?: ('Client #' . $existingClient->id);
            $selectedCustomerBadge = __('ลูกค้าปัจจุบัน');
            $selectedCustomerMeta = implode(' • ', array_filter([
                $existingClient->contact_person ?: $existingClient->authorized_signatory_name,
                $existingClient->contact_phone ?: $existingClient->users?->phone_number,
            ]));
        }
    } elseif (! empty($selectedLeadId) && \Illuminate\Support\Facades\Schema::hasTable('website_quote_requests')) {
        $existingLead = $r?->lead ?? \App\Models\WebsiteQuoteRequest::find((int) $selectedLeadId);
        if ($existingLead) {
            $selectedCustomerIsLead = true;
            $selectedCustomerLabel = $existingLead->company_name ?: ($existingLead->name ?: ('Lead #' . $existingLead->id));
            $selectedCustomerBadge = __('ลูกค้าเป้าหมาย');
            $selectedCustomerMeta = implode(' • ', array_filter([
                $existingLead->name,
                $existingLead->phone,
                $existingLead->place_type,
            ]));
        }
    }

    $selectedEstablishmentType = (string) old('establishment_type', $r->establishment_type ?? '');
    $placeTypeOptions = \App\Models\WebsiteQuoteRequest::PLACE_TYPES;
    $presetPlaceTypeOptions = array_diff_key($placeTypeOptions, ['อื่นๆ' => '']);
    $isOtherEstablishmentType = $selectedEstablishmentType === 'อื่นๆ'
        || ($selectedEstablishmentType !== '' && ! array_key_exists($selectedEstablishmentType, $presetPlaceTypeOptions));
    $selectEstablishmentValue = $isOtherEstablishmentType ? 'อื่นๆ' : $selectedEstablishmentType;
    $otherEstablishmentVal = (string) old(
        'establishment_type_other',
        ($isOtherEstablishmentType && $selectedEstablishmentType !== 'อื่นๆ') ? $selectedEstablishmentType : ''
    );

    $defaultPhone = old('contact_phone', $r->contact_phone ?? ($r->representative_phone ?? ''));
    $defaultDate = old(
        'survey_date',
        $r?->survey_date?->format('Y-m-d') ?? $r?->appointment_at?->format('Y-m-d')
    );
@endphp

{{-- Hidden foreign keys populated by Client Picker Modal (CMK-04) --}}
<input type="hidden" name="client_id" id="ssi_client_id" value="{{ $selectedClientId }}">
<input type="hidden" name="website_quote_request_id" id="ssi_website_quote_request_id" value="{{ $selectedLeadId }}">

{{-- 1. ลูกค้า (Card Modal Picker — CMK-04) --}}
<div class="mb-4">
    <label class="form-label fw-semibold">
        <span class="badge bg-light-primary text-primary me-1">1</span>{{ __('ลูกค้า') }}
    </label>
    <div class="border rounded p-3 bg-light">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="flex-grow-1">
                <div id="ssi_selected_customer_banner" class="{{ $selectedCustomerLabel ? '' : 'd-none' }}">
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <span id="ssi_selected_customer_badge"
                            class="badge {{ $selectedCustomerIsLead ? 'bg-light-warning text-warning' : 'bg-light-primary text-primary' }} me-2">
                            {{ $selectedCustomerBadge }}
                        </span>
                        <strong id="ssi_selected_customer_name" class="text-dark">{{ $selectedCustomerLabel }}</strong>
                    </div>
                    <div id="ssi_selected_customer_meta" class="small text-muted mt-1">{{ $selectedCustomerMeta }}</div>
                </div>
                <div id="ssi_selected_customer_empty" class="text-muted small {{ $selectedCustomerLabel ? 'd-none' : '' }}">
                    <i class="ti ti-address-book me-1"></i>{{ __('ยังไม่ได้เลือกลูกค้าจากระบบ (สามารถเลือกลูกค้าปัจจุบัน/ลูกค้าเป้าหมาย หรือกรอกข้อมูลด้านล่างเองได้)') }}
                </div>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#cmkClientPickerModal">
                    <i class="ti ti-search me-1"></i>{{ __('เลือกลูกค้า / ลูกค้าเป้าหมาย') }}
                </button>
                <button type="button" id="ssi_clear_selected_customer"
                    class="btn btn-outline-secondary btn-sm {{ $selectedCustomerLabel ? '' : 'd-none' }}"
                    title="{{ __('ล้างการเลือกลูกค้า') }}">
                    <i class="ti ti-x"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- 3. ชื่อหน่วยงาน --}}
    <div class="col-md-6 mb-2">
        <label class="form-label fw-semibold" for="ssi_establishment_name">
            <span class="badge bg-light-primary text-primary me-1">3</span>{{ __('ชื่อหน่วยงาน') }}
        </label>
        <input type="text" name="establishment_name" id="ssi_establishment_name"
            class="form-control{{ $errors->has('establishment_name') ? ' is-invalid' : '' }}"
            value="{{ old('establishment_name', $r->establishment_name ?? '') }}"
            maxlength="255" placeholder="{{ __('ระบุชื่อหน่วยงาน / บริษัท / โครงการ') }}">
        @error('establishment_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    {{-- 4. ธุรกิจ --}}
    <div class="col-md-6 mb-2">
        <label class="form-label fw-semibold" for="ssi_establishment_policy">
            <span class="badge bg-light-primary text-primary me-1">4</span>{{ __('ธุรกิจ') }}
        </label>
        <input type="text" name="establishment_policy" id="ssi_establishment_policy"
            class="form-control{{ $errors->has('establishment_policy') ? ' is-invalid' : '' }}"
            value="{{ old('establishment_policy', $r->establishment_policy ?? '') }}"
            maxlength="500" placeholder="{{ __('เช่น ผลิตชิ้นส่วนยานยนต์, อสังหาริมทรัพย์, คลังสินค้า') }}">
        @error('establishment_policy')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    {{-- 5. ประเภทหน่วยงาน (Select2 + conditional อื่นๆ) --}}
    <div class="col-md-6 mb-2">
        <label class="form-label fw-semibold" for="ssi_establishment_type">
            <span class="badge bg-light-primary text-primary me-1">5</span>{{ __('ประเภทหน่วยงาน') }}
        </label>
        <select name="establishment_type" id="ssi_establishment_type" class="form-control basic-select"
            data-placeholder="{{ __('เลือกประเภทสถานที่') }}">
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

    {{-- 10. วันที่ต้องการ --}}
    <div class="col-md-6 mb-2">
        <label class="form-label fw-semibold" for="ssi_survey_date">
            <span class="badge bg-light-primary text-primary me-1">10</span>{{ __('วันที่ต้องการ') }}
        </label>
        {{ Form::date('survey_date', $defaultDate, ['class' => 'form-control', 'id' => 'ssi_survey_date', 'lang' => 'th']) }}
        <div class="form-text d-flex flex-wrap justify-content-between gap-1">
            <span>{{ __('รูปแบบวันที่: วว/ดด/ปปปป (คลิกไอคอนปฏิทินเพื่อเลือกวันที่)') }}</span>
            <span id="ssi_survey_date_thai_preview" class="fw-semibold text-primary">
                @if ($defaultDate)
                    {{ __('วันที่เลือก') }}: {{ dateFormatThaiBuddhist($defaultDate) }}
                @endif
            </span>
        </div>
    </div>

    {{-- 6. สถานที่สำรวจ --}}
    <div class="col-12 mb-2">
        <label class="form-label fw-semibold" for="ssi_location">
            <span class="badge bg-light-primary text-primary me-1">6</span>{{ __('สถานที่สำรวจ') }}
        </label>
        <textarea name="location" id="ssi_location" rows="2"
            class="form-control{{ $errors->has('location') ? ' is-invalid' : '' }}"
            placeholder="{{ __('ระบุที่อยู่ / สถานที่ตั้งหน้างานที่ต้องการให้สายตรวจเข้าสำรวจ') }}">{{ old('location', $r->location ?? '') }}</textarea>
        @error('location')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    {{-- 7. พิกัด (ถ้ามี) --}}
    <div class="col-md-6 mb-2">
        <label class="form-label fw-semibold" for="ssi_latitude">
            <span class="badge bg-light-primary text-primary me-1">7</span>{{ __('พิกัด (ถ้ามี)') }} — Latitude
        </label>
        <input type="text" name="latitude" id="ssi_latitude"
            class="form-control{{ $errors->has('latitude') ? ' is-invalid' : '' }}"
            value="{{ old('latitude', $r->latitude ?? '') }}" placeholder="13.756331">
        @error('latitude')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6 mb-2">
        <label class="form-label fw-semibold" for="ssi_longitude">
            Longitude ({{ __('ถ้ามี') }})
        </label>
        <input type="text" name="longitude" id="ssi_longitude"
            class="form-control{{ $errors->has('longitude') ? ' is-invalid' : '' }}"
            value="{{ old('longitude', $r->longitude ?? '') }}" placeholder="100.501762">
        @error('longitude')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    {{-- 8. ชื่อตัวแทนผู้ว่าจ้าง --}}
    <div class="col-md-6 mb-2">
        <label class="form-label fw-semibold" for="ssi_employer_representative">
            <span class="badge bg-light-primary text-primary me-1">8</span>{{ __('ชื่อตัวแทนผู้ว่าจ้าง') }}
        </label>
        <input type="text" name="employer_representative" id="ssi_employer_representative"
            class="form-control{{ $errors->has('employer_representative') ? ' is-invalid' : '' }}"
            value="{{ old('employer_representative', $r->employer_representative ?? '') }}"
            maxlength="255" placeholder="{{ __('ชื่อ-นามสกุล ผู้ประสานงาน / ตัวแทนผู้ว่าจ้าง') }}">
        @error('employer_representative')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    {{-- 9. เบอร์ติดต่อ --}}
    <div class="col-md-6 mb-2">
        <label class="form-label fw-semibold" for="ssi_contact_phone">
            <span class="badge bg-light-primary text-primary me-1">9</span>{{ __('เบอร์ติดต่อ') }}
        </label>
        <input type="text" name="contact_phone" id="ssi_contact_phone"
            class="form-control{{ $errors->has('contact_phone') ? ' is-invalid' : '' }}"
            value="{{ $defaultPhone }}" maxlength="64" placeholder="{{ __('เช่น 08x-xxx-xxxx') }}">
        @error('contact_phone')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    {{-- 2. รายละเอียดเพิ่มเติม --}}
    <div class="col-12 mb-2">
        <label class="form-label fw-semibold" for="ssi_survey_result_notes">
            <span class="badge bg-light-primary text-primary me-1">2</span>{{ __('รายละเอียดเพิ่มเติม') }}
        </label>
        <textarea name="survey_result_notes" id="ssi_survey_result_notes" rows="3"
            class="form-control{{ $errors->has('survey_result_notes') ? ' is-invalid' : '' }}"
            placeholder="{{ __('ระบุความต้องการเบื้องต้นของลูกค้า ช่วงเวลาที่สะดวกเข้าสำรวจ หรือข้อมูลเพิ่มเติมสำหรับฝ่ายปฏิบัติการ') }}">{{ old('survey_result_notes', $r->survey_result_notes ?? '') }}</textarea>
        @error('survey_result_notes')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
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
            var dateInput = document.getElementById('ssi_survey_date');
            if (dateInput) {
                dateInput.addEventListener('change', updateSurveyDateThaiPreview);
                dateInput.addEventListener('input', updateSurveyDateThaiPreview);
                updateSurveyDateThaiPreview();
            }

            var sel = document.getElementById('ssi_establishment_type');
            if (sel) {
                sel.addEventListener('change', syncSsiPlaceTypeOther);
                if (window.jQuery) {
                    window.jQuery(sel).on('change select2:select', syncSsiPlaceTypeOther);
                }
            }
        });
    })();
</script>

@include('marketing.partials.client-picker-modal')
