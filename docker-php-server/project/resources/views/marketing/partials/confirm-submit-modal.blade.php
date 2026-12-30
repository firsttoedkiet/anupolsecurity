{{-- CMK-14: ฟอร์มที่มี data-confirm-title จะถามยืนยันก่อนส่ง --}}
<div class="modal fade" id="confirmSubmitModal" tabindex="-1" aria-labelledby="confirmSubmitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="confirmSubmitModalLabel"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ปิด') }}"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-0" id="confirmSubmitModalDesc"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('ยกเลิก') }}</button>
                <button type="button" class="btn btn-primary" id="confirmSubmitModalBtn"></button>
            </div>
        </div>
    </div>
</div>
@push('script-page')
<script>
    (function () {
        var modalEl = document.getElementById('confirmSubmitModal');
        var confirmBtn = document.getElementById('confirmSubmitModalBtn');
        var pendingForm = null;

        // ฟังที่ document เพื่อให้การตรวจข้อมูลของแต่ละฟอร์มทำงานก่อน
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (e.defaultPrevented || !form.dataset.confirmTitle || form.dataset.confirmed === '1') return;
            // ปุ่มที่ไม่ใช่การส่งจริง เช่น บันทึกแบบร่าง
            if (e.submitter && e.submitter.hasAttribute('data-skip-confirm')) return;
            e.preventDefault();
            pendingForm = form;
            document.getElementById('confirmSubmitModalLabel').textContent = form.dataset.confirmTitle;
            document.getElementById('confirmSubmitModalDesc').textContent = form.dataset.confirmDesc || '';
            confirmBtn.textContent = form.dataset.confirmLabel;
            confirmBtn.className = 'btn ' + (form.dataset.confirmClass || 'btn-primary');
            confirmBtn.disabled = false;
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });

        confirmBtn.addEventListener('click', function () {
            if (!pendingForm) return;
            confirmBtn.disabled = true;
            pendingForm.dataset.confirmed = '1';
            pendingForm.requestSubmit();
        });

        // กดย้อนกลับมาหน้าเดิมแล้วต้องถามยืนยันใหม่
        window.addEventListener('pageshow', function () {
            document.querySelectorAll('form[data-confirmed]').forEach(function (form) {
                delete form.dataset.confirmed;
            });
            confirmBtn.disabled = false;
        });
    })();
</script>
@endpush
