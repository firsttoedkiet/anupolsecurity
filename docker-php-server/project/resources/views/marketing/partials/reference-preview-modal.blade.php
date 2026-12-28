{{-- ลิงก์ที่มี data-ref-preview จะเปิดตัวอย่างเอกสารในหน้าต่างนี้ก่อน (Ctrl/กลางคลิกยังเปิดเต็มหน้าได้) --}}
@once
<div class="modal fade" id="refPreviewModal" tabindex="-1" aria-labelledby="refPreviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="refPreviewTitle">{{ __('ข้อมูลอ้างอิง') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ปิด') }}"></button>
            </div>
            <div class="modal-body mkt-page" id="refPreviewBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('ปิด') }}</button>
                <a href="#" class="btn btn-outline-warning d-none" id="refPreviewEdit"><i class="ti ti-edit me-1"></i>{{ __('แก้ไขเอกสาร') }}</a>
                <a href="#" class="btn btn-primary" id="refPreviewFull"><i class="ti ti-external-link me-1"></i>{{ __('เปิดดูแบบเต็มหน้า') }}</a>
            </div>
        </div>
    </div>
</div>
@push('script-page')
<script>
(function () {
    var modalEl = document.getElementById('refPreviewModal');
    if (!modalEl) return;
    var body = document.getElementById('refPreviewBody');
    var title = document.getElementById('refPreviewTitle');
    var editBtn = document.getElementById('refPreviewEdit');
    var fullBtn = document.getElementById('refPreviewFull');
    var requestNo = 0;

    function message(text) {
        body.textContent = '';
        var p = document.createElement('p');
        p.className = 'text-center text-muted py-4 mb-0';
        p.textContent = text;
        body.appendChild(p);
    }

    document.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-ref-preview]');
        if (!link || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();

        var current = ++requestNo;
        title.textContent = @json(__('ข้อมูลอ้างอิง'));
        fullBtn.href = link.href;
        editBtn.classList.add('d-none');
        message(@json(__('กำลังโหลดข้อมูล...')));
        bootstrap.Modal.getOrCreateInstance(modalEl).show();

        fetch(link.getAttribute('data-ref-preview'), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (res) {
                if (!res.ok) throw res.status;
                return res.json();
            })
            .then(function (data) {
                if (current !== requestNo) return;
                title.textContent = data.title;
                body.innerHTML = data.html;
                fullBtn.href = data.full_url;
                if (data.edit_url) {
                    editBtn.href = data.edit_url;
                    editBtn.classList.remove('d-none');
                }
            })
            .catch(function (status) {
                if (current !== requestNo) return;
                message(status === 403 ? @json(__('คุณไม่มีสิทธิ์ดูตัวอย่างเอกสารนี้')) : @json(__('โหลดตัวอย่างไม่สำเร็จ กรุณาเปิดดูแบบเต็มหน้า')));
            });
    });
})();
</script>
@endpush
@endonce
