@can('manage job application')
<div id="rehire-result" role="status" class="small mt-1"></div>
<script>
(() => {
    const box = document.getElementById('rehire-result');
    const field = box.closest('form').querySelector('[name="id_card_number"]');
    let seq = 0;
    field.addEventListener('input', async () => {
        const current = ++seq;
        const number = field.value.replace(/[- ]/g,'');
        box.textContent = '';
        if (!/^[0-9]{13}$/.test(number)) return;
        box.textContent = 'กำลังตรวจประวัติ';
        try {
            const response = await fetch(@json(route('rehire.check')), {
                method: 'POST',
                headers: {'Content-Type':'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN':field.form.elements._token.value},
                body: JSON.stringify({number})
            });
            if (!response.ok) throw Error();
            const {labels} = await response.json();
            if (current !== seq) return;
            box.className = labels.length ? 'alert alert-warning' : 'text-muted';
            box.textContent = labels.length ? 'ให้ HR ตรวจสอบก่อนดำเนินการ • ' + labels.join(' · ') : 'ไม่พบในทะเบียนใบสมัคร';
        } catch {
            if (current === seq) box.textContent = 'ตรวจประวัติไม่สำเร็จ กรุณาตรวจสอบกับ HR';
        }
    });
})();
</script>
@endcan
