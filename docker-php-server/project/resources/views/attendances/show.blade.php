@extends('layouts.app')
@section('page-title')
    {{ __('Attendance Detail') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('attendance.index') }}">{{ __('attendances') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Attendance Detail') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-12 col-lg-12">
            {{-- ข้อมูลทั่วไป --}}
            <div class="card">
                <div class="card-header">
                    <h4>{{ __('Attendance Details') }}</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Guard Name') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $guard->name ?? '-' }}</p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Client Name') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $client->name ?? '-' }}</p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Client Location') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $location->location ?? '-' }}</p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Date') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ dateFormat($attendance->date) }}</p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Start Time') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ timeFormat($attendance->start_time) }}</p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('End Time') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ !empty($attendance->end_time) ? timeFormat($attendance->end_time) : '-' }}</p>
                            </div>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Working Duration') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">
                                    @if ($attendance->start_time && $attendance->end_time)
                                        @php
                                            $start = \Carbon\Carbon::parse($attendance->date . ' ' . $attendance->start_time);
                                            $end = \Carbon\Carbon::parse($attendance->date . ' ' . $attendance->end_time);
                                            if ($end->lt($start)) {
                                                $end->addDay();
                                            }
                                            $diff = $start->diff($end);
                                            $parts = [];
                                            if ($diff->h > 0) $parts[] = $diff->h . ' ' . __('hrs');
                                            if ($diff->i > 0) $parts[] = $diff->i . ' ' . __('mins');
                                            if (empty($parts)) $parts[] = '0 ' . __('mins');
                                        @endphp
                                        {{ implode(' ', $parts) }}
                                    @elseif ($attendance->start_time && !$attendance->end_time)
                                        @php
                                            $start = \Carbon\Carbon::parse($attendance->date . ' ' . $attendance->start_time);
                                            $now = \Carbon\Carbon::now();
                                            $diff = $start->diff($now);
                                            $parts = [];
                                            if ($diff->h > 0) $parts[] = $diff->h . ' ' . __('hrs');
                                            if ($diff->i > 0) $parts[] = $diff->i . ' ' . __('mins');
                                            if (empty($parts)) $parts[] = '0 ' . __('mins');
                                        @endphp
                                        {{ implode(' ', $parts) }}
                                        <span class="badge bg-success ms-1">{{ __('Working') }}</span>
                                    @else
                                        -
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="detail-group">
                                <h5 class="card-title mt-2">{{ __('Notes') }}</h5>
                                <p class="card-subtitle mb-2 text-muted">{{ $attendance->notes ?? '-' }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ข้อมูล GPS เช็คอิน / เช็คเอาท์ --}}
            @if ($attendance->check_in_latitude || $attendance->check_out_latitude)
                <div class="card">
                    <div class="card-header">
                        <h4>{{ __('GPS Coordinates') }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @if ($attendance->check_in_latitude && $attendance->check_in_longitude)
                                <div class="col-md-6">
                                    <div class="detail-group">
                                        <h5 class="card-title mt-2">{{ __('Check-In Location') }}</h5>
                                        <p class="card-subtitle mb-2 text-muted">
                                            {{ $attendance->check_in_latitude }}, {{ $attendance->check_in_longitude }}
                                        </p>
                                        <button type="button" class="btn btn-sm btn-outline-primary mt-1 btn-show-map"
                                            data-lat="{{ $attendance->check_in_latitude }}"
                                            data-lng="{{ $attendance->check_in_longitude }}"
                                            data-label="{{ __('Check-In Location') }}">
                                            <i data-feather="map-pin" class="me-1"></i>{{ __('View on Map') }}
                                        </button>
                                    </div>
                                </div>
                            @endif
                            @if ($attendance->check_out_latitude && $attendance->check_out_longitude)
                                <div class="col-md-6">
                                    <div class="detail-group">
                                        <h5 class="card-title mt-2">{{ __('Check-Out Location') }}</h5>
                                        <p class="card-subtitle mb-2 text-muted">
                                            {{ $attendance->check_out_latitude }}, {{ $attendance->check_out_longitude }}
                                        </p>
                                        <button type="button" class="btn btn-sm btn-outline-primary mt-1 btn-show-map"
                                            data-lat="{{ $attendance->check_out_latitude }}"
                                            data-lng="{{ $attendance->check_out_longitude }}"
                                            data-label="{{ __('Check-Out Location') }}">
                                            <i data-feather="map-pin" class="me-1"></i>{{ __('View on Map') }}
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            {{-- Map Modal --}}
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

            {{-- รูปถ่ายการแต่งกาย --}}
            @if ($attendance->check_in_photo || $attendance->check_out_photo)
                <div class="card">
                    <div class="card-header">
                        <h4>{{ __('Uniform Photos') }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @if ($attendance->check_in_photo)
                                <div class="col-md-4 col-lg-3">
                                    <div class="detail-group text-center">
                                        <h5 class="card-title mt-2">{{ __('Check-In Photo') }}</h5>
                                        <img class="img-fluid rounded"
                                            src="{{ asset('storage/upload/attendance/' . $attendance->check_in_photo) }}"
                                            alt="Check-In Photo"
                                            style="max-height: 300px; object-fit: cover; cursor: pointer;"
                                            onclick="window.open(this.src, '_blank')">
                                    </div>
                                </div>
                            @endif
                            @if ($attendance->check_out_photo)
                                <div class="col-md-4 col-lg-3">
                                    <div class="detail-group text-center">
                                        <h5 class="card-title mt-2">{{ __('Check-Out Photo') }}</h5>
                                        <img class="img-fluid rounded"
                                            src="{{ asset('storage/upload/attendance/' . $attendance->check_out_photo) }}"
                                            alt="Check-Out Photo"
                                            style="max-height: 300px; object-fit: cover; cursor: pointer;"
                                            onclick="window.open(this.src, '_blank')">
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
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
