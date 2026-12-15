@if (googleMapsApiKey())
<style>
    #clientMapOverviewMap { min-height: 420px; width: 100%; }
    .map-pin-info { min-width: 220px; max-width: 320px; }
    .map-pin-info .map-pin-kind { font-size: 0.7rem; }
</style>
<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#clientMapOverviewModal">
    <i class="ti ti-map-2"></i> {{ __('View all pins on map') }}
</button>
<div class="modal fade" id="clientMapOverviewModal" tabindex="-1" aria-labelledby="clientMapOverviewModalLabel" aria-hidden="true" data-bs-focus="false">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="clientMapOverviewModalLabel">{{ __('All client locations on map') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="clientMapOverviewEmpty" class="alert alert-light mb-0 @if (!empty($clientMapPins)) d-none @endif">
                    {{ __('No pinned locations on map') }}
                </div>
                <div id="clientMapOverviewMapWrap" class="@if (empty($clientMapPins)) d-none @endif">
                    <div id="clientMapOverviewMap" class="rounded border"></div>
                </div>
            </div>
        </div>
    </div>
</div>
@push('script-page')
@php
    $clientMapKindLabels = [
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

    /** หมุดคนละสี: ลูกค้า (แดง) / ไซต์หลัก (น้ำเงิน) / ไซต์ย่อย (เขียว) — ขยายเล็กน้อยเมื่อมีตัวเลขบนหมุด */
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

    var kindLabel = @json($clientMapKindLabels);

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
        var el = document.getElementById('clientMapOverviewMap');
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

    var modalEl = document.getElementById('clientMapOverviewModal');
    if (modalEl) {
        modalEl.addEventListener('shown.bs.modal', function () {
            if (!pins.length) return;
            loadScript(function () {
                drawPins();
                if (map) {
                    google.maps.event.trigger(map, 'resize');
                    var b = new google.maps.LatLngBounds();
                    markers.forEach(function (m) {
                        b.extend(m.getPosition());
                    });
                    if (markers.length === 1) {
                        map.setCenter(b.getCenter());
                        map.setZoom(15);
                    } else if (markers.length > 1) {
                        map.fitBounds(b, 48);
                    }
                }
            });
        });
    }
})();
</script>
@endpush
@endif
