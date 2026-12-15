@extends('layouts.app')
@section('page-title')
    {{ __('Parameter zone site detail') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('parameter-zone.browse') }}">{{ __('Zone detail overview') }}</a>
        </li>
        @if ($parameterZone)
            <li class="breadcrumb-item">
                <a href="{{ route('parameter-zone.show', encrypt($parameterZone->id)) }}">{{ $parameterZone->name }}</a>
            </li>
        @endif
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Site') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    @php
        $subSitesAll = is_array($location->sub_sites) ? $location->sub_sites : [];
        $mainLat = $location->latitude !== null && $location->latitude !== '' ? (string) $location->latitude : null;
        $mainLng = $location->longitude !== null && $location->longitude !== '' ? (string) $location->longitude : null;
        $mainMapUrl = $mainLat !== null && $mainLng !== null
            ? 'https://www.google.com/maps?q=' . rawurlencode($mainLat . ',' . $mainLng)
            : null;
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="mb-2">{{ $location->site_name ?: $location->location ?: __('Site') }}</h5>
                    <p class="mb-1 text-muted small">
                        @if ($clientUser)
                            <strong>{{ __('Client') }}:</strong> {{ $clientUser->name }}
                        @endif
                        @if ($parameterZone)
                            &nbsp;|&nbsp; <strong>{{ __('Parameter zone') }}:</strong> {{ $parameterZone->name }}
                        @endif
                    </p>
                    @if ($location->location)
                        <p class="mb-0 small"><strong>{{ __('Location') }}:</strong> {{ $location->location }}</p>
                    @endif
                </div>
            </div>

            @if ($clientUser && googleMapsApiKey())
                <style>
                    #siteDetailOrgMapPins { min-height: 560px; width: 100%; }
                    .map-pin-info { min-width: 220px; max-width: 320px; }
                    .map-pin-info .map-pin-kind { font-size: 0.7rem; }
                </style>
                <div class="card mb-3">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h5 class="mb-0">{{ __('Parameter zone client organization map') }}</h5>
                        @can('manage client')
                            <a href="{{ route('overview-map.index', [
                                'filter_submit' => 1,
                                'client_id' => [$clientUser->id],
                                'kind_client' => 1,
                                'kind_site' => 1,
                                'kind_sub' => 1,
                            ]) }}"
                                class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener noreferrer">
                                <i class="ti ti-external-link align-text-bottom"></i>
                                {{ __('Open full client map') }}
                            </a>
                        @endcan
                    </div>
                    <div class="card-body pt-0">
                        <p class="small text-muted mb-3">{{ __('Parameter zone client organization map hint') }}</p>
                        <div id="siteDetailOrgMapEmpty" class="alert alert-light mb-0 @if (! empty($clientMapPins)) d-none @endif">
                            {{ __('No pinned locations on map') }}
                        </div>
                        <div id="siteDetailOrgMapWrap" class="@if (empty($clientMapPins)) d-none @endif">
                            <div id="siteDetailOrgMapPins" class="rounded border"></div>
                        </div>
                    </div>
                </div>
            @elseif ($clientUser)
                <div class="alert alert-warning mb-3">{{ __('Configure Google Maps API key in settings to view the map.') }}</div>
            @endif

            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Main site (check-in)') }}</h5>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">{{ __('Parameter zone site main check-in hint') }}</p>
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="text-muted small text-uppercase">{{ __('Site Instruction') }}</label>
                            <div class="border rounded p-3 bg-light small">
                                {!! $location->site_instruction
                                    ? nl2br(e(strip_tags((string) $location->site_instruction)))
                                    : '—' !!}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small text-uppercase">{{ __('Latitude') }}</label>
                            <p class="mb-0 fw-semibold">{{ $mainLat ?? '—' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small text-uppercase">{{ __('Longitude') }}</label>
                            <p class="mb-0 fw-semibold">{{ $mainLng ?? '—' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small text-uppercase">{{ __('Radius (m)') }}</label>
                            <p class="mb-0 fw-semibold">{{ $location->radius !== null && $location->radius !== '' ? $location->radius : '—' }}</p>
                        </div>
                        <div class="col-12">
                            @if ($mainMapUrl)
                                <a href="{{ $mainMapUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm">
                                    <i class="ti ti-map-pin align-text-bottom"></i>
                                    {{ __('Open in Google Maps') }}
                                </a>
                            @else
                                <span class="text-muted small">{{ __('No coordinates for map.') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">{{ __('Sub-site and checkpoint') }}</h5>
                    @if ($clientUser && (Gate::check('manage spot check') || Gate::check('show spot check')))
                        <a href="{{ route('spot-check.index', ['client' => $clientUser->id]) }}" target="_blank" rel="noopener noreferrer"
                            class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-external-link align-text-bottom"></i>
                            {{ __('Spot check reports for this client') }}
                        </a>
                    @endif
                </div>
                <div class="card-body pt-0">
                    <p class="small text-muted mb-1">{{ __('Parameter zone site spot checkpoint hint') }}</p>
                    <p class="small text-muted mb-3">{{ __('Sub-site list paginated hint') }}</p>
                    @if ($subSitesPaginator->total() === 0)
                        <p class="text-muted small mb-0">{{ __('No sub-sites defined.') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('Sub-site name') }}</th>
                                        <th>{{ __('Site Instruction') }}</th>
                                        <th>{{ __('Latitude') }}</th>
                                        <th>{{ __('Longitude') }}</th>
                                        <th>{{ __('Radius (m)') }}</th>
                                        <th style="width: 140px;">{{ __('Open in Google Maps') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($subSitesPaginator as $sub)
                                        @php
                                            $sName = trim((string) ($sub['sub_site_name'] ?? ''));
                                            $sInstr = (string) ($sub['site_instruction'] ?? '');
                                            $sLat = isset($sub['latitude']) && $sub['latitude'] !== '' && $sub['latitude'] !== null
                                                ? (string) $sub['latitude']
                                                : null;
                                            $sLng = isset($sub['longitude']) && $sub['longitude'] !== '' && $sub['longitude'] !== null
                                                ? (string) $sub['longitude']
                                                : null;
                                            $sRad = $sub['radius'] ?? null;
                                            $sMap =
                                                $sLat !== null && $sLng !== null
                                                    ? 'https://www.google.com/maps?q=' . rawurlencode($sLat . ',' . $sLng)
                                                    : null;
                                            $rowNum =
                                                $subSitesPaginator->firstItem() !== null
                                                    ? $subSitesPaginator->firstItem() + $loop->index
                                                    : $loop->iteration;
                                        @endphp
                                        <tr>
                                            <td class="align-middle">{{ $rowNum }}</td>
                                            <td class="align-middle">{{ $sName !== '' ? $sName : '—' }}</td>
                                            <td class="align-middle small">
                                                {!! $sInstr !== '' ? nl2br(e(strip_tags($sInstr))) : '—' !!}</td>
                                            <td class="align-middle small">{{ $sLat ?? '—' }}</td>
                                            <td class="align-middle small">{{ $sLng ?? '—' }}</td>
                                            <td class="align-middle small">{{ $sRad !== null && $sRad !== '' ? $sRad : '—' }}</td>
                                            <td class="align-middle">
                                                @if ($sMap)
                                                    <a href="{{ $sMap }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary py-0">
                                                        <i class="ti ti-map-pin"></i>
                                                    </a>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if ($subSitesPaginator->hasPages())
                            <div class="d-flex justify-content-end mt-3">{{ $subSitesPaginator->links() }}</div>
                        @endif
                    @endif
                </div>
            </div>

            @can('manage attendance')
                <div class="card mb-3">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __('Site attendance check history') }}</h5>
                    </div>
                    <div class="card-body pt-0">
                        <p class="small text-muted mb-2">{{ __('Site attendance check history hint') }}</p>
                        <div class="table-responsive mb-0">
                            <table class="table table-sm table-hover table-bordered mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Guard Name') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Start Time') }}</th>
                                        <th>{{ __('End Time') }}</th>
                                        <th>{{ __('Check-In Location') }}</th>
                                        <th>{{ __('Check-Out Location') }}</th>
                                        <th class="text-end">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($locationAttendances as $att)
                                        @php
                                            $inMap =
                                                $att->check_in_latitude && $att->check_in_longitude
                                                    ? 'https://www.google.com/maps?q=' .
                                                        rawurlencode($att->check_in_latitude . ',' . $att->check_in_longitude)
                                                    : null;
                                            $outMap =
                                                $att->check_out_latitude && $att->check_out_longitude
                                                    ? 'https://www.google.com/maps?q=' .
                                                        rawurlencode($att->check_out_latitude . ',' . $att->check_out_longitude)
                                                    : null;
                                        @endphp
                                        <tr>
                                            <td>{{ $att->guards?->name ?? '—' }}</td>
                                            <td>{{ dateFormat($att->date) }}</td>
                                            <td>{{ ! empty($att->start_time) ? timeFormat($att->start_time) : '—' }}</td>
                                            <td>{{ ! empty($att->end_time) ? timeFormat($att->end_time) : '—' }}</td>
                                            <td class="small">
                                                @if ($inMap)
                                                    <a href="{{ $inMap }}" target="_blank" rel="noopener noreferrer">{{ __('View on Map') }}</a>
                                                    <span class="text-muted d-block">{{ $att->check_in_latitude }},
                                                        {{ $att->check_in_longitude }}</span>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td class="small">
                                                @if ($outMap)
                                                    <a href="{{ $outMap }}" target="_blank" rel="noopener noreferrer">{{ __('View on Map') }}</a>
                                                    <span class="text-muted d-block">{{ $att->check_out_latitude }},
                                                        {{ $att->check_out_longitude }}</span>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <a class="btn btn-sm btn-outline-primary" href="{{ route('attendance.show', encrypt($att->id)) }}"
                                                    target="_blank" rel="noopener noreferrer">
                                                    <i data-feather="eye" class="align-text-bottom" style="width:16px;height:16px;"></i>
                                                    {{ __('Detail') }}
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-3">{{ __('No records found.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($locationAttendances->hasPages())
                            <div class="d-flex justify-content-end mt-3">{{ $locationAttendances->links() }}</div>
                        @endif
                    </div>
                </div>
            @endcan

            @if (Gate::check('manage spot check') || Gate::check('show spot check'))
                <div class="card mb-3">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __('Site spot check history') }}</h5>
                    </div>
                    <div class="card-body pt-0">
                        <p class="small text-muted mb-2">{{ __('Site spot check history hint') }}</p>
                        <div class="table-responsive mb-0">
                            <table class="table table-sm table-hover table-bordered mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Guard Name') }}</th>
                                        <th>{{ __('Date and time') }}</th>
                                        <th>{{ __('Sub-site name') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Notes') }}</th>
                                        <th class="text-end">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($locationSpotChecks as $sc)
                                        @php
                                            $subIdx = (int) ($sc->sub_site_index ?? 0);
                                            $subName = $subSitesAll[$subIdx]['sub_site_name'] ?? null;
                                            $checkpointLabel =
                                                $subName !== null && trim((string) $subName) !== ''
                                                    ? trim((string) $subName)
                                                    : __('Point no') . ' ' . ($subIdx + 1);
                                        @endphp
                                        <tr>
                                            <td>{{ $sc->guardUser?->name ?? '—' }}</td>
                                            <td>{{ $sc->checked_at ? $sc->checked_at->format('d/m/Y H:i') : '—' }}</td>
                                            <td>{{ $checkpointLabel }}</td>
                                            <td>
                                                @if (($sc->status ?? 'normal') === 'abnormal')
                                                    <span class="badge bg-danger">{{ __('Abnormal') }}</span>
                                                @else
                                                    <span class="badge bg-success">{{ __('Normal') }}</span>
                                                @endif
                                            </td>
                                            <td class="small">{{ \Illuminate\Support\Str::limit((string) ($sc->notes ?? ''), 80) ?: '—' }}</td>
                                            <td class="text-end">
                                                <a class="btn btn-sm btn-outline-primary"
                                                    href="{{ route('spot-check.show', ['guard_id' => $sc->guard_id, 'client_location_id' => $sc->client_location_id, 'date' => $sc->checked_at ? $sc->checked_at->toDateString() : '']) }}"
                                                    target="_blank" rel="noopener noreferrer">
                                                    <i class="ti ti-external-link align-text-bottom"></i>
                                                    {{ __('View Detail') }}
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-3">{{ __('No records found.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($locationSpotChecks->hasPages())
                            <div class="d-flex justify-content-end mt-3">{{ $locationSpotChecks->links() }}</div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@if ($clientUser && googleMapsApiKey())
@push('script-page')
@php
    $siteDetailOrgMapKindLabels = [
        'client' => __('Client primary location'),
        'site' => __('Main site'),
        'sub' => __('Sub-site'),
    ];
@endphp
<script>
(function () {
    var apiKey = @json(googleMapsApiKey());
    if (!apiKey) return;

    var pins = @json($clientMapPins ?? []);
    var map = null;
    var markers = [];
    var circles = [];
    var infoWindow = null;
    var scriptLoading = false;

    function loadScript(cb) {
        if (window.google && window.google.maps) {
            cb();
            return;
        }
        if (scriptLoading) {
            var t = setInterval(function () {
                if (window.google && window.google.maps) {
                    clearInterval(t);
                    cb();
                }
            }, 50);
            return;
        }
        scriptLoading = true;
        var s = document.createElement('script');
        s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(apiKey);
        s.async = true;
        s.defer = true;
        s.onload = function () {
            scriptLoading = false;
            cb();
        };
        document.head.appendChild(s);
    }

    function clearOverlays() {
        if (infoWindow) {
            infoWindow.close();
        }
        markers.forEach(function (m) { m.setMap(null); });
        circles.forEach(function (c) { c.setMap(null); });
        markers = [];
        circles = [];
    }

    function pinColor(kind) {
        if (kind === 'client') return '#EA4335';
        if (kind === 'sub') return '#34A853';
        return '#4285F4';
    }

    function markerIconForKind(kind, withLabel) {
        return {
            path: google.maps.SymbolPath.CIRCLE,
            fillColor: pinColor(kind || 'site'),
            fillOpacity: 1,
            strokeColor: '#ffffff',
            strokeWeight: 2,
            scale: withLabel ? 12 : 10
        };
    }

    function escapeHtml(s) {
        if (s == null) return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    var kindLabel = @json($siteDetailOrgMapKindLabels);

    function buildInfoWindowHtml(p) {
        var title = p.title || p.label || '';
        var html = '<div class="map-pin-info small">';
        html += '<div class="fw-semibold mb-1">' + escapeHtml(title) + '</div>';
        if (p.kind && kindLabel[p.kind]) {
            html += '<div class="map-pin-kind text-muted mb-2">' + escapeHtml(kindLabel[p.kind]) + '</div>';
        }
        var rows = p.detail_rows || [];
        rows.forEach(function (row) {
            if (!row || row.value == null || row.value === '') return;
            html += '<div class="mb-1"><span class="text-muted">' + escapeHtml(row.label) + ':</span> ';
            html += '<span class="text-break">' + escapeHtml(String(row.value)) + '</span></div>';
        });
        html += '</div>';
        return html;
    }

    function ensureMap() {
        var el = document.getElementById('siteDetailOrgMapPins');
        if (!el || map) return;
        map = new google.maps.Map(el, {
            center: { lat: 13.7563, lng: 100.5018 },
            zoom: 12,
            mapTypeControl: true,
            streetViewControl: false,
            fullscreenControl: true
        });
        infoWindow = new google.maps.InfoWindow();
    }

    function drawPins() {
        if (!pins.length) return;
        ensureMap();
        clearOverlays();

        var bounds = new google.maps.LatLngBounds();

        pins.forEach(function (p) {
            var pos = { lat: p.lat, lng: p.lng };
            var pinText = p.marker_label != null && String(p.marker_label) !== '' ? String(p.marker_label) : '';
            var markerOpts = {
                position: pos,
                map: map,
                title: (p.title || p.label || '').replace(/\s+/g, ' ').trim(),
                icon: markerIconForKind(p.kind, pinText !== '')
            };
            if (pinText !== '') {
                markerOpts.label = {
                    text: pinText,
                    color: '#ffffff',
                    fontSize: pinText.length > 1 ? '10px' : '11px',
                    fontWeight: 'bold'
                };
            }
            var marker = new google.maps.Marker(markerOpts);
            marker.addListener('click', function () {
                infoWindow.setContent(buildInfoWindowHtml(p));
                infoWindow.open(map, marker);
            });
            markers.push(marker);
            bounds.extend(pos);

            if (p.radius && p.radius >= 1 && p.kind !== 'client') {
                var col = pinColor(p.kind);
                var circle = new google.maps.Circle({
                    map: map,
                    center: pos,
                    radius: p.radius,
                    fillColor: col,
                    fillOpacity: 0.12,
                    strokeColor: col,
                    strokeOpacity: 0.6,
                    strokeWeight: 1
                });
                circles.push(circle);
            }
        });

        if (markers.length === 1) {
            map.setCenter(bounds.getCenter());
            map.setZoom(15);
        } else {
            map.fitBounds(bounds, 48);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!pins.length) return;
        loadScript(function () {
            drawPins();
        });
    });
})();
</script>
@endpush
@endif
