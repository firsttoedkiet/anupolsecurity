@extends('layouts.app')
@section('page-title')
    {{ __('สร้างใบเสนอราคา') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('แดชบอร์ด') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('quotation.index') }}">{{ __('ใบเสนอราคา') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('สร้างใบเสนอราคา') }}</li>
@endsection
@push('script-page')
@include('quotation.partials.position-check')
<script>
    $(document).on('click', '.item_remove', function() {
        if ($(this).closest('.card-body').find('.quotation-item').length > 1) {
            $(this).closest('.quotation-item').remove();
        }
    });
    $(document).on('click', '.item_clone', function() {
        var clone = $(this).closest('.card').find('.quotation-item').first().clone();
        clone.find('select[name="position[]"]').val('');
        clone.find('input[name="day_shift_count[]"]').val('0');
        clone.find('input[name="night_shift_count[]"]').val('0');
        clone.find('input[name="total_count[]"]').val('0');
        clone.find('input[name="price_per_person[]"]').val('0');
        clone.find('input[name="price_per_month[]"]').val('0');
        clone.find('input[name="cost_per_month[]"]').val('');
        clone.find('.working-day-select').val('จันทร์ - อาทิตย์');
        clone.find('.working-hours-select').val('07.00-19.00 น. และ 19.00-07.00 น.');
        clone.find('.working-day-custom, .working-hours-custom').hide().val('');
        clone.find('.working-day-value').val('จันทร์ - อาทิตย์');
        clone.find('.working-hours-value').val('07.00-19.00 น. และ 19.00-07.00 น.');
        clone.appendTo('.quotation-items');
    });
    function syncWorkingField(row, type) {
        var select = row.find('.working-' + type + '-select');
        var custom = row.find('.working-' + type + '-custom');
        var hidden = row.find('.working-' + type + '-value');
        if (select.val() === '__other__') {
            custom.show();
            hidden.val(custom.val());
        } else {
            custom.hide().val('');
            hidden.val(select.val());
        }
    }
    $(document).on('change', '.working-day-select, .working-hours-select', function() {
        var row = $(this).closest('.quotation-item');
        var type = $(this).data('target');
        syncWorkingField(row, type);
    });
    $(document).on('input', '.working-day-custom, .working-hours-custom', function() {
        var row = $(this).closest('.quotation-item');
        var type = $(this).hasClass('working-day-custom') ? 'day' : 'hours';
        row.find('.working-' + type + '-value').val($(this).val());
    });
    function calcPricePerMonth(row) {
        var total = parseInt(row.find('input[name="total_count[]"]').val()) || 0;
        var pricePerson = parseFloat(row.find('input[name="price_per_person[]"]').val()) || 0;
        var priceMonth = total * pricePerson;
        row.find('input[name="price_per_month[]"]').val(priceMonth.toFixed(2));
    }
    $(document).on('input', 'input[name="day_shift_count[]"], input[name="night_shift_count[]"]', function() {
        var row = $(this).closest('.quotation-item');
        var day = parseInt(row.find('input[name="day_shift_count[]"]').val()) || 0;
        var night = parseInt(row.find('input[name="night_shift_count[]"]').val()) || 0;
        row.find('input[name="total_count[]"]').val(day + night);
        calcPricePerMonth(row);
    });
    $(document).on('input', 'input[name="price_per_person[]"]', function() {
        calcPricePerMonth($(this).closest('.quotation-item'));
    });
    $(document).on('change', 'input[name="location_type"]', function() {
        var isBranch = $(this).val() === 'branch';
        $('#branch_detail_wrap').toggle(isBranch);
        if (!isBranch) $('#branch_detail_wrap input').val('');
    });
    function updateRatesCardTitle() {
        var el = $('#rates_card_title');
        if (!el.length) return;
        var withVat = $('input[name="vat_included"]:checked').val() === '1';
        el.text(withVat ? el.data('title-with') : el.data('title-without'));
    }
    $(document).on('change', 'input[name="vat_included"]', updateRatesCardTitle);
    $(document).ready(function() {
        if ($('input[name="location_type"]:checked').val() === 'branch') $('#branch_detail_wrap').show();
        else $('#branch_detail_wrap').hide();
        updateRatesCardTitle();
    });
    $(document).on('click', '.equipment_remove', function() {
        if ($('.equipment-row').length > 1) $(this).closest('.equipment-row').remove();
        renumberEquipment();
    });
    $(document).on('click', '.equipment_clone', function() {
        var row = $(this).closest('.card').find('.equipment-row').first().clone();
        row.find('input').val('');
        row.appendTo('.equipment-items');
        renumberEquipment();
    });
    function renumberEquipment() {
        $('.equipment-row').each(function(i) { $(this).find('.equipment-no').text(i + 1); });
    }
    $(document).on('change', '#quotation_client_id', function() {
        var $opt = $(this).find('option:selected');
        var clientId = $opt.data('client-id');
        if (!clientId) return;
        $.getJSON('{{ url('marketing/clients') }}/' + clientId + '/summary-json', function(data) {
            if (data.name && !$('input[name="customer_name"]').val()) {
                $('input[name="customer_name"]').val(data.name);
            } else if (data.name) {
                $('input[name="customer_name"]').val(data.name);
            }
            if (data.address) $('textarea[name="office_address"]').val(data.address);
            if (data.email) $('input[name="email"]').val(data.email);
            if (data.tax_id) $('input[name="tax_id"]').val(data.tax_id);
            if (data.contact_person) $('input[name="contact_person"]').val(data.contact_person);
        });
    });
</script>
@endpush
@section('content')
<div class="row">
    <div class="col-sm-12">
        {{ Form::open(['route' => 'quotation.store', 'method' => 'post', 'files' => true]) }}
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">{{ __('ใบเสนอราคา') }}</h5>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="quotation-form-left">
                            <div class="mb-4">
                                <label class="form-label">{{ __('เลขที่ใบเสนอราคา') }}</label>
                                <input type="text" class="form-control" readonly value="{{ previewQuotationPrefix() }}" name="quotation_prefix_id">
                                <small class="text-muted">{{ __('เลขที่จริงจะออกเมื่อบันทึก') }}</small>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('เลือกลูกค้าในระบบ') }}</label>
                                <select name="client_id" id="quotation_client_id" class="form-control basic-select" data-placeholder="{{ __('เลือกลูกค้า') }}">
                                    <option value="0">{{ __('-- ลูกค้าใหม่ / ยังไม่ผูก --') }}</option>
                                    @foreach(($clients ?? []) as $c)
                                        <option value="{{ $c->user_id }}" data-client-id="{{ $c->client_id }}" @selected((string) old('client_id', $sourceSurvey?->client?->user_id ?? '') === (string) $c->user_id)>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                                @if (!empty($sourceSurvey))
                                    <input type="hidden" name="site_survey_info_id" value="{{ $sourceSurvey->id }}">
                                    <div class="alert alert-info py-2 px-3 mt-2 mb-0 small">
                                        <strong>{{ __('ข้อมูลต้นทางจากใบสำรวจ') }} {{ $sourceSurvey->survey_no ?: ('SUR-' . $sourceSurvey->id) }}:</strong>
                                        {{ $sourceSurvey->establishment_name }} | {{ __('กำลังพล') }} {{ $sourceSurvey->guard_headcount ?: '-' }} {{ __('คน') }} | {{ __('กะ') }}: {{ $sourceSurvey->shift_info ?: '-' }}
                                        @if ($sourceSurvey->equipment_notes) | {{ __('อุปกรณ์') }}: {{ $sourceSurvey->equipment_notes }} @endif
                                    </div>
                                @endif
                            </div>
                            @php
                                $companyProfileTemplates = collect();
                                if (\Illuminate\Support\Facades\Schema::hasTable('document_templates')) {
                                    $companyProfileTemplates = \App\Models\DocumentTemplate::with('currentVersion')
                                        ->where('parent_id', parentId())
                                        ->where('doc_type', \App\Models\DocumentTemplate::DOC_TYPE_COMPANY_PROFILE)
                                        ->where('is_active', true)
                                        ->whereNotNull('current_version_id')
                                        ->orderByDesc('id')
                                        ->get();
                                }
                            @endphp
                            <div class="mb-4">
                                <label class="form-label">{{ __('ข้อมูลแนะนำบริษัทที่แนบ') }}</label>
                                <select name="company_profile_version_id" id="quotation_company_profile_version_id" class="form-control basic-select" data-placeholder="{{ __('เลือกข้อมูลแนะนำบริษัท') }}">
                                    <option value="">-- {{ __('ไม่แนบข้อมูลแนะนำบริษัท') }} --</option>
                                    @foreach($companyProfileTemplates as $tpl)
                                        @if($tpl->currentVersion)
                                            <option value="{{ $tpl->currentVersion->id }}" @selected((string) old('company_profile_version_id') === (string) $tpl->currentVersion->id)>
                                                {{ $tpl->name }} (v{{ $tpl->currentVersion->version_no }})
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('ชื่อลูกค้า') }}</label>
                                {!! Form::text('customer_name', old('customer_name', $surveyPrefill['customer_name'] ?? null), ['class' => 'form-control', 'required' => 'required', 'placeholder' => __('กรอกชื่อลูกค้า')]) !!}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('ที่อยู่สำนักงาน') }}</label>
                                {!! Form::textarea('office_address', old('office_address', $surveyPrefill['office_address'] ?? null), ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('กรอกที่อยู่สำนักงาน')]) !!}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('สถานที่ปฏิบัติงาน') }}</label>
                                {!! Form::textarea('work_location', old('work_location', $surveyPrefill['work_location'] ?? null), ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('กรอกสถานที่ปฏิบัติงาน')]) !!}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('เลขประจำตัวผู้เสียภาษี') }}</label>
                                {!! Form::text('tax_id', old('tax_id', $surveyPrefill['tax_id'] ?? null), ['class' => 'form-control']) !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="quotation-form-right">
                            <div class="mb-4">
                                <label class="form-label">{{ __('วันที่') }}</label>
                                {{ Form::date('quotation_date', old('quotation_date', date('Y-m-d')), ['class' => 'form-control', 'required' => 'required', 'lang' => 'th']) }}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('ผู้ติดต่อ') }}</label>
                                {!! Form::text('contact_person', old('contact_person', $surveyPrefill['contact_person'] ?? null), ['class' => 'form-control']) !!}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('ประเภทสถานที่ตั้ง') }}</label>
                                <div class="border rounded p-3 bg-light">
                                    <div class="form-check mb-2">
                                        {{ Form::radio('location_type', 'head_office', true, ['class' => 'form-check-input', 'id' => 'loc_head']) }}
                                        <label class="form-check-label" for="loc_head">{{ __('สำนักงานใหญ่') }}</label>
                                    </div>
                                    <div class="form-check">
                                        {{ Form::radio('location_type', 'branch', false, ['class' => 'form-check-input', 'id' => 'loc_branch']) }}
                                        <label class="form-check-label" for="loc_branch">{{ __('สาขา') }}</label>
                                    </div>
                                    <div id="branch_detail_wrap" class="mt-2" style="display:none">
                                        {!! Form::text('branch_detail', null, ['class' => 'form-control', 'placeholder' => __('รายละเอียดสาขา')]) !!}
                                    </div>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('อีเมล') }}</label>
                                {!! Form::email('email', old('email', $surveyPrefill['email'] ?? null), ['class' => 'form-control']) !!}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('ภาษีมูลค่าเพิ่ม (VAT)') }}</label>
                                <div class="border rounded p-3 bg-light">
                                    <div class="form-check mb-2">
                                        {{ Form::radio('vat_included', '1', true, ['class' => 'form-check-input', 'id' => 'vat_yes']) }}
                                        <label class="form-check-label" for="vat_yes">{{ __('รวมภาษีมูลค่าเพิ่ม') }}</label>
                                    </div>
                                    <div class="form-check">
                                        {{ Form::radio('vat_included', '0', false, ['class' => 'form-check-input', 'id' => 'vat_no']) }}
                                        <label class="form-check-label" for="vat_no">{{ __('ไม่รวมภาษีมูลค่าเพิ่ม') }}</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row g-4">
                    <div class="col-12">
                        <div class="mb-4">
                            <label class="form-label">{{ __('หมายเหตุ') }}</label>
                            {!! Form::textarea('notes', old('notes', $surveyPrefill['notes'] ?? null), ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('กรอกหมายเหตุ')]) !!}
                        </div>
                        @include('quotation.partials.footer-notes-fields')
                        <div class="mb-4">
                            <label class="form-label">{{ __('รูปภาพ (อัปโหลดได้หลายไฟล์)') }}</label>
                            {{ Form::file('images[]', ['class' => 'form-control', 'accept' => 'image/*', 'multiple' => true]) }}
                            <small class="text-muted">{{ __('รองรับไฟล์: JPG, PNG, GIF') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0" id="rates_card_title" data-title-with="{{ __('อัตราค่าบริการรักษาความปลอดภัย (รวมภาษีมูลค่าเพิ่ม) ผลัดละ 12 ชม.') }}" data-title-without="{{ __('อัตราค่าบริการรักษาความปลอดภัย (ไม่รวมภาษีมูลค่าเพิ่ม) ผลัดละ 12 ชม.') }}">{{ __('อัตราค่าบริการรักษาความปลอดภัย (รวมภาษีมูลค่าเพิ่ม) ผลัดละ 12 ชม.') }}</h5>
                <a href="javascript:void(0)" class="btn btn-sm btn-secondary item_clone"><i class="ti ti-plus"></i> {{ __('เพิ่มรายการ') }}</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>{{ __('วันปฏิบัติงาน') }}</th>
                                <th>{{ __('เวลาทำงาน') }}</th>
                                <th>{{ __('ตำแหน่ง') }}</th>
                                <th>{{ __('กะกลางวัน') }}</th>
                                <th>{{ __('กะกลางคืน') }}</th>
                                <th>{{ __('ยอดรวม') }}</th>
                                <th>{{ __('ราคา/คน') }}</th>
                                <th>{{ __('ราคา/ต่อเดือน') }}</th>
                                <th>{{ __('Cost/Month') }}</th>
                                <th width="50"></th>
                            </tr>
                        </thead>
                        <tbody class="quotation-items">
                            <tr class="quotation-item">
                                @include('quotation.partials.working-day-cell', ['value' => 'จันทร์ - อาทิตย์'])
                                @include('quotation.partials.working-hours-cell', ['value' => '07.00-19.00 น. และ 19.00-07.00 น.'])
                                <td>{!! Form::select('position[]', $guardTypes, $surveyPrefill['position_id'] ?? null, ['class' => 'form-control form-control-sm']) !!}</td>
                                <td>{!! Form::number('day_shift_count[]', $surveyPrefill['day_shift_count'] ?? 0, ['class' => 'form-control form-control-sm', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('night_shift_count[]', $surveyPrefill['night_shift_count'] ?? 0, ['class' => 'form-control form-control-sm', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('total_count[]', $surveyPrefill['total_count'] ?? 0, ['class' => 'form-control form-control-sm', 'readonly' => true]) !!}</td>
                                <td>{!! Form::number('price_per_person[]', 0, ['data-money-input' => '', 'class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('price_per_month[]', 0, ['data-money-input' => '', 'class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0, 'readonly' => true]) !!}</td>
                                <td>{!! Form::number('cost_per_month[]', null, ['data-money-input' => '', 'class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0, 'placeholder' => __('เว้นว่าง')]) !!}</td>
                                <td><a href="#!" class="text-danger item_remove"><i data-feather="trash-2"></i></a></td>
                            </tr>
                            @if (empty($surveyPrefill))
                            <tr class="quotation-item">
                                @include('quotation.partials.working-day-cell', ['value' => 'จันทร์ - อาทิตย์'])
                                @include('quotation.partials.working-hours-cell', ['value' => '07.00-19.00 น. และ 19.00-07.00 น.'])
                                <td>{!! Form::select('position[]', $guardTypes, null, ['class' => 'form-control form-control-sm']) !!}</td>
                                <td>{!! Form::number('day_shift_count[]', 0, ['class' => 'form-control form-control-sm', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('night_shift_count[]', 0, ['class' => 'form-control form-control-sm', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('total_count[]', 0, ['class' => 'form-control form-control-sm', 'readonly' => true]) !!}</td>
                                <td>{!! Form::number('price_per_person[]', 0, ['data-money-input' => '', 'class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('price_per_month[]', 0, ['data-money-input' => '', 'class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0, 'readonly' => true]) !!}</td>
                                <td>{!! Form::number('cost_per_month[]', null, ['data-money-input' => '', 'class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0, 'placeholder' => __('เว้นว่าง')]) !!}</td>
                                <td><a href="#!" class="text-danger item_remove"><i data-feather="trash-2"></i></a></td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">{{ __('ราคาดังกล่าวข้างต้น รวมอุปกรณ์ ดังนี้') }}</h5>
                <a href="javascript:void(0)" class="btn btn-sm btn-secondary equipment_clone"><i class="ti ti-plus"></i> {{ __('เพิ่มรายการ') }}</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 50px;">{{ __('ลำดับ') }}</th>
                                <th>{{ __('รายการอุปกรณ์ประจำหน่วยงาน') }}</th>
                                <th style="width: 180px;">{{ __('จำนวน') }}</th>
                                <th style="width: 120px;">{{ __('หมายเหตุ') }}</th>
                                <th width="50"></th>
                            </tr>
                        </thead>
                        <tbody class="equipment-items">
                            @php
                                $eqDefaults = !empty($surveyPrefill['equipment_rows'])
                                    ? $surveyPrefill['equipment_rows']
                                    : quotationEquipmentListDefault();
                            @endphp
                            @foreach($eqDefaults as $i => $eq)
                            @include('quotation.partials.equipment-row', ['no' => $i + 1, 'item' => $eq['item'], 'qty' => $eq['qty'], 'remarks' => $eq['remarks'] ?? ''])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body d-flex justify-content-end align-items-center gap-2 py-3">
                <a href="{{ route('quotation.index') }}" class="btn btn-outline-secondary">
                    <i class="ti ti-x me-1"></i>{{ __('ยกเลิก') }}
                </a>
                <button type="submit" class="btn btn-success px-4">
                    <i class="ti ti-device-floppy me-1"></i>{{ __('บันทึก') }}
                </button>
            </div>
        </div>
        {{ Form::close() }}
    </div>
</div>
@endsection
