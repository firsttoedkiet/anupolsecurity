@extends('layouts.app')
@section('page-title')
    {{ __('แก้ไขใบเสนอราคา') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('quotation.index') }}">{{ __('Quotation') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Edit Quotation') }}</li>
@endsection
@push('script-page')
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
            if (data.name) $('input[name="customer_name"]').val(data.name);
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
        {{ Form::model($quotation, ['route' => ['quotation.update', encrypt($quotation->id)], 'method' => 'PUT', 'files' => true]) }}
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">{{ __('ใบเสนอราคา') }}</h5>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="quotation-form-left">
                            <div class="mb-4">
                                <label class="form-label">{{ __('Quotation No.') }}</label>
                                <input type="text" class="form-control" readonly value="{{ $quotation->quotation_prefix_id }}" name="quotation_prefix_id">
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('เลือกลูกค้าในระบบ (Auto-link)') }}</label>
                                <select name="client_id" id="quotation_client_id" class="form-control basic-select" data-placeholder="{{ __('Select client') }}">
                                    <option value="0">{{ __('-- ลูกค้าใหม่ / ยังไม่ผูก --') }}</option>
                                    @foreach(($clients ?? []) as $c)
                                        <option value="{{ $c->user_id }}" data-client-id="{{ $c->client_id }}" @selected((string) old('client_id', $quotation->client_id) === (string) $c->user_id)>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('Customer Name') }}</label>
                                {!! Form::text('customer_name', $quotation->customer_name, ['class' => 'form-control', 'required' => 'required', 'placeholder' => __('Enter customer name')]) !!}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('Office Address') }}</label>
                                {!! Form::textarea('office_address', $quotation->office_address, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Enter address')]) !!}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('Work Location') }}</label>
                                {!! Form::textarea('work_location', $quotation->work_location, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Enter work location')]) !!}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('Email') }}</label>
                                {!! Form::email('email', $quotation->email, ['class' => 'form-control']) !!}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('Tax ID') }}</label>
                                {!! Form::text('tax_id', $quotation->tax_id, ['class' => 'form-control']) !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="quotation-form-right">
                            <div class="mb-4">
                                <label class="form-label">{{ __('Date') }}</label>
                                {{ Form::date('quotation_date', $quotation->quotation_date, ['class' => 'form-control', 'required' => 'required']) }}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('Contact Person') }}</label>
                                {!! Form::text('contact_person', $quotation->contact_person, ['class' => 'form-control']) !!}
                            </div>
                            <div class="mb-4">
                                <label class="form-label">{{ __('Location Type') }}</label>
                                <div class="border rounded p-3 bg-light">
                                    <div class="form-check mb-2">
                                        {{ Form::radio('location_type', 'head_office', $quotation->location_type == 'head_office', ['class' => 'form-check-input', 'id' => 'loc_head']) }}
                                        <label class="form-check-label" for="loc_head">{{ __('Head Office') }}</label>
                                    </div>
                                    <div class="form-check">
                                        {{ Form::radio('location_type', 'branch', $quotation->location_type == 'branch', ['class' => 'form-check-input', 'id' => 'loc_branch']) }}
                                        <label class="form-check-label" for="loc_branch">{{ __('Branch') }}</label>
                                    </div>
                                    <div id="branch_detail_wrap" class="mt-2" style="display:{{ $quotation->location_type == 'branch' ? 'block' : 'none' }}">
                                        {!! Form::text('branch_detail', $quotation->branch_detail, ['class' => 'form-control', 'placeholder' => __('Branch detail')]) !!}
                                    </div>
                                </div>
                            </div>
                            @php $vatOn = (bool) ($quotation->vat_included ?? true); @endphp
                            <div class="mb-4">
                                <label class="form-label">{{ __('VAT') }}</label>
                                <div class="border rounded p-3 bg-light">
                                    <div class="form-check mb-2">
                                        {{ Form::radio('vat_included', '1', $vatOn, ['class' => 'form-check-input', 'id' => 'vat_yes']) }}
                                        <label class="form-check-label" for="vat_yes">{{ __('With VAT') }}</label>
                                    </div>
                                    <div class="form-check">
                                        {{ Form::radio('vat_included', '0', !$vatOn, ['class' => 'form-check-input', 'id' => 'vat_no']) }}
                                        <label class="form-check-label" for="vat_no">{{ __('Without VAT') }}</label>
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
                            {!! Form::textarea('notes', $quotation->notes ?? null, ['class' => 'form-control', 'rows' => 3, 'placeholder' => __('Enter notes')]) !!}
                        </div>
                        @include('quotation.partials.footer-notes-fields', ['quotation' => $quotation])
                        <div class="mb-4">
                            <label class="form-label">{{ __('Images') }} ({{ __('Multiple uploading allow') }})</label>
                            @if(!empty($quotation->images) && is_array($quotation->images))
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                @foreach($quotation->images as $img)
                                <div class="position-relative">
                                    <img src="{{ Storage::url('upload/quotation/' . $img) }}" alt="" style="height:80px;width:80px;object-fit:cover;border-radius:4px;" class="border">
                                    <a href="{{ route('quotation.image.delete', [encrypt($quotation->id), $img]) }}" class="position-absolute top-0 end-0 btn btn-sm btn-danger py-0 px-1" data-bs-toggle="tooltip" title="{{ __('Delete') }}" onclick="return confirm('{{ __('Are you sure?') }}')"><i class="ti ti-x"></i></a>
                                </div>
                                @endforeach
                            </div>
                            @endif
                            {{ Form::file('images[]', ['class' => 'form-control', 'accept' => 'image/*', 'multiple' => true]) }}
                            <small class="text-muted">{{ __('Allowed formats: JPG, PNG, GIF') }}</small>
                        </div>
                        <div class="mb-4">
                            <h6 class="mb-2">{{ __('ลายเซ็นผู้สั่งซื้อ (Order Confirmer)') }}</h6>
                            <p class="text-muted small mb-2">{{ __('ลงลายเซ็นในส่วน “ลายเซ็นในเอกสาร” ด้านล่างหน้านี้ — เมื่อบันทึกลายเซ็นในระบบแล้ว ไฟล์ PDF เซ็นแล้วเดิมจะถูกลบออก (ถ้ามี)') }}</p>
                            @if($quotation->signed_document)
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <a href="{{ signedDownloadUrl('quotation.signed-document.download', encrypt($quotation->id)) }}" class="btn btn-sm btn-outline-primary" target="_blank"><i class="ti ti-file-text"></i> {{ __('Download legacy PDF') }}</a>
                                <a href="{{ route('quotation.signed-document.delete', encrypt($quotation->id)) }}" class="btn btn-sm btn-outline-danger" onclick="return confirm('{{ __('Are you sure?') }}')"><i class="ti ti-trash"></i> {{ __('Delete') }}</a>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0" id="rates_card_title" data-title-with="{{ __('Security Service Rates (incl. VAT) - 12hr Shift') }}" data-title-without="{{ __('Security Service Rates (excl. VAT) - 12hr Shift') }}">{{ ($quotation->vat_included ?? true) ? __('Security Service Rates (incl. VAT) - 12hr Shift') : __('Security Service Rates (excl. VAT) - 12hr Shift') }}</h5>
                <a href="javascript:void(0)" class="btn btn-sm btn-secondary item_clone"><i class="ti ti-plus"></i> {{ __('Add') }}</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>{{ __('Working Day') }}</th>
                                <th>{{ __('Working Hours') }}</th>
                                <th>{{ __('Position') }}</th>
                                <th>{{ __('Day Shift') }}</th>
                                <th>{{ __('Night Shift') }}</th>
                                <th>{{ __('Total') }}</th>
                                <th>{{ __('Price/Person') }}</th>
                                <th>{{ __('Price/Month') }}</th>
                                <th>{{ __('Cost/Month') }}</th>
                                <th width="50"></th>
                            </tr>
                        </thead>
                        <tbody class="quotation-items">
                            @php
                                $positionGuardTypeId = function($positionName) {
                                    return \App\Models\GuardType::where('parent_id', parentId())->where('name', $positionName)->first()?->id;
                                };
                            @endphp
                            @forelse($quotation->items as $item)
                            <tr class="quotation-item">
                                @include('quotation.partials.working-day-cell', ['value' => $item->working_day])
                                @include('quotation.partials.working-hours-cell', ['value' => $item->working_hours])
                                <td>{!! Form::select('position[]', $guardTypes, $positionGuardTypeId($item->position), ['class' => 'form-control form-control-sm']) !!}</td>
                                <td>{!! Form::number('day_shift_count[]', $item->day_shift_count, ['class' => 'form-control form-control-sm', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('night_shift_count[]', $item->night_shift_count, ['class' => 'form-control form-control-sm', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('total_count[]', $item->total_count, ['class' => 'form-control form-control-sm', 'readonly' => true]) !!}</td>
                                <td>{!! Form::number('price_per_person[]', $item->price_per_person, ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('price_per_month[]', $item->price_per_month, ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0, 'readonly' => true]) !!}</td>
                                <td>{!! Form::number('cost_per_month[]', $item->cost_per_month, ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0]) !!}</td>
                                <td><a href="#!" class="text-danger item_remove"><i data-feather="trash-2"></i></a></td>
                            </tr>
                            @empty
                            <tr class="quotation-item">
                                @include('quotation.partials.working-day-cell', ['value' => 'จันทร์ - อาทิตย์'])
                                @include('quotation.partials.working-hours-cell', ['value' => '07.00-19.00 น. และ 19.00-07.00 น.'])
                                <td>{!! Form::select('position[]', $guardTypes, null, ['class' => 'form-control form-control-sm']) !!}</td>
                                <td>{!! Form::number('day_shift_count[]', 0, ['class' => 'form-control form-control-sm', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('night_shift_count[]', 0, ['class' => 'form-control form-control-sm', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('total_count[]', 0, ['class' => 'form-control form-control-sm', 'readonly' => true]) !!}</td>
                                <td>{!! Form::number('price_per_person[]', 0, ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0]) !!}</td>
                                <td>{!! Form::number('price_per_month[]', 0, ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0, 'readonly' => true]) !!}</td>
                                <td>{!! Form::number('cost_per_month[]', null, ['class' => 'form-control form-control-sm', 'step' => '0.01', 'min' => 0, 'placeholder' => __('เว้นว่าง')]) !!}</td>
                                <td><a href="#!" class="text-danger item_remove"><i data-feather="trash-2"></i></a></td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @php
            $equipmentData = !empty($quotation->equipment_list) && is_array($quotation->equipment_list)
                ? $quotation->equipment_list
                : quotationEquipmentListDefault();
        @endphp
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">{{ __('The above price includes the following equipment') }}</h5>
                <a href="javascript:void(0)" class="btn btn-sm btn-secondary equipment_clone"><i class="ti ti-plus"></i> {{ __('Add') }}</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 50px;">{{ __('No.') }}</th>
                                <th>{{ __('Equipment List') }}</th>
                                <th style="width: 180px;">{{ __('Quantity') }}</th>
                                <th style="width: 120px;">{{ __('Remarks') }}</th>
                                <th width="50"></th>
                            </tr>
                        </thead>
                        <tbody class="equipment-items">
                            @foreach($equipmentData as $i => $eq)
                            @include('quotation.partials.equipment-row', ['no' => $i + 1, 'item' => $eq['item'] ?? '', 'qty' => $eq['qty'] ?? '', 'remarks' => $eq['remarks'] ?? ''])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mb-3 text-end">
            {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
        </div>
        {{ Form::close() }}

        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">{{ __('ลายเซ็นในเอกสาร (3 ช่อง)') }}</h5>
            </div>
            <div class="card-body">
                {{ Form::open(['route' => ['quotation.signatures', encrypt($quotation->id)], 'method' => 'POST', 'id' => 'quotation-sig-form']) }}
                <p class="text-muted small mb-3">{{ __('ลงลายเซ็นได้ครบ 3 ช่องตามเอกสาร หรือเฉพาะช่องที่ต้องการ') }}</p>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">{{ __('1. ผู้เสนอราคา (Proposer)') }}</label>
                    @include('partials.signature-pad-inline', ['roleKey' => 'proposer', 'existingPath' => $quotation->sign_proposer])
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">{{ __('2. กรรมการผู้จัดการ (Managing Director)') }}</label>
                    @include('partials.signature-pad-inline', ['roleKey' => 'managing_director', 'existingPath' => $quotation->sign_managing_director])
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">{{ __('3. ผู้ยืนยันการสั่งจ้าง (Order Confirmer)') }}</label>
                    @include('partials.signature-pad-inline', ['roleKey' => 'order_confirmer', 'existingPath' => $quotation->signatory_signature])
                </div>
                <div class="mt-2">
                    {{ Form::submit(__('บันทึกลายเซ็น'), ['class' => 'btn btn-primary btn-sm']) }}
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>
</div>
@endsection
