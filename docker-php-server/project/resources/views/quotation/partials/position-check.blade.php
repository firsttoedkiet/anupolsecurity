{{-- แถวที่กรอกจำนวนคนหรือราคาแล้วต้องเลือกตำแหน่ง ไม่เช่นนั้นแถวนั้นจะไม่ถูกบันทึก --}}
<script>
    (function() {
        function checkPositions() {
            document.querySelectorAll('.quotation-item').forEach(function(row) {
                var select = row.querySelector('select[name="position[]"]');
                if (!select) return;
                var filled = ['day_shift_count[]', 'night_shift_count[]', 'price_per_person[]', 'cost_per_month[]'].some(function(name) {
                    var input = row.querySelector('input[name="' + name + '"]');
                    return input && parseFloat(input.value) > 0;
                });
                select.setCustomValidity(filled && !(parseInt(select.value, 10) > 0) ? @json(__('กรุณาเลือกตำแหน่ง')) : '');
            });
        }
        // ตรวจก่อนเบราว์เซอร์เช็กฟอร์ม และล้างข้อความเมื่อผู้ใช้แก้
        document.addEventListener('click', function(e) {
            if (e.target.closest('button[type="submit"], input[type="submit"]')) checkPositions();
        }, true);
        document.addEventListener('input', checkPositions);
        document.addEventListener('change', checkPositions);
    })();
</script>
