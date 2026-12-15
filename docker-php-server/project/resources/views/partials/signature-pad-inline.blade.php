@php
    $existingPath = $existingPath ?? null;
    $existingUrl = $existingPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($existingPath) : null;
@endphp
<div class="signature-pad-block mt-2" data-signature-pad data-role="{{ $roleKey }}" @if(isset($sigIndex)) data-sig-index="{{ $sigIndex }}" @endif>
    @if ($existingUrl)
        <div class="mb-1 signature-preview-wrap">
            <img src="{{ $existingUrl }}" alt="" class="img-fluid border rounded bg-white signature-preview-img" style="max-height: 72px;">
        </div>
    @endif
    <canvas class="signature-pad-canvas border rounded bg-white d-block" width="300" height="120" style="max-width: 100%; touch-action: none;"></canvas>
    <input type="hidden" name="signature_{{ $roleKey }}" value="" autocomplete="off" class="js-signature-data">
    <input type="hidden" name="signature_clear_{{ $roleKey }}" value="0" class="js-signature-clear-input">
    <div class="mt-1 d-flex flex-wrap gap-1">
        <button type="button" class="btn btn-sm btn-outline-secondary js-signature-clear-canvas">{{ __('ล้าง') }}</button>
        @if ($existingUrl)
            <button type="button" class="btn btn-sm btn-outline-danger js-signature-clear-stored">{{ __('ลบลายเซ็น') }}</button>
        @endif
    </div>
</div>
@once
@push('script-page')
<script>
(function() {
    function getPos(e, canvas) {
        var r = canvas.getBoundingClientRect();
        var scaleX = canvas.width / r.width;
        var scaleY = canvas.height / r.height;
        var cx = e.clientX;
        var cy = e.clientY;
        if (e.touches && e.touches.length) {
            cx = e.touches[0].clientX;
            cy = e.touches[0].clientY;
        }
        return {
            x: (cx - r.left) * scaleX,
            y: (cy - r.top) * scaleY
        };
    }
    function initPad(wrap) {
        var canvas = wrap.querySelector('canvas');
        if (!canvas) return;
        var ctx = canvas.getContext('2d');
        var clearInput = wrap.querySelector('.js-signature-clear-input');
        var dataInput = wrap.querySelector('.js-signature-data');
        var preview = wrap.querySelector('.signature-preview-wrap');
        var drawing = false;
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.strokeStyle = '#111';
        function markDirty() {
            canvas.setAttribute('data-dirty', '1');
            if (clearInput) clearInput.value = '0';
        }
        function start(e) {
            e.preventDefault();
            drawing = true;
            var p = getPos(e, canvas);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            markDirty();
        }
        function move(e) {
            if (!drawing) return;
            e.preventDefault();
            var p = getPos(e, canvas);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
        }
        function stop() {
            drawing = false;
        }
        canvas.addEventListener('mousedown', start);
        canvas.addEventListener('mousemove', move);
        canvas.addEventListener('mouseup', stop);
        canvas.addEventListener('mouseleave', stop);
        canvas.addEventListener('touchstart', function(e) { start(e); }, { passive: false });
        canvas.addEventListener('touchmove', function(e) { move(e); }, { passive: false });
        canvas.addEventListener('touchend', stop);
        var btnClearCanvas = wrap.querySelector('.js-signature-clear-canvas');
        if (btnClearCanvas) {
            btnClearCanvas.addEventListener('click', function() {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                canvas.removeAttribute('data-dirty');
                if (dataInput) dataInput.value = '';
            });
        }
        var btnClearStored = wrap.querySelector('.js-signature-clear-stored');
        if (btnClearStored) {
            btnClearStored.addEventListener('click', function() {
                if (clearInput) clearInput.value = '1';
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                canvas.removeAttribute('data-dirty');
                if (dataInput) dataInput.value = '';
                if (preview) preview.style.display = 'none';
            });
        }
    }
    function bindForm() {
        document.querySelectorAll('form').forEach(function(form) {
            if (form.dataset.signatureBound) return;
            if (!form.querySelector('[data-signature-pad]')) return;
            form.dataset.signatureBound = '1';
            form.addEventListener('submit', function() {
                form.querySelectorAll('[data-signature-pad]').forEach(function(wrap) {
                    var canvas = wrap.querySelector('canvas');
                    var dataInput = wrap.querySelector('.js-signature-data');
                    var clearInput = wrap.querySelector('.js-signature-clear-input');
                    if (!canvas || !dataInput) return;
                    if (clearInput && clearInput.value === '1') {
                        dataInput.value = '';
                        return;
                    }
                    if (canvas.getAttribute('data-dirty') === '1') {
                        dataInput.value = canvas.toDataURL('image/png');
                    }
                });
            });
        });
    }
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('[data-signature-pad]').forEach(initPad);
        bindForm();
    });
    window.initSignaturePadBlock = initPad;
    window.bindSignatureSubmitToForm = function(form) {
        if (!form || form.dataset.signaturePadSubmitBound) {
            return;
        }
        form.dataset.signaturePadSubmitBound = '1';
        form.addEventListener('submit', function() {
            form.querySelectorAll('[data-signature-pad]').forEach(function(wrap) {
                var canvas = wrap.querySelector('canvas');
                var dataInput = wrap.querySelector('.js-signature-data');
                var clearInput = wrap.querySelector('.js-signature-clear-input');
                if (!canvas || !dataInput) {
                    return;
                }
                if (clearInput && clearInput.value === '1') {
                    dataInput.value = '';
                    return;
                }
                if (canvas.getAttribute('data-dirty') === '1') {
                    dataInput.value = canvas.toDataURL('image/png');
                }
            });
        });
    };
})();
</script>
@endpush
@endonce
