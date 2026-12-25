{{-- TOR SYS-17: ตัวเลือกจังหวัด (autocomplete) จากแหล่งเดียวกับฟอร์มสมัครงาน — ยังพิมพ์อิสระได้ (ข้อมูลเดิมไม่พัง) --}}
<datalist id="thai-province-options"></datalist>
<script>
    (function () {
        var dl = document.getElementById('thai-province-options');
        if (!dl || dl.dataset.loaded) return;
        dl.dataset.loaded = '1';
        var urls = [
            @json(route('thai-address.data')),
            'https://raw.githubusercontent.com/kongvut/thai-province-data/refs/heads/master/api/latest/province_with_district_and_sub_district.json'
        ];
        function fill(list) {
            if (!Array.isArray(list) || list.length === 0) return false;
            var frag = document.createDocumentFragment();
            list.forEach(function (p) {
                var name = (p && (p.name_th || p.nameTh || p.name || p.PROWIN_TH)) || '';
                if (!name) return;
                var opt = document.createElement('option');
                opt.value = String(name);
                frag.appendChild(opt);
            });
            dl.appendChild(frag);
            return dl.options.length > 0;
        }
        function tryNext(i) {
            if (i >= urls.length) return;
            fetch(urls[i], { credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (!fill(data)) tryNext(i + 1);
                })
                .catch(function () { tryNext(i + 1); });
        }
        tryNext(0);
    })();
</script>
