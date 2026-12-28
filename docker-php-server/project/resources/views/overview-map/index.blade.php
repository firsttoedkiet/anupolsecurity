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
    @php
        $overviewMapKindLabels = [
            'client' => __('ตำแหน่งหลักของลูกค้า'),
            'site' => __('ไซต์หลัก'),
            'sub' => __('ไซต์ย่อย'),
        ];
    @endphp
    <style>
        #overviewMapAllPins { min-height: 560px; width: 100%; }
        .map-pin-info { min-width: 220px; max-width: 320px; }
        .map-pin-info .map-pin-kind { font-size: 0.7rem; }
        .overview-fallback-list {
            max-height: 460px;
            overflow-y: auto;
            border: 1px solid #e9ecef;
            border-radius: 0.5rem;
        }
        .overview-fallback-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }
    </style>
    @if (googleMapsApiKey())
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="mb-0">{{ __('All client locations on map') }}</h5>
                        @if (!empty($mapPins))
                            <span class="badge bg-light text-dark border">{{ number_format(count($mapPins)) }} {{ __('ตำแหน่ง') }}</span>
                        @endif
                    </div>
                    <div class="card-body">
                        <div id="overviewMapEmpty" class="alert alert-light mb-0 @if (!empty($mapPins)) d-none @endif">
                            {{ __('No pinned locations on map') }}
                        </div>
                        <div id="overviewMapWrap" class="@if (empty($mapPins)) d-none @endif">
                            <div id="overviewMapAllPins" class="rounded border"></div>
                        </div>
                        <div id="overviewMapError" class="d-none" role="alert">
                            <div class="alert alert-warning d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                                <div>
                                    <div class="fw-semibold mb-1">
                                        <i class="ti ti-map-off me-1"></i>{{ __('ไม่สามารถโหลดแผนที่ได้ในขณะนี้') }}
                                    </div>
                                    <div class="small mb-0">
                                        {{ __('อาจเกิดจากปัญหาการเชื่อมต่ออินเทอร์เน็ต หรือการตั้งค่า Google Maps API Key กรุณาลองโหลดใหม่อีกครั้ง หรือค้นหาและตรวจสอบตำแหน่งลูกค้าจากรายการด้านล่างแทน') }}
                                    </div>
                                </div>
                                <div class="flex-shrink-0">
                                    <button type="button" id="overviewMapRetryBtn" class="btn btn-primary btn-sm">
                                        <i class="ti ti-refresh me-1"></i>{{ __('ลองโหลดแผนที่ใหม่') }}
                                    </button>
                                </div>
                            </div>
                            <div id="overviewMapFallbackPanel">
                                <div class="row g-2 align-items-center mb-2">
                                    <div class="col-md-6">
                                        <input type="search" id="overviewFallbackSearch" class="form-control form-control-sm"
                                            placeholder="{{ __('ค้นหาชื่อลูกค้า, หน่วยงาน, ที่อยู่ หรือพิกัด...') }}"
                                            aria-label="{{ __('ค้นหารายการตำแหน่งลูกค้า') }}">
                                    </div>
                                    <div class="col-md-6 text-md-end small text-muted" id="overviewFallbackCount"></div>
                                </div>
                                <div id="overviewFallbackList" class="overview-fallback-list list-group list-group-flush"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-body">
                <div class="alert alert-warning mb-3">
                    <div class="fw-semibold mb-1">
                        <i class="ti ti-map-off me-1"></i>{{ __('ไม่สามารถโหลดแผนที่ได้ในขณะนี้') }}
                    </div>
                    <div class="small mb-0">{{ __('Configure Google Maps API key in settings to view the map.') }}</div>
                </div>
                @if (!empty($mapPins))
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-md-6">
                            <input type="search" id="overviewFallbackSearch" class="form-control form-control-sm"
                                placeholder="{{ __('ค้นหาชื่อลูกค้า, หน่วยงาน, ที่อยู่ หรือพิกัด...') }}"
                                aria-label="{{ __('ค้นหารายการตำแหน่งลูกค้า') }}">
                        </div>
                        <div class="col-md-6 text-md-end small text-muted" id="overviewFallbackCount">
                            {{ __('ทั้งหมด') }} {{ number_format(count($mapPins)) }} {{ __('ตำแหน่ง') }}
                        </div>
                    </div>
                    <div id="overviewFallbackList" class="overview-fallback-list list-group list-group-flush">
                        @foreach ($mapPins as $pin)
                            @php
                                $pinKind = $pin['kind'] ?? 'site';
                                $dotColor = $pinKind === 'client' ? '#EA4335' : ($pinKind === 'sub' ? '#34A853' : '#4285F4');
                                $pinTitle = $pin['title'] ?? ($pin['label'] ?? '-');
                                $pinKindText = $overviewMapKindLabels[$pinKind] ?? $pinKind;
                            @endphp
                            <div class="list-group-item py-2 overview-fallback-item">
                                <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="overview-fallback-dot" style="background-color: {{ $dotColor }};"></span>
                                        <span class="fw-semibold">{{ $pinTitle }}</span>
                                        <span class="badge bg-light text-dark border">{{ $pinKindText }}</span>
                                    </div>
                                    @if (isset($pin['lat'], $pin['lng']))
                                        <a href="https://www.google.com/maps?q={{ $pin['lat'] }},{{ $pin['lng'] }}"
                                            target="_blank" rel="noopener noreferrer"
                                            class="btn btn-outline-secondary btn-sm py-0 px-2">
                                            <i class="ti ti-external-link me-1"></i>{{ __('เปิดพิกัด') }}
                                        </a>
                                    @endif
                                </div>
                                @if (!empty($pin['detail_rows']) && is_array($pin['detail_rows']))
                                    <div class="mt-1 small text-muted">
                                        @foreach ($pin['detail_rows'] as $dRow)
                                            @if (isset($dRow['value']) && $dRow['value'] !== '')
                                                <span class="me-3 d-inline-block"><strong>{{ $dRow['label'] ?? '' }}:</strong> {{ $dRow['value'] }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="alert alert-light mb-0">{{ __('No pinned locations on map') }}</div>
                @endif
            </div>
        </div>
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
        'client' => __('ตำแหน่งหลักของลูกค้า'),
        'site' => __('ไซต์หลัก'),
        'sub' => __('ไซต์ย่อย'),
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
    var loadTimeoutId = null;
    var mapErrorShown = false;
    var hadAuthFailure = false;
    var fallbackRendered = false;
    var errObserver = null;
    var currentScriptEl = null;

    function pinColor(kind) {
        if (kind === 'client') return '#EA4335';
        if (kind === 'sub') return '#34A853';
        return '#4285F4';
    }

    function escapeHtml(s) {
        if (s == null) return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    var kindLabel = @json($overviewMapKindLabels);

    function renderFallbackList(query) {
        var listEl = document.getElementById('overviewFallbackList');
        var countEl = document.getElementById('overviewFallbackCount');
        if (!listEl) return;

        var q = (query || '').trim().toLowerCase();
        var matched = pins.filter(function (p) {
            if (!q) return true;
            var haystack = [p.title || '', p.label || '', kindLabel[p.kind] || ''];
            (p.detail_rows || []).forEach(function (r) {
                if (r && r.value != null) haystack.push(String(r.value));
            });
            return haystack.join(' ').toLowerCase().indexOf(q) !== -1;
        });

        if (countEl) {
            countEl.textContent = 'แสดง ' + matched.length + ' / ' + pins.length + ' ตำแหน่ง';
        }

        if (!matched.length) {
            listEl.innerHTML = '<div class="list-group-item text-center text-muted py-4">ไม่พบตำแหน่งที่ตรงกับคำค้นหา</div>';
            return;
        }

        var html = matched.map(function (p) {
            var title = p.title || p.label || '-';
            var kText = kindLabel[p.kind] || p.kind || '';
            var dot = pinColor(p.kind);
            var detailsHtml = (p.detail_rows || []).map(function (r) {
                if (!r || r.value == null || r.value === '') return '';
                return '<span class="me-3 d-inline-block"><strong>' + escapeHtml(r.label) + ':</strong> ' + escapeHtml(String(r.value)) + '</span>';
            }).join('');
            var extLink = (p.lat != null && p.lng != null)
                ? '<a href="https://www.google.com/maps?q=' + encodeURIComponent(p.lat + ',' + p.lng) + '" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm py-0 px-2"><i class="ti ti-external-link me-1"></i>เปิดพิกัด</a>'
                : '';

            return '<div class="list-group-item py-2">'
                + '<div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">'
                + '<div class="d-flex align-items-center gap-2">'
                + '<span class="overview-fallback-dot" style="background-color:' + dot + ';"></span>'
                + '<span class="fw-semibold">' + escapeHtml(title) + '</span>'
                + (kText ? '<span class="badge bg-light text-dark border">' + escapeHtml(kText) + '</span>' : '')
                + '</div>'
                + extLink
                + '</div>'
                + (detailsHtml ? '<div class="mt-1 small text-muted">' + detailsHtml + '</div>' : '')
                + '</div>';
        }).join('');

        listEl.innerHTML = html;
    }

    function showMapError(reason) {
        if (loadTimeoutId) {
            clearTimeout(loadTimeoutId);
            loadTimeoutId = null;
        }
        scriptLoading = false;
        if (reason === 'auth' || reason === 'gm_err') {
            hadAuthFailure = true;
        }
        mapErrorShown = true;

        var wrapEl = document.getElementById('overviewMapWrap');
        var errEl = document.getElementById('overviewMapError');
        if (wrapEl) wrapEl.classList.add('d-none');
        if (errEl) errEl.classList.remove('d-none');

        if (!fallbackRendered) {
            fallbackRendered = true;
            var searchInput = document.getElementById('overviewFallbackSearch');
            renderFallbackList(searchInput ? searchInput.value : '');
            if (searchInput && !searchInput.dataset.bound) {
                searchInput.dataset.bound = '1';
                searchInput.addEventListener('input', function () {
                    renderFallbackList(this.value);
                });
            }
        }
    }

    function watchForGoogleErrorOverlay() {
        var mapEl = document.getElementById('overviewMapAllPins');
        if (!mapEl || typeof MutationObserver === 'undefined') return;
        if (errObserver) {
            errObserver.disconnect();
        }
        errObserver = new MutationObserver(function () {
            if (mapEl.querySelector('.gm-err-container')) {
                showMapError('gm_err');
            }
        });
        errObserver.observe(mapEl, { childList: true, subtree: true });
    }

    window.gm_authFailure = function () {
        showMapError('auth');
    };

    function loadScript(cb) {
        if (window.google && window.google.maps && !hadAuthFailure) {
            cb();
            return;
        }
        if (scriptLoading) {
            var waited = 0;
            var t = setInterval(function () {
                waited += 50;
                if (mapErrorShown) {
                    clearInterval(t);
                    return;
                }
                if (window.google && window.google.maps) {
                    clearInterval(t);
                    cb();
                } else if (waited >= 10000) {
                    clearInterval(t);
                    showMapError('timeout');
                }
            }, 50);
            return;
        }
        scriptLoading = true;
        if (loadTimeoutId) clearTimeout(loadTimeoutId);
        loadTimeoutId = setTimeout(function () {
            if (!(window.google && window.google.maps)) {
                showMapError('timeout');
            }
        }, 10000);

        var s = document.createElement('script');
        s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(apiKey);
        s.async = true;
        s.defer = true;
        s.onload = function () {
            if (loadTimeoutId) {
                clearTimeout(loadTimeoutId);
                loadTimeoutId = null;
            }
            scriptLoading = false;
            if (window.google && window.google.maps && !mapErrorShown) {
                cb();
            } else {
                showMapError('load');
            }
        };
        s.onerror = function () {
            showMapError('network');
        };
        currentScriptEl = s;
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

    function startMapLoad() {
        if (!pins.length) return;
        watchForGoogleErrorOverlay();
        loadScript(function () {
            try {
                drawPins();
                var mapEl = document.getElementById('overviewMapAllPins');
                if (mapEl && mapEl.querySelector('.gm-err-container')) {
                    showMapError('gm_err');
                }
            } catch (e) {
                showMapError('exception');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var retryBtn = document.getElementById('overviewMapRetryBtn');
        if (retryBtn) {
            retryBtn.addEventListener('click', function () {
                if (hadAuthFailure) {
                    window.location.reload();
                    return;
                }
                if (currentScriptEl && currentScriptEl.parentNode) {
                    currentScriptEl.parentNode.removeChild(currentScriptEl);
                    currentScriptEl = null;
                }
                mapErrorShown = false;
                map = null;
                var mapEl = document.getElementById('overviewMapAllPins');
                if (mapEl) mapEl.innerHTML = '';
                var wrapEl = document.getElementById('overviewMapWrap');
                var errEl = document.getElementById('overviewMapError');
                if (errEl) errEl.classList.add('d-none');
                if (wrapEl) wrapEl.classList.remove('d-none');
                startMapLoad();
            });
        }
        startMapLoad();
    });
})();
</script>
@endpush
@else
@push('script-page')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('overviewFallbackSearch');
    var listEl = document.getElementById('overviewFallbackList');
    var countEl = document.getElementById('overviewFallbackCount');
    if (!searchInput || !listEl) return;
    var items = Array.prototype.slice.call(listEl.querySelectorAll('.overview-fallback-item'));
    searchInput.addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        var shown = 0;
        items.forEach(function (item) {
            var match = !q || item.textContent.toLowerCase().indexOf(q) !== -1;
            item.style.display = match ? '' : 'none';
            if (match) shown++;
        });
        if (countEl) {
            countEl.textContent = 'แสดง ' + shown + ' / ' + items.length + ' ตำแหน่ง';
        }
    });
});
</script>
@endpush
@endif
