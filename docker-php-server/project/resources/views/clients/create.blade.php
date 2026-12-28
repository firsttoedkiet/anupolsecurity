@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')
@include('clients.partials.contract-date-flatpickr')
@section('page-title')
    {{ __('Client Create') }}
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
            <a href="#">{{ __('Create') }}</a>
        </li>
    </ul>
@endsection
@section('content')
    <div class="row">
        {{ Form::open(['url' => 'client', 'method' => 'post', 'enctype' => 'multipart/form-data']) }}
        <div class="row">
            <div class="col-xl-12 col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4>{{ clientPrefix() . $clientNumber }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('name', __('Name'), ['class' => 'form-label']) }}<span class="text-danger">*</span>
                                {{ Form::text('name', old('name'), ['class' => 'form-control', 'placeholder' => __('Enter Name'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('email', __('Email'), ['class' => 'form-label']) }}
                                {{ Form::text('email', old('email'), ['class' => 'form-control', 'placeholder' => __('Enter email') . ' (' . __('Optional') . ')']) }}
                                <small class="form-text text-muted">{{ __('ไม่บังคับกรอก') }}</small>
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('phone_number', __('Phone Number'), ['class' => 'form-label']) }}<span class="text-danger">*</span>
                                {{ Form::text('phone_number', old('phone_number'), ['class' => 'form-control', 'placeholder' => __('Enter phone number'), 'required' => 'required']) }}
                                <small
                                    class="form-text text-muted">{{ __('Please enter the number with country code. e.g., +91XXXXXXXXXX') }}</small>
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('profile', __('Profile'), ['class' => 'form-label']) }}
                                {{ Form::file('profile', ['class' => 'form-control']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('address', __('address'), ['class' => 'form-label']) }}<span class="text-danger">*</span>
                                {{ Form::textarea('address', old('address'), ['class' => 'form-control', 'rows' => '1', 'placeholder' => __('Enter address'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('tax_id', __('เลขประจำตัวผู้เสียภาษี'), ['class' => 'form-label']) }}
                                {{ Form::text('tax_id', old('tax_id'), ['class' => 'form-control', 'placeholder' => __('Enter tax ID')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('contact_person', __('ผู้ติดต่อประสานงาน'), ['class' => 'form-label']) }}
                                {{ Form::text('contact_person', old('contact_person'), ['class' => 'form-control', 'placeholder' => __('ชื่อผู้ติดต่อ')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('contact_phone', __('เบอร์ผู้ติดต่อ'), ['class' => 'form-label']) }}
                                {{ Form::text('contact_phone', old('contact_phone'), ['class' => 'form-control', 'placeholder' => __('เบอร์โทรศัพท์ผู้ติดต่อ')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('authorized_signatory_name', __('ผู้มีอำนาจลงนาม'), ['class' => 'form-label']) }}
                                {{ Form::text('authorized_signatory_name', old('authorized_signatory_name'), ['class' => 'form-control', 'placeholder' => __('ชื่อผู้มีอำนาจลงนาม')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('authorized_signatory_title', __('ตำแหน่งผู้มีอำนาจลงนาม'), ['class' => 'form-label']) }}
                                {{ Form::text('authorized_signatory_title', old('authorized_signatory_title'), ['class' => 'form-control', 'placeholder' => __('ตำแหน่ง')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('billing_day', __('วันวางบิล (1-31)'), ['class' => 'form-label']) }}
                                {{ Form::number('billing_day', old('billing_day'), ['class' => 'form-control', 'min' => 1, 'max' => 31, 'placeholder' => '25']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('billing_cycle', __('รอบการวางบิล'), ['class' => 'form-label']) }}
                                {!! Form::select('billing_cycle', [
                                    '' => __('Select Billing Cycle'),
                                    'monthly' => __('รายเดือน'),
                                    'biweekly' => __('ทุก 2 สัปดาห์'),
                                    'quarterly' => __('รายไตรมาส'),
                                    'yearly' => __('รายปี'),
                                ], old('billing_cycle'), ['class' => 'form-control basic-select hidesearch']) !!}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('billing_condition', __('เงื่อนไขการวางบิล'), ['class' => 'form-label']) }}
                                {{ Form::textarea('billing_condition', old('billing_condition'), ['class' => 'form-control', 'rows' => '1', 'placeholder' => __('รายละเอียดเงื่อนไขการวางบิล')]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('parameter_zone_id', __('Define Zone'), ['class' => 'form-label']) }}
                                {!! Form::select('parameter_zone_id', $parameterZoneOptions, old('parameter_zone_id'), [
                                    'class' => 'form-control client-parameter-zone-select',
                                    'id' => 'client_parameter_zone_id',
                                ]) !!}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('contract_start_date', __('Contract Start Date'), ['class' => 'form-label']) }}
                                {{ Form::date('contract_start_date', old('contract_start_date'), ['class' => 'form-control']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('contract_end_date', __('Contract End Date'), ['class' => 'form-label']) }}
                                {{ Form::date('contract_end_date', old('contract_end_date'), ['class' => 'form-control']) }}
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
                                {!! Form::select('contract_status', $localizedContractStatuses, old('contract_status'), [
                                    'class' => 'form-control  basic-select hidesearch',
                                    'required' => 'required',
                                ]) !!}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('contract_notes', __('Contract Notes'), ['class' => 'form-label']) }}<span class="text-danger">*</span>
                                {{ Form::textarea('contract_notes', old('contract_notes'), ['class' => 'form-control', 'placeholder' => __('Enter Contract Notes'), 'required' => 'required', 'rows' => '1']) }}
                            </div>
                            @if (googleMapsApiKey())
                            <div class="col-12 col-md-8 col-lg-8 js-gmap-scope" data-gmap-mode="client">
                                <div class="row">
                                    <div class="form-group col-md-6">
                                        {{ Form::label('client_latitude', __('Latitude'), ['class' => 'form-label']) }}
                                        {{ Form::text('client_latitude', old('client_latitude'), ['class' => 'form-control', 'placeholder' => 'e.g. 13.7563']) }}
                                    </div>
                                    <div class="form-group col-md-6">
                                        {{ Form::label('client_longitude', __('Longitude'), ['class' => 'form-label']) }}
                                        {{ Form::text('client_longitude', old('client_longitude'), ['class' => 'form-control', 'placeholder' => 'e.g. 100.5018']) }}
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
                                {{ Form::text('client_latitude', old('client_latitude'), ['class' => 'form-control', 'placeholder' => 'e.g. 13.7563']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('client_longitude', __('Longitude'), ['class' => 'form-label']) }}
                                {{ Form::text('client_longitude', old('client_longitude'), ['class' => 'form-control', 'placeholder' => 'e.g. 100.5018']) }}
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-12 col-md-12 location">
                <div class="card">
                    <div class="card-header">
                        <h4>{{ __('Site Detail') }}</h4>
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
                                    <a href="javascript:void(0)" class="m-auto col-auto text-danger f-20 location_list_remove" data-bs-toggle="tooltip" title="{{ __('Remove site') }}">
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
                            <div class="location_block border rounded p-3 mb-3 bg-white shadow-sm js-gmap-scope" data-gmap-mode="site" data-site-index="0">
                                <div class="row location_list">
                                    <div class="form-group col">
                                        {{ Form::label('site_name', __('Site Name'), ['class' => 'form-label fw-semibold']) }}
                                        {{ Form::text('site_name[]', old('site_name.0'), ['class' => 'form-control', 'placeholder' => __('Enter site name')]) }}
                                    </div>
                                    <div class="form-group col">
                                        {{ Form::label('site_instruction', __('Site Instruction'), ['class' => 'form-label fw-semibold']) }}
                                        {{ Form::textarea('site_instruction[]', old('site_instruction.0'), ['class' => 'form-control', 'rows' => '2', 'placeholder' => __('Enter site instruction')]) }}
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
                                    <a href="javascript:void(0)" class="m-auto col-auto text-danger f-20 location_list_remove" data-bs-toggle="tooltip" title="{{ __('Remove site') }}">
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


            <div class="col-xl-12 col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4>{{ __('Additional Detail') }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="form-group col-md-12 col-lg-12">
                                {{ Form::label('contract', __('Contract'), ['class' => 'form-label']) }}
                                {{ Form::textarea('contract', $contract, ['class' => 'form-control  mb-2', 'placeholder' => __('Enter contract'), 'id' => 'contract_sec']) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row ">
        <div class="form-group text-end">
            {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary ml-10']) }}
        </div>
    </div>
    {{ Form::close() }}
    </div>
    @include('clients.partials.google-map-picker')
@endsection
@push('script-page')
    <script>
        $(document).ready(function() {

            $('.location').on('click', '.location_clone', function() {
                var $blocks = $('.location_block').not('#location_block_template');
                var $source = $blocks.first();
                if ($source.length === 0) $source = $('#location_block_template');
                var $clone = $source.clone();
                var newIdx = $blocks.length;
                $clone.attr('data-site-index', newIdx).removeAttr('id').removeClass('d-none');
                $clone.find('input, textarea').val('').prop('disabled', false);
                $clone.find('button').prop('disabled', false);
                $clone.find('input[name*="sub_site_name"], textarea[name*="sub_site_instruction"], input[name*="sub_latitude"], input[name*="sub_longitude"], input[name*="sub_radius"]').each(function() {
                    var n = $(this).attr('name');
                    if (n) $(this).attr('name', n.replace(/\[\d+\]/, '[' + newIdx + ']'));
                });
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
                $block.find('.sub_site_list_wrapper').append($row);
            });

            $('.location').on('click', '.sub_site_remove', function() {
                var $w = $(this).closest('.sub_site_list_wrapper');
                if ($w.find('.sub_site_row').length > 1) {
                    $(this).closest('.sub_site_row').remove();
                }
            });
        });
    </script>

    <script>
        ckediter('#contract_sec');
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
