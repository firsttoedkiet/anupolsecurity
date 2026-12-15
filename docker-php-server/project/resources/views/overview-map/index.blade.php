@extends('layouts.app')
@section('page-title')
    {{ __('Client locations map overview') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('client.index') }}">{{ __('Client') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Client locations map overview') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card mb-3">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Map filters') }}</h5>
                </div>
                <div class="card-body">
                    <form method="get" action="{{ route('overview-map.index') }}" class="row g-3 align-items-start">
                        <input type="hidden" name="filter_submit" value="1">
                        <div class="col-md-4 col-lg-3">
                            <label class="form-label mb-2" for="overviewFilterZone">{{ __('Define Zone') }}</label>
                            <select name="parameter_zone_id" id="overviewFilterZone" class="form-select">
                                <option value="">{{ __('All zones') }}</option>
                                @foreach ($parameterZoneOptions as $zoneId => $zoneName)
                                    <option value="{{ $zoneId }}" @selected($selectedZoneId !== null && (int) $selectedZoneId === (int) $zoneId)>{{ $zoneName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <label class="form-label mb-2" for="overviewFilterClients">{{ __('Client') }}</label>
                            <select name="client_id[]" id="overviewFilterClients" class="form-select" multiple aria-describedby="overviewFilterClientsHelp">
                                @foreach ($clientOptions as $c)
                                    <option value="{{ $c->id }}" @selected(in_array((int) $c->id, $selectedClientIds ?? [], true))>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 col-lg-5">
                            <label class="form-label mb-2 d-block">{{ __('Pin types') }}</label>
                            <div class="d-flex flex-wrap gap-3 align-items-center">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" name="kind_client" id="overviewKindClient" value="1" @checked($kindClientChecked)>
                                    <label class="form-check-label" for="overviewKindClient">{{ __('Client primary location') }}</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" name="kind_site" id="overviewKindSite" value="1" @checked($kindSiteChecked)>
                                    <label class="form-check-label" for="overviewKindSite">{{ __('Main site') }}</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" name="kind_sub" id="overviewKindSub" value="1" @checked($kindSubChecked)>
                                    <label class="form-check-label" for="overviewKindSub">{{ __('Sub-site') }}</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">{{ __('Apply filter') }}</button>
                            <a href="{{ route('overview-map.index') }}" class="btn btn-outline-secondary">{{ __('Reset filters') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @if (googleMapsApiKey())
        <style>
            #overviewMapAllPins { min-height: 560px; width: 100%; }
            .map-pin-info { min-width: 220px; max-width: 320px; }
            .map-pin-info .map-pin-kind { font-size: 0.7rem; }
        </style>
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __('All client locations on map') }}</h5>
                    </div>
                    <div class="card-body">
                        <div id="overviewMapEmpty" class="alert alert-light mb-0 @if (!empty($mapPins)) d-none @endif">
                            {{ __('No pinned locations on map') }}
                        </div>
                        <div id="overviewMapWrap" class="@if (empty($mapPins)) d-none @endif">
                            <div id="overviewMapAllPins" class="rounded border"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-warning mb-0">{{ __('Configure Google Maps API key in settings to view the map.') }}</div>
    @endif
@endsection

@push('script-page')
<script>
$(function () {
    var $clientSel = $('#overviewFilterClients');
    if (!$.fn.select2 || !$clientSel.length) {
        return;
    }
    if ($clientSel.hasClass('select2-hidden-accessible')) {
        $clientSel.select2('destroy');
    }
    $clientSel.select2({
        width: '100%',
        placeholder: @json(__('Select clients')),
        allowClear: true,
        closeOnSelect: false,
        dropdownParent: $clientSel.closest('form'),
    });
});
</script>
@endpush

@if (googleMapsApiKey())
@push('script-page')
@php
    $overviewMapKindLabels = [
        'client' => __('Client primary location'),
        'site' => __('Main site'),
        'sub' => __('Sub-site'),
    ];
@endphp
<script>
(function () {
    var apiKey = @json(googleMapsApiKey());
    if (!apiKey) return;

    var pins = @json($mapPins ?? []);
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

    var kindLabel = @json($overviewMapKindLabels);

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
        var el = document.getElementById('overviewMapAllPins');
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
