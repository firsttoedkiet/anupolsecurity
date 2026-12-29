{{-- ไฟล์แนบใบลา: ตรวจชนิดและขนาดก่อนส่ง เพื่อให้ฟอร์มยังเปิดอยู่และข้อมูลที่กรอกไม่หาย (เซิร์ฟเวอร์ตรวจซ้ำใน LeaveService::attachmentRule) --}}
@php $leaveFileMaxKb = fileMaxKb('document'); @endphp
<input type="file" name="attachment" class="form-control js-leave-attachment" accept=".jpg,.jpeg,.png,.pdf"
    data-max-kb="{{ $leaveFileMaxKb }}"
    data-msg-type="{{ __('แนบได้เฉพาะไฟล์ JPG, PNG หรือ PDF') }}"
    data-msg-size="{{ __('ไฟล์ใหญ่เกิน :size MB', ['size' => round($leaveFileMaxKb / 1024, 1)]) }}">
<div class="invalid-feedback"></div>
<small class="text-muted d-block">{{ __('รองรับไฟล์ JPG, PNG, PDF ไม่เกิน :size MB', ['size' => round($leaveFileMaxKb / 1024, 1)]) }}</small>
<script>
    document.querySelectorAll('.js-leave-attachment').forEach(function (input) {
        input.onchange = function () {
            var file = input.files[0];
            var message = '';
            if (file && !/\.(jpe?g|png|pdf)$/i.test(file.name)) {
                message = input.dataset.msgType;
            } else if (file && file.size > Number(input.dataset.maxKb) * 1024) {
                message = input.dataset.msgSize;
            }
            input.setCustomValidity(message);
            input.classList.toggle('is-invalid', message !== '');
            input.nextElementSibling.textContent = message;
        };
    });
</script>
