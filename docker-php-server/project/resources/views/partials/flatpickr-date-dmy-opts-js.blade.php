{{-- ค่าใช้ร่วมกับ flatpickr: แสดง/กรอก วัน/เดือน/ปี (d/m/Y) ค่าใน input หลักยังคง Y-m-d สำหรับ backend --}}
@once
    <script>
        (function() {
            if (window.fpDateDmy) {
                return;
            }
            var base = {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                locale: 'th',
                allowInput: true
            };
            window.fpDateDmy = Object.assign({}, base, { altInputClass: 'form-control' });
            window.fpDateDmySm = Object.assign({}, base, { altInputClass: 'form-control form-control-sm' });
        })();
    </script>
@endonce
