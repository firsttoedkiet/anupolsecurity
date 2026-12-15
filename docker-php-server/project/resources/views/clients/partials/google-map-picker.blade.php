@if (googleMapsApiKey())
<style>
    /* Above Bootstrap modal (1055) + backdrop; theme may use higher stacks */
    .pac-container {
        z-index: 20000 !important;
        pointer-events: auto !important;
    }
    #gmapPickerMap { min-height: 360px; width: 100%; }
</style>
{{-- focus trap breaks Google Places .pac-container clicks (dropdown is outside modal) --}}
<div class="modal fade" id="gmapPickerModal" tabindex="-1" aria-labelledby="gmapPickerModalLabel" aria-hidden="true" data-bs-focus="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="gmapPickerModalLabel">{{ __('Pick on map') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-2">{{ __('Drag the pin or click on the map. Use search to find a place.') }}</p>
                <div class="mb-3">
                    <label for="gmapPickerPacInput" class="form-label">{{ __('Search place') }}</label>
                    <input type="text" id="gmapPickerPacInput" class="form-control" autocomplete="off" placeholder="{{ __('Search place') }}">
                </div>
                <div id="gmapPickerMap" class="rounded border mb-3"></div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <label for="gmapPickerLat" class="form-label">{{ __('Latitude') }}</label>
                        <input type="text" id="gmapPickerLat" class="form-control" inputmode="decimal">
                    </div>
                    <div class="col-md-4">
                        <label for="gmapPickerLng" class="form-label">{{ __('Longitude') }}</label>
                        <input type="text" id="gmapPickerLng" class="form-control" inputmode="decimal">
                    </div>
                    <div class="col-md-4" id="gmapPickerRadiusWrap">
                        <label for="gmapPickerRadius" class="form-label">{{ __('Radius (m)') }}</label>
                        <input type="number" id="gmapPickerRadius" class="form-control" min="1" step="1" value="100">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="button" class="btn btn-primary" id="gmapPickerApply">{{ __('Apply location') }}</button>
            </div>
        </div>
    </div>
</div>
@push('script-page')
<script>
(function () {
    var apiKey = @json(googleMapsApiKey());
    if (!apiKey) return;

    var map, marker, circle, autocomplete;
    var mapReady = false;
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
        s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(apiKey) + '&libraries=places';
        s.async = true;
        s.defer = true;
        s.onload = function () {
            scriptLoading = false;
            cb();
        };
        document.head.appendChild(s);
    }

    function getInputs($scope, mode) {
        if (mode === 'client') {
            return {
                $lat: $scope.find('input[name="client_latitude"]'),
                $lng: $scope.find('input[name="client_longitude"]'),
                $radius: null
            };
        }
        if (mode === 'check-in-location') {
            return {
                $lat: $scope.find('input[name="latitude"]').first(),
                $lng: $scope.find('input[name="longitude"]').first(),
                $radius: $scope.find('input[name="radius"]').first()
            };
        }
        if (mode === 'sub') {
            return {
                $lat: $scope.find('input[name^="sub_latitude"]').first(),
                $lng: $scope.find('input[name^="sub_longitude"]').first(),
                $radius: $scope.find('input[name^="sub_radius"]').first()
            };
        }
        return {
            $lat: $scope.find('input[name="latitude[]"]').first(),
            $lng: $scope.find('input[name="longitude[]"]').first(),
            $radius: $scope.find('input[name="radius[]"]').first()
        };
    }

    function initPickerMap() {
        var def = { lat: 13.7563, lng: 100.5018 };
        map = new google.maps.Map(document.getElementById('gmapPickerMap'), {
            center: def,
            zoom: 12,
            mapTypeControl: true,
            streetViewControl: false,
            fullscreenControl: true
        });
        marker = new google.maps.Marker({
            position: def,
            map: map,
            draggable: true
        });
        circle = new google.maps.Circle({
            map: map,
            radius: 100,
            fillColor: '#4285F4',
            fillOpacity: 0.12,
            strokeColor: '#4285F4',
            strokeOpacity: 0.6,
            strokeWeight: 1
        });
        circle.bindTo('center', marker, 'position');

        marker.addListener('dragend', syncFromMarker);
        map.addListener('click', function (e) {
            marker.setPosition(e.latLng);
            syncFromMarker();
        });

        var pac = document.getElementById('gmapPickerPacInput');
        if (pac && google.maps.places) {
            autocomplete = new google.maps.places.Autocomplete(pac, {
                componentRestrictions: { country: ['th'] }
            });
            /* Do not bindTo(map bounds): default center is Bangkok and biases "ตรัง" to BKK street names */
            autocomplete.addListener('place_changed', function () {
                var place = autocomplete.getPlace();
                if (!place.geometry || !place.geometry.location) return;
                map.setCenter(place.geometry.location);
                map.setZoom(16);
                marker.setPosition(place.geometry.location);
                syncFromMarker();
            });
        }

        document.getElementById('gmapPickerLat').addEventListener('change', syncFromInputs);
        document.getElementById('gmapPickerLng').addEventListener('change', syncFromInputs);
        document.getElementById('gmapPickerRadius').addEventListener('change', updateCircleRadius);
        document.getElementById('gmapPickerRadius').addEventListener('input', updateCircleRadius);

        mapReady = true;
    }

    function syncFromMarker() {
        var pos = marker.getPosition();
        if (!pos) return;
        document.getElementById('gmapPickerLat').value = pos.lat().toFixed(8);
        document.getElementById('gmapPickerLng').value = pos.lng().toFixed(8);
    }

    function syncFromInputs() {
        var lat = parseFloat(document.getElementById('gmapPickerLat').value);
        var lng = parseFloat(document.getElementById('gmapPickerLng').value);
        if (isNaN(lat) || isNaN(lng)) return;
        var ll = new google.maps.LatLng(lat, lng);
        marker.setPosition(ll);
        map.setCenter(ll);
        map.setZoom(16);
    }

    function updateCircleRadius() {
        if (!circle) return;
        var mode = $('#gmapPickerModal').attr('data-active-gmap-mode');
        if (mode === 'client') return;
        var v = parseInt(document.getElementById('gmapPickerRadius').value, 10);
        if (isNaN(v) || v < 1) v = 100;
        circle.setRadius(v);
    }

    function applyPendingToModalUi() {
        var $m = $('#gmapPickerModal');
        var mode = $m.attr('data-active-gmap-mode') || 'site';
        var lat = $m.data('pendingLat');
        var lng = $m.data('pendingLng');
        var radius = $m.data('pendingRadius') != null ? $m.data('pendingRadius') : 100;

        var wrap = document.getElementById('gmapPickerRadiusWrap');
        if (mode === 'client') {
            wrap.style.display = 'none';
            if (circle) circle.setVisible(false);
        } else {
            wrap.style.display = '';
            if (circle) {
                circle.setVisible(true);
                circle.setRadius(typeof radius === 'number' && radius >= 1 ? radius : 100);
            }
        }

        document.getElementById('gmapPickerRadius').value = (typeof radius === 'number' && radius >= 1) ? radius : 100;

        var ll;
        if (typeof lat === 'number' && !isNaN(lat) && typeof lng === 'number' && !isNaN(lng)) {
            ll = new google.maps.LatLng(lat, lng);
        } else {
            ll = new google.maps.LatLng(13.7563, 100.5018);
        }
        marker.setPosition(ll);
        map.setCenter(ll);
        map.setZoom((typeof lat === 'number' && !isNaN(lat)) ? 16 : 12);
        syncFromMarker();
        if (mode !== 'client' && circle) {
            updateCircleRadius();
        }
    }

    $(document).on('click', '.js-gmap-open', function () {
        var $scope = $(this).closest('.js-gmap-scope');
        if (!$scope.length) return;
        var mode = $scope.attr('data-gmap-mode') || 'site';
        var ins = getInputs($scope, mode);
        var lat = parseFloat(ins.$lat.val());
        var lng = parseFloat(ins.$lng.val());
        var radius = 100;
        if (ins.$radius && ins.$radius.length) {
            var r = parseInt(ins.$radius.val(), 10);
            if (!isNaN(r) && r >= 1) radius = r;
        }

        var $modal = $('#gmapPickerModal');
        $modal.data('gmapScope', $scope);
        $modal.attr('data-active-gmap-mode', mode);
        $modal.data('pendingLat', isNaN(lat) ? null : lat);
        $modal.data('pendingLng', isNaN(lng) ? null : lng);
        $modal.data('pendingRadius', radius);

        loadScript(function () {
            var el = document.getElementById('gmapPickerModal');
            bootstrap.Modal.getOrCreateInstance(el, { focus: false }).show();
        });
    });

    $('#gmapPickerModal').on('shown.bs.modal', function () {
        loadScript(function () {
            if (!mapReady) {
                initPickerMap();
            }
            google.maps.event.trigger(map, 'resize');
            applyPendingToModalUi();
        });
    });

    $('#gmapPickerApply').on('click', function () {
        var $m = $('#gmapPickerModal');
        var $scope = $m.data('gmapScope');
        var mode = $m.attr('data-active-gmap-mode') || 'site';
        if (!$scope || !$scope.length) return;
        var ins = getInputs($scope, mode);
        ins.$lat.val(document.getElementById('gmapPickerLat').value);
        ins.$lng.val(document.getElementById('gmapPickerLng').value);
        if (mode !== 'client' && ins.$radius && ins.$radius.length) {
            ins.$radius.val(document.getElementById('gmapPickerRadius').value);
        }
        var modalEl = document.getElementById('gmapPickerModal');
        var inst = bootstrap.Modal.getInstance(modalEl);
        if (inst) inst.hide();
    });
})();
</script>
@endpush
@endif
