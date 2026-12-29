@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')
@include('clients.partials.contract-date-flatpickr')
@section('page-title')
    {{ __('Client Edit') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('client.index') }}">{{ __('Client') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Edit') }}</a>
        </li>
    </ul>
@endsection
@section('content')
    <div class="row">
        {{ Form::model($client, ['route' => ['client.update', encrypt($client->id)], 'method' => 'PUT', 'enctype' => 'multipart/form-data']) }}
        <div class="row">
            <div class="col-xl-12 col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4>{{ clientPrefix() . $client->clients->client_id }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('name', __('Name'), ['class' => 'form-label']) }}<span class="text-danger">*</span>
                                {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('Enter Name'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('email', __('Email'), ['class' => 'form-label']) }}
                                {{ Form::text('email', null, ['class' => 'form-control', 'placeholder' => __('Enter email') . ' (' . __('Optional') . ')']) }}
                                <small class="form-text text-muted">{{ __('ไม่บังคับกรอก') }}</small>
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('phone_number', __('Phone Number'), ['class' => 'form-label']) }}<span class="text-danger">*</span>
                                {{ Form::text('phone_number', null, ['class' => 'form-control', 'placeholder' => __('Enter phone number'), 'required' => 'required']) }}
                                <small class="form-text text-muted">{{ __('Please enter the number with country code. e.g., +91XXXXXXXXXX') }}</small>
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('profile', __('Profile'), ['class' => 'form-label']) }}
                                {{ Form::file('profile', ['class' => 'form-control']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('address', __('address'), ['class' => 'form-label']) }}<span class="text-danger">*</span>
                                {{ Form::textarea('address', $client->clients ? $client->clients->address : '', ['class' => 'form-control', 'rows' => '1', 'placeholder' => __('Enter address'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('tax_id', __('เลขประจำตัวผู้เสียภาษี'), ['class' => 'form-label']) }}
                                {{ Form::text('tax_id', $client->clients ? $client->clients->tax_id : '', ['class' => 'form-control', 'placeholder' => __('Enter tax ID')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('contact_person', __('ผู้ติดต่อประสานงาน'), ['class' => 'form-label']) }}
                                {{ Form::text('contact_person', optional($client->clients)->contact_person, ['class' => 'form-control', 'placeholder' => __('ชื่อผู้ติดต่อ')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('contact_phone', __('เบอร์ผู้ติดต่อ'), ['class' => 'form-label']) }}
                                {{ Form::text('contact_phone', optional($client->clients)->contact_phone, ['class' => 'form-control', 'placeholder' => __('เบอร์โทรศัพท์ผู้ติดต่อ')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('authorized_signatory_name', __('ผู้มีอำนาจลงนาม'), ['class' => 'form-label']) }}
                                {{ Form::text('authorized_signatory_name', optional($client->clients)->authorized_signatory_name, ['class' => 'form-control', 'placeholder' => __('ชื่อผู้มีอำนาจลงนาม')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('authorized_signatory_title', __('ตำแหน่งผู้มีอำนาจลงนาม'), ['class' => 'form-label']) }}
                                {{ Form::text('authorized_signatory_title', optional($client->clients)->authorized_signatory_title, ['class' => 'form-control', 'placeholder' => __('ตำแหน่ง')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('billing_day', __('วันวางบิล (1-31)'), ['class' => 'form-label']) }}
                                {{ Form::number('billing_day', optional($client->clients)->billing_day, ['class' => 'form-control', 'min' => 1, 'max' => 31, 'placeholder' => '25']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('billing_cycle', __('รอบการวางบิล'), ['class' => 'form-label']) }}
                                {!! Form::select('billing_cycle', [
                                    '' => __('Select Billing Cycle'),
                                    'monthly' => __('รายเดือน'),
                                    'biweekly' => __('ทุก 2 สัปดาห์'),
                                    'quarterly' => __('รายไตรมาส'),
                                    'yearly' => __('รายปี'),
                                ], old('billing_cycle', optional($client->clients)->billing_cycle), ['class' => 'form-control basic-select hidesearch']) !!}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('billing_condition', __('เงื่อนไขการวางบิล'), ['class' => 'form-label']) }}
                                {{ Form::textarea('billing_condition', optional($client->clients)->billing_condition, ['class' => 'form-control', 'rows' => '1', 'placeholder' => __('รายละเอียดเงื่อนไขการวางบิล')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('parameter_zone_id', __('Define Zone'), ['class' => 'form-label']) }}
                                {!! Form::select('parameter_zone_id', $parameterZoneOptions, old('parameter_zone_id', optional($client->clients)->parameter_zone_id ?? ''), [
                                    'class' => 'form-control client-parameter-zone-select',
                                    'id' => 'client_parameter_zone_id',
                                ]) !!}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('contract_start_date', __('Contract Start Date'), ['class' => 'form-label']) }}
                                {{ Form::date('contract_start_date', $client->clients ? $client->clients->contract_start_date : '', ['class' => 'form-control']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('contract_end_date', __('Contract End Date'), ['class' => 'form-label']) }}
                                {{ Form::date('contract_end_date', $client->clients ? $client->clients->contract_end_date : '', ['class' => 'form-control']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                @php
                                    $localizedContractStatuses = collect($contract_status)->mapWithKeys(function ($label, $key) {
                                        $map = [
                                            'Pending' => __('รอดำเนินการ'),
                                            'Runing' => __('กำลังดำเนินการ'),
                                            'Running' => __('กำลังดำเนินการ'),
                                            'Completed' => __('สิ้นสุดสัญญา'),
                                        ];
                                        return [$key => $map[$key] ?? __($label)];
                                    })->all();
                                @endphp
                                {{ Form::label('contract_status', __('Contract Status'), ['class' => 'form-label']) }}<span class="text-danger">*</span>
                                {!! Form::select(
                                    'contract_status',
                                    $localizedContractStatuses,
                                    $client->clients ? $client->clients->contract_status : '',
                                    [
                                        'class' => 'form-control  basic-select hidesearch',
                                        'required' => 'required',
                                    ],
                                ) !!}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('contract_notes', __('Contract Notes'), ['class' => 'form-label']) }}<span class="text-danger">*</span>
                                {{ Form::textarea('contract_notes', $client->clients ? $client->clients->contract_notes : '', ['class' => 'form-control', 'placeholder' => __('Enter Contract Notes'), 'required' => 'required', 'rows' => '1']) }}
                            </div>
                            @if (googleMapsApiKey())
                            <div class="col-12 col-md-8 col-lg-8 js-gmap-scope" data-gmap-mode="client">
                                <div class="row">
                                    <div class="form-group col-md-6">
                                        {{ Form::label('client_latitude', __('Latitude'), ['class' => 'form-label']) }}
                                        {{ Form::text('client_latitude', $client->clients ? $client->clients->latitude : '', ['class' => 'form-control', 'placeholder' => 'e.g. 13.7563']) }}
                                    </div>
                                    <div class="form-group col-md-6">
                                        {{ Form::label('client_longitude', __('Longitude'), ['class' => 'form-label']) }}
                                        {{ Form::text('client_longitude', $client->clients ? $client->clients->longitude : '', ['class' => 'form-control', 'placeholder' => 'e.g. 100.5018']) }}
                                    </div>
                                    <div class="col-12 mt-1 mb-2">
                                        <button type="button" class="btn btn-outline-secondary btn-sm js-gmap-open">
                                            <i class="ti ti-map-pin"></i> {{ __('Pick on map') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                            @else
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('client_latitude', __('Latitude'), ['class' => 'form-label']) }}
                                {{ Form::text('client_latitude', $client->clients ? $client->clients->latitude : '', ['class' => 'form-control', 'placeholder' => 'e.g. 13.7563']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('client_longitude', __('Longitude'), ['class' => 'form-label']) }}
                                {{ Form::text('client_longitude', $client->clients ? $client->clients->longitude : '', ['class' => 'form-control', 'placeholder' => 'e.g. 100.5018']) }}
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-12 col-md-12 location">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <h4 class="mb-0">{{ __('Site Detail') }}</h4>
                            @include('clients.partials.client-map-overview')
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="location_list_wrapper">
                            <div id="location_block_template" class="location_block border rounded p-3 mb-3 bg-white shadow-sm d-none js-gmap-scope" data-gmap-mode="site" data-site-index="tpl">
                                <div class="row location_list">
                                    <div class="form-group col">
                                        {{ Form::label('site_name_tpl', __('Site Name'), ['class' => 'form-label fw-semibold']) }}
                                        <input type="text" name="site_name[]" class="form-control" placeholder="{{ __('Enter site name') }}" disabled>
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('site_instruction_tpl', __('Site Instruction'), ['class' => 'form-label fw-semibold']) }}
                                        <textarea name="site_instruction[]" class="form-control" rows="2" placeholder="{{ __('Enter site instruction') }}" disabled></textarea>
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('latitude_tpl', __('Latitude'), ['class' => 'form-label fw-semibold']) }}
                                        <input type="text" name="latitude[]" class="form-control" placeholder="e.g. 13.7563" disabled>
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('longitude_tpl', __('Longitude'), ['class' => 'form-label fw-semibold']) }}
                                        <input type="text" name="longitude[]" class="form-control" placeholder="e.g. 100.5018" disabled>
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('radius_tpl', __('Radius (m)'), ['class' => 'form-label fw-semibold']) }}
                                        <input type="number" name="radius[]" class="form-control" placeholder="100" min="1" step="1" value="100" disabled>
                                        <small class="form-text text-muted">{{ __('Check-in allowed within this radius in meters') }}</small>
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('open_holiday_tpl', __('วันหยุดบริษัท — หน้างานนี้'), ['class' => 'form-label fw-semibold']) }}
                                        <select name="open_holiday[]" class="form-select" disabled>
                                            <option value="1" selected>{{ __('เปิดทำการ (รปภ. ลงสเวดปกติ)') }}</option>
                                            <option value="0">{{ __('ปิด (นับเป็นวันหยุด)') }}</option>
                                        </select>
                                    </div>
                                    <a href="javascript:void(0)" class="col-auto m-auto text-danger location_list_remove f-20" data-bs-toggle="tooltip" title="{{ __('Remove site') }}">
                                        <i class="ti ti-trash"></i>
                                    </a>
                                </div>
                                @if (googleMapsApiKey())
                                <div class="col-12 mb-2">
                                    <button type="button" class="btn btn-outline-secondary btn-sm js-gmap-open">
                                        <i class="ti ti-map-pin"></i> {{ __('Pick on map') }}
                                    </button>
                                </div>
                                @endif
                                <div class="col-12 mt-3 sub_sites_section bg-light rounded p-3 border-start border-3 border-secondary">
                                    <h6 class="mb-3 text-secondary"><i class="ti ti-point me-1"></i> {{ __('Sub-site') }}</h6>
                                    <div class="sub_site_list_wrapper">
                                        <div class="row sub_site_row mb-2 align-items-end js-gmap-scope" data-gmap-mode="sub">
                                            <div class="form-group col">
                                                <label class="form-label small">{{ __('Sub-site name') }}</label>
                                                <input type="text" name="sub_site_name[0][]" class="form-control form-control-sm" placeholder="{{ __('Enter sub-site name') }}" disabled>
                                            </div>
                                            <div class="form-group col">
                                                <label class="form-label small">{{ __('Site Instruction') }}</label>
                                                <textarea name="sub_site_instruction[0][]" class="form-control form-control-sm" rows="1" placeholder="{{ __('Enter site instruction') }}" disabled></textarea>
                                            </div>
                                            <div class="form-group col">
                                                <label class="form-label small">{{ __('Latitude') }}</label>
                                                <input type="text" name="sub_latitude[0][]" class="form-control form-control-sm" placeholder="e.g. 13.7563" disabled>
                                            </div>
                                            <div class="form-group col">
                                                <label class="form-label small">{{ __('Longitude') }}</label>
                                                <input type="text" name="sub_longitude[0][]" class="form-control form-control-sm" placeholder="e.g. 100.5018" disabled>
                                            </div>
                                            <div class="form-group col">
                                                <label class="form-label small">{{ __('Radius (m)') }}</label>
                                                <input type="number" name="sub_radius[0][]" class="form-control form-control-sm" placeholder="100" min="1" step="1" disabled>
                                            </div>
                                            @if (googleMapsApiKey())
                                            <div class="col-auto d-flex align-items-end pb-1">
                                                <button type="button" class="btn btn-sm btn-outline-secondary js-gmap-open" title="{{ __('Pick on map') }}"><i class="ti ti-map-pin"></i></button>
                                            </div>
                                            @endif
                                            <a href="javascript:void(0)" class="col-auto m-auto text-danger sub_site_remove py-1" data-bs-toggle="tooltip" title="{{ __('Remove sub-site') }}"><i class="ti ti-trash"></i></a>
                                        </div>
                                    </div>
                                    <a href="javascript:void(0)" class="btn btn-outline-secondary btn-sm sub_site_clone mt-2"><i class="ti ti-plus me-1"></i> {{ __('Add sub-site') }}</a>
                                </div>
                            </div>
                            @forelse ($client->clients->location as $key => $location)
                                <div class="location_block border rounded p-3 mb-3 bg-white shadow-sm js-gmap-scope" data-gmap-mode="site" data-site-index="{{ $key }}">
                                    <div class="row location_list">
                                        <input type="hidden" name="id[]" value="{{ $location->id }}">
                                        <div class="form-group col">
                                            {{ Form::label('site_name', __('Site Name'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::text('site_name[]', $location->site_name, ['class' => 'form-control', 'placeholder' => __('Enter site name')]) }}
                                        </div>
                                        <div class="form-group col">
                                            {{ Form::label('site_instruction', __('Site Instruction'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::textarea('site_instruction[]', $location->site_instruction, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Enter site instruction')]) }}
                                        </div>
                                        <div class="form-group col">
                                            {{ Form::label('latitude', __('Latitude'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::text('latitude[]', $location->latitude ?? '', ['class' => 'form-control', 'placeholder' => 'e.g. 13.7563']) }}
                                        </div>
                                        <div class="form-group col">
                                            {{ Form::label('longitude', __('Longitude'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::text('longitude[]', $location->longitude ?? '', ['class' => 'form-control', 'placeholder' => 'e.g. 100.5018']) }}
                                        </div>
                                        <div class="form-group col">
                                            {{ Form::label('radius', __('Radius (m)'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::number('radius[]', $location->radius ?? 100, ['class' => 'form-control', 'placeholder' => '100', 'min' => '1', 'step' => '1']) }}
                                            <small class="form-text text-muted">{{ __('Check-in allowed within this radius in meters') }}</small>
                                        </div>
                                        <div class="form-group col">
                                            {{ Form::label('open_holiday', __('วันหยุดบริษัท — หน้างานนี้'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::select('open_holiday[]', ['1' => __('เปิดทำการ (รปภ. ลงสเวดปกติ)'), '0' => __('ปิด (นับเป็นวันหยุด)')], $location->open_on_public_holidays ?? true ? '1' : '0', ['class' => 'form-select']) }}
                                        </div>
                                        <a href="javascript:void(0)" class="col-auto m-auto text-danger location_list_remove f-20" data-bs-toggle="tooltip" title="{{ __('Remove site') }}">
                                            <i class="ti ti-trash"></i>
                                        </a>
                                    </div>
                                    @if (googleMapsApiKey())
                                    <div class="col-12 mb-2">
                                        <button type="button" class="btn btn-outline-secondary btn-sm js-gmap-open">
                                            <i class="ti ti-map-pin"></i> {{ __('Pick on map') }}
                                        </button>
                                    </div>
                                    @endif
                                    <div class="col-12 mt-3 sub_sites_section bg-light rounded p-3 border-start border-3 border-secondary">
                                        <h6 class="mb-3 text-secondary"><i class="ti ti-point me-1"></i> {{ __('Sub-site') }}</h6>
                                        <div class="sub_site_list_wrapper">
                                            @foreach(is_array($location->sub_sites) ? $location->sub_sites : [] as $subIndex => $sub)
                                            <div class="row sub_site_row mb-2 align-items-end js-gmap-scope" data-gmap-mode="sub">
                                                <div class="form-group col">
                                                    {{ Form::label('sub_site_name', __('Sub-site name'), ['class' => 'form-label small']) }}
                                                    {{ Form::text("sub_site_name[{$key}][]", $sub['sub_site_name'] ?? '', ['class' => 'form-control form-control-sm', 'placeholder' => __('Enter sub-site name')]) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_site_instruction', __('Site Instruction'), ['class' => 'form-label small']) }}
                                                    {{ Form::textarea("sub_site_instruction[{$key}][]", $sub['site_instruction'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 1, 'placeholder' => __('Enter site instruction')]) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_latitude', __('Latitude'), ['class' => 'form-label small']) }}
                                                    {{ Form::text("sub_latitude[{$key}][]", $sub['latitude'] ?? '', ['class' => 'form-control form-control-sm', 'placeholder' => 'e.g. 13.7563']) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_longitude', __('Longitude'), ['class' => 'form-label small']) }}
                                                    {{ Form::text("sub_longitude[{$key}][]", $sub['longitude'] ?? '', ['class' => 'form-control form-control-sm', 'placeholder' => 'e.g. 100.5018']) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_radius', __('Radius (m)'), ['class' => 'form-label small']) }}
                                                    {{ Form::number("sub_radius[{$key}][]", $sub['radius'] ?? '', ['class' => 'form-control form-control-sm', 'placeholder' => '100', 'min' => '1', 'step' => '1']) }}
                                                </div>
                                                <div class="form-group col-auto d-flex align-items-end gap-1 pb-1">
                                                    @if (googleMapsApiKey())
                                                    <button type="button" class="btn btn-sm btn-outline-secondary js-gmap-open" data-bs-toggle="tooltip" title="{{ __('Pick on map') }}"><i class="ti ti-map-pin"></i></button>
                                                    @endif
                                                    <button type="button" class="btn btn-sm btn-outline-secondary spot-qr-eye" data-location-id="{{ $location->id }}" data-sub-index="{{ $subIndex }}" data-spot-order="{{ $subIndex + 1 }}" data-spot-name="{{ $sub['sub_site_name'] ?? '' }}" data-bs-toggle="tooltip" title="{{ __('QR for spot check') }}">
                                                        <i class="ti ti-eye"></i>
                                                    </button>
                                                </div>
                                                <a href="javascript:void(0)" class="col-auto m-auto text-danger sub_site_remove py-1" data-bs-toggle="tooltip" title="{{ __('Remove sub-site') }}"><i class="ti ti-trash"></i></a>
                                            </div>
                                            @endforeach
                                            <div class="row sub_site_row mb-2 align-items-end js-gmap-scope" data-gmap-mode="sub">
                                                <div class="form-group col">
                                                    {{ Form::label('sub_site_name', __('Sub-site name'), ['class' => 'form-label small']) }}
                                                    {{ Form::text("sub_site_name[{$key}][]", null, ['class' => 'form-control form-control-sm', 'placeholder' => __('Enter sub-site name')]) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_site_instruction', __('Site Instruction'), ['class' => 'form-label small']) }}
                                                    {{ Form::textarea("sub_site_instruction[{$key}][]", null, ['class' => 'form-control form-control-sm', 'rows' => 1, 'placeholder' => __('Enter site instruction')]) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_latitude', __('Latitude'), ['class' => 'form-label small']) }}
                                                    {{ Form::text("sub_latitude[{$key}][]", null, ['class' => 'form-control form-control-sm', 'placeholder' => 'e.g. 13.7563']) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_longitude', __('Longitude'), ['class' => 'form-label small']) }}
                                                    {{ Form::text("sub_longitude[{$key}][]", null, ['class' => 'form-control form-control-sm', 'placeholder' => 'e.g. 100.5018']) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_radius', __('Radius (m)'), ['class' => 'form-label small']) }}
                                                    {{ Form::number("sub_radius[{$key}][]", null, ['class' => 'form-control form-control-sm', 'placeholder' => '100', 'min' => '1', 'step' => '1']) }}
                                                </div>
                                                @if (googleMapsApiKey())
                                                <div class="form-group col-auto d-flex align-items-end pb-1">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary js-gmap-open" data-bs-toggle="tooltip" title="{{ __('Pick on map') }}"><i class="ti ti-map-pin"></i></button>
                                                </div>
                                                @endif
                                                <a href="javascript:void(0)" class="col-auto m-auto text-danger sub_site_remove py-1" data-bs-toggle="tooltip" title="{{ __('Remove sub-site') }}"><i class="ti ti-trash"></i></a>
                                            </div>
                                        </div>
                                        <a href="javascript:void(0)" class="btn btn-outline-secondary btn-sm sub_site_clone mt-2"><i class="ti ti-plus me-1"></i> {{ __('Add sub-site') }}</a>
                                    </div>
                                </div>
                            @empty
                                <div class="location_block border rounded p-3 mb-3 bg-white shadow-sm js-gmap-scope" data-gmap-mode="site" data-site-index="0">
                                    <div class="row location_list">
                                        <div class="form-group col">
                                            {{ Form::label('site_name', __('Site Name'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::text('site_name[]', old('site_name.0'), ['class' => 'form-control', 'placeholder' => __('Enter site name')]) }}
                                        </div>
                                        <div class="form-group col">
                                            {{ Form::label('site_instruction', __('Site Instruction'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::textarea('site_instruction[]', old('site_instruction.0'), ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Enter site instruction')]) }}
                                        </div>
                                        <div class="form-group col">
                                            {{ Form::label('latitude', __('Latitude'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::text('latitude[]', old('latitude.0'), ['class' => 'form-control', 'placeholder' => 'e.g. 13.7563']) }}
                                        </div>
                                        <div class="form-group col">
                                            {{ Form::label('longitude', __('Longitude'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::text('longitude[]', old('longitude.0'), ['class' => 'form-control', 'placeholder' => 'e.g. 100.5018']) }}
                                        </div>
                                        <div class="form-group col">
                                            {{ Form::label('radius', __('Radius (m)'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::number('radius[]', old('radius.0', 100), ['class' => 'form-control', 'placeholder' => '100', 'min' => '1', 'step' => '1']) }}
                                            <small class="form-text text-muted">{{ __('Check-in allowed within this radius in meters') }}</small>
                                        </div>
                                        <div class="form-group col">
                                            {{ Form::label('open_holiday', __('วันหยุดบริษัท — หน้างานนี้'), ['class' => 'form-label fw-semibold']) }}
                                            {{ Form::select('open_holiday[]', ['1' => __('เปิดทำการ (รปภ. ลงสเวดปกติ)'), '0' => __('ปิด (นับเป็นวันหยุด)')], old('open_holiday.0', '1'), ['class' => 'form-select']) }}
                                        </div>
                                        <a href="javascript:void(0)" class="col-auto m-auto text-danger location_list_remove f-20" data-bs-toggle="tooltip" title="{{ __('Remove site') }}">
                                            <i class="ti ti-trash"></i>
                                        </a>
                                    </div>
                                    @if (googleMapsApiKey())
                                    <div class="col-12 mb-2">
                                        <button type="button" class="btn btn-outline-secondary btn-sm js-gmap-open">
                                            <i class="ti ti-map-pin"></i> {{ __('Pick on map') }}
                                        </button>
                                    </div>
                                    @endif
                                    <div class="col-12 mt-3 sub_sites_section bg-light rounded p-3 border-start border-3 border-secondary">
                                        <h6 class="mb-3 text-secondary"><i class="ti ti-point me-1"></i> {{ __('Sub-site') }}</h6>
                                        <div class="sub_site_list_wrapper">
                                            <div class="row sub_site_row mb-2 align-items-end js-gmap-scope" data-gmap-mode="sub">
                                                <div class="form-group col">
                                                    {{ Form::label('sub_site_name', __('Sub-site name'), ['class' => 'form-label small']) }}
                                                    {{ Form::text('sub_site_name[0][]', null, ['class' => 'form-control form-control-sm', 'placeholder' => __('Enter sub-site name')]) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_site_instruction', __('Site Instruction'), ['class' => 'form-label small']) }}
                                                    {{ Form::textarea('sub_site_instruction[0][]', null, ['class' => 'form-control form-control-sm', 'rows' => 1, 'placeholder' => __('Enter site instruction')]) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_latitude', __('Latitude'), ['class' => 'form-label small']) }}
                                                    {{ Form::text('sub_latitude[0][]', null, ['class' => 'form-control form-control-sm', 'placeholder' => 'e.g. 13.7563']) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_longitude', __('Longitude'), ['class' => 'form-label small']) }}
                                                    {{ Form::text('sub_longitude[0][]', null, ['class' => 'form-control form-control-sm', 'placeholder' => 'e.g. 100.5018']) }}
                                                </div>
                                                <div class="form-group col">
                                                    {{ Form::label('sub_radius', __('Radius (m)'), ['class' => 'form-label small']) }}
                                                    {{ Form::number('sub_radius[0][]', null, ['class' => 'form-control form-control-sm', 'placeholder' => '100', 'min' => '1', 'step' => '1']) }}
                                                </div>
                                                @if (googleMapsApiKey())
                                                <div class="form-group col-auto d-flex align-items-end pb-1">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary js-gmap-open" data-bs-toggle="tooltip" title="{{ __('Pick on map') }}"><i class="ti ti-map-pin"></i></button>
                                                </div>
                                                @endif
                                                <a href="javascript:void(0)" class="col-auto m-auto text-danger sub_site_remove py-1" data-bs-toggle="tooltip" title="{{ __('Remove sub-site') }}"><i class="ti ti-trash"></i></a>
                                            </div>
                                        </div>
                                        <a href="javascript:void(0)" class="btn btn-outline-secondary btn-sm sub_site_clone mt-2"><i class="ti ti-plus me-1"></i> {{ __('Add sub-site') }}</a>
                                    </div>
                                </div>
                            @endforelse
                        </div>

                        <div class="row mt-3">
                            <div class="col-sm-12">
                                <a href="javascript:void(0)" class="btn btn-secondary location_clone">
                                    <i class="ti ti-plus me-1"></i> {{ __('Add Site') }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row ">
            <div class="form-group text-end">
                {{ Form::submit(__('Submit'), ['class' => 'btn btn-secondary ml-10']) }}
            </div>
        </div>
        {{ Form::close() }}
    </div>

    @include('clients.partials.google-map-picker')

    <div class="modal fade" id="spotQrModal" tabindex="-1" aria-labelledby="spotQrModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="spotQrModalLabel">{{ __('QR for spot check') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="spotQrModalCaption" class="mb-3 small text-secondary"></div>
                    <div id="spotQrModalBody" class="d-flex justify-content-center"></div>
                    <button type="button" class="btn btn-outline-secondary mt-3" id="spotQrModalDownload">{{ __('Download QR') }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('script-page')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous"></script>
<script>
    (function() {
        var spotQrModal = null;
        var spotQrUi = @json([
            'orderLabel' => __('ลำดับจุด'),
            'nameLabel' => __('ชื่อจุด'),
        ]);
        function spotQrDownloadComposite(body, spotOrder, spotName, loc, sub, labels) {
            var canvas = body.querySelector('canvas');
            var imgEl = body.querySelector('img');
            var src = canvas;
            if (!src && imgEl && imgEl.naturalWidth) {
                src = document.createElement('canvas');
                src.width = imgEl.naturalWidth;
                src.height = imgEl.naturalHeight;
                src.getContext('2d').drawImage(imgEl, 0, 0);
            }
            if (!src || !src.getContext) return false;

            var ord = (spotOrder != null && String(spotOrder).trim() !== '') ? String(spotOrder).trim() : '—';
            var nm = (spotName != null && String(spotName).trim() !== '') ? String(spotName).trim() : '—';
            var pad = 14;
            var fontPx = 15;
            var lineStep = fontPx + 6;
            var sidePad = 14;
            var minW = 280;
            var outW = Math.max(src.width + sidePad * 2, minW);

            var out = document.createElement('canvas');
            var ctx = out.getContext('2d');
            ctx.font = '600 ' + fontPx + 'px Sarabun, "TH Sarabun New", Kanit, "Leelawadee UI", sans-serif';

            function wrapLongText(text, maxW) {
                var lines = [];
                var line = '';
                for (var i = 0; i < text.length; i++) {
                    var ch = text.charAt(i);
                    var test = line + ch;
                    if (ctx.measureText(test).width > maxW && line.length > 0) {
                        lines.push(line);
                        line = ch;
                    } else {
                        line = test;
                    }
                }
                if (line.length > 0) lines.push(line);
                return lines.length ? lines : [''];
            }

            var textMaxW = outW - sidePad * 2;
            var textLines = wrapLongText(labels.orderLabel + ': ' + ord, textMaxW).concat(wrapLongText(labels.nameLabel + ': ' + nm, textMaxW));
            var textBlockH = textLines.length * lineStep + pad;
            out.width = outW;
            out.height = pad + src.height + pad + textBlockH + pad;

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, out.width, out.height);

            var qrX = Math.floor((out.width - src.width) / 2);
            ctx.drawImage(src, qrX, pad);

            ctx.font = '600 ' + fontPx + 'px Sarabun, "TH Sarabun New", Kanit, "Leelawadee UI", sans-serif';
            ctx.fillStyle = '#212529';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'top';
            var ty = pad + src.height + pad;
            for (var k = 0; k < textLines.length; k++) {
                ctx.fillText(textLines[k], out.width / 2, ty + k * lineStep);
            }

            var url = out.toDataURL('image/png');
            var a = document.createElement('a');
            a.href = url;
            var suffix = ord !== '—' ? '-' + ord.replace(/[^\w\u0E00-\u0E7F\-]+/g, '_') : '';
            a.download = 'spot-qr-' + loc + '-' + sub + suffix + '.png';
            a.click();
            return true;
        }
        function openSpotQrModal(loc, sub, spotOrder, spotName) {
            var payload = 'SPOT:' + loc + ':' + sub;
            var body = document.getElementById('spotQrModalBody');
            var caption = document.getElementById('spotQrModalCaption');
            var downloadBtn = document.getElementById('spotQrModalDownload');
            if (!body) return;
            body.innerHTML = '';
            if (caption) {
                var ord = (spotOrder != null && String(spotOrder).trim() !== '') ? String(spotOrder).trim() : '—';
                var nm = (spotName != null && String(spotName).trim() !== '') ? String(spotName).trim() : '—';
                caption.textContent = spotQrUi.orderLabel + ': ' + ord + ' · ' + spotQrUi.nameLabel + ': ' + nm;
            }
            if (typeof QRCode === 'undefined') { body.textContent = 'QR library not loaded.'; return; }
            try {
                new QRCode(body, { text: payload, width: 200, height: 200 });
                downloadBtn.onclick = function() {
                    if (spotQrDownloadComposite(body, spotOrder, spotName, loc, sub, spotQrUi)) return;
                    var canvas = body.querySelector('canvas');
                    var img = body.querySelector('img');
                    var url = (canvas && canvas.toDataURL) ? canvas.toDataURL('image/png') : (img && img.src && img.src.indexOf('data:') === 0 ? img.src : null);
                    if (url) {
                        var a = document.createElement('a');
                        a.href = url;
                        var suffix = (spotOrder != null && String(spotOrder).trim() !== '') ? '-' + String(spotOrder).trim().replace(/[^\w\u0E00-\u0E7F\-]+/g, '_') : '';
                        a.download = 'spot-qr-' + loc + '-' + sub + suffix + '.png';
                        a.click();
                    }
                };
                if (!spotQrModal) spotQrModal = new bootstrap.Modal(document.getElementById('spotQrModal'));
                spotQrModal.show();
            } catch (e) { body.textContent = 'QR error'; }
        }
        $(document).ready(function() {
            $('.location').on('click', '.location_clone', function() {
                var $blocks = $('.location_block').not('#location_block_template');
                var $source = $blocks.first();
                if ($source.length === 0) $source = $('#location_block_template');
                var $clone = $source.clone();
                var newIdx = $blocks.length;
                $clone.attr('data-site-index', newIdx).removeAttr('id').removeClass('d-none');
                $clone.find('input, textarea').val('').prop('disabled', false);
                $clone.find('select').prop('disabled', false); // open_holiday[] ต้อง submit เสมอ ไม่งั้น array ขยับเพี้ยน
                $clone.find('button').prop('disabled', false);
                $clone.find('input[name="id[]"]').remove();
                $clone.find('input[name*="sub_site_name"], textarea[name*="sub_site_instruction"], input[name*="sub_latitude"], input[name*="sub_longitude"], input[name*="sub_radius"]').each(function() {
                    var n = $(this).attr('name');
                    if (n) {
                        var m = n.replace(/\[\d+\]/, '[' + newIdx + ']');
                        $(this).attr('name', m);
                    }
                });
                $clone.find('.spot-qr-eye').remove();
                var $insertAfter = $blocks.length > 0 ? $blocks.last() : $('#location_block_template');
                $insertAfter.after($clone);
                $('[data-bs-toggle="tooltip"]').tooltip();
            });

            $('.location').on('click', '.location_list_remove', function() {
                $(this).closest('.location_block').not('#location_block_template').remove();
            });

            $('.location').on('click', '.sub_site_clone', function() {
                var $block = $(this).closest('.location_block');
                var $row = $block.find('.sub_site_row').first().clone();
                $row.find('input, textarea').val('');
                $row.find('.spot-qr-eye').remove();
                $block.find('.sub_site_list_wrapper').append($row);
            });

            $('.location').on('click', '.sub_site_remove', function() {
                var $w = $(this).closest('.sub_site_list_wrapper');
                if ($w.find('.sub_site_row').length > 1) {
                    $(this).closest('.sub_site_row').remove();
                }
            });

            $(document).on('click', '.spot-qr-eye', function() {
                var loc = $(this).attr('data-location-id');
                var sub = $(this).attr('data-sub-index');
                var spotOrder = $(this).attr('data-spot-order');
                var spotName = $(this).attr('data-spot-name');
                if (loc != null && sub != null) openSpotQrModal(loc, sub, spotOrder, spotName);
            });
        });
    })();
</script>
<script>
    $(function() {
        if ($.fn.select2 && $('#client_parameter_zone_id').length) {
            $('#client_parameter_zone_id').select2({
                width: '100%',
                placeholder: @json(__('Select Zone')),
                allowClear: true,
                dropdownParent: $('#client_parameter_zone_id').closest('form'),
            });
        }
    });
</script>

@endpush
