@extends('layouts.app')
@section('page-title')
    {{ __('สแกน QR / Barcode รับเข้า-จ่ายออก') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('stock.index') }}">{{ __('ข้อมูลอุปกรณ์') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สแกนสินค้า') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row g-3 align-items-start">
        {{-- Left Column: Custom Camera & Image Scanner Stage --}}
        <div class="col-12 col-lg-6">
            <div class="card mb-0">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="mb-0">{{ __('สแกน QR Code / Barcode') }}</h5>
                        <span id="scan-camera-status" class="wh-scan-status-pill">
                            <span class="wh-dot"></span>
                            <span id="scan-camera-status-text">{{ __('พร้อมสแกน') }}</span>
                        </span>
                    </div>
                    <a href="{{ route('stock.barcodes.print') }}" class="btn btn-sm btn-outline-secondary text-nowrap">
                        <i class="ti ti-printer align-text-bottom"></i>
                        {{ __('พิมพ์ QR') }}
                    </a>
                </div>
                <div class="card-body">
                    <div id="scan-stage" class="wh-scan-stage">
                        <div id="qr-reader"></div>

                        <div id="scan-idle-overlay" class="wh-scan-idle">
                            <div class="wh-reticle">
                                <span class="wh-reticle-corner tl"></span>
                                <span class="wh-reticle-corner tr"></span>
                                <span class="wh-reticle-corner bl"></span>
                                <span class="wh-reticle-corner br"></span>
                                <div class="wh-scan-icon-badge">
                                    <i class="ti ti-scan"></i>
                                </div>
                            </div>
                            <div class="wh-scan-idle-title">{{ __('เปิดกล้องเพื่อสแกน QR Code หรือ Barcode') }}</div>
                            <div class="wh-scan-idle-sub">{{ __('รองรับกล้องมือถือ เว็บแคม หรืออัปโหลดรูปภาพฉลากสินค้า') }}</div>
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                <button type="button" id="btn-start-camera" class="btn btn-primary btn-sm px-3 text-nowrap">
                                    <i class="ti ti-camera align-text-bottom"></i>
                                    {{ __('เปิดกล้องสแกน') }}
                                </button>
                                <button type="button" id="btn-upload-image" class="btn btn-outline-light btn-sm px-3 text-nowrap">
                                    <i class="ti ti-photo align-text-bottom"></i>
                                    {{ __('อัปโหลดรูปภาพ') }}
                                </button>
                            </div>
                        </div>

                        <input type="file" id="scan-file-input" accept="image/*" class="d-none">
                    </div>

                    <div id="scan-active-bar" class="wh-scan-controls d-none">
                        <select id="scan-camera-select" class="form-select form-select-sm flex-grow-1" style="min-width: 150px;" aria-label="{{ __('เลือกกล้อง') }}"></select>
                        <button type="button" id="btn-upload-image-alt" class="btn btn-sm btn-outline-secondary text-nowrap">
                            <i class="ti ti-photo align-text-bottom"></i>
                            {{ __('สแกนจากรูป') }}
                        </button>
                        <button type="button" id="btn-stop-camera" class="btn btn-sm btn-outline-danger text-nowrap">
                            <i class="ti ti-camera-off align-text-bottom"></i>
                            {{ __('หยุดกล้อง') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Lookup & Quick Action Terminal --}}
        <div class="col-12 col-lg-6">
            <div class="card mb-0">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('ค้นหาและบันทึกยอดสต็อก') }}</h5>
                </div>
                <div class="card-body">
                    <div class="wh-scan-lookup mb-3">
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti ti-barcode"></i></span>
                            <input type="text" id="scan-code-input" class="form-control" placeholder="{{ __('สแกนหรือกรอกรหัสสินค้า / Barcode') }}" autocomplete="off">
                            <button type="button" id="btn-lookup-code" class="btn btn-dark text-nowrap">{{ __('ค้นหา') }}</button>
                        </div>
                    </div>

                    <div id="scan-alert" class="alert d-none mb-3" role="alert"></div>

                    <div id="scan-empty-state" class="wh-scan-empty">
                        <div class="wh-scan-empty-icon">
                            <i class="ti ti-package"></i>
                        </div>
                        <div class="fw-semibold text-dark mb-1">{{ __('ยังไม่ได้เลือกสินค้า') }}</div>
                        <div class="small">{{ __('สแกนผ่านกล้อง ยิงเครื่องอ่านบาร์โค้ด หรือพิมพ์รหัสสินค้า เช่น EQ-0004 แล้วกด Enter') }}</div>
                    </div>

                    <div id="scan-item-card" class="d-none">
                        <div class="wh-scan-item-header d-flex justify-content-between align-items-start gap-3">
                            <div class="min-w-0">
                                <h6 id="item-name" class="fw-bold text-dark mb-2">-</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <span class="badge bg-light text-dark border wh-num">
                                        {{ __('รหัส:') }} <span id="item-code">-</span>
                                    </span>
                                    <span class="badge bg-light text-dark border">
                                        {{ __('คลัง:') }} <span id="item-warehouse">-</span>
                                    </span>
                                </div>
                            </div>
                            <div id="item-qty-wrap" class="text-end flex-shrink-0 d-none">
                                <div class="small text-muted">{{ __('คงเหลือปัจจุบัน') }}</div>
                                <div id="item-qty" class="fs-3 fw-bold text-primary wh-num lh-1">0</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold mb-1">{{ __('การทำรายการ') }}</label>
                            <input type="hidden" id="scan-action" value="receive">
                            <div class="wh-mode-switch" role="group" aria-label="{{ __('การทำรายการ') }}">
                                <button type="button" class="wh-mode-btn is-active" data-action="receive">
                                    <i class="ti ti-arrow-down-left"></i>
                                    {{ __('รับเข้า (Receive)') }}
                                </button>
                                <button type="button" class="wh-mode-btn" data-action="issue">
                                    <i class="ti ti-arrow-up-right"></i>
                                    {{ __('จ่ายออก (Issue)') }}
                                </button>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-sm-5">
                                <label for="scan-qty" class="form-label small fw-semibold mb-1">{{ __('จำนวน') }}</label>
                                <div class="wh-qty-stepper">
                                    <button type="button" id="btn-qty-minus" aria-label="-">−</button>
                                    <input type="number" id="scan-qty" class="form-control" min="1" value="1">
                                    <button type="button" id="btn-qty-plus" aria-label="+">+</button>
                                </div>
                            </div>
                            <div class="col-12 col-sm-7">
                                <label for="scan-note" class="form-label small fw-semibold mb-1">{{ __('หมายเหตุ (ถ้ามี)') }}</label>
                                <input type="text" id="scan-note" class="form-control" style="min-height: 40px;" placeholder="{{ __('ระบุเหตุผลหรือหมายเหตุ') }}">
                            </div>
                        </div>

                        <button type="button" id="btn-submit-scan" class="btn btn-success w-100 fw-semibold" style="min-height: 42px;">
                            <i class="ti ti-check align-text-bottom"></i>
                            <span id="btn-submit-scan-text">{{ __('ยืนยันรับเข้า') }}</span>
                        </button>
                    </div>

                    <div id="scan-log-wrap" class="wh-scan-log d-none">
                        <div class="small fw-semibold text-muted mb-2">{{ __('รายการล่าสุดในรอบนี้') }}</div>
                        <div id="scan-log-list"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('script-page')
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        (function () {
            var lookupUrl = @json(route('stock.scan.lookup'));
            var actionUrl = @json(route('stock.scan.action'));
            var csrfToken = @json(csrf_token());
            var activeCode = '';
            var activeItemName = '';
            var html5QrCode = null;
            var isScanning = false;
            var lastDecodedCode = '';
            var lastDecodedAt = 0;

            var labelReady = @json(__('พร้อมสแกน'));
            var labelLive = @json(__('กำลังสแกน'));
            var labelConfirmReceive = @json(__('ยืนยันรับเข้า'));
            var labelConfirmIssue = @json(__('ยืนยันจ่ายออก'));

            var $stage = document.getElementById('scan-stage');
            var $idleOverlay = document.getElementById('scan-idle-overlay');
            var $activeBar = document.getElementById('scan-active-bar');
            var $cameraSelect = document.getElementById('scan-camera-select');
            var $statusPill = document.getElementById('scan-camera-status');
            var $statusText = document.getElementById('scan-camera-status-text');
            var $fileInput = document.getElementById('scan-file-input');

            function showAlert(type, msg) {
                var el = document.getElementById('scan-alert');
                el.className = 'alert alert-' + type + ' mb-3';
                el.textContent = msg;
            }

            function hideAlert() {
                document.getElementById('scan-alert').className = 'alert d-none mb-3';
            }

            function setCameraLiveUi(live) {
                isScanning = live;
                $idleOverlay.classList.toggle('d-none', live);
                $activeBar.classList.toggle('d-none', !live);
                $statusPill.classList.toggle('is-live', live);
                $statusText.textContent = live ? labelLive : labelReady;
            }

            function setScanAction(action) {
                var hidden = document.getElementById('scan-action');
                hidden.value = action;
                document.querySelectorAll('.wh-mode-btn').forEach(function (btn) {
                    btn.classList.toggle('is-active', btn.getAttribute('data-action') === action);
                });
                var submitBtn = document.getElementById('btn-submit-scan');
                var submitText = document.getElementById('btn-submit-scan-text');
                if (action === 'issue') {
                    submitBtn.classList.remove('btn-success');
                    submitBtn.classList.add('btn-danger');
                    submitText.textContent = labelConfirmIssue;
                } else {
                    submitBtn.classList.remove('btn-danger');
                    submitBtn.classList.add('btn-success');
                    submitText.textContent = labelConfirmReceive;
                }
            }

            function appendSessionLog(code, name, action, qty) {
                var wrap = document.getElementById('scan-log-wrap');
                var list = document.getElementById('scan-log-list');
                wrap.classList.remove('d-none');

                var now = new Date();
                var hh = String(now.getHours()).padStart(2, '0');
                var mm = String(now.getMinutes()).padStart(2, '0');
                var ss = String(now.getSeconds()).padStart(2, '0');

                var row = document.createElement('div');
                row.className = 'wh-scan-log-item';

                var left = document.createElement('div');
                left.className = 'text-truncate';
                var timeSpan = document.createElement('span');
                timeSpan.className = 'text-muted wh-num me-2';
                timeSpan.textContent = hh + ':' + mm + ':' + ss;
                var codeSpan = document.createElement('strong');
                codeSpan.className = 'wh-num me-1';
                codeSpan.textContent = code;
                var nameSpan = document.createElement('span');
                nameSpan.className = 'text-muted';
                nameSpan.textContent = name;
                left.appendChild(timeSpan);
                left.appendChild(codeSpan);
                left.appendChild(nameSpan);

                var badge = document.createElement('span');
                badge.className = 'badge wh-num ' + (action === 'issue' ? 'bg-danger' : 'bg-success');
                badge.textContent = (action === 'issue' ? '-' : '+') + qty;

                row.appendChild(left);
                row.appendChild(badge);
                list.insertBefore(row, list.firstChild);

                while (list.children.length > 5) {
                    list.removeChild(list.lastChild);
                }
            }

            function lookupCode(code) {
                code = (code || '').trim();
                if (!code) {
                    showAlert('warning', @json(__('กรุณากรอกหรือสแกนรหัสสินค้า')));
                    return;
                }
                document.getElementById('scan-code-input').value = code;
                fetch(lookupUrl + '?code=' + encodeURIComponent(code), { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
                    .then(function (res) {
                        if (!res.ok || !res.body.success) {
                            document.getElementById('scan-item-card').classList.add('d-none');
                            document.getElementById('scan-empty-state').classList.remove('d-none');
                            showAlert('danger', res.body.message || @json(__('ไม่พบสินค้า')));
                            return;
                        }
                        var item = res.body.item;
                        activeCode = code;
                        activeItemName = item.name + (item.size ? ' (' + item.size + ')' : '');
                        hideAlert();
                        document.getElementById('item-name').textContent = activeItemName;
                        document.getElementById('item-code').textContent = item.equipment_code;
                        document.getElementById('item-warehouse').textContent = item.warehouse_name || '-';
                        if (typeof item.quantity !== 'undefined') {
                            document.getElementById('item-qty-wrap').classList.remove('d-none');
                            document.getElementById('item-qty').textContent = item.quantity;
                        } else {
                            document.getElementById('item-qty-wrap').classList.add('d-none');
                        }
                        document.getElementById('scan-empty-state').classList.add('d-none');
                        document.getElementById('scan-item-card').classList.remove('d-none');
                        $stage.classList.add('is-hit');
                        setTimeout(function () { $stage.classList.remove('is-hit'); }, 600);
                    })
                    .catch(function () {
                        showAlert('danger', @json(__('เกิดข้อผิดพลาดในการค้นหา')));
                    });
            }

            function ensureScannerInstance() {
                if (typeof Html5Qrcode === 'undefined') {
                    return null;
                }
                if (!html5QrCode) {
                    html5QrCode = new Html5Qrcode('qr-reader');
                }
                return html5QrCode;
            }

            function onDecoded(decodedText) {
                var now = Date.now();
                if (decodedText === lastDecodedCode && (now - lastDecodedAt) < 2000) {
                    return;
                }
                lastDecodedCode = decodedText;
                lastDecodedAt = now;
                lookupCode(decodedText);
            }

            function stopCamera() {
                if (!html5QrCode || !isScanning) {
                    setCameraLiveUi(false);
                    return Promise.resolve();
                }
                return html5QrCode.stop().then(function () {
                    setCameraLiveUi(false);
                }).catch(function () {
                    setCameraLiveUi(false);
                });
            }

            function startCamera(preferredId) {
                var scanner = ensureScannerInstance();
                if (!scanner) {
                    showAlert('warning', @json(__('ไม่สามารถโหลดตัวสแกนกล้องได้ กรุณาพิมพ์รหัสสินค้าแทน')));
                    return;
                }
                hideAlert();
                var config = { fps: 10, qrbox: { width: 220, height: 220 } };

                var cameraPromise = preferredId
                    ? Promise.resolve(preferredId)
                    : Html5Qrcode.getCameras().then(function (cameras) {
                        if (!cameras || !cameras.length) {
                            throw new Error('NO_CAMERA');
                        }
                        $cameraSelect.innerHTML = '';
                        var selected = cameras[0].id;
                        cameras.forEach(function (cam, idx) {
                            var opt = document.createElement('option');
                            opt.value = cam.id;
                            opt.textContent = cam.label || ('Camera ' + (idx + 1));
                            $cameraSelect.appendChild(opt);
                            if (/back|rear|environment/i.test(cam.label || '')) {
                                selected = cam.id;
                            }
                        });
                        $cameraSelect.value = selected;
                        return selected;
                    });

                cameraPromise.then(function (camId) {
                    return scanner.start(camId, config, onDecoded, function () {});
                }).then(function () {
                    setCameraLiveUi(true);
                }).catch(function () {
                    setCameraLiveUi(false);
                    showAlert('warning', @json(__('ไม่พบกล้องหรือไม่ได้รับอนุญาตให้ใช้กล้อง กรุณาอนุญาตสิทธิ์กล้อง หรือใช้การอัปโหลดรูปภาพ / กรอกรหัสสินค้าด้านข้าง')));
                });
            }

            document.getElementById('btn-start-camera').addEventListener('click', function () {
                startCamera();
            });
            document.getElementById('btn-stop-camera').addEventListener('click', function () {
                stopCamera();
            });
            $cameraSelect.addEventListener('change', function () {
                var nextId = this.value;
                stopCamera().then(function () {
                    if (nextId) startCamera(nextId);
                });
            });

            function triggerImageUpload() {
                $fileInput.click();
            }
            document.getElementById('btn-upload-image').addEventListener('click', triggerImageUpload);
            document.getElementById('btn-upload-image-alt').addEventListener('click', triggerImageUpload);

            $fileInput.addEventListener('change', function (e) {
                var file = e.target.files && e.target.files[0];
                if (!file) return;
                var scanner = ensureScannerInstance();
                if (!scanner) {
                    showAlert('warning', @json(__('ไม่สามารถโหลดตัวสแกนรูปภาพได้ กรุณาพิมพ์รหัสสินค้าแทน')));
                    $fileInput.value = '';
                    return;
                }
                stopCamera().then(function () {
                    return scanner.scanFile(file, false);
                }).then(function (decodedText) {
                    lookupCode(decodedText);
                }).catch(function () {
                    showAlert('danger', @json(__('ไม่สามารถอ่าน QR Code / Barcode จากรูปภาพนี้ได้')));
                }).finally(function () {
                    $fileInput.value = '';
                });
            });

            document.querySelectorAll('.wh-mode-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setScanAction(this.getAttribute('data-action'));
                });
            });

            document.getElementById('btn-qty-minus').addEventListener('click', function () {
                var el = document.getElementById('scan-qty');
                var v = parseInt(el.value, 10) || 1;
                el.value = Math.max(1, v - 1);
            });
            document.getElementById('btn-qty-plus').addEventListener('click', function () {
                var el = document.getElementById('scan-qty');
                var v = parseInt(el.value, 10) || 1;
                el.value = v + 1;
            });

            document.getElementById('btn-lookup-code').addEventListener('click', function () {
                lookupCode(document.getElementById('scan-code-input').value);
            });
            document.getElementById('scan-code-input').addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    lookupCode(this.value);
                }
            });

            document.getElementById('btn-submit-scan').addEventListener('click', function () {
                if (!activeCode) return;
                var action = document.getElementById('scan-action').value;
                var qty = Math.max(1, parseInt(document.getElementById('scan-qty').value, 10) || 1);
                var note = document.getElementById('scan-note').value;

                fetch(actionUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        code: activeCode,
                        action: action,
                        quantity: qty,
                        note: note
                    })
                })
                    .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
                    .then(function (res) {
                        if (!res.ok || !res.body.success) {
                            showAlert('danger', res.body.message || @json(__('ไม่สามารถบันทึกยอดได้')));
                            return;
                        }
                        showAlert('success', res.body.message);
                        appendSessionLog(activeCode, activeItemName, action, qty);
                        if (res.body.item && typeof res.body.item.quantity !== 'undefined') {
                            document.getElementById('item-qty-wrap').classList.remove('d-none');
                            document.getElementById('item-qty').textContent = res.body.item.quantity;
                        }
                        document.getElementById('scan-qty').value = 1;
                        document.getElementById('scan-note').value = '';
                    })
                    .catch(function () {
                        showAlert('danger', @json(__('เกิดข้อผิดพลาดในการบันทึกยอด')));
                    });
            });
        })();
    </script>
    @endpush
@endsection
