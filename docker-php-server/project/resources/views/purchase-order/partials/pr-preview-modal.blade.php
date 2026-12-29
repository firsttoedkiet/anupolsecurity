{{-- แสดงใบขอซื้อที่อ้างอิงโดยไม่ออกจากหน้าใบสั่งซื้อ โหลดเมื่อเปิดหน้าต่างเท่านั้น --}}
<div class="modal fade wh-modal-safe" id="prPreviewModal" style="z-index: 1095;" tabindex="-1" aria-labelledby="prPreviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="prPreviewTitle">{{ __('รายละเอียดใบขอสั่งซื้อ') }} <span id="prPreviewNo"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ปิด') }}"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="prPreviewIframe" title="{{ __('รายละเอียดใบขอสั่งซื้อ') }}" style="width: 100%; height: 70vh; border: 0;"></iframe>
            </div>
            <div class="modal-footer">
                <a href="#" id="prPreviewNewTab" target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="ti ti-external-link me-1"></i>{{ __('เปิดแท็บใหม่') }}</a>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('ปิด') }}</button>
            </div>
        </div>
    </div>
</div>

@push('script-page')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('prPreviewModal');
        var frame = document.getElementById('prPreviewIframe');
        var opener = null;
        modal.addEventListener('show.bs.modal', function (event) {
            var url = event.relatedTarget ? event.relatedTarget.dataset.previewUrl : '';
            opener = event.relatedTarget ? event.relatedTarget.closest('.modal') : null;
            if (!url) return;
            if (frame.getAttribute('src') !== url) frame.setAttribute('src', url);
            document.getElementById('prPreviewNo').textContent = event.relatedTarget.dataset.previewTitle || '';
            document.getElementById('prPreviewNewTab').href = url;
        });
        modal.addEventListener('hidden.bs.modal', function () {
            // Bootstrap ปิดหน้าต่างเลือกใบขอซื้อเมื่อเปิดหน้าต่างนี้ จึงเปิดกลับให้เลือกต่อได้
            if (opener) bootstrap.Modal.getOrCreateInstance(opener).show();
            opener = null;
        });
    });
</script>
@endpush
