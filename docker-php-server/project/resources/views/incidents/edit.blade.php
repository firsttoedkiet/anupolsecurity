@extends('layouts.app')
@section('page-title')
    {{ __('Edit Incident') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('incident.index') }}">{{ __('Incident') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Edit') }}</a>
        </li>
    </ul>
@endsection
@section('content')
    <div class="row">
        {{ Form::model($incident, ['route' => ['incident.update', encrypt($incident->id)], 'method' => 'PUT', 'enctype' => 'multipart/form-data']) }}

        <div class="row">
            <div class="col-xl-12 col-md-12">
                <div class="card">
                    <div class="card-header">
                        {{ __('Edit Incident') }}
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('name', __('Name'), ['class' => 'form-label']) }}
                                {{ Form::text('name', null, ['class' => 'form-control', 'placeholder' => __('Enter Name'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('client_id', __('Client'), ['class' => 'form-label']) }}
                                {!! Form::select('client_id', $clients, null, [
                                    'class' => 'form-control  basic-select hidesearch',
                                    'required' => 'required',
                                ]) !!}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('reporter_institution_name', __('Reporter Institution Name'), ['class' => 'form-label']) }}
                                {{ Form::text('reporter_institution_name', null, ['class' => 'form-control', 'placeholder' => __('Enter Reporter Institution Name'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('reporter_address', __('Reporter Address'), ['class' => 'form-label']) }}
                                {{ Form::text('reporter_address', null, ['class' => 'form-control', 'placeholder' => __('Enter Reporter Address'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('reporter_phone_number', __('Reporter Phone Number'), ['class' => 'form-label']) }}
                                {{ Form::text('reporter_phone_number', null, ['class' => 'form-control', 'placeholder' => __('Enter Reporter Phone Number'), 'required' => 'required']) }}
                            </div>
                            @php
                                $locData = json_decode($incident->incident_location, true);
                                $locAddress = is_array($locData) ? ($locData['address'] ?? '') : ($incident->incident_location ?? '');
                                $locLat = is_array($locData) ? ($locData['lat'] ?? null) : null;
                                $locLng = is_array($locData) ? ($locData['lng'] ?? null) : null;
                            @endphp
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('location_address', __('Incident Location'), ['class' => 'form-label']) }}
                                <input type="text" class="form-control" id="location_address" placeholder="{{ __('Enter address or location detail') }}" value="{{ $locAddress }}">
                            </div>
                            <div class="form-group col-md-8 col-lg-8">
                                {{ Form::label('incident_map_label', __('Pin Location on Map'), ['class' => 'form-label']) }}
                                <input type="hidden" name="incident_location" id="incident_location_json" value="{{ $incident->incident_location }}">
                                <div class="d-flex gap-2 mb-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="btn_my_location">
                                        <i data-feather="crosshair" style="width:14px;height:14px;"></i> {{ __('My Location') }}
                                    </button>
                                    <span class="text-muted align-self-center" style="font-size:12px;" id="location_coords">
                                        @if ($locLat && $locLng)
                                            Lat: {{ $locLat }}, Lng: {{ $locLng }}
                                        @endif
                                    </span>
                                </div>
                                <div id="incident_map" style="height: 300px; border-radius: 8px; border: 1px solid #dee2e6;"></div>
                                <small class="text-muted mt-1 d-block">{{ __('Click on map to drop pin, or drag the pin to adjust') }}</small>
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('date_time', __('Incident Date & Time'), ['class' => 'form-label']) }}
                                {{ Form::datetimeLocal('date_time', null, ['class' => 'form-control']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('gender', __('Gender'), ['class' => 'form-label']) }}
                                {!! Form::select('gender', $gender, null, [
                                    'class' => 'form-control  basic-select hidesearch',
                                    'required' => 'required',
                                ]) !!}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('guard_id', __('Guard'), ['class' => 'form-label']) }}
                                {!! Form::select('guard_id', $guards, null, [
                                    'class' => 'form-control  basic-select hidesearch',
                                    'required' => 'required',
                                ]) !!}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('age', __('Age'), ['class' => 'form-label']) }}
                                {{ Form::number('age', null, ['class' => 'form-control', 'placeholder' => __('Enter Age'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('phone_number', __('Phone Number'), ['class' => 'form-label']) }}
                                {{ Form::text('phone_number', null, ['class' => 'form-control', 'placeholder' => __('Enter Phone Number'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('incident_no', __('Incident No.'), ['class' => 'form-label']) }}
                                {{ Form::text('incident_no', null, ['class' => 'form-control', 'placeholder' => __('Enter Incident No.'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('occupation', __('Occupation'), ['class' => 'form-label']) }}
                                {{ Form::text('occupation', null, ['class' => 'form-control', 'placeholder' => __('Enter Occupation'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('severity', __('Severity'), ['class' => 'form-label']) }}
                                {!! Form::select('severity', ['general' => __('General'), 'urgent' => __('Urgent'), 'emergency' => __('Emergency')], null, [
                                    'class' => 'form-control basic-select hidesearch',
                                ]) !!}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('incident_photo', __('Incident Photos'), ['class' => 'form-label']) }}
                                {{ Form::file('incident_photo[]', ['class' => 'form-control', 'multiple' => true]) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('incident_occurred_reason', __('Incident Occurred Reason'), ['class' => 'form-label']) }}
                                {{ Form::textarea('incident_occurred_reason', null, ['class' => 'form-control', 'rows' => '2', 'placeholder' => __('Enter Incident Occurred Reason'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('incident_occurred_place', __('Incident Occurred Place'), ['class' => 'form-label']) }}
                                {{ Form::textarea('incident_occurred_place', null, ['class' => 'form-control', 'rows' => '2', 'placeholder' => __('Enter Incident Occurred Place'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('injury_or_damage_note', __('Injury or Damage Note'), ['class' => 'form-label']) }}
                                {{ Form::textarea('injury_or_damage_note', null, ['class' => 'form-control', 'rows' => '2', 'placeholder' => __('Enter Injury or Damage Note'), 'required' => 'required']) }}
                            </div>
                            <div class="form-group col-md-4 col-lg-4">
                                {{ Form::label('conversion_with_person', __('Conversion With Person'), ['class' => 'form-label']) }}
                                {{ Form::textarea('conversion_with_person', null, ['class' => 'form-control', 'rows' => '2', 'placeholder' => __('Enter Conversion With Person'), 'required' => 'required']) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row ">
            <div class="form-group text-end">
                {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary ml-10']) }}
            </div>
        </div>
        {{ Form::close() }}
    </div>
@endsection

@push('css-page')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <style>
        #incident_map { z-index: 0; }
    </style>
@endpush

@push('script-page')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (function () {
            var initLat = {{ $locLat ?? 13.7563 }};
            var initLng = {{ $locLng ?? 100.5018 }};
            var hasExisting = {{ ($locLat && $locLng) ? 'true' : 'false' }};
            var initZoom = hasExisting ? 16 : 13;

            var map = L.map('incident_map').setView([initLat, initLng], initZoom);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            var marker = null;

            function setPin(lat, lng) {
                if (marker) {
                    marker.setLatLng([lat, lng]);
                } else {
                    marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                    marker.on('dragend', function () {
                        var pos = marker.getLatLng();
                        updateLocation(pos.lat, pos.lng);
                    });
                }
                map.setView([lat, lng], 16);
                updateLocation(lat, lng);
            }

            function updateLocation(lat, lng) {
                var address = document.getElementById('location_address').value || '';
                document.getElementById('incident_location_json').value = JSON.stringify({
                    address: address,
                    lat: lat,
                    lng: lng
                });
                document.getElementById('location_coords').textContent = 'Lat: ' + lat.toFixed(6) + ', Lng: ' + lng.toFixed(6);
            }

            // Load existing pin
            if (hasExisting) {
                setPin(initLat, initLng);
            }

            map.on('click', function (e) {
                setPin(e.latlng.lat, e.latlng.lng);
            });

            document.getElementById('location_address').addEventListener('input', function () {
                if (marker) {
                    var pos = marker.getLatLng();
                    updateLocation(pos.lat, pos.lng);
                } else {
                    document.getElementById('incident_location_json').value = JSON.stringify({
                        address: this.value,
                        lat: null,
                        lng: null
                    });
                }
            });

            document.getElementById('btn_my_location').addEventListener('click', function () {
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(function (pos) {
                        setPin(pos.coords.latitude, pos.coords.longitude);
                    }, function () {
                        alert('ไม่สามารถดึงตำแหน่งปัจจุบันได้');
                    }, { enableHighAccuracy: true });
                }
            });

            if (!hasExisting && navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function (pos) {
                    map.setView([pos.coords.latitude, pos.coords.longitude], 14);
                });
            }
        })();
    </script>
@endpush
