@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')
@section('page-title')
    {{ __('Patrol day detail') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('patrol-work.index') }}">{{ __('Patrol work') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Patrol day detail') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    @php
        $tz = config('app.timezone');
        $dateFormatted = btDate(\Carbon\Carbon::parse($visitDate)->timezone($tz), 'd/m/Y');
    @endphp
    <div class="row">
        <div class="col-md-12 col-lg-12">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h4 class="mb-0">{{ __('Patrol day detail') }}</h4>
                        <p class="text-muted mb-0 small">
                            {{ $dayUser->name }} — {{ $dateFormatted }}
                            · {{ __('Visits this day') }}: {{ $visits->count() }}
                        </p>
                    </div>
                    <a href="{{ route('patrol-work.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Back to list') }}</a>
                </div>
            </div>

            @foreach ($visits as $visit)
                @php
                    $loc = $visit->clientLocation;
                    $clientName = $loc?->client?->users?->name ?? '—';
                    $siteLabel = $loc ? $loc->mainSiteShortLabel() : '—';
                    $durationText = '—';
                    if ($visit->check_in_at && $visit->check_out_at) {
                        $mins = $visit->check_in_at->diffInMinutes($visit->check_out_at);
                        $durationText = intdiv($mins, 60) . __(' hr ') . ($mins % 60) . __(' min');
                    } elseif ($visit->check_in_at) {
                        $durationText = __('Open (no check-out yet)');
                    }
                @endphp
                <div class="card mb-3" id="patrol-visit-{{ $visit->id }}">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h5 class="mb-0">{{ $siteLabel }}</h5>
                        <div class="d-flex flex-wrap align-items-center gap-1">
                            @canany(['edit patrol work', 'manage patrol work'])
                                <a class="btn btn-sm btn-outline-secondary customModal"
                                    href="#"
                                    data-size="lg"
                                    data-url="{{ route('patrol-work.edit', $visit->id) }}"
                                    data-title="{{ __('Edit patrol visit') }}"
                                    data-bs-toggle="tooltip"
                                    data-bs-original-title="{{ __('Edit') }}">
                                    <i data-feather="edit" class="align-text-bottom"></i>
                                </a>
                            @endcanany
                            @can('manage patrol work')
                                {!! Form::open(['method' => 'DELETE', 'route' => ['patrol-work.destroy', $visit->id], 'class' => 'd-inline']) !!}
                                <a class="btn btn-sm btn-outline-danger confirm_dialog"
                                    data-bs-toggle="tooltip"
                                    data-bs-original-title="{{ __('Delete') }}" href="#">
                                    <i data-feather="trash-2" class="align-text-bottom"></i>
                                </a>
                                {!! Form::close() !!}
                            @endcan
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 col-lg-4">
                                <div class="detail-group">
                                    <h5 class="card-title mt-2">{{ __('Staff') }}</h5>
                                    <p class="card-subtitle mb-2 text-muted">{{ $visit->user?->name ?? '—' }}</p>
                                </div>
                            </div>
                            <div class="col-md-4 col-lg-4">
                                <div class="detail-group">
                                    <h5 class="card-title mt-2">{{ __('Client Name') }}</h5>
                                    <p class="card-subtitle mb-2 text-muted">{{ $clientName }}</p>
                                </div>
                            </div>
                            <div class="col-md-4 col-lg-4">
                                <div class="detail-group">
                                    <h5 class="card-title mt-2">{{ __('Site') }}</h5>
                                    <p class="card-subtitle mb-2 text-muted">{{ $siteLabel }}</p>
                                </div>
                            </div>
                            <div class="col-md-4 col-lg-4">
                                <div class="detail-group">
                                    <h5 class="card-title mt-2">{{ __('Check-in at') }}</h5>
                                    <p class="card-subtitle mb-2 text-muted">
                                        {{ ($visit->check_in_at ? btDate($visit->check_in_at->timezone($tz), 'd/m/Y H:i') : '—') }}
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-4 col-lg-4">
                                <div class="detail-group">
                                    <h5 class="card-title mt-2">{{ __('Check-out at') }}</h5>
                                    <p class="card-subtitle mb-2 text-muted">
                                        {{ ($visit->check_out_at ? btDate($visit->check_out_at->timezone($tz), 'd/m/Y H:i') : '—') }}
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-4 col-lg-4">
                                <div class="detail-group">
                                    <h5 class="card-title mt-2">{{ __('Duration') }}</h5>
                                    <p class="card-subtitle mb-2 text-muted">{{ $durationText }}</p>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="detail-group">
                                    <h5 class="card-title mt-2">{{ __('Notes') }}</h5>
                                    <p class="card-subtitle mb-2 text-muted">{{ $visit->notes ?? '—' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($visit->check_in_latitude || $visit->check_out_latitude)
                    <div class="card mb-3">
                        <div class="card-header">
                            <h4 class="mb-0">{{ __('GPS Coordinates') }} — {{ $siteLabel }}</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @if ($visit->check_in_latitude && $visit->check_in_longitude)
                                    <div class="col-md-6">
                                        <div class="detail-group">
                                            <h5 class="card-title mt-2">{{ __('Check-In Location') }}</h5>
                                            <p class="card-subtitle mb-2 text-muted">
                                                {{ $visit->check_in_latitude }}, {{ $visit->check_in_longitude }}
                                            </p>
                                            <button type="button" class="btn btn-sm btn-outline-primary mt-1 btn-show-map"
                                                data-lat="{{ $visit->check_in_latitude }}"
                                                data-lng="{{ $visit->check_in_longitude }}"
                                                data-label="{{ __('Check-In Location') }} — {{ $siteLabel }}">
                                                <i data-feather="map-pin" class="me-1"></i>{{ __('View on Map') }}
                                            </button>
                                        </div>
                                    </div>
                                @endif
                                @if ($visit->check_out_latitude && $visit->check_out_longitude)
                                    <div class="col-md-6">
                                        <div class="detail-group">
                                            <h5 class="card-title mt-2">{{ __('Check-Out Location') }}</h5>
                                            <p class="card-subtitle mb-2 text-muted">
                                                {{ $visit->check_out_latitude }}, {{ $visit->check_out_longitude }}
                                            </p>
                                            <button type="button" class="btn btn-sm btn-outline-primary mt-1 btn-show-map"
                                                data-lat="{{ $visit->check_out_latitude }}"
                                                data-lng="{{ $visit->check_out_longitude }}"
                                                data-label="{{ __('Check-Out Location') }} — {{ $siteLabel }}">
                                                <i data-feather="map-pin" class="me-1"></i>{{ __('View on Map') }}
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                @if ($visit->check_in_photo || $visit->check_out_photo)
                    <div class="card mb-3">
                        <div class="card-header">
                            <h4 class="mb-0">{{ __('Patrol photos') }} — {{ $siteLabel }}</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @if ($visit->check_in_photo)
                                    <div class="col-md-4 col-lg-3">
                                        <div class="detail-group text-center">
                                            <h5 class="card-title mt-2">{{ __('Check-In Photo') }}</h5>
                                            <img class="img-fluid rounded"
                                                src="{{ asset('storage/patrol-work-visits/' . $visit->check_in_photo) }}"
                                                alt="{{ __('Check-In Photo') }}"
                                                style="max-height: 300px; object-fit: cover; cursor: pointer;"
                                                onclick="window.open(this.src, '_blank')">
                                        </div>
                                    </div>
                                @endif
                                @if ($visit->check_out_photo)
                                    <div class="col-md-4 col-lg-3">
                                        <div class="detail-group text-center">
                                            <h5 class="card-title mt-2">{{ __('Check-Out Photo') }}</h5>
                                            <img class="img-fluid rounded"
                                                src="{{ asset('storage/patrol-work-visits/' . $visit->check_out_photo) }}"
                                                alt="{{ __('Check-Out Photo') }}"
                                                style="max-height: 300px; object-fit: cover; cursor: pointer;"
                                                onclick="window.open(this.src, '_blank')">
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach

            <div class="modal fade" id="mapModal" tabindex="-1" aria-labelledby="mapModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="mapModalLabel">{{ __('Location') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-0">
                            <div id="mapContainer" style="height: 450px; width: 100%;"></div>
                        </div>
                        <div class="modal-footer">
                            <a id="mapGoogleLink" href="#" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i data-feather="external-link" class="me-1"></i>{{ __('Open in Google Maps') }}
                            </a>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('css-page')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <style>
        #mapContainer { z-index: 1; }
    </style>
@endpush

@push('script-page')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (function () {
            var map = null;
            var mapModal = document.getElementById('mapModal');

            if (mapModal) {
                mapModal.addEventListener('shown.bs.modal', function () {
                    if (map) map.invalidateSize();
                });
            }

            document.querySelectorAll('.btn-show-map').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var lat = parseFloat(this.dataset.lat);
                    var lng = parseFloat(this.dataset.lng);
                    var label = this.dataset.label || 'Location';

                    document.getElementById('mapModalLabel').textContent = label;
                    document.getElementById('mapGoogleLink').href =
                        'https://www.google.com/maps?q=' + lat + ',' + lng;

                    if (map) {
                        map.remove();
                        map = null;
                    }

                    var bsModal = new bootstrap.Modal(mapModal);
                    bsModal.show();

                    setTimeout(function () {
                        map = L.map('mapContainer').setView([lat, lng], 16);
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; OpenStreetMap'
                        }).addTo(map);
                        L.marker([lat, lng]).addTo(map)
                            .bindPopup('<b>' + label + '</b><br>' + lat + ', ' + lng)
                            .openPopup();
                        map.invalidateSize();
                    }, 300);
                });
            });
        })();
    </script>
@endpush
