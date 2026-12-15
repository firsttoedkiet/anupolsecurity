@php
    $employeeSignaturePath = $employeeSignaturePath ?? null;
    $contractUserId = $contractUserId ?? null;
    $contractStoredSignature = $contractStoredSignature ?? null;
    $showSelectNameHint = $showSelectNameHint ?? false;
    $initialHint = '';
    if ($employeeSignaturePath) {
        if ($contractStoredSignature && $employeeSignaturePath === $contractStoredSignature) {
            $initialHint = __('ลายเซ็นที่บันทึกในสัญญานี้ — ลงลายเซ็นใหม่ด้านล่างหากต้องการเปลี่ยน');
        } else {
            $initialHint = __('ลายเซ็นจากใบสมัครงาน — ลงลายเซ็นใหม่ด้านล่างหากต้องการเปลี่ยน');
        }
    }
@endphp
<div class="contract-employee-signature-field"
    data-preview-url="{{ route('contract-user.employee-signature-preview') }}"
    @if ($contractUserId) data-contract-user-id="{{ $contractUserId }}" @endif>
    @if ($showSelectNameHint)
        <p class="text-muted small mb-2">{{ __('ชื่อจะแสดงตามผู้ใช้ที่เลือกด้านบน') }}</p>
    @endif
    <p class="text-muted small mb-2 js-employee-sig-hint" style="{{ $initialHint === '' ? 'display:none' : '' }}">{{ $initialHint }}</p>
    @include('partials.signature-pad-inline', [
        'roleKey' => 'employee',
        'existingPath' => $employeeSignaturePath,
    ])
</div>

@once
@push('script-page')
<script>
(function() {
    function getEmployeePadWrap(field) {
        return field ? field.querySelector('[data-signature-pad][data-role="employee"]') : null;
    }

    function resetEmployeeCanvas(wrap) {
        if (!wrap) return;
        var canvas = wrap.querySelector('canvas');
        var dataInput = wrap.querySelector('.js-signature-data');
        var clearInput = wrap.querySelector('.js-signature-clear-input');
        if (canvas) {
            var ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            canvas.removeAttribute('data-dirty');
        }
        if (dataInput) dataInput.value = '';
        if (clearInput) clearInput.value = '0';
    }

    function ensureClearStoredButton(wrap) {
        var existing = wrap.querySelector('.js-signature-clear-stored');
        if (existing) return existing;
        var btnClearCanvas = wrap.querySelector('.js-signature-clear-canvas');
        if (!btnClearCanvas || !btnClearCanvas.parentNode) return null;
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-sm btn-outline-danger js-signature-clear-stored';
        btn.textContent = @json(__('ลบลายเซ็น'));
        btnClearCanvas.parentNode.appendChild(btn);
        btn.addEventListener('click', function() {
            var clearInput = wrap.querySelector('.js-signature-clear-input');
            var dataInput = wrap.querySelector('.js-signature-data');
            var preview = wrap.querySelector('.signature-preview-wrap');
            var canvas = wrap.querySelector('canvas');
            if (clearInput) clearInput.value = '1';
            if (dataInput) dataInput.value = '';
            if (preview) preview.style.display = 'none';
            if (canvas) {
                var ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                canvas.removeAttribute('data-dirty');
            }
            var field = wrap.closest('.contract-employee-signature-field');
            var hint = field ? field.querySelector('.js-employee-sig-hint') : null;
            if (hint) {
                hint.textContent = '';
                hint.style.display = 'none';
            }
            btn.style.display = 'none';
        });
        return btn;
    }

    window.setContractEmployeeSignaturePreview = function(field, url, message) {
        var wrap = getEmployeePadWrap(field);
        if (!wrap) return;
        var hint = field.querySelector('.js-employee-sig-hint');
        var previewWrap = wrap.querySelector('.signature-preview-wrap');
        var clearInput = wrap.querySelector('.js-signature-clear-input');

        if (url) {
            if (!previewWrap) {
                previewWrap = document.createElement('div');
                previewWrap.className = 'mb-1 signature-preview-wrap';
                var img = document.createElement('img');
                img.alt = '';
                img.className = 'img-fluid border rounded bg-white signature-preview-img';
                img.style.maxHeight = '72px';
                previewWrap.appendChild(img);
                var canvas = wrap.querySelector('canvas');
                wrap.insertBefore(previewWrap, canvas);
            }
            previewWrap.style.display = '';
            var imgEl = previewWrap.querySelector('img');
            if (imgEl) imgEl.src = url;
            if (clearInput) clearInput.value = '0';
            var btnStored = ensureClearStoredButton(wrap);
            if (btnStored) btnStored.style.display = '';
            if (hint) {
                hint.textContent = message || '';
                hint.style.display = message ? '' : 'none';
            }
        } else {
            if (previewWrap) previewWrap.remove();
            var btnStoredHide = wrap.querySelector('.js-signature-clear-stored');
            if (btnStoredHide) btnStoredHide.style.display = 'none';
            if (hint) {
                hint.textContent = '';
                hint.style.display = 'none';
            }
        }
    };

    function loadEmployeeSignaturePreview(field) {
        var select = document.querySelector('select[name="user_id"]');
        if (!select || !field) return;
        var userId = select.value;
        if (!userId) {
            resetEmployeeCanvas(getEmployeePadWrap(field));
            window.setContractEmployeeSignaturePreview(field, null, null);
            return;
        }
        var params = new URLSearchParams({ user_id: userId });
        if (field.dataset.contractUserId) {
            params.set('contract_user_id', field.dataset.contractUserId);
        }
        var url = field.dataset.previewUrl + '?' + params.toString();
        fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                resetEmployeeCanvas(getEmployeePadWrap(field));
                window.setContractEmployeeSignaturePreview(
                    field,
                    data.signature_url || null,
                    data.message || null
                );
            })
            .catch(function() {
                resetEmployeeCanvas(getEmployeePadWrap(field));
                window.setContractEmployeeSignaturePreview(field, null, null);
            });
    }

    function bindContractEmployeeSignatureOnUserChange() {
        var field = document.querySelector('.contract-employee-signature-field');
        var select = document.querySelector('select[name="user_id"]');
        if (!field || !select) return;

        function onUserChange() {
            loadEmployeeSignaturePreview(field);
        }

        select.addEventListener('change', onUserChange);
        if (window.jQuery) {
            jQuery(select).on('change select2:select select2:clear', onUserChange);
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        bindContractEmployeeSignatureOnUserChange();
    });
})();
</script>
@endpush
@endonce
