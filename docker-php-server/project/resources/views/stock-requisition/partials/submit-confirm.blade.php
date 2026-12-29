{{-- MWF-13: กด "บันทึกและส่งใบเบิก" ต้องยืนยันก่อน ส่วน "บันทึกแบบร่าง" บันทึกได้ทันที --}}
@include('marketing.partials.confirm-submit-modal')
@push('script-page')
<script>
    (function () {
        var form = document.getElementById('requisition-form');
        if (!form) return;
        var action = document.createElement('input');
        action.type = 'hidden';
        action.name = 'submit_action';
        action.value = 'draft';
        form.appendChild(action);
        form.querySelectorAll('button[name="submit_action"]').forEach(function (button) {
            // ปุ่มจริงไม่ถูกส่งไปกับฟอร์มเมื่อยืนยันผ่านหน้าต่าง จึงใช้ช่องซ่อนแทน
            var value = button.value;
            button.removeAttribute('name');
            button.addEventListener('click', function () {
                action.value = value;
                if (value === 'submit') {
                    form.dataset.confirmTitle = @json(__('ยืนยันส่งใบเบิก'));
                    form.dataset.confirmDesc = @json(__('ระบบจะบันทึกข้อมูลล่าสุดและส่งให้เจ้าหน้าที่คลังตรวจ'));
                    form.dataset.confirmLabel = @json(__('บันทึกและส่งใบเบิก'));
                } else {
                    delete form.dataset.confirmTitle;
                }
            });
        });
    })();
</script>
@endpush
