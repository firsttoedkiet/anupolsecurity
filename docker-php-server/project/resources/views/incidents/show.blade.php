@extends('layouts.app')
@section('page-title')
    {{ __('Incident Detail') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('incident.index') }}">{{ __('incident') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#"> {{ __('Incident Detail') }}</a>
        </li>
    </ul>
@endsection

@section('card-action-btn')
@endsection
@section('content')
    <div class="row">
        <div class="col-md-12 col-lg-12">
            <div class="card">
                <div class="card-header">
                    <h4> {{ __('Incident Details') }}</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Name') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->name }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Client Name') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">
                                    {{ !empty($incident->clients) ? $incident->clients->name : '-' }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Reporter Institution Name') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->reporter_institution_name }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Reporter Address') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->reporter_address }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Reporter Phone Number') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->reporter_phone_number }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Severity') }}</h5>
                                @php
                                    $severityLabels = ['general' => __('General'), 'urgent' => __('Urgent'), 'emergency' => __('Emergency')];
                                    $severityColors = ['general' => 'secondary', 'urgent' => 'warning', 'emergency' => 'danger'];
                                    $sv = $incident->severity ?? 'general';
                                @endphp
                                <p class="card-subtitle mb-2">
                                    <span class="badge bg-{{ $severityColors[$sv] ?? 'secondary' }}">{{ $severityLabels[$sv] ?? ucfirst($sv) }}</span>
                                </p>
                            </div>
                        </div>
                        @php
                            $locationData = json_decode($incident->incident_location, true);
                            $showLocAddress = is_array($locationData) ? ($locationData['address'] ?? '') : ($incident->incident_location ?? '');
                            $showLocLat = is_array($locationData) ? ($locationData['lat'] ?? null) : null;
                            $showLocLng = is_array($locationData) ? ($locationData['lng'] ?? null) : null;
                        @endphp
                        <div class="col-md-{{ ($showLocLat && $showLocLng) ? '8' : '4' }} col-lg-{{ ($showLocLat && $showLocLng) ? '8' : '4' }}">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Incident Location') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $showLocAddress ?: '-' }}</p>
                                @if ($showLocLat && $showLocLng)
                                    <p class="card-subtitle mb-1 text-muted">
                                        <small><i class="ti ti-map-pin"></i> {{ $showLocLat }}, {{ $showLocLng }}</small>
                                    </p>
                                    <div id="show_incident_map" style="height: 250px; border-radius: 8px; border: 1px solid #dee2e6; margin-top: 8px;"></div>
                                    <a href="https://www.google.com/maps?q={{ $showLocLat }},{{ $showLocLng }}" target="_blank" class="btn btn-sm btn-outline-primary mt-2">
                                        <i class="ti ti-map"></i> {{ __('Open in Google Maps') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Incident Date & Time') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->date_time }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Gender') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->gender }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Guard Name') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">
                                    {{ !empty($incident->guards) ? $incident->guards->name : '-' }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Age') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->age }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Phone Number') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->phone_number }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Incident No.') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->incident_no }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Occupation') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->occupation }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Incident Occurred Reason') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->incident_occurred_reason }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Incident Occurred Place') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->incident_occurred_place }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Injury or Damage Note') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->injury_or_damage_note }} </p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Conversion With Person') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $incident->conversion_with_person }} </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @php
                $photos = json_decode($incident->incident_photos);
            @endphp
            @if ($photos && count($photos) > 0)
                <div class="card">
                    <div class="card-header">
                        <h4> {{ __('Incident Photos') }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach ($photos as $photo)
                                @if ($photo)
                                    <div class="col-md-2 col-lg-2 ">
                                        <div class="detail-group">
                                            <img class="img-fluid mh-50"
                                                src="{{ Storage::url('upload/incident/' . $photo) }}" alt="">
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@if ($showLocLat && $showLocLng)
@push('css-page')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <style>
        #show_incident_map { z-index: 0; }
    </style>
@endpush

@push('script-page')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (function () {
            var lat = {{ $showLocLat }};
            var lng = {{ $showLocLng }};
            var map = L.map('show_incident_map').setView([lat, lng], 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);
            L.marker([lat, lng]).addTo(map)
                .bindPopup('<b>{{ addslashes($showLocAddress) }}</b><br>' + lat + ', ' + lng)
                .openPopup();
        })();
    </script>
@endpush
@endif
